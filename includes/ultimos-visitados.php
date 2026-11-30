<?php
/*
 * PRÁCTICA 8 - Panel "Últimos anuncios visitados" (con una COOKIE que dura 1 semana).
 * Práctica 9: los datos de cada anuncio se leen de la base de datos a partir de los ids de la cookie.
 */
require_once __DIR__ . '/anuncios.php';

const MAX_ULTIMOS = 4;

/** Identificadores guardados en la cookie (solo enteros positivos, como mucho 4). */
function idsUltimosVisitados(): array
{
    $valor = $_COOKIE[COOKIE_ULTIMOS] ?? '';
    if (!is_string($valor) || $valor === '') {
        return [];
    }
    $ids = [];
    foreach (explode(',', $valor) as $trozo) {
        $id = filter_var($trozo, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($id !== false && !in_array($id, $ids, true)) {
            $ids[] = $id;
        }
    }
    return array_slice($ids, -MAX_ULTIMOS);
}

/**
 * Añade un anuncio a la lista. Si ya estaba, se mueve al final (es el más reciente).
 * Si hay más de 4, se elimina el que se visitó primero. La cookie dura 1 semana desde la última visita.
 */
function registrarVisita(int $id): void
{
    $ids = array_values(array_diff(idsUltimosVisitados(), [$id]));
    $ids[] = $id;
    $ids = array_slice($ids, -MAX_ULTIMOS);
    guardarCookie(COOKIE_ULTIMOS, implode(',', $ids), time() + DURACION_ULTIMOS);
}

/** Pinta el panel con los últimos anuncios visitados en el orden en que se visitaron. */
function panelUltimosVisitados(): void
{
    $lista = anunciosPorIds(idsUltimosVisitados());   // los que ya no existen se omiten
    ?>
    <aside class="ultimos-visitados" aria-labelledby="titulo-ultimos">
        <h2 id="titulo-ultimos"><i class="fa-solid fa-clock-rotate-left" aria-hidden="true"></i>Últimos anuncios visitados
        </h2>
        <?php if (!$lista): ?>
            <p>Todavía no has visitado ningún anuncio.</p>
        <?php else: ?>
            <ol>
                <?php foreach ($lista as $a): ?>
                    <li>
                        <a href="detalle-anuncio.php?id=<?= (int) $a['id'] ?>">
                            <img src="<?= e($a['foto']) ?>" alt="" width="80">
                            <span class="titulo"><?= e($a['titulo']) ?></span>
                            <span><?= e($a['ciudad']) ?>, <?= e($a['pais']) ?></span>
                            <span
                                class="precio"><?= e(precioAnuncio($a)) ?></span>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ol>
        <?php endif; ?>
    </aside>
    <?php
}
