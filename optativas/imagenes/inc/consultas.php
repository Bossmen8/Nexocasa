<?php
/*
 * OPTATIVA PHP (TRATAMIENTO DE IMÁGENES) - Consultas a la base de datos.
 * Reutilizan SQL_ANUNCIOS y filaAAnuncio() de includes/anuncios.php y añaden la paginación con
 * LIMIT ? OFFSET ? (los dos valores se pasan con bind_param, como el resto de datos).
 */
require_once RAIZ_APP . '/includes/anuncios.php';

/** Número total de anuncios de un usuario. */
function contarAnunciosUsuario(int $idUsuario): int
{
    return (int) consultarValor('SELECT COUNT(*) FROM Anuncios WHERE Usuario = ?', 'i', [$idUsuario]);
}

/** Una página de los anuncios de un usuario (del más reciente al más antiguo), indexados por su id. */
function paginaAnunciosUsuario(int $idUsuario, int $limite, int $offset): array
{
    $lista = [];
    $filas = consultar(
        SQL_ANUNCIOS . ' WHERE a.Usuario = ? ORDER BY a.FRegistro DESC, a.IdAnuncio DESC LIMIT ? OFFSET ?',
        'iii',
        [$idUsuario, $limite, $offset]
    );
    foreach ($filas as $f) {
        $anuncio = filaAAnuncio($f);
        $lista[$anuncio['id']] = $anuncio;
    }
    return $lista;
}

/** Datos de un anuncio SIN cargar todas sus fotos (las fotos se piden página a página). */
function anuncioSinFotos(?int $id): ?array
{
    if ($id === null) {
        return null;
    }
    $fila = consultarFila(SQL_ANUNCIOS . ' WHERE a.IdAnuncio = ?', 'i', [$id]);
    return $fila === null ? null : filaAAnuncio($fila);
}

/** Una página de las fotos de un anuncio (en el orden en que se añadieron). */
function paginaFotosAnuncio(int $idAnuncio, int $limite, int $offset): array
{
    return consultar(
        'SELECT IdFoto, Titulo, Foto, Alternativo FROM Fotos WHERE Anuncio = ? ORDER BY IdFoto LIMIT ? OFFSET ?',
        'iii',
        [$idAnuncio, $limite, $offset]
    );
}

/**
 * Nombres de fichero de las fotos de varios anuncios, en una sola consulta: idAnuncio => [ficheros].
 * Se usa para el efecto del "montón de fotos" en el perfil del usuario.
 */
function ficherosFotosDeAnuncios(array $ids): array
{
    $ids = array_values(array_map('intval', $ids));
    if (!$ids) {
        return [];
    }
    $marcadores = implode(',', array_fill(0, count($ids), '?'));
    $porAnuncio = [];
    foreach (consultar(
        "SELECT Anuncio, Foto FROM Fotos WHERE Anuncio IN ($marcadores) ORDER BY Anuncio, IdFoto",
        str_repeat('i', count($ids)),
        $ids
    ) as $f) {
        $porAnuncio[(int) $f['Anuncio']][] = $f['Foto'];
    }
    return $porAnuncio;
}

/** true si ya se ha ejecutado optativas/sql/migracion-optativas.sql (columna Fotos.FRegistro). */
function fotosTienenFecha(): bool
{
    return (int) consultarValor(
        "SELECT COUNT(*) FROM information_schema.COLUMNS
          WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'Fotos' AND COLUMN_NAME = 'FRegistro'"
    ) > 0;
}

/**
 * Número de fotos subidas cada uno de los últimos $dias días (incluido hoy): 'aaaa-mm-dd' => número.
 * Los días sin fotos también aparecen (con 0): la consulta solo devuelve los días que tienen fotos y
 * el resto se rellena en PHP.
 */
function fotosPorDia(int $dias = 7): array
{
    // La base de datos usa la misma zona horaria que PHP (Europe/Madrid, en includes/sesion.php), para
    // que "hoy" sea el mismo día en los dos sitios
    bd()->query("SET time_zone = '" . date('P') . "'");

    $resultado = [];
    for ($i = $dias - 1; $i >= 0; $i--) {
        $resultado[date('Y-m-d', strtotime("-$i days"))] = 0;
    }
    $desde = array_key_first($resultado) . ' 00:00:00';
    foreach (consultar(
        'SELECT DATE(FRegistro) AS Dia, COUNT(*) AS Total FROM Fotos WHERE FRegistro >= ? GROUP BY DATE(FRegistro)',
        's',
        [$desde]
    ) as $f) {
        if (isset($resultado[$f['Dia']])) {
            $resultado[$f['Dia']] = (int) $f['Total'];
        }
    }
    return $resultado;
}
