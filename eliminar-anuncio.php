<?php
/*
 * PRÁCTICA 10 - "Eliminar anuncio" (parte privada): página de CONFIRMACIÓN antes de borrar un anuncio
 * propio. Muestra el anuncio y lo que se borrará con él. El borrado lo hace respuesta-eliminar-anuncio.php.
 */
require_once 'includes/funciones.php';
requerirAcceso();
require_once 'includes/anuncios.php';

$anuncio = anuncioDelUsuario(leerId('id'));
if ($anuncio === null) {
    http_response_code(404);
} else {
    $nMensajes = (int) consultarValor('SELECT COUNT(*) FROM Mensajes WHERE Anuncio = ?', 'i', [$anuncio['id']]);
    $nSolicitudes = (int) consultarValor('SELECT COUNT(*) FROM Solicitudes WHERE Anuncio = ?', 'i', [$anuncio['id']]);
}

$titulo = 'Eliminar anuncio';
$zona = 'privada';
require_once 'includes/cabecera.php';
require_once 'includes/inicio.php';
?>
<main id="contenido">
    <?php if (!$anuncio): ?>
        <h1>Anuncio no encontrado</h1>
        <p>El anuncio que quieres eliminar no existe o no es tuyo.</p>
        <p><a href="mis-anuncios.php">Volver a mis anuncios</a></p>
    <?php else: ?>
        <h1>¿Eliminar este anuncio?</h1>
        <?php resumenAnuncio($anuncio, 'ver-anuncio.php?id=' . $anuncio['id']); ?>
        <div class="resumen-errores" role="note">
            <h2><i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i>Esta operación no se puede deshacer</h2>
            <p>Se borrará el anuncio junto con sus <strong><?= count($anuncio['fotos']) ?></strong>
                foto<?= count($anuncio['fotos']) === 1 ? '' : 's' ?>, los <strong><?= $nMensajes ?></strong>
                mensaje<?= $nMensajes === 1 ? '' : 's' ?> recibidos y las <strong><?= $nSolicitudes ?></strong>
                solicitud<?= $nSolicitudes === 1 ? '' : 'es' ?> de folleto. Los ficheros de las fotos se borrarán
                también del servidor.</p>
        </div>
        <form action="respuesta-eliminar-anuncio.php" method="post" <?= novalidate() ?>>
            <?= campoCSRF() ?>
            <input type="hidden" name="id" value="<?= (int) $anuncio['id'] ?>">
            <p class="botones">
                <button type="submit" class="peligro"><i class="fa-solid fa-trash" aria-hidden="true"></i>Sí, eliminar
                    el anuncio</button>
                <a class="boton secundario" href="ver-anuncio.php?id=<?= (int) $anuncio['id'] ?>">No, volver al anuncio</a>
            </p>
        </form>
    <?php endif; ?>
</main>
<?php require_once 'includes/pie.php'; ?>
