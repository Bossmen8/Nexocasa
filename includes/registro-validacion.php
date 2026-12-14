<?php
/*
 * Validación del formulario de datos de usuario. PRÁCTICA 10: es el código de filtrado COMPARTIDO por
 * respuesta-registro.php (registro como nuevo usuario) y respuesta-mis-datos.php (modificar mis datos).
 * Las comprobaciones de cada campo están en includes/filtrado.php.
 *
 * Diferencias entre los dos formularios:
 *   · Registro: la contraseña y repetir contraseña son obligatorias.
 *   · Mis datos: "Nueva contraseña" y "Repetir nueva contraseña" solo se rellenan si se quiere cambiar
 *     la contraseña, y hay que escribir la contraseña ACTUAL para confirmar los cambios.
 */
require_once __DIR__ . '/filtrado.php';

// Campos que se devuelven al formulario para rellenarlo de nuevo si hay errores.
// Las contraseñas NO se devuelven nunca.
const CAMPOS_REGISTRO = ['usuario', 'email', 'sexo', 'fecha-nacimiento', 'ciudad', 'pais'];

/**
 * true si ya existe otro usuario con ese nombre. No distingue mayúsculas: "MLopez23" y "mlopez23" no
 * pueden convivir (el índice UNIQUE de NomUsuario usa utf8mb4_unicode_ci).
 */
function existeNombreUsuario(string $nombre, ?int $excepto = null): bool
{
    return (int) consultarValor(
        'SELECT COUNT(*) FROM Usuarios WHERE NomUsuario = ? AND IdUsuario <> ?',
        'si',
        [$nombre, $excepto ?? 0]
    ) > 0;
}

/**
 * Valida los datos recibidos. Devuelve [errores, datos]:
 *   errores  campo => mensaje (vacío si todo es correcto)
 *   datos    valores ya normalizados para guardar en la tabla Usuarios
 *   $modo        'registro' o 'datos'
 *   $idUsuario   en 'datos', el usuario que se modifica (para la comprobación de nombre repetido)
 */
function validarDatosUsuario(array $post, string $modo, ?int $idUsuario = null): array
{
    $esRegistro = $modo === 'registro';
    $errores = [];
    $datos = [];

    // Nombre de usuario (expresión regular + nombre no repetido)
    $usuario = leer($post, 'usuario');
    $errores['usuario'] = errorNombreUsuario($usuario);
    if ($errores['usuario'] === null && existeNombreUsuario($usuario, $idUsuario)) {
        $errores['usuario'] = 'Ya existe un usuario con ese nombre: elige otro.';
    }
    $datos['usuario'] = $usuario;

    // Contraseña (no se hace trim: los espacios no están permitidos y deben dar error)
    $clave = is_string($post['password'] ?? null) ? $post['password'] : '';
    $repetir = is_string($post['repetir-password'] ?? null) ? $post['repetir-password'] : '';
    $datos['clave'] = null;
    if ($esRegistro || $clave !== '' || $repetir !== '') {
        $errores['password'] = errorClave($clave);
        if ($repetir === '') {
            $errores['repetir-password'] = $esRegistro ? 'Debes repetir la contraseña.' : 'Debes repetir la nueva contraseña.';
        } elseif ($clave !== $repetir) {
            $errores['repetir-password'] = 'Las dos contraseñas no coinciden.';
        }
        if ($errores['password'] === null && empty($errores['repetir-password'])) {
            $datos['clave'] = password_hash($clave, PASSWORD_DEFAULT);
        }
    }

    // Email (validación programada)
    $email = leer($post, 'email');
    $errores['email'] = errorEmail($email);
    $datos['email'] = $email;

    // Sexo (FILTER_VALIDATE_INT con el intervalo de los valores posibles)
    $sexo = leer($post, 'sexo');
    [$datos['sexo'], $error] = validarEntero($sexo, 'El sexo', min(array_keys(SEXOS)), max(array_keys(SEXOS)), true);
    $errores['sexo'] = $sexo === '' ? 'Debes elegir el sexo.' : ($error === null ? null : 'El sexo elegido no es válido.');

    // Fecha de nacimiento (checkdate + mayoría de edad)
    [$datos['fnacimiento'], $errores['fecha-nacimiento']] = validarFechaNacimiento(leer($post, 'fecha-nacimiento'));

    // Ciudad (opcional) y país (opcional, de la tabla Paises)
    $ciudad = leer($post, 'ciudad');
    $errores['ciudad'] = errorTexto($ciudad, 'la ciudad', 255, false);
    $datos['ciudad'] = $ciudad === '' ? null : $ciudad;
    [$datos['pais'], $errores['pais']] = validarDeLista(leer($post, 'pais'), paises(), 'el país', false);

    // Mis datos: hay que confirmar con la contraseña actual
    if (!$esRegistro) {
        $actual = is_string($post['password-actual'] ?? null) ? $post['password-actual'] : '';
        if ($actual === '') {
            $errores['password-actual'] = 'Escribe tu contraseña actual para confirmar los cambios.';
        } elseif (!claveActualCorrecta($actual)) {
            $errores['password-actual'] = 'La contraseña actual no es correcta.';
        }
    }

    return [array_filter($errores), $datos];
}
