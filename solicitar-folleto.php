<?php
/*
 * "Solicitar folleto" (parte privada): tabla de tarifas, formulario de solicitud y dos tablas de
 * posibles costes: una calculada con PHP (nueva en la práctica 7) y la de la práctica 6 hecha con
 * JavaScript, para comprobar que ambas dan los mismos importes.
 * El formulario envía los datos por POST a respuesta-solicitar-folleto.php.
 * Práctica 9: la lista de anuncios son TODOS los anuncios del usuario leídos de la base de datos
 * y la lista de países sale de la tabla Paises.
 * Práctica 10: validación HTML desactivada (la hace PHP) y token CSRF; si hay errores se vuelve aquí.
 */
require_once 'includes/funciones.php';
requerirAcceso();   // práctica 8: página protegida, sin sesión redirige a index.php
require_once 'includes/filtrado.php';
require_once 'includes/tarifas.php';
$scripts = ['js/folleto.js'];   // tabla de costes con JavaScript (práctica 6)

// Práctica 10: si respuesta-solicitar-folleto.php encuentra errores, vuelve aquí con lo escrito
$flash = leerFlash('folleto', []);
$errores = erroresDeFlash($flash['errores'] ?? []);
$escrito = is_array($flash['datos'] ?? null) ? $flash['datos'] : [];
$v = fn(string $campo, string $porDefecto = '') => $errores ? leer($escrito, $campo) : $porDefecto;

$idAnuncio = $errores ? leer($escrito, 'anuncio') : (string) (anuncioDelUsuario(leerId('anuncio'))['id'] ?? '');
$misAnuncios = opcionesAnuncios();

$titulo = 'Solicitar folleto publicitario';
$zona = 'privada';
require_once 'includes/cabecera.php';
require_once 'includes/inicio.php';
?>
<main id="contenido" class="columnas">
<h1>Solicitud de impresión de folleto publicitario</h1>
<p>
Mediante esta opción puedes solicitar la impresión y el envío postal de un folleto publicitario
de uno de tus anuncios. Rellena el formulario con tus datos de envío y las opciones de impresión
que prefieras.
</p>
<p>Los campos marcados con un asterisco (*) son obligatorios.</p>

<aside>
<h2>Tarifas</h2>
<table>
<caption>Tarifas del folleto publicitario</caption>
<tr><th scope="col">Concepto</th><th scope="col">Tarifa</th></tr>
<tr><th scope="row">Coste procesamiento y envío</th><td>10 €</td></tr>
<tr><th scope="row">&lt; 5 páginas</th><td>2 € por pág.</td></tr>
<tr><th scope="row">entre 5 y 10 páginas</th><td>1,8 € por pág.</td></tr>
<tr><th scope="row">&gt; 10 páginas</th><td>1,6 € por pág.</td></tr>
<tr><th scope="row">Blanco y negro</th><td>0 €</td></tr>
<tr><th scope="row">Color</th><td>0,5 € por foto</td></tr>
<tr><th scope="row">Resolución &lt;= 300 dpi</th><td>0 € por foto</td></tr>
<tr><th scope="row">Resolución &gt; 300 dpi</th><td>0,2 € por foto</td></tr>
</table>
</aside>

