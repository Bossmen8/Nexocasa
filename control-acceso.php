<?php
/*
 * Control de acceso a la parte privada. NO es una página visible: no genera HTML, solo redirige.
 *
 * 1. Comprueba que se han escrito el usuario y la contraseña (trim() quita espacios y tabuladores,
 *    así que un campo con solo espacios o tabuladores cuenta como vacío).
 * 2. PRÁCTICA 9: comprueba que el usuario existe en la tabla Usuarios y que la contraseña es correcta.
 *    En la base de datos no se guarda la contraseña sino su hash (password_hash()), así que se
 *    comprueba con password_verify().
 * 3. Si hay un error → redirige a index.php. PRÁCTICA 8: el error ya NO viaja en la URL,
 *    se guarda como FLASHDATA en la sesión (se lee una sola vez y desaparece).
 * 4. Si todo es correcto → guarda el usuario en la SESIÓN, y si se ha marcado "Recordarme en este
 *    equipo" crea la cookie de 90 días. Después redirige al menú de usuario (o a la página privada
 *    que se intentaba abrir antes de iniciar sesión).
 */
require_once 'includes/funciones.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirigir('index.php');
}

$usuario  = leer($_POST, 'usuario');
$password = leer($_POST, 'password');
$recordar = isset($_POST['recordar']);

if ($usuario === '' || $password === '') {
    guardarFlash('error_acceso', 'vacio');
    guardarFlash('usuario_acceso', $usuario);   // para volver a rellenar el campo
    redirigir('index.php');
}

$fila = usuarioPorNombre($usuario);

if ($fila === null || !password_verify($password, $fila['Clave'])) {
    guardarFlash('error_acceso', 'incorrecto');
    guardarFlash('usuario_acceso', $usuario);
    redirigir('index.php');
}

// Acceso correcto: se guarda en la sesión (con un identificador de sesión nuevo)
$destino = destinoTrasLogin();
iniciarSesionUsuario($fila);

if ($recordar) {
    recordarUsuario($usuario);
} else {
    olvidarUsuario(); // si se estaba recordando a otro usuario en este equipo, se deja de recordar
}

redirigir($destino);
