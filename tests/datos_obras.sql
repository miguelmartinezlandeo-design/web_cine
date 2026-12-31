-- >>> Datos ficticios para una base nueva de pruebas del paso 6
INSERT INTO Usuarios (Idusuario, Apellidos, Nombre, Alias, contrasena) VALUES
    (1, 'Pruebas', 'Editor', 'editor_ficticio', 'sin-acceso'),
    (2, 'Pruebas', 'Lector', 'lector_ficticio', 'sin-acceso'),
    (3, 'Pruebas', 'Ana', 'ana_ficticia', 'sin-acceso');

INSERT INTO Categoriaprincipal (Idcategoriap, nombre) VALUES
    (1, 'Terror'), (2, 'Comedia'), (3, 'Ficcion');
INSERT INTO Categorias (Idcategoria, nombre, descripcion, Idcategoriap) VALUES
    (1, 'Terror', 'Género ficticio', 1),
    (2, 'Comedia', 'Género ficticio', 2),
    (3, 'Ficcion', 'Género ficticio', 3);
INSERT INTO Visualizacion (Idcategoria, Idcategoria1, Idusuario) VALUES
    (1, 1, 1), (2, 2, 1), (3, 3, 1), (4, 1, 2), (5, 2, 3);

-- >>> Permisos ficticios para probar la administración del catálogo
INSERT INTO Privilegios (Idusuario, privilegio, Idcategoria) VALUES
    (1, 'Responsable', 1), (1, 'Responsable', 2), (1, 'Responsable', 3),
    (2, 'CrearNoticia', 1), (3, 'Responsable', 2);

INSERT INTO Obras (Idobra, titulo, tipo, sinopsis, fecha_estreno, director, duracion, temporadas) VALUES
    (1, 'La última señal', 'pelicula', 'Una señal misteriosa llega desde una estación abandonada.', '2025-03-10', 'Dirección ficticia A', 98, NULL),
    (2, 'Risas de medianoche', 'pelicula', 'Una noche de aventuras y situaciones absurdas.', '2025-05-21', NULL, 105, NULL),
    (3, 'Órbita perdida', 'pelicula', 'Una expedición explora un sistema solar desconocido.', '2024-09-11', NULL, 110, NULL),
    (4, 'Ecos del bosque', 'serie', 'Un pueblo investiga extraños acontecimientos.', '2026-01-15', NULL, 45, 2),
    (5, 'Vecinos imposibles', 'serie', 'Una comunidad afronta situaciones cómicas.', '2025-06-02', NULL, 30, 3),
    (6, 'Horizonte remoto', 'serie', 'Una tripulación busca un nuevo hogar.', '2025-11-08', NULL, 50, 1);

INSERT INTO ObrasCategorias (Idobra, Idcategoriap) VALUES
    (1, 1), (1, 3), (2, 2), (3, 3), (4, 1), (5, 2), (5, 3), (6, 3);

INSERT INTO Noticias (Idnoticia, Idcategoria, Titulo, Descrititulo, Texto, Idusuario, tipo_contenido) VALUES
    (1, 1, 'Estreno de La última señal', 'Noticia de muestra', 'Publicación ficticia del catálogo.', 1, 'noticia'),
    (2, 1, 'Evaluación de La última señal', 'Evaluación de muestra', 'Publicación ficticia del catálogo.', 1, 'evaluacion'),
    (3, 2, 'Dos comedias para recordar', 'Retrospectiva de muestra', 'Publicación ficticia sobre una película y una serie.', 1, 'retrospectiva'),
    (4, 3, 'Noticia general de cine', 'Sin obra asociada', 'Ejemplo de una publicación que no necesita ficha de obra.', 1, NULL);
INSERT INTO NoticiasObras (Idnoticia, Idobra) VALUES (1, 1), (2, 1), (3, 2), (3, 5);

INSERT INTO Criticas (Idobra, Idusuario, titulo, opinion, puntuacion, estado) VALUES
    (1, 2, 'Una buena historia', 'Opinión ficticia', 8, 'aprobada'),
    (1, 3, 'Muy entretenida', 'Opinión ficticia', 9, 'aprobada'),
    (1, 1, 'Pendiente de revisión', 'Opinión ficticia', 1, 'pendiente'),
    (4, 2, 'Gran comienzo', 'Opinión ficticia', 7, 'aprobada'),
    (5, 3, 'Divertida', 'Opinión ficticia', 9, 'aprobada'),
    (6, 3, 'Crítica rechazada de muestra', NULL, 2, 'rechazada');
