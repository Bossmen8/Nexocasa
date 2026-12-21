<?php
/*
 * PRÁCTICA 10 - Respuesta a "Darme de baja": comprueba la contraseña actual y BORRA al usuario.
 * Gracias a las claves ajenas con ON DELETE CASCADE (InnoDB), un solo DELETE en Usuarios borra también
 * sus anuncios → las fotos, mensajes y solicitudes de esos anuncios, y los mensajes que ha enviado o
 * recibido. Después se invalida "Recordarme" en todos los equipos y se cierra la sesión.
 * PRÁCTICA 11: también se borran físicamente del servidor los ficheros de las fotos de todos sus anuncios
 * y su foto de perfil. Los nombres se leen ANTES del DELETE y los ficheros se borran DESPUÉS (solo los
 * que ya no usa nadie).
 */
require_once 'includes/funciones.php';
requerirAcceso();
require_once 'includes/resumen-usuario.php';
require_once 'includes/ficheros.php';   // práctica 11
requerirPost('baja.php');
comprobarCSRF('baja.php');

$clave = is_string($_POST['password-actual'] ?? null) ? $_POST['password-actual'] : '';
if ($clave === '') {
    guardarFlash('error-baja', 'Debes escribir tu contraseña para confirmar la baja.');
    redirigir('baja.php');
}
if (!claveActualCorrecta($clave)) {
    guardarFlash('error-baja', 'La contraseña no es correcta. No se ha borrado nada.');
    redirigir('baja.php');
}

$idUsuario = idUsuarioActual();
$nombre = usuarioActual();
[$anuncios, $totalFotos, $totalMensajes] = resumenUsuario($idUsuario);

// Práctica 11: ficheros que hay que borrar (antes del DELETE, después ya no se podrían consultar)
$ficherosAnuncios = ficherosDeAnunciosDeUsuario($idUsuario);
$fotoPerfil = consultarValor('SELECT Foto FROM Usuarios WHERE IdUsuario = ?', 'i', [$idUsuario]);

[$borrados] = ejecutar('DELETE FROM Usuarios WHERE IdUsuario = ?', 'i', [$idUsuario]);

$ficherosBorrados = 0;
if ($borrados === 1) {
    $ficherosBorrados = borrarFotosAnuncioSiNoSeUsan($ficherosAnuncios)
                      + (borrarFotoUsuarioSiNoSeUsa($fotoPerfil) ? 1 : 0);
}

olvidarTodosLosEquipos($nombre);
cerrarSesion();
session_start();   // sesión nueva y vacía (ya no hay usuario)

$titulo = 'Baja completada';
require_once 'includes/cabecera.php';
require_once 'includes/inicio.php';
?>
<main id="contenido">
    <?php if ($borrados === 1): ?>
        <h1>Te has dado de baja</h1>
        <p class="aviso" role="status"><i class="fa-solid fa-circle-check" aria-hidden="true"></i>Hemos borrado la
            cuenta <strong><?= e($nombre) ?></strong> junto con <?= count($anuncios) ?>
            anuncio<?= count($anuncios) === 1 ? '' : 's' ?>, <?= $totalFotos ?> foto<?= $totalFotos === 1 ? '' : 's' ?>
            y <?= $totalMensajes ?> mensaje<?= $totalMensajes === 1 ? '' : 's' ?>. Se ha cerrado la sesión.</p>
        <p>También se han borrado del servidor <?= $ficherosBorrados ?> fichero<?= $ficherosBorrados === 1 ? '' : 's' ?>
            de imagen (las fotos de tus anuncios y tu foto de perfil).</p>
        <p>Sentimos que te vayas. Puedes volver a registrarte cuando quieras.</p>
    <?php else: ?>
        <h1>No se ha encontrado la cuenta</h1>
        <p>Tu cuenta ya no existía. Se ha cerrado la sesión.</p>
    <?php endif; ?>
    <p><a href="index.php">Ir a la página principal</a></p>
</main>
<?php require_once 'includes/pie.php'; ?>
