# Práctica 11 — PHP 5: sistema de ficheros

Este documento explica **dónde está** y **cómo funciona** cada cosa que pide el enunciado de la práctica 11.

---

## 1. Cómo ponerlo en marcha

- **La base de datos no cambia** respecto a la práctica 10: no hay que importar nada.
- La carpeta `img/` y la carpeta `img/usuarios/` tienen que tener **permiso de escritura** para Apache. En
  XAMPP (Windows) ya lo tienen. En un alojamiento web, si la subida falla, da permisos 755 a esas carpetas.
- En XAMPP, `php.ini` permite por defecto ficheros de hasta 40 MB, pero la web limita las fotos a **2 MB**
  (`config/config.ini` → `[Fotos] TamanoMaximo`).

Usuarios de prueba: los mismos de siempre (`mlopez23` / `Casa_2026`, `paquito123` / `Piso_1234`…).

---

## 2. Ficheros nuevos y modificados

```
datos/anuncios-escogidos.txt   NUEVO: anuncios escogidos por expertos (formato propio, se edita a mano)
datos/consejos.json            NUEVO: consejos de compra/venta (JSON, se edita a mano)
includes/portada.php           NUEVO: lee y valida los dos ficheros y muestra los dos apartados
includes/ficheros.php          NUEVO: subida, almacenamiento y borrado seguro de las fotos
img/usuario-sin-foto.svg       NUEVO: icono de usuario cuando no hay foto de perfil
img/.htaccess                  NUEVO: en img/ nunca se ejecuta ni se sirve un script
index.php, index-autenticado.php       apartados «Anuncio escogido» y «Consejo de compra/venta»
includes/formulario-usuario.php        campo de foto con ayuda y errores; en Mis datos, foto actual y «Eliminar mi foto»
includes/registro-validacion.php       validación de la foto (registro y Mis datos)
respuesta-registro.php                 guarda la foto de perfil y la muestra en la respuesta
mis-datos.php / respuesta-mis-datos.php    cambiar o eliminar la foto de perfil (y borrar el fichero viejo)
perfil-usuario.php                     icono de usuario si no tiene foto
anadir-foto.php / respuesta-anadir-foto.php    subida real de la foto del anuncio
respuesta-eliminar-foto.php            borra el fichero de la foto
respuesta-eliminar-anuncio.php         borra los ficheros de todas las fotos del anuncio
respuesta-baja.php                     borra los ficheros de las fotos de todos sus anuncios y su foto de perfil
baja.php, eliminar-anuncio.php, eliminar-foto.php   las confirmaciones avisan de que se borran los ficheros
includes/anuncios.php                  rutaFoto(): imagen por defecto si el fichero no existe; fotoPerfil()
includes/filtrado.php                  se quita validarNombreFoto() de la práctica 10
includes/funciones.php                 requerirPost(): aviso si lo enviado supera post_max_size
config/config.ini                      FotoUsuarioPorDefecto, secciones [Fotos] y [Portada]
css/componentes.css                    estilos de los apartados nuevos y de la foto de perfil
```

---

## 3. Apartado «Anuncio escogido» (fichero de texto con formato propio)

Fichero: **`datos/anuncios-escogidos.txt`** (la carpeta `datos/` no se puede abrir desde el navegador).

### Formato

No es CSV ni JSON: es un formato inventado para la práctica, explicado al principio del propio fichero.

```
# Las líneas que empiezan por # son comentarios
@ 5
Experto: Juan López
Comentario: No se puede encontrar nada mejor por ese precio en el centro de Alicante.

@ 1
Experto: Marta Sanchis
Comentario: Diseño cuidado, jardín propio y a pocos minutos del centro de Madrid:
+ una oportunidad para familias que buscan tranquilidad sin renunciar a la ciudad.
```

- Cada anuncio escogido empieza con `@ IdAnuncio`.
- Debajo van `Experto:` (máximo 100 caracteres) y `Comentario:` (máximo 500), en cualquier orden.
- Un comentario largo puede seguir en las líneas siguientes si empiezan por `+`.

### Cómo se lee (`leerAnunciosEscogidos()` en `includes/portada.php`)

1. Se comprueba que el fichero **existe y se puede leer** (`is_file()` y `is_readable()`).
2. Se lee **línea a línea** con `fopen()` / `fgets()` / `fclose()`. Se quita el BOM de UTF-8 si lo hay y se
   comprueba que cada línea esté en UTF-8.
