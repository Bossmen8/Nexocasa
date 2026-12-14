<?php
/*
 * PRÁCTICA 10 - Respuesta a "Mis datos": valida los datos con el MISMO filtrado que el registro
 * (validarDatosUsuario() en modo 'datos'), comprueba la contraseña actual y guarda los cambios (UPDATE).
 *
 * "Recordarme": si cambia el nombre de usuario o la contraseña, se invalidan los tokens de
 * "Recordarme" de ese usuario en TODOS los equipos y se borra la cookie. Así, en los equipos donde se le
 * recordaba, tendrá que volver a identificarse con los datos nuevos (es la opción que recomienda el
 * enunciado). La sesión actual sigue abierta.
 */
require_once 'includes/funciones.php';
requerirAcceso();
require_once 'includes/registro-validacion.php';
requerirPost('mis-datos.php');
comprobarCSRF('mis-datos.php');

$idUsuario = idUsuarioActual();
$antes = consultarFila(
    'SELECT NomUsuario, Email, Sexo, FNacimiento, Ciudad, Pais FROM Usuarios WHERE IdUsuario = ?',
    'i',
    [$idUsuario]
);
if ($antes === null) {
    redirigir('mis-datos.php');   // mis-datos.php cierra la sesión si el usuario ya no existe
}

[$errores, $d] = validarDatosUsuario($_POST, 'datos', $idUsuario);
if ($errores) {
    $escritos = [];
    foreach (CAMPOS_REGISTRO as $campo) {
        $escritos[$campo] = leer($_POST, $campo);
    }
    guardarFlash('mis-datos', ['errores' => $errores, 'datos' => $escritos]);
    redirigir('mis-datos.php');
}

// ---------- Qué ha cambiado ----------
$nuevo = [
    'Nombre de usuario'    => [$antes['NomUsuario'], $d['usuario']],
    'Dirección de email'   => [$antes['Email'], $d['email']],
    'Sexo'                 => [SEXOS[(int) $antes['Sexo']] ?? '', SEXOS[$d['sexo']]],
    'Fecha de nacimiento'  => [formatearFecha((string) $antes['FNacimiento']), formatearFecha($d['fnacimiento'])],
    'Ciudad de residencia' => [(string) $antes['Ciudad'], (string) $d['ciudad']],
    'País de residencia'   => [$antes['Pais'] ? paises()[(int) $antes['Pais']] ?? '' : '', $d['pais'] ? paises()[$d['pais']] : ''],
];
$cambios = array_filter($nuevo, fn($par) => $par[0] !== $par[1]);
if ($d['clave'] !== null) {
    $cambios['Contraseña'] = ['••••••', 'nueva'];
}

// ---------- UPDATE ----------
if ($cambios) {
    $sql = 'UPDATE Usuarios SET NomUsuario = ?, Email = ?, Sexo = ?, FNacimiento = ?, Ciudad = ?, Pais = ?';
    $tipos = 'ssissi';
    $valores = [$d['usuario'], $d['email'], $d['sexo'], $d['fnacimiento'], $d['ciudad'], $d['pais']];
    if ($d['clave'] !== null) {
        $sql .= ', Clave = ?';
        $tipos .= 's';
        $valores[] = $d['clave'];
    }
    $sql .= ' WHERE IdUsuario = ?';
    $tipos .= 'i';
    $valores[] = $idUsuario;
    try {
        ejecutar($sql, $tipos, $valores);
    } catch (mysqli_sql_exception $e) {
        if ($e->getCode() !== 1062) {
            throw $e;
        }
        guardarFlash('mis-datos', ['errores' => ['usuario' => 'Ya existe un usuario con ese nombre: elige otro.'],
                                   'datos' => array_combine(CAMPOS_REGISTRO, array_map(fn($c) => leer($_POST, $c), CAMPOS_REGISTRO))]);
        redirigir('mis-datos.php');
    }

    // Credenciales nuevas: se invalida "Recordarme" en todos los equipos y se renueva el id de sesión
    if (isset($cambios['Nombre de usuario']) || isset($cambios['Contraseña'])) {
        olvidarTodosLosEquipos($antes['NomUsuario']);
        session_regenerate_id(true);
        $_SESSION['recordado'] = false;
    }
    $_SESSION['usuario'] = $d['usuario'];
}

$titulo = 'Datos modificados';
$zona = 'privada';
require_once 'includes/cabecera.php';
require_once 'includes/inicio.php';
?>
<main id="contenido">
    <h1><?= $cambios ? 'Tus datos se han guardado' : 'No había nada que cambiar' ?></h1>
    <?php if (!$cambios): ?>
        <p>Los datos que has enviado son iguales a los que ya tenías guardados.</p>
    <?php else: ?>
        <table>
            <caption>Datos modificados (<?= count($cambios) ?>)</caption>
            <thead>
                <tr>
                    <th scope="col">Dato</th>
                    <th scope="col">Antes</th>
                    <th scope="col">Ahora</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($cambios as $campo => [$viejo, $actual]): ?>
                    <tr>
                        <th scope="row"><?= e($campo) ?></th>
                        <td><?= $campo === 'Contraseña' ? '(oculta)' : e($viejo === '' ? '(no indicado)' : $viejo) ?></td>
                        <td><?= $campo === 'Contraseña' ? 'Cambiada' : e($actual === '' ? '(no indicado)' : $actual) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php if (isset($cambios['Nombre de usuario']) || isset($cambios['Contraseña'])): ?>
            <p class="aviso"><i class="fa-solid fa-circle-info" aria-hidden="true"></i>Como has cambiado tus datos de
                acceso, hemos dejado de recordarte en todos los equipos. La próxima vez tendrás que iniciar sesión
                con tus datos nuevos.</p>
        <?php endif; ?>
    <?php endif; ?>
    <p><a href="mis-datos.php"><i class="fa-solid fa-user-pen" aria-hidden="true"></i>Volver a mis datos</a> ·
        <a href="menu-usuario.php">Ir a mi cuenta</a></p>
</main>
<?php require_once 'includes/pie.php'; ?>
