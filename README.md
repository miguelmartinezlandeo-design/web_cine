# Saint Cine

Saint Cine es un portal de cine y series que reúne noticias, evaluaciones, retrospectivas, imágenes y vídeos. Su objetivo es ofrecer una experiencia atractiva y sencilla, con participación del público mediante comentarios y likes y un área de administración para publicar y gestionar contenido.

## Funcionalidades

- Portada con noticias, categorías y paginación.
- Detalle de publicaciones con fotografías, subnoticias y medios.
- Comentarios, respuestas, reacciones, likes y contador de visitas.
- Inicio de sesión, registro por invitación y gestión de contenido con permisos por categoría.
- Edición, ordenación de subnoticias y eliminación editorial transaccional, conservando archivos compartidos.
- Clasificación de publicaciones como noticia, evaluación o retrospectiva, validada en una base de pruebas.

El modelo MySQL del catálogo de películas y series, sus géneros, publicaciones relacionadas y críticas está validado en una base aislada. El catálogo público permite filtrar por película, serie y género, y abrir fichas individuales con datos, tráiler y publicaciones relacionadas. El panel administrativo permite crear y editar obras, asignar géneros y relacionar publicaciones. Los usuarios registrados pueden escribir y actualizar una crítica por obra; los responsables aprueban o rechazan las críticas y las fichas calculan el promedio público de las aprobadas. La capa visual pública responsive de la fase 9 se revisó en Chromium visible; su alcance y límites están en [AUDITORIA.md](AUDITORIA.md).

## Tecnologías y arquitectura

PHP 8.1 o superior con `mysqli` y `mbstring`, MySQL, HTML, CSS y JavaScript. Se sirve localmente con Apache y puede probarse con el servidor integrado de PHP. No requiere un framework ni Composer.

Se está adoptando Clean Architecture de forma gradual. Se han separado los casos de uso de creación de publicaciones y del catálogo (listado, filtros, ficha, alta y edición) y de las críticas (consulta, guardado y moderación), con puertos y adaptadores MySQL.

```text
ov1/
├── app/
│   ├── contenido/           # Creación de publicaciones por capas
│   ├── obras/              # Catálogo y gestión de obras por capas
│   ├── criticas/           # Valoraciones y moderación por capas
│   ├── paginas/            # Páginas de la aplicación
│   ├── procesar/           # Procesadores web
│   └── vistas/             # Vistas compartidas
├── admin/                  # Gestión editorial y administración del catálogo
├── usuario/                # Cuenta, login y registro
├── php/                    # Configuración y utilidades
├── js/                     # Interacciones en navegador
├── estilo/                 # Hojas de estilo
├── imagen/                 # Recursos gráficos
├── database/migrations/    # Migraciones SQL
├── tests/                  # Pruebas y utilidades
└── agentes/                # Funciones y pautas de los subagentes del proyecto
```

La raíz contiene `index.php` (portada), `catalogo.php` (catálogo con filtros combinables), `obra.php` (ficha individual) y `mostrarnoticia.php` (detalle editorial).

## Preparación local

