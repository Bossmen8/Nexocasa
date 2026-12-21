<?php
/*
 * PRÁCTICA 11 - Apartados de la página principal que se leen de FICHEROS (no de la base de datos):
 *
 *   1. "Anuncio escogido": datos/anuncios-escogidos.txt, fichero de texto con un formato PROPIO
 *      (explicado al principio del propio fichero). Se lee línea a línea con fopen() / fgets().
 *   2. "Consejo de compra/venta": datos/consejos.json, fichero JSON que se lee con
 *      file_get_contents() y se decodifica con json_decode() (JSON_THROW_ON_ERROR).
 *
 * Los dos ficheros se editan a mano, así que todo se valida: si el fichero no existe, no se puede leer,
 * tiene errores de formato o un anuncio ya no existe en la base de datos, la página no falla: se
 * descarta lo incorrecto (se anota en el log de Apache) y, si no queda nada, se muestra un mensaje.
 *
 * Elección aleatoria con random_int(). Si hay más de una opción, no se repite la que se mostró la vez
 * anterior (se recuerda en la sesión), para que al recargar la página cambie siempre.
 */
require_once __DIR__ . '/anuncios.php';

const ESCOGIDO_MAX_EXPERTO = 100;
const ESCOGIDO_MAX_COMENTARIO = 500;
const CONSEJO_CATEGORIAS = ['compra' => 'Compra', 'venta' => 'Venta'];
const CONSEJO_IMPORTANCIAS = ['baja' => 'Baja', 'media' => 'Media', 'alta' => 'Alta'];

/** Ruta absoluta de un fichero de la sección [Portada] de config.ini. */
function ficheroPortada(string $opcion, string $porDefecto): string
{
    $relativa = (string) (config()['Portada'][$opcion] ?? $porDefecto);
    return dirname(__DIR__) . '/' . ltrim($relativa, '/\\');
}

/** Anota un problema de un fichero de datos en el log de Apache (no se muestra al visitante). */
function avisoFichero(string $fichero, string $mensaje): void
{
    error_log('Nexocasa: ' . basename($fichero) . ": $mensaje");
}

/**
 * Elige al azar un elemento de $lista (array no vacío). Si hay más de uno, evita repetir el que se eligió
 * la vez anterior con la misma $clave de sesión. Devuelve el elemento.
 */
function elegirAlAzar(array $lista, string $clave, callable $identificador)
{
    $lista = array_values($lista);
    $anterior = $_SESSION['portada'][$clave] ?? null;
    if (count($lista) > 1 && $anterior !== null) {
        $sinRepetir = array_values(array_filter($lista, fn($x) => $identificador($x) !== $anterior));
        if ($sinRepetir) {
            $lista = $sinRepetir;
        }
    }
    $elegido = $lista[random_int(0, count($lista) - 1)];
    $_SESSION['portada'][$clave] = $identificador($elegido);
    return $elegido;
}

// ---------- 1. Anuncios escogidos (formato propio) ----------

/**
 * Lee y valida datos/anuncios-escogidos.txt. Devuelve una lista de
 * ['id' => int, 'experto' => string, 'comentario' => string, 'linea' => int].
 * Los bloques incorrectos se descartan.
 */
