<?php
/*
 * PRÁCTICA 9 - "Configurar" (parte privada): listado de todos los estilos alternativos que puede
 * elegir el usuario (tabla Estilos). Se marca el que tiene asignado en Usuarios.Estilo.
 * Por ahora el estilo no se puede cambiar: se hará en una próxima práctica.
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
<p>Estos son los estilos disponibles en Nexocasa. Tu estilo actual es <strong><?= e(nombreEstiloActual()) ?></strong>.</p>
<p>En una próxima versión podrás elegir el que prefieras desde esta página.</p>
<table>
<caption>Estilos disponibles (<?= count(estilos()) ?>)</caption>
<thead>
<tr><th scope="col">Estilo</th><th scope="col">Descripción</th><th scope="col">Estado</th></tr>
</thead>
<tbody>
<?php foreach (estilos() as $id => $estilo): ?>
<tr<?= $id === $actual ? ' class="seleccionado"' : '' ?>>
<th scope="row"><?= e($estilo['nombre']) ?></th>
<td><?= e($estilo['descripcion']) ?></td>
<td><?= $id === $actual ? '<i class="fa-solid fa-check" aria-hidden="true"></i>Tu estilo actual' : '' ?></td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
</main>
<?php require_once 'includes/pie.php'; ?>
