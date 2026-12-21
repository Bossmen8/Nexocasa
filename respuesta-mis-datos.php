<?php
/*
 * PRÁCTICA 10 - Respuesta a "Mis datos": valida los datos con el MISMO filtrado que el registro
 * (validarDatosUsuario() en modo 'datos'), comprueba la contraseña actual y guarda los cambios (UPDATE).
 *
 * "Recordarme": si cambia el nombre de usuario o la contraseña, se invalidan los tokens de
 * "Recordarme" de ese usuario en TODOS los equipos y se borra la cookie. Así, en los equipos donde se le
 * recordaba, tendrá que volver a identificarse con los datos nuevos (es la opción que recomienda el
 * enunciado). La sesión actual sigue abierta.
 *
 * PRÁCTICA 11 - Foto de perfil:
 *   · Si se sube una foto nueva, se guarda en img/usuarios/ con un nombre único, se hace el UPDATE y,
 *     solo si el UPDATE ha ido bien, se borra del servidor el fichero de la foto anterior.
 *   · Si se marca "Eliminar mi foto", Usuarios.Foto pasa a NULL y se borra el fichero: en la web se verá
 *     el icono de usuario (img/usuario-sin-foto.svg).
 *   · Si el UPDATE falla, se borra la foto nueva para no dejar basura en el servidor.
 */
require_once 'includes/funciones.php';
requerirAcceso();
require_once 'includes/registro-validacion.php';
requerirPost('mis-datos.php');
comprobarCSRF('mis-datos.php');

$idUsuario = idUsuarioActual();
$antes = consultarFila(
    'SELECT NomUsuario, Email, Sexo, FNacimiento, Ciudad, Pais, Foto FROM Usuarios WHERE IdUsuario = ?',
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
    $escritos['eliminar-foto'] = leer($_POST, 'eliminar-foto');
    guardarFlash('mis-datos', ['errores' => $errores, 'datos' => $escritos]);
    redirigir('mis-datos.php');
}

// ---------- Práctica 11: foto de perfil ----------
$fotoAntes = $antes['Foto'];
$fotoDespues = $fotoAntes;
if ($d['foto'] !== null) {
    $fotoDespues = guardarFotoSubida($d['foto'], 'RutaFotosUsuarios', 'usuario');
    if ($fotoDespues === null) {
        $escritos = array_combine(CAMPOS_REGISTRO, array_map(fn($c) => leer($_POST, $c), CAMPOS_REGISTRO));
        guardarFlash('mis-datos', ['errores' => ['foto' => 'No se ha podido guardar la foto en el servidor. Vuelve a intentarlo.'],
                                   'datos' => $escritos]);
        redirigir('mis-datos.php');
    }
} elseif ($d['eliminarFoto']) {
    $fotoDespues = null;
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
if ($fotoDespues !== $fotoAntes) {
    $cambios['Foto de perfil'] = [$fotoAntes, $fotoDespues];
}

// ---------- UPDATE ----------
if ($cambios) {
    $sql = 'UPDATE Usuarios SET NomUsuario = ?, Email = ?, Sexo = ?, FNacimiento = ?, Ciudad = ?, Pais = ?, Foto = ?';
    $tipos = 'ssissis';
    $valores = [$d['usuario'], $d['email'], $d['sexo'], $d['fnacimiento'], $d['ciudad'], $d['pais'], $fotoDespues];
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
        if ($fotoDespues !== $fotoAntes) {
            borrarFichero($fotoDespues, 'RutaFotosUsuarios');   // práctica 11: no se deja la foto nueva huérfana
        }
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

    // Práctica 11: la foto anterior ya no la usa nadie: se borra el fichero del servidor
    if (isset($cambios['Foto de perfil'])) {
        $fotoAnteriorBorrada = borrarFotoUsuarioSiNoSeUsa($fotoAntes);
    }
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
                    <?php if ($campo === 'Foto de perfil'): ?>
                        <?php [$rutaNueva, $altNueva] = fotoPerfil($actual, $d['usuario']); ?>
                        <tr>
                            <th scope="row">Foto de perfil</th>
                            <td><?= $viejo === null ? 'Sin foto' : (!empty($fotoAnteriorBorrada) ? 'Foto anterior (se ha borrado del servidor)' : 'Foto anterior') ?></td>
                            <td><img src="<?= e($rutaNueva) ?>" alt="<?= e($altNueva) ?>" width="96" height="96"><br>
                                <?= $actual === null ? 'Sin foto: se muestra el icono de usuario' : 'Foto nueva' ?></td>
                        </tr>
                        <?php continue; ?>
                    <?php endif; ?>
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
