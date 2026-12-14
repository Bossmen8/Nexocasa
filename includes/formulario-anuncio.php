<?php
/*
 * PRÁCTICA 10 - Formulario de anuncio COMPARTIDO por crear-anuncio.php ($modo = 'crear') y
 * modificar-anuncio.php ($modo = 'modificar'). Los campos, los nombres y las validaciones son los mismos.
 * Variables: $modo, $accion, $v (valores de CAMPOS_ANUNCIO), $errores (campo => mensaje),
 * $idAnuncio (solo al modificar).
 */
require_once __DIR__ . '/filtrado.php';   // claseError(), atributosError(), mensajeError()
$esCrear = $modo === 'crear';

/** Campo de texto o número del formulario de anuncio. */
function campoAnuncio(array $errores, array $v, string $campo, string $etiqueta, string $extra = '', string $ayuda = ''): void
{
    ?>
    <p<?= claseError($errores, $campo) ?>>
        <label for="<?= $campo ?>"><?= $etiqueta ?></label><br>
        <input type="text" id="<?= $campo ?>" name="<?= $campo ?>" value="<?= e($v[$campo]) ?>" <?= $extra ?>
            <?= atributosError($errores, $campo) ?>>
        <?php if ($ayuda !== ''): ?>
            <small class="ayuda"><?= $ayuda ?></small>
        <?php endif; ?>
        <?= mensajeError($errores, $campo) ?>
    </p>
    <?php
}
?>
<form class="conBorde" action="<?= e($accion) ?>" method="post" <?= novalidate() ?>>
    <?= campoCSRF() ?>
    <?php if (!$esCrear): ?>
        <input type="hidden" name="id" value="<?= (int) $idAnuncio ?>">
    <?php endif; ?>
    <?php if ($errores): ?>
        <?php mostrarErrores(array_values($errores), 'Corrige los siguientes errores'); ?>
    <?php endif; ?>

    <div<?= claseError($errores, 'tipo-anuncio') ?>>
        <?= campoTipoAnuncio($v['tipo-anuncio'], true) ?>
        <?= mensajeError($errores, 'tipo-anuncio') ?>
    </div>
    <div<?= claseError($errores, 'tipo-vivienda') ?>>
        <?= campoTipoVivienda($v['tipo-vivienda'], true) ?>
        <?= mensajeError($errores, 'tipo-vivienda') ?>
    </div>

    <?php campoAnuncio($errores, $v, 'titulo', 'Título *', limite(255)); ?>

    <?php campoAnuncio($errores, $v, 'precio', 'Precio (€) *', 'inputmode="decimal"',
        'Si es un alquiler, el precio al mes. Puedes usar coma para los céntimos. Ejemplo: 1350 o 85,50'); ?>

    <p<?= claseError($errores, 'texto') ?>>
        <label for="texto">Texto del anuncio *</label><br>
        <textarea id="texto" name="texto" rows="6" cols="50" <?= limite(4000) ?>
            <?= atributosError($errores, 'texto') ?>><?= e($v['texto']) ?></textarea>
        <?= mensajeError($errores, 'texto') ?>
    </p>

    <?php campoAnuncio($errores, $v, 'ciudad', 'Ciudad *', limite(255)); ?>

    <p<?= claseError($errores, 'pais') ?>>
        <label for="pais">País *</label><br>
        <?= selectPais('pais', 'pais', $v['pais'], '(Elige un país)') ?>
        <?= mensajeError($errores, 'pais') ?>
    </p>

    <fieldset>
        <legend>Características (opcionales)</legend>
        <?php
        campoAnuncio($errores, $v, 'superficie', 'Superficie (m²)', 'inputmode="decimal"');
        campoAnuncio($errores, $v, 'habitaciones', 'Número de habitaciones', 'inputmode="numeric"');
        campoAnuncio($errores, $v, 'banos', 'Número de baños', 'inputmode="numeric"');
        campoAnuncio($errores, $v, 'planta', 'Planta', 'inputmode="numeric"', 'Usa números negativos para los sótanos: -1');
        campoAnuncio($errores, $v, 'anio', 'Año de construcción', 'inputmode="numeric"');
        ?>
    </fieldset>

    <p class="botones">
        <button type="submit"><i class="fa-solid <?= $esCrear ? 'fa-circle-plus' : 'fa-floppy-disk' ?>"
                aria-hidden="true"></i><?= $esCrear ? 'Crear anuncio' : 'Guardar cambios' ?></button>
        <a class="boton secundario" href="<?= $esCrear ? 'mis-anuncios.php' : 'ver-anuncio.php?id=' . (int) $idAnuncio ?>">Cancelar</a>
    </p>
</form>
