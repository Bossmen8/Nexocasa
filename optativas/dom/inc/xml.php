<?php
/*
 * OPTATIVA PHP (DOM) - Funciones auxiliares para construir documentos XML con la extensión DOM de PHP.
 *
 * El documento se construye NODO A NODO (createElement, createTextNode, setAttribute, appendChild):
 * nunca se concatenan cadenas con etiquetas. Los textos siempre se añaden con createTextNode(), que
 * escapa automáticamente los caracteres especiales (&, <, >): «Casa & Jardín» no rompe el documento.
 */

/** Crea un documento XML vacío en UTF-8 con sangrado (formatOutput) para que se lea fácilmente. */
function nuevoDocumento(): DOMDocument
{
    $dom = new DOMDocument('1.0', 'UTF-8');
    $dom->formatOutput = true;
    return $dom;
}

/**
 * Crea un elemento, le añade los atributos y el texto (si hay) y lo cuelga de $padre.
 *   $texto       null = elemento sin texto (por ejemplo, para añadirle hijos después).
 *   $atributos   nombre => valor (los null se omiten).
 *   $espacio     Espacio de nombres del elemento (para Atom), o null.
 * Devuelve el elemento creado, para poder añadirle hijos.
 */
function nodo(DOMDocument $dom, DOMNode $padre, string $nombre, ?string $texto = null, array $atributos = [],
              ?string $espacio = null): DOMElement
{
    $elemento = $espacio === null ? $dom->createElement($nombre) : $dom->createElementNS($espacio, $nombre);
    foreach ($atributos as $atributo => $valor) {
        if ($valor !== null) {
            $elemento->setAttribute($atributo, (string) $valor);
        }
    }
    if ($texto !== null) {
        $elemento->appendChild($dom->createTextNode(limpiarXml($texto)));
    }
    $padre->appendChild($elemento);
    return $elemento;
}

/** Igual que nodo(), pero no crea nada si el valor está vacío (campos opcionales de la base de datos). */
function nodoOpcional(DOMDocument $dom, DOMNode $padre, string $nombre, $valor, array $atributos = [],
                      ?string $espacio = null): ?DOMElement
{
    if ($valor === null || $valor === '') {
        return null;
    }
    return nodo($dom, $padre, $nombre, (string) $valor, $atributos, $espacio);
}

/**
 * XML 1.0 no admite algunos caracteres de control (por ejemplo \x00-\x08): si estuvieran en un texto
 * guardado en la base de datos, el documento no sería válido. Se eliminan.
 */
function limpiarXml(string $texto): string
{
    return preg_replace('/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]/u', '', $texto) ?? '';
}

/** Fecha de MySQL ('aaaa-mm-dd hh:mm:ss') en formato ISO 8601 / RFC 3339 (Atom y exportación). */
function fechaIso(?string $marca): ?string
{
    $t = $marca === null ? false : strtotime($marca);
    return $t === false ? null : date(DATE_ATOM, $t);
}

/** Fecha de MySQL en formato RFC 822 (el que exige RSS 2.0: "Mon, 14 Dec 2026 10:15:00 +0100"). */
function fechaRss(string $marca): string
{
    return date(DATE_RSS, strtotime($marca) ?: time());
}

/** URL absoluta (con protocolo y servidor) de una ruta relativa a la raíz del sitio. */
function urlAbsoluta(string $ruta = ''): string
{
    // Cada parte de la ruta se codifica (por ejemplo, el espacio de "img/Logo Nexocasa.png")
    $partes = explode('?', $ruta, 2);
    $camino = implode('/', array_map('rawurlencode', explode('/', $partes[0])));
    return protocolo() . '://' . $_SERVER['HTTP_HOST'] . URL_RAIZ . $camino . (isset($partes[1]) ? '?' . $partes[1] : '');
}

/** Tipo MIME de una imagen según su extensión (para el <enclosure> de RSS). */
function tipoMimeImagen(string $fichero): string
{
    return match (strtolower(pathinfo($fichero, PATHINFO_EXTENSION))) {
        'jpg', 'jpeg' => 'image/jpeg',
        'png' => 'image/png',
        'gif' => 'image/gif',
        'webp' => 'image/webp',
        'svg' => 'image/svg+xml',
        default => 'application/octet-stream',
    };
}
