<?php
/*
 * PRÁCTICA 9 - "Ver fotos" (parte pública RESTRINGIDA): todas las fotos de un anuncio, con el
 * número total y la información básica del anuncio. Recibe el anuncio por la URL: ?id=N
 * Comparte el código con ver-fotos-privada.php (includes/fotos-anuncio.php).
 */
require_once 'includes/funciones.php';
requerirAcceso();
require_once 'includes/anuncios.php';

$anuncio = obtenerAnuncio(leerId('id'));
if ($anuncio === null) {
    http_response_code(404);
}
$privada = false;

$titulo = $anuncio ? 'Fotos de ' . $anuncio['titulo'] : 'Anuncio no encontrado';
require_once 'includes/cabecera.php';
require_once 'includes/inicio.php';
require 'includes/fotos-anuncio.php';
require_once 'includes/pie.php';
