<?php
/*
 * PRÁCTICA 10 - "Eliminar foto" (parte privada): página de CONFIRMACIÓN antes de borrar una foto de un
 * anuncio propio. El borrado lo hace respuesta-eliminar-foto.php.
 */
require_once 'includes/funciones.php';
requerirAcceso();
require_once 'includes/fotos-usuario.php';

$foto = fotoDelUsuario(leerId('id'));
if ($foto === null) {
    http_response_code(404);
}

$titulo = 'Eliminar foto';
$zona = 'privada';
require_once 'includes/cabecera.php';
require_once 'includes/inicio.php';
?>
<main id="contenido">
    <?php if (!$foto): ?>
        <h1>Foto no encontrada</h1>
        <p>La foto que quieres eliminar no existe o no es de uno de tus anuncios.</p>
        <p><a href="mis-anuncios.php">Volver a mis anuncios</a></p>
    <?php else: ?>
        <h1>¿Eliminar esta foto?</h1>
        <figure class="conBorde">
            <img src="<?= e(rutaFoto($foto['Foto'])) ?>" alt="<?= e($foto['Alternativo']) ?>" width="320">
            <figcaption><strong><?= e($foto['Titulo']) ?></strong> · del anuncio
                <a href="ver-anuncio.php?id=<?= (int) $foto['Anuncio'] ?>"><?= e($foto['TituloAnuncio']) ?></a></figcaption>
        </figure>
        <div class="resumen-errores" role="note">
            <h2><i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i>Esta operación no se puede deshacer</h2>
            <p>Se borrará la foto del anuncio y su fichero del servidor.</p>
            <?php if (esFotoPrincipal($foto)): ?>
                <p>Es la <strong>foto principal</strong> del anuncio: se usará como principal otra de sus fotos (si tiene).</p>
            <?php endif; ?>
        </div>
        <form action="respuesta-eliminar-foto.php" method="post" <?= novalidate() ?>>
            <?= campoCSRF() ?>
            <input type="hidden" name="id" value="<?= (int) $foto['IdFoto'] ?>">
            <p class="botones">
                <button type="submit" class="peligro"><i class="fa-solid fa-trash" aria-hidden="true"></i>Sí, eliminar la foto</button>
                <a class="boton secundario" href="ver-fotos-privada.php?id=<?= (int) $foto['Anuncio'] ?>">No, volver a las fotos</a>
            </p>
        </form>
    <?php endif; ?>
</main>
<?php require_once 'includes/pie.php'; ?>
