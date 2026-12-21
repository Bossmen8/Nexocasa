<?php
/*
 * PRÁCTICA 11 - Subida, almacenamiento y borrado seguro de las fotografías.
 *
 * Dónde se guardan (config/config.ini, sección [Sitio]):
 *   · Fotos de los anuncios  → RutaFotos          (img/)
 *   · Fotos de los usuarios  → RutaFotosUsuarios  (img/usuarios/)  — todas en el MISMO directorio
 *
 * Nombres de los ficheros: NUNCA se usa el nombre que envía el navegador. Se genera uno nuevo con un
 * prefijo y 16 caracteres aleatorios (random_bytes), y la extensión sale del tipo REAL del fichero:
 *   anuncio-7-20261221-101530-9f3a1c0b5e2d4f6a.jpg     usuario-0c1d2e3f4a5b6c7d.png
 * Así no hay colisiones aunque dos usuarios suban "foto.jpg", o un usuario suba dos ficheros con el
 * mismo nombre al mismo anuncio o a anuncios distintos (y además se comprueba con file_exists()).
 *
 * Comprobaciones de seguridad de la subida (OWASP File Upload Cheat Sheet):
 *   1. Código de error de la subida ($_FILES[...]['error']).
 *   2. is_uploaded_file(): el fichero temporal viene de verdad de una subida HTTP POST.
 *   3. Tamaño máximo (config.ini → [Fotos] TamanoMaximo), aparte del de php.ini.
 *   4. Tipo REAL del contenido con finfo_file() / mime_content_type() (no se confía en
 *      $_FILES[...]['type'], que lo envía el navegador y se puede falsificar).
 *   5. getimagesize(): tiene que ser una imagen que se pueda leer, de dimensiones razonables.
 *   6. Solo JPEG, PNG, GIF y WebP. No se admite SVG: puede llevar JavaScript dentro (XSS).
 *   7. move_uploaded_file() al directorio de destino con el nombre generado.
 *
 * Borrado: un fichero solo se borra si ya no lo usa ninguna fila de la base de datos (las fotos de
 * ejemplo comparten ficheros entre anuncios) y si está de verdad dentro del directorio de fotos.
 */
require_once __DIR__ . '/funciones.php';

/** Tipos de imagen admitidos: tipo MIME => extensión con la que se guarda. */
const TIPOS_FOTO = [
    'image/jpeg' => 'jpg',
    'image/png'  => 'png',
    'image/gif'  => 'gif',
    'image/webp' => 'webp',
];

/** Mensajes para los códigos de error de la subida de PHP. */
const ERRORES_SUBIDA = [
    UPLOAD_ERR_INI_SIZE   => 'El fichero es más grande de lo que permite el servidor.',
    UPLOAD_ERR_FORM_SIZE  => 'El fichero es más grande de lo permitido.',
    UPLOAD_ERR_PARTIAL    => 'El fichero solo se ha subido en parte. Vuelve a intentarlo.',
    UPLOAD_ERR_NO_TMP_DIR => 'El servidor no tiene un directorio temporal para las subidas.',
    UPLOAD_ERR_CANT_WRITE => 'El servidor no ha podido escribir el fichero en el disco.',
    UPLOAD_ERR_EXTENSION  => 'Una extensión de PHP ha detenido la subida del fichero.',
];

/** Tamaño máximo de una foto en bytes (config.ini; por defecto 2 MB). */
function tamanoMaximoFoto(): int
{
    $config = (int) (config()['Fotos']['TamanoMaximo'] ?? 0);
    return $config > 0 ? $config : 2 * 1024 * 1024;
}

/** "2 MB", "512 KB"... */
function textoTamano(int $bytes): string
{
    if ($bytes >= 1024 * 1024) {
        return str_replace('.', ',', (string) round($bytes / (1024 * 1024), 1)) . ' MB';
    }
    return max(1, (int) ceil($bytes / 1024)) . ' KB';
}

/** Texto de ayuda para los campos de tipo file. */
function ayudaFoto(): string
{
    return 'Formatos JPEG, PNG, GIF o WebP, de ' . textoTamano(tamanoMaximoFoto()) . ' como máximo.';
}

/** Campo oculto MAX_FILE_SIZE: PHP corta antes la subida si el fichero es más grande. Va ANTES del input file. */
function campoTamanoMaximo(): string
{
    return '<input type="hidden" name="MAX_FILE_SIZE" value="' . tamanoMaximoFoto() . '">';
}

/** Directorio del servidor (ruta absoluta, terminada en /) para una opción de ruta de config.ini. */
function directorioFotos(string $opcionRuta): string
{
    $relativa = trim((string) opcionSitio($opcionRuta, 'img/'), '/\\');
    return dirname(__DIR__) . '/' . $relativa . '/';
}

