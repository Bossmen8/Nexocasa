<?php
/*
 * OPTATIVA PHP (TRATAMIENTO DE IMÁGENES) - Funciones de la biblioteca GD.
 *
 *   · Abrir una imagen JPEG, PNG, GIF o WebP y guardarla en el mismo formato.
 *   · Redimensionado PROPORCIONAL (la foto nunca se deforma: se mantiene la relación ancho/alto).
 *   · Miniaturas con CACHÉ en disco: la miniatura se genera la primera vez que se pide y se guarda en
 *     optativas/imagenes/cache/. Las siguientes veces se enlaza directamente el fichero ya generado
 *     (el servidor no vuelve a procesar la imagen). Si la foto original cambia, cambia su fecha de
 *     modificación y por tanto el nombre de la miniatura, así que se genera una nueva.
 *   · Efecto especial opcional (Figura 2 del enunciado): la foto principal sobre un "montón" de fotos
 *     del anuncio, giradas, con marco blanco y sombra.
 *   · Diagrama de barras dibujado con GD y devuelto con el esquema data: (base64), sin ficheros temporales.
 *
 * Las fotos SVG (las de los datos de prueba) son imágenes vectoriales: GD no puede abrirlas, pero
 * tampoco hace falta reducirlas (se ven bien a cualquier tamaño y ocupan muy poco), así que para ellas
 * se usa directamente el fichero original.
 */

const CARPETA_CACHE = RAIZ_OPT . '/imagenes/cache';
const URL_CACHE = CARPETA_OPT . '/imagenes/cache';

// Tipos de imagen que se pueden procesar: tipo de getimagesize() => extensión
const TIPOS_GD = [
    IMAGETYPE_JPEG => 'jpg',
    IMAGETYPE_PNG  => 'png',
    IMAGETYPE_GIF  => 'gif',
    IMAGETYPE_WEBP => 'webp',
];

/** true si la extensión GD está activada (extension=gd en php.ini). */
function gdDisponible(): bool
{
    return function_exists('imagecreatetruecolor');
}

/** Tipo de imagen (IMAGETYPE_...) de un fichero, o null si no es una imagen que GD sepa procesar. */
function tipoImagen(string $ruta): ?int
{
    $info = @getimagesize($ruta);   // lee la cabecera del fichero: no se fía de la extensión
    return ($info !== false && isset(TIPOS_GD[$info[2]])) ? $info[2] : null;
}

/** Abre una imagen con la función imagecreatefrom...() de su formato. */
function abrirImagen(string $ruta, ?int $tipo = null): ?GdImage
{
    $tipo ??= tipoImagen($ruta);
    $imagen = match ($tipo) {
        IMAGETYPE_JPEG => @imagecreatefromjpeg($ruta),
        IMAGETYPE_PNG  => @imagecreatefrompng($ruta),
        IMAGETYPE_GIF  => @imagecreatefromgif($ruta),
        IMAGETYPE_WEBP => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($ruta) : false,
        default        => false,
    };
    return $imagen instanceof GdImage ? $imagen : null;
}

/** Guarda una imagen en un fichero con el formato indicado. */
function guardarImagen(GdImage $imagen, string $ruta, int $tipo, int $calidad = 90): bool
{
    return match ($tipo) {
        IMAGETYPE_JPEG => imagejpeg($imagen, $ruta, $calidad),
        IMAGETYPE_PNG  => imagepng($imagen, $ruta, 6),
        IMAGETYPE_GIF  => imagegif($imagen, $ruta),
        IMAGETYPE_WEBP => function_exists('imagewebp') && imagewebp($imagen, $ruta, $calidad),
        default        => false,
    };
}

/**
 * Medidas proporcionales para que una imagen de $ancho x $alto quepa en $maxAncho x $maxAlto.
 * Se usa el MENOR de los dos factores de escala, así ninguno de los dos lados se pasa del máximo.
 * Si la imagen ya es más pequeña, no se amplía (se vería borrosa).
 */
function medidasProporcionales(int $ancho, int $alto, int $maxAncho, int $maxAlto): array
{
    $escala = min($maxAncho / $ancho, $maxAlto / $alto, 1);
    return [max(1, (int) round($ancho * $escala)), max(1, (int) round($alto * $escala))];
}

/** Lienzo de color verdadero; si $transparente, con canal alfa (para PNG, GIF y WebP). */
function lienzo(int $ancho, int $alto, bool $transparente, array $fondo = [255, 255, 255]): GdImage
{
    $img = imagecreatetruecolor($ancho, $alto);
    if ($transparente) {
        imagealphablending($img, false);
        imagesavealpha($img, true);
        imagefill($img, 0, 0, imagecolorallocatealpha($img, 0, 0, 0, 127));
        imagealphablending($img, true);
    } else {
        imagefill($img, 0, 0, imagecolorallocate($img, ...$fondo));
    }
    return $img;
}

