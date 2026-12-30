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
| 5 | Separación gradual con Clean Architecture | En curso: alta, mantenimiento editorial, catálogo, críticas, borrado editorial y visitas |
| 6 | Diseño del modelo de películas, series y críticas, migraciones y datos ficticios | Validado en base aislada |
| 7 | Implementación de las nuevas funcionalidades | Completado, fases 7.1 a 7.6 verificadas |
| 8 | Verificación de flujos completos y permisos | 8.1 a 8.6 verificadas; límites multimedia registrados |
| 9 | Diseño visual y experiencia de usuario | Fases 9.1 a 9.7 completadas; rutas públicas y privadas verificadas en copias aisladas |

## Decisiones vigentes

- Rama de trabajo `fase-9-diseno-responsive`, código sencillo y comentarios `>>>` en las secciones modificadas. Seguir [AGENTS.md](AGENTS.md). El PR #1 permanece sin cambios.
- Mantener `Visualizacion` para la relación usuario-categoría. Los tipos `noticia`, `evaluacion` y `retrospectiva` se guardan en `Noticias.tipo_contenido`. Las publicaciones anteriores permanecen sin clasificar hasta su revisión.
- Organizar Clean Architecture gradualmente. `app/contenido/`, `app/obras/` y `app/criticas/` contienen casos de uso, puertos y adaptadores; las entradas públicas y administrativas conservan sus rutas y componen esos módulos.
- En la continuación actual se extrajeron el borrado transaccional del árbol de comentarios y el contador de visitas a casos de uso y puertos en `app/contenido/`. Sus adaptadores MySQL mantienen las comprobaciones y la semántica previas.
- La base habitual conserva su esquema y datos, verificados durante el paso 6. Las pruebas utilizan bases ficticias independientes.
- El catálogo comparte `Obras` para películas y series. `ObrasCategorias` permite varios géneros por obra y `NoticiasObras` vincula publicaciones. `Criticas` admite una valoración del 1 al 10 por usuario y obra.
- La fase 9 añade una capa visual pública responsive y estado accesible al menú compartido. La verificación observada y sus límites están registrados al final de este documento y en [AUDITORIA.md](AUDITORIA.md).
- Dirección visual acordada y aplicada en la cabecera y el pie: tonos oscuros con acento amarillo, marca tipográfica “SAINT CINE”, enlaces visibles en escritorio y páginas públicas claras. El pie lleva Inicio, Catálogo y Cuenta.

## Verificación acumulada

