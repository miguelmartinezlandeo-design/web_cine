# Memoria del proyecto Saint Cine

Documento de continuidad. Resume el plan vigente, los acuerdos y la siguiente tarea. El historial detallado y los resultados de las pruebas se conservan en [AUDITORIA.md](AUDITORIA.md).

## Objetivo

Construir un portal atractivo de cine y series, con noticias, vídeos, críticas y participación del público. Mejorar primero la funcionalidad y la arquitectura, y al final el diseño visual.

## Plan y progreso

| Paso | Trabajo | Estado |
| --- | --- | --- |
| 1 | Inventario de páginas, roles, tablas y funciones | Completado |
| 2 | Alcance funcional y revisión en navegador | Cerrado por decisión del usuario, con incidencias registradas |
| 3 | Estabilización de filtros y flujos administrativos | Implementado (`bb34d6f`) |
| 4 | Tipo de publicación separado de categoría | Validado en base aislada (`ac859ac`, `05fb9bd`) |
| 5 | Primera separación con Clean Architecture | Alta de publicaciones validada (`e5f6a01`, `05fb9bd`) |
| 6 | Diseño del modelo de películas, series y críticas, migraciones y datos ficticios | Validado en base aislada |
| 7 | Implementación de las nuevas funcionalidades | Siguiente paso |
| 8 | Verificación de flujos completos y permisos | Pendiente |
| 9 | Diseño visual y experiencia de usuario | Pendiente |

## Decisiones vigentes

- Rama de trabajo `rediseno-moderno`, código sencillo y comentarios `>>>` en las secciones modificadas. Seguir [AGENTS.md](AGENTS.md).
- Mantener `Visualizacion` para la relación usuario-categoría. Los tipos `noticia`, `evaluacion` y `retrospectiva` se guardan en `Noticias.tipo_contenido`. Las publicaciones anteriores permanecen sin clasificar hasta su revisión.
- Organizar Clean Architecture gradualmente. El módulo `app/contenido/` contiene el caso de uso de alta, su dominio, puerto y adaptador MySQL, compartidos por ambas entradas web.
- La base habitual conserva su esquema y datos, verificados durante el paso 6. Las pruebas utilizan bases ficticias independientes.
- El catálogo comparte `Obras` para películas y series. `ObrasCategorias` permite varios géneros por obra y `NoticiasObras` vincula publicaciones. `Criticas` admite una valoración del 1 al 10 por usuario y obra.
- Mantener el diseño actual hasta el paso 9. Revisar los permisos y las funciones pendientes en la verificación posterior.

## Verificación acumulada

- Altas de los tres tipos desde ambas rutas, con imagen y categoría, verificadas por HTTP y MySQL. Rollback comprobado ante fallo de foto.
- Chromium confirmó login, altas, subnoticia con imagen, filtros, paginación, cierre de sesión, comentario y like. La última revisión confirmó además edición de noticia y respuesta a comentario.
- Incidencias pendientes: edición de subnoticia y guardado de vídeo no concluyeron en la automatización. Se detectó un error JavaScript por acceso a un elemento nulo. La vista estrecha se revisó a anchos efectivos de 480 y 520 px, quedan pendientes los anchos exactos menores y otras funciones no cubiertas.
- Copia navegable registrada: [portal de pruebas](http://localhost:54005/ov1/index.php), base `Noticias_pruebas_68193bd4553c`. Para preparar otra instancia, seguir [tests/README.md](tests/README.md).

## Resultado del paso 6

- Migración `002_crear_obras_y_criticas.sql` validada en `Noticias_pruebas_obras_41ef336f73`, base independiente con el esquema existente y datos ficticios.
- Seis obras (tres películas y tres series), ocho relaciones de género, cuatro relaciones de publicaciones y seis críticas. Los filtros de tipo y género, claves foráneas, puntuaciones y promedio de aprobadas pasaron las pruebas.
- Repetir con `php tests/ProbarModeloObras.php`. El resultado detallado está en [AUDITORIA.md](AUDITORIA.md).

## Siguiente acción — Paso 7

1. Preparar los casos de uso del catálogo y sus puertos y adaptadores MySQL.
2. Añadir a la web los filtros combinables de película/serie y género, fichas de obras y sus publicaciones relacionadas.
3. Implementar la creación y edición del catálogo en administración y las críticas y puntuaciones del público registrado.
4. Validar estos recorridos en una copia web con la migración aplicada y continuar con el paso 8.


La revisión básica del paso 2 se ha cerrado para avanzar. Mantener registradas las incidencias de la auditoría y retomarlas durante las fases de estabilización y verificación.
