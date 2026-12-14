<?php
/*
 * OPTATIVA PHP (DOM) - Exportación de TODOS los datos del usuario a un fichero XML (portabilidad de los
 * datos, artículo 20 del RGPD). Se llega desde exportar.php con un formulario POST (con token CSRF).
 *
 * El documento se construye nodo a nodo con DOMDocument y un vocabulario propio:
 *   <ExportacionUsuario>
 *     <Usuario>           datos del perfil (NUNCA la contraseña ni su hash)
 *     <Anuncios>          cada anuncio con sus características, sus <Fotos> y sus <SolicitudesFolleto>
 *     <Mensajes>          mensajes enviados y recibidos (atributo direccion)
 *   </ExportacionUsuario>
 * El vocabulario está descrito en el esquema exportacion.xsd: antes de enviar el fichero se comprueba
 * que es VÁLIDO con schemaValidate() (si no lo fuera, es un error de programación y se anota en el log).
 *
 * Las cabeceras Content-Type y Content-Disposition: attachment hacen que el navegador DESCARGUE el
 * fichero en lugar de mostrarlo. Tienen que enviarse antes de cualquier salida.
 */
require_once __DIR__ . '/../comun/contexto.php';
requerirAcceso();
require_once RAIZ_APP . '/includes/anuncios.php';
require_once RAIZ_APP . '/includes/listas.php';
require_once RAIZ_APP . '/includes/mensajes.php';
require_once __DIR__ . '/inc/xml.php';

$volver = opt('dom/exportar.php');
requerirPost($volver);
comprobarCSRF($volver);

$idUsuario = idUsuarioActual();

// ---------- Datos (solo SELECT con sentencias preparadas; la columna Clave no se lee nunca) ----------
$usuario = consultarFila(
    'SELECT u.IdUsuario, u.NomUsuario, u.Email, u.Sexo, u.FNacimiento, u.Ciudad, u.Pais, p.NomPais, u.Foto,
            u.FRegistro, u.Estilo, e.Nombre AS NomEstilo
       FROM Usuarios u
       LEFT JOIN Paises  p ON p.IdPais   = u.Pais
       LEFT JOIN Estilos e ON e.IdEstilo = u.Estilo
      WHERE u.IdUsuario = ?',
    'i',
    [$idUsuario]
);
$anuncios = anunciosDeUsuario($idUsuario);                 // con NomTAnuncio, NomPais... (includes/anuncios.php)
$ids = array_keys($anuncios);
$fotos = [];
$solicitudes = [];
if ($ids) {
    $marcadores = implode(',', array_fill(0, count($ids), '?'));
    $tipos = str_repeat('i', count($ids));
    $conFecha = (int) consultarValor(
        "SELECT COUNT(*) FROM information_schema.COLUMNS
          WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'Fotos' AND COLUMN_NAME = 'FRegistro'"
    ) > 0;   // la fecha de subida solo existe si se ha ejecutado optativas/sql/migracion-optativas.sql
    foreach (consultar('SELECT IdFoto, Titulo, Foto, Alternativo, Anuncio' . ($conFecha ? ', FRegistro' : '')
                       . " FROM Fotos WHERE Anuncio IN ($marcadores) ORDER BY IdFoto", $tipos, $ids) as $f) {
        $fotos[(int) $f['Anuncio']][] = $f;
    }
    foreach (consultar("SELECT * FROM Solicitudes WHERE Anuncio IN ($marcadores) ORDER BY FRegistro", $tipos, $ids) as $s) {
        $solicitudes[(int) $s['Anuncio']][] = $s;
    }
}
$mensajes = consultar(SQL_MENSAJES . ' WHERE m.UsuOrigen = ? OR m.UsuDestino = ? ORDER BY m.FRegistro, m.IdMensaje',
                      'ii', [$idUsuario, $idUsuario]);

