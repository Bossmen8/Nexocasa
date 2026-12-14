<?php
/*
 * PRÁCTICAS OPTATIVAS - Página de entrada: enlaces a todas las páginas de las dos optativas.
 * (Las páginas existentes del sitio no se han modificado: ver OPTATIVAS.md para enlazarlas desde el menú.)
 */
require_once __DIR__ . '/comun/contexto.php';
$autenticado = estaAutenticado();
$idUsuario = idUsuarioActual();
$GLOBALS['cabeceraExtra'][] = '<link rel="alternate" type="application/rss+xml" title="Nexocasa (RSS 2.0)" href="' . e(opt('dom/canal.php?formato=rss')) . '">';
$GLOBALS['cabeceraExtra'][] = '<link rel="alternate" type="application/atom+xml" title="Nexocasa (Atom 1.0)" href="' . e(opt('dom/canal.php?formato=atom')) . '">';

$titulo = 'Prácticas optativas';
require_once RAIZ_APP . '/includes/cabecera.php';
require_once RAIZ_APP . '/includes/inicio.php';
?>
<main id="contenido" class="optativas-indice">
<h1>Prácticas optativas de PHP</h1>
<?php if (!$autenticado): ?>
<p class="aviso"><i class="fa-solid fa-circle-info" aria-hidden="true"></i>Casi todas las páginas son de la parte
privada o pública restringida: <a href="index.php">inicia sesión</a> para verlas.</p>
<?php endif; ?>
<section class="conBorde">
<h2>Tratamiento de imágenes (GD)</h2>
<ul>
<li><a href="<?= e(opt('imagenes/index.php')) ?>"><i class="fa-solid fa-chart-column" aria-hidden="true"></i>Página principal con el diagrama de barras de las fotos de los últimos 7 días</a></li>
<?php if ($autenticado): ?>
<li><a href="<?= e(opt('imagenes/perfil-usuario.php?id=' . $idUsuario)) ?>"><i class="fa-solid fa-id-card" aria-hidden="true"></i>Detalle de usuario (mi perfil público) con miniaturas</a></li>
<li><a href="<?= e(opt('imagenes/mis-anuncios.php')) ?>"><i class="fa-solid fa-rectangle-list" aria-hidden="true"></i>Mis anuncios: miniaturas y paginación</a></li>
<li><a href="<?= e(opt('imagenes/subir-fotos.php')) ?>"><i class="fa-solid fa-cloud-arrow-up" aria-hidden="true"></i>Subir varias fotos a un anuncio</a></li>
<?php endif; ?>
</ul>
<p>«Ver fotos» con miniaturas y paginación está enlazado desde «Mis anuncios» (parte privada) y se puede abrir para
cualquier anuncio con <code>optativas/imagenes/ver-fotos.php?id=N</code> (parte pública restringida).</p>
</section>
<section class="conBorde">
<h2>DOM: canales web y exportación XML</h2>
<ul>
<li><a href="<?= e(opt('dom/canales.php')) ?>"><i class="fa-solid fa-rss" aria-hidden="true"></i>Canales RSS 2.0 y Atom 1.0 de los últimos anuncios</a></li>
<?php if ($autenticado): ?>
<li><a href="<?= e(opt('dom/exportar.php')) ?>"><i class="fa-solid fa-file-export" aria-hidden="true"></i>Exportar mis datos a XML</a></li>
<?php endif; ?>
</ul>
</section>
</main>
<?php require_once RAIZ_APP . '/includes/pie.php'; ?>
