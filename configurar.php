<?php
/*
 * "Configurar" (parte privada): listado de los estilos de la tabla Estilos con el actual marcado.
 * PRÁCTICA 10: el usuario elige uno y se envía a respuesta-configurar.php, que lo guarda en
 * Usuarios.Estilo (se conserva entre visitas).
 */
require_once 'includes/funciones.php';
requerirAcceso();

$titulo = 'Configurar';
$zona = 'privada';
require_once 'includes/cabecera.php';
require_once 'includes/inicio.php';
$actual = estiloActual();
?>
<main id="contenido">
    <h1>Configurar el estilo visual</h1>
    <p>Elige el estilo con el que quieres ver Nexocasa. Tu estilo actual es
        <strong><?= e(nombreEstiloActual()) ?></strong>. Se guardará en tu cuenta, así que lo verás igual
        cuando vuelvas, desde cualquier equipo.</p>
    <form class="conBorde" action="respuesta-configurar.php" method="post" <?= novalidate() ?>>
        <?= campoCSRF() ?>
        <table>
            <caption>Estilos disponibles (<?= count(estilos()) ?>)</caption>
            <thead>
                <tr>
                    <th scope="col">Elegir</th>
                    <th scope="col">Estilo</th>
                    <th scope="col">Descripción</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach (estilos() as $id => $estilo): ?>
                    <tr<?= $id === $actual ? ' class="seleccionado"' : '' ?>>
                        <td><input type="radio" name="estilo" id="estilo-<?= $id ?>" value="<?= $id ?>"
                                <?= $id === $actual ? 'checked' : '' ?>></td>
                        <th scope="row"><label for="estilo-<?= $id ?>"><?= e($estilo['nombre']) ?></label>
                            <?= $id === $actual ? '<br><small>(tu estilo actual)</small>' : '' ?></th>
                        <td><?= e($estilo['descripcion']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <p><button type="submit"><i class="fa-solid fa-palette" aria-hidden="true"></i>Guardar estilo</button></p>
    </form>
</main>
<?php require_once 'includes/pie.php'; ?>
