# Prácticas optativas de PHP: tratamiento de imágenes (GD) y DOM

Las dos prácticas optativas están **separadas del resto** en la carpeta `optativas/`.
**No se ha modificado ningún fichero existente del sitio**: las páginas nuevas reutilizan el código de `includes/`
(sesión, base de datos, cabecera, menú, pie, estilos...) desde la subcarpeta. Los cambios que habría que hacer en
ficheros existentes para integrarlas en el sitio están en la sección [Cambios en ficheros existentes](#cambios-en-ficheros-existentes).

Entrada: **`optativas/index.php`** (enlaza todas las páginas).

---

## 1. Instalación

1. **Base de datos** (una sola vez): en phpMyAdmin, base de datos `pibd` → pestaña *SQL* → pegar
   `optativas/sql/migracion-optativas.sql` → *Continuar*. Añade la columna `Fotos.FRegistro` (fecha de subida),
   necesaria para el diagrama de barras. No borra nada. Hay que hacerlo con `root` (el usuario `wwwdata` no tiene
   permiso `ALTER`). Si no se ejecuta, la página principal lo avisa en lugar del diagrama.
2. **Extensión GD**: en XAMPP suele estar activada. Se comprueba con `phpinfo()` (apartado *gd*). Si no aparece,
   añadir `extension=gd` en `C:\xampp\php\php.ini` y reiniciar Apache.
3. **Permisos de escritura** (solo en el hosting; en XAMPP ya los hay): `img/` (fotos subidas) y
   `optativas/imagenes/cache/` (miniaturas).
4. **Límites de subida** (`php.ini`): `upload_max_filesize` (XAMPP: 40M), `post_max_size` (40M) y
   `max_file_uploads` (20). La página de subida muestra el límite real (el menor entre `php.ini` y la configuración).

## 2. Configuración: `optativas/config/optativas.ini`

| Sección | Parámetro | Valor | Para qué |
|---|---|---|---|
| `[Paginacion]` | **`ElementosPorPagina`** | `10` | **Único parámetro** que cambia el tamaño de la paginación de «Mis anuncios» y «Ver fotos» |
| `[Miniaturas]` | `Ancho`, `Alto`, `Calidad` | `240`, `180`, `82` | Tamaño máximo y calidad JPEG de las miniaturas |
| `[Subida]` | `MaxMB`, `MaxFotos`, `MaxLado` | `8`, `20`, `1600` | Límites de la subida masiva; las fotos más grandes se reducen |
| `[Subida]` | `AlternativoPorDefecto` | `Vista del inmueble del anuncio` | Texto alternativo del cargador sencillo |
| `[Grafico]` | `Dias` | `7` | Días del diagrama de barras (incluido hoy) |
| `[Canal]` | `Anuncios` | `5` | Anuncios del canal RSS/Atom |

`optativas/config/.htaccess` impide abrir el fichero desde el navegador (igual que `config/`).

---

## 3. Optativa PHP (tratamiento de imágenes)

| Requisito del enunciado | Página | Cómo se ha hecho |
|---|---|---|
| **Página principal**: diagrama de barras con las fotos subidas en los últimos 7 días (los días sin fotos con 0) | `optativas/imagenes/index.php` | `fotosPorDia()` hace un `GROUP BY DATE(FRegistro)` y rellena con 0 en PHP los días sin fotos. `graficoBarras()` lo dibuja con GD (`imagefilledrectangle`, `imageline`, `imagestring`) y lo devuelve con el **esquema `data:`** (`ob_start()` + `imagepng()` + `base64_encode()`): no hay ficheros temporales ni un segundo script. Accesible: `alt` con el total y los datos en una tabla dentro de `<details>`. |
| **Detalle usuario**: listado de los anuncios con su foto principal en **miniatura** | `optativas/imagenes/perfil-usuario.php?id=N` | `urlMiniatura()`. **Opcional (Figura 2)**: si el anuncio tiene fotos JPEG/PNG/GIF/WebP, la principal se muestra encima de un «montón» con hasta dos fotos más del anuncio, giradas (`imagerotate`), con marco blanco y sombra, en un PNG transparente (`urlMontonFotos()`). |
| **Mis anuncios**: miniaturas y **paginación** | `optativas/imagenes/mis-anuncios.php?pagina=N` | `COUNT(*)` + consulta con **`LIMIT ? OFFSET ?`** (solo se leen los anuncios de la página). |
| **Ver fotos**: miniaturas y **paginación** | `optativas/imagenes/ver-fotos.php?id=N` (pública restringida) y `ver-fotos-privada.php?id=N` (privada) | Igual. Cada miniatura enlaza con la foto original. |
| Paginación con primera, anterior, siguiente y última página (Figura 1) | `inc/paginacion.php` | `«  ‹  Anuncios 11 a 20 de 35  [2] de 4 Ir  ›  »`. Si se pide una página que no existe (`0`, `-3`, `abc`, `999`) se muestra la más cercana. Los botones que no se pueden usar no son enlaces. |
| Tamaño de la paginación en un único parámetro | `optativas/config/optativas.ini` | `ElementosPorPagina` |
| **Subida masiva** de fotos (parte privada) | `optativas/imagenes/subir-fotos.php` → `respuesta-subir-fotos.php` | `<input type="file" name="fotos[]" multiple>`. **Cargador avanzado** con mejora progresiva (`js/subida.js`, basado en el ejemplo de MDN): vista previa de cada foto con su título y su texto alternativo. **Sin JavaScript funciona como el cargador sencillo**: título = nombre del archivo y texto alternativo por defecto. |

### Miniaturas con caché (`inc/gd.php`)

- Redimensionado **proporcional** con `imagecopyresampled()`: se usa el menor factor de escala (ancho/alto), así
  la foto nunca se deforma ni se amplía.
- La miniatura se genera **la primera vez** y se guarda en `optativas/imagenes/cache/`. Después se enlaza el fichero
  directamente (el servidor no vuelve a procesar la foto). Su nombre incluye una huella de la fecha de modificación y el
  tamaño de la original y de la configuración: si cambia algo, se genera otra. Se escribe en un `.tmp` y se renombra,
  para que nunca se sirva una miniatura a medio escribir. La caché no se sube a GitHub (`cache/.gitignore`).
- Las fotos **SVG** de los datos de prueba son vectoriales: GD no las puede abrir, pero tampoco hace falta reducirlas,
  así que se usa el original. Para ver miniaturas y el efecto del montón hay que **subir fotos JPEG/PNG** con
  «Subir fotos» (y marcar «Usar la primera foto como principal»).
- Si una foto no existe, se muestra `img/sin-foto.svg`.

### Seguridad de la subida (`inc/subida.php`)

- Cada foto se valida por separado: si una falla, las demás se suben y se informa de cuáles no y por qué.
- `is_uploaded_file()`, tamaño máximo, y el tipo se averigua con **`getimagesize()` leyendo el contenido** (no se fía
  de la extensión ni del tipo MIME que manda el navegador). Máximo 50 megapíxeles.
- El **nombre lo genera el servidor**: `anuncio7-a1b2c3d4e5f6.jpg` (nunca se usa el nombre del usuario).
- Con GD la foto se **vuelve a guardar**: se eliminan los metadatos EXIF (como la posición GPS) y cualquier contenido
  escondido, se corrige la orientación de las fotos del móvil (si está la extensión `exif`) y las de más de
  `MaxLado` píxeles se reducen proporcionalmente.
- Título y texto alternativo escritos por el usuario se validan con las funciones del sitio (`errorTexto()`,
  `errorAlternativo()`: de 10 a 255 caracteres y sin empezar por «foto», «imagen»...).
- Token **CSRF**, solo POST, el anuncio tiene que ser del usuario y patrón POST/redirección/GET (recargar no repite la
  subida). Si el envío supera `post_max_size` (PHP vacía `$_POST` y `$_FILES`), se avisa con un mensaje claro.
- Si el anuncio no tenía foto principal (o se marca la casilla), la primera foto subida pasa a serlo.

---

## 4. Optativa PHP (DOM)

| Requisito del enunciado | Página | Cómo se ha hecho |
|---|---|---|
| Canal web **RSS 2.0** y **Atom 1.0** con los 5 últimos anuncios, con un parámetro para el formato | `optativas/dom/canal.php?formato=rss` y `?formato=atom` | Construido **nodo a nodo** con `DOMDocument` (`createElement`/`createElementNS`, `createTextNode`, `setAttribute`, `appendChild`), con las etiquetas de cada especificación. Formato no válido → error 400. Cabeceras `application/rss+xml` / `application/atom+xml; charset=utf-8`. |
| Página para suscribirse | `optativas/dom/canales.php` | Botones con el icono de los canales y `<link rel="alternate">` en el `<head>` para que el navegador y los lectores los descubran solos. |
| **Exportación** de toda la información del usuario a XML | `optativas/dom/exportar.php` → `exportar-xml.php` | Vocabulario propio (abajo). Descarga con `Content-Type: application/xml; charset=utf-8` y `Content-Disposition: attachment; filename="exportacion_usuario_ID_FECHA.xml"`. Formulario POST con token CSRF. **Nunca** se lee la columna `Clave`. |

### Canal RSS 2.0

`<rss version="2.0">` → `<channel>` con `title`, `link`, `description`, `atom:link rel="self"` (lo recomienda el
validador del W3C), `language`, `copyright`, `lastBuildDate`, `generator`, `ttl` e `image` (`url`, `title`, `link`).
Cada `<item>`: `title` (título y precio), `link`, `description` (tipo, ciudad, precio y el principio del texto),
dos `category` (tipo de anuncio y de vivienda), `guid isPermaLink="true"`, `pubDate` (RFC 822, `DATE_RSS`) y
`enclosure` con la foto principal (`url`, `length` en bytes y `type`).

### Canal Atom 1.0 (RFC 4287)

`<feed xmlns="http://www.w3.org/2005/Atom" xml:lang="es">` con `id`, `title`, `subtitle`, `updated`, `link` `alternate`
y `self`, `author`, `generator`, `icon`, `logo` y `rights`. Cada `<entry>`: `id`, `title`, `link alternate`,
`link rel="enclosure"` (foto principal), `published`, `updated` (ISO 8601, `DATE_ATOM`), `author` (`name`, `uri` del
perfil), dos `category term` y `summary`.

Para comprobarlos: <https://validator.w3.org/feed/> → *Validate by Direct Input* (pegar el código del canal; en XAMPP la
URL `localhost` no es accesible desde Internet). Se han comprobado también con la biblioteca `feedparser` (RSS 2.0 y
Atom 1.0 reconocidos sin errores).

