<?php
/*
 * PRÁCTICA 10 - Funciones de FILTRADO de los datos recibidos en el servidor.
 *
 * Se comparten entre todos los formularios: registro y "Mis datos" (validacion-usuario.php),
 * crear y modificar anuncio (validacion-anuncio.php), añadir foto, solicitar folleto, enviar mensaje...
 *
 * Como pide el enunciado, combinan los tres métodos de validación de PHP:
 *   · EXPRESIONES REGULARES (preg_match): nombre de usuario, contraseña, partes del email, teléfono, color.
 *   · FUNCIONES DE FILTRADO (filter_var): números enteros y reales con FILTER_VALIDATE_INT y
 *     FILTER_VALIDATE_FLOAT y sus opciones min_range / max_range.
 *   · VALIDACIÓN PROGRAMADA: estructura del email (longitudes, puntos, guiones), fechas con checkdate()
 *     y la mayoría de edad, textos redundantes en el texto alternativo...
 *
 * Todas devuelven null si el dato es correcto o el MENSAJE DE ERROR si no lo es, salvo las de números
 * y fechas, que devuelven [valor, error].
 */
require_once __DIR__ . '/listas.php';      // idDeLista()
require_once __DIR__ . '/anuncios.php';    // normalizarTexto()

// ---------- Textos ----------

/**
 * Texto obligatorio u opcional con una longitud máxima (en caracteres, no en bytes: mb_strlen).
 * $nombre lleva el artículo, en minúsculas: "el título", "la ciudad"...
 */
function errorTexto(string $valor, string $nombre, int $maximo, bool $obligatorio = true, int $minimo = 0): ?string
{
    $longitud = mb_strlen($valor, 'UTF-8');
    if ($valor === '') {
        return $obligatorio ? "Debes escribir $nombre." : null;
    }
    if ($longitud < $minimo) {
        return ucfirst($nombre) . " debe tener al menos $minimo caracteres (tiene $longitud).";
    }
    if ($longitud > $maximo) {
        return ucfirst($nombre) . " no puede tener más de $maximo caracteres (tiene $longitud).";
    }
    return null;
}

// ---------- Usuario y contraseña (expresiones regulares) ----------

/** Nombre de usuario: letras del alfabeto inglés y números, sin empezar por número, de 3 a 15. */
function errorNombreUsuario(string $usuario): ?string
{
    if ($usuario === '') {
        return 'Debes escribir un nombre de usuario.';
    }
    if (!preg_match('/^[A-Za-z][A-Za-z0-9]{2,14}$/', $usuario)) {
        if (strlen($usuario) < 3 || strlen($usuario) > 15) {
            return 'El nombre de usuario debe tener entre 3 y 15 caracteres.';
        }
        if (preg_match('/^[0-9]/', $usuario)) {
            return 'El nombre de usuario no puede empezar por un número.';
        }
        return 'El nombre de usuario solo puede tener letras del alfabeto inglés (sin ñ ni tildes) y números.';
    }
    return null;
}

/**
 * Contraseña: letras del alfabeto inglés, números, guion y guion bajo; de 6 a 15; al menos una
 * mayúscula, una minúscula y un número. Devuelve TODOS los problemas en un solo mensaje.
 */
function errorClave(string $clave): ?string
{
    if ($clave === '') {
        return 'Debes escribir una contraseña.';
    }
    $problemas = [];
    if (!preg_match('/^[A-Za-z0-9_-]+$/', $clave)) {
        $problemas[] = 'solo puede tener letras del alfabeto inglés, números, guion (-) y guion bajo (_)';
    }
    if (strlen($clave) < 6 || strlen($clave) > 15) {
        $problemas[] = 'debe tener entre 6 y 15 caracteres';
    }
    if (!preg_match('/[A-Z]/', $clave)) {
        $problemas[] = 'necesita al menos una letra mayúscula';
    }
    if (!preg_match('/[a-z]/', $clave)) {
        $problemas[] = 'necesita al menos una letra minúscula';
    }
    if (!preg_match('/[0-9]/', $clave)) {
        $problemas[] = 'necesita al menos un número';
    }
    return $problemas ? 'La contraseña ' . implode(', ', $problemas) . '.' : null;
}

// ---------- Email (validación programada + expresiones regulares) ----------

/**
 * Dirección de email según la simplificación del estándar del enunciado:
 *   parte-local@dominio · total ≤ 254 · parte-local de 1 a 64 · dominio de 1 a 255
 *   parte-local: letras inglesas, dígitos, !#$%&'*+-/=?^_`{|}~ y puntos (no al principio ni al final ni dos seguidos)
 *   dominio: subdominios de 1 a 63 caracteres separados por puntos; cada subdominio: letras, dígitos y
 *            guiones (no al principio ni al final).
 * No se usa FILTER_VALIDATE_EMAIL porque no sigue exactamente estas reglas (por ejemplo, rechaza
 * "usuario@localhost", que según el enunciado es válido).
 */
