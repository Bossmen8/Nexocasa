<?php
/*
 * OPTATIVA PHP (DOM) - Canal web (feed) con los últimos anuncios publicados.
 *
 * Parámetro: ?formato=rss (RSS 2.0, por defecto) o ?formato=atom (Atom 1.0, RFC 4287).
 * El número de anuncios se configura en optativas/config/optativas.ini → [Canal] Anuncios (5).
 *
 * El documento se construye nodo a nodo con DOMDocument, usando SOLO las etiquetas y atributos definidos
 * por cada especificación. Se puede comprobar con el validador del W3C: https://validator.w3.org/feed/
 * (con la URL si la web está publicada, o copiando el código con la opción "Validate by Direct Input").
 *
 * Es público: los canales se leen con un lector de RSS, que no tiene la sesión del usuario.
 */
require_once __DIR__ . '/../comun/contexto.php';
require_once RAIZ_APP . '/includes/anuncios.php';
require_once __DIR__ . '/inc/xml.php';

const NS_ATOM = 'http://www.w3.org/2005/Atom';
const TITULO_CANAL = 'Nexocasa - Últimos anuncios publicados';
const DESCRIPCION_CANAL = 'Los últimos anuncios de viviendas, locales, oficinas y garajes en venta y alquiler publicados en Nexocasa.';

$formato = strtolower(is_string($_GET['formato'] ?? null) ? $_GET['formato'] : 'rss');
if (!in_array($formato, ['rss', 'atom'], true)) {
    http_response_code(400);
    header('Content-Type: text/plain; charset=utf-8');
    echo "Formato no válido. Usa ?formato=rss o ?formato=atom\n";
    exit;
}

$anuncios = ultimosAnuncios(max(1, (int) configOpt('Canal', 'Anuncios', 5)));
$urlInicio = urlAbsoluta('index.php');
$urlCanal = urlAbsoluta(opt('dom/canal.php?formato=' . $formato));
// Fecha de la última actualización: la del anuncio más reciente (o ahora, si no hay ninguno)
$actualizado = $anuncios ? $anuncios[0]['fecha'] : date('Y-m-d H:i:s');

/** Resumen en texto de un anuncio: tipo, ciudad, precio y el principio de la descripción. */
function resumenTexto(array $a, int $maximo = 300): string
{
    $texto = preg_replace('/\s+/u', ' ', trim($a['texto']));
    if (mb_strlen($texto) > $maximo) {
        $texto = rtrim(mb_substr($texto, 0, $maximo - 1)) . '…';
    }
    return "{$a['tipoAnuncio']} · {$a['tipoVivienda']} en {$a['ciudad']} ({$a['pais']}). Precio: " . precioAnuncio($a) . ". $texto";
}

/** Fichero de la foto principal en el servidor, o null si no tiene o no existe. */
function ficheroPrincipal(array $a): ?string
{
    if ($a['fichero'] === null) {
        return null;
    }
    $ruta = rutaServidor($a['foto']);
    return is_file($ruta) ? $ruta : null;
}

$dom = nuevoDocumento();