### Exportación XML: vocabulario propio

```xml
<ExportacionUsuario version="1.0" fechaExportacion="2026-12-14T15:38:35+01:00" sitio="http://localhost/daw/">
  <Usuario id="2">
    <NombreUsuario/> <Email/> <Sexo codigo="1"/> <FechaNacimiento/> <Ciudad/> <Pais id=""/> <Foto/>
    <FechaRegistro/> <EstiloVisual id=""/>
  </Usuario>
  <Anuncios total="3">
    <Anuncio id="10" tipo="Alquiler" tipoVivienda="Vivienda">
      <Titulo/> <Descripcion/> <Precio moneda="EUR" periodo="mensual"/> <Ciudad/> <Pais/> <FechaPublicacion/>
      <Caracteristicas> <Superficie unidad="m2"/> <Habitaciones/> <Banyos/> <Planta/> <AnyoConstruccion/> </Caracteristicas>
      <FotoPrincipal> <Fichero/> <TextoAlternativo/> </FotoPrincipal>
      <Fotos total="2"> <Foto id="21"> <Titulo/> <TextoAlternativo/> <Fichero/> <FechaSubida/> </Foto> </Fotos>
      <SolicitudesFolleto total="0"> <Solicitud id=""> ... </Solicitud> </SolicitudesFolleto>
    </Anuncio>
  </Anuncios>
  <Mensajes total="7" enviados="3" recibidos="4">
    <Mensaje id="5" direccion="enviado" anuncioId="3">
      <Tipo/> <Texto/> <Fecha/> <Anuncio id="3"/> <Destinatario id="4"/>   <!-- o <Remitente> si es recibido -->
    </Mensaje>
  </Mensajes>
</ExportacionUsuario>
```

