<?php
/*
 * PRÁCTICA 10 - Respuesta a "Configurar": guarda el estilo elegido en Usuarios.Estilo (UPDATE) y en la
 * sesión ANTES de generar la página, así que esta misma página ya se muestra con el estilo nuevo.
 */
require_once 'includes/funciones.php';
requerirAcceso();
require_once 'includes/filtrado.php';
requerirPost('configurar.php');
comprobarCSRF('configurar.php');

$estilos = estilos();
[$idEstilo, $error] = validarEntero(leer($_POST, 'estilo'), 'El estilo', 1, PHP_INT_MAX, true);
if ($error !== null || !isset($estilos[$idEstilo])) {
    guardarFlash('aviso', 'Debes elegir uno de los estilos de la lista.');
    redirigir('configurar.php');
}

$anterior = estiloActual();
if ($idEstilo !== $anterior) {
    ejecutar('UPDATE Usuarios SET Estilo = ? WHERE IdUsuario = ?', 'ii', [$idEstilo, idUsuarioActual()]);
    $_SESSION['estilo'] = $idEstilo;
}

$titulo = 'Estilo guardado';
$zona = 'privada';
require_once 'includes/cabecera.php';   // ya genera los <link> con el estilo nuevo
require_once 'includes/inicio.php';
?>
<main id="contenido">
    <h1>Estilo guardado</h1>
    <?php if ($idEstilo === $anterior): ?>
        <p>Ya tenías el estilo <strong><?= e($estilos[$idEstilo]['nombre']) ?></strong>: no ha cambiado nada.</p>
    <?php else: ?>
        <p class="aviso" role="status"><i class="fa-solid fa-circle-check" aria-hidden="true"></i>A partir de ahora
            verás Nexocasa con el estilo <strong><?= e($estilos[$idEstilo]['nombre']) ?></strong> (antes:
            <?= e($estilos[$anterior]['nombre']) ?>). Esta página ya se muestra con el estilo nuevo.</p>
    <?php endif; ?>
    <p><?= e($estilos[$idEstilo]['descripcion']) ?></p>
    <p><a href="configurar.php"><i class="fa-solid fa-palette" aria-hidden="true"></i>Elegir otro estilo</a> ·
        <a href="menu-usuario.php">Ir a mi cuenta</a></p>
</main>
<?php require_once 'includes/pie.php'; ?>
