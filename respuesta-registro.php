<?php
/*
 * PRÁCTICA 10 - Respuesta al registro de un nuevo usuario: valida TODOS los datos en el servidor
 * (includes/registro-validacion.php + includes/filtrado.php) y, si son correctos, inserta el usuario
 * en la tabla Usuarios.
 *   · La contraseña se guarda con password_hash() (nunca en claro).
 *   · El estilo es el de por defecto (config.ini → EstiloPorDefecto).
 *   · PRÁCTICA 11: la foto de perfil (opcional) se comprueba (validarFotoSubida()) y se guarda en
 *     img/usuarios/ con un nombre único (guardarFotoSubida()); en Usuarios.Foto se guarda ese nombre.
 *     Si el INSERT falla, se borra el fichero recién guardado para no dejar basura.
 * Si hay errores, vuelve a registro.php con los errores y los datos escritos (sin las contraseñas)
 * como flashdata.
 */
require_once 'includes/funciones.php';
require_once 'includes/registro-validacion.php';
requerirPost('registro.php');

[$errores, $d] = validarDatosUsuario($_POST, 'registro');

if ($errores) {
    $datosEscritos = [];
    foreach (CAMPOS_REGISTRO as $campo) {
        $datosEscritos[$campo] = leer($_POST, $campo);
    }
    guardarFlash('registro', ['errores' => $errores, 'datos' => $datosEscritos]);
    redirigir('registro.php');
}

// Práctica 11: se guarda la foto ANTES del INSERT para poder guardar su nombre en Usuarios.Foto
$fichero = null;
if ($d['foto'] !== null) {
    $fichero = guardarFotoSubida($d['foto'], 'RutaFotosUsuarios', 'usuario');
    if ($fichero === null) {
        guardarFlash('registro', [
            'errores' => ['foto' => 'No se ha podido guardar la foto en el servidor. Vuelve a intentarlo o regístrate sin foto.'],
            'datos' => array_combine(CAMPOS_REGISTRO, array_map(fn($c) => leer($_POST, $c), CAMPOS_REGISTRO)),
        ]);
        redirigir('registro.php');
    }
}

try {
    ejecutar(
        'INSERT INTO Usuarios (NomUsuario, Clave, Email, Sexo, FNacimiento, Ciudad, Pais, Foto, Estilo)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
        'sssissisi',
        [
            $d['usuario'],
            $d['clave'],
            $d['email'],
            $d['sexo'],
            $d['fnacimiento'],
            $d['ciudad'],
            $d['pais'],
            $fichero,
            (int) opcionSitio('EstiloPorDefecto', 1)
        ]
    );
} catch (mysqli_sql_exception $e) {
    borrarFichero($fichero, 'RutaFotosUsuarios');   // práctica 11: no se deja la foto huérfana
    if ($e->getCode() !== 1062) {   // 1062 = clave duplicada: otro usuario se ha registrado con ese nombre a la vez
        throw $e;
    }
    guardarFlash('registro', [
        'errores' => ['usuario' => 'Ya existe un usuario con ese nombre: elige otro.'],
        'datos' => array_combine(CAMPOS_REGISTRO, array_map(fn($c) => leer($_POST, $c), CAMPOS_REGISTRO)),
    ]);
    redirigir('registro.php');
}

$resumen = [
    'Nombre de usuario' => $d['usuario'],
    'Dirección de email' => $d['email'],
    'Sexo' => SEXOS[$d['sexo']],
    'Fecha de nacimiento' => formatearFecha($d['fnacimiento']),
    'Ciudad de residencia' => $d['ciudad'] ?? '',
    'País de residencia' => $d['pais'] ? paises()[$d['pais']] : '',
];

$titulo = 'Registro completado';
require_once 'includes/cabecera.php';
require_once 'includes/inicio.php';
?>
<main id="contenido">
    <h1>Registro completado</h1>
    <p class="aviso" role="status"><i class="fa-solid fa-circle-check" aria-hidden="true"></i>Bienvenido a Nexocasa,
        <strong><?= e($d['usuario']) ?></strong>. Tu cuenta se ha creado correctamente.
    </p>
    <p>Te has registrado con estos datos:</p>
    <figure class="conBorde foto-perfil-registro">
        <?php [$rutaFoto, $altFoto] = fotoPerfil($fichero, $d['usuario']); ?>
        <img src="<?= e($rutaFoto) ?>" alt="<?= e($altFoto) ?>" width="160" height="160">
        <figcaption>
            <?php if ($fichero !== null): ?>
                Esta es la foto de perfil que has subido<?= $d['foto']['original'] !== '' ? ' (<code>' . e($d['foto']['original']) . '</code>, ' . e(textoTamano($d['foto']['bytes'])) . ')' : '' ?>.
                Comprueba que es la correcta: puedes cambiarla o eliminarla cuando quieras desde «Mis datos».
            <?php else: ?>
                No has subido ninguna foto: se mostrará este icono. Puedes añadir una desde «Mis datos».
            <?php endif; ?>
        </figcaption>
    </figure>
    <dl class="conBorde">
        <?php foreach ($resumen as $nombre => $valor): ?>
            <dt><?= e($nombre) ?></dt>
            <dd><?= $valor === '' ? '(no indicado)' : e($valor) ?></dd>
        <?php endforeach; ?>
    </dl>
    <p><a class="boton" href="index.php"><i class="fa-solid fa-right-to-bracket" aria-hidden="true"></i>Iniciar
            sesión</a></p>
</main>
<?php require_once 'includes/pie.php'; ?>