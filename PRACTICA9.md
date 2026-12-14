# Práctica 9 — PHP 3: MySQL/MariaDB y acceso a una base de datos

Este documento explica **dónde está** y **cómo funciona** cada cosa que pide el enunciado de la práctica 9.

---

## 1. Cómo ponerlo en marcha

1. Arranca **Apache** y **MySQL** desde `xampp-control.exe`.
2. Crea la base de datos importando **`sql/pibd.sql`**:
   - **phpMyAdmin** (`http://localhost/phpmyadmin`) → pestaña **Importar** → elegir `sql/pibd.sql` → **Importar**, o
   - desde la consola: `C:\xampp\mysql\bin\mysql -u root < C:\xampp\htdocs\daw\sql\pibd.sql`
   El script crea `pibd` si no existe, borra y vuelve a crear sus 10 tablas con los datos de prueba y crea
   (o vuelve a crear) el usuario `wwwdata`. Se puede importar todas las veces que haga falta, con `pibd`
   seleccionada o sin seleccionar. Los avisos *Note #1007* y *Note #1051* son normales (la base de datos
   ya existía / las tablas todavía no existían).
3. Abre **`http://localhost/daw/`**.

**Usuarios para probar** (las contraseñas son las de la práctica 8):

| Usuario      | Contraseña   | Estilo (`Usuarios.Estilo`)     | Anuncios |
|--------------|--------------|--------------------------------|----------|
| `mlopez23`   | `Casa_2026`  | Estilo principal               | 2, 5, 9  |
| `paquito123` | `Piso_1234`  | Modo noche                     | 1, 7, 10 |
| `jgarcia10`  | `Garaje_99`  | Alto contraste                 | 3, 6, 11 |
| `amartinez`  | `Atico_2026` | Letra grande                   | 4, 8     |
| `lrodriguez` | `Lonja_2026` | Alto contraste y letra grande  | 12       |

---

## 2. Ficheros nuevos y modificados

```
daw/
├── sql/pibd.sql                 NUEVO: crea la BD, las tablas, los datos de prueba y el usuario wwwdata
├── config/
│   ├── config.ini               NUEVO: datos de conexión y otras opciones (parse_ini_file)
│   └── .htaccess                NUEVO: el fichero de configuración no se puede abrir desde el navegador
├── includes/
│   ├── bd.php                   NUEVO: conexión mysqli, consultas preparadas y manejo de errores
│   ├── mensajes.php             NUEVO: consultas y tabla de mensajes (Mis mensajes y Mensajes del anuncio)
│   ├── fotos-anuncio.php        NUEVO: código común de las dos páginas "Ver fotos"
│   ├── formulario-usuario.php   NUEVO: formulario común de Registro y Mis datos
│   ├── anuncios.php             todas las consultas de anuncios, búsqueda y búsqueda rápida
│   ├── listas.php               países y tipos desde las tablas maestras + campos compartidos
│   ├── sesion.php               usuarios y estilos desde la BD; IdUsuario en la sesión
│   ├── registro-validacion.php  comprueba país y nombre de usuario repetido con la BD
│   ├── cabecera.php, funciones.php, ultimos-visitados.php, busqueda-rapida.php
├── perfil-usuario.php           NUEVO: perfil público (pública restringida)
├── ver-fotos.php                NUEVO: fotos de un anuncio (pública restringida)
├── ver-fotos-privada.php        NUEVO: fotos de un anuncio propio (privada)
├── mensajes-anuncio.php         NUEVO: mensajes recibidos en un anuncio propio (privada)
├── mis-datos.php                NUEVO: datos del usuario en el formulario de registro (privada)
├── configurar.php               NUEVO: listado de estilos (privada)
├── css/contraste-letra-grande.css NUEVO: hoja del estilo combinado (importa las dos)
├── img/sin-foto.svg, img/usuarios/*.svg  NUEVO: imagen por defecto y fotos de los usuarios
└── (páginas modificadas, ver apartado 6)
```

`datos/anuncios.php`, `datos/ultimos-anuncios.php` y `datos/usuarios.php` **ya no se usan**: sus datos están
ahora en la base de datos. `datos/privado/` se sigue usando para los tokens de «Recordarme».

---

## 3. La base de datos `pibd`

**Dónde:** `sql/pibd.sql`

