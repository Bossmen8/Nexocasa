<?php
/*
 * "Crear anuncio" (parte privada). PRÁCTICA 10: el formulario es el mismo que el de modificar
 * (includes/formulario-anuncio.php) y se envía a respuesta-crear-anuncio.php, que hace el INSERT.
 * Si hay errores, se vuelve aquí con los errores y lo escrito (flashdata).
 */
require_once 'includes/funciones.php';
requerirAcceso();
require_once 'includes/validacion-anuncio.php';

$flash = leerFlash('anuncio', []);
$errores = erroresDeFlash($flash['errores'] ?? []);
$v = valoresEscritosAnuncio(is_array($flash['datos'] ?? null) ? $flash['datos'] : []);
if (!$errores) {
    $v['pais'] = idPaisPorDefecto();
}

$titulo = 'Crear anuncio';
$zona = 'privada';
require_once 'includes/cabecera.php';
require_once 'includes/inicio.php';
?>
<main id="contenido">
    <h1>Crear un anuncio nuevo</h1>
    <p>Los campos marcados con un asterisco (*) son obligatorios. Cuando lo hayas creado podrás añadirle fotos.</p>
    <?php
    $modo = 'crear';
    $accion = 'respuesta-crear-anuncio.php';
    require 'includes/formulario-anuncio.php';
    ?>
</main>
<?php require_once 'includes/pie.php'; ?>
