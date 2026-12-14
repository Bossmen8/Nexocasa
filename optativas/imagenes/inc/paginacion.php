<?php
/*
 * OPTATIVA PHP (TRATAMIENTO DE IMÁGENES) - Paginación.
 *
 * La consulta SQL solo recupera los elementos de la página que se va a mostrar (LIMIT / OFFSET): no se
 * leen todos los registros para después quedarse con unos pocos en PHP. Para saber cuántas páginas hay
 * se hace antes un COUNT(*).
 *
 * El número de elementos por página es un ÚNICO parámetro de configuración:
 *   optativas/config/optativas.ini → [Paginacion] ElementosPorPagina
 */

/** Elementos por página (mínimo 1). */
function elementosPorPagina(): int
{
    return max(1, (int) configOpt('Paginacion', 'ElementosPorPagina', 10));
}

/**
 * Calcula los datos de la paginación a partir del total de elementos y del parámetro ?pagina=N.
 * Si la página pedida no existe (0, -3, "abc", 999...), se muestra la más cercana que sí existe.
 * Devuelve ['pagina', 'porPagina', 'paginas', 'total', 'offset', 'desde', 'hasta'].
 */
function paginar(int $total, string $parametro = 'pagina'): array
{
    $porPagina = elementosPorPagina();
    $paginas = max(1, (int) ceil($total / $porPagina));
    $pedida = filter_var($_GET[$parametro] ?? 1, FILTER_VALIDATE_INT);
    $pagina = min(max(1, $pedida === false ? 1 : $pedida), $paginas);
    $offset = ($pagina - 1) * $porPagina;
    return [
        'pagina' => $pagina,
        'porPagina' => $porPagina,
        'paginas' => $paginas,
        'total' => $total,
        'offset' => $offset,
        'desde' => $total === 0 ? 0 : $offset + 1,
        'hasta' => min($offset + $porPagina, $total),
        'parametro' => $parametro,
    ];
}

/**
 * Barra de navegación de la paginación (como la Figura 1 del enunciado):
 *   «  ‹  Anuncios 11 a 20 de 35  [ 2 ] Ir  ›  »
 *   $url        Página (relativa a la raíz del sitio, por ejemplo opt('imagenes/mis-anuncios.php')).
 *   $nombre     Nombre de los elementos en plural ("Anuncios", "Fotos").
 *   $extra      Otros parámetros que hay que mantener en la URL (por ejemplo ['id' => 3]).
 */
function navegacionPaginas(array $p, string $url, string $nombre, array $extra = []): void
{
    static $numero = 0;     // si hay dos barras en la página (arriba y abajo), los id no se repiten
    if ($p['total'] === 0) {
        return;
    }
    $idCampo = $p['parametro'] . '-ir-' . ++$numero;
    $enlace = fn(int $pagina): string => $url . '?' . http_build_query($extra + [$p['parametro'] => $pagina]);
    $botones = [
        'primera'   => [1, '«', 'Primera página'],
        'anterior'  => [$p['pagina'] - 1, '‹', 'Página anterior'],
        'siguiente' => [$p['pagina'] + 1, '›', 'Página siguiente'],
        'ultima'    => [$p['paginas'], '»', 'Última página'],
    ];
    $boton = function (string $clave) use ($botones, $p, $enlace): void {
        [$destino, $simbolo, $texto] = $botones[$clave];
        $desactivado = $destino < 1 || $destino > $p['paginas'] || $destino === $p['pagina'];
        if ($desactivado) {
            // Un enlace desactivado no es un enlace: se muestra como texto para que no se pueda pulsar
            echo '<span class="boton-pagina desactivado" aria-hidden="true">', $simbolo, '</span>', "\n";
        } else {
            echo '<a class="boton-pagina" href="', e($enlace($destino)), '" title="', $texto, '"><span aria-hidden="true">', $simbolo,
                '</span><span class="visualmente-oculto">', $texto, '</span></a>', "\n";
        }
    };
    ?>
<nav class="paginacion" aria-label="Paginación de <?= e(mb_strtolower($nombre)) ?>">
<?php $boton('primera'); $boton('anterior'); ?>
<p><?= e($nombre) ?> <?= $p['desde'] ?> a <?= $p['hasta'] ?> de <?= $p['total'] ?></p>
<form action="<?= e($url) ?>" method="get">
<?php foreach ($extra as $nombreCampo => $valor): ?>
<input type="hidden" name="<?= e($nombreCampo) ?>" value="<?= e($valor) ?>">
<?php endforeach; ?>
<label for="<?= e($idCampo) ?>" class="visualmente-oculto">Ir a la página (de 1 a <?= $p['paginas'] ?>)</label>
<input type="number" id="<?= e($idCampo) ?>" name="<?= e($p['parametro']) ?>" min="1" max="<?= $p['paginas'] ?>" value="<?= $p['pagina'] ?>">
<span>de <?= $p['paginas'] ?></span>
<button type="submit" class="secundario">Ir</button>
</form>
<?php $boton('siguiente'); $boton('ultima'); ?>
</nav>
<?php
}
