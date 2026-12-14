<?php
/*
 * OPTATIVA PHP (TRATAMIENTO DE IMÁGENES) - Página principal.
 * Es la página principal del sitio (index.php) con un DIAGRAMA DE BARRAS con el número de fotos subidas
 * cada uno de los últimos siete días (incluido hoy). Los días sin fotos aparecen con valor 0.
 * El diagrama se dibuja con GD y se incrusta en la página con el esquema data: (no se crea ningún fichero).
 */
require_once __DIR__ . '/../comun/contexto.php';
require_once __DIR__ . '/inc/consultas.php';
require_once __DIR__ . '/inc/gd.php';

// Datos del gráfico (antes de generar la salida)
$dias = max(1, (int) configOpt('Grafico', 'Dias', 7));
$hayFecha = fotosTienenFecha();
$porDia = $hayFecha ? fotosPorDia($dias) : [];
$nombresDia = ['Dom', 'Lun', 'Mar', 'Mie', 'Jue', 'Vie', 'Sab'];   // las fuentes internas de GD no tienen tildes
$diasSemana = ['domingo', 'lunes', 'martes', 'miércoles', 'jueves', 'viernes', 'sábado'];
$etiquetas = [];
foreach (array_keys($porDia) as $dia) {
    $t = strtotime($dia);
    $etiquetas[] = ($dia === date('Y-m-d') ? 'Hoy' : $nombresDia[(int) date('w', $t)]) . "\n" . date('d/m', $t);
}
$totalFotos = array_sum($porDia);
$grafico = ($hayFecha && gdDisponible())
    ? graficoBarras($etiquetas, array_values($porDia), "Fotos subidas en los ultimos $dias dias")
    : null;

$titulo = 'Inicio';
require_once RAIZ_APP . '/includes/cabecera.php';
require_once RAIZ_APP . '/includes/inicio.php';
require_once RAIZ_APP . '/includes/anuncios.php';
$scriptsValidacion = ['js/validaciones.js', 'js/interfaz.js', 'js/login.js'];
?>
<main id="contenido" class="columnas">
<h1>Encuentra tu próximo hogar en España</h1>
<?php require RAIZ_APP . '/includes/busqueda-rapida.php'; ?>
<?php require RAIZ_APP . '/includes/acceso.php'; ?>
<section class="conBorde grafico">
<h2><i class="fa-solid fa-chart-column" aria-hidden="true"></i>Actividad: fotos subidas en los últimos <?= $dias ?> días</h2>
<?php if (!$hayFecha): ?>
<p class="aviso"><i class="fa-solid fa-circle-info" aria-hidden="true"></i>Para ver el diagrama hay que añadir a la tabla
<code>Fotos</code> la fecha de subida: ejecuta <code>optativas/sql/migracion-optativas.sql</code> en phpMyAdmin.</p>
<?php elseif ($grafico === null): ?>
<p class="aviso"><i class="fa-solid fa-circle-info" aria-hidden="true"></i>La extensión GD de PHP no está activada
(añade <code>extension=gd</code> en <code>php.ini</code> y reinicia Apache).</p>
<?php else: ?>
<figure>
<img src="<?= $grafico ?>" width="680" height="340"
alt="Diagrama de barras: <?= $totalFotos ?> foto<?= $totalFotos === 1 ? '' : 's' ?> subida<?= $totalFotos === 1 ? '' : 's' ?> en los últimos <?= $dias ?> días. Los datos de cada día están en la tabla siguiente.">
<figcaption>Total: <strong><?= $totalFotos ?></strong> foto<?= $totalFotos === 1 ? '' : 's' ?> desde el <?= e(formatearFecha(array_key_first($porDia))) ?>.</figcaption>
</figure>
<details>
<summary>Ver los datos del diagrama en una tabla</summary>
<table>
<caption>Fotos subidas por día</caption>
<thead><tr><th scope="col">Día</th><th scope="col">Fotos</th></tr></thead>
<tbody>
<?php foreach ($porDia as $dia => $n): ?>
<tr><th scope="row"><?= e($diasSemana[(int) date('w', strtotime($dia))] . ', ' . formatearFecha($dia)) ?></th><td><?= $n ?></td></tr>
<?php endforeach; ?>
</tbody>
</table>
</details>
<?php endif; ?>
</section>
<section>
<h2>Últimos anuncios publicados</h2>
<?php listaAnuncios(ultimosAnuncios((int) opcionSitio('UltimosAnuncios', 5)), 'detalle-anuncio.php', 'h3'); ?>
</section>
</main>
<?php require_once RAIZ_APP . '/includes/pie.php'; ?>
