# Práctica 10 — PHP 4: INSERT, UPDATE, DELETE y validación de datos

Este documento explica **dónde está** y **cómo funciona** cada cosa que pide el enunciado de la práctica 10.

---

## 1. Cómo ponerlo en marcha

La base de datos tiene **un cambio** respecto a la práctica 9: `Anuncios.Alternativo` puede ser `NULL`,
porque un anuncio recién creado todavía no tiene foto (ver apartado 6).

- **Si ya tienes `pibd` de la práctica 9:** en phpMyAdmin selecciona la base de datos → pestaña **SQL** →
  pega el contenido de **`sql/migracion-practica10.sql`** → *Continuar*. No borra ningún dato.
  En el hosting, lo mismo en el phpMyAdmin de `if0_..._pibd`.
- **Si la creas de cero:** importa `sql/pibd.sql` (XAMPP) o `sql/pibd-hosting.sql` (hosting): ya llevan el cambio.

Usuarios de prueba: los mismos de la práctica 9 (`mlopez23` / `Casa_2026`, etc.).

---

## 2. Ficheros nuevos y modificados

```
includes/
├── filtrado.php              NUEVO: funciones de filtrado comunes a todos los formularios
├── registro-validacion.php   validarDatosUsuario(): registro y Mis datos (mismo filtrado)
├── validacion-anuncio.php    NUEVO: validarAnuncio(): crear y modificar anuncio (mismo filtrado)
├── formulario-usuario.php    formulario común de registro y Mis datos
├── formulario-anuncio.php    NUEVO: formulario común de crear y modificar anuncio
├── resumen-usuario.php       NUEVO: anuncios, fotos y mensajes de un usuario (para la baja)
├── fotos-usuario.php         NUEVO: foto de un anuncio propio (para eliminarla)
├── bd.php                    ejecutar(): INSERT / UPDATE / DELETE con sentencias preparadas
├── sesion.php                token CSRF, contraseña actual, olvidar "Recordarme" en todos los equipos
├── tarifas.php               páginas del folleto según las fotos (FotosPorPagina en config.ini)
└── funciones.php             limite(), obligatorio(), requerirPost(); precios con céntimos
respuesta-registro.php            INSERT en Usuarios
respuesta-mis-datos.php           NUEVO: UPDATE en Usuarios
respuesta-configurar.php          NUEVO: UPDATE de Usuarios.Estilo
baja.php / respuesta-baja.php     NUEVO: confirmación y DELETE del usuario
crear-anuncio.php / respuesta-crear-anuncio.php            INSERT en Anuncios
modificar-anuncio.php / respuesta-modificar-anuncio.php    NUEVO: UPDATE en Anuncios
eliminar-anuncio.php / respuesta-eliminar-anuncio.php      NUEVO: confirmación y DELETE
anadir-foto.php / respuesta-anadir-foto.php                INSERT en Fotos
eliminar-foto.php / respuesta-eliminar-foto.php            NUEVO: confirmación y DELETE
respuesta-solicitar-folleto.php   coste con las fotos reales + INSERT en Solicitudes
respuesta-enviar-mensaje.php      INSERT en Mensajes
sql/migracion-practica10.sql      NUEVO: ALTER TABLE para una BD de la práctica 9
config/config.ini                 NUEVA sección [Folleto] FotosPorPagina = 3
```

---

## 3. Filtrado de los datos (`includes/filtrado.php`)

Todas las páginas de respuesta validan **en el servidor** todo lo que reciben. Las validaciones de HTML y
JavaScript están **desactivadas** (`VALIDACION_CLIENTE = false`): los formularios llevan `novalidate` y los
atributos `maxlength` y `required` solo se ponen si se activa la validación en el cliente (`limite()`,
`obligatorio()`), así que se pueden escribir datos incorrectos para comprobar PHP.

Se combinan los **tres métodos** que pide el enunciado:

| Método | Dónde se usa |
|---|---|
| **Expresiones regulares** (`preg_match`) | Nombre de usuario `^[A-Za-z][A-Za-z0-9]{2,14}$`; contraseña (caracteres permitidos + `[A-Z]`, `[a-z]`, `[0-9]`); caracteres de cada parte del email; formato `dd/mm/aaaa`; teléfono; color `#rrggbb`; código postal; nombre del fichero de una foto |
| **Funciones de filtrado** (`filter_var`) | `FILTER_VALIDATE_INT` con `min_range`/`max_range`: sexo, habitaciones, baños, planta, año, copias, resolución, identificadores. `FILTER_VALIDATE_FLOAT` con intervalo: precio y superficie (admite coma decimal y como mucho 2 decimales) |
| **Validación programada** | Estructura del email (longitudes 64/255/63/254, puntos al principio/final o seguidos, guiones en los subdominios); `checkdate()` y mayoría de edad; texto alternativo que empieza por «foto», «imagen»…; longitudes con `mb_strlen()`; valores de las tablas maestras |

