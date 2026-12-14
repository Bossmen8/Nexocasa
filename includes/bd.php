<?php

const FICHERO_CONFIG = __DIR__ . '/../config/config.ini';
// Datos del alojamiento web (servidor publicado). NO se sube a GitHub (.gitignore).
const FICHERO_CONFIG_SERVIDOR = __DIR__ . '/../config/servidor.ini';

function esLocal(): bool
{
    $host = strtolower(preg_replace('/:\d+$/', '', $_SERVER['HTTP_HOST'] ?? 'localhost'));
    return in_array($host, ['localhost', '127.0.0.1', '[::1]'], true);
}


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
 * Práctica 10: ejecuta un INSERT, UPDATE o DELETE con una sentencia preparada.
 * Devuelve [filas afectadas, id generado por AUTO_INCREMENT (o 0)].
 */
function ejecutar(string $sql, string $tipos = '', array $valores = []): array
{
    $stmt = bd()->prepare($sql);
    try {
        if ($tipos !== '') {
            $stmt->bind_param($tipos, ...$valores);
        }
        $stmt->execute();
        return [$stmt->affected_rows, (int) bd()->insert_id];
    } finally {
        $stmt->close();
    }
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
