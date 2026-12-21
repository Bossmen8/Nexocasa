<?php

require_once __DIR__ . '/funciones.php';

// Parte común de todas las consultas de anuncios (con los nombres de las tablas maestras)
const SQL_ANUNCIOS = '
    SELECT a.IdAnuncio, a.TAnuncio, ta.NomTAnuncio, a.TVivienda, tv.NomTVivienda, a.FPrincipal,
           a.Alternativo, a.Titulo, a.Precio, a.Texto, a.Ciudad, a.Pais, p.NomPais, a.Superficie,
           a.NHabitaciones, a.NBanyos, a.Planta, a.Anyo, a.FRegistro, a.Usuario, u.NomUsuario,
           (SELECT COUNT(*) FROM Fotos f WHERE f.Anuncio = a.IdAnuncio) AS NFotos
      FROM Anuncios a
      JOIN TiposAnuncios  ta ON ta.IdTAnuncio  = a.TAnuncio
      JOIN TiposViviendas tv ON tv.IdTVivienda = a.TVivienda
      JOIN Paises         p  ON p.IdPais       = a.Pais
      JOIN Usuarios       u  ON u.IdUsuario    = a.Usuario';

/**
 * Ruta pública de una foto guardada en la base de datos (solo el nombre del fichero).
 * Práctica 11: si no hay foto, o el fichero ya no existe en el servidor, se devuelve la imagen por
 * defecto: img/sin-foto.svg para los anuncios y el icono de usuario para los usuarios.
 */
function rutaFoto(?string $fichero, string $opcionRuta = 'RutaFotos'): string
{
    $porDefecto = $opcionRuta === 'RutaFotosUsuarios'
        ? opcionSitio('FotoUsuarioPorDefecto', 'img/usuario-sin-foto.svg')
        : opcionSitio('FotoPorDefecto', 'img/sin-foto.svg');
    // Por seguridad solo se aceptan nombres de fichero sencillos (sin "../" ni rutas absolutas)
    if ($fichero === null || $fichero === '' || !preg_match('/^[\w.-]+$/u', $fichero) || str_contains($fichero, '..')) {
        return $porDefecto;
    }
    $ruta = opcionSitio($opcionRuta, 'img/') . $fichero;
    return is_file(dirname(__DIR__) . '/' . $ruta) ? $ruta : $porDefecto;
}

/** Práctica 11: [ruta, texto alternativo] de la foto de perfil de un usuario (o del icono de usuario). */
function fotoPerfil(?string $fichero, string $nombreUsuario): array
{
    $ruta = rutaFoto($fichero, 'RutaFotosUsuarios');
    $tieneFoto = $ruta !== opcionSitio('FotoUsuarioPorDefecto', 'img/usuario-sin-foto.svg');
    return [$ruta, $tieneFoto ? "Foto de perfil de $nombreUsuario" : "$nombreUsuario no tiene foto de perfil"];
}

/** Convierte una fila de SQL_ANUNCIOS en el array que usan las funciones de presentación. */
function filaAAnuncio(array $f): array
{
    return [
        'id' => (int) $f['IdAnuncio'],
        'idTipoAnuncio' => (int) $f['TAnuncio'],
        'tipoAnuncio' => $f['NomTAnuncio'],
        'tipoVivienda' => $f['NomTVivienda'],
        'foto' => rutaFoto($f['FPrincipal']),
        // Práctica 10: un anuncio puede no tener foto principal todavía (se muestra img/sin-foto.svg)
        'altFoto' => $f['Alternativo'] ?? 'Anuncio todavía sin foto',
        'alt' => $f['Alternativo'] ?? 'Anuncio todavía sin foto',
        'fichero' => $f['FPrincipal'],
        'titulo' => $f['Titulo'],
        'precio' => (float) $f['Precio'],
        'texto' => $f['Texto'],
        'fecha' => $f['FRegistro'],
        'ciudad' => $f['Ciudad'],
        'pais' => $f['NomPais'],
        'caracteristicas' => [
            'superficie' => $f['Superficie'],
            'habitaciones' => $f['NHabitaciones'],
            'banos' => $f['NBanyos'],
            'planta' => $f['Planta'],
            'anio' => $f['Anyo'],
        ],
        'idUsuario' => (int) $f['Usuario'],
        'usuario' => $f['NomUsuario'],
        'nFotos' => (int) $f['NFotos'],
    ];
}

/** true si el anuncio es de alquiler (para añadir "al mes" al precio). */
function esAlquiler(array $a): bool
{
    return mb_strtolower($a['tipoAnuncio']) === 'alquiler';
}

