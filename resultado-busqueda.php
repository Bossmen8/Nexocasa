<?php
/*
 * Resultado de una búsqueda. Los datos llegan por GET. PRÁCTICA 9: se buscan en la tabla Anuncios.
 *
 * Se puede llegar de dos formas:
 *   1. Desde la búsqueda rápida (index.php): un solo campo "q" con un texto como
 *      "Local de alquiler en Alicante" → interpretarBusquedaRapida() saca el tipo de vivienda,
 *      el tipo de anuncio y la ciudad.
 *   2. Desde el formulario de búsqueda (busqueda.php): tipo de anuncio, tipo de vivienda, ciudad,
 *      país, precio y fecha de publicación.
 *
 * Todos los datos recibidos se VALIDAN antes de usarlos (un identificador que no existe, un precio
 * que no es un número o una fecha incorrecta no pueden hacer fallar PHP ni MySQL): si un criterio no
 * es válido, se avisa al usuario y se ignora. La consulta usa una sentencia preparada.
 * La búsqueda no distingue mayúsculas, minúsculas ni tildes (cotejamiento utf8mb4_unicode_ci).
 */
require_once 'includes/funciones.php';
require_once 'includes/listas.php';
require_once 'includes/anuncios.php';

$filtros = [];       // criterios válidos para buscarAnuncios()
$criterios = [];     // criterio => texto que se muestra
$avisos = [];        // criterios incorrectos que se han ignorado

/** Valida una fecha 'aaaa-mm-dd' (la que envía <input type="date">). */
function fechaValida(string $fecha): ?string
{
    $d = DateTime::createFromFormat('!Y-m-d', $fecha);
    return ($d && $d->format('Y-m-d') === $fecha) ? $fecha : null;
}

/** Valida un precio: número (admite coma decimal) mayor o igual que 0. */
function precioValido(string $precio): ?float
{
    $precio = str_replace(',', '.', $precio);
    $valor = filter_var($precio, FILTER_VALIDATE_FLOAT, ['options' => ['min_range' => 0]]);
    return ($valor === false || $valor > 1e10) ? null : $valor;
}

$textoRapido = leer($_GET, 'q');
$esRapida = isset($_GET['q']);

if ($esRapida) {
    // ---------- 1. Búsqueda rápida ----------
    $textoRapido = mb_substr($textoRapido, 0, 100);
    $filtros = interpretarBusquedaRapida($textoRapido);
    if ($textoRapido !== '') {
        $criterios['Texto buscado'] = $textoRapido;
    }
} else {
    // ---------- 2. Formulario de búsqueda ----------
    $tipoAnuncio  = leer($_GET, 'tipo-anuncio');
    $tipoVivienda = leer($_GET, 'tipo-vivienda');
    $ciudad       = mb_substr(leer($_GET, 'ciudad'), 0, 100);
    $pais         = leer($_GET, 'pais');
    $precioDesde  = leer($_GET, 'precio-desde');
    $precioHasta  = leer($_GET, 'precio-hasta');
    $fechaDesde   = leer($_GET, 'fecha-desde');
    $fechaHasta   = leer($_GET, 'fecha-hasta');

    if ($tipoAnuncio !== '') {
        $id = idDeLista($tipoAnuncio, tiposAnuncio());
        if ($id === null) {
            $avisos[] = 'El tipo de anuncio no es válido.';
        } else {
            $filtros['tipoAnuncio'] = $id;
        }
    }
    if ($tipoVivienda !== '') {
        $id = idDeLista($tipoVivienda, tiposVivienda());
        if ($id === null) {
            $avisos[] = 'El tipo de vivienda no es válido.';
        } else {
            $filtros['tipoVivienda'] = $id;
        }
    }
    if ($ciudad !== '') {
        $filtros['ciudad'] = $ciudad;
    }
    if ($pais !== '') {
        $id = idDeLista($pais, paises());
        if ($id === null) {
            $avisos[] = 'El país no es válido.';
        } else {
            $filtros['pais'] = $id;
        }
    }
    foreach (['precioDesde' => [$precioDesde, 'mínimo'], 'precioHasta' => [$precioHasta, 'máximo']] as $clave => [$valor, $nombre]) {
        if ($valor !== '') {
            $numero = precioValido($valor);
            if ($numero === null) {
                $avisos[] = "El precio $nombre tiene que ser un número mayor o igual que 0.";
            } else {
                $filtros[$clave] = $numero;
            }
        }
    }
    if (isset($filtros['precioDesde'], $filtros['precioHasta']) && $filtros['precioDesde'] > $filtros['precioHasta']) {
        $avisos[] = 'El precio mínimo es mayor que el máximo: se han intercambiado.';
        [$filtros['precioDesde'], $filtros['precioHasta']] = [$filtros['precioHasta'], $filtros['precioDesde']];
    }
    foreach (['fechaDesde' => [$fechaDesde, 'inicial'], 'fechaHasta' => [$fechaHasta, 'final']] as $clave => [$valor, $nombre]) {
        if ($valor !== '') {
            $fecha = fechaValida($valor);
            if ($fecha === null) {
                $avisos[] = "La fecha $nombre no es una fecha válida (aaaa-mm-dd).";
            } else {
                $filtros[$clave] = $fecha;
            }
        }
    }
    if (isset($filtros['fechaDesde'], $filtros['fechaHasta']) && $filtros['fechaDesde'] > $filtros['fechaHasta']) {
        $avisos[] = 'La fecha inicial es posterior a la final: se han intercambiado.';
        [$filtros['fechaDesde'], $filtros['fechaHasta']] = [$filtros['fechaHasta'], $filtros['fechaDesde']];
    }
}

