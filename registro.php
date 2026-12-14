<?php
/*
 * Formulario de registro como nuevo usuario. Envía los datos por POST a respuesta-registro.php.
 * Si hay errores, respuesta-registro.php redirige aquí. PRÁCTICA 8: los errores y los datos llegan
 * como FLASHDATA en la sesión. leerFlash() los lee y los borra, así que si se recarga la página el
 * formulario aparece vacío y sin errores.
 *
 * PRÁCTICA 9: la lista de países sale de la tabla Paises. El formulario está en
 * includes/formulario-usuario.php porque lo comparte con "Mis datos" (mis-datos.php).
 * PRÁCTICA 10: los errores llegan como campo => mensaje (validarDatosUsuario()).
 */
require_once 'includes/funciones.php';
require_once 'includes/registro-validacion.php';
$titulo = 'Registro de nuevo usuario';
$scriptsValidacion = ['js/validaciones.js', 'js/interfaz.js', 'js/registro.js'];

// Errores y datos recibidos como flashdata
$flash = leerFlash('registro', []);
$errores = erroresDeFlash($flash['errores'] ?? []);
$anteriores = is_array($flash['datos'] ?? null) ? $flash['datos'] : [];

// Valores previos de los campos (vacíos la primera vez)
$v = [];
foreach (CAMPOS_REGISTRO as $campo) {
    $v[$campo] = leer($anteriores, $campo);
}
if ($v['pais'] === '') {
    $v['pais'] = idPaisPorDefecto();
}

require_once 'includes/cabecera.php';
require_once 'includes/inicio.php';
?>
<main id="contenido">
<h1>Regístrate como nuevo usuario</h1>
<p>Los campos marcados con un asterisco (*) son obligatorios.</p>
<?php
$modo = 'registro';
$accion = 'respuesta-registro.php';
require 'includes/formulario-usuario.php';
?>
</main>
<?php require_once 'includes/pie.php'; ?>