/** Redimensiona proporcionalmente una imagen con imagecopyresampled() (mejor calidad que imagecopyresized). */
function redimensionar(GdImage $origen, int $maxAncho, int $maxAlto, bool $transparente = false): GdImage
{
    [$ancho, $alto] = medidasProporcionales(imagesx($origen), imagesy($origen), $maxAncho, $maxAlto);
    $destino = lienzo($ancho, $alto, $transparente);
    if ($transparente) {
        imagealphablending($destino, false);   // copia también los píxeles transparentes tal cual
    }
    imagecopyresampled($destino, $origen, 0, 0, 0, 0, $ancho, $alto, imagesx($origen), imagesy($origen));
    if ($transparente) {
        imagesavealpha($destino, true);
    }
    return $destino;
}

/**
 * Las fotos hechas con el móvil suelen venir "tumbadas" y llevan en los metadatos EXIF la orientación
 * correcta. Al guardar la foto con GD se pierden esos metadatos, así que se gira la imagen antes.
 * (Solo si la extensión exif está activada; si no, la foto se queda como venía.)
 */
function corregirOrientacion(GdImage $imagen, string $ruta, int $tipo): GdImage
{
    if ($tipo !== IMAGETYPE_JPEG || !function_exists('exif_read_data')) {
        return $imagen;
    }
    $exif = @exif_read_data($ruta);
    $grados = match ((int) ($exif['Orientation'] ?? 1)) {
        3 => 180,
        6 => -90,   // imagerotate gira en sentido contrario a las agujas del reloj
        8 => 90,
        default => 0,
    };
    return $grados === 0 ? $imagen : (imagerotate($imagen, $grados, 0) ?: $imagen);
}

// ---------- Miniaturas con caché ----------

/** Ruta en el servidor del fichero original de una foto de anuncio (null si no es un nombre válido). */
function rutaOriginal(?string $fichero): ?string
{
    if ($fichero === null || !preg_match('/^[\w.-]+$/u', $fichero)) {
        return null;
    }
    return rutaServidor(opcionSitio('RutaFotos', 'img/') . $fichero);
}

/**
 * URL de la miniatura de una foto de anuncio (relativa a la raíz del sitio).
 *   · Foto inexistente o nombre no válido → foto por defecto (img/sin-foto.svg).
 *   · SVG, o GD no disponible → la foto original.
 *   · JPEG, PNG, GIF o WebP → miniatura JPEG reducida proporcionalmente, guardada en la caché.
 */
function urlMiniatura(?string $fichero, ?int $maxAncho = null, ?int $maxAlto = null): string
{
    $maxAncho ??= (int) configOpt('Miniaturas', 'Ancho', 240);
    $maxAlto ??= (int) configOpt('Miniaturas', 'Alto', 180);
    $ruta = rutaOriginal($fichero);
    if ($ruta === null || !is_file($ruta)) {
        return opcionSitio('FotoPorDefecto', 'img/sin-foto.svg');
    }
    $original = opcionSitio('RutaFotos', 'img/') . $fichero;
    $tipo = gdDisponible() ? tipoImagen($ruta) : null;
    if ($tipo === null) {
        return $original;               // SVG (o GD desactivado): se usa tal cual
    }

    // El nombre depende de la foto, su fecha de modificación, su tamaño y las medidas de la miniatura
    $calidad = (int) configOpt('Miniaturas', 'Calidad', 82);
    $huella = substr(md5($fichero . '|' . filemtime($ruta) . '|' . filesize($ruta) . "|$maxAncho|$maxAlto|$calidad"), 0, 12);
    $nombre = pathinfo($fichero, PATHINFO_FILENAME) . "-{$maxAncho}x{$maxAlto}-$huella.jpg";
    $destino = CARPETA_CACHE . '/' . $nombre;

    if (!is_file($destino)) {
        $imagen = abrirImagen($ruta, $tipo);
        if ($imagen === null || !is_dir(CARPETA_CACHE) && !@mkdir(CARPETA_CACHE, 0755, true)) {
            return $original;
        }
        // La miniatura es JPEG: las zonas transparentes de un PNG/GIF/WebP se rellenan de blanco
        $miniatura = redimensionar($imagen, $maxAncho, $maxAlto);
        // Se escribe en un fichero temporal y luego se renombra: así otra petición simultánea nunca
        // enlaza una miniatura a medio escribir
        $temporal = $destino . '.' . bin2hex(random_bytes(4)) . '.tmp';
        if (!imagejpeg($miniatura, $temporal, $calidad) || !@rename($temporal, $destino)) {
            @unlink($temporal);
            return $original;
        }
    }
    return URL_CACHE . '/' . rawurlencode($nombre);
}

