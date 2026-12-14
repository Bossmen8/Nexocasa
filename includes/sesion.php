<?php
/*
 * PRÁCTICA 8 - Sesiones, cookies y flashdata.
 * Contenido:
 *   1. Configuración e inicio de la sesión (cookie de sesión segura).
 *   2. Opciones comunes de las cookies (HttpOnly: no accesibles desde JavaScript).
 *   3. Flashdata: mensajes de un solo uso que sobreviven a una redirección.
 *   4. Autenticación: iniciar sesión, usuario actual, proteger páginas, cerrar sesión.
 *   5. "Recordarme en este equipo" con un token aleatorio (la cookie NO guarda usuario ni contraseña).
 *   6. Saludo según la franja horaria y estilo CSS del usuario.
 *
 * PRÁCTICA 9: los usuarios y los estilos se leen de la base de datos (tablas Usuarios y Estilos).
 * En la sesión se guarda también el identificador del usuario (IdUsuario).
 */

date_default_timezone_set('Europe/Madrid');

// Duraciones
const DURACION_RECORDAR = 90 * 24 * 60 * 60;   // 90 días
const DURACION_ULTIMOS = 7 * 24 * 60 * 60;    // 1 semana

// Nombres de las cookies
const COOKIE_RECORDAR = 'nexocasa_recordar';
const COOKIE_ULTIMOS = 'nexocasa_ultimos';

// Fichero (en el servidor) donde se guardan los tokens de "Recordarme"
const FICHERO_TOKENS = __DIR__ . '/../datos/privado/tokens-recordar.json';

// ---------- 1. Inicio de la sesión ----------

/** Ruta de la aplicación (por ejemplo /Nexocasa/): las cookies solo se envían a este sitio. */
function rutaCookies(): string
{
    $ruta = rtrim(str_replace('\\', '/', dirname($_SERVER['PHP_SELF'])), '/');
    return $ruta . '/';
}

/** Opciones comunes de todas las cookies del sitio. */
function opcionesCookie(int $caduca): array
{
    return [
        'expires' => $caduca,
        'path' => rutaCookies(),
        'secure' => protocolo() === 'https',   // solo HTTPS si la web va por HTTPS
        'httponly' => true,      // JavaScript no puede leer la cookie (document.cookie)
        'samesite' => 'Lax',     // no se envía en peticiones POST desde otros sitios
    ];
}

/** Crea o actualiza una cookie y la deja también en $_COOKIE para la petición actual. */
function guardarCookie(string $nombre, string $valor, int $caduca): void
{
    setcookie($nombre, $valor, opcionesCookie($caduca));
    $_COOKIE[$nombre] = $valor;
}

/** Borra una cookie: se le pone una fecha de caducidad en el pasado. */
function borrarCookie(string $nombre): void
{
    setcookie($nombre, '', opcionesCookie(time() - 42000));
    unset($_COOKIE[$nombre]);
}

if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_strict_mode', '1');   // no acepta identificadores de sesión inventados (fijación de sesión)
    ini_set('session.use_only_cookies', '1');  // el identificador nunca viaja en la URL
    $parametrosSesion = opcionesCookie(0);
    unset($parametrosSesion['expires']);
    $parametrosSesion['lifetime'] = 0;           // 0 = la cookie de sesión dura hasta que se cierre el navegador
    session_set_cookie_params($parametrosSesion);
    session_start();
}

// ---------- 3. Flashdata ----------
// Se guardan en $_SESSION['flash'][clave]. Al leerlos se borran: solo están disponibles una vez.

function guardarFlash(string $clave, $valor): void
{
    $_SESSION['flash'][$clave] = $valor;
}

function leerFlash(string $clave, $siNoExiste = null)
{
    if (!isset($_SESSION['flash'][$clave])) {
        return $siNoExiste;
    }
    $valor = $_SESSION['flash'][$clave];
    unset($_SESSION['flash'][$clave]);
    if (empty($_SESSION['flash'])) {
        unset($_SESSION['flash']);
    }
    return $valor;
}

// ---------- 4. Autenticación ----------

/**
 * PRÁCTICA 9: los usuarios están en la tabla Usuarios de la base de datos.
 * Devuelve los datos necesarios para iniciar sesión o null si el usuario no existe.
 * La comparación del nombre usa BINARY para que distinga mayúsculas y minúsculas
 * (el cotejamiento utf8mb4_unicode_ci consideraría iguales "MLopez23" y "mlopez23").
 */