- Los campos opcionales vacíos (ciudad, planta, teléfono...) no se exportan. Fechas en ISO 8601, importes con punto
  decimal.
- El vocabulario está descrito en el esquema **`optativas/dom/exportacion.xsd`**. Antes de enviar el fichero se
  comprueba con `schemaValidate()` (si fallara, es un error de programación y se anota en el log de Apache).
- Todos los textos se añaden con `createTextNode()` (escapa `&`, `<`, `>`) y se eliminan los caracteres de control
  que XML 1.0 no admite.

---

## 5. Cómo funcionan las páginas desde una carpeta aparte (`optativas/comun/contexto.php`)

El código del sitio usa rutas relativas a la raíz (`css/estilos.css`, `index.php`, la ruta de las cookies...).
Para reutilizarlo sin tocarlo, `contexto.php` se carga **antes** que `includes/funciones.php` y:

1. Corrige `$_SERVER['PHP_SELF']` como si la página estuviera en la raíz: `redirigir()` vuelve a la raíz y las
   cookies (sesión, «Recordarme») usan la misma ruta que el resto del sitio, así que **la sesión es la misma**.
2. Con un buffer de salida (`ob_start` con una función) añade al `<head>` un `<base href="/daw/">` (todos los enlaces
   relativos del HTML se resuelven desde la raíz), la hoja `optativas/css/optativas.css` y los `<link>` extra que
   pida la página. No toca las respuestas que no son HTML (XML, redirecciones).