No se usa `FILTER_VALIDATE_EMAIL` porque no sigue exactamente la simplificación del enunciado (por ejemplo,
rechaza `ana@localhost`, que es válido según las reglas dadas).

### Registro (`validarDatosUsuario()` en modo `registro`)

| Campo | Regla |
|---|---|
| Nombre de usuario | letras inglesas y números, sin empezar por número, 3–15; **no repetido** (sin distinguir mayúsculas, como el índice `UNIQUE`) |
| Contraseña | letras inglesas, números, `-` y `_`; 6–15; al menos una mayúscula, una minúscula y un número. Un solo mensaje con **todos** los problemas |
| Repetir contraseña | igual a la contraseña |
| Email | obligatorio; reglas del enunciado (apartado anterior) |
| Sexo | obligatorio, 1–3 |
| Fecha de nacimiento | fecha existente y **18 años cumplidos hoy** (quien cumple 18 el mismo día puede registrarse) |
| Ciudad, país | opcionales; ciudad ≤ 255; país de la tabla `Paises` |

La contraseña se guarda con `password_hash()`. Si hay errores, se vuelve al formulario con cada error junto
a su campo y lo escrito (menos las contraseñas), como *flashdata*.

---

## 4. Páginas de la parte privada

### Configurar (`configurar.php` → `respuesta-configurar.php`)
Radios con los estilos de la tabla `Estilos`. La respuesta hace `UPDATE Usuarios SET Estilo = ?` y guarda el
estilo en la sesión **antes** de generar el HTML, así que la página de respuesta **ya se ve con el estilo
nuevo**. Se conserva entre visitas porque está en la base de datos.

### Mis datos (`mis-datos.php` → `respuesta-mis-datos.php`)
El mismo formulario y el **mismo filtrado** que el registro, con las diferencias que indica el enunciado:
- los campos aparecen rellenos con los datos actuales y se puede cambiar lo que se quiera;
- «**Nueva contraseña**» y «**Repetir nueva contraseña**» aparecen vacíos y solo se rellenan para cambiarla;
- hay que escribir la **contraseña actual** para confirmar (`password_verify()`).

La respuesta muestra una tabla con lo que ha cambiado (antes / ahora).

**¿Y la cookie «Recuérdame»?** Si cambia el nombre de usuario o la contraseña, se **invalidan los tokens de
«Recordarme» de ese usuario en todos los equipos** y se borra la cookie (`olvidarTodosLosEquipos()`), que es
la opción que recomienda la nota 12 del enunciado: en esos equipos la web volverá a pedir las credenciales
nuevas. La sesión actual sigue abierta (con un identificador de sesión nuevo).

### Darme de baja (`baja.php` → `respuesta-baja.php`)
La página de confirmación muestra **cada anuncio con su número de fotos** y los **totales de anuncios y
fotos** (y de mensajes), y pide la **contraseña actual**. La respuesta hace un solo
`DELETE FROM Usuarios`: las claves ajenas `ON DELETE CASCADE` borran sus anuncios, las fotos, mensajes y
solicitudes de esos anuncios y los mensajes que ha enviado o recibido (nota 13: sí se borran). Después se
invalida «Recordarme» y se cierra la sesión.

### Crear y modificar anuncio
- Formulario común: `includes/formulario-anuncio.php`. Filtrado común: `includes/validacion-anuncio.php`.
- Título y texto obligatorios (no valen solo espacios); tipo de anuncio, tipo de vivienda y país de las
  tablas maestras; precio ≥ 0 con hasta 2 decimales; ciudad obligatoria; características opcionales con sus
  intervalos (planta de -10 a 300, año de 1800 al año actual + 5…).
- Al crear, la respuesta **invita a añadir la primera foto** (`anadir-foto.php?anuncio=N`).
- Al modificar, el formulario muestra los datos actuales. Solo se puede modificar un anuncio **propio**: se
  comprueba al mostrar el formulario y otra vez en el `UPDATE ... WHERE IdAnuncio = ? AND Usuario = ?`.

### Eliminar anuncio y eliminar foto
Página de **confirmación** (con lo que se borrará) y respuesta con el `DELETE`, solo para anuncios propios.
Si se elimina la **foto principal**, pasa a serlo la primera de las que quedan (o ninguna).

### Añadir foto (`respuesta-anadir-foto.php`)
- Título obligatorio.
- Texto alternativo **obligatorio**, de 10 a 255 caracteres y que **no empiece** por «foto», «fotografía»,
  «imagen», «texto», «image», «picture», «photo» o «img». Nunca se genera un texto alternativo automático.
- **El fichero no se guarda todavía:** se registra su nombre (solo letras sin tildes, números, `-`, `_` y `.`,
  con extensión de imagen). Hay que copiar el fichero **a mano** a `img/`; la página avisa si aún no está.
- Si el anuncio no tenía foto principal (o se marca la casilla), esta pasa a ser la principal.

