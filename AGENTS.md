# Instrucciones de trabajo para Saint Cine

Portal PHP de cine y series con MySQL (`mysqli`), JavaScript y CSS. Consultar [README.md](README.md) para conocer el proyecto y su instalación.

## Flujo de trabajo

- Leer [MEMORY.md](MEMORY.md) para continuar desde el paso actual y respetar el plan acordado.
- Revisar [AUDITORIA.md](AUDITORIA.md) cuando se necesite el inventario técnico o las evidencias previas.
- Trabajar en una rama secundaria, actualmente `rediseno-moderno`. Evitar commits y pushes en `main` o `master`.
- Al completar una mejora solicitada, crear un commit claro. Hacer push únicamente cuando el usuario lo solicite.
- Actualizar la documentación que corresponda a los cambios realizados.

## Código y arquitectura

- Escribir código directo, sencillo y fácil de entender. Usar nombres claros y comentarios de sección `// >>> Título` o `<!-- >>> Título -->` en las zonas nuevas o modificadas.
- Introducir Clean Architecture gradualmente, por caso de uso. Mantener el dominio y la aplicación independientes de MySQL, HTTP y las vistas.
- Definir puertos para las dependencias externas y sus adaptadores en infraestructura. Los módulos actuales están en `app/contenido/`, `app/obras/` y `app/criticas/`.
- Conservar las entradas web de usuario y administración y reutilizar las reglas comunes.
- Mantener las rutas públicas y contratos existentes salvo que el cambio solicitado requiera modificarlos. El orden de subnoticias se comparte entre administración y detalle público. Las escrituras relacionadas se agrupan en transacciones y la limpieza de medios se hace tras confirmar, preservando los archivos compartidos.
- Usar las funciones de sesión y acceso de `php/acceso.php` para las entradas editoriales. Crear noticias exige `CrearNoticia` o `Responsable` con asignación en `Visualizacion`; editar exige autoría y permiso vigente. Solo responsables gestionan invitaciones.
- Usar consultas preparadas, sesión, permisos y protección CSRF en las escrituras administrativas. Para administrar obras se exige `Responsable` de todos los géneros anteriores y nuevos; guardar datos y relaciones en una transacción.
- Mantener el diseño actual durante las fases funcionales. Los ajustes de portada se limitan a `index.php` y `estilo/index-modern.css` bajo `.portada`, salvo petición expresa.

## Base de datos y seguridad

- Mantener `Visualizacion` como relación entre usuario y categoría. El tipo de publicación se guarda en `Noticias.tipo_contenido`.
- Distinguir `Obras.tipo` (película o serie), los géneros en `ObrasCategorias` y el tipo editorial en `Noticias.tipo_contenido`. Una crítica por usuario y obra, con puntuación del 1 al 10.
- Una crítica nueva o editada queda pendiente. Solo las aprobadas forman el promedio público. Moderar requiere Responsable de todos los géneros de la obra y la versión de crítica revisada.
- Versionar las migraciones SQL en `database/migrations/` y aplicar primero los cambios en una base aislada.
- Requerir autorización explícita y acceso adecuado para migrar o escribir en la base habitual.
- Guardar las credenciales locales fuera de Git. Excluir sesiones, datos privados, volcados reales y archivos temporales.

## Verificación

- Revisar la sintaxis de PHP con `php -l archivo.php` y el diff con `git diff --check`.
- Prueba del caso de uso: `php tests/CrearPublicacionTest.php`.
- Integración de altas: `python3 tests/ProbarAltas.py`.
- Casos de uso del catálogo: `php tests/CatalogoObrasTest.php`; añadir el nombre de una base de pruebas del paso 6 para comprobar MySQL en solo lectura.
- Gestión de obras: `php tests/GestionObrasTest.php`.
- Críticas y moderación: `php tests/CriticasTest.php`.
- Modelo del catálogo: `php tests/ProbarModeloObras.php` (crea una base nueva con datos ficticios).
- Web de pruebas: `python3 tests/PrepararWebPruebas.py` (incluye el catálogo ficticio, medios de muestra y ambas migraciones).
- Mantenimiento editorial: `python3 tests/VerificarMantenimiento.py <acceso.json> --salida <carpeta>` con Playwright, Chromium visible y copia nueva.
- Accesos y roles: `python3 tests/VerificarAccesos.py <acceso.json> --salida <carpeta>` con Playwright, Chromium visible y copia nueva.
- Recorrido integrado del paso 7: `python3 tests/VerificarPaso7.py <acceso.json> --salida <carpeta>`, con Playwright y Chromium visible, en una copia recién creada.
- Las dos herramientas Python crean bases nuevas con datos ficticios. Consultar [tests/README.md](tests/README.md) y la auditoría para su uso y alcance.
- Registrar resultados reales, incidencias y pasos pendientes en los documentos correspondientes.
