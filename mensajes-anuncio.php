<?php
/*
 * PRÁCTICA 9 - "Mensajes" (parte privada): todos los mensajes recibidos en un anuncio del usuario,
 * con el número total y la información básica del anuncio. Recibe el anuncio por la URL: ?id=N
 * Solo se muestran si el anuncio es del usuario de la sesión.
 */
require_once 'includes/funciones.php';
requerirAcceso();
require_once 'includes/anuncios.php';
require_once 'includes/mensajes.php';

$anuncio = anuncioDelUsuario(leerId('id'));
if ($anuncio === null) {
    http_response_code(404);
}
$mensajes = $anuncio ? mensajesDeAnuncio($anuncio['id']) : [];

$titulo = 'Mensajes del anuncio';
$zona = 'privada';
require_once 'includes/cabecera.php';
require_once 'includes/inicio.php';
?>
<main id="contenido">
<?php if (!$anuncio): ?>
<h1>Anuncio no encontrado</h1>
<p>El anuncio que buscas no existe o no es tuyo.</p>
<p><a href="mis-anuncios.php">Volver a mis anuncios</a></p>
<?php else: ?>
<h1>Mensajes recibidos en el anuncio</h1>
<?php resumenAnuncio($anuncio, 'ver-anuncio.php?id=' . $anuncio['id']); ?>
<p>Este anuncio ha recibido <strong><?= count($mensajes) ?></strong> mensaje<?= count($mensajes) === 1 ? '' : 's' ?>.</p>
<?php tablaMensajes($mensajes, 'Mensajes recibidos', 'origen', false); ?>
<p><a href="ver-anuncio.php?id=<?= (int) $anuncio['id'] ?>"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i>Volver al anuncio</a> · <a href="mis-mensajes.php">Todos mis mensajes</a></p>
<?php endif; ?>
</main>
<?php require_once 'includes/pie.php'; ?>
