<?php
/*
 * Bloque reutilizable: formulario de búsqueda rápida (página principal pública y privada).
 * Práctica 9: un solo cuadro de texto con el que se pueden escribir búsquedas como
 * "vivienda alquiler alicante" o "Local de alquiler en Alicante" (ver interpretarBusquedaRapida()).
 */
?>
<section class="conBorde">
<h2>Búsqueda rápida</h2>
<form action="resultado-busqueda.php" method="get">
<p>
<label for="busqueda-rapida"><i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>¿Qué buscas?</label><br>
<input type="search" id="busqueda-rapida" name="q" maxlength="100" aria-describedby="ayuda-busqueda-rapida">
<small class="ayuda" id="ayuda-busqueda-rapida">Escribe, en este orden, el tipo de inmueble, venta o alquiler y la ciudad. Ejemplos: «garaje alquiler», «Local de alquiler en Alicante», «una vivienda en venta en Madrid».</small>
</p>
<p><button type="submit"><i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>Buscar</button></p>
</form>
</section>