/** Medidas (ancho, alto) de una imagen a partir de su URL relativa a la raíz, o null si no se sabe. */
function medidasImagen(string $url): ?array
{
    $info = @getimagesize(rutaServidor(rawurldecode($url)));
    return $info === false ? null : [$info[0], $info[1]];
}

/** Atributos width y height de una miniatura (evitan que la página "salte" al cargar las imágenes). */
function atributosMedidas(string $url, int $anchoSvg = 240): string
{
    $medidas = medidasImagen($url);
    return $medidas ? ' width="' . $medidas[0] . '" height="' . $medidas[1] . '"' : ' width="' . $anchoSvg . '"';
}

// ---------- Efecto especial (opcional): montón de fotos ----------

/**
 * Imagen PNG (con transparencia) con la foto principal encima de un montón con hasta dos fotos más del
 * anuncio, giradas, cada una con un marco blanco y una sombra, como en la Figura 2 del enunciado.
 * Solo se pueden usar fotos JPEG, PNG, GIF o WebP. Si la principal no lo es, se devuelve null y se
 * muestra la miniatura normal. También se guarda en la caché.
 *   $ficheros  Nombres de fichero: el primero es la foto principal.
 */
function urlMontonFotos(array $ficheros, int $lado = 220): ?string
{
    if (!gdDisponible() || !$ficheros) {
        return null;
    }
    $validos = [];
    $huella = "$lado";
    foreach (array_values(array_unique($ficheros)) as $i => $fichero) {
        $ruta = rutaOriginal($fichero);
        $tipo = ($ruta !== null && is_file($ruta)) ? tipoImagen($ruta) : null;
        if ($tipo === null) {
            if ($i === 0) {
                return null;            // la foto principal no se puede procesar
            }
            continue;
        }
        $validos[] = [$ruta, $tipo];
        $huella .= '|' . $fichero . '|' . filemtime($ruta);
        if (count($validos) === 3) {
            break;
        }
    }
    $nombre = 'monton-' . substr(md5($huella), 0, 16) . '.png';
    $destino = CARPETA_CACHE . '/' . $nombre;
    if (is_file($destino)) {
        return URL_CACHE . '/' . $nombre;
    }

    $margen = (int) round($lado * 0.18);            // sitio para las fotos giradas y la sombra
    $total = $lado + 2 * $margen;
    $lienzo = lienzo($total, $total, true);
    $giros = [0, -9, 7];                            // la principal recta; las demás, giradas

    // Se dibuja de atrás hacia delante: primero las fotos del fondo, la principal la última
    foreach (array_reverse(array_keys($validos)) as $i) {
        [$ruta, $tipo] = $validos[$i];
        $imagen = abrirImagen($ruta, $tipo);
        if ($imagen === null) {
            continue;
        }
        $foto = fotoConMarco(redimensionar($imagen, (int) ($lado * 0.86), (int) ($lado * 0.86)));
        if ($giros[$i] !== 0) {
            $transparente = imagecolorallocatealpha($foto, 0, 0, 0, 127);
            $foto = imagerotate($foto, $giros[$i], $transparente);
            imagesavealpha($foto, true);
        }
        $x = (int) (($total - imagesx($foto)) / 2);
        $y = (int) (($total - imagesy($foto)) / 2);
        imagecopy($lienzo, $foto, $x, $y, 0, 0, imagesx($foto), imagesy($foto));
    }
    imagesavealpha($lienzo, true);
    if (!is_dir(CARPETA_CACHE) && !@mkdir(CARPETA_CACHE, 0755, true)) {
        return null;
    }
    $temporal = $destino . '.' . bin2hex(random_bytes(4)) . '.tmp';
    if (!imagepng($lienzo, $temporal, 6) || !@rename($temporal, $destino)) {
        @unlink($temporal);
        return null;
    }
    return URL_CACHE . '/' . $nombre;
}

/** Añade a una foto un marco blanco (como una fotografía de papel) y una sombra suave semitransparente. */
function fotoConMarco(GdImage $foto): GdImage
{
    $borde = max(4, (int) round(imagesx($foto) * 0.04));
    $sombra = max(3, (int) round($borde * 0.8));
    $ancho = imagesx($foto) + 2 * $borde;
    $alto = imagesy($foto) + 2 * $borde;
    $marco = lienzo($ancho + $sombra, $alto + $sombra, true);
    // Sombra: varios rectángulos negros muy transparentes, desplazados (simula un difuminado)
    for ($i = $sombra; $i >= 1; $i--) {
        $negro = imagecolorallocatealpha($marco, 0, 0, 0, 110 + (int) (17 * $i / $sombra));
        imagefilledrectangle($marco, $i, $i, $ancho - 1 + $i, $alto - 1 + $i, $negro);
    }
    imagefilledrectangle($marco, 0, 0, $ancho - 1, $alto - 1, imagecolorallocate($marco, 255, 255, 255));
    imagerectangle($marco, 0, 0, $ancho - 1, $alto - 1, imagecolorallocate($marco, 209, 213, 219));
    imagecopy($marco, $foto, $borde, $borde, 0, 0, imagesx($foto), imagesy($foto));
    return $marco;
}