- Juego de caracteres **`utf8mb4`** y cotejamiento **`utf8mb4_unicode_ci`** en la base de datos, las páginas
  (`<meta charset="utf-8">`) y la conexión (`set_charset('utf8mb4')`): todo usa el mismo (apartado 4.5).
- Motor **InnoDB** en todas las tablas, para que funcionen las **claves ajenas**.
- Las 10 tablas del enunciado, con los nombres de columna del enunciado.

**Decisiones sobre los tipos de datos** (las preguntas «piénsalo» del enunciado):

| Campo | Tipo | Por qué |
|---|---|---|
| `Usuarios.Clave` | `VARCHAR(255)` | No se guarda la contraseña sino su **hash** con `password_hash()` (bcrypt, 60 caracteres que pueden crecer si PHP cambia de algoritmo). 15 caracteres no bastan. Se comprueba con `password_verify()`. MD5 o base64 no son seguros. |
| `Anuncios.Precio`, `Solicitudes.Coste` | `DECIMAL(12,2)` / `DECIMAL(10,2)` | Son **dinero**: `FLOAT`/`DOUBLE` no representan exactamente los céntimos. `DECIMAL` es exacto. |
| `Alternativo` (Anuncios y Fotos) | `VARCHAR(255)` + `CHECK (CHAR_LENGTH(Alternativo) BETWEEN 10 AND 255)` | Mínimo de 10 caracteres con una restricción `CHECK` (MariaDB ≥ 10.2.1). Se ha comprobado que rechaza `'corto'`. |
| `Usuarios.Sexo` | `SMALLINT` | 1 = Hombre, 2 = Mujer, 3 = Otro (`SEXOS` en `listas.php`). |
| `Usuarios.Email`, `Solicitudes.Email` | `VARCHAR(254)` | Longitud máxima de una dirección de correo (práctica 6). |
| `FRegistro` | `TIMESTAMP DEFAULT CURRENT_TIMESTAMP` | Se rellena solo al insertar. |
| `IColor`, `IPrecio` | `BOOLEAN` | MariaDB lo convierte en `TINYINT(1)`. |
| `Estilos.Fichero` | `VARCHAR(255) NULL` | Hoja que se añade a `css/estilos.css` (`NULL` = solo la principal). |
| Fotos | `VARCHAR` con el **nombre del fichero** | Las fotos se guardan como ficheros en `img/` y en la BD solo el nombre, sin la ruta (la ruta está en `config.ini`). Es la opción que recomiendan los profesores (apartado 4.4). |

**Claves ajenas:** si se borra un anuncio se borran sus fotos, mensajes y solicitudes (`ON DELETE CASCADE`);
si se borra un usuario, sus anuncios y mensajes. Los nombres de usuario son únicos (`UNIQUE`).

**Datos de prueba:** 5 usuarios, **12 anuncios** de los 5 tipos de vivienda, de venta y de alquiler, en
8 ciudades de 4 países, con fechas entre septiembre y noviembre de 2026; **24 fotos**; **14 mensajes
cruzados** entre los usuarios; 2 solicitudes. Las tablas maestras tienen los valores mínimos que pide el
enunciado (Venta/Alquiler; Obra nueva, Vivienda, Oficina, Local, Garaje; los tres tipos de mensaje).

**Usuario de la aplicación:** `wwwdata@localhost`, con contraseña, y **solo** `SELECT, INSERT, UPDATE, DELETE`
sobre `pibd.*`. Nunca se usa `root` desde PHP.

---

## 4. Fichero de configuración `config/config.ini`

```ini
[DB]
Server = "localhost"
User = "wwwdata"
Password = "Nexo_wwwdata_26"
Database = "pibd"
Charset = "utf8mb4"

[Sitio]
RutaFotos = "img/"
RutaFotosUsuarios = "img/usuarios/"
FotoPorDefecto = "img/sin-foto.svg"
UltimosAnuncios = 5
PaisPorDefecto = "España"
EstiloPorDefecto = 1
```

Se lee una sola vez por petición con `parse_ini_file(..., true)` en `config()` (`includes/bd.php`).
Si cambias la contraseña de `wwwdata`, cámbiala aquí y en el `ALTER USER` de `pibd.sql`.
`config/.htaccess` (`Require all denied`) impide descargarlo desde el navegador.

---

