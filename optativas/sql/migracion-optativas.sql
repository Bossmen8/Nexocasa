-- =====================================================================================
-- PRÁCTICAS OPTATIVAS - Cambio en la base de datos (para una base de datos creada con la práctica 9/10)
--
-- El diagrama de barras de la página principal cuenta las fotos subidas en los últimos 7 días, pero la
-- tabla Fotos no guardaba cuándo se añadió cada foto. Se añade la columna FRegistro (igual que en
-- Anuncios y Mensajes): se rellena sola con la fecha y hora actuales en cada INSERT, así que las páginas
-- existentes (respuesta-anadir-foto.php) no hay que cambiarlas.
--
-- A las fotos que ya existían se les pone la fecha de publicación de su anuncio (es la mejor
-- aproximación que tenemos de cuándo se subieron).
--
-- Cómo usarlo: en phpMyAdmin, selecciona la base de datos (pibd en XAMPP, if0_..._pibd en el hosting)
-- → pestaña "SQL" → pega este fichero → "Continuar". No borra ningún dato.
-- (Hay que hacerlo con el usuario root / el del panel del hosting: wwwdata no tiene permiso ALTER.)
-- =====================================================================================

ALTER TABLE Fotos
    ADD COLUMN FRegistro TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    ADD KEY idx_fotos_fregistro (FRegistro);

UPDATE Fotos f
  JOIN Anuncios a ON a.IdAnuncio = f.Anuncio
   SET f.FRegistro = a.FRegistro;
