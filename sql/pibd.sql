-- =====================================================================================
-- PRÁCTICA 9 - Base de datos "pibd" de Nexocasa (MariaDB / MySQL)
--
-- Cómo usarlo (XAMPP):
--   · phpMyAdmin → pestaña "Importar" → seleccionar este fichero → "Importar".
--   · o desde la línea de comandos:  C:\xampp\mysql\bin\mysql -u root < sql\pibd.sql
--
-- El script se puede ejecutar todas las veces que haga falta: si las tablas ya existen, las borra y las
-- vuelve a crear con los datos de prueba. NO borra la base de datos entera (DROP DATABASE), porque si en
-- phpMyAdmin está seleccionada "pibd" al importar, phpMyAdmin perdería la base de datos activa y daría
-- el error "#1049 Base de datos desconocida 'pibd'" sin crear las tablas.
-- Juego de caracteres: utf8mb4 y cotejamiento utf8mb4_unicode_ci (no distingue mayúsculas,
-- minúsculas ni tildes: "alicante" = "ALICANTE" y "Malaga" = "Málaga").
-- =====================================================================================

CREATE DATABASE IF NOT EXISTS pibd CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER DATABASE pibd CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE pibd;

-- Se borran las tablas anteriores (en cualquier orden: se desactivan las claves ajenas mientras tanto)
SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS Mensajes, Solicitudes, Fotos, Anuncios, Usuarios,
                     TiposMensajes, TiposViviendas, TiposAnuncios, Estilos, Paises;
SET FOREIGN_KEY_CHECKS = 1;

-- -------------------------------------------------------------------------------------
-- Tablas maestras (se mantienen directamente en la base de datos)
-- -------------------------------------------------------------------------------------

CREATE TABLE Paises (
    IdPais   INT UNSIGNED NOT NULL AUTO_INCREMENT,
    NomPais  VARCHAR(100) NOT NULL,
    PRIMARY KEY (IdPais),
    UNIQUE KEY uq_paises_nombre (NomPais)
) ENGINE=InnoDB;

CREATE TABLE Estilos (
    IdEstilo     INT UNSIGNED NOT NULL AUTO_INCREMENT,
    Nombre       VARCHAR(100) NOT NULL,
    Descripcion  TEXT NOT NULL,
    -- Hoja de estilo que se añade a css/estilos.css (NULL = solo la hoja principal)
    Fichero      VARCHAR(255) NULL,
    PRIMARY KEY (IdEstilo),
    UNIQUE KEY uq_estilos_nombre (Nombre)
) ENGINE=InnoDB;

CREATE TABLE TiposAnuncios (
    IdTAnuncio   SMALLINT UNSIGNED NOT NULL AUTO_INCREMENT,
    NomTAnuncio  VARCHAR(50) NOT NULL,
    PRIMARY KEY (IdTAnuncio),
    UNIQUE KEY uq_tanuncios_nombre (NomTAnuncio)
) ENGINE=InnoDB;

CREATE TABLE TiposViviendas (
    IdTVivienda   SMALLINT UNSIGNED NOT NULL AUTO_INCREMENT,
    NomTVivienda  VARCHAR(50) NOT NULL,
    PRIMARY KEY (IdTVivienda),
    UNIQUE KEY uq_tviviendas_nombre (NomTVivienda)
) ENGINE=InnoDB;

CREATE TABLE TiposMensajes (
    IdTMensaje   SMALLINT UNSIGNED NOT NULL AUTO_INCREMENT,
    NomTMensaje  VARCHAR(50) NOT NULL,
    PRIMARY KEY (IdTMensaje),
    UNIQUE KEY uq_tmensajes_nombre (NomTMensaje)
) ENGINE=InnoDB;

