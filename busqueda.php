<?php
/*
 * Formulario de búsqueda. Envía los datos por GET a resultado-busqueda.php (la búsqueda se puede guardar en favoritos).
 * Práctica 9: el tipo de anuncio, el tipo de vivienda y el país salen de las tablas TiposAnuncios,
 * TiposViviendas y Paises (campos compartidos con crear-anuncio.php en includes/listas.php).
 */
$titulo = 'Buscar inmuebles';
require_once 'includes/cabecera.php';
require_once 'includes/inicio.php';
?>
<main id="contenido">
<h1>Buscar inmuebles</h1>
<form class="conBorde" action="resultado-busqueda.php" method="get">
<?= campoTipoAnuncio() ?>
<?= campoTipoVivienda() ?>
<p>
<label for="ciudad">Ciudad</label><br>
<input type="text" id="ciudad" name="ciudad">
</p>
<p>
<label for="pais">País</label><br>
<?= selectPais('pais', 'pais', '', '(Cualquiera)') ?>
</p>
<fieldset>
<legend>Precio entre</legend>
<p><label for="precio-desde">Desde (€)</label>
<input type="number" id="precio-desde" name="precio-desde" min="0" step="1000"></p>
<p><label for="precio-hasta">Hasta (€)</label>
<input type="number" id="precio-hasta" name="precio-hasta" min="0" step="1000"></p>
</fieldset>
<fieldset>
<legend>Fecha de publicación entre</legend>
<p><label for="fecha-desde">Desde</label>
<input type="date" id="fecha-desde" name="fecha-desde"></p>
<p><label for="fecha-hasta">Hasta</label>
<input type="date" id="fecha-hasta" name="fecha-hasta"></p>
</fieldset>
<p><button type="submit"><i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>Buscar</button></p>
</form>
</main>
<?php require_once 'includes/pie.php'; ?>
