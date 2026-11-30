<?php
/*
 * PRÁCTICA 9 - Acceso a la base de datos "pibd" con ext/mysqli (interfaz orientada a objetos).
 *
 *   · Los datos de conexión se leen del fichero de configuración config/config.ini con
 *     parse_ini_file(): si cambian, solo hay que tocar ese fichero.
 *   · Se conecta con el usuario "wwwdata", que solo tiene permisos SELECT, INSERT, UPDATE y DELETE.
 *   · mysqli_report() hace que cualquier error de conexión o de consulta lance una excepción
 *     (mysqli_sql_exception) en lugar de devolver false. Un manejador global la captura, guarda el
 *     detalle en el log del servidor y muestra al usuario un mensaje sin información técnica.
 *   · Todas las consultas que llevan datos externos usan SENTENCIAS PREPARADAS (prepare + bind_param),
 *     así que es imposible la inyección de SQL: los valores nunca se concatenan dentro del SQL.
 *   · La conexión usa utf8mb4, el mismo juego de caracteres que las páginas (UTF-8) y la base de datos.
 */

const FICHERO_CONFIG = __DIR__ . '/../config/config.ini';
// Datos del alojamiento web (servidor publicado). NO se sube a GitHub (.gitignore).
const FICHERO_CONFIG_SERVIDOR = __DIR__ . '/../config/servidor.ini';

/** true si la web se está ejecutando en el equipo local (XAMPP): http://localhost o 127.0.0.1. */
function esLocal(): bool
{
    $host = strtolower(preg_replace('/:\d+$/', '', $_SERVER['HTTP_HOST'] ?? 'localhost'));
    return in_array($host, ['localhost', '127.0.0.1', '[::1]'], true);
}

/**
 * Configuración del sitio (config/config.ini), organizada por secciones: config()['DB']['Server'].
 * Si la web NO se ejecuta en localhost y existe config/servidor.ini, sus valores sustituyen a los de
 * config.ini. Así la misma carpeta funciona en XAMPP y en el alojamiento web sin tener que editar nada.
 */
function config(): array
{
    static $config = null;
    if ($config === null) {
        $leido = is_readable(FICHERO_CONFIG) ? parse_ini_file(FICHERO_CONFIG, true) : false;
        if ($leido === false || !isset($leido['DB'])) {
            throw new RuntimeException('No se puede leer el fichero de configuración config/config.ini');
        }
        if (!esLocal() && is_readable(FICHERO_CONFIG_SERVIDOR)) {
            $servidor = parse_ini_file(FICHERO_CONFIG_SERVIDOR, true);
            if ($servidor === false) {
                throw new RuntimeException('No se puede leer el fichero de configuración config/servidor.ini');
            }
            $leido = array_replace_recursive($leido, $servidor);
        }
        $config = $leido;
    }
    return $config;
}

/** Valor de la sección [Sitio] de la configuración. */
function opcionSitio(string $nombre, $siNoExiste = null)
{
    return config()['Sitio'][$nombre] ?? $siNoExiste;
}

/**
 * Conexión con la base de datos. Se abre la primera vez que se necesita y se reutiliza en el resto
 * de la página (una sola conexión por petición). PHP la cierra automáticamente al terminar el script.
 */
function bd(): mysqli
{
    static $mysqli = null;
    if ($mysqli === null) {
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
        $c = config()['DB'];
        $mysqli = new mysqli($c['Server'], $c['User'], $c['Password'], $c['Database']);
        $mysqli->set_charset($c['Charset'] ?? 'utf8mb4');
    }
    return $mysqli;
}

/**
 * Ejecuta una consulta SELECT con una sentencia preparada y devuelve TODAS las filas como arrays
 * asociativos.
 *   $sql     Sentencia con marcadores "?" en el lugar de cada valor.
 *   $tipos   Tipo de cada valor: i = entero, d = real, s = texto (también fechas). Ejemplo: 'isd'.
 *   $valores Valores, en el mismo orden que los marcadores.
 */
function consultar(string $sql, string $tipos = '', array $valores = []): array
{
    $stmt = bd()->prepare($sql);
    try {
        if ($tipos !== '') {
            $stmt->bind_param($tipos, ...$valores);
        }
        $stmt->execute();
        $resultado = $stmt->get_result();
        $filas = $resultado->fetch_all(MYSQLI_ASSOC);
        $resultado->free();
        return $filas;
    } finally {
        $stmt->close();
    }
}

/** Igual que consultar(), pero devuelve solo la primera fila (o null si no hay ninguna). */
function consultarFila(string $sql, string $tipos = '', array $valores = []): ?array
{
    return consultar($sql, $tipos, $valores)[0] ?? null;
}

/** Igual que consultar(), pero devuelve el valor de la primera columna de la primera fila. */
function consultarValor(string $sql, string $tipos = '', array $valores = [])
{
    $fila = consultarFila($sql, $tipos, $valores);
    return $fila === null ? null : reset($fila);
}

/**
 * Escapa los comodines de LIKE (% y _) para que se busquen literalmente.
 * (La sentencia preparada ya evita la inyección de SQL; esto solo evita que "%" lo encuentre todo.)
 */
function escaparLike(string $texto): string
{
    return addcslashes($texto, '\\%_');
}

/**
 * Manejador de errores de la base de datos: si falla la conexión o una consulta, no se muestra el
 * mensaje técnico (podría revelar nombres de tablas, usuarios...). Se guarda en el log de Apache
 * (C:\xampp\apache\logs\error.log) y se muestra un mensaje genérico.
 */
set_exception_handler(function (Throwable $e): void {
    error_log('Nexocasa: ' . get_class($e) . ': ' . $e->getMessage() . ' en ' . $e->getFile() . ':' . $e->getLine());
    $esBD = $e instanceof mysqli_sql_exception || $e instanceof RuntimeException;
    if (!headers_sent()) {
        http_response_code(503);
        header('Content-Type: text/html; charset=utf-8');
        echo "<!DOCTYPE html>\n<html lang=\"es\">\n<head>\n<meta charset=\"utf-8\">\n"
           . "<title>Nexocasa | Error</title>\n<link rel=\"stylesheet\" href=\"css/estilos.css\">\n</head>\n<body>\n";
    }
    echo '<main id="contenido"><div class="resumen-errores" role="alert"><h2>Lo sentimos, se ha producido un error</h2><p>',
        $esBD ? 'No se ha podido acceder a la base de datos. Inténtalo de nuevo dentro de unos minutos.'
              : 'Se ha producido un error inesperado al generar la página.',
        '</p><p><a href="index.php">Volver a la página principal</a></p></div></main>',
        "\n</body>\n</html>";
});
