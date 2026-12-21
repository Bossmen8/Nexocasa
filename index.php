<?php
/*
 * Página principal (parte pública): búsqueda rápida, acceso de usuarios registrados y últimos anuncios.
 * Práctica 11: apartados «Anuncio escogido» (fichero de texto) y «Consejo de compra/venta» (JSON).
 * Práctica 9: los últimos cinco anuncios se leen de la base de datos (ordenados por Anuncios.FRegistro).
 */
$titulo = 'Inicio';
require_once 'includes/cabecera.php';
require_once 'includes/inicio.php';
require_once 'includes/anuncios.php';
require_once 'includes/portada.php';   // práctica 11: anuncio escogido y consejo (ficheros)
$scriptsValidacion = ['js/validaciones.js', 'js/interfaz.js', 'js/login.js'];
?>
<main id="contenido" class="columnas">
<h1>Encuentra tu próximo hogar en España</h1>
<?php require 'includes/busqueda-rapida.php'; ?>
<?php require 'includes/acceso.php'; ?>
<?php apartadosPortada(); // práctica 11 ?>
<section>
<h2>Últimos anuncios publicados</h2>
<?php listaAnuncios(ultimosAnuncios((int) opcionSitio('UltimosAnuncios', 5)), 'detalle-anuncio.php', 'h3'); ?>
</section>
</main>
<?php require_once 'includes/pie.php'; ?>