1. Disponer de Apache, PHP con las extensiones `mysqli` y `mbstring` y MySQL.
2. Servir este directorio como `/ov1` (por ejemplo, `/var/www/html/ov1`).
3. Copiar la plantilla `php/db_credentials.example.php` a `php/db_credentials.php` y configurar la conexión local.
4. Disponer del esquema existente de la base `Noticias`. El repositorio incluye migraciones incrementales, pero todavía carece de un esquema completo de instalación desde cero.
5. Abrir [el portal local](http://localhost/ov1/index.php).

Las migraciones 001, 002, 003 y 005 se aplicaron en la base local `Noticias` después de crear respaldos privados. La 005 añade claves foráneas para comentarios, respuestas, reacciones y votos; su prueba aislada verificó también las eliminaciones en cascada. Se integraron 50 fichas DEMO con sus publicaciones y medios. Sus metadatos siguen pendientes de verificación antes de publicarse como catálogo definitivo; los permisos heredados también siguen pendientes. Los comentarios, reacciones y votos huérfanos se limpiaron el 2026-12-30. La configuración Apache de protección está preparada en `deploy/apache/`; su instalación requiere privilegios de administrador. No se incluye un esquema completo para instalar desde cero.

## Pruebas

```bash
php tests/CrearPublicacionTest.php
python3 tests/ProbarAltas.py
php tests/ProbarModeloObras.php
php tests/CatalogoObrasTest.php
php tests/GestionObrasTest.php
php tests/CriticasTest.php
python3 tests/PrepararWebPruebas.py
```

Las herramientas Python requieren Python 3. La prueba de integración, la del modelo de obras y el preparador web requieren acceso MySQL para crear bases nuevas con datos ficticios. El preparador web aplica las migraciones que hagan falta (001, 002, 003 y 005), añade obras ficticias con medios de muestra y abre un servidor PHP local con URL y cuenta de pruebas. `CatalogoObrasTest.php` también admite como argumento el nombre de una base aislada del paso 6 para verificar el adaptador MySQL. Consultar la [guía de pruebas](tests/README.md).

La verificación conjunta del catálogo se puede repetir con `tests/VerificarPaso7.py` en una copia web nueva, utilizando Playwright y Chromium visible. Las instrucciones están en la [guía de pruebas](tests/README.md).

Las pruebas de cuentas y permisos se pueden repetir con `tests/VerificarAccesos.py` y las de mantenimiento editorial con `tests/VerificarMantenimiento.py` en copias web nuevas.

La fase 8.4 se comprobó con 38 verificaciones HTTP y MySQL en cuatro workers usando `tests/VerificarInteracciones.py`; esta fase no abrió un navegador visible. El recorrido conjunto del portal en navegador queda para la fase 8.6. Consulta la [guía de pruebas](tests/README.md) para repetir las comprobaciones.

La fase 8.6 completó el recorrido funcional conjunto en Chromium visible y las regresiones HTTP/MySQL en bases aisladas. Los resultados y el límite de reproducción OGG/OGV se documentan en [AUDITORIA.md](AUDITORIA.md). Para Playwright de Python, usa `/home/miguel/.local/share/saintcine-playwright/bin/python`.

La fase 8.5 se comprobó con 30 verificaciones HTTP/MySQL, incluidos registro simultáneo y logout con CSRF. Para repetirla en una copia aislada, ejecuta `python3 tests/PrepararWebPruebas.py` y después `python3 tests/VerificarSeguridad.py /tmp/cinefilo-web-<identificador>/acceso.json`. La migración 003 de alias únicos se aplica solo a la copia. La base habitual tiene migraciones pendientes y filas huérfanas en comentarios/votos que requieren revisión manual y respaldo antes de cualquier cambio.

Las regresiones `VerificarInteracciones.py` (38/38) y `ProbarAltas.py` adaptada (seis altas, permisos y rollback) también pasaron en copias separadas; las seis tablas originales conservaron su huella en la prueba de altas.

La fase 9 pasó `php -l` en los cinco PHP modificados y `git diff --check`. Chromium visible revisó 15 vistas (portada, catálogo, filtrado, ficha y detalle de noticia a 1440, 768 y 390 px) en una copia MySQL de solo lectura. En todas hubo HTTP 200, no se observó desbordamiento horizontal del documento y no hubo imágenes rotas en la muestra visible. El gesto de arrastre con ratón no fue concluyente y el iframe de YouTube se vio blanco; la reproducción externa no se validó. Evidencias y límites en [AUDITORIA.md](AUDITORIA.md) y [tests/README.md](tests/README.md).

La primera refactorización de mantenimiento editorial conserva las dos rutas de alta y comparte sus vistas. El editor largo ahora separa entrada, acciones, consultas de lectura y presentación. Pasaron las pruebas unitarias, las altas HTTP y los recorridos Playwright de permisos y mantenimiento en bases aisladas; el detalle está al final de [AUDITORIA.md](AUDITORIA.md).

La siguiente parte agrupó las consultas de fotos de portada y los medios del detalle, junto con comentarios y reacciones, antes de renderizar. Pasaron `VerificarInteracciones.py` y el recorrido Chromium `VerificarPaso7.py` en bases de prueba separadas; la base habitual conservó su huella.

## Documentación y planificación

- [AGENTS.md](AGENTS.md) — instrucciones de desarrollo y reglas del repositorio.
- [AUDITORIA.md](AUDITORIA.md) — inventario técnico, hallazgos y evidencias.
- [MEMORY.md](MEMORY.md) — plan acordado, decisiones y siguiente paso.
- [PLAN_EVOLUCION.md](PLAN_EVOLUCION.md) — fase futura de descubrimiento, duelos, catálogo ampliado y participación de la comunidad.
- [agentes/README.md](agentes/README.md) — funciones de coordinación, programación, navegador y documentación.