// ---------- Documento XML ----------
$dom = nuevoDocumento();
$dom->appendChild($dom->createComment(
    ' Exportación de los datos de un usuario de Nexocasa. Por seguridad no incluye la contraseña. '));
$raiz = nodo($dom, $dom, 'ExportacionUsuario', null, [
    'version' => '1.0',
    'fechaExportacion' => date(DATE_ATOM),
    'sitio' => urlAbsoluta(),
]);

// Perfil del usuario
$u = nodo($dom, $raiz, 'Usuario', null, ['id' => $usuario['IdUsuario']]);
nodo($dom, $u, 'NombreUsuario', $usuario['NomUsuario']);
nodo($dom, $u, 'Email', $usuario['Email']);
nodo($dom, $u, 'Sexo', SEXOS[(int) $usuario['Sexo']] ?? 'Otro', ['codigo' => (int) $usuario['Sexo']]);
nodo($dom, $u, 'FechaNacimiento', $usuario['FNacimiento']);
nodoOpcional($dom, $u, 'Ciudad', $usuario['Ciudad']);
nodoOpcional($dom, $u, 'Pais', $usuario['NomPais'], ['id' => $usuario['Pais']]);
nodoOpcional($dom, $u, 'Foto', $usuario['Foto']);
nodo($dom, $u, 'FechaRegistro', fechaIso($usuario['FRegistro']));
nodo($dom, $u, 'EstiloVisual', $usuario['NomEstilo'] ?? '', ['id' => $usuario['Estilo']]);

// Anuncios, con sus fotos y las solicitudes de folleto
$listaAnuncios = nodo($dom, $raiz, 'Anuncios', null, ['total' => count($anuncios)]);
foreach ($anuncios as $id => $a) {
    $an = nodo($dom, $listaAnuncios, 'Anuncio', null, [
        'id' => $id,
        'tipo' => $a['tipoAnuncio'],
        'tipoVivienda' => $a['tipoVivienda'],
    ]);
    nodo($dom, $an, 'Titulo', $a['titulo']);
    nodo($dom, $an, 'Descripcion', $a['texto']);
    nodo($dom, $an, 'Precio', number_format($a['precio'], 2, '.', ''), [
        'moneda' => 'EUR',
        'periodo' => esAlquiler($a) ? 'mensual' : null,
    ]);
    nodo($dom, $an, 'Ciudad', $a['ciudad']);
    nodo($dom, $an, 'Pais', $a['pais']);
    nodo($dom, $an, 'FechaPublicacion', fechaIso($a['fecha']));

    $c = $a['caracteristicas'];
    $car = nodo($dom, $an, 'Caracteristicas');
    nodoOpcional($dom, $car, 'Superficie', $c['superficie'], ['unidad' => 'm2']);
    nodoOpcional($dom, $car, 'Habitaciones', $c['habitaciones']);
    nodoOpcional($dom, $car, 'Banyos', $c['banos']);
    nodoOpcional($dom, $car, 'Planta', $c['planta']);
    nodoOpcional($dom, $car, 'AnyoConstruccion', $c['anio']);

    if ($a['fichero'] !== null) {
        $principal = nodo($dom, $an, 'FotoPrincipal');
        nodo($dom, $principal, 'Fichero', $a['fichero']);
        nodo($dom, $principal, 'TextoAlternativo', $a['altFoto']);
    }

    $listaFotos = nodo($dom, $an, 'Fotos', null, ['total' => count($fotos[$id] ?? [])]);
    foreach ($fotos[$id] ?? [] as $f) {
        $foto = nodo($dom, $listaFotos, 'Foto', null, ['id' => $f['IdFoto']]);
        nodo($dom, $foto, 'Titulo', $f['Titulo']);
        nodo($dom, $foto, 'TextoAlternativo', $f['Alternativo']);
        nodo($dom, $foto, 'Fichero', $f['Foto']);
        nodoOpcional($dom, $foto, 'FechaSubida', fechaIso($f['FRegistro'] ?? null));
    }

    $listaSolicitudes = nodo($dom, $an, 'SolicitudesFolleto', null, ['total' => count($solicitudes[$id] ?? [])]);
    foreach ($solicitudes[$id] ?? [] as $s) {
        $sol = nodo($dom, $listaSolicitudes, 'Solicitud', null, ['id' => $s['IdSolicitud']]);
        nodo($dom, $sol, 'Nombre', $s['Nombre']);
        nodo($dom, $sol, 'Email', $s['Email']);
        nodo($dom, $sol, 'Direccion', $s['Direccion']);
        nodoOpcional($dom, $sol, 'Telefono', $s['Telefono']);
        nodoOpcional($dom, $sol, 'TextoAdicional', $s['Texto']);
        nodo($dom, $sol, 'ColorPortada', $s['Color']);
        nodo($dom, $sol, 'Copias', (string) $s['Copias']);
        nodo($dom, $sol, 'Resolucion', (string) $s['Resolucion'], ['unidad' => 'dpi']);
        nodoOpcional($dom, $sol, 'FechaRecepcion', $s['Fecha']);
        nodo($dom, $sol, 'ImpresionColor', $s['IColor'] ? 'true' : 'false');
        nodo($dom, $sol, 'MostrarPrecio', $s['IPrecio'] ? 'true' : 'false');
        nodo($dom, $sol, 'Coste', number_format((float) $s['Coste'], 2, '.', ''), ['moneda' => 'EUR']);
        nodo($dom, $sol, 'FechaSolicitud', fechaIso($s['FRegistro']));
    }
}

