-- >>> Reforzar las relaciones de comentarios, respuestas, reacciones y votos
-- El preparador debe comprobar previamente que no existan referencias huérfanas.

ALTER TABLE comentarios_noticias
    ADD UNIQUE KEY uq_comentarios_id_noticia (id, Idnoticia),
    ADD KEY idx_comentarios_parent_noticia (parent_id, Idnoticia),
    ADD CONSTRAINT fk_comentarios_noticia
        FOREIGN KEY (Idnoticia) REFERENCES Noticias (Idnoticia)
        ON DELETE CASCADE,
    ADD CONSTRAINT fk_comentarios_padre
        FOREIGN KEY (parent_id, Idnoticia) REFERENCES comentarios_noticias (id, Idnoticia)
        ON DELETE CASCADE;

ALTER TABLE reacciones_comentarios
    ADD CONSTRAINT fk_reacciones_comentario
        FOREIGN KEY (Idcomentario) REFERENCES comentarios_noticias (id)
        ON DELETE CASCADE;

ALTER TABLE votos_noticias
    ADD CONSTRAINT fk_votos_noticia
        FOREIGN KEY (Idnoticia) REFERENCES Noticias (Idnoticia)
        ON DELETE CASCADE;