// ---------- Diagrama de barras ----------

/**
 * Dibuja un diagrama de barras con GD y lo devuelve como URL data: (image/png en base64), para ponerlo
 * directamente en el src de un <img>: no hace falta un fichero temporal ni un segundo script.
 *   $etiquetas  Texto de cada barra (puede tener dos líneas separadas por "\n").
 *   $valores    Valor (entero) de cada barra, en el mismo orden.
 */
function graficoBarras(array $etiquetas, array $valores, string $titulo, int $ancho = 680, int $alto = 340): string
{
    $img = imagecreatetruecolor($ancho, $alto);
    imageantialias($img, true);
    $blanco = imagecolorallocate($img, 0xFF, 0xFF, 0xFF);
    $texto = imagecolorallocate($img, 0x1F, 0x29, 0x37);       // mismos colores que css/variables.css
    $suave = imagecolorallocate($img, 0x4B, 0x55, 0x63);
    $rejilla = imagecolorallocate($img, 0xE5, 0xE7, 0xEB);
    $eje = imagecolorallocate($img, 0x9C, 0xA3, 0xAF);
    $barra = imagecolorallocate($img, 0xF9, 0x74, 0x00);       // color primario de Nexocasa
    $barraOscura = imagecolorallocate($img, 0xC2, 0x5A, 0x00);
    imagefill($img, 0, 0, $blanco);

    // Zona del gráfico (márgenes para el título, los números del eje Y y las etiquetas del eje X)
    $izq = 48;
    $der = $ancho - 20;
    $arriba = 48;
    $abajo = $alto - 52;

    // Título centrado (fuente interna 5: la más grande de GD)
    $f = 5;
    imagestring($img, $f, (int) (($ancho - imagefontwidth($f) * strlen($titulo)) / 2), 14, $titulo, $texto);

    // Escala del eje Y: un máximo "redondo" (1, 2, 5, 10, 20, 50...) y como mucho 5 divisiones
    $maximo = max(1, max($valores ?: [0]));
    $paso = 1;
    foreach ([1, 2, 5, 10, 20, 25, 50, 100, 200, 250, 500, 1000] as $p) {
        $paso = $p;
        if ($maximo / $p <= 5) {
            break;
        }
    }
    $tope = (int) (ceil($maximo / $paso) * $paso);
    $altoUtil = $abajo - $arriba;

    // Líneas horizontales de la rejilla con su valor a la izquierda
    for ($v = 0; $v <= $tope; $v += $paso) {
        $y = (int) round($abajo - $v / $tope * $altoUtil);
        imageline($img, $izq, $y, $der, $y, $v === 0 ? $eje : $rejilla);
        $num = (string) $v;
        imagestring($img, 3, $izq - 8 - imagefontwidth(3) * strlen($num), $y - 7, $num, $suave);
    }
    imageline($img, $izq, $arriba, $izq, $abajo, $eje);

    // Barras
    $n = max(1, count($valores));
    $hueco = ($der - $izq) / $n;
    $anchoBarra = (int) min(60, $hueco * 0.6);
    foreach (array_values($valores) as $i => $valor) {
        $centro = (int) round($izq + $hueco * ($i + 0.5));
        $x1 = $centro - intdiv($anchoBarra, 2);
        $x2 = $x1 + $anchoBarra;
        $yBarra = (int) round($abajo - $valor / $tope * $altoUtil);
        if ($valor > 0) {
            imagefilledrectangle($img, $x1, $yBarra, $x2, $abajo - 1, $barra);
            imagerectangle($img, $x1, $yBarra, $x2, $abajo - 1, $barraOscura);
        }
        // Valor encima de la barra (también el 0, para que se vea que ese día no hubo fotos)
        $num = (string) $valor;
        imagestring($img, 4, $centro - intdiv(imagefontwidth(4) * strlen($num), 2), $yBarra - 18, $num, $texto);
        // Etiqueta debajo (una o dos líneas)
        foreach (explode("\n", (string) ($etiquetas[$i] ?? '')) as $linea => $parte) {
            imagestring($img, 3, $centro - intdiv(imagefontwidth(3) * strlen($parte), 2), $abajo + 8 + $linea * 16, $parte,
                $linea === 0 ? $texto : $suave);
        }
    }

    // Se captura la salida de imagepng() con el buffer de salida y se codifica en base64
    ob_start();
    imagepng($img);
    $png = ob_get_clean();
    return 'data:image/png;base64,' . base64_encode($png);
}