// Mensajes enviados y recibidos
$enviados = count(array_filter($mensajes, fn($m) => (int) $m['IdOrigen'] === $idUsuario));
$listaMensajes = nodo($dom, $raiz, 'Mensajes', null, [
    'total' => count($mensajes),
    'enviados' => $enviados,
    'recibidos' => count($mensajes) - $enviados,
]);
foreach ($mensajes as $m) {
    $enviado = (int) $m['IdOrigen'] === $idUsuario;
    $msg = nodo($dom, $listaMensajes, 'Mensaje', null, [
        'id' => $m['IdMensaje'],
        'direccion' => $enviado ? 'enviado' : 'recibido',
        'anuncioId' => $m['Anuncio'],
    ]);
    nodo($dom, $msg, 'Tipo', $m['NomTMensaje']);
    nodo($dom, $msg, 'Texto', $m['Texto']);
    nodo($dom, $msg, 'Fecha', fechaIso($m['FRegistro']));
    nodo($dom, $msg, 'Anuncio', $m['Titulo'], ['id' => $m['Anuncio']]);
    // Del otro usuario solo se guarda su nombre público (es un dato que el usuario ya ve en la web)
    $enviado
        ? nodo($dom, $msg, 'Destinatario', $m['NomDestino'], ['id' => $m['IdDestino']])
        : nodo($dom, $msg, 'Remitente', $m['NomOrigen'], ['id' => $m['IdOrigen']]);
}

// Comprobación con el esquema (los errores de libxml se recogen en lugar de mostrarse como avisos)
libxml_use_internal_errors(true);
if (!$dom->schemaValidate(__DIR__ . '/exportacion.xsd')) {
    foreach (libxml_get_errors() as $error) {
        error_log('Nexocasa exportación XML no válida: ' . trim($error->message) . ' (línea ' . $error->line . ')');
    }
}
libxml_clear_errors();

// ---------- Descarga ----------
$nombreFichero = 'exportacion_usuario_' . $idUsuario . '_' . date('Ymd-His') . '.xml';
$xml = $dom->saveXML();
header('Content-Type: application/xml; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $nombreFichero . '"');
header('Content-Length: ' . strlen($xml));
header('Cache-Control: no-store');           // son datos personales: que no se guarden en ninguna caché
header('X-Content-Type-Options: nosniff');
echo $xml;
exit;