function usuarioPorNombre(string $nombre): ?array
{
    if ($nombre === '' || mb_strlen($nombre) > 15) {
        return null;
    }
    return consultarFila(
        'SELECT IdUsuario, NomUsuario, Clave, Estilo FROM Usuarios WHERE NomUsuario = BINARY ?',
        's',
        [$nombre]
    );
}

/** Nombre del usuario que ha iniciado sesión, o null si no hay nadie. */
function usuarioActual(): ?string
{
    return isset($_SESSION['idUsuario']) ? ($_SESSION['usuario'] ?? null) : null;
}

/** Identificador (IdUsuario) del usuario que ha iniciado sesión, o null si no hay nadie. */
function idUsuarioActual(): ?int
{
    return isset($_SESSION['idUsuario'], $_SESSION['usuario']) ? (int) $_SESSION['idUsuario'] : null;
}

function estaAutenticado(): bool
{
    return idUsuarioActual() !== null;
}

/**
 * Guarda en la sesión los datos del usuario que acaba de entrar.
 *   $fila  Fila de la tabla Usuarios (IdUsuario, NomUsuario, Estilo).
 *   $recordado  true si ha entrado gracias a la cookie de "Recordarme".
 *   $ultimaVisita  fecha (timestamp) de la última visita que se mostrará en el mensaje de bienvenida.
 *
 * Práctica 9: el estilo es el campo Estilo de la tabla Usuarios (identificador de la tabla Estilos).
 */
function iniciarSesionUsuario(array $fila, bool $recordado = false, ?int $ultimaVisita = null): void
{
    // Nuevo identificador de sesión al cambiar de privilegios: evita la fijación de sesión
    session_regenerate_id(true);
    $_SESSION['idUsuario'] = (int) $fila['IdUsuario'];
    $_SESSION['usuario'] = $fila['NomUsuario'];
    $_SESSION['estilo'] = (int) $fila['Estilo'];
    $_SESSION['recordado'] = $recordado;
    $_SESSION['ultimaVisita'] = $ultimaVisita;
}

/**
 * Protección de rutas privadas. Se llama al principio de cada página privada o restringida,
 * ANTES de generar ninguna salida. Si el usuario no está autenticado (ni recordado),
 * redirige a la página principal, que tiene el formulario de acceso.
 */
function requerirAcceso(): void
{
    $GLOBALS['paginaProtegida'] = true;   // inicio.php la usa para mostrar el mensaje de "usuario recordado"
    if (estaAutenticado()) {
        return;
    }
    // Se recuerda la página pedida para volver a ella después de iniciar sesión
    $destino = basename($_SERVER['PHP_SELF']);
    if ($_SERVER['REQUEST_METHOD'] === 'GET' && !empty($_SERVER['QUERY_STRING'])) {
        $destino .= '?' . $_SERVER['QUERY_STRING'];
    }
    $_SESSION['destino'] = $destino;
    guardarFlash('aviso', 'Tienes que iniciar sesión para ver esa página.');
    redirigir('index.php');
}

/** Página a la que hay que ir después de iniciar sesión (solo páginas .php de este sitio). */
function destinoTrasLogin(): string
{
    $destino = $_SESSION['destino'] ?? '';
    unset($_SESSION['destino']);
    return preg_match('/^[a-z0-9-]+\.php(\?[^\r\n]*)?$/i', $destino) ? $destino : 'menu-usuario.php';
}

/**
 * Cierra la sesión (opción "Salir"): borra los datos de "Recordarme", la cookie de los últimos
 * anuncios visitados y la sesión completa.
 */
function cerrarSesion(): void
{
    olvidarUsuario();
    borrarCookie(COOKIE_ULTIMOS);

    $_SESSION = [];                                  // 1. borra todas las variables de sesión
    if (isset($_COOKIE[session_name()])) {           // 2. borra la cookie con el identificador
        setcookie(session_name(), '', opcionesCookie(time() - 42000));
    }
    session_destroy();                               // 3. destruye la sesión en el servidor
}

// ---------- Práctica 10: protección CSRF ----------
// Las operaciones que modifican datos (insertar, modificar, borrar) se hacen con POST y llevan un token
// secreto guardado en la sesión. Así otra web no puede enviar el formulario en nombre del usuario
// (Cross-Site Request Forgery) aprovechando que tiene la sesión abierta.

