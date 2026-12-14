<?php
/*
 * PRÁCTICA 10 - "Modificar anuncio" (parte privada): el mismo formulario que "Crear anuncio"
 * (includes/formulario-anuncio.php) con los datos actuales del anuncio. Solo se puede modificar un
 * anuncio propio. Se envía a respuesta-modificar-anuncio.php.
 */
require_once 'includes/funciones.php';
requerirAcceso();
require_once 'includes/validacion-anuncio.php';

$idAnuncio = leerId('id');
$v = $idAnuncio === null ? null : valoresFormularioAnuncio($idAnuncio);
$errores = [];
if ($v === null) {
    http_response_code(404);
} else {
    // Si se vuelve de la respuesta con errores, se muestra lo que había escrito el usuario
    $flash = leerFlash('anuncio', []);
    if (($flash['id'] ?? null) === $idAnuncio) {
        $errores = erroresDeFlash($flash['errores'] ?? []);
        $v = valoresEscritosAnuncio(is_array($flash['datos'] ?? null) ? $flash['datos'] : []);
    }
}

$titulo = 'Modificar anuncio';
$zona = 'privada';
require_once 'includes/cabecera.php';
require_once 'includes/inicio.php';
?>
<main id="contenido">
    <?php if ($v === null): ?>
        <h1>Anuncio no encontrado</h1>
        <p>El anuncio que quieres modificar no existe o no es tuyo.</p>
        <p><a href="mis-anuncios.php">Volver a mis anuncios</a></p>
    <?php else: ?>
        <h1>Modificar el anuncio</h1>
        <p>Cambia lo que quieras y pulsa «Guardar cambios». Los campos marcados con un asterisco (*) son obligatorios.</p>
        <?php
        $modo = 'modificar';
        $accion = 'respuesta-modificar-anuncio.php';
        require 'includes/formulario-anuncio.php';
        ?>
    <?php endif; ?>
</main>
<?php require_once 'includes/pie.php'; ?>
