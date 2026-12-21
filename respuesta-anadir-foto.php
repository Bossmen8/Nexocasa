<?php
/*
 * PRÁCTICA 10 - Respuesta a "Añadir foto a anuncio": valida los datos e INSERTA la foto en la tabla Fotos.
 *   · El anuncio tiene que ser del usuario.
 *   · El título es obligatorio.
 *   · El texto alternativo es obligatorio, de 10 a 255 caracteres y no puede empezar por un texto
 *     redundante ("foto", "imagen"...). Nunca se genera un texto alternativo automático.
 *   · PRÁCTICA 11: el fichero se comprueba (validarFotoSubida(): tamaño, tipo real, que sea una imagen)
 *     y se guarda en img/ con un nombre único: anuncio-<id>-<aleatorio>.<ext>. Así no chocan dos
 *     fotos con el mismo nombre original, ni de dos usuarios ni del mismo usuario en uno o varios anuncios.
 *     Si el INSERT falla, se borra el fichero.
 * Si el anuncio no tenía foto principal (o se marca la casilla), esta foto pasa a ser la principal.
 */
require_once 'includes/funciones.php';
requerirAcceso();
require_once 'includes/filtrado.php';
requerirPost('anadir-foto.php');
comprobarCSRF('anadir-foto.php');

$idAnuncio = filter_var(leer($_POST, 'anuncio'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$anuncio = $idAnuncio === false ? null : anuncioDelUsuario($idAnuncio);
$titulo = leer($_POST, 'titulo');
$alternativo = leer($_POST, 'texto-alternativo');
$principal = leer($_POST, 'principal') === '1';

$errores = [];
if ($anuncio === null) {
    $errores['anuncio'] = leer($_POST, 'anuncio') === '' ? 'Debes elegir el anuncio.' : 'El anuncio elegido no existe o no es tuyo.';
}
[$subida, $errores['foto']] = validarFotoSubida('foto', true);
$errores['texto-alternativo'] = errorAlternativo($alternativo);
$errores['titulo'] = errorTexto($titulo, 'el título de la foto', 255);
$errores = array_filter($errores);

if ($errores) {
    guardarFlash('foto', ['errores' => $errores, 'datos' => [
        'anuncio' => leer($_POST, 'anuncio'), 'titulo' => $titulo, 'texto-alternativo' => $alternativo,
        'principal' => $principal ? '1' : '',
    ]]);
    redirigir('anadir-foto.php', $anuncio ? ['anuncio' => $anuncio['id']] : []);
}

// Práctica 11: se guarda el fichero en el servidor con un nombre único
$fichero = guardarFotoSubida($subida, 'RutaFotos', 'anuncio-' . $anuncio['id'] . '-' . date('Ymd-His'));
if ($fichero === null) {
    guardarFlash('foto', ['errores' => ['foto' => 'No se ha podido guardar la foto en el servidor. Vuelve a intentarlo.'],
        'datos' => ['anuncio' => (string) $anuncio['id'], 'titulo' => $titulo, 'texto-alternativo' => $alternativo,
                    'principal' => $principal ? '1' : '']]);
    redirigir('anadir-foto.php', ['anuncio' => $anuncio['id']]);
}

$esPrincipal = $principal || $anuncio['fichero'] === null;
try {
    [, $idFoto] = ejecutar(
        'INSERT INTO Fotos (Titulo, Foto, Alternativo, Anuncio) VALUES (?, ?, ?, ?)',
        'sssi',
        [$titulo, $fichero, $alternativo, $anuncio['id']]
    );
    if ($esPrincipal) {
        ejecutar('UPDATE Anuncios SET FPrincipal = ?, Alternativo = ? WHERE IdAnuncio = ?', 'ssi',
                 [$fichero, $alternativo, $anuncio['id']]);
    }
} catch (Throwable $e) {
    if (empty($idFoto)) {
        borrarFichero($fichero, 'RutaFotos');   // la foto no ha llegado a la base de datos: no se deja basura
    }
    throw $e;
}

$titulo = 'Foto añadida';
$zona = 'privada';
require_once 'includes/cabecera.php';
require_once 'includes/inicio.php';
?>
<main id="contenido">
    <h1>Foto añadida</h1>
    <p class="aviso" role="status"><i class="fa-solid fa-circle-check" aria-hidden="true"></i>Se ha añadido la foto
        <strong><?= e(leer($_POST, 'titulo')) ?></strong> al anuncio <strong><?= e($anuncio['titulo']) ?></strong><?= $esPrincipal ? ' y ahora es su foto principal' : '' ?>.</p>
    <figure class="conBorde">
        <img src="<?= e(rutaFoto($fichero)) ?>" alt="<?= e($alternativo) ?>" width="320">
        <figcaption><?= e(leer($_POST, 'titulo')) ?> — texto alternativo: «<?= e($alternativo) ?>»</figcaption>
    </figure>
    <p>Fichero subido: <code><?= e($subida['original']) ?></code> (<?= e(textoTamano($subida['bytes'])) ?>),
        guardado en el servidor como <code><?= e($fichero) ?></code>.</p>
    <p><a href="anadir-foto.php?anuncio=<?= (int) $anuncio['id'] ?>"><i class="fa-solid fa-camera" aria-hidden="true"></i>Añadir otra foto</a> ·
        <a href="ver-fotos-privada.php?id=<?= (int) $anuncio['id'] ?>">Ver las fotos del anuncio</a> ·
        <a href="ver-anuncio.php?id=<?= (int) $anuncio['id'] ?>">Ver el anuncio</a></p>
</main>
<?php require_once 'includes/pie.php'; ?>
