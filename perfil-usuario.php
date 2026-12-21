<?php
/*
 * PRÁCTICA 9 - "Perfil usuario" (parte pública restringida): perfil público de un usuario
 * (nombre de usuario, foto y fecha de incorporación) y un listado simplificado de sus anuncios.
 * Recibe el usuario por la URL: ?id=N (IdUsuario). No se muestran datos privados (email, fecha de
 * nacimiento...).
 */
require_once 'includes/funciones.php';
requerirAcceso();
require_once 'includes/anuncios.php';

$idUsuario = leerId('id');
$perfil = $idUsuario === null ? null
    : consultarFila('SELECT IdUsuario, NomUsuario, Foto, FRegistro FROM Usuarios WHERE IdUsuario = ?', 'i', [$idUsuario]);
if ($perfil === null) {
    http_response_code(404);
}
$anuncios = $perfil ? anunciosDeUsuario((int) $perfil['IdUsuario']) : [];

$titulo = $perfil ? 'Perfil de ' . $perfil['NomUsuario'] : 'Usuario no encontrado';
require_once 'includes/cabecera.php';
require_once 'includes/inicio.php';
?>
<main id="contenido">
<?php if (!$perfil): ?>
<h1>Usuario no encontrado</h1>
<p>El usuario que buscas no existe o el enlace no es correcto.</p>
<p><a href="index.php">Volver a la página principal</a></p>
<?php else: ?>
<section class="conBorde perfil">
<?php [$rutaFotoPerfil, $altFotoPerfil] = fotoPerfil($perfil['Foto'], $perfil['NomUsuario']); // práctica 11 ?>
<p><img src="<?= e($rutaFotoPerfil) ?>" alt="<?= e($altFotoPerfil) ?>" width="120" height="120"></p>
<div>
<h1><?= e($perfil['NomUsuario']) ?></h1>
<p><i class="fa-regular fa-calendar" aria-hidden="true"></i>Miembro de Nexocasa desde el <time datetime="<?= e(substr($perfil['FRegistro'], 0, 10)) ?>"><?= e(formatearFecha($perfil['FRegistro'])) ?></time></p>
<?php if ((int) $perfil['IdUsuario'] === idUsuarioActual()): ?>
<p>Este es tu perfil público: así lo ven los demás usuarios. <a href="mis-datos.php">Ver mis datos</a></p>
<?php endif; ?>
</div>
</section>
<h2>Anuncios de <?= e($perfil['NomUsuario']) ?> (<?= count($anuncios) ?>)</h2>
<?php if (!$anuncios): ?>
<p>Este usuario todavía no ha publicado ningún anuncio.</p>
<?php else: ?>
<ul class="lista-simple">
<?php foreach ($anuncios as $a): ?>
<li><a href="detalle-anuncio.php?id=<?= (int) $a['id'] ?>"><?= e($a['titulo']) ?></a> — <?= e($a['tipoAnuncio']) ?> · <?= e($a['ciudad']) ?>, <?= e($a['pais']) ?> · <strong><?= e(precioAnuncio($a)) ?></strong></li>
<?php endforeach; ?>
</ul>
<?php endif; ?>
<?php endif; ?>
</main>
<?php require_once 'includes/pie.php'; ?>
