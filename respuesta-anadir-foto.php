<?php
/*
 * PRÁCTICA 10 - Respuesta a "Añadir foto a anuncio": valida los datos e INSERTA la foto en la tabla Fotos.
 *   · El anuncio tiene que ser del usuario.
 *   · El título es obligatorio.
 *   · El texto alternativo es obligatorio, de 10 a 255 caracteres y no puede empezar por un texto
 *     redundante ("foto", "imagen"...). Nunca se genera un texto alternativo automático.
 *   · El fichero NO se guarda todavía: se registra su nombre y hay que copiarlo a mano a img/.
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
[$fichero, $errores['foto']] = validarNombreFoto('foto');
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

[, $idFoto] = ejecutar(
    'INSERT INTO Fotos (Titulo, Foto, Alternativo, Anuncio) VALUES (?, ?, ?, ?)',
    'sssi',
    [$titulo, $fichero, $alternativo, $anuncio['id']]
);
$esPrincipal = $principal || $anuncio['fichero'] === null;
if ($esPrincipal) {
    ejecutar('UPDATE Anuncios SET FPrincipal = ?, Alternativo = ? WHERE IdAnuncio = ?', 'ssi',
             [$fichero, $alternativo, $anuncio['id']]);
}
$existe = is_file(__DIR__ . '/' . rutaFoto($fichero));

$titulo = 'Foto añadida';
$zona = 'privada';
require_once 'includes/cabecera.php';
require_once 'includes/inicio.php';
?>
<main id="contenido">
    <h1>Foto añadida</h1>
    <p class="aviso" role="status"><i class="fa-solid fa-circle-check" aria-hidden="true"></i>Se ha añadido la foto
        <strong><?= e(leer($_POST, 'titulo')) ?></strong> al anuncio <strong><?= e($anuncio['titulo']) ?></strong><?= $esPrincipal ? ' y ahora es su foto principal' : '' ?>.</p>
    <?php if (!$existe): ?>
        <p class="aviso"><i class="fa-solid fa-circle-info" aria-hidden="true"></i>Todavía no hay ningún fichero
            <code><?= e($fichero) ?></code> en la carpeta <code>img/</code>: cópialo allí para que se vea la foto
            (la subida automática se hará en una próxima práctica).</p>
    <?php endif; ?>
    <figure class="conBorde">
        <img src="<?= e(rutaFoto($fichero)) ?>" alt="<?= e($alternativo) ?>" width="320">
        <figcaption><?= e(leer($_POST, 'titulo')) ?> — texto alternativo: «<?= e($alternativo) ?>»</figcaption>
    </figure>
    <p><a href="anadir-foto.php?anuncio=<?= (int) $anuncio['id'] ?>"><i class="fa-solid fa-camera" aria-hidden="true"></i>Añadir otra foto</a> ·
        <a href="ver-fotos-privada.php?id=<?= (int) $anuncio['id'] ?>">Ver las fotos del anuncio</a> ·
        <a href="ver-anuncio.php?id=<?= (int) $anuncio['id'] ?>">Ver el anuncio</a></p>
</main>
<?php require_once 'includes/pie.php'; ?>