3. Reescribe los enlaces a fragmentos (`href="#contenido"`), que con `<base>` irían a la raíz.

Los enlaces a las páginas de las optativas se escriben con `opt('imagenes/x.php')`.
Limitación: si se abre una página privada de las optativas sin sesión, después de iniciar sesión se vuelve a la
página del mismo nombre de la raíz (`destinoTrasLogin()` solo acepta páginas de la raíz).

## 6. Estructura

```
optativas/
├── OPTATIVAS.md                  este documento
├── index.php                     página de entrada con todos los enlaces
├── comun/contexto.php            arranque común (ver apartado 5)
├── config/optativas.ini          configuración (paginación, miniaturas, subida, gráfico, canal)
├── css/optativas.css             estilos propios (usan las variables de css/variables.css)
├── sql/migracion-optativas.sql   columna Fotos.FRegistro
├── imagenes/
│   ├── index.php                 página principal + diagrama de barras
│   ├── perfil-usuario.php        detalle de usuario con miniaturas (y efecto opcional)
│   ├── mis-anuncios.php          miniaturas + paginación
│   ├── ver-fotos.php             (pública restringida) miniaturas + paginación
│   ├── ver-fotos-privada.php     (privada) miniaturas + paginación
│   ├── subir-fotos.php           subida masiva (formulario y resultado)
│   ├── respuesta-subir-fotos.php guarda las fotos e inserta en Fotos
│   ├── js/subida.js              cargador avanzado
│   ├── cache/                    miniaturas generadas (no se suben a GitHub)
│   └── inc/                      gd.php, paginacion.php, consultas.php, subida.php, fotos-paginadas.php
└── dom/
    ├── canal.php                 canal RSS 2.0 / Atom 1.0
    ├── canales.php               página para suscribirse
    ├── exportar.php              página "Exportar mis datos"
    ├── exportar-xml.php          genera y descarga el XML
    ├── exportacion.xsd           esquema del XML de exportación
    └── inc/xml.php               funciones auxiliares del DOM
```

Las carpetas `comun/`, `config/`, `imagenes/inc/` y `dom/inc/` tienen un `.htaccess` con `Require all denied`.

---

## Cambios en ficheros existentes

**No se ha modificado ningún fichero existente.** Estos son los cambios que habría que hacer para integrar las
optativas en el sitio (por orden de importancia):

### 1. Base de datos — `sql/pibd.sql` y `sql/pibd-hosting.sql` (necesario para instalaciones nuevas)

La migración `optativas/sql/migracion-optativas.sql` cambia una base de datos ya creada. Para que una instalación
nueva ya lleve la columna, en el `CREATE TABLE Fotos` de los dos ficheros:

```sql
    Anuncio      INT UNSIGNED NOT NULL,
    FRegistro    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,   -- optativa: fecha de subida
    PRIMARY KEY (IdFoto),
    KEY idx_fotos_fregistro (FRegistro),
```

`respuesta-anadir-foto.php` **no** hay que cambiarlo: la columna se rellena sola en cada `INSERT`.

### 2. `.gitignore` (raíz) — que las fotos subidas no acaben en GitHub

```gitignore
# Fotos subidas con "Subir fotos" (optativa de imágenes)
img/anuncio*-*.*
```

