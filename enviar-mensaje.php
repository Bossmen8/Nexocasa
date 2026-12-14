<?php
/*
 * Formulario para enviar un mensaje al anunciante. Envía los datos por POST a respuesta-enviar-mensaje.php.
 * Práctica 9: los tipos de mensaje salen de la tabla TiposMensajes y el anuncio (?anuncio=N) se
 * comprueba en la base de datos.
 */
require_once 'includes/funciones.php';
requerirAcceso();   // práctica 8: página protegida, sin sesión redirige a index.php
require_once 'includes/listas.php';
require_once 'includes/anuncios.php';

$anuncio = obtenerAnuncio(leerId('anuncio'));
if ($anuncio === null) {
    http_response_code(404);
}

$titulo = 'Enviar mensaje';
require_once 'includes/cabecera.php';
require_once 'includes/inicio.php';
?>
<main id="contenido">
<h1>Enviar mensaje al anunciante</h1>
<?php if ($anuncio === null): ?>
<p>No se ha indicado el anuncio o el anuncio no existe. Para enviar un mensaje, abre un anuncio y pulsa «Enviar mensaje al anunciante».</p>
<p><a href="index.php">Volver a la página principal</a></p>
<?php elseif ($anuncio['idUsuario'] === idUsuarioActual()): ?>
<p>Este anuncio es tuyo: no puedes enviarte un mensaje a ti mismo.</p>
<p><a href="ver-anuncio.php?id=<?= (int) $anuncio['id'] ?>">Ver el anuncio en tu cuenta</a></p>
<?php else: ?>
<p>Anuncio: <a href="detalle-anuncio.php?id=<?= (int) $anuncio['id'] ?>"><?= e($anuncio['titulo']) ?></a> · Anunciante: <?= e($anuncio['usuario']) ?></p>
<p>Los campos marcados con un asterisco (*) son obligatorios.</p>
<form class="conBorde" action="respuesta-enviar-mensaje.php" method="post"<?= novalidate() ?>>
<input type="hidden" name="anuncio" value="<?= (int) $anuncio['id'] ?>">
<?= campoCSRF() ?>
<fieldset>
<legend>Tipo de mensaje *</legend>
<?= radios('tipo-mensaje', tiposMensaje()) ?>
</fieldset>
<p>
<label for="texto-mensaje">Texto *</label><br>
<textarea id="texto-mensaje" name="texto-mensaje" rows="6" cols="50"<?= limite(4000) ?><?= obligatorio() ?>></textarea>
</p>
<p><button type="submit"><i class="fa-solid fa-paper-plane" aria-hidden="true"></i>Enviar mensaje</button></p>
</form>
<?php endif; ?>
</main>
<?php require_once 'includes/pie.php'; ?>
