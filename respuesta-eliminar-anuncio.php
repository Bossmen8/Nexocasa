<?php
/*
 * PRÁCTICA 10 - Respuesta a "Eliminar anuncio": borra el anuncio si es del usuario. Las claves ajenas
 * con ON DELETE CASCADE borran también sus fotos, mensajes y solicitudes de folleto.
 * Los ficheros de las fotos NO se borran todavía (próxima práctica).
 */
require_once 'includes/funciones.php';
requerirAcceso();
require_once 'includes/anuncios.php';
requerirPost('mis-anuncios.php');
comprobarCSRF('mis-anuncios.php');

$idAnuncio = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$anuncio = $idAnuncio === false ? null : anuncioDelUsuario($idAnuncio);
$filas = 0;
if ($anuncio !== null) {
    // Se vuelve a comprobar el dueño en el propio DELETE
    [$filas] = ejecutar('DELETE FROM Anuncios WHERE IdAnuncio = ? AND Usuario = ?', 'ii', [$idAnuncio, idUsuarioActual()]);
}

$titulo = $filas ? 'Anuncio eliminado' : 'No se ha eliminado el anuncio';
$zona = 'privada';
require_once 'includes/cabecera.php';
require_once 'includes/inicio.php';
?>
<main id="contenido">
    <?php if ($filas): ?>
        <h1>Anuncio eliminado</h1>
        <p class="aviso" role="status"><i class="fa-solid fa-circle-check" aria-hidden="true"></i>Se ha eliminado el
            anuncio <strong><?= e($anuncio['titulo']) ?></strong> con sus <?= count($anuncio['fotos']) ?>
            foto<?= count($anuncio['fotos']) === 1 ? '' : 's' ?>.</p>
    <?php else: ?>
        <h1>No se ha eliminado el anuncio</h1>
        <p>El anuncio no existe o no es tuyo.</p>
    <?php endif; ?>
    <p><a href="mis-anuncios.php"><i class="fa-solid fa-rectangle-list" aria-hidden="true"></i>Volver a mis anuncios</a></p>
</main>
<?php require_once 'includes/pie.php'; ?>
