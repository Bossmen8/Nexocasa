<?php
/*
 * PLANTILLA (1/3) - Cabecera del documento: DOCTYPE, <html>, <head> y hojas de estilo.
 * 
 * Práctica 8: funciones.php inicia la sesión, así que este fichero se puede incluir sin problemas
 * (la sesión y las cookies se envían antes que el DOCTYPE).
 * Práctica 9: las hojas de estilo se generan a partir de la tabla Estilos.
 */
require_once __DIR__ . '/funciones.php';
require_once __DIR__ . '/listas.php';

$titulo = $titulo ?? 'Nexocasa';
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nexocasa | <?= e($titulo) ?></title>
    <link rel="icon" href="img/Favicon Nexocasa.png">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <?php

    // Práctica 9: los estilos salen de la tabla Estilos y el del usuario del campo Usuarios.Estilo
    $estiloElegido = estiloActual();
    foreach (estilos() as $idEstilo => $estilo):
        $rel = $idEstilo === $estiloElegido ? 'stylesheet' : 'alternate stylesheet';
        foreach ($estilo['hojas'] as $hoja): ?>
            <link rel="<?= $rel ?>" href="<?= e($hoja) ?>" title="<?= e($estilo['nombre']) ?>" media="screen">
        <?php endforeach;
    endforeach; ?>
    <link rel="stylesheet" href="css/impresion.css" media="print">
</head>