function errorEmail(string $email): ?string
{
    if ($email === '') {
        return 'Debes escribir una dirección de email.';
    }
    if (strlen($email) > 254) {
        return 'La dirección de email no puede tener más de 254 caracteres.';
    }
    if (substr_count($email, '@') !== 1) {
        return 'La dirección de email debe tener exactamente una @ (formato parte-local@dominio).';
    }
    [$local, $dominio] = explode('@', $email);

    if ($local === '' || strlen($local) > 64) {
        return 'La parte anterior a la @ debe tener entre 1 y 64 caracteres.';
    }
    if (!preg_match('/^[A-Za-z0-9!#$%&\'*+\/=?^_`{|}~.-]+$/', $local)) {
        return 'La parte anterior a la @ tiene caracteres no permitidos.';
    }
    if ($local[0] === '.' || substr($local, -1) === '.' || str_contains($local, '..')) {
        return 'La parte anterior a la @ no puede empezar ni acabar por punto ni tener dos puntos seguidos.';
    }

    if ($dominio === '' || strlen($dominio) > 255) {
        return 'El dominio (la parte después de la @) debe tener entre 1 y 255 caracteres.';
    }
    foreach (explode('.', $dominio) as $subdominio) {
        if ($subdominio === '' || strlen($subdominio) > 63) {
            return 'Cada parte del dominio separada por puntos debe tener entre 1 y 63 caracteres.';
        }
        if (!preg_match('/^[A-Za-z0-9-]+$/', $subdominio)) {
            return 'El dominio solo puede tener letras del alfabeto inglés, números, guiones y puntos.';
        }
        if ($subdominio[0] === '-' || substr($subdominio, -1) === '-') {
            return 'Las partes del dominio no pueden empezar ni acabar por guion.';
        }
    }
    return null;
}

// ---------- Fechas (validación programada) ----------

/**
 * Fecha de nacimiento en formato dd/mm/aaaa (también admite d/m/aaaa y guiones).
 * Comprueba con checkdate() que existe y que la persona tiene al menos 18 años cumplidos HOY
 * (quien cumple 18 años el mismo día en que se registra, puede registrarse).
 * Devuelve [fecha 'aaaa-mm-dd' o null, mensaje de error o null].
 */
function validarFechaNacimiento(string $texto): array
{
    if ($texto === '') {
        return [null, 'Debes escribir tu fecha de nacimiento.'];
    }
    if (!preg_match('/^(\d{1,2})[\/-](\d{1,2})[\/-](\d{4})$/', $texto, $m)) {
        return [null, 'La fecha de nacimiento debe tener el formato dd/mm/aaaa.'];
    }
    [, $dia, $mes, $anyo] = array_map('intval', $m);
    if (!checkdate($mes, $dia, $anyo)) {
        return [null, 'La fecha de nacimiento no existe.'];
    }
    $nacimiento = new DateTimeImmutable(sprintf('%04d-%02d-%02d', $anyo, $mes, $dia));
    $hoy = new DateTimeImmutable('today');
    if ($nacimiento > $hoy) {
        return [null, 'La fecha de nacimiento no puede ser posterior a hoy.'];
    }
    if ($anyo < 1900) {
        return [null, 'La fecha de nacimiento no es válida.'];
    }
    // Día en que cumple (o cumplió) 18 años: tiene que ser hoy o antes
    if ($nacimiento->modify('+18 years') > $hoy) {
        return [null, 'Debes tener al menos 18 años para registrarte.'];
    }
    return [$nacimiento->format('Y-m-d'), null];
}

/** Fecha opcional 'aaaa-mm-dd' (la que envía <input type="date">). [fecha o null, error o null]. */
function validarFechaOpcional(string $texto, string $nombre): array
{
    if ($texto === '') {
        return [null, null];
    }
    $d = DateTime::createFromFormat('!Y-m-d', $texto);
    if (!$d || $d->format('Y-m-d') !== $texto) {
        return [null, "$nombre no es una fecha válida (aaaa-mm-dd)."];
    }
    return [$texto, null];
}

// ---------- Números (funciones de filtrado) ----------

/**
 * Número entero con FILTER_VALIDATE_INT y un intervalo. [entero o null, error o null].
 * Si es opcional y está vacío, devuelve [null, null].
 */
function validarEntero(string $texto, string $nombre, int $min, int $max, bool $obligatorio = false): array
{
    if ($texto === '') {
        return [null, $obligatorio ? 'Debes indicar ' . lcfirst($nombre) . '.' : null];
    }
    $valor = filter_var($texto, FILTER_VALIDATE_INT, ['options' => ['min_range' => $min, 'max_range' => $max]]);
    if ($valor === false) {
        return [null, "$nombre debe ser un número entero entre $min y $max."];
    }
    return [$valor, null];
}

