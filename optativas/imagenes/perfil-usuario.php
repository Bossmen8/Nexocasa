<?php
/*
 * OPTATIVA PHP (TRATAMIENTO DE IMÁGENES) - "Detalle usuario" (perfil público, parte pública restringida).
 * Igual que perfil-usuario.php, pero en el listado de los anuncios del usuario, además del título, se
 * muestra la foto principal de cada anuncio como MINIATURA (reducida con GD y guardada en la caché).
 * Opcional: la foto principal se muestra con el efecto de "montón de fotos" (Figura 2 del enunciado)
 * cuando el anuncio tiene fotos JPEG, PNG, GIF o WebP.
 * Recibe el usuario por la URL: ?id=N (IdUsuario).
 */
require_once __DIR__ . '/../comun/contexto.php';
requerirAcceso();
require_once __DIR__ . '/inc/consultas.php';
require_once __DIR__ . '/inc/gd.php';

$idUsuario = leerId('id');
$perfil = $idUsuario === null ? null
    : consultarFila('SELECT IdUsuario, NomUsuario, Foto, FRegistro FROM Usuarios WHERE IdUsuario = ?', 'i', [$idUsuario]);
if ($perfil === null) {
    http_response_code(404);
}
$anuncios = $perfil ? anunciosDeUsuario((int) $perfil['IdUsuario']) : [];
$ficheros = ficherosFotosDeAnuncios(array_keys($anuncios));

$titulo = $perfil ? 'Perfil de ' . $perfil['NomUsuario'] : 'Usuario no encontrado';
require_once RAIZ_APP . '/includes/cabecera.php';
require_once RAIZ_APP . '/includes/inicio.php';
?>
<main id="contenido">
<?php if (!$perfil): ?>
<h1>Usuario no encontrado</h1>
<p>El usuario que buscas no existe o el enlace no es correcto.</p>
<p><a href="index.php">Volver a la página principal</a></p>
<?php else: ?>
<section class="conBorde perfil">
<p><img src="<?= e(rutaFoto($perfil['Foto'], 'RutaFotosUsuarios')) ?>" alt="Foto de perfil de <?= e($perfil['NomUsuario']) ?>" width="120" height="120"></p>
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
<ul class="lista-miniaturas">
<?php foreach ($anuncios as $a):
    // Foto principal primero y después el resto de fotos del anuncio (para el montón)
    $fotosAnuncio = array_merge($a['fichero'] !== null ? [$a['fichero']] : [], $ficheros[$a['id']] ?? []);
    $monton = $a['fichero'] !== null ? urlMontonFotos($fotosAnuncio) : null;
    $src = $monton ?? urlMiniatura($a['fichero']);
?>
<li>
<article class="anuncio-miniatura">
<p class="<?= $monton ? 'monton' : 'miniatura' ?>"><img src="<?= e($src) ?>" alt="<?= e($a['alt']) ?>"<?= atributosMedidas($src) ?>></p>
<h3><a href="detalle-anuncio.php?id=<?= (int) $a['id'] ?>"><?= e($a['titulo']) ?></a></h3>
<p><?= e($a['tipoAnuncio']) ?> · <?= e($a['ciudad']) ?>, <?= e($a['pais']) ?></p>
<p><strong><?= e(precioAnuncio($a)) ?></strong></p>
</article>
</li>
<?php endforeach; ?>
</ul>
<?php endif; ?>
<?php endif; ?>
</main>
<?php require_once RAIZ_APP . '/includes/pie.php'; ?>
