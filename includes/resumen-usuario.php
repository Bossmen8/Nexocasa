<?php
/* PRÁCTICA 10 - Resumen de lo que la web guarda de un usuario (para la confirmación de la baja). */
require_once __DIR__ . '/anuncios.php';

/** [anuncios del usuario (cada uno con nFotos), total de fotos, mensajes enviados y recibidos]. */
function resumenUsuario(int $idUsuario): array
{
    $anuncios = anunciosDeUsuario($idUsuario);
    $totalFotos = array_sum(array_column($anuncios, 'nFotos'));
    $mensajes = (int) consultarValor(
        'SELECT COUNT(*) FROM Mensajes WHERE UsuOrigen = ? OR UsuDestino = ?',
        'ii',
        [$idUsuario, $idUsuario]
    );
    return [$anuncios, $totalFotos, $mensajes];
}
