<?php
/*
 * PRÁCTICAS OPTATIVAS - Arranque común de todas las páginas de la carpeta optativas/.
 * Los enlaces a las propias páginas de las optativas se escriben con la función opt(): opt('imagenes/x.php').
 */

// Carpetas del servidor (rutas del sistema de ficheros)
const RAIZ_APP = __DIR__ . '/../..';            // raíz del sitio (donde está index.php)
const RAIZ_OPT = __DIR__ . '/..';               // carpeta optativas/
const CARPETA_OPT = 'optativas';                // nombre de la carpeta (para construir las URL)

/** Normaliza una ruta del sistema de ficheros (Windows usa \ ) y le quita la barra final. */
function normalizarRuta(string $ruta): string
{
    return rtrim(str_replace('\\', '/', $ruta), '/');
}

/*
 * 1. URL de la raíz del sitio. Se calcula comparando la carpeta del script con la raíz del sitio:
 *    C:/xampp/htdocs/daw/optativas/imagenes/mis-anuncios.php  →  sobra "/optativas/imagenes"
 *    /daw/optativas/imagenes/mis-anuncios.php                 →  raíz "/daw"
 */
$carpetaScript = normalizarRuta((string) realpath(dirname($_SERVER['SCRIPT_FILENAME'])));
$carpetaRaiz = normalizarRuta((string) realpath(RAIZ_APP));
$sobra = substr($carpetaScript, strlen($carpetaRaiz));                    // "/optativas/imagenes"
$urlScript = str_replace('\\', '/', dirname($_SERVER['PHP_SELF']));      // "/daw/optativas/imagenes"
$urlRaiz = $sobra !== '' && str_ends_with($urlScript, $sobra)
    ? substr($urlScript, 0, -strlen($sobra))
    : $urlScript;
define('URL_RAIZ', rtrim($urlRaiz, '/') . '/');                          // "/daw/"
define('URL_PAGINA_REAL', $_SERVER['PHP_SELF']);                         // URL real de la página
$_SERVER['PHP_SELF'] = URL_RAIZ . basename($_SERVER['PHP_SELF']);        // como si estuviera en la raíz
unset($carpetaScript, $carpetaRaiz, $sobra, $urlScript, $urlRaiz);

/** Enlace (relativo a la raíz del sitio, gracias a <base>) a una página de las optativas. */
function opt(string $ruta): string
{
    return CARPETA_OPT . '/' . ltrim($ruta, '/');
}

/** Ruta en el servidor de un fichero del sitio (por ejemplo img/casa.jpg). */
function rutaServidor(string $rutaRelativa): string
{
    return RAIZ_APP . '/' . ltrim($rutaRelativa, '/');
}

/** Configuración propia de las optativas (optativas/config/optativas.ini). */
function configOpt(string $seccion, string $clave, $siNoExiste = null)
{
    static $config = null;
    if ($config === null) {
        $fichero = RAIZ_OPT . '/config/optativas.ini';
        $config = is_readable($fichero) ? (parse_ini_file($fichero, true, INI_SCANNER_TYPED) ?: []) : [];
    }
    return $config[$seccion][$clave] ?? $siNoExiste;
}

// Enlaces extra para el <head> que puede añadir cada página (array de cadenas HTML ya escapadas)
$GLOBALS['cabeceraExtra'] = [];

/*
 * 2 y 3. Buffer de salida: solo se modifica la respuesta si es una página HTML (no si la página envía
 * un XML, una imagen o una redirección).
 */
ob_start(function (string $html): string {
    $esHtml = true;
    foreach (headers_list() as $cabecera) {
        if (stripos($cabecera, 'Content-Type:') === 0 && stripos($cabecera, 'text/html') === false) {
            $esHtml = false;
        }
    }
    if (!$esHtml || stripos($html, '<head>') === false) {
        return $html;
    }
    $base = "\n    <base href=\"" . htmlspecialchars(URL_RAIZ, ENT_QUOTES, 'UTF-8') . '">';
    $extra = "    <link rel=\"stylesheet\" href=\"" . CARPETA_OPT . "/css/optativas.css\">\n";
    foreach ($GLOBALS['cabeceraExtra'] as $linea) {
        $extra .= "    $linea\n";
    }
    $html = preg_replace('/<head>/i', '<head>' . $base, $html, 1);
    $html = preg_replace('#</head>#i', $extra . '</head>', $html, 1);
    // Enlaces a fragmentos de la propia página: con <base> irían a la raíz del sitio
    $actual = htmlspecialchars(URL_PAGINA_REAL . (($_SERVER['QUERY_STRING'] ?? '') !== '' ? '?' . $_SERVER['QUERY_STRING'] : ''), ENT_QUOTES, 'UTF-8');
    return str_replace('href="#', 'href="' . $actual . '#', $html);
});

// Ya se puede cargar el código del sitio (sesión, base de datos, funciones comunes)
require_once RAIZ_APP . '/includes/funciones.php';
