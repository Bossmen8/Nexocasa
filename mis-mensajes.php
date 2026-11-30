<?php
/*
 * "Mis mensajes" (parte privada).
 * Práctica 9: lista todos los mensajes del usuario leídos de la tabla Mensajes, agrupados en
 * enviados (UsuOrigen = usuario) y recibidos (UsuDestino = usuario), con el número total de cada grupo.
 */
require_once 'includes/funciones.php';
requerirAcceso();   // práctica 8: página protegida, sin sesión redirige a index.php
require_once 'includes/mensajes.php';

$enviados = mensajesEnviados(idUsuarioActual());
$recibidos = mensajesRecibidos(idUsuarioActual());

$titulo = 'Mis mensajes';
$zona = 'privada';
require_once 'includes/cabecera.php';
require_once 'includes/inicio.php';
?>
<main id="contenido">
<h1>Mis mensajes</h1>
<p>Has enviado <strong><?= count($enviados) ?></strong> mensaje<?= count($enviados) === 1 ? '' : 's' ?> y has recibido <strong><?= count($recibidos) ?></strong>.</p>

<section>
<h2>Mensajes enviados</h2>
<?php tablaMensajes($enviados, 'Mensajes enviados', 'destino'); ?>
</section>

<section>
<h2>Mensajes recibidos</h2>
<?php tablaMensajes($recibidos, 'Mensajes recibidos', 'origen'); ?>
</section>
</main>
<?php require_once 'includes/pie.php'; ?>