## 5. Acceso a la base de datos desde PHP (`includes/bd.php`)

Se usa **ext/mysqli con la interfaz orientada a objetos**, tal como se explica en el apartado 4.3.2:

- `bd()`: abre la conexión la primera vez (`new mysqli(...)`) y la reutiliza en el resto de la página.
  Llama a `mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT)` para que los errores lancen
  excepciones, y a `set_charset('utf8mb4')`.
- `consultar($sql, $tipos, $valores)`: **sentencia preparada** → `prepare()` → `bind_param($tipos, ...$valores)` →
  `execute()` → `get_result()->fetch_all(MYSQLI_ASSOC)`. Libera el resultado y cierra la sentencia (`finally`).
  También `consultarFila()` y `consultarValor()`.
- **Todos** los valores que vienen del usuario (ids de la URL, textos de búsqueda, nombre de usuario...)
  van en marcadores `?`: **no hay inyección de SQL**. Se ha probado buscando `' OR 1=1 --`.
- `escaparLike()`: escapa `%` y `_` en las búsquedas con `LIKE` (si no, buscar `%` lo encontraría todo).
- **Errores:** un manejador (`set_exception_handler`) guarda el detalle en el log de Apache con
  `error_log()` y muestra «No se ha podido acceder a la base de datos», con el código **503**, sin datos
  técnicos. Se ha probado poniendo una contraseña incorrecta en `config.ini`.
- Todo lo que se imprime sigue pasando por `e()` (`htmlspecialchars`), para evitar XSS.

---

## 6. Páginas modificadas

| Página | Qué hace ahora | Consulta |
|---|---|---|
| **Principal** (`index.php`, `index-autenticado.php`) | Últimos **5** anuncios: foto, título, fecha, ciudad, país y precio | `ultimosAnuncios()` → `ORDER BY a.FRegistro DESC LIMIT ?` (fecha de registro, no la de la foto) |
| **Registro** (`registro.php`) | Países desde `Paises`. Valida además que el usuario no exista y que el país sea válido | `paises()`, `usuarioPorNombre()` |
| **Búsqueda** (`busqueda.php`) | Tipo de anuncio, tipo de vivienda y país desde la BD | `campoTipoAnuncio()`, `campoTipoVivienda()`, `selectPais()` |
| **Resultado de búsqueda** | Búsqueda real en `Anuncios` (ver apartado 7) | `buscarAnuncios()` |
| **Detalle anuncio** | Toda la información: tipos, foto principal grande, título, texto, fecha, ciudad, país, precio, características, miniaturas y anunciante (enlace a su perfil). Si el id no existe → 404 | `obtenerAnuncio()` + `fichaAnuncio()` |
| **Enviar mensaje** | Tipos desde `TiposMensajes`. Comprueba que el anuncio existe y que no es tuyo | `tiposMensaje()` |
| **Control de acceso** | Comprueba el usuario en `Usuarios` con `password_verify()`; redirige al menú o a `index.php` con el error | `usuarioPorNombre()` (con `BINARY`: distingue mayúsculas) |
| **Solicitar folleto** | Todos los anuncios del usuario; países desde la BD | `anunciosDelUsuario()` |
| **Mis mensajes** | Mensajes **enviados** y **recibidos**, con el número total de cada grupo | `mensajesEnviados()`, `mensajesRecibidos()` |
| **Mis anuncios** | Todos los anuncios del usuario y su **número total**, con enlaces a Ver, Fotos, Mensajes y Añadir foto | `anunciosDelUsuario()` |
| **Ver anuncio** | Igual que Detalle (**mismo código**, `fichaAnuncio()`), solo si el anuncio es del usuario | `anuncioDelUsuario()` |
| **Crear anuncio** | Tipos y países desde la BD (**mismos campos** que la búsqueda, en `listas.php`) | idem búsqueda |
| **Añadir foto** | Solo los anuncios del usuario | `opcionesAnuncios()` |
| Panel **Últimos visitados** | Los datos se leen de la BD a partir de los ids de la cookie (una consulta con `IN (?,?,?)`) | `anunciosPorIds()` |

---

## 7. Búsquedas

**Dónde:** `buscarAnuncios()` e `interpretarBusquedaRapida()` en `includes/anuncios.php`; `resultado-busqueda.php`.

