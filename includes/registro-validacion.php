<?php
/*
 * Validación del formulario de datos de usuario, compartida por registro.php, respuesta-registro.php
 * y mis-datos.php. Cada error tiene un código corto (los códigos viajan como flashdata).
 * Práctica 9: el país se comprueba con la tabla Paises y se comprueba que el nombre de usuario no
 * esté ya registrado en la tabla Usuarios.
 */
require_once __DIR__ . '/listas.php';

const ERRORES_REGISTRO = [
    'usuario-vacio'   => ['campo' => 'usuario',          'texto' => 'Debes escribir un nombre de usuario.'],
    'usuario-largo'   => ['campo' => 'usuario',          'texto' => 'El nombre de usuario no puede tener más de 15 caracteres.'],
    'usuario-existe'  => ['campo' => 'usuario',          'texto' => 'Ya existe un usuario con ese nombre: elige otro.'],
    'password-vacia'  => ['campo' => 'password',         'texto' => 'Debes escribir una contraseña.'],
    'repetir-vacia'   => ['campo' => 'repetir-password', 'texto' => 'Debes repetir la contraseña.'],
    'no-coinciden'    => ['campo' => 'repetir-password', 'texto' => 'Las dos contraseñas no coinciden.'],
    'email-largo'     => ['campo' => 'email',            'texto' => 'La dirección de email no puede tener más de 254 caracteres.'],
    'pais-invalido'   => ['campo' => 'pais',             'texto' => 'El país elegido no es válido.'],
];

// Campos que se devuelven al formulario para rellenarlo de nuevo.
// Las contraseñas NO se devuelven nunca.
const CAMPOS_REGISTRO = ['usuario', 'email', 'sexo', 'fecha-nacimiento', 'ciudad', 'pais'];

/** Devuelve la lista de códigos de error para los datos recibidos. */
function validarRegistro(array $datos): array
{
    $errores = [];
    $usuario  = leer($datos, 'usuario');
    $password = leer($datos, 'password');
    $repetir  = leer($datos, 'repetir-password');
    $pais     = leer($datos, 'pais');

    if ($usuario === '') {
        $errores[] = 'usuario-vacio';
    } elseif (mb_strlen($usuario) > 15) {
        $errores[] = 'usuario-largo';
    } elseif (usuarioPorNombre($usuario) !== null) {
        $errores[] = 'usuario-existe';
    }
    if ($password === '') {
        $errores[] = 'password-vacia';
    }
    if ($repetir === '') {
        $errores[] = 'repetir-vacia';
    } elseif ($password !== '' && $password !== $repetir) {
        $errores[] = 'no-coinciden';
    }
    if (mb_strlen(leer($datos, 'email')) > 254) {
        $errores[] = 'email-largo';
    }
    if ($pais !== '' && idDeLista($pais, paises()) === null) {
        $errores[] = 'pais-invalido';
    }
    return $errores;
}

/** Convierte códigos de error en [campo => mensaje] y [mensajes] (solo se aceptan códigos conocidos). */
function erroresRegistro(array $codigos): array
{
    $errores = [];
    $resumen = [];
    foreach ($codigos as $codigo) {
        if (is_string($codigo) && isset(ERRORES_REGISTRO[$codigo])) {
            $errores[ERRORES_REGISTRO[$codigo]['campo']] = ERRORES_REGISTRO[$codigo]['texto'];
            $resumen[] = ERRORES_REGISTRO[$codigo]['texto'];
        }
    }
    return [$errores, $resumen];
}

/** Atributos y mensaje de error de un campo, si tiene error. */
function claseError(array $errores, string $campo): string
{
    return isset($errores[$campo]) ? ' class="con-error"' : '';
}
function atributosError(array $errores, string $campo): string
{
    return isset($errores[$campo]) ? ' aria-invalid="true" aria-describedby="error-' . $campo . '"' : '';
}
function mensajeError(array $errores, string $campo): string
{
    return isset($errores[$campo])
        ? '<span class="mensaje-error" id="error-' . $campo . '">' . e($errores[$campo]) . '</span>'
        : '';
}
