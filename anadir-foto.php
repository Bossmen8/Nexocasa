<?php
/*
 * "Añadir foto a anuncio" (parte privada): formulario con la foto, el texto alternativo, el título y
 * el anuncio al que se añade.
 *   - Desde el menú (anadir-foto.php): lista desplegable con los anuncios del usuario.
 *   - Desde "Mis anuncios", "Ver anuncio" o tras crear un anuncio (anadir-foto.php?anuncio=N): el anuncio
 *     aparece seleccionado y no se puede cambiar (un <select disabled> no se envía: va en un campo oculto).
 * PRÁCTICA 10: se envía a respuesta-anadir-foto.php, que hace el INSERT. Si hay errores, se vuelve aquí.
 * PRÁCTICA 11: la foto se sube de verdad al servidor (no hace falta copiarla a mano).
 */
require_once 'includes/funciones.php';
requerirAcceso();
require_once 'includes/filtrado.php';   // erroresDeFlash(), claseError(), mensajeError()...
require_once 'includes/anuncios.php';

$flash = leerFlash('foto', []);
$errores = erroresDeFlash($flash['errores'] ?? []);
$escritos = is_array($flash['datos'] ?? null) ? $flash['datos'] : [];

$anuncioFijo = anuncioDelUsuario(leerId('anuncio'));     // null si se llega desde el menú (o no es suyo)
$seleccionado = $anuncioFijo ? (string) $anuncioFijo['id'] : leer($escritos, 'anuncio');
$misAnuncios = opcionesAnuncios();

$titulo = 'Añadir foto a anuncio';
$zona = 'privada';
require_once 'includes/cabecera.php';
require_once 'includes/inicio.php';
?>
<main id="contenido">
    <h1>Añadir una foto a un anuncio</h1>
    <?php if (!$misAnuncios): ?>
        <p>Todavía no tienes ningún anuncio. <a href="crear-anuncio.php">Crea uno</a> y después podrás añadirle fotos.</p>
    <?php else: ?>
        <p>Los campos marcados con un asterisco (*) son obligatorios.</p>
        <form class="conBorde" action="respuesta-anadir-foto.php" method="post" enctype="multipart/form-data"
            <?= novalidate() ?>>
            <?= campoCSRF() ?>
            <?php if ($errores): ?>
                <?php mostrarErrores(array_values($errores), 'Corrige los siguientes errores'); ?>
            <?php endif; ?>
            <p<?= claseError($errores, 'anuncio') ?>>
                <label for="anuncio">Anuncio *</label><br>
                <?php if ($anuncioFijo): ?>
                    <select id="anuncio" disabled>
                        <?= opciones($misAnuncios, $seleccionado) ?>
                    </select>
                    <input type="hidden" name="anuncio" value="<?= e($seleccionado) ?>">
                    <small class="ayuda">La foto se añadirá a este anuncio.</small>
                <?php else: ?>
                    <select id="anuncio" name="anuncio" <?= obligatorio() ?>>
                        <?= opciones($misAnuncios, $seleccionado, '(Elige un anuncio)') ?>
                    </select>
                <?php endif; ?>
                <?= mensajeError($errores, 'anuncio') ?>
            </p>
            <p<?= claseError($errores, 'foto') ?>>
                <label for="foto">Foto *</label><br>
                <?= campoTamanoMaximo() ?>
                <input type="file" id="foto" name="foto" accept="image/jpeg,image/png,image/gif,image/webp" <?= obligatorio() ?>
                    aria-describedby="ayuda-foto"<?= atributosError($errores, 'foto') ?>>
                <small class="ayuda" id="ayuda-foto"><?= e(ayudaFoto()) ?>
                    <?php if ($errores): ?>Vuelve a elegir el fichero: no se guarda entre intentos.<?php endif; ?></small>
                <?= mensajeError($errores, 'foto') ?>
            </p>
            <p<?= claseError($errores, 'texto-alternativo') ?>>
                <label for="texto-alternativo">Texto alternativo *</label><br>
                <input type="text" id="texto-alternativo" name="texto-alternativo" <?= limite(255) ?>
                    value="<?= e(leer($escritos, 'texto-alternativo')) ?>" <?= atributosError($errores, 'texto-alternativo') ?>>
                <small class="ayuda">Describe lo que se ve en la foto, entre 10 y 255 caracteres, sin empezar por
                    «foto» o «imagen». Ejemplo: Salón con chimenea y dos sofás</small>
                <?= mensajeError($errores, 'texto-alternativo') ?>
            </p>
            <p<?= claseError($errores, 'titulo') ?>>
                <label for="titulo-foto">Título *</label><br>
                <input type="text" id="titulo-foto" name="titulo" <?= limite(255) ?>
                    value="<?= e(leer($escritos, 'titulo')) ?>" <?= atributosError($errores, 'titulo') ?>>
                <?= mensajeError($errores, 'titulo') ?>
            </p>
            <p class="casilla">
                <input type="checkbox" id="principal" name="principal" value="1" <?= leer($escritos, 'principal') === '1' ? 'checked' : '' ?>>
                <label for="principal">Usar como foto principal del anuncio</label><br>
                <small class="ayuda">Si el anuncio todavía no tiene foto principal, esta lo será aunque no marques la casilla.</small>
            </p>
            <p><button type="submit"><i class="fa-solid fa-camera" aria-hidden="true"></i>Añadir foto</button></p>
        </form>
    <?php endif; ?>
</main>
<?php require_once 'includes/pie.php'; ?>
