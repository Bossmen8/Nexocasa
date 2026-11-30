<?php
/*
 * Listas de valores que se usan en varios formularios (valor que se envía => texto que se muestra).
 * Sirven para generar las listas desplegables y los botones de radio, para mostrar el texto
 * correspondiente a un valor recibido y para comprobar que un valor recibido es válido.
 *
 * PRÁCTICA 9: los países, los tipos de anuncio, los tipos de vivienda y los tipos de mensaje ya no
 * son constantes: se leen de las TABLAS MAESTRAS de la base de datos (Paises, TiposAnuncios,
 * TiposViviendas, TiposMensajes). El valor que se envía en los formularios es el identificador
 * (IdPais, IdTAnuncio...). Cada lista se consulta una sola vez por página (se guarda en una
 * variable estática).
 *
 * Además se incluyen aquí los campos de formulario que comparten varias páginas (tipo de anuncio,
 * tipo de vivienda y país): los usan busqueda.php, crear-anuncio.php, registro.php, mis-datos.php
 * y solicitar-folleto.php.
 */
require_once __DIR__ . '/funciones.php';

/** Ejecuta la consulta de una tabla maestra y devuelve id => nombre (con caché por página). */
function listaMaestra(string $sql): array
{
    static $cache = [];
    if (!isset($cache[$sql])) {
        $cache[$sql] = array_column(consultar($sql), 'nombre', 'id');
    }
    return $cache[$sql];
}

function paises(): array
{
    return listaMaestra('SELECT IdPais AS id, NomPais AS nombre FROM Paises ORDER BY NomPais');
}

function tiposAnuncio(): array
{
    return listaMaestra('SELECT IdTAnuncio AS id, NomTAnuncio AS nombre FROM TiposAnuncios ORDER BY NomTAnuncio');
}

function tiposVivienda(): array
{
    return listaMaestra('SELECT IdTVivienda AS id, NomTVivienda AS nombre FROM TiposViviendas ORDER BY NomTVivienda');
}

function tiposMensaje(): array
{
    return listaMaestra('SELECT IdTMensaje AS id, NomTMensaje AS nombre FROM TiposMensajes ORDER BY IdTMensaje');
}

/** Identificador del país que aparece seleccionado por defecto (config.ini → PaisPorDefecto). */
function idPaisPorDefecto(): string
{
    $id = array_search(opcionSitio('PaisPorDefecto', 'España'), paises(), true);
    return $id === false ? '' : (string) $id;
}

/**
 * Comprueba que un valor recibido es el identificador de un elemento de una lista.
 * Devuelve el identificador como entero o null si no es válido.
 */
function idDeLista(string $valor, array $lista): ?int
{
    $id = filter_var($valor, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    return ($id !== false && isset($lista[$id])) ? $id : null;
}

// ---------- Listas que no están en la base de datos ----------

// Sexo: en la tabla Usuarios se guarda como entero pequeño
const SEXOS = [
    1 => 'Hombre',
    2 => 'Mujer',
    3 => 'Otro',
];

const PROVINCIAS = [
    'alicante'  => 'Alicante',
    'barcelona' => 'Barcelona',
    'madrid'    => 'Madrid',
    'malaga'    => 'Málaga',
    'sevilla'   => 'Sevilla',
    'valencia'  => 'Valencia',
    'zaragoza'  => 'Zaragoza',
];

const MODOS_IMPRESION = [
    'color'        => 'Color',
    'blanco-negro' => 'Blanco y negro',
];

const SI_NO = [
    'si' => 'Sí',
    'no' => 'No',
];

// ---------- Campos de formulario compartidos ----------

/**
 * Grupo de radios "Tipo de anuncio".
 *   $obligatorio  true en "Crear anuncio" (añade el asterisco), false en la búsqueda.
 */
function campoTipoAnuncio(string $seleccionado = '', bool $obligatorio = false): string
{
    return "<fieldset>\n<legend>Tipo de anuncio" . ($obligatorio ? ' *' : '') . "</legend>\n"
        . radios('tipo-anuncio', tiposAnuncio(), $seleccionado)
        . "</fieldset>\n";
}

/** Lista desplegable "Tipo de vivienda". */
function campoTipoVivienda(string $seleccionado = '', bool $obligatorio = false): string
{
    $vacio = $obligatorio ? '(Elige un tipo)' : '(Cualquiera)';
    return "<p>\n<label for=\"tipo-vivienda\">Tipo de vivienda" . ($obligatorio ? ' *' : '') . "</label><br>\n"
        . '<select id="tipo-vivienda" name="tipo-vivienda"' . ($obligatorio ? ' required' : '') . ">\n"
        . opciones(tiposVivienda(), $seleccionado, $vacio)
        . "</select>\n</p>\n";
}

/**
 * Lista desplegable de países.
 *   $id / $nombre  Atributos id y name del <select> (en el folleto es "pais-envio").
 *   $textoVacio    Texto de la opción vacía ("(Cualquiera)" en la búsqueda) o null si no hay.
 */
function selectPais(string $id, string $nombre, string $seleccionado, ?string $textoVacio = null,
                    bool $obligatorio = false): string
{
    return '<select id="' . e($id) . '" name="' . e($nombre) . '"' . ($obligatorio ? ' required' : '') . ">\n"
        . opciones(paises(), $seleccionado, $textoVacio)
        . "</select>\n";
}
