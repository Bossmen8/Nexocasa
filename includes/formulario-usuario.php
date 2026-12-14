<?php

$esRegistro = $modo === 'registro';
?>
<form id="formulario-registro" class="conBorde" action="<?= e($accion) ?>" method="post" enctype="multipart/form-data"
    <?= novalidate() ?>>
    <?php if ($resumen): ?>
        <?php mostrarErrores($resumen, 'Corrige los siguientes errores'); ?>
    <?php else: ?>
        <div class="resumen-errores oculto" role="alert" tabindex="-1"></div>
    <?php endif; ?>

    <p<?= claseError($errores, 'usuario') ?>>
        <label for="usuario"><i class="fa-solid fa-user" aria-hidden="true"></i>Nombre de usuario *</label><br>
        <input type="text" id="usuario" name="usuario" maxlength="15" autocomplete="username"
            value="<?= e($v['usuario']) ?>" <?= atributosError($errores, 'usuario') ?>>
        <small class="ayuda" id="ayuda-usuario">Entre 3 y 15 caracteres: letras del alfabeto inglés y números, sin
            empezar por un número. Ejemplo: Maria2026</small>
        <?= mensajeError($errores, 'usuario') ?>
        </p>

        <p<?= claseError($errores, 'password') ?>>
            <label for="password"><i class="fa-solid fa-lock"
                    aria-hidden="true"></i><?= $esRegistro ? 'Contraseña *' : 'Nueva contraseña' ?></label><br>
            <input type="password" id="password" name="password" autocomplete="new-password" <?= atributosError($errores, 'password') ?>>
            <small class="ayuda"
                id="ayuda-password"><?= $esRegistro ? '' : 'Déjala en blanco si no quieres cambiarla. ' ?>Entre 6 y 15
                caracteres: letras del alfabeto inglés, números, guion (-) y guion bajo (_). Debe incluir al menos una
                mayúscula, una minúscula y un número. Ejemplo: Casa_2026</small>
            <?= mensajeError($errores, 'password') ?>
            </p>

            <p<?= claseError($errores, 'repetir-password') ?>>
                <label for="repetir-password"><i class="fa-solid fa-lock" aria-hidden="true"></i>Repetir
                    contraseña<?= $esRegistro ? ' *' : '' ?></label><br>
                <input type="password" id="repetir-password" name="repetir-password" autocomplete="new-password"
                    <?= atributosError($errores, 'repetir-password') ?>>
                <small class="ayuda" id="ayuda-repetir-password">Escribe de nuevo la misma
                    contraseña.<?= $resumen ? ' Por seguridad, las contraseñas no se guardan entre intentos: vuelve a escribirlas.' : '' ?></small>
                <?= mensajeError($errores, 'repetir-password') ?>
                </p>

                <p<?= claseError($errores, 'email') ?>>
                    <label for="email">&#9993; Dirección de email *</label><br>
                    <input type="text" id="email" name="email" maxlength="254" inputmode="email" autocomplete="email"
                        value="<?= e($v['email']) ?>" <?= atributosError($errores, 'email') ?>>
                    <small class="ayuda" id="ayuda-email">Ejemplo: nombre.apellido@dominio.es</small>
                    <?= mensajeError($errores, 'email') ?>
                    </p>

                    <fieldset id="grupo-sexo">
                        <legend>Sexo *</legend>
                        <?= radios('sexo', SEXOS, $v['sexo']) ?>
                    </fieldset>

                    <p>
                        <label for="fecha-nacimiento">Fecha de nacimiento *</label><br>
                        <input type="text" id="fecha-nacimiento" name="fecha-nacimiento" inputmode="numeric"
                            value="<?= e($v['fecha-nacimiento']) ?>">
                        <small class="ayuda" id="ayuda-fecha-nacimiento">Formato dd/mm/aaaa. Debes tener al menos 18
                            años cumplidos. Ejemplo: 25/03/1990</small>
                    </p>

                    <p>
                        <label for="ciudad">Ciudad de residencia</label><br>
                        <input type="text" id="ciudad" name="ciudad" maxlength="255" value="<?= e($v['ciudad']) ?>">
                    </p>

                    <p<?= claseError($errores, 'pais') ?>>
                        <label for="pais">País de residencia</label><br>
                        <?= selectPais('pais', 'pais', $v['pais']) ?>
                        <?= mensajeError($errores, 'pais') ?>
                        </p>

                        <p>
                            <?php if (!$esRegistro && !empty($fotoActual)): ?>
                                <img src="<?= e($fotoActual) ?>" alt="Tu foto de perfil actual" width="96" height="96"><br>
                            <?php endif; ?>
                            <label for="foto"><?= $esRegistro ? 'Foto' : 'Cambiar la foto' ?></label><br>
                            <input type="file" id="foto" name="foto" accept="image/*">
                        </p>

                        <p><button type="submit"><i
                                    class="fa-solid <?= $esRegistro ? 'fa-user-plus' : 'fa-floppy-disk' ?>"
                                    aria-hidden="true"></i><?= $esRegistro ? 'Registrarse' : 'Guardar cambios' ?></button>
                        </p>
</form>