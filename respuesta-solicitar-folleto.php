<?php
/*
 * PRÁCTICA 10 - Respuesta a "Solicitar folleto": valida los datos, CALCULA EL COSTE y guarda la
 * solicitud en la tabla Solicitudes (INSERT).
 *   · Número de fotos: las fotos del anuncio en la tabla Fotos.
 *   · Número de páginas: las fotos repartidas a [Folleto] FotosPorPagina (config.ini) por página
 *     (7 fotos y 3 por página → 3 páginas). Ver paginasFolleto() en includes/tarifas.php.
 *   · Coste total = coste de un folleto × número de copias (en céntimos para no perder precisión;
 *     se guarda en euros en el campo DECIMAL Coste).
 * Si hay errores, vuelve a solicitar-folleto.php con los errores y lo escrito (flashdata).
 */
require_once 'includes/funciones.php';
requerirAcceso();
require_once 'includes/filtrado.php';
require_once 'includes/tarifas.php';
requerirPost('solicitar-folleto.php');
comprobarCSRF('solicitar-folleto.php');

$p = fn(string $campo) => leer($_POST, $campo);
$e = [];

// ---------- Validación ----------
$idAnuncio = filter_var($p('anuncio'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$anuncio = $idAnuncio === false ? null : anuncioDelUsuario($idAnuncio);
if ($anuncio === null) {
    $e['anuncio'] = $p('anuncio') === '' ? 'Debes elegir el anuncio del folleto.' : 'El anuncio elegido no existe o no es tuyo.';
}
$e['texto-adicional'] = errorTexto($p('texto-adicional'), 'el texto adicional', 4000, false);
$e['nombre'] = errorTexto($p('nombre'), 'tu nombre', 200);
$e['email'] = errorEmail($p('email'));

$e['calle'] = errorTexto($p('calle'), 'la calle', 150);
$e['numero'] = errorTexto($p('numero'), 'el número de la calle', 10);
$e['piso'] = errorTexto($p('piso'), 'el piso', 10, false);
$e['puerta'] = errorTexto($p('puerta'), 'la puerta', 10, false);
$e['cp'] = $p('cp') === '' ? 'Debes escribir el código postal.'
    : (preg_match('/^[A-Za-z0-9][A-Za-z0-9 -]{2,9}$/', $p('cp')) ? null : 'El código postal no es válido (de 3 a 10 letras o números).');
$e['localidad'] = errorTexto($p('localidad'), 'la localidad', 100);
$e['provincia'] = isset(PROVINCIAS[$p('provincia')]) ? null : 'Debes elegir una provincia de la lista.';
[$pais, $e['pais-envio']] = validarDeLista($p('pais-envio'), paises(), 'el país');

$telefono = $p('telefono');
if ($telefono !== '' && (!preg_match('/^\+?[0-9 ]+$/', $telefono) || !preg_match('/^\+?(\d ?){9,15}$/', $telefono)
        || strlen($telefono) > 20)) {
    $e['telefono'] = 'El teléfono debe tener entre 9 y 15 cifras (puede empezar por + y llevar espacios).';
}
$color = $p('color-portada');
$e['color-portada'] = preg_match('/^#[0-9a-fA-F]{6}$/', $color) ? null : 'El color de la portada no es válido.';

[$copias, $e['num-copias']] = validarEntero($p('num-copias'), 'El número de copias', 1, 99, true);
[$dpi, $e['resolucion']] = validarEntero($p('resolucion'), 'La resolución', 150, 900, true);
if ($dpi !== null && $dpi % 150 !== 0) {
    $e['resolucion'] = 'La resolución debe ser 150, 300, 450, 600, 750 o 900 dpi.';
}
[$fecha, $e['fecha-recepcion']] = validarFechaOpcional($p('fecha-recepcion'), 'La fecha de recepción');
if ($fecha !== null && $fecha < date('Y-m-d')) {
    $e['fecha-recepcion'] = 'La fecha de recepción no puede ser anterior a hoy.';
}
$e['impresion-color'] = isset(MODOS_IMPRESION[$p('impresion-color')]) ? null : 'Indica si la impresión es a color o en blanco y negro.';
$e['impresion-precio'] = isset(SI_NO[$p('impresion-precio')]) ? null : 'Indica si se imprime el precio.';

$errores = array_filter($e);
if ($errores) {
    $campos = ['anuncio', 'texto-adicional', 'nombre', 'email', 'calle', 'numero', 'piso', 'puerta', 'cp', 'localidad',
               'provincia', 'pais-envio', 'telefono', 'color-portada', 'num-copias', 'resolucion', 'fecha-recepcion',
               'impresion-color', 'impresion-precio'];
    guardarFlash('folleto', ['errores' => $errores, 'datos' => array_combine($campos, array_map($p, $campos))]);
    redirigir('solicitar-folleto.php');
}

// ---------- Cálculo del coste ----------
$esColor = $p('impresion-color') === 'color';
$fotos = count($anuncio['fotos']);
$paginas = paginasFolleto($fotos);
$costeUnitario = costeFolleto($paginas, $fotos, $esColor, $dpi);
$costeTotal = $costeUnitario * $copias;

$direccion = implode(', ', array_filter([
    trim($p('calle') . ' ' . $p('numero')),
    trim(($p('piso') !== '' ? $p('piso') . 'º ' : '') . $p('puerta')),
    $p('cp'),
    $p('localidad'),
    PROVINCIAS[$p('provincia')],
    paises()[$pais],
], fn($parte) => $parte !== ''));

// ---------- INSERT ----------
[, $idSolicitud] = ejecutar(
    'INSERT INTO Solicitudes (Anuncio, Texto, Nombre, Email, Direccion, Telefono, Color, Copias, Resolucion,
                              Fecha, IColor, IPrecio, Coste)
     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
    'issssssiisiid',
    [$anuncio['id'], $p('texto-adicional') === '' ? null : $p('texto-adicional'), $p('nombre'), $p('email'),
     $direccion, $telefono === '' ? null : $telefono, strtolower($color), $copias, $dpi, $fecha,
     (int) $esColor, (int) ($p('impresion-precio') === 'si'), $costeTotal / 100]
);

$datos = [
    'Anuncio'                 => "{$anuncio['titulo']} ({$anuncio['ciudad']})",
    'Texto adicional'         => $p('texto-adicional'),
    'Nombre'                  => $p('nombre'),
    'Correo electrónico'      => $p('email'),
    'Dirección'               => $direccion,
    'Teléfono'                => $telefono,
    'Fecha de recepción'      => $fecha ? formatearFecha($fecha) : '',
    'Impresión a color'       => MODOS_IMPRESION[$p('impresion-color')],
    'Impresión del precio'    => SI_NO[$p('impresion-precio')],
];

$titulo = 'Solicitud de folleto registrada';
$zona = 'privada';
require_once 'includes/cabecera.php';
require_once 'includes/inicio.php';
?>
<main id="contenido">
    <h1>Solicitud de folleto publicitario registrada</h1>
    <p class="aviso" role="status"><i class="fa-solid fa-circle-check" aria-hidden="true"></i>Hemos guardado tu
        solicitud con el número <strong><?= $idSolicitud ?></strong>. Estos son sus datos:</p>
    <dl class="conBorde">
        <?php foreach ($datos as $nombre => $valor): ?>
            <dt><?= e($nombre) ?></dt>
            <dd><?= $valor === '' ? '(no indicado)' : nl2br(e($valor)) ?></dd>
        <?php endforeach; ?>
        <dt>Color de la portada</dt>
        <dd><input type="color" value="<?= e($color) ?>" disabled aria-label="Color de la portada"> (<?= e($color) ?>)</dd>
    </dl>

    <section class="conBorde">
        <h2>Coste del folleto</h2>
        <table>
            <caption>Desglose del coste</caption>
            <tr><th scope="row">Número de fotos del anuncio</th><td><?= $fotos ?></td></tr>
            <tr><th scope="row">Número de páginas (<?= fotosPorPagina() ?> fotos por página)</th><td><?= $paginas ?></td></tr>
            <tr><th scope="row">Impresión</th><td><?= $esColor ? 'Color' : 'Blanco y negro' ?>, <?= $dpi ?> dpi</td></tr>
            <tr><th scope="row">Coste de un folleto</th><td><?= centimosAEuros($costeUnitario) ?></td></tr>
            <tr><th scope="row">Número de copias</th><td>× <?= $copias ?></td></tr>
            <tr><th scope="row">Coste total</th><td><strong><?= centimosAEuros($costeTotal) ?></strong></td></tr>
        </table>
    </section>
    <p><a href="solicitar-folleto.php">Solicitar otro folleto</a> · <a href="menu-usuario.php">Ir a mi cuenta</a></p>
</main>
<?php require_once 'includes/pie.php'; ?>
