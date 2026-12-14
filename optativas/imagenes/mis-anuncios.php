<?php
/*
 * OPTATIVA PHP (TRATAMIENTO DE IMÁGENES) - "Mis anuncios" (parte privada).
 * Igual que mis-anuncios.php, pero:
 *   · La foto principal de cada anuncio es una MINIATURA generada con GD (y guardada en la caché).
 *   · El listado está PAGINADO: la consulta solo trae los anuncios de la página actual (LIMIT / OFFSET).
 *     Los anuncios por página se cambian en optativas/config/optativas.ini → ElementosPorPagina.
 * URL: ?pagina=N
 */
require_once __DIR__ . '/../comun/contexto.php';
requerirAcceso();
require_once __DIR__ . '/inc/consultas.php';
require_once __DIR__ . '/inc/paginacion.php';
require_once __DIR__ . '/inc/gd.php';

$idUsuario = idUsuarioActual();
$paginacion = paginar(contarAnunciosUsuario($idUsuario));
$anuncios = paginaAnunciosUsuario($idUsuario, $paginacion['porPagina'], $paginacion['offset']);
$total = $paginacion['total'];
$url = opt('imagenes/mis-anuncios.php');

$titulo = 'Mis anuncios';
$zona = 'privada';
require_once RAIZ_APP . '/includes/cabecera.php';
require_once RAIZ_APP . '/includes/inicio.php';
?>
<main id="contenido">
<h1>Mis anuncios</h1>
<p>Tienes <strong><?= $total ?></strong> anuncio<?= $total === 1 ? '' : 's' ?> publicado<?= $total === 1 ? '' : 's' ?>.</p>
<p>
<a href="crear-anuncio.php"><i class="fa-solid fa-circle-plus" aria-hidden="true"></i>Crear un anuncio nuevo</a> ·
<a href="<?= e(opt('imagenes/subir-fotos.php')) ?>"><i class="fa-solid fa-images" aria-hidden="true"></i>Subir varias fotos a la vez</a>
</p>
<?php if (!$anuncios): ?>
<p>Todavía no has publicado ningún anuncio.</p>
<?php else: ?>
<?php navegacionPaginas($paginacion, $url, 'Anuncios'); ?>
<table class="tabla-miniaturas">
<caption>Anuncios publicados: página <?= $paginacion['pagina'] ?> de <?= $paginacion['paginas'] ?></caption>
<thead>
<tr>
<th scope="col">Foto</th>
<th scope="col">Título</th>
<th scope="col">Ciudad</th>
<th scope="col">País</th>
<th scope="col">Precio</th>
<th scope="col">Publicado</th>
<th scope="col">Acciones</th>
</tr>
</thead>
<tbody>
<?php foreach ($anuncios as $id => $a):
    $miniatura = urlMiniatura($a['fichero']); ?>
<tr>
<td class="miniatura"><img src="<?= e($miniatura) ?>" alt="<?= e($a['altFoto']) ?>"<?= atributosMedidas($miniatura, 120) ?>></td>
<th scope="row"><a href="ver-anuncio.php?id=<?= $id ?>"><?= e($a['titulo']) ?></a></th>
<td><?= e($a['ciudad']) ?></td>
<td><?= e($a['pais']) ?></td>
<td><?= e(precioAnuncio($a)) ?></td>
<td><?= e(formatearFecha($a['fecha'])) ?></td>
<td>
<a href="ver-anuncio.php?id=<?= $id ?>">Ver</a> ·
<a href="<?= e(opt('imagenes/ver-fotos-privada.php?id=' . $id)) ?>">Fotos (<?= $a['nFotos'] ?>)</a> ·
<a href="mensajes-anuncio.php?id=<?= $id ?>">Mensajes</a> ·
<a href="<?= e(opt('imagenes/subir-fotos.php?anuncio=' . $id)) ?>">Subir fotos</a> ·
<a href="modificar-anuncio.php?id=<?= $id ?>">Modificar</a> ·
<a href="eliminar-anuncio.php?id=<?= $id ?>">Eliminar</a>
</td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
<?php navegacionPaginas($paginacion, $url, 'Anuncios'); ?>
<?php endif; ?>
</main>
<?php require_once RAIZ_APP . '/includes/pie.php'; ?>
