-- >>> Paso 4: separar el tipo de publicación de la categoría
-- Ejecutar una sola vez en la base de desarrollo antes de probar las altas.
-- Las noticias existentes quedan en NULL porque su tipo no se puede deducir
-- de forma fiable a partir de la relación Visualizacion.

ALTER TABLE Noticias
    ADD COLUMN tipo_contenido ENUM('noticia', 'evaluacion', 'retrospectiva')
    NULL DEFAULT NULL
    AFTER Texto;