/** Precio con formato y, si es un alquiler, " al mes". */
function precioAnuncio(array $a): string
{
    return formatearPrecio($a['precio']) . (esAlquiler($a) ? ' al mes' : '');
}

// ---------- Consultas ----------

/** Últimos $n anuncios publicados, según su fecha de registro (FRegistro). */
function ultimosAnuncios(int $n): array
{
    $filas = consultar(SQL_ANUNCIOS . ' ORDER BY a.FRegistro DESC, a.IdAnuncio DESC LIMIT ?', 'i', [$n]);
    return array_map('filaAAnuncio', $filas);
}

/** Anuncio completo (con sus fotos) a partir de su identificador, o null si no existe. */
function obtenerAnuncio(?int $id): ?array
{
    if ($id === null) {
        return null;
    }
    $fila = consultarFila(SQL_ANUNCIOS . ' WHERE a.IdAnuncio = ?', 'i', [$id]);
    if ($fila === null) {
        return null;
    }
    $anuncio = filaAAnuncio($fila);
    $anuncio['fotos'] = fotosAnuncio($id);
    return $anuncio;
}

/** Anuncio completo SOLO si pertenece al usuario que ha iniciado sesión (parte privada). */
function anuncioDelUsuario(?int $id): ?array
{
    $anuncio = obtenerAnuncio($id);
    return ($anuncio !== null && $anuncio['idUsuario'] === idUsuarioActual()) ? $anuncio : null;
}

/** Fotos de un anuncio (tabla Fotos). */
function fotosAnuncio(int $idAnuncio): array
{
    $fotos = [];
    foreach (consultar(
        'SELECT IdFoto, Titulo, Foto, Alternativo FROM Fotos WHERE Anuncio = ? ORDER BY IdFoto',
        'i',
        [$idAnuncio]
    ) as $f) {
        $fotos[] = [
            'id' => (int) $f['IdFoto'],
            'titulo' => $f['Titulo'],
            'src' => rutaFoto($f['Foto']),
            'alt' => $f['Alternativo']
        ];
    }
    return $fotos;
}

/** Todos los anuncios de un usuario, indexados por su id (del más reciente al más antiguo). */
function anunciosDeUsuario(int $idUsuario): array
{
    $lista = [];
    foreach (consultar(SQL_ANUNCIOS . ' WHERE a.Usuario = ? ORDER BY a.FRegistro DESC', 'i', [$idUsuario]) as $f) {
        $anuncio = filaAAnuncio($f);
        $lista[$anuncio['id']] = $anuncio;
    }
    return $lista;
}

/** Anuncios del usuario que ha iniciado sesión, indexados por su id. */
function anunciosDelUsuario(): array
{
    $id = idUsuarioActual();
    return $id === null ? [] : anunciosDeUsuario($id);
}

/** Lista de anuncios del usuario para los <select> (id => "Título (Ciudad)"). */
function opcionesAnuncios(): array
{
    $opciones = [];
    foreach (anunciosDelUsuario() as $id => $anuncio) {
        $opciones[$id] = "{$anuncio['titulo']} ({$anuncio['ciudad']})";
    }
    return $opciones;
}

/** Anuncios cuyos identificadores están en $ids, en el mismo orden (los que no existen se omiten). */
function anunciosPorIds(array $ids): array
{
    $ids = array_values(array_filter($ids, 'is_int'));
    if (!$ids) {
        return [];
    }
    $marcadores = implode(',', array_fill(0, count($ids), '?'));
    $porId = [];
    foreach (consultar(SQL_ANUNCIOS . " WHERE a.IdAnuncio IN ($marcadores)", str_repeat('i', count($ids)), $ids) as $f) {
        $porId[(int) $f['IdAnuncio']] = filaAAnuncio($f);
    }
    $lista = [];
    foreach ($ids as $id) {
        if (isset($porId[$id])) {
            $lista[] = $porId[$id];
        }
    }
    return $lista;
}

/**
 * Búsqueda de anuncios. Todos los filtros son opcionales y ya vienen VALIDADOS:
 *   tipoAnuncio, tipoVivienda, pais (int) · ciudad (string) · precioDesde, precioHasta (float)
 *   fechaDesde, fechaHasta ('aaaa-mm-dd').
 * La consulta se construye añadiendo una condición con un marcador "?" por cada filtro: los valores
 * se pasan con bind_param, nunca se escriben dentro del SQL.
 * No distingue mayúsculas, minúsculas ni tildes porque la base de datos usa utf8mb4_unicode_ci.
 */
