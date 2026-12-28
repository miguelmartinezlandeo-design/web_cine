-- >>> Catálogo común para películas y series
CREATE TABLE Obras (
    Idobra INT NOT NULL AUTO_INCREMENT,
    titulo VARCHAR(200) NOT NULL,
    tipo ENUM('pelicula', 'serie') NOT NULL,
    sinopsis TEXT NOT NULL,
    fecha_estreno DATE DEFAULT NULL,
    director VARCHAR(150) DEFAULT NULL,
    duracion INT DEFAULT NULL,
    temporadas INT DEFAULT NULL,
    poster VARCHAR(500) DEFAULT NULL,
    trailer VARCHAR(500) DEFAULT NULL,
    fecha_creacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (Idobra),
    INDEX idx_obras_tipo (tipo),
    CONSTRAINT chk_obras_tipo CHECK (tipo IN ('pelicula', 'serie')),
    CONSTRAINT chk_obras_duracion CHECK (duracion IS NULL OR duracion > 0),
    CONSTRAINT chk_obras_temporadas CHECK (
        temporadas IS NULL OR (tipo = 'serie' AND temporadas > 0)
    )
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- >>> Una obra puede pertenecer a varios géneros existentes
CREATE TABLE ObrasCategorias (
    Idobra INT NOT NULL,
    Idcategoriap INT NOT NULL,
    PRIMARY KEY (Idobra, Idcategoriap),
    INDEX idx_obras_categorias_genero (Idcategoriap, Idobra),
    FOREIGN KEY (Idobra) REFERENCES Obras(Idobra) ON DELETE CASCADE,
    FOREIGN KEY (Idcategoriap) REFERENCES Categoriaprincipal(Idcategoriap)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- >>> Una publicación puede hablar de una o varias obras
CREATE TABLE NoticiasObras (
    Idnoticia INT NOT NULL,
    Idobra INT NOT NULL,
    PRIMARY KEY (Idnoticia, Idobra),
    INDEX idx_noticias_obras_obra (Idobra),
    FOREIGN KEY (Idnoticia) REFERENCES Noticias(Idnoticia) ON DELETE CASCADE,
    FOREIGN KEY (Idobra) REFERENCES Obras(Idobra) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- >>> Opinión y puntuación del público, una por usuario y obra
CREATE TABLE Criticas (
    Idcritica INT NOT NULL AUTO_INCREMENT,
    Idobra INT NOT NULL,
    Idusuario INT NOT NULL,
    titulo VARCHAR(150) NOT NULL,
    opinion TEXT DEFAULT NULL,
    puntuacion TINYINT NOT NULL,
    estado ENUM('pendiente', 'aprobada', 'rechazada') NOT NULL DEFAULT 'pendiente',
    fecha_creacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    fecha_actualizacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (Idcritica),
    UNIQUE KEY uq_criticas_obra_usuario (Idobra, Idusuario),
    INDEX idx_criticas_estado (Idobra, estado),
    CONSTRAINT chk_criticas_puntuacion CHECK (puntuacion BETWEEN 1 AND 10),
    CONSTRAINT chk_criticas_estado CHECK (estado IN ('pendiente', 'aprobada', 'rechazada')),
    FOREIGN KEY (Idobra) REFERENCES Obras(Idobra) ON DELETE CASCADE,
    FOREIGN KEY (Idusuario) REFERENCES Usuarios(Idusuario)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
