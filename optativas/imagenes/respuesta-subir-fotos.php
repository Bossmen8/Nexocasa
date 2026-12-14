<?php
/*
 * OPTATIVA PHP (TRATAMIENTO DE IMÁGENES) - Respuesta de "Subir fotos": guarda las fotos e INSERTA una
 * fila en Fotos por cada una. Cada foto se valida por separado: si una falla, las demás se suben igual
 * y se informa de cuáles no se han podido subir y por qué.
 *   · Título: el que escriba el usuario (cargador avanzado) o, si no escribe nada, el nombre del archivo.
 *   · Texto alternativo: el que escriba el usuario (se valida igual que en "Añadir foto": de 10 a 255
 *     caracteres y sin empezar por «foto», «imagen»...) o, si no escribe nada, un texto fijo por defecto.
 * Si el anuncio no tenía foto principal (o se marca la casilla), la primera foto subida pasa a serlo.
 * Al terminar se vuelve a subir-fotos.php con el resultado (flashdata): recargar no repite la subida.
 */
require_once __DIR__ . '/../comun/contexto.php';
requerirAcceso();
require_once RAIZ_APP . '/includes/filtrado.php';
require_once RAIZ_APP . '/includes/anuncios.php';
require_once __DIR__ . '/inc/subida.php';

$volver = opt('imagenes/subir-fotos.php');
requerirPost($volver);

// Si el envío supera post_max_size, PHP descarta TODO ($_POST y $_FILES), incluido el token CSRF
if (peticionDemasiadoGrande()) {
    guardarFlash('subida', ['errores' => ['fotos' => 'Las fotos elegidas ocupan demasiado en total (máximo '
        . ini_get('post_max_size') . ' por envío). Súbelas en varias veces.']]);
    redirigir($volver);
}
comprobarCSRF($volver);

$idAnuncio = filter_var(leer($_POST, 'anuncio'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$anuncio = $idAnuncio === false ? null
    : consultarFila('SELECT IdAnuncio, Titulo, FPrincipal FROM Anuncios WHERE IdAnuncio = ? AND Usuario = ?',
                    'ii', [$idAnuncio, idUsuarioActual()]);
$ficheros = normalizarFicheros('fotos');
[$maxMB, $maxFotos] = limitesSubida();

$errores = [];
if ($anuncio === null) {
    $errores['anuncio'] = leer($_POST, 'anuncio') === '' ? 'Debes elegir el anuncio.' : 'El anuncio elegido no existe o no es tuyo.';
}
if (!$ficheros) {
    $errores['fotos'] = 'Debes elegir al menos una foto.';
} elseif (count($ficheros) > $maxFotos) {
    $errores['fotos'] = "Has elegido " . count($ficheros) . " fotos: como mucho se pueden subir $maxFotos en cada envío.";
}
if ($errores) {
    guardarFlash('subida', ['errores' => $errores, 'anuncio' => leer($_POST, 'anuncio')]);
    redirigir($volver, $anuncio ? ['anuncio' => $anuncio['IdAnuncio']] : []);
}

$titulos = is_array($_POST['titulos'] ?? null) ? $_POST['titulos'] : [];
$alternativos = is_array($_POST['alternativos'] ?? null) ? $_POST['alternativos'] : [];
$alternativoDefecto = mb_substr(
    configOpt('Subida', 'AlternativoPorDefecto', 'Vista del inmueble del anuncio') . ': ' . $anuncio['Titulo'], 0, 255);
$hacerPrincipal = leer($_POST, 'principal') === '1' || $anuncio['FPrincipal'] === null;

$subidas = [];
$rechazadas = [];
foreach ($ficheros as $i => $f) {
    $nombre = nombreOriginal($f['name']);
    $titulo = leer($titulos, (string) $i);
    $alternativo = leer($alternativos, (string) $i);

    // Primero se validan los textos (si hay error, no se llega a guardar el fichero)
    $error = $titulo === '' ? null : errorTexto($titulo, 'el título de la foto', 255);
    $error ??= $alternativo === '' ? null : errorAlternativo($alternativo);
    if ($error !== null) {
        $rechazadas[] = ['nombre' => $nombre, 'error' => $error];
        continue;
    }
    [$datos, $error] = guardarFotoSubida($f, (int) $anuncio['IdAnuncio'], (int) ($maxMB * 1048576));
    if ($datos === null) {
        $rechazadas[] = ['nombre' => $nombre, 'error' => 'No se ha subido porque ' . $error];
        continue;
    }

    $titulo = $titulo !== '' ? $titulo : $nombre;                   // cargador sencillo: nombre del archivo
    $alternativo = $alternativo !== '' ? $alternativo : $alternativoDefecto;
    ejecutar('INSERT INTO Fotos (Titulo, Foto, Alternativo, Anuncio) VALUES (?, ?, ?, ?)', 'sssi',
             [$titulo, $datos['fichero'], $alternativo, $anuncio['IdAnuncio']]);

    $principal = false;
    if ($hacerPrincipal) {
        ejecutar('UPDATE Anuncios SET FPrincipal = ?, Alternativo = ? WHERE IdAnuncio = ?', 'ssi',
                 [$datos['fichero'], $alternativo, $anuncio['IdAnuncio']]);
        $hacerPrincipal = false;
        $principal = true;
    }
    $subidas[] = $datos + ['titulo' => $titulo, 'alternativo' => $alternativo, 'principal' => $principal];
}

guardarFlash('subida', [
    'anuncio' => (string) $anuncio['IdAnuncio'],
    'resultado' => [
        'idAnuncio' => (int) $anuncio['IdAnuncio'],
        'anuncio' => $anuncio['Titulo'],
        'subidas' => $subidas,
        'rechazadas' => $rechazadas,
    ],
]);
redirigir($volver, ['anuncio' => $anuncio['IdAnuncio']]);
