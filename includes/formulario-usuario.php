<?php
/*
 * Formulario de datos de usuario COMPARTIDO por registro.php ($modo = 'registro') y mis-datos.php
 * ($modo = 'datos'). Variables: $modo, $accion, $v (valores), $errores (campo => mensaje),
 * $fotoActual (solo en 'datos').
 */
$esRegistro = $modo === 'registro';

/** Párrafo con la etiqueta, el campo, la ayuda y el mensaje de error de un campo de texto. */
function campoUsuario(array $errores, string $campo, string $etiqueta, string $html, string $ayuda = ''): void
{
    ?>
    <p<?= claseError($errores, $campo) ?>>
        <label for="<?= $campo ?>"><?= $etiqueta ?></label><br>
        <?= $html ?>
        <?php if ($ayuda !== ''): ?>
            <small class="ayuda" id="ayuda-<?= $campo ?>"><?= $ayuda ?></small>
        <?php endif; ?>
        <?= mensajeError($errores, $campo) ?>
    </p>
    <?php
}
?>
<form id="formulario-registro" class="conBorde" action="<?= e($accion) ?>" method="post"
    enctype="multipart/form-data" <?= novalidate() ?>>
    <?php if (!$esRegistro): ?>
        <?= campoCSRF() ?>
    <?php endif; ?>
    <?php if ($errores): ?>
        <?php mostrarErrores(array_values($errores), 'Corrige los siguientes errores'); ?>
    <?php else: ?>
        <div class="resumen-errores oculto" role="alert" tabindex="-1"></div>
    <?php endif; ?>

    <?php
    campoUsuario($errores, 'usuario', '<i class="fa-solid fa-user" aria-hidden="true"></i>Nombre de usuario *',
        '<input type="text" id="usuario" name="usuario" autocomplete="username"' . limite(15)
        . ' value="' . e($v['usuario']) . '"' . atributosError($errores, 'usuario') . '>',
        'Entre 3 y 15 caracteres: letras del alfabeto inglés y números, sin empezar por un número. Ejemplo: Maria2026');

    campoUsuario($errores, 'password',
        '<i class="fa-solid fa-lock" aria-hidden="true"></i>' . ($esRegistro ? 'Contraseña *' : 'Nueva contraseña'),
        '<input type="password" id="password" name="password" autocomplete="new-password"'
        . atributosError($errores, 'password') . '>',
        ($esRegistro ? '' : 'Déjala en blanco si no quieres cambiarla. ')
        . 'Entre 6 y 15 caracteres: letras del alfabeto inglés, números, guion (-) y guion bajo (_). Debe incluir al menos una mayúscula, una minúscula y un número. Ejemplo: Casa_2026');

    campoUsuario($errores, 'repetir-password',
        '<i class="fa-solid fa-lock" aria-hidden="true"></i>' . ($esRegistro ? 'Repetir contraseña *' : 'Repetir nueva contraseña'),
        '<input type="password" id="repetir-password" name="repetir-password" autocomplete="new-password"'
        . atributosError($errores, 'repetir-password') . '>',
        $errores && $esRegistro ? 'Por seguridad, las contraseñas no se guardan entre intentos: vuelve a escribirlas.' : '');

    campoUsuario($errores, 'email', '&#9993; Dirección de email *',
        '<input type="text" id="email" name="email" inputmode="email" autocomplete="email"' . limite(254)
        . ' value="' . e($v['email']) . '"' . atributosError($errores, 'email') . '>',
        'Ejemplo: nombre.apellido@dominio.es');
    ?>

    <fieldset id="grupo-sexo" <?= claseError($errores, 'sexo') ?>>
        <legend>Sexo *</legend>
        <?= radios('sexo', SEXOS, $v['sexo']) ?>
        <?= mensajeError($errores, 'sexo') ?>
    </fieldset>

    <?php
    campoUsuario($errores, 'fecha-nacimiento', 'Fecha de nacimiento *',
        '<input type="text" id="fecha-nacimiento" name="fecha-nacimiento" inputmode="numeric" value="'
        . e($v['fecha-nacimiento']) . '"' . atributosError($errores, 'fecha-nacimiento') . '>',
        'Formato dd/mm/aaaa. Debes tener al menos 18 años cumplidos. Ejemplo: 25/03/1990');

    campoUsuario($errores, 'ciudad', 'Ciudad de residencia',
        '<input type="text" id="ciudad" name="ciudad"' . limite(255) . ' value="' . e($v['ciudad']) . '"'
        . atributosError($errores, 'ciudad') . '>');

    campoUsuario($errores, 'pais', 'País de residencia', selectPais('pais', 'pais', $v['pais'], '(Sin indicar)'));
    ?>

    <p>
        <?php if (!$esRegistro && !empty($fotoActual)): ?>
            <img src="<?= e($fotoActual) ?>" alt="Tu foto de perfil actual" width="96" height="96"><br>
        <?php endif; ?>
        <label for="foto"><?= $esRegistro ? 'Foto' : 'Cambiar la foto' ?></label><br>
        <input type="file" id="foto" name="foto" accept="image/*">
        <small class="ayuda">La foto todavía no se guarda: se hará en una próxima práctica.</small>
    </p>

    <?php if (!$esRegistro): ?>
        <?php
        campoUsuario($errores, 'password-actual',
            '<i class="fa-solid fa-key" aria-hidden="true"></i>Contraseña actual *',
            '<input type="password" id="password-actual" name="password-actual" autocomplete="current-password"'
            . atributosError($errores, 'password-actual') . '>',
            'Por seguridad, escribe tu contraseña actual para confirmar los cambios.');
        ?>
    <?php endif; ?>

    <p><button type="submit"><i class="fa-solid <?= $esRegistro ? 'fa-user-plus' : 'fa-floppy-disk' ?>"
                aria-hidden="true"></i><?= $esRegistro ? 'Registrarse' : 'Guardar cambios' ?></button></p>
</form>