- Altas de los tres tipos desde ambas rutas, con imagen y categoría, verificadas por HTTP y MySQL. Rollback comprobado ante fallo de foto.
- Chromium confirmó login, altas, subnoticia con imagen, filtros, paginación, cierre de sesión, comentario y like. La última revisión confirmó además edición de noticia y respuesta a comentario.
- Incidencias pendientes: edición de subnoticia y guardado de vídeo no concluyeron en la automatización. Se detectó un error JavaScript por acceso a un elemento nulo. La vista estrecha se revisó a anchos efectivos de 480 y 520 px, quedan pendientes los anchos exactos menores y otras funciones no cubiertas.
- Copia navegable registrada: [portal de pruebas](http://localhost:54005/ov1/index.php), base `Noticias_pruebas_68193bd4553c`. Para preparar otra instancia, seguir [tests/README.md](tests/README.md).

## Resultado del paso 6

- Migración `002_crear_obras_y_criticas.sql` validada en `Noticias_pruebas_obras_41ef336f73`, base independiente con el esquema existente y datos ficticios.
- Seis obras (tres películas y tres series), ocho relaciones de género, cuatro relaciones de publicaciones y seis críticas. Los filtros de tipo y género, claves foráneas, puntuaciones y promedio de aprobadas pasaron las pruebas.
- Repetir con `php tests/ProbarModeloObras.php`. El resultado detallado está en [AUDITORIA.md](AUDITORIA.md).

## Resultado de la fase 7.1 — Arquitectura del catálogo

- Nuevo módulo `app/obras/` con entidad `Obra`, `TipoObra`, puerto `RepositorioObras`, casos `ListarObras`, `ListarGeneros`, `ConsultarObra` y adaptador `MySqlRepositorioObras`.
- `php tests/CatalogoObrasTest.php Noticias_pruebas_obras_41ef336f73` pasó 24 comprobaciones (7 aisladas, 17 con MySQL en modo lectura). Detalles en [AUDITORIA.md](AUDITORIA.md).

## Resultado de la fase 7.2 — Catálogo y filtros

- Nueva página pública `catalogo.php`, acceso desde la portada y filtros de tipo y género combinables mediante GET, usando los casos de uso existentes.
- Nueva [web de pruebas del catálogo](http://localhost:58623/ov1/catalogo.php), base `Noticias_pruebas_2cb88211d9a8`. El preparador web ahora incluye las migraciones 001 y 002 y los datos ficticios del catálogo.
- Chromium visible comprobó el acceso desde portada, diez combinaciones de filtros, recarga, limpieza y cinco entradas inválidas (HTTP 400). Las seis tablas originales verificadas durante la preparación conservaron datos y estructura. Capturas y alcance en [AUDITORIA.md](AUDITORIA.md).

## Resultado de la fase 7.3 — Fichas individuales

- Nueva página `obra.php?id=...`, enlazada desde el catálogo. Muestra datos, géneros, póster, tráiler y publicaciones relacionadas. `ConsultarObra` recupera también los vínculos de `NoticiasObras` mediante su puerto y adaptador.
- Web de pruebas actual: [ficha de La última señal](http://localhost:55087/ov1/obra.php?id=1), base `Noticias_pruebas_98c7df0cf810`. Póster y vídeo silencioso ficticios generados para la copia.
- Chromium visible verificó ficha de película y serie, reproducción local, enlaces a noticias, ausencia de medios/publicaciones y errores HTTP 400/404. Pruebas del catálogo y MySQL correctas. Conversión de enlaces YouTube verificada sin reproducir contenido externo. Evidencias en [AUDITORIA.md](AUDITORIA.md).

## Resultado de la fase 7.4 — Administración del catálogo

- `admin/obras.php` permite crear y editar películas/series, sus datos, rutas de medios, géneros y publicaciones relacionadas. Acceso desde ambos paneles. `GuardarObra`, `RepositorioGestionObras` y su adaptador aplican las reglas y guardan todo en una transacción.
- Permisos: `Responsable` de todos los géneros anteriores y nuevos. CSRF por sesión, comprobación al guardar y rollback ante referencias inválidas. Las publicaciones existentes pueden vincularse sin editar sus datos.
- Chromium visible verificó altas y ediciones de película y serie, fichas públicas, rollback, CSRF y accesos no autorizados. Prueba aislada del caso de uso: 11 comprobaciones correctas. Copia actual: [administración de obras](http://localhost:53349/ov1/admin/obras.php), base `Noticias_pruebas_1ae0859748aa`.

## Resultado de la fase 7.5 — Críticas, valoración y moderación

- Módulo `app/criticas/` con entidad, estados, casos de consulta/guardado/moderación, puerto y adaptador MySQL. Las fichas muestran críticas aprobadas y su promedio. El usuario registrado puede crear/actualizar una única crítica de 1 a 10 por obra; se guarda como pendiente.
- `admin/criticas.php` ofrece aprobación/rechazo con filtro de estado y permiso Responsable de todos los géneros de la obra. CSRF, permisos y comprobación de versión antes de moderar.
- 13 comprobaciones aisladas y 11 recorridos de Chromium visible correctos. MySQL confirmó una única crítica editada de 7/10 aprobada y una nueva de 6/10 rechazada; la obra 1 obtuvo 8/10 con dos aprobadas. Copia actual: [ficha de pruebas](http://localhost:53013/ov1/obra.php?id=1), base `Noticias_pruebas_a429ca357412`. Detalles en [AUDITORIA.md](AUDITORIA.md).

## Resultado de la fase 7.6 — Verificación conjunta

- 13 grupos de comprobaciones en Chromium visible correctos, desde filtros y fichas hasta alta editorial, administración, críticas, moderación y sesión. Catálogo y ficha comprobados a 390 px reales. Las pruebas PHP aisladas también pasaron.
- Corregidos el póster con prefijo `/ov1`, el aviso por invitación inexistente y el acceso JavaScript a un formulario ausente. No hubo errores JavaScript ni avisos PHP durante el recorrido final.
- MySQL confirmó las relaciones y valoraciones de las obras ficticias 7 y 8. Huella de todas las tablas originales idéntica antes y después. Copia actual: [ficha de pruebas](http://localhost:57191/ov1/obra.php?id=7), base `Noticias_pruebas_f33ff36fa69d`.
- Prueba integrada reproducible en `tests/VerificarPaso7.py`; evidencias y alcance en [AUDITORIA.md](AUDITORIA.md).

## Resultado de la fase 8.1 — Usuarios, sesiones y permisos

- Autenticación común en `php/acceso.php`, panel común en `app/vistas/panel_usuario.php`, cookies HttpOnly/SameSite, regeneración de sesión al autenticar y cierre con eliminación de cookie. Registro con invitación activa, alias no duplicado y sin asignación automática de permisos.
- Escritura editorial requiere `CrearNoticia` o `Responsable` y asignación de categoría para el alta. Editar, ordenar o borrar exige autoría y permiso vigente. Las nuevas escrituras protegidas usan CSRF. Solo responsables gestionan invitaciones.
- Chromium visible: 11 grupos correctos, incluidos login de ambas rutas, cierre de sesión, registro, roles, altas autorizadas e intentos de acceso ajeno. Las seis altas HTTP anteriores también pasaron. Base de pruebas `Noticias_pruebas_d4a42f4fc0e0`, [panel](http://localhost:35777/ov1/usuario/usuarioadmin.php). Evidencias en [AUDITORIA.md](AUDITORIA.md).
- **Antes de desplegar:** conciliar `Privilegios` con `Visualizacion` en la base habitual. Sus tres permisos registrados carecen de asignación correspondiente y el autor histórico con asignaciones no tiene esos permisos. No se concedieron roles ni se modificaron datos de esa base.

## Resultado de la fase 8.2 — Mantenimiento editorial

- Módulo de contenido ampliado con `MantenimientoPublicaciones`, su puerto y adaptador MySQL. Alta de subnoticias, edición, ordenación y borrado mantienen los datos relacionados en transacciones. La limpieza de archivos se realiza después del commit y solo sobre rutas editoriales locales sin referencias.
- Orden manual de subnoticias común en administración y detalle público; las nuevas van al final. Botones Subir/Bajar disponibles sin la biblioteca de arrastre. Las noticias mantienen su criterio previo de orden. Borrado definitivo con confirmación; conserva obras y críticas.
- Nueve grupos de pruebas correctos en Chromium visible, con comprobación directa de MySQL y archivos. Rollback simulado de una foto conservó los datos y medios anteriores. Copia actual: [panel de edición](http://localhost:46733/ov1/admin/adminmodificar/modificar.php?categoria=1&noticia=1), base `Noticias_pruebas_9d00f4e0737b`.
- Prueba reproducible `tests/VerificarMantenimiento.py`. La edición de subnoticias y la consistencia del orden quedaron verificadas. Detalles en [AUDITORIA.md](AUDITORIA.md).

## Resultado de la fase 8.3 — medios de subnoticias

- Se amplió el reproductor compartido para mostrar imágenes, vídeos locales y YouTube en detalle público y vistas de administración. Se añadieron formatos locales MP4, WebM, OGG/OGV, mejoras de accesibilidad y carga diferida de imágenes e iframes.
- Los formularios de alta y edición permiten subir imágenes y vídeos locales; la subida comprueba extensión y MIME detectado. Los enlaces de YouTube se interpretan con una lista de hosts admitidos y validación del identificador.
- Pasaron la sintaxis PHP, comprobaciones JavaScript con Node, pruebas PHP existentes y la comprobación de renderizado por CLI.
- Chromium visible comprobó alta de imagen PNG y vídeo WebM desde administración, y YouTube desde la segunda ruta. Imagen cargada y WebM reproducido con avance de `currentTime`; el iframe usa `youtube-nocookie` y el ID esperado, sin reproducir YouTube externo.
- Se rechazaron URL inválida y archivo falso con extensión WebM. Se comprobó edición de imagen a vídeo, borrado desde el editor, limpieza del archivo y persistencia de relaciones en MySQL. No se capturaron errores JavaScript.
- MP4 sintético H.264 se subió, persistió y reprodujo en Chromium visible. El aviso de incompatibilidad quedó oculto durante la reproducción.
- OGG y OGV Theora se subieron, pero Chromium informó tipo no reproducible y no los reprodujo. El servidor respondió HTTP 200 con `video/ogg`; el enlace de descarga alternativo también respondió HTTP 200 para ambos.
- Base aislada `Noticias_pruebas_d905f873a2d7`, [detalle público](http://localhost:58281/ov1/mostrarnoticia.php?id=MQ==). El preparador confirmó que las seis tablas originales no cambiaron. Pasaron 17 comprobaciones en `php tests/MediosSubnoticiaTest.php`.
- Captura del aviso: `/home/miguel/.codex/visualizations/2026/12/25/01a2aeb0-b0b0-72e3-afdf-db2b1c021c8e/fase-83/aviso-incompatibilidad.png`.

## Resultado de la fase 8.4 — interacciones de noticias

- `tests/VerificarInteracciones.py` pasó 38 comprobaciones HTTP y MySQL con cuatro workers sobre la copia `Noticias_pruebas_ca9974d099e9` (`/tmp/cinefilo-web-9xvqq3f1`, [portal de pruebas](http://localhost:46519/ov1/)). Por instrucción del usuario, esta fase no usó navegador visible; queda pendiente la prueba conjunta de navegador para 8.6.
- Se verificaron comentarios y respuestas, validaciones y CSRF, clientes con cookies distintas desde la misma IP, límite de tres, concurrencia de comentarios/votos/reacciones, permisos y borrado con limpieza. Se conservaron las fechas preexistentes y el preparador confirmó que seis tablas originales no cambiaron.
- Las restricciones anónimas combinan IP y cookie según el flujo existente; una cookie distinta no garantiza que sea una persona distinta ni evita abuso coordinado. Evidencias y cobertura en [AUDITORIA.md](AUDITORIA.md).

## Resultado de la fase 8.5 — cierre de sesión y registro

- `logout/logout.php` solo acepta POST con CSRF. Los formularios de salida envían el token vigente; GET devuelve 405, CSRF inválido 403, y el cierre invalida la sesión anterior.
- Registro valida la entrada y responde sin exponer errores SQL. La migración `003_unique_usuario_alias.sql` agrega un índice único para cerrar la carrera entre registros simultáneos. El preflight de solo lectura encontró cero grupos de alias duplicados; la migración se aplicó únicamente en la copia de pruebas.
- `tests/VerificarSeguridad.py` pasó 30 comprobaciones HTTP/MySQL, incluida concurrencia de registros (un solo alias), intentos XSS/IDs, rollback de voto, las dos rutas de alta con imágenes/archivos, PNG válido/JPG falso, logout GET/CSRF/sesión. Copia `Noticias_pruebas_7f417b9d013a` (`/tmp/cinefilo-web-gvt8r_6_`, [portal de pruebas](http://localhost:58903/ov1/)). Por instrucción del usuario no se usó navegador visible; queda para 8.6.
- Regresión: `tests/VerificarInteracciones.py` pasó 38/38 en una copia separada (`Noticias_pruebas_4bf733fb1a66`). `tests/ProbarAltas.py` adaptada pasó seis altas, permisos y rollback en `Noticias_pruebas_d0cd3e172f20`; se conservó la huella de las seis tablas originales.
- La base habitual se consultó en modo lectura: 44 comentarios sin noticia, 12 votos sin noticia y 0 reacciones sin comentario. No se modificaron datos ni se aplicaron migraciones allí. Antes del despliegue, respaldar, conciliar los huérfanos con revisión manual y revisar permisos/migraciones; no borrar registros automáticamente. La migración 003 sigue pendiente en la base habitual.

## Siguientes acciones

### Resultado de la fase 8.6 — recorrido integral

- Suites de regresión: `VerificarPaso7.py` pasó en `Noticias_pruebas_2d5207536612`; `VerificarAccesos.py` pasó 11 grupos en `Noticias_pruebas_86447d360b43`; `VerificarMantenimiento.py` pasó 9 grupos en `Noticias_pruebas_17ec7d1bff33`. `VerificarInteracciones.py` pasó 38/38 y `VerificarSeguridad.py` 30/30 en copias aisladas; `ProbarAltas.py` completó seis altas, permisos y rollback. También pasaron `ProbarModeloObras.py`, `CatalogoObrasTest.php`, `CrearPublicacionTest.php`, `GestionObrasTest.php`, `CriticasTest.php` y `MediosSubnoticiaTest.php`.
- Chromium visible comprobó el catálogo, ficha, edición/moderación, accesos, mantenimiento editorial, comentario/respuesta/reacción/voto y detalle móvil a 360/390 px. El WebM avanzó `currentTime`; el iframe de YouTube usó `youtube-nocookie` sin reproducción externa. No se registraron errores JavaScript en las capturas del catálogo e interacciones.
- **MP4 y OGG/OGV no se volvieron a reproducir durante 8.6** porque los clips sintéticos temporales ya no estaban disponibles. La verificación anterior de 8.3 confirma MP4 H.264 reproducible y OGG/OGV Theora no compatibles con Chromium, con descarga alternativa. Para repetir 8.6 deben regenerarse los clips o reutilizarse fixtures versionados.
- Evidencias en `/home/miguel/.codex/visualizations/2026/12/25/01a2aeb0-b0b0-72e3-afdf-db2b1c021c8e/paso86-*`. Copia visible `Noticias_pruebas_2d5207536612`, [portal local](http://localhost:46655/ov1/). Los preparadores confirmaron que las seis tablas originales permanecieron intactas.

Playwright para Python está instalado en `/home/miguel/.local/share/saintcine-playwright`; usar `/home/miguel/.local/share/saintcine-playwright/bin/python` para las pruebas visibles. Chromium se conecta mediante CDP a `/snap/bin/chromium`.

### Pendientes de la base habitual antes de despliegue

La anotación anterior corresponde al cierre de 8.6 y quedó superada el 2026-12-30: se aplicaron 001/002/003 a `Noticias` con respaldo verificado y se añadieron las 50 obras DEMO y sus relaciones. El 2026-12-30, tras autorización, se eliminaron en una transacción 44 comentarios huérfanos, sus 19 reacciones y 12 votos huérfanos; antes se guardó una copia privada en `/tmp/ov1-huerfanos-20261230-203724-14a2be/filas.json`. La verificación posterior encontró cero filas huérfanas en esos vínculos.

El 2026-12-30, con autorización, se aplicó `005_integridad_interacciones.sql` a la base habitual `Noticias` después de crear y comprobar `/tmp/ov1-respaldo-20261230-212612-cb7a40/Noticias.sql`. La prueba aislada confirmó que se rechazan referencias inválidas y que comentarios, respuestas, reacciones y votos dependientes se eliminan en cascada. La verificación posterior del migrador encontró las cuatro claves, cero referencias inválidas y ninguna migración pendiente.

La comprobación de Apache encontró `.git/HEAD`, el índice de `.git/`, `tests/`, documentos Markdown y CSV servidos con HTTP 200; `database/` dio 403. `php/config.php` y `php/db_credentials.php` respondieron HTTP 200 sin contenido porque PHP los ejecuta. Apache tiene `AllowOverride None`, así que `.htaccess` no resolvería el acceso. La configuración acotada está en `deploy/apache/saintcine-security.conf`; pasó `apache2ctl -t -C Include ...`. No se pudo instalar en `/etc/apache2` porque el usuario del proceso no tiene permisos de escritura ni `sudo` sin interacción. Instalación pendiente de ejecutar con `sudo bash deploy/apache/install-saintcine-security.sh` y luego comprobar estados HTTP.

Permisos pendientes: se confirmaron `CrearNoticia` para usuario 2 en Terror y Ficción, y `Responsable` para usuario 3 en Comedia. Ambos carecen de filas `Visualizacion`; el usuario 1 tiene nueve asignaciones en Terror, Comedia y Ficción, pero ninguna fila de `Privilegios`. No se cambiaron permisos. `Visualizacion` sigue activa: `Noticias.Idcategoria` referencia esa tabla y el código editorial la usa junto con `Privilegios`. Conservarla hasta reemplazar de forma planificada el vínculo y sus usos; decidir después si se crearán las asignaciones necesarias para usuarios 2 y 3.

La primera auditoría de las 50 obras DEMO fue de solo lectura. Las 50 se enlazan una a una con noticias existentes, tienen año 2025 y `director = 'Dirección ficticia DEMO'`; las duraciones son placeholders (90–129). Los títulos de obra reproducen titulares de las noticias, no títulos canónicos. Los 50 pósteres coinciden con la primera foto de su noticia y los 50 tráileres con su primer ID de YouTube válido; los 50 archivos locales de póster existen. Esto verifica procedencia y presencia, no que todos los medios correspondan al título. Inventario: [CATALOGO_DEMO_INVENTARIO.csv](CATALOGO_DEMO_INVENTARIO.csv). No se modificaron las obras. La base anterior a la integración tenía noticias y medios, mientras las 50 filas `Obras` DEMO se añadieron al incorporar el catálogo. No hay un token TMDb configurado; los cruces oficiales quedan pendientes de acceso de lectura.

El cierre funcional de 8.6 en la copia no certifica reglas del servidor Apache ni el bloqueo web de `.git`, `database` y `tests`.

El paso 8 queda funcionalmente verificado con la limitación explícita de que MP4/OGG/OGV no se repitieron en el recorrido 8.6. Después continuar con el diseño final (paso 9).

La revisión básica del paso 2 se ha cerrado para avanzar. Mantener registradas las incidencias de la auditoría y retomarlas durante las fases de estabilización y verificación.

## Integración de la base antigua en la copia de pruebas — 2026-12-29

- Se integró la base habitual `Noticias` en `Noticias_pruebas_2d5207536612`, manteniendo el origen sin cambios. Se conservaron los perfiles y el valor del campo de credencial originales; sus IDs se reasignaron para convivir con las cuentas ficticias. Las categorías de subpublicación y los IDs de visualización también se mapearon para no mezclar los nombres distintos.
- La base resultante tiene 70 noticias (50 reales y 20 de muestra), 7 usuarios (4 reales y 3 ficticios), 58 obras (8 ficticias y 50 fichas DEMO), 58 relaciones noticia-obra, 96 comentarios y 8 críticas. Cada noticia real está clasificada como evaluación, tiene una obra DEMO relacionada y un comentario aprobado de exactamente dos líneas.
- Se mantuvieron los 44 comentarios antiguos sin noticia y 12 votos antiguos sin noticia, sin asociarlos con artículos de muestra. La integración inicial usó medios de muestra en las fichas DEMO; la corrección del 29-12-2026 los conectó con la foto y el identificador de YouTube de cada reseña.
- Ejecución: `php tests/IntegrarDatosPruebas.php --aplicar`. La simulación, copia temporal y verificación pasaron. `php tests/VerificarDatosIntegrados.php Noticias_pruebas_2d5207536612` pasó los filtros, géneros, ficha y comentarios. También pasaron las pruebas aisladas de catálogo, gestión de obras, críticas, publicaciones y medios.
- Los volcados privados de origen y destino quedaron en `/tmp/ov1-integracion-20261229-144106-fa433e/`, fuera de Git. La base habitual no se migró. Su esquema obsoleto y las migraciones 001/002/003 continúan pendientes; no aplicar esos cambios allí todavía.
- La web de prueba sigue respondiendo en [Catálogo](http://localhost:46655/ov1/catalogo.php). La reseña con comentario DEMO está en [El Resplandor](http://localhost:46655/ov1/mostrarnoticia.php?id=ODc=); la consulta HTTP respondió 200 y encontró el comentario.

## Corrección de fotos y vídeos — 2026-12-29

- Se aplicó `database/migrations/004_enlazar_medios_integrados.sql` solo en `Noticias_pruebas_2d5207536612`. Cada ficha DEMO toma el primer `FotosP.Foton` y el primer ID de YouTube `Subnoticiafoto.foto` de su noticia relacionada. La base habitual `Noticias` se mantuvo sin cambios.
- Las 20 noticias de muestra permanecen en la copia, pero con fecha anterior a las reseñas reales e imágenes distintas. La portada muestra primero las 50 reseñas reales, sin cambiar `index.php`. `PrepararWebPruebas.py` también asigna imágenes distintas a sus 19 publicaciones ficticias.
- `php tests/IntegrarDatosPruebas.php --actualizar-medios` pasó en una copia de ensayo; con `--aplicar` guardó el respaldo `/tmp/ov1-integracion-20261229-151746-6f818f/` y actualizó el destino. `php tests/VerificarDatosIntegrados.php Noticias_pruebas_2d5207536612` pasó 16 comprobaciones. Pasaron `CatalogoObrasTest.php`, `GestionObrasTest.php`, `CriticasTest.php`, `CrearPublicacionTest.php` y `MediosSubnoticiaTest.php`.
- `tests/VerificarMediosIntegrados.py` pasó en Chromium visible: portada con fotos cargadas, ficha DEMO con póster y reproductor YouTube, y detalle de noticia con su reproductor original. Las capturas están en `/home/miguel/.codex/visualizations/2026/12/25/01a2aeb0-b0b0-72e3-afdf-db2b1c021c8e/paso-medios-integrados/`; no se inició reproducción.
- La copia web integrada está disponible en [Catálogo](http://localhost:46655/ov1/catalogo.php). Para abrirla hay que usar la copia de código asociada a la base integrada, no `PrepararWebPruebas.py`, que crea otra base ficticia e independiente.

## Resultado de la fase 9 — diseño visual responsive

- Rama `fase-9-diseno-responsive`; PR #1 permanece sin cambios. Se añadió `estilo/saintcine-public.css`, scopes de página en `index.php`, `catalogo.php`, `obra.php` y `mostrarnoticia.php`, y atributos/estado accesible para el menú compartido en `app/vistas/cabecera.php`.
- Pasaron `php -l` en los cinco PHP modificados y `git diff --check`.
- Chromium visible revisó 15 vistas en `http://localhost:46656/ov1/`, conectado a `Noticias_pruebas_2d5207536612` en solo lectura: portada, catálogo, catálogo filtrado, ficha y detalle de noticia a 1440, 768 y 390 px. Todas respondieron HTTP 200; no se observó documento más ancho que el viewport ni imágenes rotas en la muestra visible.
- El menú cambió `aria-expanded` de false a true y cerró/restauró false con segundo clic, clic exterior y Escape. Escape devolvió el foco al botón. En 390 px, el carril desplazable avanzó `scrollLeft` de 0 a 61 con gesto táctil simulado y rueda; el arrastre con ratón no fue concluyente. El filtro Terror permaneció activo y Siguiente conservó `menubar=1`; Catálogo quedó completo y separado de Siguiente.
- No se enviaron formularios ni se escribieron bases; la copia solo tuvo transacciones de lectura. El 404 de `/favicon.ico` correspondió a la raíz del servidor temporal, no a un recurso de la aplicación. El iframe de YouTube apareció blanco y no se validó reproducción externa.
- Evidencias: `/tmp/ov1-fase9-visual/evidencia-final/` y `/home/miguel/.codex/visualizations/2026/12/25/01a2aeb0-b0b0-72e3-afdf-db2b1c021c8e/fase9-responsive/`. Detalle en [AUDITORIA.md](AUDITORIA.md).

## Ajuste visual de cabecera y pie

- Se reemplazaron las imágenes anchas por una cabecera y un pie oscuros, con marca tipográfica “SAINT CINE” y acento amarillo. Las páginas públicas mantienen sus fondos claros.
- La navegación compartida muestra Inicio, Catálogo y Cuenta; las categorías se ocultan en la cabecera de portada para no duplicar la barra de filtros, y siguen disponibles dentro del menú móvil. En otras páginas públicas se muestran en la barra superior. El pie enlaza Inicio, Catálogo y Cuenta.
- Commit inicial: `ca83d2d` (`Rediseña cabecera y pie públicos`). Después de ese commit se añadieron clases de categoría, estado accesible dinámico del botón y ajustes al panel móvil. Quedaron cambios sin commit en `app/vistas/cabecera.php` y `estilo/saintcine-public.css`.
- Recorrido manual automatizado con Playwright/Chromium sobre copia temporal conectada en solo lectura a `Noticias_pruebas_2d5207536612`: escritorio 1440 px, portada y Catálogo; móvil 390 px, apertura del menú y cierre con Escape. Antes del último ajuste de alineación, se confirmó `aria-expanded` true/false, texto accesible Abrir/Cerrar, retorno del foco al botón, ancho del documento igual al viewport, cero imágenes rotas y cero errores JavaScript. Catálogo abrió con su título correcto. No se enviaron formularios ni se hicieron escrituras.
- La revisión detectó categorías repetidas en la portada y enlaces móviles demasiado centrados. Se corrigieron ambos problemas; el recorrido posterior confirmó categorías de cabecera ocultas en escritorio de portada, menú móvil alineado arriba, estado accesible y cierre con Escape. El informe está en la auditoría visual de rutas.
- La copia de código fue `/tmp/ov1-auditoria-ca83d2d/ov1/`, conectada a la base ficticia `Noticias_pruebas_2d5207536612`. El servidor y Chromium ya no están activos. No se dejó una ventana visible: Opera Browser Connector informó que no estaba conectado. Los cambios posteriores a `ca83d2d` siguen sin commit; no hacer push.

## Auditoría visual de rutas y acceso — 2026-12-29

- Revisadas en una copia de código temporal, conectada en solo lectura a la base aislada integrada `Noticias_pruebas_2d5207536612`: portada, catálogo, ficha, detalle, login y registro a 390, 768 y 1440 px. Las 18 vistas respondieron HTTP 200 y no tuvieron desbordamiento horizontal. No hubo errores JavaScript. Después de recorrer las 58 obras, el catálogo terminó con cero imágenes fallidas o pendientes.
- La cabecera pública oscura carga en las cuatro páginas públicas. El menú móvil abre, expone nombre accesible Abrir/Cerrar, muestra las categorías sin duplicar la barra de portada y Escape lo cierra devolviendo el foco al botón.
- Hallazgo prioritario: login y registro no cargan `estilo/saintcine-public.css` ni usan la clase `saintcine-public`. Su cabecera compartida sí queda en el DOM, pero sin estilo oscuro; la marca es un enlace azul por defecto y el nombre se parte en móvil. En login `cabecera.php` se incluye dentro de `<head>` antes del `<body>`, lo que produce HTML inválido que el navegador repara. Registro también tiene estructura incompleta: no define `lang`, título ni un `<body>` explícito.
- Panel de usuario y rutas de administración redirigen al login sin sesión. Su aspecto después de autenticar no se revisó porque no se inició sesión ni se escribió en formularios.
- El detalle de esta revisión y las capturas del login están en [AUDITORIA.md](AUDITORIA.md). El servidor de revisión está apagado.
- Los hallazgos de la auditoría inicial de login/registro y rutas privadas quedaron resueltos en las fases 9.3 y 9.6. `AGENTS.md` menciona `rediseno-moderno`, pero el checkout y la rama activa son `fase-9-diseno-responsive`.

## Plan de rediseño acordado — segunda etapa de la fase 9

Las ocho decisiones visuales del usuario quedan incorporadas al plan siguiente. Se mantiene la identidad Saint Cine, con cabecera y pie oscuros, acentos amarillos y contenido claro. La cabecera permanecerá visible al desplazarse, tendrá poco alto y el menú móvil será un panel lateral semitransparente que oscurezca suavemente el contenido detrás.

| Fase | Trabajo acordado | Criterio de aceptación | Estado |
| --- | --- | --- | --- |
| 9.1 | Unificar la cabecera, el pie y la navegación | Marco compartido en portada, catálogo, fichas, noticias, login y registro. Enlaces a Inicio, Películas, Series, Catálogo y Cuenta. | Completado; privado comprobado en 9.6 y 9.7 |
| 9.2 | Cabecera fija y menú móvil | Cabecera compacta que permanece arriba. Panel lateral semitransparente y fondo ligeramente oscurecido, con parte de la página visible detrás. Enlaces legibles, cierre con botón, toque exterior y Escape, y retorno del foco. | Implementado; verificado en Chromium |
| 9.3 | Login y registro | Tarjeta clara de formulario junto a una imagen cinematográfica en escritorio. En móvil se adapta a una columna y prioriza el formulario. Cabecera y pie coherentes con el resto del portal. | Completado; móvil y escritorio revisados |
| 9.4 | Portada | Carrusel de varias noticias destacadas con imágenes y títulos, controles de navegación accesibles mediante teclado y táctil. Conservar filtros de género y paginación. | Completado; controles e imágenes revisados |
| 9.5 | Catálogo, fichas y noticias | Cuadrícula de pósteres con título, género y puntuación real de las críticas aprobadas, indicando cuando no hay valoraciones. En fichas y noticias, imagen protagonista, datos a continuación y lectura cómoda. Mantener acceso a tráiler, artículos relacionados, críticas y comentarios. | Completado; datos y recorridos funcionales verificados |
| 9.6 | Panel de usuario y administración | Menú lateral con navegación clara, tarjetas de acceso y formularios modernos. Adaptar el panel también a pantallas estrechas manteniendo los permisos y destinos existentes. | Completado; usuario, catálogo y moderación revisados |
| 9.7 | Revisión integral y cierre | Chromium en escritorio, tablet y móvil (1440, 768, 390 y 320 px), incluidos navegación, menú, carrusel, carga de imágenes, formularios, sesión y rutas privadas con cuentas de pruebas. Registrar evidencias, incidencias y commits. | Completado; sin desbordamientos ni errores JavaScript |

### Punto de inicio

La fase 9 quedó completada el 2026-12-30 en `fase-9-diseno-responsive`. La demo interactiva de revisión está en [localhost:42979](http://localhost:42979/ov1/), con datos ficticios en una base aislada. Después se integró el catálogo de las noticias originales en la base habitual `Noticias`; el resultado y sus límites están al final de este documento y en [AUDITORIA.md](AUDITORIA.md).

### Resultado parcial de 9.1

- Cabecera y pie con estilos compartidos también en acceso y administración. Login y registro corrigen su estructura de documento. El menú incluye Películas y Series mediante los filtros del catálogo.
- Chromium sin interfaz revisó portada, catálogo, ficha, noticia, login, registro y login alternativo a 390 y 1440 px, 14 vistas HTTP 200 con cabecera y pie oscuros y sin desbordamiento horizontal. La comprobación usó una copia aislada con la base integrada de pruebas.
- Falta comprobar visualmente las páginas privadas autenticadas. La fase 9.2 completa el marco fijo y el menú móvil; su recorrido está documentado a continuación.

### Resultado de 9.2 — navegación responsive

- Cabecera compacta sticky a 8 px del borde superior en móvil y escritorio. El panel lateral tiene fondo `rgba(23, 23, 21, .88)`, blur y una capa de oscurecimiento al 25 %. El toque fuera cierra el panel sin activar el contenido que queda debajo; Escape lo cierra y devuelve el foco al botón.
- La navegación compartida marca la página activa con `aria-current`. Se retiraron el Inicio duplicado en la cabecera y los accesos repetidos a Cuenta y Catálogo de la barra de filtros de portada; esta conserva categorías y paginación.
- Chromium revisó ocho rutas —portada, catálogo general y filtrado, ficha, noticia, login y registro— a 390 y 1440 px: 16 vistas HTTP 200 con cabecera presente y sin errores JavaScript. A 390 px, la cabecera quedó a 8 px tras desplazar 600 px; se verificaron apertura, toque exterior, Escape, retorno del foco y estado activo de Películas. El login mostró el mismo panel y overlay. A 1440 px, la cabecera también quedó a 8 px tras desplazar la portada.
- Vista interactiva disponible en [la copia de pruebas local](http://127.0.0.1:49123/ov1/index.php). Capturas del menú en [móvil](/tmp/ov1-nav-menu.png) y [login](/tmp/ov1-nav-login.png). No se enviaron formularios ni se modificó ninguna base.

<!-- >>> Cierre visual responsive, fases 9.3 a 9.7 -->
### Resultado de 9.3 a 9.7 — rediseño completo

- Login y registro ahora usan una tarjeta clara junto a una imagen cinematográfica en escritorio y una composición de una columna en móvil. Ambas páginas tienen estructura HTML válida y conservan sus campos, rutas, sesiones y protección CSRF.
- Portada: carrusel horizontal de siete noticias destacadas, con imágenes, enlaces, controles anterior/siguiente y navegación con flechas de teclado. Se conservan filtros y paginación.
- Catálogo: tarjetas con título, géneros y promedio de críticas aprobadas, con texto explícito cuando no hay valoraciones. Géneros y valoraciones se cargan en dos consultas agrupadas. Fichas y noticias presentan primero la imagen protagonista y mantienen tráiler, publicaciones relacionadas, críticas y comentarios.
- Panel privado: navegación lateral compartida, tarjetas de tareas y formularios modernos en el panel, gestión de obras y moderación. Los enlaces y formularios mantienen sus rutas, nombres, permisos y tokens CSRF.
- Chromium revisó ocho rutas públicas a 320, 390, 768 y 1440 px: 32 respuestas HTTP 200, sin desbordamiento ni errores JavaScript, las siete imágenes del carrusel cargadas. Login, panel, administración de obras y moderación también se revisaron en esos cuatro anchos; los enlaces laterales no se recortan. Menú móvil, cierre con Escape, retorno del foco, login y herramientas administrativas pasaron.
- `VerificarPaso7.py`, `VerificarAccesos.py` y `VerificarMantenimiento.py` pasaron en tres bases ficticias separadas. Sus recorridos cubrieron filtros, fichas, críticas, CSRF, permisos, sesión, invitaciones, altas, ediciones, borrados y archivos compartidos. `ProbarAltas.py` pasó las dos entradas de escritura y comprobó que la huella original no cambió.
- Pasaron `CrearPublicacionTest.php`, `CatalogoObrasTest.php`, `GestionObrasTest.php`, `CriticasTest.php`, `php -l` en los PHP modificados y `git diff --check`. El catálogo MySQL de muestras del paso 6 también quedó validado.
- Capturas visuales: `/tmp/ov1-fase9-final/`. Los resultados completos están en [AUDITORIA.md](AUDITORIA.md); las pruebas conservaron sus capturas y resultados bajo `/tmp/ov1-fase9-pruebas/`.

## Integración del catálogo en la base habitual — 2026-12-30

- Se creó y comprobó el respaldo privado `/tmp/ov1-respaldo-20261230-111740-43e586/Noticias.sql` antes de escribir en MySQL. Directorio `0700`, volcado `0600`; el proceso de `mysqldump` terminó correctamente y el archivo contiene las seis tablas originales esperadas.
- `tests/MigrarCatalogoIntegrado.php` aplicó las migraciones 001, 002 y 003 a `Noticias` y transfirió únicamente las 50 obras DEMO enlazadas: 50 películas, 50 relaciones de género, 50 vínculos de noticias, 50 pósteres y 50 tráileres. Las 50 noticias existentes quedaron como `evaluacion`.
- Se conservaron las 50 noticias, 50 fotos, 50 subnoticias de vídeo y cuatro cuentas de la base habitual. No se copiaron las 20 publicaciones de muestra, las ocho obras ficticias, las cuentas ni los comentarios de prueba. Los 44 comentarios y 12 votos huérfanos anteriores permanecen sin cambios.
- La copia aislada `Noticias_pruebas_e9e8a930f180` recibió la misma migración con perfiles anonimizados. Chrome verificó allí las rutas públicas y privadas autenticadas a 320, 390, 768 y 1440 px. Después, Chromium comprobó la web conectada a `Noticias` en 32 vistas públicas: todas HTTP 200, marco oscuro en login y resto de páginas, cero desbordamientos, 50/50 pósteres cargados, un iframe YouTube y cero errores JavaScript. Las rutas privadas sin sesión redirigieron al login.
- Pasaron `CrearPublicacionTest.php`, `CatalogoObrasTest.php` (incluida lectura MySQL aislada), `GestionObrasTest.php` y `CriticasTest.php`. El simulador posterior informó cero migraciones pendientes.
- Queda como trabajo posterior revisar permisos antiguos y conciliar manualmente los huérfanos. No se hizo limpieza de esos registros ni se copiaron cuentas de pruebas.

## Limpieza conservadora del repositorio — 2026-12-30

- Confirmadas sin referencias de aplicación y retiradas dos hojas CSS antiguas, el fondo asociado, la vista de tres columnas, un helper de redimensionado sin llamadas y seis recursos gráficos antiguos o sin uso. Se quitó también `imagen/.DS_Store`.
- Se mantuvo la ruta de compatibilidad `app/paginas/indexmv.php`, que redirige a la portada y aparece en las pruebas de acceso. Se retiró `php/imagen1/` porque solo contenía directorios vacíos y no tenía referencias activas; ahora Git ignora los medios generados en `imagen/fotoserieypelis/noticia_*`. Se conservaron las credenciales locales, el volcado privado y los archivos de herramientas locales.
- Detalle de archivos retirados y criterios en [AUDITORIA.md](AUDITORIA.md). Se actualizaron el mapa de aplicación y el estado de migraciones en [README.md](README.md).

## Propuesta acordada para la fase 10 — evolución interactiva

El propietario definió diez decisiones sobre una futura experiencia de descubrimiento de cine. El plan completo se guarda en [PLAN_EVOLUCION.md](PLAN_EVOLUCION.md). Incluye las cuatro áreas editoriales, el feed vertical móvil, los cortos, las listas y las preferencias de usuario, los duelos con votos registrados, los rankings Elo por área, los torneos semanales, TMDb y el perfil con retos y estadísticas.

Se acordó planificar estas mejoras para más adelante. Al retomar, empezar por la fase 10.1 y revisar las dependencias, los permisos y las bases de pruebas. Los cambios funcionales y las migraciones de esta fase están pendientes.

La ampliación de [PLAN_EVOLUCION.md](PLAN_EVOLUCION.md#10-ampliación-del-plan--swipe-películas-vistas-y-perfil-de-gustos) recoge las diez respuestas de la segunda ronda de diseño. Se acordaron el feed vertical y un modo Swipe (derecha ya vista, izquierda todavía no vista), cuatro reacciones rápidas con opción de saltar, pestañas Descubrir/Vistas/Por ver/Mis gustos, arquetipo y gráficos a partir de diez obras valoradas, filtros para recuperar obras y deshacer acciones, fichas breves, recomendaciones con motivo y perfil privado con tarjeta compartible voluntariamente. El visionado, el interés y la opinión se mantendrán como señales independientes. Esta ampliación sigue pendiente de implementación.

## Demo visual de Swipe y perfil de gustos — 2026-12-30

- Se creó [prototipos/swipe-demo.html](prototipos/swipe-demo.html), una demo móvil autónoma con pósteres del proyecto. Incluye swipe izquierda/derecha, botones equivalentes, reacción rápida al marcar vista, guardado en Por ver, pestañas Vistas/Por ver/Mis gustos, deshacer y tarjeta de perfil con arquetipo y barras de preferencias.
- La demo usa diez señales de gusto ficticias y guarda solo las acciones locales en `localStorage`. No consulta ni modifica MySQL y no forma parte todavía del flujo de la web.
- Vista previa local de esta sesión: `http://127.0.0.1:39102/prototipos/swipe-demo.html?v=2`. Para abrirla más adelante, iniciar `php -S 127.0.0.1:39102 -t /var/www/html/ov1` y visitar esa ruta.
- Comprobaciones realizadas: parseo de JavaScript válido, HTML servido con HTTP 200 y pósteres solicitados desde la carpeta correcta. La automatización de Chromium no pudo ejecutarse porque el Chromium disponible depende de Snap, bloqueado en este entorno; Opera Browser Connector tampoco estaba conectado. Pendiente validar manualmente gestos y reacciones al revisar la demo.
- Siguiente paso: revisar el prototipo en móvil con el propietario, anotar ajustes visuales y de flujo, y solo después implementar fase 10.1 sobre la aplicación real.

## Plan futuro de integración de la demo con la web

El propietario manifestó que le gusta la demo de Swipe y solicitó planificar su integración con el Saint Cine existente. La sección [11 de PLAN_EVOLUCION.md](PLAN_EVOLUCION.md#11-integración-de-la-demo-swipe-con-el-portal-actual) detalla la portada híbrida, navegación móvil y escritorio, continuidad de noticias y fichas, rutas propuestas, tablas y campos MySQL, flujo de acciones personales, Clean Architecture y secuencia de entregas. Se propone adelantar el primer perfil de gustos a 10.6 junto a la personalización, antes de los duelos y torneos.

El trabajo sigue en planificación futura. La demo conserva su utilidad como referencia visual. Las migraciones, páginas, cambios funcionales y escrituras en MySQL están pendientes del inicio de la fase 10.

## Demo integral de la futura web

- El propietario pidió visualizar la web completa en móvil y escritorio antes de implementarla. Se creó [prototipos/saintcine-demo.html](prototipos/saintcine-demo.html), con portada, áreas, catálogo con búsqueda y filtros, fichas, noticias, cuenta, acceso, administración conceptual, feed, Swipe, biblioteca, perfil de gustos y duelos.
- La demo usa pósteres locales y datos de ejemplo. Guarda en `localStorage` las acciones de la biblioteca y los votos de muestra. El perfil, sus gráficos, el ranking y las noticias son ilustrativos. Las áreas de series y cortos muestran un estado vacío cuando no hay obras de ejemplo. El tráiler, la administración y el acceso representan flujos futuros.
- Chromium automatizado verificó a 390 y 1440 px portada, búsqueda, ficha, guardado, reacción de Swipe, biblioteca, perfil, voto de ejemplo, artículo y cuenta. A 320 px verificó menú, Escape, arrastres con puntero, deshacer y formulario de acceso de ejemplo. El estado de la base de datos no se consultó durante la demo.
- Vista previa local de esta sesión: `http://127.0.0.1:39103/prototipos/saintcine-demo.html`. El HTML puede abrirse desde el proyecto. El siguiente paso es recoger las impresiones del propietario sobre el diseño antes de iniciar la implementación del plan.

## Segunda versión de la demo integral – portada participativa

- El propietario expresó que le gusta el estilo y prefiere una portada corta que invite a jugar. Se actualizó el prototipo con Duelo de hoy, clasificación rápida Ya la vi / Todavía no / Guardar y un reto interactivo de tres preguntas por pistas. Se redujo el bloque editorial a dos noticias y se conservaron los accesos a las cuatro áreas y al catálogo.
- Los votos de ejemplo y las acciones de biblioteca se comparten entre portada y las secciones completas. Deshacer restaura acciones de biblioteca sin afectar los resultados del duelo o las respuestas al reto. Los aciertos, errores y resultados se guardan en el navegador.
- Chromium comprobó el nuevo recorrido a 320, 390 y 1440 px, la persistencia, la sincronización de estados y un arrastre lateral en la tarjeta de portada a 390 px con puntero. La altura de portada es de 1654 px en 390 px de ancho y 1176 px en 1440 px. La vista previa se abre en `http://127.0.0.1:39103/prototipos/saintcine-demo.html?v=3`.
- Las ideas adicionales de juegos y su orden futuro están en [PLAN_EVOLUCION.md, sección 12](PLAN_EVOLUCION.md#12-dos-opciones-de-portada-para-decidir-más-adelante). Son propuestas pendientes de validar. La fase 10 sigue pendiente de implementación.


## Comparación futura de las dos portadas

El propietario confirmó que le gustan ambas opciones y pidió conservarlas para elegir más adelante. La demo ahora permite alternar con un selector visible. `?portada=breve` muestra la portada participativa con duelo, tarjeta Ya la viste, reto corto, dos noticias y enlaces a las áreas. `?portada=amplia` muestra imagen protagonista, áreas, seis pósteres, tres noticias y acceso a Swipe. Las dos usan la navegación y el contenido del prototipo compartidos. La sección [12 de PLAN_EVOLUCION.md](PLAN_EVOLUCION.md#12-dos-opciones-de-portada-para-decidir-más-adelante) describe los bloques, su disposición móvil/escritorio y cómo compararlas. No se ha escogido la portada definitiva.

La alternancia se verificó con Chromium a 390 y 1440 px, sin desbordamiento ni errores JavaScript. El voto del duelo y la respuesta del reto se conservaron al cambiar de variante. La comparación queda pendiente de una decisión futura del propietario. La vista de esta sesión abre la opción participativa en `http://127.0.0.1:39103/prototipos/saintcine-demo.html?portada=breve#inicio` y la cinematográfica en `http://127.0.0.1:39103/prototipos/saintcine-demo.html?portada=amplia#inicio`.

## Refactorización de formularios y editor

- Las dos rutas para crear noticias comparten ahora `app/paginas/compartidas/grabar.php`. Las dos rutas para agregar subnoticias comparten `app/paginas/compartidas/subnoticiagregar.php`. Se conservaron las direcciones públicas y los procesadores respectivos; la página compartida de subnoticias usa consultas preparadas y la comprobación de autoría.
- `admin/adminmodificar/modificar.php` quedó como entrada del editor. `acciones.php` maneja escrituras y permisos, `datos.php` carga los datos de lectura y `vista.php` presenta el formulario. La limpieza de comentarios conserva sus bloqueos y su transacción.
- Se actualizó `tests/ProbarAltas.py` para que solo aplique la migración 001 si la estructura fuente no contiene `tipo_contenido`.
- Verificación: pasaron `CrearPublicacionTest.php`, `CatalogoObrasTest.php`, `GestionObrasTest.php`, `CriticasTest.php` y `MediosSubnoticiaTest.php`. `ProbarAltas.py` validó seis altas, rechazos, rollback y huella intacta de las seis tablas originales. `VerificarAccesos.py` y `VerificarMantenimiento.py` pasaron con Chromium y copias MySQL ficticias separadas.
- `php -l` pasó en los diez PHP nuevos o modificados y `git diff --check` no encontró errores. No se modificó la base habitual.
- Las consultas repetidas de portada y detalle se agruparon en el bloque documentado a continuación; ese candidato quedó resuelto.

## Consultas agrupadas de portada y detalle

- `index.php` obtiene una sola vez las categorías y restablece el cursor para reutilizarlas en el menú superior y en filtros. Carga en una consulta las fotos para el carrusel y el archivo; `app/vistas/2columnas.php` solo presenta los datos preparados.
- `mostrarnoticia.php` carga las subnoticias y sus medios antes del HTML. También carga comentarios aprobados, respuestas y conteos de reacciones en grupo. `renderComentario()` y `mostrarReacciones()` aceptan datos precargados y conservan la ruta de consulta individual usada por la respuesta AJAX de comentarios.
- Verificación: `VerificarInteracciones.py` pasó 38 verificaciones en `Noticias_pruebas_6003b9dbd353`. `VerificarPaso7.py` pasó en Chromium visible en `Noticias_pruebas_48dad68233a3`, incluidos catálogo, ficha, medios, filtros, permisos y comprobación de la huella de las tablas originales. Pasaron `php -l` en los cinco PHP tocados y `git diff --check`.
- La base habitual no se modificó. La siguiente revisión de arquitectura puede centrarse en registro/autenticación y en los modelos de lectura heredados, según la auditoría actual.

## Limpieza de guías de agentes

- Se eliminó `agentes/`, que contenía cinco guías de coordinación y subagentes con referencias a modelos antiguos. No había dependencias desde el código; se retiró su enlace y entrada del árbol de archivos en `README.md`.
- La carpeta oculta `.agents` está vacía y fuera de Git; se dejó como directorio local del entorno.
- Una búsqueda de referencias confirmó que las hojas de estilo, scripts y vistas principales restantes tienen uso. `app/paginas/indexmv.php` se conserva por compatibilidad y por una referencia en `tests/VerificarSeguridad.py`; los prototipos se conservan por el plan futuro. No se eliminaron imágenes porque varias se cargan desde datos de noticias y referencias de base de datos.
- No se identificó otro archivo o carpeta versionado que se pueda borrar con seguridad solo a partir de referencias estáticas.