**Búsqueda rápida** (cuadro de texto de la portada, parámetro `q`). Los términos van en este orden y cada uno
es opcional: **[tipo de vivienda] [tipo de anuncio] [ciudad]**. Se ignoran «un», «una», «en» y «de».
Los tipos se reconocen comparando con las tablas maestras (sin tildes ni mayúsculas, y admitiendo el plural);
lo que queda es la ciudad.

| Texto | Se interpreta como | Resultado con los datos de prueba |
|---|---|---|
| `oficina` | vivienda = Oficina | Oficina con vistas al río |
| `garaje alquiler` | Garaje + Alquiler | Plaza de garaje junto a la playa |
| `local alquiler alicante` | Local + Alquiler + Alicante | Local comercial en la Rambla |
| `Una vivienda en alquiler` | Vivienda + Alquiler | Ático (Barcelona) y Apartamento (Roma) |
| `Local de alquiler en Alicante` | Local + Alquiler + Alicante | Local comercial en la Rambla |
| `obra nueva valencia` | Obra nueva (dos palabras) + Valencia | Pisos de obra nueva |
| `garajes en venta en madrid` | Garaje + Venta + Madrid | Garaje doble en Chamberí |
| `ALICANTE` / `paris` | ciudad | 3 anuncios de Alicante / el local de París |

**Formulario de búsqueda:** tipo de anuncio, tipo de vivienda, ciudad, país, precio desde/hasta y fecha de
publicación desde/hasta. La consulta se construye añadiendo una condición `AND ... ?` por cada criterio rellenado.

**No distingue mayúsculas, minúsculas ni tildes** gracias a `utf8mb4_unicode_ci` («alicante» = «ALICANTE»,
«paris» = «París»). La ciudad se busca con `LIKE '%palabra1%palabra2%'`.

**Validación de los datos** (la práctica no puede fallar por datos erróneos): un id que no existe en la
tabla maestra, un precio que no es un número, una fecha imposible (`2026-02-31`) o un parámetro enviado como
array se **ignoran** y se avisa al usuario. Si el precio o la fecha mínimos son mayores que los máximos, se
intercambian.

---

## 8. Páginas nuevas

| Página | Zona | Contenido |
|---|---|---|
| `perfil-usuario.php?id=N` | pública restringida | Nombre, foto y fecha de incorporación (`FRegistro`) del usuario y listado simplificado de sus anuncios. No muestra datos privados. Se llega desde el anunciante del detalle, los mensajes y el menú («Mi perfil público»). |
| `ver-fotos.php?id=N` | pública restringida | Información básica del anuncio, **número total de fotos** y todas las fotos con su título. |
| `ver-fotos-privada.php?id=N` | privada | Lo mismo, solo para anuncios propios, con el enlace «Añadir una foto». Las dos comparten `includes/fotos-anuncio.php`. |
| `configurar.php` | privada | Listado de todos los estilos de la tabla `Estilos`, marcando el actual. Todavía no se puede cambiar. |
| `mis-datos.php` | privada | El **mismo formulario** que el registro (`includes/formulario-usuario.php`) rellenado con los datos de `Usuarios`. Guardar los cambios se hará en la próxima práctica. |
| `mensajes-anuncio.php?id=N` | privada | Mensajes recibidos en un anuncio propio, con su **número total** e información básica del anuncio. |

Todas usan `requerirAcceso()` (práctica 8). Las privadas comprueban además que el anuncio sea del usuario
(`anuncioDelUsuario()`): si no, «Anuncio no encontrado» con un 404.

---

## 9. Estilo del usuario

Ya no se guarda en `datos/usuarios.php`: es el campo **`Usuarios.Estilo`** (clave ajena a `Estilos`).

1. Al iniciar sesión (o con «Recordarme»), `iniciarSesionUsuario()` guarda en la sesión `idUsuario`,
   `usuario` y `estilo` (el `IdEstilo`).
2. `estilos()` (`sesion.php`) lee la tabla `Estilos`; `cabecera.php` genera los `<link>`: el del usuario como
   `stylesheet` y los demás como `alternate stylesheet`.
3. Sin sesión se usa `EstiloPorDefecto` de `config.ini`.

---

## 10. Cómo comprobar cada punto

