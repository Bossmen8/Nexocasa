<?php
/*
 * OPTATIVA PHP (TRATAMIENTO DE IMÁGENES) - "Subir fotos" (parte privada): subida MASIVA de fotos.
 *
 * El usuario elige el anuncio y selecciona varias fotos a la vez (<input type="file" multiple>).
 * Cargador AVANZADO con mejora progresiva:
 *   · Con JavaScript (js/subida.js): al elegir los archivos se muestra cada foto con una vista previa y
 *     dos campos para escribir su título y su texto alternativo.
 *   · Sin JavaScript funciona como el cargador SENCILLO: cada foto recibe como título el nombre de su
 *     archivo y un texto alternativo fijo por defecto (optativas/config/optativas.ini).
 * Los datos se envían a respuesta-subir-fotos.php, que guarda los ficheros e inserta las filas en Fotos.
 * Al volver (patrón POST/redirección/GET) se muestra aquí el resultado de cada foto.
 * URL: ?anuncio=N para que el anuncio aparezca ya elegido.
 */
require_once __DIR__ . '/../comun/contexto.php';
requerirAcceso();
require_once RAIZ_APP . '/includes/filtrado.php';   // erroresDeFlash(), claseError(), mensajeError()...
require_once RAIZ_APP . '/includes/anuncios.php';
require_once __DIR__ . '/inc/subida.php';

$flash = leerFlash('subida', []);
$errores = erroresDeFlash($flash['errores'] ?? []);
$resultado = is_array($flash['resultado'] ?? null) ? $flash['resultado'] : null;
$misAnuncios = opcionesAnuncios();
$elegido = (string) (leerId('anuncio') ?? ($flash['anuncio'] ?? ''));
if (!isset($misAnuncios[(int) $elegido])) {
    $elegido = '';
}
[$maxMB, $maxFotos] = limitesSubida();

$titulo = 'Subir fotos';
$zona = 'privada';
$scripts = [opt('imagenes/js/subida.js')];
require_once RAIZ_APP . '/includes/cabecera.php';
require_once RAIZ_APP . '/includes/inicio.php';
?>
<main id="contenido">
<h1>Subir varias fotos a un anuncio</h1>

<?php if ($resultado): ?>
<section class="conBorde resultado-subida" aria-labelledby="titulo-resultado">
<h2 id="titulo-resultado"><?= count($resultado['subidas']) ?> de <?= count($resultado['subidas']) + count($resultado['rechazadas']) ?> fotos subidas
al anuncio «<?= e($resultado['anuncio']) ?>»</h2>
<?php if ($resultado['subidas']): ?>
<ul class="galeria galeria-miniaturas">
<?php foreach ($resultado['subidas'] as $foto):
    $miniatura = urlMiniatura($foto['fichero']); ?>
<li><figure>
<img src="<?= e($miniatura) ?>" alt="<?= e($foto['alternativo']) ?>"<?= atributosMedidas($miniatura) ?>>
<figcaption><?= e($foto['titulo']) ?><?= $foto['principal'] ? ' <small>(foto principal)</small>' : '' ?>
<?= $foto['reducida'] ? '<br><small class="nota">Reducida a ' . e($foto['medidas']) . ' px</small>' : '' ?></figcaption>
</figure></li>
<?php endforeach; ?>
</ul>
<?php endif; ?>
<?php if ($resultado['rechazadas']): ?>
<?php mostrarErrores(array_map(fn($r) => '«' . $r['nombre'] . '»: ' . $r['error'], $resultado['rechazadas']), 'Fotos que no se han podido subir'); ?>
<?php endif; ?>
<p><a href="<?= e(opt('imagenes/ver-fotos-privada.php?id=' . (int) $resultado['idAnuncio'])) ?>"><i class="fa-solid fa-images" aria-hidden="true"></i>Ver todas las fotos del anuncio</a></p>
</section>
<?php endif; ?>

<?php if (!$misAnuncios): ?>
<p>Todavía no tienes ningún anuncio. <a href="crear-anuncio.php">Crea uno</a> y después podrás añadirle fotos.</p>
<?php else: ?>
<form class="conBorde" id="formulario-subida" action="<?= e(opt('imagenes/respuesta-subir-fotos.php')) ?>" method="post" enctype="multipart/form-data"<?= novalidate() ?>>
<?= campoCSRF() ?>
<?php if ($errores): ?>
<?php mostrarErrores(array_values($errores), 'No se ha podido hacer la subida'); ?>
<?php endif; ?>
<p<?= claseError($errores, 'anuncio') ?>>
<label for="anuncio">Anuncio *</label><br>
<select id="anuncio" name="anuncio"<?= obligatorio() ?><?= atributosError($errores, 'anuncio') ?>>
<?= opciones($misAnuncios, $elegido, '(Elige un anuncio)') ?>
</select>
<?= mensajeError($errores, 'anuncio') ?>
</p>
<p<?= claseError($errores, 'fotos') ?>>
<label for="fotos">Fotos *</label><br>
<input type="file" id="fotos" name="fotos[]" multiple accept="image/jpeg,image/png,image/gif,image/webp"<?= obligatorio() ?><?= atributosError($errores, 'fotos') ?> aria-describedby="ayuda-fotos">
<small class="ayuda" id="ayuda-fotos">Puedes elegir varias fotos a la vez (tecla Ctrl o Mayús). Formatos JPEG, PNG, GIF o WebP,
como mucho <?= $maxMB ?> MB cada una y <?= $maxFotos ?> fotos por envío. Las fotos muy grandes se reducen
automáticamente a <?= (int) configOpt('Subida', 'MaxLado', 1600) ?> píxeles por el lado mayor.</small>
<?= mensajeError($errores, 'fotos') ?>
</p>
<!-- js/subida.js muestra aquí cada foto elegida con los campos de título y texto alternativo -->
<div id="lista-fotos" class="lista-subida" aria-live="polite">
<p class="ayuda">Si no escribes nada (o tu navegador no tiene JavaScript), cada foto tendrá como título el nombre de su
archivo y como texto alternativo «<?= e(configOpt('Subida', 'AlternativoPorDefecto', 'Vista del inmueble del anuncio')) ?>: título del anuncio».</p>
</div>
<p class="casilla">
<input type="checkbox" id="principal" name="principal" value="1">
<label for="principal">Usar la primera foto como foto principal del anuncio</label><br>
<small class="ayuda">Si el anuncio todavía no tiene foto principal, la primera foto subida lo será aunque no marques la casilla.</small>
</p>
<p><button type="submit"><i class="fa-solid fa-cloud-arrow-up" aria-hidden="true"></i>Subir fotos</button></p>
</form>
<?php endif; ?>
</main>
<?php require_once RAIZ_APP . '/includes/pie.php'; ?>