/**
 * Número real con FILTER_VALIDATE_FLOAT y un intervalo. Admite la coma decimal española ("1350,50")
 * y como mucho 2 decimales (se guarda en DECIMAL). [real o null, error o null].
 */
function validarReal(string $texto, string $nombre, float $min, float $max, bool $obligatorio = false): array
{
    if ($texto === '') {
        return [null, $obligatorio ? 'Debes indicar ' . lcfirst($nombre) . '.' : null];
    }
    $normalizado = str_replace(',', '.', $texto);
    $valor = filter_var($normalizado, FILTER_VALIDATE_FLOAT, ['options' => ['min_range' => $min, 'max_range' => $max]]);
    if ($valor === false || !is_finite($valor)) {
        return [null, "$nombre debe ser un número entre " . formatearNumero($min) . ' y ' . formatearNumero($max) . '.'];
    }
    if (preg_match('/\.\d{3,}$/', $normalizado)) {
        return [null, "$nombre no puede tener más de 2 decimales."];
    }
    return [$valor, null];
}

function formatearNumero(float $n): string
{
    return number_format($n, floor($n) == $n ? 0 : 2, ',', '.');
}

/** Identificador de una lista (tabla maestra): [id o null, error o null]. */
function validarDeLista(string $texto, array $lista, string $nombre, bool $obligatorio = true): array
{
    if ($texto === '') {
        return [null, $obligatorio ? "Debes elegir $nombre." : null];
    }
    $id = idDeLista($texto, $lista);
    return $id === null ? [null, ucfirst($nombre) . ' elegido no es válido.'] : [$id, null];
}

// ---------- Fotos ----------

/**
 * Texto alternativo de una foto: obligatorio, entre 10 y 255 caracteres y sin empezar por un texto
 * redundante ("foto", "imagen", "texto"...), porque el lector de pantalla ya anuncia que es una imagen.
 */
function errorAlternativo(string $alt): ?string
{
    if ($alt === '') {
        return 'El texto alternativo es obligatorio: describe lo que se ve en la foto.';
    }
    $error = errorTexto($alt, 'el texto alternativo', 255, true, 10);
    if ($error !== null) {
        return $error;
    }
    $inicio = normalizarTexto($alt);
    foreach (['foto', 'fotografia', 'imagen', 'texto', 'image', 'picture', 'photo', 'img'] as $redundante) {
        if (preg_match('/^' . $redundante . '\b/u', $inicio)) {
            return 'El texto alternativo no debe empezar por «' . $redundante . '»: el lector de pantalla ya dice que es una imagen. Describe directamente lo que se ve.';
        }
    }
    return null;
}

/**
 * Nombre del fichero de una foto subida (<input type="file">). En esta práctica el fichero NO se guarda:
 * solo se registra su nombre en la base de datos y el fichero se copia "a mano" a la carpeta img/.
 * Devuelve [nombre o null, error o null].
 */
function validarNombreFoto(string $campo, bool $obligatorio = true): array
{
    $f = $_FILES[$campo] ?? null;
    if (!is_array($f) || !is_string($f['name'] ?? null) || ($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE
        || $f['name'] === '') {
        return [null, $obligatorio ? 'Debes elegir el fichero de la foto.' : null];
    }
    $nombre = basename($f['name']);
    if (!preg_match('/^[\w.-]+\.(jpe?g|png|gif|webp|svg)$/i', $nombre)) {
        return [null, 'El nombre del fichero solo puede tener letras sin tildes, números, guiones, guiones bajos y puntos, y debe ser una imagen (.jpg, .png, .gif, .webp o .svg).'];
    }
    if (strlen($nombre) > 255) {
        return [null, 'El nombre del fichero es demasiado largo.'];
    }
    return [$nombre, null];
}

// ---------- Mostrar los errores en los formularios ----------

/** Lee los errores guardados como flashdata (solo se aceptan textos: campo => mensaje). */
function erroresDeFlash($flash): array
{
    $errores = [];
    foreach (is_array($flash) ? $flash : [] as $campo => $mensaje) {
        if (is_string($campo) && is_string($mensaje)) {
            $errores[$campo] = $mensaje;
        }
    }
    return $errores;
}

/** Atributos y mensaje de error de un campo, si tiene error. */
function claseError(array $errores, string $campo): string
{
    return isset($errores[$campo]) ? ' class="con-error"' : '';
}
function atributosError(array $errores, string $campo): string
{
    return isset($errores[$campo]) ? ' aria-invalid="true" aria-describedby="error-' . $campo . '"' : '';
}
function mensajeError(array $errores, string $campo): string
{
    return isset($errores[$campo])
        ? '<span class="mensaje-error" id="error-' . $campo . '">' . e($errores[$campo]) . '</span>'
        : '';
}