(La caché de miniaturas ya está excluida con `optativas/imagenes/cache/.gitignore`.)

### 3. `menu-usuario.php` — enlaces a las páginas nuevas de la parte privada

En el array `$opciones`:

```php
    'optativas/imagenes/mis-anuncios.php' => ['fa-rectangle-list', 'Ver mis anuncios'],      // sustituye a mis-anuncios.php
    'optativas/imagenes/subir-fotos.php'  => ['fa-images', 'Subir varias fotos a un anuncio'],
    'optativas/dom/exportar.php'          => ['fa-file-export', 'Exportar mis datos (XML)'],
```

y cambiar `'perfil-usuario.php?id=' . idUsuarioActual()` por `'optativas/imagenes/perfil-usuario.php?id=' . idUsuarioActual()`.

### 4. `includes/cabecera.php` — descubrimiento automático de los canales en todas las páginas

Antes de `</head>`:

```php
    <link rel="alternate" type="application/rss+xml" title="Nexocasa (RSS 2.0)" href="optativas/dom/canal.php?formato=rss">
    <link rel="alternate" type="application/atom+xml" title="Nexocasa (Atom 1.0)" href="optativas/dom/canal.php?formato=atom">
```

### 5. `index.php` / `includes/pie.php` — enlace visible a los canales

Por ejemplo, en el pie: `· <a href="optativas/dom/canales.php">Canales RSS</a>`. Para mostrar el diagrama en la
página principal real, copiar en `index.php` el bloque `<section class="conBorde grafico">` de
`optativas/imagenes/index.php` (con sus tres `require` de `optativas/imagenes/inc/`).

### 6. Enlaces a las versiones con miniaturas/paginación (opcional)

- `includes/anuncios.php` → `fichaAnuncio()`: `ver-fotos.php` / `ver-fotos-privada.php` →
  `optativas/imagenes/ver-fotos.php` / `optativas/imagenes/ver-fotos-privada.php`, y
  `perfil-usuario.php` → `optativas/imagenes/perfil-usuario.php`.
- `ver-anuncio.php` y `mis-anuncios.php`: enlace «Subir varias fotos» a `optativas/imagenes/subir-fotos.php?anuncio=N`.

### 7. `respuesta-eliminar-foto.php` (recomendado)

Ahora las fotos se guardan de verdad en `img/`, así que al borrar una foto subida se podría borrar también su fichero
(solo los que ha creado la subida masiva, nunca las fotos de los datos de prueba), después del `DELETE`:

```php
if ($filas > 0 && preg_match('/^anuncio\d+-[0-9a-f]{12}\.(jpg|png|gif|webp)$/', $foto['Foto'])
    && (int) consultarValor('SELECT COUNT(*) FROM Fotos WHERE Foto = ?', 's', [$foto['Foto']]) === 0) {
    @unlink(__DIR__ . '/' . rutaFoto($foto['Foto']));
}
```

(Las miniaturas viejas de la caché no molestan: se pueden borrar a mano cuando se quiera, se regeneran solas.)

---

## 7. Pruebas realizadas

Probado con PHP 8.3 + MariaDB 10.11 y los datos de `sql/pibd.sql` + la migración:

- Todas las páginas responden sin avisos ni errores de PHP; sin sesión, las privadas redirigen a `index.php`.
- Subida de 5 ficheros a la vez (JPEG de 3000×2000, JPEG, PNG con transparencia, un `.jpg` que no es una imagen y
  uno con texto alternativo «foto de...»): se suben 3, la grande se reduce a 1600×1067, y las otras dos se rechazan con
  su motivo. Anuncio de otro usuario y token CSRF incorrecto: rechazados.
- Cargador avanzado (JavaScript) con vista previa y campos por foto; sin JavaScript, valores por defecto.
- Paginación con `ElementosPorPagina = 2`: «Fotos 3 a 4 de 8», páginas `0`, `abc` y `99` corregidas.
- Diagrama con las fotos de hoy y 0 en los otros 6 días. Miniaturas y montón de fotos generados en la caché.
- Canales: RSS 2.0 y Atom 1.0 bien formados y reconocidos por `feedparser`; `?formato=xx` → 400.
- Exportación de los 5 usuarios de prueba: descarga como fichero, **válida contra `exportacion.xsd`** (`xmllint`) y
  sin la contraseña.
