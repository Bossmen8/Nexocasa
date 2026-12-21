<?php
/*
 * PRÁCTICA 10 - "Darme de baja" (parte privada): página de CONFIRMACIÓN. Muestra un resumen de lo que
 * se va a borrar (cada anuncio con su número de fotos y los totales) y pide la contraseña actual.
 * El borrado lo hace respuesta-baja.php.
 */
require_once 'includes/funciones.php';
requerirAcceso();
require_once 'includes/resumen-usuario.php';

[$anuncios, $totalFotos, $totalMensajes] = resumenUsuario(idUsuarioActual());
$error = (string) leerFlash('error-baja', '');

$titulo = 'Darme de baja';
$zona = 'privada';
require_once 'includes/cabecera.php';
require_once 'includes/inicio.php';
?>
<main id="contenido">
    <h1>Darme de baja</h1>
    <div class="resumen-errores" role="note">
        <h2><i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i>Esta operación no se puede deshacer</h2>
        <p>Si te das de baja se borrarán tu cuenta (<strong><?= e(usuarioActual()) ?></strong>) y todos tus datos:
            tus anuncios con sus fotos, los mensajes que has enviado y recibido y las solicitudes de folletos.
            Los ficheros de las fotos de tus anuncios y tu foto de perfil se borrarán también del servidor.</p>
    </div>

    <section class="conBorde">
        <h2>Lo que se va a borrar</h2>
        <p>Tienes <strong><?= count($anuncios) ?></strong> anuncio<?= count($anuncios) === 1 ? '' : 's' ?> con
            un total de <strong><?= $totalFotos ?></strong> foto<?= $totalFotos === 1 ? '' : 's' ?>, y
            <strong><?= $totalMensajes ?></strong> mensaje<?= $totalMensajes === 1 ? '' : 's' ?> enviados o recibidos.</p>
        <?php if ($anuncios): ?>
            <table>
                <caption>Tus anuncios</caption>
                <thead>
                    <tr>
                        <th scope="col">Anuncio</th>
                        <th scope="col">Ciudad</th>
                        <th scope="col">Número de fotos</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($anuncios as $a): ?>
                        <tr>
                            <th scope="row"><a href="ver-anuncio.php?id=<?= (int) $a['id'] ?>"><?= e($a['titulo']) ?></a></th>
                            <td><?= e($a['ciudad']) ?></td>
                            <td><?= (int) $a['nFotos'] ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr>
                        <th scope="row">Total: <?= count($anuncios) ?> anuncio<?= count($anuncios) === 1 ? '' : 's' ?></th>
                        <td></td>
                        <td><?= $totalFotos ?></td>
                    </tr>
                </tfoot>
            </table>
        <?php endif; ?>
    </section>

    <form class="conBorde" action="respuesta-baja.php" method="post" <?= novalidate() ?>>
        <?= campoCSRF() ?>
        <h2>Confirmar la baja</h2>
        <?php if ($error !== ''): ?>
            <?php mostrarErrores([$error], 'No se ha podido completar la baja'); ?>
        <?php endif; ?>
        <p<?= $error !== '' ? ' class="con-error"' : '' ?>>
            <label for="password-actual"><i class="fa-solid fa-key" aria-hidden="true"></i>Escribe tu contraseña
                para confirmar *</label><br>
            <input type="password" id="password-actual" name="password-actual" autocomplete="current-password"
                <?= $error !== '' ? 'aria-invalid="true"' : '' ?>>
        </p>
        <p class="botones">
            <button type="submit" class="peligro"><i class="fa-solid fa-user-minus" aria-hidden="true"></i>Sí, borrar
                mi cuenta y todos mis datos</button>
            <a class="boton secundario" href="menu-usuario.php">Cancelar</a>
        </p>
    </form>
</main>
<?php require_once 'includes/pie.php'; ?>