<form class="conBorde" action="respuesta-solicitar-folleto.php" method="post" <?= novalidate() ?>>
    <?= campoCSRF() ?>
    <h2>Formulario de solicitud</h2>
    <?php if ($errores): ?>
        <?php mostrarErrores(array_values($errores), 'Corrige los siguientes errores'); ?>
    <?php endif; ?>
    <p<?= claseError($errores, 'anuncio') ?>>
        <label for="anuncio">Anuncio *</label><br>
        <?php if ($misAnuncios): ?>
            <select id="anuncio" name="anuncio">
                <?= opciones($misAnuncios, $idAnuncio, '(Elige un anuncio)') ?>
            </select>
            <small class="ayuda">El folleto tendrá una página por cada <?= fotosPorPagina() ?> fotos del anuncio.</small>
        <?php else: ?>
            <select id="anuncio" name="anuncio" disabled><option value="">(No tienes ningún anuncio)</option></select>
            <small class="ayuda">Primero tienes que <a href="crear-anuncio.php">crear un anuncio</a>.</small>
        <?php endif; ?>
        <?= mensajeError($errores, 'anuncio') ?>
    </p>
    <p<?= claseError($errores, 'texto-adicional') ?>>
        <label for="texto-adicional">Texto adicional</label><br>
        <textarea id="texto-adicional" name="texto-adicional" rows="4" cols="50" <?= limite(4000) ?>><?= e($v('texto-adicional')) ?></textarea>
        <?= mensajeError($errores, 'texto-adicional') ?>
    </p>
    <p<?= claseError($errores, 'nombre') ?>>
        <label for="nombre">Nombre *</label><br>
        <input type="text" id="nombre" name="nombre" <?= limite(200) ?> value="<?= e($v('nombre')) ?>">
        <?= mensajeError($errores, 'nombre') ?>
    </p>
    <p<?= claseError($errores, 'email') ?>>
        <label for="email">&#9993; Correo electrónico *</label><br>
        <input type="text" id="email" name="email" inputmode="email" <?= limite(254) ?> value="<?= e($v('email')) ?>">
        <?= mensajeError($errores, 'email') ?>
    </p>
    <fieldset>
        <legend>Dirección de envío *</legend>
        <?php foreach (['calle' => 'Calle *', 'numero' => 'Número *', 'piso' => 'Piso', 'puerta' => 'Puerta',
                        'cp' => 'Código postal *', 'localidad' => 'Localidad *'] as $campo => $etiqueta): ?>
            <p<?= claseError($errores, $campo) ?>><label for="<?= $campo ?>"><?= $etiqueta ?></label>
                <input type="text" id="<?= $campo ?>" name="<?= $campo ?>" value="<?= e($v($campo)) ?>">
                <?= mensajeError($errores, $campo) ?></p>
        <?php endforeach; ?>
        <p<?= claseError($errores, 'provincia') ?>>
            <label for="provincia">Provincia *</label>
            <select id="provincia" name="provincia">
                <?= opciones(PROVINCIAS, $v('provincia', 'madrid'), '(Elige una provincia)') ?>
            </select>
            <?= mensajeError($errores, 'provincia') ?>
        </p>
        <p<?= claseError($errores, 'pais-envio') ?>>
            <label for="pais-envio">País *</label>
            <?= selectPais('pais-envio', 'pais-envio', $v('pais-envio', idPaisPorDefecto()), '(Elige un país)') ?>
            <?= mensajeError($errores, 'pais-envio') ?>
        </p>
    </fieldset>
    <p<?= claseError($errores, 'telefono') ?>>
        <label for="telefono">&#9742; Teléfono</label><br>
        <input type="text" id="telefono" name="telefono" inputmode="tel" value="<?= e($v('telefono')) ?>">
        <small class="ayuda">Entre 9 y 15 cifras; puede empezar por + y llevar espacios. Ejemplo: 600 123 456</small>
        <?= mensajeError($errores, 'telefono') ?>
    </p>
    <p<?= claseError($errores, 'color-portada') ?>>
        <label for="color-portada">Color de la portada *</label><br>
        <input type="color" id="color-portada" name="color-portada" value="<?= e($v('color-portada', '#000000')) ?>">
        <?= mensajeError($errores, 'color-portada') ?>
    </p>
    <p<?= claseError($errores, 'num-copias') ?>>
        <label for="num-copias">Número de copias *</label><br>
        <input type="text" id="num-copias" name="num-copias" inputmode="numeric" value="<?= e($v('num-copias', '1')) ?>">
        <small class="ayuda">Entre 1 y 99.</small>
        <?= mensajeError($errores, 'num-copias') ?>
    </p>
    <p<?= claseError($errores, 'resolucion') ?>>
        <label for="resolucion">Resolución de impresión *</label><br>
        <input type="range" id="resolucion" name="resolucion" min="150" max="900" step="150"
            value="<?= e($v('resolucion', '150')) ?>" list="valores-resolucion"
            oninput="document.getElementById('salida-resolucion').value = this.value + ' dpi'">
        <datalist id="valores-resolucion">
            <option value="150"><option value="300"><option value="450"><option value="600"><option value="750"><option value="900">
        </datalist>
        <output id="salida-resolucion" for="resolucion"><?= e($v('resolucion', '150')) ?> dpi</output>
        <?= mensajeError($errores, 'resolucion') ?>
    </p>
    <p<?= claseError($errores, 'fecha-recepcion') ?>>
        <label for="fecha-recepcion">Fecha de recepción</label><br>
        <input type="date" id="fecha-recepcion" name="fecha-recepcion" value="<?= e($v('fecha-recepcion')) ?>">
        <?= mensajeError($errores, 'fecha-recepcion') ?>
    </p>
    <fieldset<?= claseError($errores, 'impresion-color') ?>>
        <legend>¿Impresión a color? *</legend>
        <?= radios('impresion-color', MODOS_IMPRESION, $v('impresion-color')) ?>
        <?= mensajeError($errores, 'impresion-color') ?>
    </fieldset>
    <fieldset<?= claseError($errores, 'impresion-precio') ?>>
        <legend>¿Impresión del precio? *</legend>
        <?= radios('impresion-precio', SI_NO, $v('impresion-precio')) ?>
        <?= mensajeError($errores, 'impresion-precio') ?>
    </fieldset>
    <p><button type="submit"><i class="fa-solid fa-print" aria-hidden="true"></i>Solicitar</button></p>
</form>

<section class="conBorde" aria-labelledby="titulo-costes-php">
<h2 id="titulo-costes-php">Posibles costes de un folleto (PHP)</h2>
<p>Tabla calculada en el servidor con PHP aplicando las tarifas (se supone una media de <?= fotosPorPagina() ?> fotos por página, como en el cálculo real del folleto).</p>
<div class="tabla-desplazable">
<?php tablaCostes(); ?>
</div>
</section>

<section class="conBorde" aria-labelledby="titulo-costes">
<h2 id="titulo-costes">Posibles costes de un folleto (JavaScript)</h2>
<p>La misma tabla calculada en el navegador con JavaScript (práctica 6), para comparar los resultados.</p>
<p>
<button type="button" id="boton-costes" aria-expanded="false" aria-controls="contenedor-costes"><i class="fa-solid fa-table" aria-hidden="true"></i><span id="texto-boton-costes">Mostrar tabla de costes</span></button>
</p>
<div id="contenedor-costes" class="tabla-desplazable" hidden></div>
</section>
</main>
<?php require_once 'includes/pie.php'; ?>