function leerAnunciosEscogidos(?string $ruta = null): array
{
    $ruta = $ruta ?? ficheroPortada('AnunciosEscogidos', 'datos/anuncios-escogidos.txt');
    // Lo primero: comprobar que el fichero existe y que se puede leer
    if (!is_file($ruta) || !is_readable($ruta)) {
        avisoFichero($ruta, 'no existe o no se puede leer');
        return [];
    }
    $f = fopen($ruta, 'r');
    if ($f === false) {
        avisoFichero($ruta, 'no se puede abrir');
        return [];
    }

    $escogidos = [];
    $bloque = null;      // bloque que se está leyendo
    $ultimaClave = null; // 'comentario' si la línea anterior era el comentario (para las líneas con +)
    $numLinea = 0;

    // Cierra el bloque actual: si está completo y es correcto, se añade a la lista
    $cerrar = function () use (&$bloque, &$escogidos, $ruta): void {
        if ($bloque === null) {
            return;
        }
        $error = null;
        if ($bloque['error'] !== null) {
            $error = $bloque['error'];
        } elseif ($bloque['experto'] === null || $bloque['experto'] === '') {
            $error = 'falta la línea «Experto:»';
        } elseif ($bloque['comentario'] === null || $bloque['comentario'] === '') {
            $error = 'falta la línea «Comentario:»';
        } elseif (mb_strlen($bloque['experto'], 'UTF-8') > ESCOGIDO_MAX_EXPERTO) {
            $error = 'el nombre del experto tiene más de ' . ESCOGIDO_MAX_EXPERTO . ' caracteres';
        } elseif (mb_strlen($bloque['comentario'], 'UTF-8') > ESCOGIDO_MAX_COMENTARIO) {
            $error = 'el comentario tiene más de ' . ESCOGIDO_MAX_COMENTARIO . ' caracteres';
        }
        if ($error === null) {
            unset($bloque['error']);
            $escogidos[] = $bloque;
        } else {
            avisoFichero($ruta, "bloque de la línea {$bloque['linea']} descartado: $error");
        }
        $bloque = null;
    };

    while (($linea = fgets($f)) !== false) {
        $numLinea++;
        if ($numLinea === 1) {
            $linea = preg_replace('/^\xEF\xBB\xBF/', '', $linea);   // BOM de UTF-8 (lo añaden algunos editores)
        }
        $linea = trim($linea);
        if (!mb_check_encoding($linea, 'UTF-8')) {
            avisoFichero($ruta, "línea $numLinea: no está en UTF-8");
            if ($bloque !== null) {
                $bloque['error'] = $bloque['error'] ?? "la línea $numLinea no está en UTF-8";
            }
            continue;
        }
        if ($linea === '' || $linea[0] === '#') {
            continue;
        }

        // Nuevo bloque: "@ <IdAnuncio>"
        if ($linea[0] === '@') {
            $cerrar();
            $textoId = trim(substr($linea, 1));
            $id = filter_var($textoId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            $bloque = ['id' => $id === false ? 0 : $id, 'experto' => null, 'comentario' => null,
                       'linea' => $numLinea, 'error' => $id === false ? "«{$textoId}» no es un IdAnuncio válido" : null];
            $ultimaClave = null;
            continue;
        }
        if ($bloque === null) {
            avisoFichero($ruta, "línea $numLinea ignorada: está fuera de un bloque «@ IdAnuncio»");
            continue;
        }

        // Continuación del comentario: "+ texto"
        if ($linea[0] === '+') {
            if ($ultimaClave === 'comentario') {
                $bloque['comentario'] .= ' ' . trim(substr($linea, 1));
            } else {
                $bloque['error'] = $bloque['error'] ?? "la línea $numLinea empieza por + pero no sigue a un comentario";
            }
            continue;
        }

        // "Clave: valor"
        if (!preg_match('/^(experto|comentario)\s*:\s*(.*)$/iu', $linea, $m)) {
            $bloque['error'] = $bloque['error'] ?? "la línea $numLinea no tiene un formato reconocido";
            continue;
        }
        $clave = strtolower($m[1]);
        if ($bloque[$clave] !== null) {
            $bloque['error'] = $bloque['error'] ?? "la línea $numLinea repite «" . ucfirst($clave) . ':»';
            continue;
        }
        $bloque[$clave] = trim($m[2]);
        $ultimaClave = $clave;
    }
    $cerrar();
    fclose($f);
    return $escogidos;
}

/**
 * Anuncio escogido al azar, con los datos del anuncio sacados de la base de datos, o null si no hay
 * ninguno válido. Solo se elige entre los anuncios del fichero que EXISTEN en la base de datos, así
 * que nunca se intenta mostrar un anuncio borrado (y el proceso siempre termina).
 * Devuelve ['anuncio' => array de filaAAnuncio(), 'experto' => ..., 'comentario' => ...].
 */
function anuncioEscogido(): ?array
{
    $escogidos = leerAnunciosEscogidos();
    if (!$escogidos) {
        return null;
    }
    $existentes = [];
    foreach (anunciosPorIds(array_values(array_unique(array_column($escogidos, 'id')))) as $anuncio) {
        $existentes[$anuncio['id']] = $anuncio;
    }
    $validos = [];
    foreach ($escogidos as $i => $e) {
        if (isset($existentes[$e['id']])) {
            $validos[] = $e + ['anuncio' => $existentes[$e['id']], 'clave' => $i];
        } else {
            avisoFichero('anuncios-escogidos.txt', "el anuncio {$e['id']} (línea {$e['linea']}) no existe en la base de datos");
        }
    }
    return $validos ? elegirAlAzar($validos, 'escogido', fn($e) => $e['clave']) : null;
}

// ---------- 2. Consejos de compra/venta (JSON) ----------

/**
 * Lee y valida datos/consejos.json. Devuelve una lista de
 * ['categoria' => 'Compra'|'Venta', 'importancia' => 'Baja'|'Media'|'Alta', 'descripcion' => string].
 */
function leerConsejos(?string $ruta = null): array
{
    $ruta = $ruta ?? ficheroPortada('Consejos', 'datos/consejos.json');
    if (!is_file($ruta) || !is_readable($ruta)) {
        avisoFichero($ruta, 'no existe o no se puede leer');
        return [];
    }
    $texto = file_get_contents($ruta);
    if ($texto === false) {
        avisoFichero($ruta, 'no se puede leer');
        return [];
    }
    $texto = preg_replace('/^\xEF\xBB\xBF/', '', $texto);   // BOM de UTF-8

    try {
        $datos = json_decode($texto, true, 16, JSON_THROW_ON_ERROR);
    } catch (JsonException $e) {
        avisoFichero($ruta, 'JSON incorrecto: ' . $e->getMessage());
        return [];
    }
    if (!is_array($datos) || ($datos && array_keys($datos) !== range(0, count($datos) - 1))) {
        avisoFichero($ruta, 'debe contener un array JSON [ ... ] de consejos');
        return [];
    }

    $consejos = [];
    foreach ($datos as $i => $c) {
        $n = $i + 1;
        if (!is_array($c)) {
            avisoFichero($ruta, "el consejo nº $n no es un objeto { ... }");
            continue;
        }
        $categoria = is_string($c['categoria'] ?? null) ? mb_strtolower(trim($c['categoria']), 'UTF-8') : '';
        $importancia = is_string($c['importancia'] ?? null) ? mb_strtolower(trim($c['importancia']), 'UTF-8') : '';
        $descripcion = is_string($c['descripcion'] ?? null) ? trim($c['descripcion']) : '';
        if (!isset(CONSEJO_CATEGORIAS[$categoria])) {
            avisoFichero($ruta, "el consejo nº $n tiene una categoría que no es «Compra» ni «Venta»");
        } elseif (!isset(CONSEJO_IMPORTANCIAS[$importancia])) {
            avisoFichero($ruta, "el consejo nº $n tiene una importancia que no es «Baja», «Media» ni «Alta»");
        } elseif ($descripcion === '' || mb_strlen($descripcion, 'UTF-8') > 500) {
            avisoFichero($ruta, "el consejo nº $n no tiene descripción o es demasiado larga (máximo 500 caracteres)");
        } else {
            $consejos[] = [
                'numero' => $n,
                'categoria' => CONSEJO_CATEGORIAS[$categoria],
                'importancia' => CONSEJO_IMPORTANCIAS[$importancia],
                'descripcion' => $descripcion,
            ];
        }
    }
    return $consejos;
}

/** Consejo elegido al azar o null si no hay ninguno válido. */
function consejoAlAzar(): ?array
{
    $consejos = leerConsejos();
    return $consejos ? elegirAlAzar($consejos, 'consejo', fn($c) => $c['numero']) : null;
}

// ---------- Presentación ----------

/** Muestra los dos apartados en la página principal (pública y privada). */
function apartadosPortada(): void
{
    $escogido = anuncioEscogido();
    $consejo = consejoAlAzar();
    ?>
    <section class="conBorde escogido">
        <h2><i class="fa-solid fa-award" aria-hidden="true"></i>Anuncio escogido por nuestros expertos</h2>
        <?php if ($escogido === null): ?>
            <p>Ahora mismo no hay anuncios escogidos por nuestros expertos. ¡Vuelve pronto!</p>
        <?php else: ?>
            <?php $a = $escogido['anuncio']; ?>
            <article>
                <p><img src="<?= e($a['foto']) ?>" alt="<?= e($a['alt']) ?>" width="200"></p>
                <h3><a href="detalle-anuncio.php?id=<?= (int) $a['id'] ?>"><?= e($a['titulo']) ?></a></h3>
                <p><i class="fa-solid fa-location-dot" aria-hidden="true"></i><?= e($a['ciudad']) ?>, <?= e($a['pais']) ?></p>
                <p><strong><?= e(precioAnuncio($a)) ?></strong></p>
                <blockquote>
                    <p>«<?= e($escogido['comentario']) ?>»</p>
                </blockquote>
                <p class="experto">— <?= e($escogido['experto']) ?>, del equipo de expertos de Nexocasa</p>
            </article>
        <?php endif; ?>
    </section>
    <section class="conBorde consejo">
        <h2><i class="fa-solid fa-lightbulb" aria-hidden="true"></i>Consejo de compra/venta</h2>
        <?php if ($consejo === null): ?>
            <p>Hoy no tenemos ningún consejo. ¡Vuelve pronto!</p>
        <?php else: ?>
            <p class="etiquetas">
                <span class="etiqueta">Consejo para la <?= e(mb_strtolower($consejo['categoria'], 'UTF-8')) ?></span>
                <span class="etiqueta importancia-<?= e(mb_strtolower($consejo['importancia'], 'UTF-8')) ?>">Importancia
                    <?= e(mb_strtolower($consejo['importancia'], 'UTF-8')) ?></span>
            </p>
            <p><?= e($consejo['descripcion']) ?></p>
        <?php endif; ?>
    </section>
    <?php
}
