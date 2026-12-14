<?php
/*
 * OPTATIVA PHP (TRATAMIENTO DE IMÁGENES) - "Ver fotos" (parte pública RESTRINGIDA).
 * Igual que ver-fotos.php, pero las fotos se muestran como MINIATURAS (GD + caché) y el listado está
 * PAGINADO (LIMIT / OFFSET). Cada miniatura enlaza con la foto original.
 * URL: ?id=N (anuncio) &pagina=M
 * Comparte el código con ver-fotos-privada.php (inc/fotos-paginadas.php).
 */
require_once __DIR__ . '/../comun/contexto.php';
requerirAcceso();
require_once __DIR__ . '/inc/consultas.php';

$anuncio = anuncioSinFotos(leerId('id'));
$privada = false;
require __DIR__ . '/inc/fotos-paginadas.php';
