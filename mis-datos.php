<?php
/*
 * "Mis datos" (parte privada): muestra los datos de registro del usuario en el mismo formulario que
 * el registro (includes/formulario-usuario.php), rellenado con los datos actuales de la tabla Usuarios.
 * PRÁCTICA 10: el formulario se envía a respuesta-mis-datos.php, que guarda los cambios (UPDATE).
 * Si hay errores, vuelve aquí con los errores y lo que había escrito el usuario (flashdata).
 * PRÁCTICA 11: muestra la foto de perfil actual y permite cambiarla (subir otra) o eliminarla.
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
// Práctica 11: foto actual (o el icono de usuario si no tiene)
[$fotoActual, $altFotoActual] = fotoPerfil($datos['Foto'], $datos['NomUsuario']);
$tieneFoto = $fotoActual !== opcionSitio('FotoUsuarioPorDefecto', 'img/usuario-sin-foto.svg');

// Si se vuelve de respuesta-mis-datos.php con errores, se muestra lo que había escrito el usuario
$flash = leerFlash('mis-datos', []);
$errores = erroresDeFlash($flash['errores'] ?? []);
if ($errores && is_array($flash['datos'] ?? null)) {
    foreach (CAMPOS_REGISTRO as $campo) {
        $v[$campo] = leer($flash['datos'], $campo);
    }
    $v['eliminar-foto'] = leer($flash['datos'], 'eliminar-foto');
}

$titulo = 'Mis datos';
$zona = 'privada';
$scriptsValidacion = ['js/validaciones.js', 'js/interfaz.js', 'js/registro.js'];
require_once 'includes/cabecera.php';
require_once 'includes/inicio.php';
?>
<main id="contenido">
<h1>Mis datos</h1>
<p>Estos son tus datos de registro (te registraste el <?= e(formatearFecha($datos['FRegistro'])) ?>). Los campos marcados con un asterisco (*) son obligatorios.</p>
<p>Cambia lo que quieras y escribe tu contraseña actual para confirmar los cambios. Deja en blanco «Nueva contraseña» si no quieres cambiarla.</p>
<?php
$modo = 'datos';
$accion = 'respuesta-mis-datos.php';
require 'includes/formulario-usuario.php';
?>
</main>
<?php require_once 'includes/pie.php'; ?>
