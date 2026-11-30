<?php
/*
 * "Ver anuncio" (parte privada): toda la información de un anuncio del usuario y un enlace
 * a anadir-foto.php?anuncio=N para añadirle una foto. Recibe el identificador por la URL: ?id=N
 * Práctica 9: se lee de la base de datos y SOLO se muestra si el anuncio es del usuario de la sesión
 * (comparte fichaAnuncio() con detalle-anuncio.php).
 */
require_once 'includes/funciones.php';
requerirAcceso();   // práctica 8: página protegida, sin sesión redirige a index.php
require_once 'includes/anuncios.php';

$anuncio = anuncioDelUsuario(leerId('id'));
if ($anuncio === null) {
    http_response_code(404);
}

$titulo = $anuncio['titulo'] ?? 'Anuncio no encontrado';
$zona = 'privada';
require_once 'includes/cabecera.php';
require_once 'includes/inicio.php';
?>
<main id="contenido" class="columnas">
<?php if ($anuncio): ?>
<?php fichaAnuncio($anuncio, true); ?>
<?php else: ?>
<h1>Anuncio no encontrado</h1>
<p>El anuncio que buscas no existe o no es tuyo.</p>
<p><a href="mis-anuncios.php">Volver a mis anuncios</a></p>
<?php endif; ?>
</main>
<?php require_once 'includes/pie.php'; ?>