| Qué probar | Qué hacer | Resultado esperado |
|---|---|---|
| Portada | Abrir `index.php` | Los 5 anuncios más recientes: París, Madrid (garaje), Roma, Valencia (obra nueva), Lisboa |
| Login con BD | `mlopez23` / `Casa_2026` | Menú de usuario. Con `MLOPEZ23` o una clave mala: error |
| Búsqueda rápida | Ver la tabla del apartado 7 | Los resultados indicados |
| Búsqueda avanzada | Alquiler + España + hasta 1000 € | Plaza de garaje y local de Alicante |
| Datos erróneos | `resultado-busqueda.php?tipo-anuncio=abc&precio-desde=mil&fecha-desde=2026-02-31` | Avisos y se ignoran esos criterios; no hay errores de PHP |
| Inyección SQL | Buscar `' OR 1=1 --` | 0 resultados, sin error |
| Ver anuncio ajeno | Como `mlopez23`, `ver-anuncio.php?id=1` | Anuncio no encontrado (es de `paquito123`) |
| Mis mensajes | Como `mlopez23` | 4 enviados y 5 recibidos |
| Mensajes del anuncio | `mensajes-anuncio.php?id=2` | 3 mensajes |
| Estilo | Entrar como `paquito123` | Modo noche en todo el sitio |
| Configurar | `configurar.php` | 5 estilos, el actual marcado |
| BD caída | Parar MySQL en XAMPP y recargar | «No se ha podido acceder a la base de datos» (503) |

Todas estas pruebas se han ejecutado con MariaDB 10.11 y el servidor de PHP 8.3 (`php -S`) con `curl`.

---

## 11. Limitaciones y siguientes prácticas

- Los formularios **todavía no insertan ni modifican** datos (registro, crear anuncio, añadir foto, enviar
  mensaje, solicitar folleto, mis datos): los `INSERT`/`UPDATE` son de la próxima práctica. Las páginas de
  respuesta ya validan los datos contra la base de datos.
- Los tokens de «Recordarme» siguen en `datos/privado/tokens-recordar.json`. Se podrían pasar a una tabla.
- Los listados no están paginados (no se pide); con más datos convendría añadir `LIMIT ? OFFSET ?`.

---

## 12. Publicación en un alojamiento web (InfinityFree u otro)

En un alojamiento compartido no se pueden crear bases de datos ni usuarios con SQL: se crean desde el panel.

1. **Base de datos:** en el panel → *MySQL Databases* → crear una (por ejemplo `pibd`; el hosting le pone un
   prefijo: `if0_12345678_pibd`). Anota el **servidor** (`sqlXXX.infinityfree.com`), el **nombre de la base de
   datos**, el **usuario** (`if0_12345678`) y la **contraseña** (la de la cuenta de hosting, en *Account details*).
2. **Tablas y datos:** abre **phpMyAdmin** de esa base de datos → *Importar* → **`sql/pibd-hosting.sql`**
   (es `pibd.sql` sin `CREATE DATABASE`, `USE`, `CREATE USER` ni `GRANT`).
3. **Ficheros:** sube el **contenido** de la carpeta `daw` a la carpeta **`htdocs`** del hosting, con el
   administrador de archivos web (*Online File Manager*) o con un cliente FTP como FileZilla (los datos de FTP
   están en el panel). No hace falta subir `Practica8.zip`, `PRACTICA*.md` ni `sql/`.
4. **`config/config.ini` en el servidor:** cambia la sección `[DB]` por los datos del paso 1 (no hay que tocar
   ningún `.php`). En tu equipo se queda la versión de XAMPP.
5. **Permisos:** `datos/privado/` tiene que poder escribirse (para «Recordarme»). Normalmente ya se puede.
6. **Comprobar:** abre `https://tu-subdominio.infinityfreeapp.com/` y prueba a entrar con `mlopez23` / `Casa_2026`.

Diferencias con XAMPP que ya están resueltas en el código:
- **HTTPS:** `redirigir()` usa `protocolo()`, así que redirige a `https://` si la web va por HTTPS, y las cookies
  se marcan como `secure`.
- **Mayúsculas en los nombres:** en Linux, `Anuncios` y `anuncios` son tablas distintas y `Logo.png` y `logo.png`
  ficheros distintos. El código usa siempre el mismo nombre que el script SQL y que los ficheros.
- `config/.htaccess` y `datos/.htaccess` impiden descargar la configuración y los datos desde el navegador.
