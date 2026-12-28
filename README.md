# Saint Cine

Saint Cine es un portal de cine y series que reúne noticias, evaluaciones, retrospectivas, imágenes y vídeos. Su objetivo es ofrecer una experiencia atractiva y sencilla, con participación del público mediante comentarios y likes y un área de administración para publicar y gestionar contenido.

## Funcionalidades

- Portada con noticias, categorías y paginación.
- Detalle de publicaciones con fotografías, subnoticias y medios.
- Comentarios, respuestas, reacciones, likes y contador de visitas.
- Inicio de sesión, registro por invitación y gestión de contenido.
- Clasificación de publicaciones como noticia, evaluación o retrospectiva, validada en una base de pruebas.

El proyecto evoluciona hacia un catálogo de películas y series con críticas y mejores herramientas de gestión. El diseño visual final forma parte de una fase posterior.

## Tecnologías y arquitectura

PHP con `mysqli`, MySQL, HTML, CSS y JavaScript. Se sirve localmente con Apache y puede probarse con el servidor integrado de PHP. No requiere un framework ni Composer.

Se está adoptando Clean Architecture de forma gradual. El primer caso de uso separado es la creación de publicaciones.

```text
ov1/
├── app/
│   ├── contenido/           # Dominio, aplicación, puertos e infraestructura
│   ├── paginas/            # Páginas de la aplicación
│   ├── procesar/           # Procesadores web
│   └── vistas/             # Vistas compartidas
├── admin/                  # Gestión editorial
├── usuario/                # Cuenta, login y registro
├── php/                    # Configuración y utilidades
├── js/                     # Interacciones en navegador
├── estilo/                 # Hojas de estilo
├── imagen/                 # Recursos gráficos
├── database/migrations/    # Migraciones SQL
└── tests/                  # Pruebas y utilidades
```

La raíz contiene `index.php` (portada) y `mostrarnoticia.php` (detalle).

## Preparación local

1. Disponer de Apache, PHP con la extensión `mysqli` y MySQL.
2. Servir este directorio como `/ov1` (por ejemplo, `/var/www/html/ov1`).
3. Copiar la plantilla `php/db_credentials.example.php` a `php/db_credentials.php` y configurar la conexión local.
4. Disponer del esquema existente de la base `Noticias`. El repositorio incluye migraciones incrementales, pero todavía carece de un esquema completo de instalación desde cero.
5. Abrir [el portal local](http://localhost/ov1/index.php).

La migración `001_add_tipo_contenido_to_noticias.sql` está verificada en desarrollo y queda pendiente en la base habitual. Antes de probar las altas, usar la copia aislada que incluye la migración.

## Pruebas

```bash
php tests/CrearPublicacionTest.php
python3 tests/ProbarAltas.py
python3 tests/PrepararWebPruebas.py
```

Las dos últimas herramientas requieren Python 3 y acceso MySQL para crear bases nuevas con datos ficticios. La última abre un servidor PHP local e indica la URL y la cuenta de pruebas. Consultar la [guía de pruebas](tests/README.md).

## Documentación y planificación

- [AGENTS.md](AGENTS.md) — instrucciones de desarrollo y reglas del repositorio.
- [AUDITORIA.md](AUDITORIA.md) — inventario técnico, hallazgos y evidencias.
- [MEMORY.md](MEMORY.md) — plan acordado, decisiones y siguiente paso.
