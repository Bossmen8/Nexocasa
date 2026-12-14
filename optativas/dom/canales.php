<?php
/*
 * OPTATIVA PHP (DOM) - Página "Canales RSS / Atom" (parte pública).
 * Explica qué es el canal web y enlaza las dos versiones (RSS 2.0 y Atom 1.0) con el icono estándar de
 * los canales web (Figura 1 del enunciado). En el <head> se añaden los enlaces <link rel="alternate">
 * para que los navegadores y lectores de RSS descubran los canales automáticamente.
 */
require_once __DIR__ . '/../comun/contexto.php';

$canalRss = opt('dom/canal.php?formato=rss');
$canalAtom = opt('dom/canal.php?formato=atom');
$GLOBALS['cabeceraExtra'][] = '<link rel="alternate" type="application/rss+xml" title="Nexocasa (RSS 2.0)" href="' . e($canalRss) . '">';
$GLOBALS['cabeceraExtra'][] = '<link rel="alternate" type="application/atom+xml" title="Nexocasa (Atom 1.0)" href="' . e($canalAtom) . '">';
$numero = (int) configOpt('Canal', 'Anuncios', 5);

$titulo = 'Canales RSS y Atom';
require_once RAIZ_APP . '/includes/cabecera.php';
require_once RAIZ_APP . '/includes/inicio.php';
?>
<main id="contenido">
<h1><i class="fa-solid fa-square-rss" aria-hidden="true"></i> Suscríbete a los últimos anuncios</h1>
<p>Con un <strong>lector de RSS</strong> (una extensión del navegador como <em>RSS Feed Reader</em>, o un servicio como
Feedly) puedes recibir un aviso cada vez que se publique un anuncio nuevo en Nexocasa, sin tener que entrar en la web.
El canal contiene los <?= $numero ?> últimos anuncios publicados.</p>
<ul class="canales">
<li><a class="canal" href="<?= e($canalRss) ?>" type="application/rss+xml"><i class="fa-solid fa-rss" aria-hidden="true"></i>Canal RSS 2.0</a></li>
<li><a class="canal" href="<?= e($canalAtom) ?>" type="application/atom+xml"><i class="fa-solid fa-rss" aria-hidden="true"></i>Canal Atom 1.0</a></li>
</ul>
<section class="conBorde">
<h2>¿Cómo me suscribo?</h2>
<ol>
<li>Copia la dirección de uno de los dos canales (botón derecho sobre el enlace → «Copiar dirección del enlace»).</li>
<li>Pégala en tu lector de RSS como una suscripción nueva.</li>
</ol>
<p>Los dos formatos tienen la misma información (título, enlace, resumen, fecha, categorías y foto principal de cada
anuncio): elige el que admita tu lector. Si lo abres directamente en el navegador, verás el código XML del canal.</p>
</section>
</main>
<?php require_once RAIZ_APP . '/includes/pie.php'; ?>