3. Cada bloque se valida: `IdAnuncio` entero positivo (`FILTER_VALIDATE_INT`), que estén `Experto:` y
   `Comentario:` sin repetirse y las longitudes. **Un bloque incorrecto se descarta** sin afectar a los
   demás, y el motivo se anota en el log de Apache (`C:\xampp\apache\logs\error.log`).

### Qué anuncio se muestra (`anuncioEscogido()`)

- Se buscan en la base de datos **todos** los `IdAnuncio` del fichero con una sola consulta
  (`anunciosPorIds()`), y se elige al azar (`random_int()`) **solo entre los que existen**. Es la
  estrategia 3 del enunciado, pero sin bucle: nunca se elige un anuncio borrado y siempre termina.
- Si no queda ninguno (fichero vacío, que no existe o con todos los anuncios borrados), se muestra
  «Ahora mismo no hay anuncios escogidos por nuestros expertos» (estrategia 1).
- Se muestra la foto principal, el título (enlace al detalle), ciudad, país y precio (de la base de datos),
  el comentario y el nombre del experto.
- Si hay más de uno, **no se repite el de la vez anterior** (se recuerda en la sesión), así que al recargar
  la página siempre cambia.

El fichero de ejemplo incluye el anuncio `@ 999`, que no existe, para comprobar que no da error.

---

## 4. Apartado «Consejo de compra/venta» (JSON)

Fichero: **`datos/consejos.json`**, un array de objetos:

```json
[
    { "categoria": "Compra", "importancia": "Baja", "descripcion": "Haz una lista de deseos..." },
    { "categoria": "Venta",  "importancia": "Media", "descripcion": "Limpia, repasa la pintura..." }
]
```

`leerConsejos()` comprueba que existe y se puede leer, lo lee con `file_get_contents()` y lo decodifica con
`json_decode(..., true, 16, JSON_THROW_ON_ERROR)` dentro de un `try/catch (JsonException)`. Después:

- tiene que ser un **array** `[ ... ]` (no un objeto);
- cada consejo tiene que ser un objeto con `categoria` = Compra o Venta, `importancia` = Baja, Media o Alta
  (sin distinguir mayúsculas) y `descripcion` de 1 a 500 caracteres;
- los consejos incorrectos se descartan (y se anotan en el log); si el JSON está mal escrito no se muestra
  ninguno y aparece «Hoy no tenemos ningún consejo».

Se elige uno al azar, igual que el anuncio (sin repetir el anterior).

---

## 5. Fotos: subida, modificación y borrado seguro (`includes/ficheros.php`)

### Dónde se guardan y con qué nombre

| Fotos | Directorio | Nombre del fichero |
|---|---|---|
| De perfil de los usuarios (todas en el mismo directorio) | `img/usuarios/` | `usuario-<16 caracteres aleatorios>.<ext>` |
| De los anuncios | `img/` | `anuncio-<IdAnuncio>-<fecha-hora>-<16 caracteres aleatorios>.<ext>` |

**Nunca se usa el nombre que envía el navegador.** El nombre se genera con `random_bytes()` y se comprueba
con `file_exists()` que no exista. Así no hay colisiones cuando dos usuarios suben `foto.jpg`, ni cuando un
usuario sube dos ficheros con el mismo nombre al mismo anuncio o a anuncios distintos. La extensión sale del
**tipo real** del fichero, no del nombre: un PNG llamado `salon.jpg` se guarda como `.png`.

En la base de datos se guarda **solo el nombre del fichero** (`Usuarios.Foto`, `Fotos.Foto`,
`Anuncios.FPrincipal`).

### Comprobaciones de la subida (`validarFotoSubida()`)

1. Código de error de `$_FILES['foto']['error']` con un mensaje para cada caso (tamaño, subida parcial…).
2. `is_uploaded_file()`: el fichero viene de verdad de una subida HTTP POST.
3. Tamaño máximo de **2 MB** (`config.ini`). El formulario también lleva el campo oculto `MAX_FILE_SIZE`.
4. Tipo **real** del contenido con `finfo_file()` (o `mime_content_type()`). **No** se confía en
   `$_FILES['foto']['type']`, que lo envía el navegador y se puede falsificar.
5. `getimagesize()`: tiene que ser una imagen que se pueda leer, de 8000 × 8000 píxeles como máximo.
6. Solo **JPEG, PNG, GIF y WebP**. No se admite **SVG**, porque puede llevar JavaScript dentro (XSS).
7. `move_uploaded_file()` con el nombre generado.

Además, `img/.htaccess` impide que en `img/` se ejecute o se descargue un script, y si lo enviado supera
`post_max_size` (PHP descarta entonces todo el formulario) se avisa al usuario en vez de mostrar errores raros.

### Foto de perfil

