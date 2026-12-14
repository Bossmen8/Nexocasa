<?php
/*
 * OPTATIVA PHP (TRATAMIENTO DE IMÁGENES) - Código común de las dos páginas "Ver fotos" (pública y privada).
 * Variables que tiene que definir la página: $anuncio (sin fotos, o null) y $privada (bool).
 */
require_once __DIR__ . '/paginacion.php';
require_once __DIR__ . '/gd.php';

if ($anuncio === null) {
    http_response_code(404);
    $fotos = [];
} else {
    $paginacion = paginar($anuncio['nFotos']);
    $fotos = paginaFotosAnuncio($anuncio['id'], $paginacion['porPagina'], $paginacion['offset']);
}
$url = opt($privada ? 'imagenes/ver-fotos-privada.php' : 'imagenes/ver-fotos.php');
$enlaceAnuncio = $anuncio ? (($privada ? 'ver-anuncio.php' : 'detalle-anuncio.php') . '?id=' . $anuncio['id']) : '';

$titulo = $anuncio ? 'Fotos de ' . $anuncio['titulo'] : 'Anuncio no encontrado';
require_once RAIZ_APP . '/includes/cabecera.php';
require_once RAIZ_APP . '/includes/inicio.php';
?>
<main id="contenido">
<?php if (!$anuncio): ?>
<h1>Anuncio no encontrado</h1>
<p>El anuncio que buscas no existe<?= $privada ? ' o no es tuyo' : '' ?>.</p>
<p><a href="<?= e($privada ? opt('imagenes/mis-anuncios.php') : 'index.php') ?>">Volver</a></p>
<?php else: ?>
<h1>Fotos del anuncio</h1>
<?php resumenAnuncio(['foto' => urlMiniatura($anuncio['fichero'], 160, 160)] + $anuncio, $enlaceAnuncio); ?>
<h2>Este anuncio tiene <?= $anuncio['nFotos'] ?> foto<?= $anuncio['nFotos'] === 1 ? '' : 's' ?></h2>
<?php if (!$fotos): ?>
<p>Todavía no se ha añadido ninguna foto a este anuncio.</p>
<?php else: ?>
<?php navegacionPaginas($paginacion, $url, 'Fotos', ['id' => $anuncio['id']]); ?>
<ul class="galeria galeria-miniaturas">
<?php foreach ($fotos as $foto):
    $miniatura = urlMiniatura($foto['Foto']);
    $original = rutaFoto($foto['Foto']); ?>
<li>
<figure>
<a href="<?= e($original) ?>" title="Ver la foto a tamaño original"><img src="<?= e($miniatura) ?>" alt="<?= e($foto['Alternativo']) ?>"<?= atributosMedidas($miniatura) ?>></a>
<figcaption><?= e($foto['Titulo']) ?>
<?php if ($foto['Foto'] === $anuncio['fichero'] && $foto['Alternativo'] === $anuncio['altFoto']): ?>
<small>(foto principal)</small>
<?php endif; ?>
</figcaption>
</figure>
<?php if ($privada): ?>
<p><a href="eliminar-foto.php?id=<?= (int) $foto['IdFoto'] ?>"><i class="fa-solid fa-trash" aria-hidden="true"></i>Eliminar esta foto</a></p>
<?php endif; ?>
</li>
<?php endforeach; ?>
</ul>
<?php navegacionPaginas($paginacion, $url, 'Fotos', ['id' => $anuncio['id']]); ?>
<?php endif; ?>
<p>
<a href="<?= e($enlaceAnuncio) ?>"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i>Volver al anuncio</a>
<?php if ($privada): ?>
· <a href="<?= e(opt('imagenes/subir-fotos.php?anuncio=' . $anuncio['id'])) ?>"><i class="fa-solid fa-images" aria-hidden="true"></i>Subir fotos a este anuncio</a>
<?php endif; ?>
</p>
<?php endif; ?>
</main>
<?php require_once RAIZ_APP . '/includes/pie.php'; ?>