/** Tipo MIME real del contenido del fichero (inspección binaria), o '' si no se puede saber. */
function tipoRealFichero(string $ruta): string
{
    if (class_exists('finfo')) {
        $tipo = (new finfo(FILEINFO_MIME_TYPE))->file($ruta);
    } elseif (function_exists('mime_content_type')) {
        $tipo = mime_content_type($ruta);
    } else {
        $info = @getimagesize($ruta);
        $tipo = $info['mime'] ?? '';
    }
    return is_string($tipo) ? strtolower($tipo) : '';
}

/**
 * Comprueba la foto enviada en el campo $campo de un formulario.
 * Devuelve [foto, error]:
 *   foto   null si no se ha enviado ninguna (o hay error); si no, ['tmp' => ruta temporal, 'ext' => 'jpg',
 *          'original' => nombre original (solo para mostrarlo), 'bytes' => tamaño]
 *   error  mensaje de error o null.
 */
function validarFotoSubida(string $campo, bool $obligatoria = false): array
{
    $f = $_FILES[$campo] ?? null;
    // Un campo manipulado (foto[]=...) llega como array de arrays: se trata como si no hubiese fichero
    if (!is_array($f) || !is_int($f['error'] ?? null) || !is_string($f['tmp_name'] ?? null)) {
        return [null, $obligatoria ? 'Debes elegir el fichero de la foto.' : null];
    }
    if ($f['error'] === UPLOAD_ERR_NO_FILE) {
        return [null, $obligatoria ? 'Debes elegir el fichero de la foto.' : null];
    }
    if ($f['error'] !== UPLOAD_ERR_OK) {
        $mensaje = ERRORES_SUBIDA[$f['error']] ?? 'Se ha producido un error al subir el fichero.';
        if (in_array($f['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) {
            $mensaje .= ' El máximo es ' . textoTamano(tamanoMaximoFoto()) . '.';
        }
        return [null, $mensaje];
    }
    if (!is_uploaded_file($f['tmp_name'])) {
        return [null, 'El fichero recibido no es válido.'];
    }

    $bytes = filesize($f['tmp_name']);
    if ($bytes === false || $bytes === 0) {
        return [null, 'El fichero está vacío.'];
    }
    if ($bytes > tamanoMaximoFoto()) {
        return [null, 'La foto ocupa ' . textoTamano($bytes) . ' y el máximo es ' . textoTamano(tamanoMaximoFoto()) . '.'];
    }

    $tipo = tipoRealFichero($f['tmp_name']);
    if (!isset(TIPOS_FOTO[$tipo])) {
        return [null, 'El fichero no es una imagen JPEG, PNG, GIF o WebP (cambiarle la extensión no sirve: se comprueba su contenido).'];
    }
    $info = @getimagesize($f['tmp_name']);
    if ($info === false || $info[0] < 1 || $info[1] < 1) {
        return [null, 'La imagen está dañada o no se puede leer.'];
    }
    $maximo = (int) (config()['Fotos']['DimensionMaxima'] ?? 8000);
    if ($info[0] > $maximo || $info[1] > $maximo) {
        return [null, "La imagen mide {$info[0]} × {$info[1]} píxeles; como máximo puede medir $maximo × $maximo."];
    }

    $original = is_string($f['name'] ?? null) ? basename($f['name']) : '';
    return [['tmp' => $f['tmp_name'], 'ext' => TIPOS_FOTO[$tipo], 'original' => $original, 'bytes' => $bytes], null];
}

/**
 * Mueve la foto ya validada al directorio de $opcionRuta con un nombre único que empieza por $prefijo.
 * Devuelve el nombre del fichero (lo que se guarda en la base de datos) o null si no se ha podido guardar.
 */
function guardarFotoSubida(array $foto, string $opcionRuta, string $prefijo): ?string
{
    $directorio = directorioFotos($opcionRuta);
    if (!is_dir($directorio) && !mkdir($directorio, 0755, true) && !is_dir($directorio)) {
        error_log("Nexocasa: no se puede crear el directorio de fotos $directorio");
        return null;
    }
    if (!is_writable($directorio)) {
        error_log("Nexocasa: no se puede escribir en el directorio de fotos $directorio");
        return null;
    }
    $prefijo = preg_replace('/[^a-z0-9-]/', '', strtolower($prefijo));
    do {
        $nombre = $prefijo . '-' . bin2hex(random_bytes(8)) . '.' . $foto['ext'];
    } while (file_exists($directorio . $nombre));

    if (!move_uploaded_file($foto['tmp'], $directorio . $nombre)) {
        error_log("Nexocasa: move_uploaded_file() ha fallado al guardar $nombre");
        return null;
    }
    @chmod($directorio . $nombre, 0644);
    return $nombre;
}

/** Nombre de fichero sencillo (sin rutas ni "../"): lo único que se acepta para borrar. */
function nombreFicheroSeguro(?string $nombre): bool
{
    return $nombre !== null && $nombre !== '' && preg_match('/^[\w-][\w.-]*$/', $nombre) === 1
        && !str_contains($nombre, '..');
}

/**
 * Borra físicamente un fichero del directorio de $opcionRuta. Comprueba que el nombre es sencillo, que
 * el fichero existe, que está DENTRO del directorio (realpath) y que se tienen permisos.
 * Devuelve true si se ha borrado.
 */
function borrarFichero(?string $nombre, string $opcionRuta): bool
{
    if (!nombreFicheroSeguro($nombre)) {
        return false;
    }
    $directorio = realpath(directorioFotos($opcionRuta));
    $ruta = realpath(directorioFotos($opcionRuta) . $nombre);
    if ($directorio === false || $ruta === false || !is_file($ruta)
        || dirname($ruta) !== $directorio) {
        return false;
    }
    // Nunca se borran las imágenes por defecto aunque alguien las haya puesto en la base de datos
    foreach (['FotoPorDefecto', 'FotoUsuarioPorDefecto'] as $opcion) {
        $porDefecto = realpath(dirname(__DIR__) . '/' . opcionSitio($opcion, ''));
        if ($porDefecto !== false && $porDefecto === $ruta) {
            return false;
        }
    }
    if (!is_writable($directorio)) {
        error_log("Nexocasa: sin permiso para borrar $ruta");
        return false;
    }
    if (!unlink($ruta)) {
        error_log("Nexocasa: no se ha podido borrar $ruta");
        return false;
    }
    return true;
}

/**
 * Borra el fichero de una foto de ANUNCIO si ya no lo usa ninguna foto (tabla Fotos) ni ningún anuncio
 * como foto principal (Anuncios.FPrincipal). Hay que llamarla DESPUÉS del DELETE / UPDATE.
 */
function borrarFotoAnuncioSiNoSeUsa(?string $nombre): bool
{
    if (!nombreFicheroSeguro($nombre)) {
        return false;
    }
    $usos = (int) consultarValor(
        'SELECT (SELECT COUNT(*) FROM Fotos WHERE Foto = ?) + (SELECT COUNT(*) FROM Anuncios WHERE FPrincipal = ?)',
        'ss',
        [$nombre, $nombre]
    );
    return $usos === 0 && borrarFichero($nombre, 'RutaFotos');
}

/** Borra el fichero de una foto de USUARIO si ya no la usa ningún usuario. Después del UPDATE / DELETE. */
function borrarFotoUsuarioSiNoSeUsa(?string $nombre): bool
{
    if (!nombreFicheroSeguro($nombre)) {
        return false;
    }
    $usos = (int) consultarValor('SELECT COUNT(*) FROM Usuarios WHERE Foto = ?', 's', [$nombre]);
    return $usos === 0 && borrarFichero($nombre, 'RutaFotosUsuarios');
}

/** Borra varios ficheros de fotos de anuncios (sin repetir). Devuelve cuántos se han borrado. */
function borrarFotosAnuncioSiNoSeUsan(array $nombres): int
{
    $borrados = 0;
    foreach (array_unique(array_filter($nombres, 'is_string')) as $nombre) {
        $borrados += borrarFotoAnuncioSiNoSeUsa($nombre) ? 1 : 0;
    }
    return $borrados;
}

/** Ficheros que usa un anuncio: los de sus fotos y su foto principal. */
function ficherosDeAnuncio(int $idAnuncio): array
{
    $filas = consultar(
        'SELECT Foto AS Fichero FROM Fotos WHERE Anuncio = ?
         UNION SELECT FPrincipal FROM Anuncios WHERE IdAnuncio = ? AND FPrincipal IS NOT NULL',
        'ii',
        [$idAnuncio, $idAnuncio]
    );
    return array_column($filas, 'Fichero');
}

/** Ficheros de las fotos de TODOS los anuncios de un usuario. */
function ficherosDeAnunciosDeUsuario(int $idUsuario): array
{
    $filas = consultar(
        'SELECT f.Foto AS Fichero FROM Fotos f JOIN Anuncios a ON a.IdAnuncio = f.Anuncio WHERE a.Usuario = ?
         UNION SELECT FPrincipal FROM Anuncios WHERE Usuario = ? AND FPrincipal IS NOT NULL',
        'ii',
        [$idUsuario, $idUsuario]
    );
    return array_column($filas, 'Fichero');
}