if ($formato === 'rss') {
    // ---------------- RSS 2.0 ----------------
    // <rss version="2.0"> con el espacio de nombres de Atom solo para <atom:link rel="self">, que
    // recomienda el validador del W3C (indica la URL del propio canal)
    $rss = nodo($dom, $dom, 'rss', null, ['version' => '2.0']);
    $rss->setAttributeNS('http://www.w3.org/2000/xmlns/', 'xmlns:atom', NS_ATOM);
    $canal = nodo($dom, $rss, 'channel');
    nodo($dom, $canal, 'title', TITULO_CANAL);
    nodo($dom, $canal, 'link', $urlInicio);
    nodo($dom, $canal, 'description', DESCRIPCION_CANAL);
    nodo($dom, $canal, 'atom:link', null, ['href' => $urlCanal, 'rel' => 'self', 'type' => 'application/rss+xml'], NS_ATOM);
    nodo($dom, $canal, 'language', 'es-es');
    nodo($dom, $canal, 'copyright', '© ' . date('Y') . ' Nexocasa');
    nodo($dom, $canal, 'lastBuildDate', fechaRss($actualizado));
    nodo($dom, $canal, 'generator', 'Nexocasa (PHP DOM)');
    nodo($dom, $canal, 'ttl', '60');   // minutos que un lector puede guardar el canal antes de volver a pedirlo
    $imagen = nodo($dom, $canal, 'image');
    nodo($dom, $imagen, 'url', urlAbsoluta('img/Logo Nexocasa.png'));
    nodo($dom, $imagen, 'title', TITULO_CANAL);   // RSS exige que coincidan con el title y link del canal
    nodo($dom, $imagen, 'link', $urlInicio);

    foreach ($anuncios as $a) {
        $enlace = urlAbsoluta('detalle-anuncio.php?id=' . $a['id']);
        $item = nodo($dom, $canal, 'item');
        nodo($dom, $item, 'title', $a['titulo'] . ' - ' . precioAnuncio($a));
        nodo($dom, $item, 'link', $enlace);
        nodo($dom, $item, 'description', resumenTexto($a));
        nodo($dom, $item, 'category', $a['tipoAnuncio']);
        nodo($dom, $item, 'category', $a['tipoVivienda']);
        nodo($dom, $item, 'guid', $enlace, ['isPermaLink' => 'true']);
        nodo($dom, $item, 'pubDate', fechaRss($a['fecha']));
        // Foto principal como archivo adjunto: RSS exige su URL, su tamaño en bytes y su tipo MIME
        if (($ruta = ficheroPrincipal($a)) !== null) {
            nodo($dom, $item, 'enclosure', null, [
                'url' => urlAbsoluta($a['foto']),
                'length' => (string) filesize($ruta),
                'type' => tipoMimeImagen($ruta),
            ]);
        }
    }
    $tipo = 'application/rss+xml';
} else {
    // ---------------- Atom 1.0 ----------------
    // Todos los elementos pertenecen al espacio de nombres de Atom: se crean con createElementNS
    $feed = nodo($dom, $dom, 'feed', null, [], NS_ATOM);
    $feed->setAttributeNS('http://www.w3.org/XML/1998/namespace', 'xml:lang', 'es');
    nodo($dom, $feed, 'id', $urlCanal, [], NS_ATOM);                 // identificador permanente del canal
    nodo($dom, $feed, 'title', TITULO_CANAL, [], NS_ATOM);
    nodo($dom, $feed, 'subtitle', DESCRIPCION_CANAL, [], NS_ATOM);
    nodo($dom, $feed, 'updated', fechaIso($actualizado), [], NS_ATOM);
    nodo($dom, $feed, 'link', null, ['rel' => 'alternate', 'type' => 'text/html', 'href' => $urlInicio], NS_ATOM);
    nodo($dom, $feed, 'link', null, ['rel' => 'self', 'type' => 'application/atom+xml', 'href' => $urlCanal], NS_ATOM);
    $autor = nodo($dom, $feed, 'author', null, [], NS_ATOM);
    nodo($dom, $autor, 'name', 'Nexocasa', [], NS_ATOM);
    nodo($dom, $autor, 'uri', urlAbsoluta(), [], NS_ATOM);
    nodo($dom, $feed, 'generator', 'Nexocasa (PHP DOM)', [], NS_ATOM);
    nodo($dom, $feed, 'icon', urlAbsoluta('img/Favicon Nexocasa.png'), [], NS_ATOM);
    nodo($dom, $feed, 'logo', urlAbsoluta('img/Logo Nexocasa.png'), [], NS_ATOM);
    nodo($dom, $feed, 'rights', '© ' . date('Y') . ' Nexocasa', [], NS_ATOM);

    foreach ($anuncios as $a) {
        $enlace = urlAbsoluta('detalle-anuncio.php?id=' . $a['id']);
        $entrada = nodo($dom, $feed, 'entry', null, [], NS_ATOM);
        nodo($dom, $entrada, 'id', $enlace, [], NS_ATOM);
        nodo($dom, $entrada, 'title', $a['titulo'] . ' - ' . precioAnuncio($a), ['type' => 'text'], NS_ATOM);
        nodo($dom, $entrada, 'link', null, ['rel' => 'alternate', 'type' => 'text/html', 'href' => $enlace], NS_ATOM);
        if (($ruta = ficheroPrincipal($a)) !== null) {
            nodo($dom, $entrada, 'link', null, [
                'rel' => 'enclosure', 'type' => tipoMimeImagen($ruta),
                'href' => urlAbsoluta($a['foto']), 'length' => (string) filesize($ruta),
            ], NS_ATOM);
        }
        nodo($dom, $entrada, 'published', fechaIso($a['fecha']), [], NS_ATOM);
        nodo($dom, $entrada, 'updated', fechaIso($a['fecha']), [], NS_ATOM);
        $autor = nodo($dom, $entrada, 'author', null, [], NS_ATOM);
        nodo($dom, $autor, 'name', $a['usuario'], [], NS_ATOM);
        nodo($dom, $autor, 'uri', urlAbsoluta('perfil-usuario.php?id=' . $a['idUsuario']), [], NS_ATOM);
        nodo($dom, $entrada, 'category', null, ['term' => $a['tipoAnuncio']], NS_ATOM);
        nodo($dom, $entrada, 'category', null, ['term' => $a['tipoVivienda']], NS_ATOM);
        nodo($dom, $entrada, 'summary', resumenTexto($a), ['type' => 'text'], NS_ATOM);
    }
    $tipo = 'application/atom+xml';
}

header("Content-Type: $tipo; charset=utf-8");
echo $dom->saveXML();
