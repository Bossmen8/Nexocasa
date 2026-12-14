<?php
/*
 * PRÁCTICA 10 - Filtrado de los datos de un anuncio, COMPARTIDO por respuesta-crear-anuncio.php y
 * respuesta-modificar-anuncio.php (las dos páginas hacen exactamente las mismas validaciones).
 * Las comprobaciones de cada campo están en includes/filtrado.php.
 */
require_once __DIR__ . '/filtrado.php';

// Campos del formulario (los mismos nombres en crear-anuncio.php y modificar-anuncio.php)
const CAMPOS_ANUNCIO = ['tipo-anuncio', 'tipo-vivienda', 'titulo', 'precio', 'texto', 'ciudad', 'pais',
                        'superficie', 'habitaciones', 'banos', 'planta', 'anio'];

/** Valida los datos de un anuncio. Devuelve [errores campo => mensaje, datos para la tabla Anuncios]. */
function validarAnuncio(array $post): array
{
    $e = [];
    $d = [];
    $anyoMaximo = (int) date('Y') + 5;   // obra nueva: puede estar todavía en construcción

    [$d['tanuncio'], $e['tipo-anuncio']] = validarDeLista(leer($post, 'tipo-anuncio'), tiposAnuncio(), 'el tipo de anuncio');
    [$d['tvivienda'], $e['tipo-vivienda']] = validarDeLista(leer($post, 'tipo-vivienda'), tiposVivienda(), 'el tipo de vivienda');

    // El título y el texto son obligatorios y no pueden estar vacíos (ni tener solo espacios: leer() hace trim)
    $d['titulo'] = leer($post, 'titulo');
    $e['titulo'] = errorTexto($d['titulo'], 'el título', 255);
    $d['texto'] = leer($post, 'texto');
    $e['texto'] = errorTexto($d['texto'], 'el texto del anuncio', 4000);

    [$d['precio'], $e['precio']] = validarReal(leer($post, 'precio'), 'El precio', 0, 9999999999.99, true);

    $d['ciudad'] = leer($post, 'ciudad');
    $e['ciudad'] = errorTexto($d['ciudad'], 'la ciudad', 255);
    [$d['pais'], $e['pais']] = validarDeLista(leer($post, 'pais'), paises(), 'el país');

    // Características: opcionales (por ejemplo, un garaje no tiene habitaciones)
    [$d['superficie'], $e['superficie']] = validarReal(leer($post, 'superficie'), 'La superficie', 0.01, 99999999.99);
    [$d['habitaciones'], $e['habitaciones']] = validarEntero(leer($post, 'habitaciones'), 'El número de habitaciones', 0, 999);
    [$d['banos'], $e['banos']] = validarEntero(leer($post, 'banos'), 'El número de baños', 0, 999);
    [$d['planta'], $e['planta']] = validarEntero(leer($post, 'planta'), 'La planta', -10, 300);
    [$d['anio'], $e['anio']] = validarEntero(leer($post, 'anio'), 'El año de construcción', 1800, $anyoMaximo);

    return [array_filter($e), $d];
}

/** Valores de un anuncio de la base de datos para rellenar el formulario de modificación. */
function valoresFormularioAnuncio(int $idAnuncio): ?array
{
    $f = consultarFila(
        'SELECT TAnuncio, TVivienda, Titulo, Precio, Texto, Ciudad, Pais, Superficie, NHabitaciones, NBanyos,
                Planta, Anyo FROM Anuncios WHERE IdAnuncio = ? AND Usuario = ?',
        'ii',
        [$idAnuncio, idUsuarioActual()]
    );
    if ($f === null) {
        return null;
    }
    $numero = fn($n) => $n === null ? '' : str_replace('.', ',', rtrim(rtrim((string) $n, '0'), '.,') ?: '0');
    return [
        'tipo-anuncio'  => (string) $f['TAnuncio'],
        'tipo-vivienda' => (string) $f['TVivienda'],
        'titulo'        => $f['Titulo'],
        'precio'        => $numero($f['Precio']),
        'texto'         => $f['Texto'],
        'ciudad'        => $f['Ciudad'],
        'pais'          => (string) $f['Pais'],
        'superficie'    => $numero($f['Superficie']),
        'habitaciones'  => (string) $f['NHabitaciones'],
        'banos'         => (string) $f['NBanyos'],
        'planta'        => (string) $f['Planta'],
        'anio'          => (string) $f['Anyo'],
    ];
}

/** Lo que escribió el usuario (para volver a rellenar el formulario si hay errores). */
function valoresEscritosAnuncio(array $post): array
{
    $v = [];
    foreach (CAMPOS_ANUNCIO as $campo) {
        $v[$campo] = leer($post, $campo);
    }
    return $v;
}
