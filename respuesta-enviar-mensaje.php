<?php
/*
 * Respuesta al envío de un mensaje. Recibe los datos por POST desde enviar-mensaje.php.
 * Comprueba que el tipo de mensaje es uno de los permitidos y que el texto no está vacío.
 * Práctica 9: el tipo de mensaje se comprueba con la tabla TiposMensajes y el anuncio con la tabla
 * Anuncios.
 * PRÁCTICA 10: si todo es correcto, el mensaje se guarda en la tabla Mensajes (INSERT): el remitente es
 * el usuario de la sesión y el destinatario, el dueño del anuncio.
 */
require_once 'includes/funciones.php';
requerirAcceso();   // práctica 8: página protegida, sin sesión redirige a index.php
require_once 'includes/listas.php';
require_once 'includes/anuncios.php';

// Si se abre la página directamente (sin enviar el formulario), se vuelve al formulario
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirigir('enviar-mensaje.php');
}
comprobarCSRF('index.php');

$tipo  = leer($_POST, 'tipo-mensaje');
$texto = leer($_POST, 'texto-mensaje');
$idAnuncio = filter_var($_POST['anuncio'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$anuncio = obtenerAnuncio($idAnuncio === false ? null : $idAnuncio);
$idAnuncio = $anuncio['id'] ?? null;
$idTipo = idDeLista($tipo, tiposMensaje());

$errores = [];
if ($anuncio === null) {
    $errores[] = 'El anuncio no existe.';
} elseif ($anuncio['idUsuario'] === idUsuarioActual()) {
    $errores[] = 'No puedes enviar un mensaje a tu propio anuncio.';
}
if ($idTipo === null) {
    $errores[] = 'Debes elegir un tipo de mensaje válido.';
}
if ($texto === '') {
    $errores[] = 'Debes escribir el texto del mensaje.';
} elseif (mb_strlen($texto) > 4000) {
    $errores[] = 'El texto del mensaje no puede tener más de 4000 caracteres.';
}

if (!$errores) {
    ejecutar(
        'INSERT INTO Mensajes (TMensaje, Texto, Anuncio, UsuOrigen, UsuDestino) VALUES (?, ?, ?, ?, ?)',
        'isiii',
        [$idTipo, $texto, $anuncio['id'], idUsuarioActual(), $anuncio['idUsuario']]
    );
}

$titulo = $errores ? 'Error al enviar el mensaje' : 'Mensaje enviado';
require_once 'includes/cabecera.php';
require_once 'includes/inicio.php';
$volver = 'enviar-mensaje.php' . ($idAnuncio ? "?anuncio=$idAnuncio" : '');
?>
<main id="contenido">
<?php if ($errores): ?>
<h1>No se ha podido enviar el mensaje</h1>
<?php mostrarErrores($errores, 'Revisa estos datos'); ?>
<p><a href="<?= e($volver) ?>"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i>Volver al formulario</a></p>
<?php else: ?>
<h1>Mensaje enviado con éxito</h1>
<p>Anuncio: <?= e($anuncio['titulo']) ?> · Destinatario: <?= e($anuncio['usuario']) ?></p>
<p>Tipo de mensaje: <?= e(tiposMensaje()[$idTipo]) ?></p>
<p>Texto: <?= nl2br(e($texto)) ?></p>
<p>Lo encontrarás en <a href="mis-mensajes.php">Mis mensajes</a>, en los mensajes enviados.</p>
<?php if ($idAnuncio): ?>
<p><a href="detalle-anuncio.php?id=<?= $idAnuncio ?>">Volver al anuncio</a></p>
<?php endif; ?>
<?php endif; ?>
</main>
<?php require_once 'includes/pie.php'; ?>