function buscarAnuncios(array $filtros): array
{
    $condiciones = [];
    $tipos = '';
    $valores = [];
    $anadir = function (string $condicion, string $tipo, $valor) use (&$condiciones, &$tipos, &$valores) {
        $condiciones[] = $condicion;
        $tipos .= $tipo;
        $valores[] = $valor;
    };

    if (isset($filtros['tipoAnuncio']))
        $anadir('a.TAnuncio = ?', 'i', $filtros['tipoAnuncio']);
    if (isset($filtros['tipoVivienda']))
        $anadir('a.TVivienda = ?', 'i', $filtros['tipoVivienda']);
    if (isset($filtros['pais']))
        $anadir('a.Pais = ?', 'i', $filtros['pais']);
    if (isset($filtros['ciudad']) && $filtros['ciudad'] !== '') {
        // "san juan" → '%san%juan%': encuentra "San Juan", "Playa de San Juan"...
        $palabras = preg_split('/\s+/u', $filtros['ciudad'], -1, PREG_SPLIT_NO_EMPTY);
        $patron = '%' . implode('%', array_map('escaparLike', $palabras)) . '%';
        $anadir('a.Ciudad LIKE ?', 's', $patron);
    }
    if (isset($filtros['precioDesde']))
        $anadir('a.Precio >= ?', 'd', $filtros['precioDesde']);
    if (isset($filtros['precioHasta']))
        $anadir('a.Precio <= ?', 'd', $filtros['precioHasta']);
    if (isset($filtros['fechaDesde']))
        $anadir('a.FRegistro >= ?', 's', $filtros['fechaDesde'] . ' 00:00:00');
    if (isset($filtros['fechaHasta']))
        $anadir('a.FRegistro <= ?', 's', $filtros['fechaHasta'] . ' 23:59:59');

    $sql = SQL_ANUNCIOS . ($condiciones ? ' WHERE ' . implode(' AND ', $condiciones) : '')
        . ' ORDER BY a.FRegistro DESC';
    return array_map('filaAAnuncio', consultar($sql, $tipos, $valores));
}

// ---------- Búsqueda rápida ----------

/** Pasa un texto a minúsculas y le quita las tildes (para comparar palabras). */
function normalizarTexto(string $texto): string
{
    $texto = mb_strtolower(trim($texto), 'UTF-8');
    return strtr($texto, [
        'á' => 'a',
        'é' => 'e',
        'í' => 'i',
        'ó' => 'o',
        'ú' => 'u',
        'ü' => 'u',
        'à' => 'a',
        'è' => 'e',
        'ì' => 'i',
        'ò' => 'o',
        'ù' => 'u',
        'ñ' => 'n',
        'ç' => 'c'
    ]);
}

/**
 * Si las primeras palabras de $palabras son el nombre de un elemento de $lista (id => nombre),
 * las quita de $palabras y devuelve el id. Admite el plural ("locales", "garajes", "viviendas").
 * Si hay varias coincidencias, se queda con la de más palabras ("obra nueva").
 */
function extraerDeLista(array &$palabras, array $lista): ?int
{
    $mejorId = null;
    $mejorLongitud = 0;
    foreach ($lista as $id => $nombre) {
        $partes = explode(' ', normalizarTexto($nombre));
        $n = count($partes);
        if ($n > count($palabras) || $n <= $mejorLongitud) {
            continue;
        }
        $coincide = true;
        foreach ($partes as $i => $parte) {
            $palabra = $palabras[$i];
            if ($palabra !== $parte && $palabra !== $parte . 's' && $palabra !== $parte . 'es') {
                $coincide = false;
                break;
            }
        }
        if ($coincide) {
            $mejorId = (int) $id;
            $mejorLongitud = $n;
        }
    }
    if ($mejorId !== null) {
        array_splice($palabras, 0, $mejorLongitud);
    }
    return $mejorId;
}

/**
 * Interpreta el texto de la búsqueda rápida. Los términos van siempre en el mismo orden:
 *   [tipo de vivienda] [tipo de anuncio] [ciudad]
 * Cada término es opcional y se ignoran las palabras "un", "una", "en" y "de". Ejemplos:
 *   "oficina"                        → tipo de vivienda
 *   "garaje alquiler"                → tipo de vivienda + tipo de anuncio
 *   "Local de alquiler en Alicante"  → tipo de vivienda + tipo de anuncio + ciudad
 *   "alquiler alicante"              → tipo de anuncio + ciudad
 * Devuelve los filtros para buscarAnuncios().
 */