-- -------------------------------------------------------------------------------------
-- Usuarios
-- Clave: el enunciado propone VARCHAR(15), pero la contraseña NO se guarda en claro: se guarda
-- el resultado de password_hash() de PHP (bcrypt, 60 caracteres, y puede crecer si PHP cambia
-- de algoritmo). Por eso se usa VARCHAR(255), como recomienda el manual de PHP.
-- -------------------------------------------------------------------------------------
CREATE TABLE Usuarios (
    IdUsuario    INT UNSIGNED NOT NULL AUTO_INCREMENT,
    NomUsuario   VARCHAR(15)  NOT NULL,
    Clave        VARCHAR(255) NOT NULL,
    Email        VARCHAR(254) NOT NULL,
    Sexo         SMALLINT     NOT NULL,          -- 1 = Hombre, 2 = Mujer, 3 = Otro
    FNacimiento  DATE         NOT NULL,
    Ciudad       VARCHAR(255) NULL,
    Pais         INT UNSIGNED NULL,
    Foto         VARCHAR(255) NULL,              -- nombre del fichero dentro de img/usuarios/
    FRegistro    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    Estilo       INT UNSIGNED NOT NULL DEFAULT 1,
    PRIMARY KEY (IdUsuario),
    UNIQUE KEY uq_usuarios_nombre (NomUsuario),
    CONSTRAINT fk_usuarios_pais   FOREIGN KEY (Pais)   REFERENCES Paises (IdPais)
        ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT fk_usuarios_estilo FOREIGN KEY (Estilo) REFERENCES Estilos (IdEstilo)
        ON UPDATE CASCADE
) ENGINE=InnoDB;