// Texto de los criterios que se han aplicado
if (isset($filtros['tipoVivienda'])) $criterios['Tipo de vivienda'] = tiposVivienda()[$filtros['tipoVivienda']];
if (isset($filtros['tipoAnuncio']))  $criterios['Tipo de anuncio']  = tiposAnuncio()[$filtros['tipoAnuncio']];
if (isset($filtros['ciudad']))       $criterios['Ciudad']           = $filtros['ciudad'];
if (isset($filtros['pais']))         $criterios['País']             = paises()[$filtros['pais']];
if (isset($filtros['precioDesde']) || isset($filtros['precioHasta'])) {
    $criterios['Precio'] = trim((isset($filtros['precioDesde']) ? 'desde ' . formatearPrecio($filtros['precioDesde']) . ' ' : '')
                              . (isset($filtros['precioHasta']) ? 'hasta ' . formatearPrecio($filtros['precioHasta']) : ''));
}
if (isset($filtros['fechaDesde']) || isset($filtros['fechaHasta'])) {
    $criterios['Fecha de publicación'] = trim((isset($filtros['fechaDesde']) ? 'desde el ' . formatearFecha($filtros['fechaDesde']) . ' ' : '')
                                            . (isset($filtros['fechaHasta']) ? 'hasta el ' . formatearFecha($filtros['fechaHasta']) : ''));
}

$resultados = buscarAnuncios($filtros);

$titulo = 'Resultado de la búsqueda';
require_once 'includes/cabecera.php';
require_once 'includes/inicio.php';
?>
<main id="contenido">
<h1>Resultado de la búsqueda</h1>
<section class="conBorde">
<h2>Criterios de búsqueda</h2>
<?php mostrarErrores($avisos, 'Algunos criterios no son correctos y se han ignorado'); ?>
<?php if ($criterios): ?>
<dl>
<?php foreach ($criterios as $nombre => $valor): ?>
<dt><?= e($nombre) ?></dt>
<dd><?= e($valor) ?></dd>
<?php endforeach; ?>
</dl>
<?php if ($esRapida): ?>
<p>Se ha interpretado como: <?= e(implode(' · ', array_map(fn($k, $v) => "$k: $v", array_keys(array_slice($criterios, 1)), array_slice($criterios, 1))) ?: 'ningún criterio reconocido') ?>.</p>
<?php endif; ?>
<?php else: ?>
<p>No has indicado ningún criterio: se muestran todos los anuncios.</p>
<?php endif; ?>
<p><a href="busqueda.php"><i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>Hacer otra búsqueda</a></p>
</section>
<h2>Anuncios encontrados (<?= count($resultados) ?>)</h2>
<?php if (!$resultados): ?>
<p>No hay ningún anuncio que cumpla los criterios de búsqueda.</p>
<?php else: ?>
<?php listaAnuncios($resultados, 'detalle-anuncio.php', 'h3'); ?>
<?php endif; ?>
</main>
<?php require_once 'includes/pie.php'; ?>
