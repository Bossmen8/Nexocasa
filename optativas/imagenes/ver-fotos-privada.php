<?php
/*
 * OPTATIVA PHP (TRATAMIENTO DE IMÁGENES) - "Ver fotos" (parte PRIVADA): fotos de un anuncio DEL USUARIO.
 * Igual que ver-fotos-privada.php, pero con MINIATURAS (GD + caché) y PAGINACIÓN (LIMIT / OFFSET).
 * URL: ?id=N (anuncio) &pagina=M
 * Comparte el código con ver-fotos.php (inc/fotos-paginadas.php).
 */
require_once __DIR__ . '/../comun/contexto.php';
requerirAcceso();
require_once __DIR__ . '/inc/consultas.php';

$anuncio = anuncioSinFotos(leerId('id'));
if ($anuncio !== null && $anuncio['idUsuario'] !== idUsuarioActual()) {
    $anuncio = null;            // no es suyo: se trata igual que si no existiera
}
$privada = true;
$zona = 'privada';
require __DIR__ . '/inc/fotos-paginadas.php';
