<?php
/*
 * PRÁCTICA 9 - "Mis datos" (parte privada): muestra los datos de registro del usuario en el mismo
 * formulario que el registro (includes/formulario-usuario.php), rellenado con los datos actuales de
 * la tabla Usuarios. Guardar los cambios (UPDATE) se hará en una próxima práctica: de momento el
 * formulario se envía a error-404.php.
 */
require_once 'includes/funciones.php';
requerirAcceso();
require_once 'includes/registro-validacion.php';
require_once 'includes/anuncios.php';   // rutaFoto()

$datos = consultarFila(
    'SELECT NomUsuario, Email, Sexo, FNacimiento, Ciudad, Pais, Foto, FRegistro FROM Usuarios WHERE IdUsuario = ?',
    'i',
    [idUsuarioActual()]
);
if ($datos === null) {
    // El usuario de la sesión ya no existe en la base de datos: se cierra la sesión
    cerrarSesion();
    session_start();
    guardarFlash('aviso', 'Tu usuario ya no existe. Se ha cerrado la sesión.');
    redirigir('index.php');
}

$nacimiento = DateTime::createFromFormat('!Y-m-d', (string) $datos['FNacimiento']);
$v = [
    'usuario'          => $datos['NomUsuario'],
    'email'            => $datos['Email'],
    'sexo'             => (string) $datos['Sexo'],
    'fecha-nacimiento' => $nacimiento ? $nacimiento->format('d/m/Y') : '',
    'ciudad'           => (string) $datos['Ciudad'],
    'pais'             => (string) $datos['Pais'],
];
$fotoActual = rutaFoto($datos['Foto'], 'RutaFotosUsuarios');
$errores = [];
$resumen = [];

$titulo = 'Mis datos';
$zona = 'privada';
$scriptsValidacion = ['js/validaciones.js', 'js/interfaz.js', 'js/registro.js'];
require_once 'includes/cabecera.php';
require_once 'includes/inicio.php';
?>
<main id="contenido">
<h1>Mis datos</h1>
<p>Estos son tus datos de registro (te registraste el <?= e(formatearFecha($datos['FRegistro'])) ?>). Los campos marcados con un asterisco (*) son obligatorios.</p>
<p class="aviso"><i class="fa-solid fa-circle-info" aria-hidden="true"></i>La modificación de los datos estará disponible en una próxima versión.</p>
<?php
$modo = 'datos';
$accion = 'error-404.php';
require 'includes/formulario-usuario.php';
?>
</main>
<?php require_once 'includes/pie.php'; ?>