**Cambio en la BD:** como un anuncio nuevo no tiene foto, `Anuncios.Alternativo` admite `NULL`. El `CHECK`
de 10 a 255 caracteres se mantiene (un `CHECK` con `NULL` no falla).

---

## 5. Páginas modificadas

**Solicitar folleto.** El número de páginas se calcula con las **fotos reales del anuncio** y un número fijo
de fotos por página, fácil de cambiar en `config/config.ini`:

```ini
[Folleto]
FotosPorPagina = 3
```

`paginasFolleto()` = `ceil(fotos / FotosPorPagina)`, mínimo 1 (7 fotos → 3 páginas). Se validan todos los
campos (anuncio propio, nombre, email, dirección, provincia, país, teléfono, color, copias 1–99, resolución
150–900 de 150 en 150, fecha de recepción no anterior a hoy…) y se hace el `INSERT` en `Solicitudes` con el
coste total. Ejemplo comprobado: anuncio con 4 fotos → 2 páginas; color a 600 dpi:
10 + 2×2 + 4×0,5 + 4×0,2 = 16,80 € × 3 copias = **50,40 €**.

**Enviar mensaje.** `INSERT` en `Mensajes`: el remitente es el usuario de la sesión y el destinatario, el
dueño del anuncio. No se puede enviar un mensaje a un anuncio propio.

---

## 6. Seguridad

- **Sentencias preparadas** en todos los `INSERT`, `UPDATE` y `DELETE` (`ejecutar()` en `bd.php`).
- **Solo POST:** las páginas de respuesta que modifican datos, abiertas por GET, vuelven al formulario.
- **CSRF:** cada formulario de la parte privada lleva un token secreto de la sesión (`campoCSRF()`), que se
  comprueba con `hash_equals()`. Así otra web no puede hacer que un usuario con la sesión abierta borre su
  cuenta o un anuncio sin saberlo.
- **Contraseña actual** para las operaciones peligrosas: cambiar los datos y darse de baja (apartado 5 del
  enunciado).
- **Datos manipulados:** se ha comprobado que enviar cualquier campo como array (`usuario[]=x`), un id que
  no existe o un anuncio de otro usuario no provoca errores de PHP ni de MySQL ni modifica nada.

---

## 7. Cómo comprobar cada punto

| Qué probar | Qué hacer | Resultado esperado |
|---|---|---|
| Registro vacío | Pulsar «Registrarse» sin rellenar nada | 6 errores, cada uno junto a su campo |
| Usuario | `1ana`, `Maña`, `ab`, `MLOPEZ23` | No empezar por número / solo letras inglesas / longitud / ya existe |
| Contraseña | `abc def` | Un mensaje con todos los problemas |
| Email | `.ana@x.es`, `a..b@x.es`, `a@-x.es`, `a@b@c`, 65 caracteres antes de la @ | Error en cada caso; `o'brien+x@mail-1.es` es válido |
| Edad | Fecha de hace 18 años justos / de mañana hace 18 años | Se acepta / «al menos 18 años» |
| Registro correcto | Datos válidos | Página de confirmación y ya se puede iniciar sesión |
| Configurar | Elegir «Modo noche» | La respuesta ya sale en modo noche; al volver a entrar, también |
| Mis datos | Sin la contraseña actual | Error; no cambia nada |
| Mis datos | Cambiar el nombre y la contraseña | Tabla de cambios; «Recordarme» olvidado; el nombre antiguo ya no entra |
| Crear anuncio | Título solo con espacios, precio `mil`, planta `999` | Errores junto a cada campo y lo escrito se conserva |
| Crear anuncio | Datos correctos | Invitación a añadir la primera foto |
| Añadir foto | Texto alternativo «Foto del salón» / «corto» / sin título | Errores |
| Eliminar foto principal | Eliminar la foto marcada «(foto principal)» | La siguiente pasa a ser la principal |
| Anuncio ajeno | `modificar-anuncio.php?id=1` con `mlopez23` | «Anuncio no encontrado» (404) |
| Folleto | Anuncio 1 (4 fotos), color, 600 dpi, 3 copias | 2 páginas, 50,40 € y la solicitud en la BD |
| Mensaje | Enviar desde el detalle de un anuncio ajeno | Aparece en «Mis mensajes» de los dos usuarios |
| Baja | Contraseña incorrecta / correcta | No borra nada / borra la cuenta y todo lo asociado |

Todas estas pruebas se han ejecutado con MariaDB 10.11 y PHP 8.3, con `curl`.

---

## 8. Limitaciones (se resolverán en la próxima práctica)

- Las **fotos no se suben**: se guarda el nombre del fichero y hay que copiarlo a mano a `img/`. Al borrar
  fotos, anuncios o usuarios, los ficheros se quedan en el servidor («basura», como indica el enunciado).
- La foto del usuario (registro y Mis datos) todavía no se guarda.