function tokenCSRF(): string
{
    if (empty($_SESSION['csrf']) || !is_string($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

/** Campo oculto con el token, para poner dentro de cada <form method="post"> de la parte privada. */
function campoCSRF(): string
{
    return '<input type="hidden" name="csrf" value="' . tokenCSRF() . '">';
}

/** Comprueba el token recibido. Si no coincide, no se hace nada y se vuelve a $pagina con un aviso. */
function comprobarCSRF(string $pagina = 'menu-usuario.php'): void
{
    $recibido = $_POST['csrf'] ?? '';
    if (!is_string($recibido) || empty($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], $recibido)) {
        guardarFlash('aviso', 'No se ha podido completar la operación porque la página había caducado. Vuelve a intentarlo.');
        redirigir($pagina);
    }
}

/** Comprueba la contraseña actual del usuario de la sesión (para confirmar operaciones delicadas). */
function claveActualCorrecta(string $clave): bool
{
    $hash = consultarValor('SELECT Clave FROM Usuarios WHERE IdUsuario = ?', 'i', [idUsuarioActual()]);
    return $clave !== '' && is_string($hash) && password_verify($clave, $hash);
}

// ---------- 5. "Recordarme en este equipo" ----------
// La cookie solo guarda un token aleatorio de 64 caracteres. En el servidor (datos/privado/) se guarda
// el HASH del token junto con el usuario, la fecha de caducidad y la fecha de la última visita.
// Si alguien roba el fichero del servidor, no puede reconstruir el token de la cookie.

function leerTokens(): array
{
    if (!is_file(FICHERO_TOKENS)) {
        return [];
    }
    $tokens = json_decode((string) file_get_contents(FICHERO_TOKENS), true);
    return is_array($tokens) ? $tokens : [];
}

function guardarTokens(array $tokens): void
{
    // Se eliminan los tokens caducados para que el fichero no crezca sin límite
    $ahora = time();
    $tokens = array_filter($tokens, fn($t) => ($t['caduca'] ?? 0) > $ahora);
    if (!is_dir(dirname(FICHERO_TOKENS))) {
        mkdir(dirname(FICHERO_TOKENS), 0700, true);
    }
    file_put_contents(FICHERO_TOKENS, json_encode($tokens, JSON_PRETTY_PRINT), LOCK_EX);
}

/** Crea el token, lo guarda en el servidor y envía la cookie (caduca a los 90 días). */
function recordarUsuario(string $usuario): void
{
    olvidarUsuario(); // en un equipo solo se recuerda a un usuario: el último que marcó la opción

    $token = bin2hex(random_bytes(32));
    $caduca = time() + DURACION_RECORDAR;

    $tokens = leerTokens();
    $tokens[hash('sha256', $token)] = [
        'usuario' => $usuario,
        'caduca' => $caduca,
        'ultimaVisita' => time(), // si no se ha usado nunca la cookie, la última visita es este inicio de sesión
    ];
    guardarTokens($tokens);
    guardarCookie(COOKIE_RECORDAR, $token, $caduca);
}

/** Borra el token del servidor y la cookie del navegador. */
function olvidarUsuario(): void
{
    $token = $_COOKIE[COOKIE_RECORDAR] ?? null;
    if (is_string($token) && $token !== '') {
        $tokens = leerTokens();
        unset($tokens[hash('sha256', $token)]);
        guardarTokens($tokens);
    }
    if (isset($_COOKIE[COOKIE_RECORDAR])) {
        borrarCookie(COOKIE_RECORDAR);
    }
}

/**
 * Práctica 10: invalida TODOS los tokens de "Recordarme" de un usuario (en todos los equipos) y borra
 * la cookie de este navegador. Se usa al cambiar el nombre de usuario o la contraseña y al darse de baja:
 * los equipos recordados tendrán que volver a pedir las credenciales nuevas.
 */
function olvidarTodosLosEquipos(string $usuario): void
{
    $tokens = array_filter(leerTokens(), fn($t) => ($t['usuario'] ?? null) !== $usuario);
    guardarTokens($tokens);
    if (isset($_COOKIE[COOKIE_RECORDAR])) {
        borrarCookie(COOKIE_RECORDAR);
    }
}

/**
 * Si no hay sesión pero el navegador tiene una cookie de "Recordarme" válida, se inicia la sesión
 * automáticamente (como si el usuario nunca hubiese cerrado el navegador).
 * Devuelve true si el acceso automático se ha producido en esta petición.
 *
 * La cookie NO se renueva (no hay expiración deslizante): a los 90 días desaparece y el usuario
 * tiene que volver a identificarse. Lo único que se actualiza es la fecha de la última visita.
 */
function accesoRecordado(): bool
{
    if (estaAutenticado()) {
        return false;
    }
    $token = $_COOKIE[COOKIE_RECORDAR] ?? null;
    if (!is_string($token) || !preg_match('/^[0-9a-f]{64}$/', $token)) {
        if ($token !== null) {
            borrarCookie(COOKIE_RECORDAR); // cookie manipulada
        }
        return false;
    }

    $tokens = leerTokens();
    $clave = hash('sha256', $token);
    $datos = $tokens[$clave] ?? null;

    $fila = ($datos !== null && $datos['caduca'] > time()) ? usuarioPorNombre((string) $datos['usuario']) : null;
    if ($fila === null) {
        olvidarUsuario(); // token desconocido, caducado o de un usuario que ya no existe en la base de datos
        return false;
    }

    // Última visita: la última vez que se usaron los datos de "Recordarme" (o el inicio de sesión original)
    iniciarSesionUsuario($fila, true, $datos['ultimaVisita']);

    $tokens[$clave]['ultimaVisita'] = time();
    guardarTokens($tokens);
    return true;
}

// ---------- 6. Saludo y estilo ----------

/** Saludo según la franja horaria (hora del servidor, zona Europe/Madrid). */
function saludo(string $usuario, ?int $hora = null): string
{
    $hora ??= (int) date('G');
    if ($hora >= 6 && $hora < 12) {
        $texto = 'Buenos días';
    } elseif ($hora >= 12 && $hora < 16) {
        $texto = 'Hola';
    } elseif ($hora >= 16 && $hora < 20) {
        $texto = 'Buenas tardes';
    } else {
        $texto = 'Buenas noches';
    }
    return "$texto, $usuario";
}

/** Texto "el 01/01/26 a las 10:00" para la última visita. */
function textoUltimaVisita(int $momento): string
{
    return 'el ' . date('d/m/y', $momento) . ' a las ' . date('H:i', $momento);
}

/**
 * PRÁCTICA 9: los estilos están en la tabla Estilos.
 * Devuelve IdEstilo => ['nombre', 'descripcion', 'hojas'], donde 'hojas' son las hojas de estilo que lo
 * forman: siempre css/estilos.css más la hoja del campo Fichero (si tiene).
 */
function estilos(): array
{
    static $estilos = null;
    if ($estilos === null) {
        $estilos = [];
        foreach (consultar('SELECT IdEstilo, Nombre, Descripcion, Fichero FROM Estilos ORDER BY IdEstilo') as $f) {
            $hojas = ['css/estilos.css'];
            // Solo se acepta un nombre de fichero .css sencillo (sin rutas): css/<fichero>
            if ($f['Fichero'] !== null && preg_match('/^[a-z0-9-]+\.css$/i', $f['Fichero'])) {
                $hojas[] = 'css/' . $f['Fichero'];
            }
            $estilos[(int) $f['IdEstilo']] = [
                'nombre' => $f['Nombre'],
                'descripcion' => $f['Descripcion'],
                'hojas' => $hojas,
            ];
        }
    }
    return $estilos;
}

/** Estilo que hay que aplicar (IdEstilo): el del usuario (guardado en la sesión) o el de por defecto. */
function estiloActual(): int
{
    $estilos = estilos();
    $estilo = $_SESSION['estilo'] ?? null;
    if (is_int($estilo) && isset($estilos[$estilo])) {
        return $estilo;
    }
    $porDefecto = (int) opcionSitio('EstiloPorDefecto', 1);
    return isset($estilos[$porDefecto]) ? $porDefecto : (int) array_key_first($estilos);
}

/** Nombre del estilo actual (por ejemplo "Modo noche"). */
function nombreEstiloActual(): string
{
    return estilos()[estiloActual()]['nombre'] ?? '';
}

// Acceso automático con "Recordarme" en cualquier página (antes de generar la salida)
$accesoRecordadoAhora = accesoRecordado();
