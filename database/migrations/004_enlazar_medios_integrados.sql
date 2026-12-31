-- >>> Enlazar medios reales en la copia aislada de pruebas
-- Esta migración solo actualiza filas existentes; no cambia el esquema.

-- >>> Usar la foto de la noticia relacionada en cada ficha DEMO.
UPDATE Obras AS o
JOIN NoticiasObras AS no ON no.Idobra = o.Idobra
JOIN (
    SELECT Idnoticia, MIN(IdFoto) AS IdFoto
    FROM FotosP
    GROUP BY Idnoticia
) AS primera_foto ON primera_foto.Idnoticia = no.Idnoticia
JOIN FotosP AS foto ON foto.IdFoto = primera_foto.IdFoto
SET o.poster = foto.Foton
WHERE o.titulo LIKE 'DEMO %';

-- >>> Usar el primer identificador de YouTube de la noticia relacionada.
UPDATE Obras AS o
JOIN NoticiasObras AS no ON no.Idobra = o.Idobra
JOIN (
    SELECT s.Idnoticia, MIN(sf.nsfoto) AS nsfoto
    FROM subnoticias AS s
    JOIN Subnoticiafoto AS sf ON sf.Idsubnoticias = s.Idsubnoticias
    WHERE sf.foto REGEXP '^[A-Za-z0-9_-]{11}$'
    GROUP BY s.Idnoticia
) AS primer_video ON primer_video.Idnoticia = no.Idnoticia
JOIN Subnoticiafoto AS video ON video.nsfoto = primer_video.nsfoto
SET o.trailer = video.foto
WHERE o.titulo LIKE 'DEMO %';

-- >>> Dejar las publicaciones ficticias detrás de las noticias importadas.
SET @ov1_fecha_real_mas_antigua = (
    SELECT MIN(Fecha)
    FROM Noticias
    WHERE Idnoticia BETWEEN 87 AND 136
);

UPDATE Noticias
SET Fecha = DATE_SUB(@ov1_fecha_real_mas_antigua, INTERVAL 1 SECOND)
WHERE Idnoticia BETWEEN 1152 AND 1171;

-- >>> Evitar que las publicaciones ficticias repitan la misma foto.
WITH fotos_reales AS (
    SELECT
        foto.Foton,
        ROW_NUMBER() OVER (ORDER BY foto.IdFoto) AS numero
    FROM FotosP AS foto
    JOIN Noticias AS noticia ON noticia.Idnoticia = foto.Idnoticia
    WHERE noticia.Idnoticia BETWEEN 87 AND 136
),
fotos_prueba AS (
    SELECT
        foto.IdFoto,
        ROW_NUMBER() OVER (ORDER BY foto.Idnoticia) AS numero
    FROM FotosP AS foto
    JOIN Noticias AS noticia ON noticia.Idnoticia = foto.Idnoticia
    WHERE noticia.Idnoticia BETWEEN 1152 AND 1171
),
asignacion AS (
    SELECT prueba.IdFoto, foto_real.Foton
    FROM fotos_prueba AS prueba
    JOIN fotos_reales AS foto_real ON foto_real.numero = prueba.numero
)
UPDATE FotosP AS foto_prueba
JOIN asignacion ON asignacion.IdFoto = foto_prueba.IdFoto
SET foto_prueba.Foton = asignacion.Foton;