function interpretarBusquedaRapida(string $texto): array
{
    $palabras = preg_split('/\s+/u', normalizarTexto($texto), -1, PREG_SPLIT_NO_EMPTY);
    $palabras = array_values(array_filter($palabras, fn($p) => !in_array($p, ['un', 'una', 'en', 'de'], true)));

    $filtros = [];
    $tipoVivienda = extraerDeLista($palabras, tiposVivienda());
    if ($tipoVivienda !== null) {
        $filtros['tipoVivienda'] = $tipoVivienda;
    }
    $tipoAnuncio = extraerDeLista($palabras, tiposAnuncio());
    if ($tipoAnuncio !== null) {
        $filtros['tipoAnuncio'] = $tipoAnuncio;
    }
    if ($palabras) {
        $filtros['ciudad'] = implode(' ', $palabras);
    }
    return $filtros;
}

// ---------- Presentación ----------

/**
 * Muestra un listado de anuncios en tarjetas (.anuncio): foto, título, ciudad, país, fecha y precio.
 *   $pagina  Página a la que enlaza cada anuncio (se le añade ?id=N).
 *   $nivel   Etiqueta del título de cada tarjeta (h2 o h3, según la jerarquía de la página).
 */
function listaAnuncios(array $anuncios, string $pagina = 'detalle-anuncio.php', string $nivel = 'h3'): void
{
    echo "<ul>\n";
    foreach ($anuncios as $a) {
        $href = $pagina . '?id=' . (int) $a['id'];
        ?>
        <li>
            <article class="anuncio">
                <p><img src="<?= e($a['foto']) ?>" alt="<?= e($a['alt']) ?>" width="200"></p>
                <<?= $nivel ?>><a href="<?= e($href) ?>"><?= e($a['titulo']) ?></a></<?= $nivel ?>>
                <p><i class="fa-solid fa-location-dot" aria-hidden="true"></i><?= e($a['ciudad']) ?>, <?= e($a['pais']) ?></p>
                <p><i class="fa-regular fa-calendar" aria-hidden="true"></i>Publicado el <time
                        datetime="<?= e(substr($a['fecha'], 0, 10)) ?>"><?= e(formatearFecha($a['fecha'])) ?></time></p>
                <p><?= e(precioAnuncio($a)) ?></p>
            </article>
        </li>
        <?php
    }
    echo "</ul>\n";
}

/** Valor de una característica (puede no tener sentido para algunos inmuebles, como un garaje). */
function caracteristica($valor, string $unidad = ''): string
{
    if ($valor === null || $valor === '') {
        return '—';
    }
    $numero = (float) $valor;
    $texto = floor($numero) == $numero ? number_format($numero, 0, ',', '.') : number_format($numero, 2, ',', '.');
    return $texto . $unidad;
}

/**
 * Muestra toda la información de un anuncio (columna principal + columna de características):
 * tipo de anuncio, tipo de vivienda, foto principal en grande, título, texto, fecha, ciudad, país,
 * precio, características, miniaturas de las fotos y usuario que lo ha publicado.
 * Es el código común de "Detalle anuncio" (pública) y "Ver anuncio" (privada).
 *   $privada  false → "Detalle anuncio": enlaces al perfil del anunciante, enviar mensaje y ver fotos.
 *             true  → "Ver anuncio": enlaces para gestionar el anuncio (fotos, mensajes, añadir foto).
 */