-- -------------------------------------------------------------------------------------
-- Anuncios
-- Precio: DECIMAL(12,2) y no FLOAT/DOUBLE, porque es una cantidad de dinero y los tipos en coma
-- flotante no representan exactamente los céntimos (0,1 + 0,2 ≠ 0,3).
-- Alternativo: entre 10 y 255 caracteres (CHECK disponible desde MariaDB 10.2.1). Práctica 10: puede ser
-- NULL mientras el anuncio no tiene foto principal (un CHECK con NULL no falla).
-- -------------------------------------------------------------------------------------
CREATE TABLE Anuncios (
    IdAnuncio      INT UNSIGNED NOT NULL AUTO_INCREMENT,
    TAnuncio       SMALLINT UNSIGNED NOT NULL,
    TVivienda      SMALLINT UNSIGNED NOT NULL,
    FPrincipal     VARCHAR(255) NULL,            -- nombre del fichero dentro de img/ (NULL = todavía sin foto)
    Alternativo    VARCHAR(255) NULL,            -- texto alternativo de FPrincipal (NULL si no hay foto)
    Titulo         VARCHAR(255) NOT NULL,
    Precio         DECIMAL(12,2) NOT NULL,
    Texto          TEXT NOT NULL,
    Ciudad         VARCHAR(255) NOT NULL,
    Pais           INT UNSIGNED NOT NULL,
    Superficie     DECIMAL(10,2) NULL,
    NHabitaciones  INT NULL,
    NBanyos        INT NULL,
    Planta         INT NULL,
    Anyo           INT NULL,
    FRegistro      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    Usuario        INT UNSIGNED NOT NULL,
    PRIMARY KEY (IdAnuncio),
    KEY idx_anuncios_fregistro (FRegistro),
    CONSTRAINT ck_anuncios_alternativo CHECK (CHAR_LENGTH(Alternativo) BETWEEN 10 AND 255),
    CONSTRAINT ck_anuncios_precio      CHECK (Precio >= 0),
    CONSTRAINT fk_anuncios_tanuncio  FOREIGN KEY (TAnuncio)  REFERENCES TiposAnuncios (IdTAnuncio)
        ON UPDATE CASCADE,
    CONSTRAINT fk_anuncios_tvivienda FOREIGN KEY (TVivienda) REFERENCES TiposViviendas (IdTVivienda)
        ON UPDATE CASCADE,
    CONSTRAINT fk_anuncios_pais      FOREIGN KEY (Pais)      REFERENCES Paises (IdPais)
        ON UPDATE CASCADE,
    CONSTRAINT fk_anuncios_usuario   FOREIGN KEY (Usuario)   REFERENCES Usuarios (IdUsuario)
        ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB;

-- Fotos: una foto siempre pertenece a un anuncio (si se borra el anuncio, se borran sus fotos)
CREATE TABLE Fotos (
    IdFoto       INT UNSIGNED NOT NULL AUTO_INCREMENT,
    Titulo       VARCHAR(255) NOT NULL,
    Foto         VARCHAR(255) NOT NULL,          -- nombre del fichero dentro de img/
    Alternativo  VARCHAR(255) NOT NULL,
    Anuncio      INT UNSIGNED NOT NULL,
    PRIMARY KEY (IdFoto),
    CONSTRAINT ck_fotos_alternativo CHECK (CHAR_LENGTH(Alternativo) BETWEEN 10 AND 255),
    CONSTRAINT fk_fotos_anuncio FOREIGN KEY (Anuncio) REFERENCES Anuncios (IdAnuncio)
        ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB;

-- Solicitudes de folleto publicitario. Coste en DECIMAL por ser dinero.
CREATE TABLE Solicitudes (
    IdSolicitud  INT UNSIGNED NOT NULL AUTO_INCREMENT,
    Anuncio      INT UNSIGNED NOT NULL,
    Texto        VARCHAR(4000) NULL,
    Nombre       VARCHAR(200) NOT NULL,
    Email        VARCHAR(254) NOT NULL,
    Direccion    TEXT NOT NULL,
    Telefono     VARCHAR(20) NULL,
    Color        VARCHAR(7)  NOT NULL DEFAULT '#000000',
    Copias       INT NOT NULL DEFAULT 1,
    Resolucion   INT NOT NULL DEFAULT 150,
    Fecha        DATE NULL,
    IColor       BOOLEAN NOT NULL DEFAULT FALSE,
    IPrecio      BOOLEAN NOT NULL DEFAULT FALSE,
    FRegistro    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    Coste        DECIMAL(10,2) NOT NULL,
    PRIMARY KEY (IdSolicitud),
    CONSTRAINT fk_solicitudes_anuncio FOREIGN KEY (Anuncio) REFERENCES Anuncios (IdAnuncio)
        ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE Mensajes (
    IdMensaje   INT UNSIGNED NOT NULL AUTO_INCREMENT,
    TMensaje    SMALLINT UNSIGNED NOT NULL,
    Texto       VARCHAR(4000) NOT NULL,
    Anuncio     INT UNSIGNED NOT NULL,
    UsuOrigen   INT UNSIGNED NOT NULL,
    UsuDestino  INT UNSIGNED NOT NULL,
    FRegistro   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (IdMensaje),
    CONSTRAINT fk_mensajes_tmensaje FOREIGN KEY (TMensaje)   REFERENCES TiposMensajes (IdTMensaje)
        ON UPDATE CASCADE,
    CONSTRAINT fk_mensajes_anuncio  FOREIGN KEY (Anuncio)    REFERENCES Anuncios (IdAnuncio)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_mensajes_origen   FOREIGN KEY (UsuOrigen)  REFERENCES Usuarios (IdUsuario)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_mensajes_destino  FOREIGN KEY (UsuDestino) REFERENCES Usuarios (IdUsuario)
        ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB;

-- =====================================================================================
-- Datos de las tablas maestras
-- =====================================================================================

INSERT INTO Paises (IdPais, NomPais) VALUES
    (1, 'Alemania'), (2, 'Argentina'), (3, 'Bélgica'), (4, 'Colombia'), (5, 'España'),
    (6, 'Francia'), (7, 'Italia'), (8, 'México'), (9, 'Portugal'), (10, 'Reino Unido');

INSERT INTO Estilos (IdEstilo, Nombre, Descripcion, Fichero) VALUES
    (1, 'Estilo principal', 'Estilo por defecto de Nexocasa: fondo claro y colores corporativos.', NULL),
    (2, 'Modo noche', 'Fondos oscuros y texto gris claro para descansar la vista con poca luz.', 'noche.css'),
    (3, 'Alto contraste', 'Texto negro sobre fondo blanco y enlaces muy marcados, para personas con baja visión.', 'contraste.css'),
    (4, 'Letra grande', 'Tipografía muy legible un 50 % más grande, con interlineado y espaciado amplios.', 'letra-grande.css'),
    (5, 'Alto contraste y letra grande', 'Combina el alto contraste con la letra grande.', 'contraste-letra-grande.css');

INSERT INTO TiposAnuncios (IdTAnuncio, NomTAnuncio) VALUES
    (1, 'Venta'), (2, 'Alquiler');

INSERT INTO TiposViviendas (IdTVivienda, NomTVivienda) VALUES
    (1, 'Obra nueva'), (2, 'Vivienda'), (3, 'Oficina'), (4, 'Local'), (5, 'Garaje');

INSERT INTO TiposMensajes (IdTMensaje, NomTMensaje) VALUES
    (1, 'Más información'), (2, 'Solicitar una cita'), (3, 'Comunicar una oferta');

-- =====================================================================================
-- Datos de prueba
-- =====================================================================================

-- Contraseñas (en claro solo aquí, para poder probar):
--   mlopez23 / Casa_2026   paquito123 / Piso_1234   jgarcia10 / Garaje_99
--   amartinez / Atico_2026   lrodriguez / Lonja_2026
INSERT INTO Usuarios (IdUsuario, NomUsuario, Clave, Email, Sexo, FNacimiento, Ciudad, Pais, Foto, FRegistro, Estilo) VALUES
    (1, 'mlopez23',   '$2y$10$XZ7gjp9N5/Ebd7fxAPaM.uPrJcoO.Skbe5XMWcedQnrp.jXzVkRJm', 'maria.lopez@ejemplo.es',    2, '1990-03-25', 'Alicante',  5, 'mlopez23.svg',   '2026-01-12 10:00:00', 1),
    (2, 'paquito123', '$2y$10$aKVOvSh6dAOj41HP7GEPNObtPoEIAYCHjzfWl3bQWTzqILW1I/se.', 'paco.ruiz@ejemplo.es',      1, '1985-07-02', 'Madrid',    5, 'paquito123.svg', '2026-02-03 18:20:00', 2),
    (3, 'jgarcia10',  '$2y$10$hnhhNsHFvKmDqL.5a9tIaeOTV13XlDF2BB./7S7Gz7tgnc4EJqN0W', 'javier.garcia@ejemplo.es',  1, '1978-11-15', 'Valencia',  5, 'jgarcia10.svg',  '2026-03-21 09:45:00', 3),
    (4, 'amartinez',  '$2y$10$8bwhsDGOV2vTbWCUVrAXIuaCTGqVIcdAeiFldSeLdKhILx.K8Hqnm', 'ana.martinez@ejemplo.pt',   2, '1995-05-30', 'Lisboa',    9, 'amartinez.svg',  '2026-05-08 12:10:00', 4),
    (5, 'lrodriguez', '$2y$10$NuD/nU4xyLzYYBgqD4gyk.KUU6Uu6drwWevLtweYNGxn4mppqRGXq', 'lucia.rodriguez@ejemplo.fr',3, '2000-01-09', 'París',     6, NULL,             '2026-09-01 20:30:00', 5);

INSERT INTO Anuncios (IdAnuncio, TAnuncio, TVivienda, FPrincipal, Alternativo, Titulo, Precio, Texto, Ciudad, Pais,
                      Superficie, NHabitaciones, NBanyos, Planta, Anyo, FRegistro, Usuario) VALUES
    (1, 1, 2, 'casa-madrid.svg', 'Fachada del chalet adosado de diseño en Madrid', 'Chalet adosado de diseño', 340000.00,
     'Chalet adosado de reciente construcción situado en una zona tranquila de Madrid, con jardín privado y a pocos minutos del centro.',
     'Madrid', 5, 180, 4, 3, 2, 2021, '2026-09-20 10:15:00', 2),
    (2, 2, 2, 'casa-barcelona.svg', 'Ático luminoso con terraza en Barcelona', 'Ático luminoso con terraza', 1350.00,
     'Ático exterior muy luminoso en el Eixample, con una terraza de 30 m² con vistas, cocina equipada y cerca del metro.',
     'Barcelona', 5, 95, 2, 2, 7, 2008, '2026-09-19 18:30:00', 1),
    (3, 1, 2, 'casa-valencia.svg', 'Piso moderno reformado en Valencia', 'Piso moderno reformado', 185000.00,
     'Piso completamente reformado junto a la Ciudad de las Artes y las Ciencias, con suelos de madera, cocina abierta y ascensor.',
     'Valencia', 5, 85, 3, 1, 4, 1985, '2026-09-18 09:00:00', 3),
    (4, 1, 2, 'casa-sevilla.svg', 'Finca rústica con piscina en Sevilla', 'Finca rústica con piscina', 420000.00,
     'Finca rústica a 20 minutos de Sevilla con casa de dos plantas, piscina, olivos y un amplio porche.',
     'Sevilla', 5, 250, 5, 3, 0, 1998, '2026-09-18 17:45:00', 4),
    (5, 1, 2, 'casa-alicante.svg', 'Estudio céntrico reformado en Alicante', 'Estudio céntrico reformado', 95000.00,
     'Estudio reformado en pleno centro de Alicante, a cinco minutos de la playa del Postiguet. Ideal como primera vivienda o para invertir.',
     'Alicante', 5, 40, 1, 1, 3, 1970, '2026-09-17 12:00:00', 1),
    (6, 2, 4, 'casa-madrid-3.svg', 'Interior diáfano del local comercial en Alicante', 'Local comercial en la Rambla', 900.00,
     'Local a pie de calle en la Rambla de Méndez Núñez, con escaparate de 6 metros, aseo y salida de humos. Ideal para cafetería.',
     'Alicante', 5, 120, NULL, 1, 0, 1992, '2026-10-02 11:20:00', 3),
    (7, 2, 5, 'casa-madrid-2.svg', 'Entrada al garaje comunitario junto a la playa de San Juan', 'Plaza de garaje junto a la playa', 85.00,
     'Plaza de garaje amplia para coche grande en un aparcamiento comunitario vigilado, a 200 metros de la playa de San Juan.',
     'Alicante', 5, 14, NULL, NULL, -1, 2005, '2026-10-15 08:40:00', 2),
    (8, 1, 3, 'casa-madrid-4.svg', 'Sala de reuniones de la oficina con vistas al Tajo', 'Oficina con vistas al río', 260000.00,
     'Oficina exterior en la Baixa de Lisboa con vistas al río Tajo, tres despachos, sala de reuniones y aire acondicionado.',
     'Lisboa', 9, 110, 3, 2, 5, 2012, '2026-10-28 16:05:00', 4),
    (9, 1, 1, 'casa-valencia.svg', 'Edificio de obra nueva junto al parque en Valencia', 'Pisos de obra nueva junto al parque', 230000.00,
     'Promoción de obra nueva junto al Parque Central con viviendas de 2 y 3 dormitorios, piscina comunitaria y garaje incluido.',
     'Valencia', 5, 92, 3, 2, 3, 2026, '2026-11-10 13:30:00', 1),
    (10, 2, 2, 'casa-barcelona.svg', 'Terraza del apartamento en el centro histórico de Roma', 'Apartamento en el centro histórico', 1600.00,
     'Apartamento con encanto a dos calles del Panteón, recién amueblado, con terraza y todos los gastos de comunidad incluidos.',
     'Roma', 7, 70, 2, 1, 3, 1920, '2026-11-18 19:10:00', 2),
    (11, 1, 5, 'casa-madrid-2.svg', 'Garaje doble cerrado con puerta automática en Madrid', 'Garaje doble en Chamberí', 32000.00,
     'Garaje cerrado para dos coches en Chamberí, con puerta automática, toma de corriente para coche eléctrico y trastero.',
     'Madrid', 5, 28, NULL, NULL, -2, 1999, '2026-11-24 10:00:00', 3),
    (12, 1, 4, 'casa-madrid-3.svg', 'Local en esquina con grandes ventanales en París', 'Local en esquina en Montmartre', 310000.00,
     'Local en esquina con grandes ventanales en el barrio de Montmartre, muy transitado por turistas. Licencia de comercio.',
     'París', 6, 75, NULL, 1, 0, 1930, '2026-11-27 12:45:00', 5);

INSERT INTO Fotos (Titulo, Foto, Alternativo, Anuncio) VALUES
    ('Fachada',            'casa-madrid.svg',    'Fachada del chalet adosado con jardín', 1),
    ('Balcón',             'casa-madrid-2.svg',  'Balcón del dormitorio principal del chalet', 1),
    ('Cocina',             'casa-madrid-3.svg',  'Cocina equipada del chalet con isla central', 1),
    ('Salón',              'casa-madrid-4.svg',  'Salón del chalet con chimenea y dos sofás', 1),
    ('Terraza',            'casa-barcelona.svg', 'Terraza del ático con vistas a la ciudad', 2),
    ('Cocina',             'casa-madrid-3.svg',  'Cocina equipada del ático de Barcelona', 2),
    ('Salón',              'casa-madrid-4.svg',  'Salón luminoso del ático con salida a la terraza', 2),
    ('Fachada',            'casa-valencia.svg',  'Fachada del edificio del piso reformado', 3),
    ('Cocina abierta',     'casa-madrid-3.svg',  'Cocina abierta al salón del piso reformado', 3),
    ('Piscina',            'casa-sevilla.svg',   'Vista de la finca con la piscina y los olivos', 4),
    ('Salón',              'casa-madrid-4.svg',  'Salón de la casa de la finca rústica', 4),
    ('Interior',           'casa-alicante.svg',  'Interior del estudio reformado en Alicante', 5),
    ('Interior',           'casa-madrid-3.svg',  'Interior diáfano del local comercial', 6),
    ('Escaparate',         'casa-alicante.svg',  'Escaparate del local que da a la Rambla', 6),
    ('Entrada',            'casa-madrid-2.svg',  'Rampa de entrada al garaje comunitario', 7),
    ('Sala de reuniones',  'casa-madrid-4.svg',  'Sala de reuniones de la oficina de Lisboa', 8),
    ('Vistas',             'casa-barcelona.svg', 'Vistas al río Tajo desde la oficina', 8),
    ('Despacho',           'casa-madrid-3.svg',  'Uno de los tres despachos de la oficina', 8),
    ('Edificio',           'casa-valencia.svg',  'Edificio de obra nueva junto al Parque Central', 9),
    ('Piscina comunitaria','casa-sevilla.svg',   'Piscina comunitaria de la promoción de obra nueva', 9),
    ('Terraza',            'casa-barcelona.svg', 'Terraza del apartamento en Roma', 10),
    ('Salón',              'casa-madrid-4.svg',  'Salón amueblado del apartamento en Roma', 10),
    ('Garaje',             'casa-madrid-2.svg',  'Interior del garaje doble con dos plazas', 11),
    ('Local',              'casa-madrid-3.svg',  'Interior del local en esquina de Montmartre', 12);

-- Mensajes cruzados: UsuDestino es siempre el dueño del anuncio
INSERT INTO Mensajes (TMensaje, Texto, Anuncio, UsuOrigen, UsuDestino, FRegistro) VALUES
    (1, '¿Sigue disponible el chalet? ¿Tiene plaza de garaje?',              1, 1, 2, '2026-09-25 10:00:00'),
    (3, 'Le ofrezco 330.000 € por el chalet.',                               1, 5, 2, '2026-09-26 12:30:00'),
    (2, 'Me gustaría visitar el ático este sábado por la mañana.',           2, 3, 1, '2026-09-22 09:15:00'),
    (1, '¿Cuántos metros cuadrados tiene la terraza?',                       2, 4, 1, '2026-09-21 20:40:00'),
    (1, '¿Se admiten mascotas en el ático?',                                 2, 2, 1, '2026-09-23 17:05:00'),
    (2, '¿Podría enseñarme el piso el martes por la tarde?',                 3, 1, 3, '2026-09-28 16:00:00'),
    (3, 'Estoy interesada en la finca. ¿Aceptaría 400.000 €?',               4, 1, 4, '2026-10-01 11:11:00'),
    (1, '¿El estudio tiene ascensor?',                                       5, 2, 1, '2026-10-03 13:20:00'),
    (1, '¿El local tiene licencia de cafetería?',                            6, 4, 3, '2026-10-05 18:00:00'),
    (2, 'Quería ver la plaza de garaje mañana.',                             7, 3, 2, '2026-10-18 08:30:00'),
    (1, '¿La oficina se puede alquilar en lugar de comprar?',                8, 2, 4, '2026-11-02 10:45:00'),
    (2, 'Quiero visitar la promoción de obra nueva con mi pareja.',          9, 4, 1, '2026-11-12 19:00:00'),
    (1, '¿El apartamento está disponible desde enero?',                     10, 5, 2, '2026-11-20 09:50:00'),
    (3, 'Le ofrezco 30.000 € por el garaje.',                               11, 1, 3, '2026-11-25 12:00:00');

INSERT INTO Solicitudes (Anuncio, Texto, Nombre, Email, Direccion, Telefono, Color, Copias, Resolucion, Fecha, IColor, IPrecio, FRegistro, Coste) VALUES
    (2, 'Folleto para repartir en el barrio.', 'María López', 'maria.lopez@ejemplo.es',
     'Calle Mayor 10, 2º A, 03001, Alicante, Alicante, España', '600111222', '#1e5aa8', 2, 300, '2026-10-10', TRUE, TRUE, '2026-10-01 10:00:00', 45.00),
    (1, NULL, 'Paco Ruiz', 'paco.ruiz@ejemplo.es',
     'Calle de Alcalá 100, 28009, Madrid, Madrid, España', NULL, '#000000', 1, 150, NULL, FALSE, TRUE, '2026-10-05 17:30:00', 20.00);

-- =====================================================================================
-- Usuario para conectarse desde las páginas web: SOLO permisos de manipulación de datos
-- (SELECT, INSERT, UPDATE, DELETE) sobre pibd. Nunca se usa "root" desde PHP.
-- La contraseña tiene que coincidir con la de config/config.ini.
-- (En MySQL, que no tiene CREATE OR REPLACE USER, se usaría DROP USER IF EXISTS + CREATE USER.)
-- =====================================================================================
-- CREATE OR REPLACE USER (MariaDB): lo crea o, si ya existe, lo vuelve a crear con esta contraseña
CREATE OR REPLACE USER 'wwwdata'@'localhost' IDENTIFIED BY 'Nexo_wwwdata_26';
GRANT SELECT, INSERT, UPDATE, DELETE ON pibd.* TO 'wwwdata'@'localhost';
FLUSH PRIVILEGES;