- **Registro:** campo opcional. La respuesta del registro **muestra la foto subida** (con su nombre original y
  tamaño) para que el usuario compruebe que es la correcta. Si no sube ninguna, se muestra el icono de usuario.
  Si el `INSERT` falla, se borra el fichero recién guardado.
- **Mis datos:** se ve la foto actual y se puede **subir otra** o marcar **«Eliminar mi foto de perfil»**
  (las dos cosas a la vez dan error). Al cambiarla, primero se guarda la nueva, después se hace el `UPDATE`
  y solo si ha ido bien se borra el fichero de la anterior. Al eliminarla, `Usuarios.Foto` pasa a `NULL`,
  se borra el fichero y en toda la web se ve el **icono de usuario** (`img/usuario-sin-foto.svg`).

### Fotos de anuncios

**Añadir foto a anuncio** sube el fichero de verdad (ya no hay que copiarlo a mano). Si el anuncio no tenía
foto principal, o se marca la casilla, la nueva pasa a ser la principal.

### Borrado físico de los ficheros

| Página de respuesta | Qué ficheros se borran |
|---|---|
| Eliminar foto | El fichero de esa foto |
| Eliminar anuncio | Los ficheros de todas sus fotos y de su foto principal |
| Darme de baja | Los ficheros de las fotos de todos sus anuncios y su foto de perfil |
| Mis datos | La foto de perfil anterior, al cambiarla o eliminarla |

Los nombres de los ficheros se leen **antes** del `DELETE` (después ya no están en la base de datos) y los
ficheros se borran **después**, solo si el `DELETE` ha ido bien.

**Borrado seguro (`borrarFichero()`):**

- Un fichero solo se borra si **ya no lo usa ninguna fila** de la base de datos. Las fotos de ejemplo
  comparten ficheros (`casa-madrid-3.svg` lo usan seis fotos de anuncios distintos): si se borra un anuncio
  de ejemplo, el fichero se conserva mientras otro lo use.
- Solo se aceptan nombres sencillos (sin `/` ni `..`) y se comprueba con `realpath()` que el fichero está
  **dentro** del directorio de fotos, que existe y que hay permiso para borrarlo.
- Nunca se borran las imágenes por defecto (`sin-foto.svg`, `usuario-sin-foto.svg`).

Si un fichero desaparece del servidor por otro motivo, `rutaFoto()` muestra la imagen por defecto en lugar
de una imagen rota.

---

## 6. Cómo comprobar cada punto

| Qué probar | Qué hacer | Resultado esperado |
|---|---|---|
| Anuncio escogido | Recargar varias veces la página principal | Cambia cada vez; nunca aparece el anuncio 999 |
| Anuncio borrado | Borrar el anuncio 5 y recargar | No da error: se eligen los demás |
| Fichero roto | Escribir `@ abc` o quitar una línea `Experto:` | Ese bloque se ignora (motivo en `error.log`) |
| Sin fichero | Renombrar `anuncios-escogidos.txt` | «Ahora mismo no hay anuncios escogidos…» |
| Consejo | Recargar la página principal | Un consejo distinto cada vez |
| JSON roto | Quitar una comilla de `consejos.json` | «Hoy no tenemos ningún consejo» y el error en `error.log` |
| Registro con foto | Registrarse con una foto JPEG/PNG | La respuesta muestra la foto; el fichero está en `img/usuarios/` |
| Fichero falso | Subir un `.txt` o un `.php` renombrado a `.jpg` | «El fichero no es una imagen JPEG, PNG, GIF o WebP…» |
| SVG | Subir un `.svg` | Rechazado |
| Foto grande | Subir una foto de más de 2 MB | «La foto ocupa X MB y el máximo es 2 MB» |
| Mismo nombre | Subir dos veces `salon.jpg` al mismo anuncio | Dos ficheros distintos en `img/` |
| Cambiar foto | Mis datos → elegir otra foto | Tabla con la foto nueva; el fichero viejo desaparece |
| Eliminar foto | Mis datos → «Eliminar mi foto de perfil» | Icono de usuario en Mis datos y en el perfil público; fichero borrado |
| Eliminar foto de anuncio | Ver fotos → eliminar una | Su fichero desaparece de `img/` |
| Eliminar anuncio | Eliminar un anuncio con fotos subidas | Sus ficheros desaparecen de `img/` |
| Baja | Darse de baja con anuncios con fotos y foto de perfil | Todos sus ficheros desaparecen; los compartidos de ejemplo se conservan |

Todas estas pruebas se han ejecutado con MariaDB y PHP 8.3, con `curl`.