function fichaAnuncio(array $a, bool $privada = false): void
{
    $c = $a['caracteristicas'];
    $paginaFotos = ($privada ? 'ver-fotos-privada.php' : 'ver-fotos.php') . '?id=' . (int) $a['id'];
    ?>
    <article>
        <p><?= e($a['tipoAnuncio']) ?> &middot; <?= e($a['tipoVivienda']) ?></p>
        <h1><?= e($a['titulo']) ?></h1>
        <p><img src="<?= e($a['foto']) ?>" alt="<?= e($a['altFoto']) ?>" width="400"></p>
        <p><?= nl2br(e($a['texto'])) ?></p>
        <p><i class="fa-regular fa-calendar" aria-hidden="true"></i>Publicado el <time
                datetime="<?= e(substr($a['fecha'], 0, 10)) ?>"><?= e(formatearFecha($a['fecha'])) ?></time></p>
        <p><i class="fa-solid fa-location-dot" aria-hidden="true"></i><?= e($a['ciudad']) ?>, <?= e($a['pais']) ?></p>
        <p><?= e(precioAnuncio($a)) ?></p>
        <h2>Fotos (<?= count($a['fotos']) ?>)</h2>
        <?php if (!$a['fotos']): ?>
            <p>Este anuncio todavía no tiene más fotos.</p>
        <?php else: ?>
            <ul>
                <?php foreach ($a['fotos'] as $foto): ?>
                    <li><a href="<?= e($paginaFotos) ?>"><img src="<?= e($foto['src']) ?>" alt="<?= e($foto['alt']) ?>"
                                width="120"></a></li>
                <?php endforeach; ?>
            </ul>
            <p><a href="<?= e($paginaFotos) ?>"><i class="fa-solid fa-images" aria-hidden="true"></i>Ver todas las fotos</a></p>
        <?php endif; ?>
    </article>
    <aside>
        <h2>Características</h2>
        <table>
            <thead>
                <tr>
                    <th scope="col">Característica</th>
                    <th scope="col">Valor</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <th scope="row">Superficie</th>
                    <td><?= caracteristica($c['superficie'], ' m²') ?></td>
                </tr>
                <tr>
                    <th scope="row">Número de habitaciones</th>
                    <td><?= caracteristica($c['habitaciones']) ?></td>
                </tr>
                <tr>
                    <th scope="row">Número de baños</th>
                    <td><?= caracteristica($c['banos']) ?></td>
                </tr>
                <tr>
                    <th scope="row">Planta</th>
                    <td><?= caracteristica($c['planta']) ?></td>
                </tr>
                <tr>
                    <th scope="row">Año de construcción</th>
                    <td><?= $c['anio'] === null ? '—' : (int) $c['anio'] ?></td>
                </tr>
            </tbody>
        </table>
        <h2>Anunciante</h2>
        <p><a href="perfil-usuario.php?id=<?= (int) $a['idUsuario'] ?>"><i class="fa-solid fa-circle-user"
                    aria-hidden="true"></i><?= e($a['usuario']) ?></a></p>
        <?php if ($privada): ?>
            <h2>Gestión del anuncio</h2>
            <p><a href="ver-fotos-privada.php?id=<?= (int) $a['id'] ?>"><i class="fa-solid fa-images" aria-hidden="true"></i>Ver
                    las fotos del anuncio</a></p>
            <p><a href="mensajes-anuncio.php?id=<?= (int) $a['id'] ?>"><i class="fa-solid fa-envelope"
                        aria-hidden="true"></i>Ver los mensajes recibidos</a></p>
            <p><a href="anadir-foto.php?anuncio=<?= (int) $a['id'] ?>"><i class="fa-solid fa-camera"
                        aria-hidden="true"></i>Añadir una foto a este anuncio</a></p>
            <p><a href="modificar-anuncio.php?id=<?= (int) $a['id'] ?>"><i class="fa-solid fa-pen"
                        aria-hidden="true"></i>Modificar el anuncio</a></p>
            <p><a href="eliminar-anuncio.php?id=<?= (int) $a['id'] ?>"><i class="fa-solid fa-trash"
                        aria-hidden="true"></i>Eliminar el anuncio</a></p>
            <p><a href="mis-anuncios.php"><i class="fa-solid fa-rectangle-list" aria-hidden="true"></i>Volver a mis anuncios</a>
            </p>
        <?php elseif ($a['idUsuario'] !== idUsuarioActual()): ?>
            <p><a href="enviar-mensaje.php?anuncio=<?= (int) $a['id'] ?>"><i class="fa-solid fa-paper-plane"
                        aria-hidden="true"></i>Enviar mensaje al anunciante</a></p>
        <?php else: ?>
            <p>Este anuncio es tuyo. <a href="ver-anuncio.php?id=<?= (int) $a['id'] ?>">Gestionarlo desde tu cuenta</a></p>
        <?php endif; ?>
    </aside>
    <?php
}

/** Resumen de un anuncio (foto, título, tipo, ciudad, país, precio y fecha) para las páginas de fotos y mensajes. */
function resumenAnuncio(array $a, string $enlace): void
{
    ?>
    <section class="conBorde resumen-anuncio">
        <p><img src="<?= e($a['foto']) ?>" alt="<?= e($a['altFoto']) ?>" width="160"></p>
        <div>
            <h2><a href="<?= e($enlace) ?>"><?= e($a['titulo']) ?></a></h2>
            <p><?= e($a['tipoAnuncio']) ?> &middot; <?= e($a['tipoVivienda']) ?></p>
            <p><i class="fa-solid fa-location-dot" aria-hidden="true"></i><?= e($a['ciudad']) ?>, <?= e($a['pais']) ?></p>
            <p><i class="fa-regular fa-calendar" aria-hidden="true"></i>Publicado el <?= e(formatearFecha($a['fecha'])) ?>
                por <?= e($a['usuario']) ?></p>
            <p><strong><?= e(precioAnuncio($a)) ?></strong></p>
        </div>
    </section>
    <?php
}
