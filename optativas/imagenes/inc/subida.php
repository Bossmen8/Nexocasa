<?php
/*
 * OPTATIVA PHP (TRATAMIENTO DE IMÁGENES) - Subida múltiple de archivos.
 *
 * Con <input type="file" name="fotos[]" multiple>, PHP organiza $_FILES['fotos'] "al revés": un array
 * por cada dato (name, type, tmp_name, error, size) con una posición por fichero. normalizarFicheros()
 * lo convierte en una lista con un array por fichero, que es más cómodo de recorrer.
 *
 * Seguridad al guardar cada foto:
 *   · Se comprueba que el fichero llega por HTTP POST (is_uploaded_file) y su tamaño.
 *   · El tipo se averigua leyendo el CONTENIDO con getimagesize(), nunca por la extensión ni por el
 *     tipo MIME que envía el navegador (los dos los puede falsear el usuario).
 *   · El nombre del fichero lo genera el servidor (anuncio7-a1b2c3d4e5f6.jpg): no se usa el nombre que
 *     envía el usuario, que podría tener "../", espacios, tildes o pisar otra foto.
 *   · Con GD la foto se vuelve a dibujar y se guarda de nuevo: se eliminan los metadatos (EXIF con la
 *     ubicación GPS, por ejemplo) y cualquier contenido extra escondido en el fichero. Si es muy grande
 *     se reduce proporcionalmente.
 */
require_once __DIR__ . '/gd.php';

/** [MB por foto, número máximo de fotos]: lo que dice la configuración, sin pasar de los límites de php.ini. */
function limitesSubida(): array
{
    $mb = (float) configOpt('Subida', 'MaxMB', 8);
    $mb = min($mb, bytesIni((string) ini_get('upload_max_filesize')) / 1048576);
    $fotos = min((int) configOpt('Subida', 'MaxFotos', 20), (int) ini_get('max_file_uploads') ?: 20);
    return [round($mb, 1), max(1, $fotos)];
}

/** Convierte un valor de php.ini como "40M" o "2G" en bytes. */
function bytesIni(string $valor): int
{
    $valor = trim($valor);
    $numero = (int) $valor;
    return match (strtoupper(substr($valor, -1))) {
        'G' => $numero * 1073741824,
        'M' => $numero * 1048576,
        'K' => $numero * 1024,
        default => $numero,
    };
}

/** true si la petición POST era más grande que post_max_size (PHP descarta entonces $_POST y $_FILES). */
function peticionDemasiadoGrande(): bool
{
    $longitud = (int) ($_SERVER['CONTENT_LENGTH'] ?? 0);
    $maximo = bytesIni((string) ini_get('post_max_size'));
    return $maximo > 0 && $longitud > $maximo;
}

/** Lista de ficheros de un <input type="file" multiple>: [['name', 'tmp_name', 'error', 'size'], ...]. */
function normalizarFicheros(string $campo): array
{
    $f = $_FILES[$campo] ?? null;
    if (!is_array($f) || !is_array($f['name'] ?? null)) {
        return [];
    }
    $lista = [];
    foreach ($f['name'] as $i => $nombre) {
        if (($f['error'][$i] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            continue;   // <input> vacío
        }
        $lista[$i] = [
            'name' => is_string($nombre) ? $nombre : '',
            'tmp_name' => (string) ($f['tmp_name'][$i] ?? ''),
            'error' => (int) ($f['error'][$i] ?? UPLOAD_ERR_NO_FILE),
            'size' => (int) ($f['size'][$i] ?? 0),
        ];
    }
    return $lista;
}

/** Mensaje para cada código de error de la subida ($_FILES[...]['error']). */
function errorSubida(int $codigo): string
{
    return match ($codigo) {
        UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'el fichero es demasiado grande.',
        UPLOAD_ERR_PARTIAL => 'el fichero solo se ha recibido en parte. Vuelve a intentarlo.',
        UPLOAD_ERR_NO_TMP_DIR, UPLOAD_ERR_CANT_WRITE, UPLOAD_ERR_EXTENSION => 'el servidor no ha podido guardar el fichero.',
        default => 'no se ha recibido el fichero.',
    };
}

/** Nombre original del fichero, limpio, para mostrarlo y usarlo como título por defecto. */
function nombreOriginal(string $nombre): string
{
    $nombre = basename(str_replace('\\', '/', $nombre));
    $nombre = preg_replace('/[\x00-\x1F\x7F]/u', '', $nombre) ?? '';
    return mb_substr(trim($nombre), 0, 255) ?: 'foto';
}

/**
 * Valida y guarda en img/ una foto subida. Devuelve [datos, null] si se ha guardado o [null, error].
 *   datos = ['fichero' => nombre guardado, 'reducida' => bool, 'medidas' => '1600 x 1200']
 */
function guardarFotoSubida(array $f, int $idAnuncio, int $maxBytes): array
{
    if ($f['error'] !== UPLOAD_ERR_OK) {
        return [null, errorSubida($f['error'])];
    }
    if (!is_uploaded_file($f['tmp_name'])) {
        return [null, 'no se ha recibido el fichero.'];
    }
    if ($f['size'] <= 0 || $f['size'] > $maxBytes) {
        return [null, 'el fichero ocupa más de ' . round($maxBytes / 1048576, 1) . ' MB.'];
    }
    $info = @getimagesize($f['tmp_name']);
    $tipo = $info[2] ?? null;
    if ($info === false || !isset(TIPOS_GD[$tipo])) {
        return [null, 'no es una imagen JPEG, PNG, GIF ni WebP.'];
    }
    [$ancho, $alto] = $info;
    if ($ancho < 1 || $alto < 1 || $ancho * $alto > 50_000_000) {
        return [null, 'las medidas de la imagen no son válidas o es demasiado grande (más de 50 megapíxeles).'];
    }

    $carpeta = rutaServidor(opcionSitio('RutaFotos', 'img/'));
    $fichero = sprintf('anuncio%d-%s.%s', $idAnuncio, bin2hex(random_bytes(6)), TIPOS_GD[$tipo]);
    $destino = $carpeta . $fichero;
    $maxLado = max(100, (int) configOpt('Subida', 'MaxLado', 1600));
    $reducida = false;

    if (gdDisponible() && ($imagen = abrirImagen($f['tmp_name'], $tipo)) !== null) {
        $imagen = corregirOrientacion($imagen, $f['tmp_name'], $tipo);
        $transparente = $tipo !== IMAGETYPE_JPEG;
        if (imagesx($imagen) > $maxLado || imagesy($imagen) > $maxLado) {
            $imagen = redimensionar($imagen, $maxLado, $maxLado, $transparente);
            $reducida = true;
        } elseif ($transparente) {
            imagesavealpha($imagen, true);
        }
        if ($tipo === IMAGETYPE_GIF && $reducida) {
            imagetruecolortopalette($imagen, true, 255);   // GIF solo admite 256 colores
        }
        $ancho = imagesx($imagen);
        $alto = imagesy($imagen);
        if (!guardarImagen($imagen, $destino, $tipo)) {
            return [null, 'el servidor no ha podido guardar la foto.'];
        }
    } elseif (!move_uploaded_file($f['tmp_name'], $destino)) {
        // Sin GD (o si GD no puede abrirla) se guarda el fichero tal cual
        return [null, 'el servidor no ha podido guardar la foto.'];
    }
    return [['fichero' => $fichero, 'reducida' => $reducida, 'medidas' => "$ancho x $alto"], null];
}
