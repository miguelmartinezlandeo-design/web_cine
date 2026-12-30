# Auditoría técnica de Saint Cine

Este documento conserva el inventario original, las observaciones técnicas y las evidencias de las pruebas realizadas durante los pasos 1 a 5. Las referencias a tareas pendientes dentro de los apartados históricos corresponden al momento de cada revisión. El estado vigente y el próximo paso se consultan en [MEMORY.md](MEMORY.md).

## Última revisión en Chromium

La revisión del paso 2 se cerró por decisión del propietario del proyecto. El último recorrido amplió las comprobaciones en la copia de pruebas.

| Comprobación | Resultado |
| --- | --- |
| Login y edición de título y texto de noticia | Correctos, con persistencia en detalle público |
| Respuesta a un comentario | Correcta, visible bajo el comentario tras recargar |
| Portada en vista estrecha, menú y filtro | Correctos en los anchos efectivos de 520 y 480 px |
| Detalle y formulario en vista estrecha | Correctos a 480 px efectivos, sin desbordamiento detectado |
| Edición de subnoticia | Pendiente de repetir: el campo estaba oculto y la automatización agotó el tiempo de espera |
| Subida de vídeo | Pendiente de repetir: la automatización no consiguió pulsar el botón de guardado. La revisión de código también identificó una lista de extensiones que excluye WebM en el editor |
| JavaScript | Se capturó `Cannot read properties of null (reading 'addEventListener')` |

La prueba de vídeo quedó inconclusa antes del envío. Las dimensiones efectivas difirieron de los 390 y 360 px solicitados al navegador, por lo que queda pendiente comprobar esos anchos exactos. Los resultados detallados y capturas están en el directorio local `paso2-ampliado` de las evidencias de Codex.

La base habitual sigue pendiente de migración según el último estado registrado. Se mantiene la copia aislada para futuras comprobaciones.

## Inventario y auditoría originales

### Portal de noticias (Cinéfilo)

## Qué contiene este repositorio

Aplicación web PHP tradicional para publicar noticias sobre películas y series. PHP genera las páginas y consulta MySQL con `mysqli`; JavaScript mejora las interacciones mediante `fetch`; el CSS está organizado por página o área. No hay framework, gestor de dependencias ni PHPUnit; existe una prueba PHP independiente para el caso de uso de creación.

## Preparación local

1. Servir este directorio como `/ov1` en Apache/PHP con la extensión `mysqli` habilitada.
2. Copiar `php/db_credentials.example.php` como `php/db_credentials.php` y poner las credenciales locales. El archivo real está ignorado por Git.
3. Configurar la base `Noticias` y las tablas/columnas que consulta el código. No guardar volcados con datos reales. Las migraciones seguras y revisadas se guardan en `database/migrations/`.
4. `php/config.php` abre `$conn`, define `ROOT_PATH` y `BASE_URL` (`/ov1/`) y fija `utf8mb4`. Si se cambia la ubicación de despliegue, revisar estas dos constantes y las rutas absolutas usadas por algunos scripts.

## Mapa de la aplicación

| Área | Archivos principales | Responsabilidad |
| --- | --- | --- |
| Portada | `index.php`, `estilo/index-modern.css` | Lee `sigue` y `menubar`, consulta categorías/noticias, muestra la noticia principal y el archivo en tarjetas. Incluye paginación de dos bloques y carril horizontal de categorías. |
| Ruta heredada de portada | `app/paginas/indexmv.php` | Conservada por compatibilidad: valida filtros y redirige a `index.php`. Ya no mantiene una implementación ni estilos separados. |
| Detalle de noticia | `mostrarnoticia.php` | Lee el `id` codificado, presenta noticia, foto, visitas, subnoticias y comentarios. Carga `js/core.js`. |
| Vistas compartidas | `app/vistas/cabecera.php`, `pie.php`, `2columnas.php` | Cabecera/menú, pie y tarjetas del archivo de noticias. La cabecera también contiene el JS del menú móvil. |
| Cuenta | `usuario/usuario.php`, `registro.php`, `usuarioadmin.php` | Inicio de sesión, registro por invitación y administración de invitaciones. Usa sesiones PHP y contraseñas verificadas con `password_verify`; el registro guarda hashes con `password_hash`. |
| Administración/editor | `admin/`, `admin/adminmodificar/`, `app/paginas/` | Formularios y acciones para crear/editar noticias y subnoticias, asociar fotos/videos y ordenar elementos. Hay rutas antiguas y rutas bajo `app/paginas` con responsabilidades parcialmente duplicadas. |
| Procesamiento | `app/procesar/` | Endpoints para comentarios, votos, reacciones y creación de contenido; varios responden JSON para el navegador. |
| Contenido compartido | `app/contenido/` | Primer módulo con dominio, aplicación, puertos e infraestructura. El caso de uso de creación no conoce MySQL directamente. |
| Pruebas | `tests/CrearPublicacionTest.php` | Comprobación independiente de la validación del caso de uso con un repositorio falso, sin escribir en MySQL. |
| Lógica común | `php/` | Configuración, renderizado de comentarios y medios, visitas, censura de palabras y utilidades para imágenes. |
| Navegador | `js/`, `script/` | Módulos ES para votos/comentarios/respuestas/reacciones y scripts PHP que imprimen JS compartido para páginas antiguas y formularios. |
| Recursos | `imagen/`, `estilo/` | Logo, imágenes de noticias, fondos e identidad visual. |

## Inventario funcional observado

- **Público:** portada y filtros por categoría; tarjetas de noticias; detalle de noticia; fotos, videos locales y YouTube; contador de visitas; likes/dislikes de noticias; comentarios, respuestas y reacciones a comentarios.
- **Cuentas:** inicio de sesión, registro con código de invitación, sesión PHP y pantalla de administración de invitaciones.
- **Administración/editor:** creación de noticias y subnoticias, carga de imagen principal y medios, edición de noticias/subnoticias, reordenamiento y operaciones de borrado relacionadas.
- **Catálogo y críticas:** catálogo de películas/series, fichas, vínculos editoriales y puntuaciones con moderación. Los datos integrados y los pendientes figuran en la sección final.
- **Activos:** logo e iconos en `imagen/`; CSS en `estilo/`; JavaScript en `js/` y scripts compartidos emitidos desde `script/`.

## Flujos principales

### Portada y filtros

- `index.php` obtiene `sigue` (página inicial o segundo bloque) y `menubar` (categoría) desde la URL.
- Consulta las categorías de `Categoriaprincipal`. Sin categoría, obtiene noticias recientes; con categoría, enlaza `Noticias` con `Categoriaprincipal` y mantiene `menubar` en los enlaces Anterior/Siguiente.
- `index.php` pinta el carrusel principal y usa `app/vistas/2columnas.php` para el archivo. Esa vista busca la foto de cada noticia en `FotosP`.
- `estilo/index-modern.css` se carga únicamente en portada y concentra el rediseño bajo `.portada`. El carril de filtros se desplaza táctilmente, con rueda y arrastre de ratón gracias al script local de `index.php`.
- `app/vistas/cabecera.php` se comparte con otras páginas. Los overrides de portada no deben cambiar las proporciones de cabecera de las páginas internas.

### Detalle, medios e interacción

- El enlace de tarjeta abre `mostrarnoticia.php` con un identificador codificado. La página presenta la noticia, sus fotos y subnoticias.
- `php/media.php` distingue identificadores/enlaces de YouTube, video local (`mp4`, `webm`, `ogg`) e imágenes.
- `php/visitas.php` cuenta una visita por combinación de noticia e IP/cookie.
- `js/core.js` inicializa `votos.js`, `comentarios.js`, `respuestas.js` y `reacciones.js`; `js/api.js` ofrece un helper `fetch` con formulario URL-encoded.
- `app/procesar/comentar.php`, `votar.php` y `reaccionar.php` aplican sus reglas y devuelven JSON. Los comentarios llaman a `php/filtros.php` y se renderizan con `php/comentario.php`.

### Contenido y administración

- El flujo de creación guarda la noticia en `Noticias`, la imagen principal en `FotosP` y deriva a la edición de subnoticias. Las subnoticias y sus medios se guardan en `subnoticias` y `Subnoticiafoto`.
- La edición de `admin/adminmodificar/modificar.php` también gestiona orden de subnoticias y puede borrar/reemplazar contenido relacionado.
- Hay control basado en sesión en varias páginas administrativas; la comprobación específica de los dos procesadores de alta se reforzó en el paso 4. El resto de endpoints de escritura aún requiere una revisión individual.

<!-- >>> Paso 5: documentar el módulo de contenido por capas -->
### Estructura por capas iniciada en el paso 5

- `app/contenido/dominio/TipoPublicacion.php` contiene los tipos permitidos sin depender de páginas ni de MySQL.
- `app/contenido/aplicacion/CrearPublicacion.php` valida los datos principales y ejecuta el caso de uso usando un puerto.
- `app/contenido/puertos/RepositorioPublicaciones.php` declara lo que el caso de uso necesita para guardar la publicación y su imagen.
- `app/contenido/infraestructura/MySqlRepositorioPublicaciones.php` implementa el puerto con consultas preparadas y transacción.
- `app/procesar/grabarnuevo1.php` y `admin/grabarnuevo1.php` siguen siendo entradas web distintas. Ambas reutilizan el caso de uso compartido; cada una conserva el control de sesión, manejo del archivo y redirección.
- Esta es una primera separación aplicada al alta de publicaciones, no una conversión completa del repositorio a Clean Architecture. Los demás flujos continúan con su organización actual.

### Tipo de publicación y categorías

- `Noticias.Idcategoria` referencia `Visualizacion.Idcategoria`. `Visualizacion.Idcategoria1` referencia `Categorias.Idcategoria`, que a su vez apunta a `Categoriaprincipal.Idcategoriap`.
- `Visualizacion` contiene `Idcategoria`, `Idcategoria1` e `Idusuario`; no existe una columna `Visualizar`. Sus filas asignan categorías a usuarios y no representan si el contenido es noticia, evaluación o retrospectiva.
- El paso 4 añade `Noticias.tipo_contenido` con los valores `noticia`, `evaluacion` y `retrospectiva`. La migración está en `database/migrations/001_add_tipo_contenido_to_noticias.sql` y se ha ejecutado y validado en la base aislada `Noticias_pruebas_15bec78d7ae2`. La base habitual sigue sin migrar.
- Los formularios de `app/paginas/grabar.php` y `admin/grabar.php` envían el tipo. Los dos procesadores validan el valor y resuelven el ID de `Visualizacion` a través de la categoría principal y el usuario de sesión.
- Las publicaciones existentes conservan `tipo_contenido = NULL`: no se asigna un tipo histórico por el orden o la repetición de IDs de `Visualizacion`.

## Reglas para cambios

- Trabajar en una rama secundaria; no hacer commits ni pushes directamente en `main`/`master. La rama de trabajo al actualizar este documento es `rediseno-moderno`.
- Al terminar una mejora solicitada, crear un commit con un mensaje claro. No hacer push sin que se solicite.
- Mantener los cambios de portada en `index.php` y `estilo/index-modern.css`, bajo `.portada`, cuando no se pida expresamente cambiar páginas internas.
- En cambios visuales de portada, conservar la consulta y el flujo de PHP salvo que el objetivo incluya explícitamente lógica. Mantener el logo responsive y el menú accesible.
- No guardar credenciales reales, sesiones, archivos temporales ni datos privados en Git.

## Estado auditado y aspectos pendientes

Revisión documental y de código disponible en la rama `rediseno-moderno`. La base habitual se consultó sin modificarla. Se creó una base aislada para validar la migración y las altas HTTP con datos ficticios.

- Los volcados y datos de despliegue no están versionados. La migración de tipo de publicación sí está versionada en `database/migrations/`. La base consultada contiene `Noticias`, `Categoriaprincipal`, `Categorias`, `Visualizacion`, `FotosP`, `subnoticias`, `Subnoticiafoto`, `Usuarios`, `codigo_invitacion`, `comentarios_noticias`, `votos_noticias`, `reacciones_comentarios` y `visitas_noticias`.
- Existen implementaciones duplicadas o heredadas entre `admin/` y `app/paginas/`, y entre JS modular y scripts PHP compartidos. Antes de retirar rutas, identificar enlaces activos y compatibilidad del despliegue.
- Las consultas no usan un criterio uniforme: algunas usan sentencias preparadas y otras interpolan valores escapados o construyen SQL directamente. Las operaciones de carga de archivos y varias acciones administrativas merecen revisión específica de permisos, validación, límites y errores.
- Los formularios de carga no sustituyen autorización en el endpoint receptor. Los dos procesadores de alta revisados exigen sesión; el resto de rutas de escritura aún necesita una revisión individual.
- El control de frecuencia de comentarios y la prevención de votos/reacciones dependen de consultas por IP/cookie; su eficacia requiere revisar índices, concurrencia y políticas de privacidad en el entorno real.
- El código usa rutas fijas `/ov1` en configuración, JavaScript y cargas de archivo. No es portable a otro prefijo de URL sin una revisión coordinada.
- La portada incluye `script/script.php`, un script compartido que también tiene lógica de comentarios. La portada no incluye el formulario de detalle; comprobar que cada bloque del script tolere elementos DOM ausentes antes de cambiarlo.
- No existe un esquema completo, un sistema general de migraciones, un conjunto de pruebas automatizadas ni manifiesto de dependencias. `tests/CrearPublicacionTest.php` cubre de forma aislada la validación del caso de uso; los flujos con MySQL aún requieren una base de desarrollo.
- Paso 4: migración y altas de los tres tipos verificadas en la base aislada. La base habitual no se ha migrado.
- Paso 5: primer módulo con puerto y adaptador verificado mediante altas HTTP en ambas entradas, incluyendo rollback ante un fallo simulado de la foto. La revisión visual completa sigue dentro del paso 2.

<!-- >>> Pruebas de integración de los pasos 4 y 5 -->
## Repetir las pruebas de altas

Ejecutar `python3 tests/ProbarAltas.py` desde el proyecto. Requiere Python 3, PHP CLI con mysqli y acceso al MySQL configurado con permiso para crear bases y triggers. Cada ejecución crea una base nueva `Noticias_pruebas_<identificador>`; nunca reutiliza ni elimina una base existente.

La prueba copia solamente el esquema de seis tablas y utiliza datos ficticios. Aplica la migración, inicia un servidor PHP temporal en loopback y envía formularios multipart a ambos procesadores con una sesión de prueba. Comprueba seis altas, datos inválidos, ausencia de sesión, asociaciones de imágenes, conservación de NULL en una noticia anterior y rollback con limpieza del archivo. Compara el esquema y los datos originales de esas seis tablas antes y después.

La base ficticia queda conservada para inspección; los archivos, sesiones y servidor temporales se eliminan. Por ello, las rutas de imágenes de esa base son evidencias de la prueba, no una demo visual persistente. Esta prueba no verifica el formulario de login, el renderizado ni las páginas destino de las redirecciones.

<!-- >>> Paso 2: web local aislada para revisión manual -->
## Web de pruebas navegable

`python3 tests/PrepararWebPruebas.py` prepara una copia independiente del portal en `/tmp/cinefilo-web-<identificador>/ov1`, crea una base nueva con el esquema de todas las tablas y datos ficticios, aplica la migración si es necesaria y arranca PHP en un puerto libre de loopback. Las sesiones usan nombre y directorio propios. El código y la configuración de la instalación habitual no cambian.

La cuenta de pruebas, contraseña aleatoria, URL y PID se muestran al terminar y se guardan en `acceso.json` dentro de esa carpeta temporal con permisos restringidos. No versionar ese archivo ni las credenciales generadas. La copia contiene 15 noticias ficticias con imágenes locales existentes. Los cambios realizados allí afectan únicamente a la copia y su base.

La instancia preparada está en `http://localhost:54005/ov1/index.php`, con base `Noticias_pruebas_68193bd4553c` y carpeta `/tmp/cinefilo-web-io25bqfb`. Se verificaron por HTTP el login real, ambos formularios, portada, detalle e imágenes de portada. La revisión visual y las interacciones completas del paso 2 siguen pendientes.

El servidor permanece abierto mientras viva su proceso. `/tmp` puede limpiarse al reiniciar el equipo; ejecutar el preparador de nuevo crea otra copia y otra base, sin borrar las anteriores. Instrucciones manuales en `tests/README.md`.

<!-- >>> Paso 2: comprobación en navegador -->
Se completaron recorridos con Chromium automatizado: login, formularios de alta de ambas rutas, subida de imagen, guardado, redirección a subnoticias y apertura del detalle desde la portada. Las publicaciones ficticias 152 y 153 quedan en la base de pruebas. Capturas y alcance registrados en MEMORY.md. La revisión de todas las interacciones del paso 2 continúa pendiente.

<!-- >>> Paso 2: resultado de interacciones en ventana visible -->
Se verificó en Chromium con ventana gráfica el recorrido básico pendiente: guardar una subnoticia con imagen desde administración, filtros de las tres categorías, paginación y conservación de categoría, comentario persistente, like persistente y cierre de sesión con bloqueo de acceso posterior. Los registros de subnoticia, comentario y voto se comprobaron en la base aislada. No se capturaron errores JavaScript de página en ese recorrido. MEMORY.md registra capturas y límites de cobertura; esto no constituye una auditoría completa de todas las funciones o roles.

---

## Registro histórico de trabajo y pruebas

El siguiente contenido se trasladó de MEMORY.md para preservar las decisiones, resultados y referencias de las fases anteriores.

### Memoria histórica del plan del portal

Este archivo resume el plan acordado, las decisiones que deben mantenerse y el punto donde quedó el trabajo.

## Objetivo del proyecto

Mejorar el portal de noticias de cine y series para que sea atractivo y sencillo de usar, conservando primero los flujos que ya funcionan. Más adelante se diseñarán las mejoras visuales y se ampliará el contenido con evaluaciones, retrospectivas, vídeos y participación del público.

## Plan acordado

1. **Inventariar lo existente.** Identificar páginas, roles, tablas, rutas y funcionalidades actuales.
2. **Definir el alcance funcional.** Documentar qué debe hacer el portal y revisar los flujos en navegador. Este paso quedó pendiente; la portada se abrió en Chrome, pero falta completar la revisión de interacciones y rutas.
3. **Estabilizar los flujos actuales.** Corregir fallos conocidos en filtros, accesos y operaciones administrativas sin cambiar el diseño.
4. **Preparar el modelo de contenido.** Separar el tipo de publicación de la categoría, adaptar las altas existentes y documentar una migración revisable.
5. **Ordenar la estructura para Clean Architecture.** Hacerlo gradualmente, manteniendo separadas las entradas administrativa y de usuario y poniendo puertos/adaptadores donde aporten una frontera útil.
6. **Preparar los cambios de datos y muestras.** Una vez aprobado el esquema de películas/series y críticas, definir migraciones y datos de prueba representativos.
7. **Implementar los flujos funcionales nuevos.** Películas/series, vídeos, evaluaciones/retrospectivas, comentarios y likes según el alcance aprobado.
8. **Verificar los flujos completos.** Revisar roles, persistencia, navegación y casos de error en el entorno local.
9. **Diseñar la experiencia visual.** El usuario indicó que el diseño se trabajará al final, después de estabilizar y validar la funcionalidad.

El orden puede ajustarse cuando la revisión del paso 2 identifique dependencias, pero no se deben saltar decisiones de esquema o pruebas de los flujos.

## Decisiones vigentes

- Mantener `Visualizacion` como relación entre usuario y categoría. No usarla para almacenar si un contenido es noticia, evaluación o retrospectiva.
- Guardar el tipo por separado en `Noticias.tipo_contenido`, con `noticia`, `evaluacion` o `retrospectiva`.
- No inferir el tipo de publicaciones existentes a partir de IDs de `Visualizacion`. Las filas antiguas quedan sin clasificar (`NULL`) hasta que se revisen.
- No ejecutar migraciones ni insertar datos en la base conectada sin autorización explícita y acceso apropiado. La consulta disponible a MySQL es de solo lectura.
- Mantener el código directo y fácil de entender. En las zonas de código modificadas, añadir comentarios de sección con formato `// >>> Título` o `<!-- >>> Título -->`.
- Trabajar en una rama secundaria y no hacer push sin solicitud.

## Punto actual

- Rama: `rediseno-moderno`.
- **Paso 1:** completado; inventario y descripción inicial documentados en `AGENTS.md`.
- **Paso 2:** recorrido básico solicitado verificado en Chromium con ventana visible: login, altas, subnoticia con imagen, filtros, paginación, comentarios, like y cierre de sesión. El alcance verificado y los límites se detallan al final.
- **Paso 3:** completado y guardado en el commit `bb34d6f` (estabilización de filtros y accesos administrativos).
- **Paso 4:** migración aplicada y altas validadas en una base aislada. La base habitual permanece sin migrar.
- **Paso 5:** primera separación de creación de publicaciones validada por HTTP con MySQL aislado, desde ambas rutas.

### Cambios del paso 4

- Migración versionada en `database/migrations/001_add_tipo_contenido_to_noticias.sql`. Añade `Noticias.tipo_contenido` nullable y conserva sin clasificar las noticias existentes.
- Formularios de `app/paginas/grabar.php` y `admin/grabar.php` ofrecen los mismos tres tipos.
- Procesadores `app/procesar/grabarnuevo1.php` y `admin/grabarnuevo1.php` validan el tipo, comprueban la sesión y la carga de imagen, resuelven la categoría usando las relaciones reales de la base y guardan con consultas preparadas.
- `.gitignore` permite versionar los SQL de `database/migrations/` y mantiene ignorado el resto de `database/`.
- `AGENTS.md` ya describe el esquema observado y la migración.
- La migración ya está aplicada en la base aislada; las tres opciones se verificaron enviando formularios HTTP a ambas rutas. No se aplicó en la base habitual.

<!-- >>> Paso 5: registrar cambios y validación pendiente -->
### Cambios del paso 5

- `app/contenido/dominio/TipoPublicacion.php` mantiene la lista de tipos válidos.
- `app/contenido/aplicacion/CrearPublicacion.php` valida la solicitud de negocio y llama a un puerto, sin conocer consultas SQL.
- `app/contenido/puertos/RepositorioPublicaciones.php` define el contrato de persistencia.
- `app/contenido/infraestructura/MySqlRepositorioPublicaciones.php` implementa el contrato, resuelve la categoría del usuario, guarda noticia e imagen con consultas preparadas y agrupa ambas inserciones en una transacción.
- `app/procesar/grabarnuevo1.php` y `admin/grabarnuevo1.php` conservan sus rutas, control de sesión, recepción de imagen y redirecciones. Ya no duplican consultas SQL para crear la publicación.
- El alta ya se comprobó contra MySQL en la base aislada con la migración aplicada. Para utilizar el alta en la instalación habitual sigue siendo necesario migrar esa base en una actuación posterior.

### Pruebas anteriores (antes de preparar la base aislada)

- `php tests/CrearPublicacionTest.php`: correcto. Verifica una creación válida y que se rechacen un tipo inválido y texto vacío usando un repositorio falso, sin escribir en MySQL.
- `php -l` pasó en los seis archivos PHP nuevos/modificados del paso 5 y la prueba.
- `git diff --check`: correcto.
- `http://localhost/ov1/index.php` respondió HTTP 200 y generó HTML de la portada (27.694 bytes), sin mensajes `Warning`, `Notice` o `Fatal error` en la respuesta.
- El MySQL configurado es la base `Noticias` en el equipo `LAPTOP-FGN1E5V9`; `Noticias.tipo_contenido` todavía no existe. No se hicieron escrituras.
- Opera Browser Connector respondió que no está conectado; no se pudo inspeccionar ni manipular visualmente una pestaña del navegador.

## Información confirmada de base de datos

- `Noticias.Idcategoria` apunta a `Visualizacion.Idcategoria`.
- `Visualizacion` tiene `Idcategoria`, `Idcategoria1` e `Idusuario`; no tiene columna `Visualizar`.
- `Visualizacion.Idcategoria1` apunta a `Categorias.Idcategoria`; `Categorias.Idcategoriap` enlaza con `Categoriaprincipal`.
- Las filas disponibles observadas pertenecen al usuario 1 y algunas categorías aparecen repetidas con distintos IDs de visualización. Por eso se selecciona una fila de la categoría principal asignada al usuario, sin atribuir un significado adicional a esas repeticiones.

<!-- >>> Resultado de la integración de los pasos 4 y 5 -->
## Validación de altas completada

- Base creada: `Noticias_pruebas_15bec78d7ae2`, con esquema de seis tablas y datos ficticios; no se copiaron usuarios ni noticias reales.
- Migración aplicada; una noticia ficticia insertada antes de migrar conserva `tipo_contenido = NULL`.
- Seis altas correctas: los tres tipos desde `admin/grabarnuevo1.php` y desde `app/procesar/grabarnuevo1.php`.
- Se verificaron HTTP 302 y destino de redirección, autor, tipo, categoría relacionada e imagen subida y asociada.
- Ambas rutas rechazaron tipo inválido, texto vacío, categoría inexistente y ausencia de imagen; también exigieron sesión.
- Un trigger temporal simuló fallo de inserción de foto: ambas rutas respondieron HTTP 500, hicieron rollback y eliminaron el archivo. El trigger se retiró al terminar.
- Resultado final: siete noticias ficticias (una anterior y seis altas), seis fotos; sin registros parciales ni archivos huérfanos durante la prueba.
- Huella de esquema y datos de las seis tablas originales idéntica antes y después.
- Prueba reproducible: `python3 tests/ProbarAltas.py`. Cada ejecución conserva una base nueva y elimina servidor, sesiones y archivos temporales. Las imágenes ya no están disponibles para visualizar las filas conservadas.
- Se utilizó una sesión ficticia preparada para la prueba. No se probó el login ni se siguieron las redirecciones hasta las páginas de subnoticias. Tampoco se verificó el aspecto visual.

## Siguiente acción

Retomar el paso 2: completar la revisión funcional en navegador, incluyendo login, formularios, páginas destino y presentación de imágenes. Los pendientes de persistencia de los pasos 4 y 5 quedan verificados en aislamiento. La base habitual sigue sin migrar; cualquier puesta en uso allí debe abordarse por separado. El resto de Clean Architecture y los pasos 6 a 9 siguen pendientes según el plan.

<!-- >>> Paso 2: instancia navegable preparada -->
## Web aislada para continuar la revisión

- URL: `http://localhost:54005/ov1/index.php`.
- Login: `http://localhost:54005/ov1/usuario/usuario.php`.
- Usuario ficticio: `pruebas`. La contraseña está en `/tmp/cinefilo-web-io25bqfb/acceso.json`; no se guarda en Git.
- Carpeta: `/tmp/cinefilo-web-io25bqfb`; proceso inicial PHP: 7423.
- Base nueva: `Noticias_pruebas_68193bd4553c`. Todas las tablas tienen estructura copiada, pero los usuarios y publicaciones son ficticios. Incluye 15 publicaciones con imágenes locales y la migración de tipo aplicada.
- Login real verificado mediante cookie propia: redirige al panel. Ambos formularios, portada y detalle devuelven 200 sin errores PHP en el HTML; todas las imágenes de portada devuelven contenido de imagen.
- Se compararon esquema y datos de las seis tablas principales originales durante la preparación: permanecen iguales.
- Se mantiene el código de aplicación existente; solo se añadió el preparador y documentación. La web es una copia: los cambios posteriores del repositorio no se sincronizan automáticamente.
- Pendiente: revisión visual manual, guardar nuevas publicaciones desde los formularios, revisar páginas de subnoticias, filtros y resto de interacciones del paso 2.
- La base habitual sigue sin migrarse. La base anterior de integración también se conserva por separado.

Continuar ahora usando esta URL de pruebas. Consultar `tests/README.md` para reiniciar el servidor o preparar otra instancia si se elimina la carpeta temporal.

<!-- >>> Paso 2: recorrido real con Chromium automatizado -->
## Recorrido del navegador verificado

Se usó Chromium instalado en el equipo, automatizado en modo headless con Playwright. Opera Browser Connector seguía desconectado. Se capturaron las pantallas de login, panel, formulario rellenado, destino de subnoticias y detalle.

- Login real con la cuenta ficticia: correcto.
- Alta administrativa: evaluación ID 152, guardada desde el formulario con una imagen local. Redirección a subnoticias y acceso al detalle desde la portada correctos. Consulta de la base aislada confirma tipo, usuario, categoría y foto.
- Alta alternativa: evaluación ID 153, guardada desde `app/paginas/grabar.php`; redirección a su página de subnoticias y acceso al detalle desde portada correctos.
- Las dos publicaciones permanecen en la base de pruebas `Noticias_pruebas_68193bd4553c` para revisión del usuario.
- Un primer intento de carga falló por el aislamiento de archivos de Chromium Snap. Se repitió pasando los bytes de la imagen al navegador; los recorridos completos posteriores terminaron correctamente.
- Capturas locales: `/home/miguel/.codex/visualizations/2026/12/25/01a2aeb0-b0b0-72e3-afdf-db2b1c021c8e/recorrido-web/`.
- No se modificó código de la aplicación ni la base habitual. Aún no se completó el paso 2: quedan subnoticias (guardado), filtros/paginación, cierre de sesión y las interacciones públicas.

<!-- >>> Paso 2: subnoticias e interacciones en Chromium con ventana visible -->
## Resultado del recorrido visible

Se abrió Chromium con interfaz gráfica usando WSLg (`DISPLAY=:0`) y se controló mediante Playwright conectado al navegador local. La ventana se dejó abierta en `http://localhost:54005/ov1/mostrarnoticia.php?id=MTUy`, con la sesión cerrada y el comentario visible. Solo se utilizaron la copia y la base de pruebas.

Resultados:

- Login: correcto.
- Subnoticia con imagen, desde administración: guardada (ID 134) para la noticia 152. Se comprobó su título, texto e imagen en el detalle público y su asociación en MySQL.
- Filtros Terror, Comedia y Ficción: navegación correcta, parámetro `menubar` correspondiente y publicaciones visibles.
- Paginación general: Siguiente cambia a `sigue=2` y muestra un conjunto diferente de enlaces; Anterior permite volver.
- Paginación con Terror: conserva `menubar=1` en ambos sentidos. La muestra contiene pocas noticias en esa categoría, por lo que la segunda página puede quedar vacía; no se ha cambiado ese comportamiento.
- Comentario: enviado desde el formulario, respuesta JSON correcta, visible inmediatamente y después de recargar; registro confirmado en MySQL.
- Like: incrementó de 0 a 1 y conservó el valor al recargar; MySQL confirma un voto y `me_gusta=1`.
- Cierre de sesión: confirmación aceptada; al volver a subnoticias, la aplicación redirige fuera de la página privada.
- Ningún error JavaScript de página capturado durante este recorrido.

Capturas y resultado de las siete comprobaciones: `/home/miguel/.codex/visualizations/2026/12/25/01a2aeb0-b0b0-72e3-afdf-db2b1c021c8e/paso2-visible/`.

El recorrido básico pedido del paso 2 queda comprobado. No equivale a una auditoría exhaustiva: no se probaron en esta ejecución subnoticias por la ruta alternativa, vídeos, respuestas/reacciones, todos los límites de comentarios/votos, edición/borrado ni vista móvil. La base habitual sigue sin migrarse. No se modificó código de la aplicación para estas comprobaciones.

<!-- >>> Paso 6: modelo de obras, géneros y críticas -->
## Validación del modelo del catálogo

La base habitual `Noticias` contenía 15 tablas y 50 publicaciones en la revisión de esquema del paso 6. Las tablas `Notas` y `Comentarios` estaban vacías, mientras `comentarios_noticias` contenía 44 registros. Se confirmó que `Noticias.tipo_contenido` todavía faltaba en esa base.

La migración [002_crear_obras_y_criticas.sql](database/migrations/002_crear_obras_y_criticas.sql) añade cuatro tablas:

| Entidad | Responsabilidad |
| --- | --- |
| Obras | Catálogo con tipo `pelicula` o `serie`, datos de ficha, póster y tráiler opcionales |
| ObrasCategorias | Relación de varios géneros por obra mediante Categoriaprincipal |
| NoticiasObras | Relación de varias obras por publicación y varias publicaciones por obra |
| Criticas | Una crítica por obra y usuario registrado, puntuación 1–10 y estado de moderación |

Se exige duración positiva si se indica, y temporadas positivas exclusivamente para series. Las películas y series comparten catálogo, con índices de tipo y género. Las críticas pendientes o rechazadas quedan fuera del promedio público. Al eliminar una obra se eliminan sus vínculos y críticas, conservando las publicaciones.

### Resultado en MySQL aislado

Base `Noticias_pruebas_obras_41ef336f73`. Se copió solo el esquema de las tablas originales y se aplicaron las migraciones necesarias. Las muestras se encuentran en [tests/datos_obras.sql](tests/datos_obras.sql) y la ejecución reproducible en [tests/ProbarModeloObras.php](tests/ProbarModeloObras.php).

| Comprobación | Resultado |
| --- | --- |
| Películas y series | Tres de cada tipo |
| Terror, Comedia y Ficción combinados con ambos tipos | Las seis combinaciones correctas |
| Varios géneros sin duplicados | Correcto con DISTINCT |
| Una obra con varias noticias y una noticia con varias obras | Correcto |
| Publicación sin obra | Se conserva |
| Críticas aprobadas de La última señal | Promedio 8,5 (8 y 9) |
| Obra sin críticas aprobadas | Promedio NULL |
| Claves foráneas y asociaciones duplicadas | Rechazo correcto |
| Puntuación fuera de 1–10 y crítica duplicada | Rechazo correcto |
| Temporadas en película o inválidas y duración negativa | Rechazo correcto |
| Actualización de crítica y cascadas de obra | Correcto, revertido para conservar las muestras |
| Huella de todas las tablas originales | Idéntica antes y después |

Resultado final de las muestras: 6 obras, 8 relaciones obra-género, 4 relaciones noticia-obra y 6 críticas. Es una base de pruebas de datos independiente de la instancia web anterior. Los filtros y fichas de la interfaz se incorporarán en el paso 7.

Consulta orientativa para series de terror, usando los identificadores de las muestras:

```sql
SELECT o.*
FROM Obras o
JOIN ObrasCategorias oc ON o.Idobra = oc.Idobra
WHERE o.tipo = 'serie' AND oc.Idcategoriap = 1;
```

Para la web se usarán parámetros preparados y los identificadores reales de sus categorías. Si se seleccionan varios géneros, se podrá usar `SELECT DISTINCT` para evitar repetir una obra.

<!-- >>> Fase 7.1: arquitectura de lectura del catálogo -->
## Módulo de obras y comprobación de sus casos de uso

La fase 7.1 incorpora un módulo de lectura independiente de las páginas PHP existentes:

| Archivo | Responsabilidad |
| --- | --- |
| `app/obras/dominio/Obra.php` | Datos de la ficha como entidad con propiedades de solo lectura |
| `app/obras/dominio/TipoObra.php` | Valores válidos película y serie |
| `app/obras/puertos/RepositorioObras.php` | Contrato del repositorio de consultas |
| `app/obras/aplicacion/ListarObras.php` | Validar filtros y listar obras |
| `app/obras/aplicacion/ListarGeneros.php` | Obtener las categorías disponibles |
| `app/obras/aplicacion/ConsultarObra.php` | Consultar una ficha y sus géneros, o devolver null |
| `app/obras/infraestructura/MySqlRepositorioObras.php` | Ejecutar consultas preparadas y convertir datos de MySQL al dominio |
| `app/obras/cargar.php` | Cargar las clases sin Composer |

Los filtros son opcionales e independientes. El caso de uso utiliza null para cualquier tipo o género. Los tipos editoriales (`noticia`, etc.) no son tipos de obra. Un identificador inválido se rechaza antes del acceso a la persistencia. El adaptador usa EXISTS para evitar obras repetidas y conserva los valores opcionales NULL. Las categorías proceden de `Categoriaprincipal` y se ordenan por nombre.

### Resultado

`php tests/CatalogoObrasTest.php Noticias_pruebas_obras_41ef336f73` finalizó correctamente. La prueba hizo siete comprobaciones con repositorio falso y diecisiete mediante el adaptador real: catálogo completo, tipo o género por separado, seis filtros combinados, resultados vacíos, géneros, ficha de película y serie, múltiples géneros, medios opcionales y obra inexistente. Se abrió directamente la base aislada con una transacción de solo lectura. Los PHP pasaron la revisión de sintaxis.

La fase 7.2 conectará estos casos de uso a la interfaz. Las relaciones con publicaciones y las críticas de la ficha se implementarán en sus fases correspondientes.

<!-- >>> Fase 7.2: catálogo público y filtros combinables -->
## Integración del catálogo en la web

`catalogo.php` recibe `tipo` y `genero` por GET, valida la entrada, obtiene los géneros y consulta el listado a través de `ListarGeneros` y `ListarObras`. Presenta título, tipo, año, sinopsis y póster cuando existe. Los datos se escapan para HTML. Si los filtros son inválidos devuelve HTTP 400, una consulta sin coincidencias presenta un aviso y un error de MySQL devuelve HTTP 503. `index.php` añade el enlace Catálogo al carril de navegación y `estilo/catalogo.css` contiene los estilos básicos de la nueva página.

El preparador web incluye ambas migraciones y las muestras de `tests/datos_obras.sql`, conserva el acceso de prueba y añade fotos a las publicaciones ficticias. Nueva instancia: `http://localhost:58623/ov1/catalogo.php`, base `Noticias_pruebas_2cb88211d9a8`, carpeta `/tmp/cinefilo-web-0auwhbxh`. Las seis tablas originales comparadas por el preparador permanecieron idénticas.

### Resultado en Chromium visible (Playwright)

| Filtro | Obras encontradas |
| --- | --- |
| Todas / Todos | 6 |
| Películas / Todos | 3 |
| Series / Todos | 3 |
| Todas / Ficción | 4 |
| Series / Terror | 1 |
| Series / Comedia | 1 |
| Series / Ficción | 2 |
| Películas / Terror | 1 |
| Películas / Comedia | 1 |
| Películas / Ficción | 2 |

Se verificaron los identificadores exactos de las obras, el acceso desde portada, la selección retenida al recargar, la limpieza de filtros y cinco consultas inválidas (tipo editorial, género inexistente, arrays en parámetros y género negativo), todas con HTTP 400. No se capturaron errores JavaScript de página durante el recorrido. Los PHP pasaron la comprobación de sintaxis. El estado sin coincidencias está implementado, aunque las seis parejas existentes de tipo y género tienen resultados con estas muestras. Las fichas individuales y sus enlaces pertenecen a la fase 7.3. Los pósteres ficticios están vacíos y se muestran como «Sin póster».

Capturas y resultados: `/home/miguel/.codex/visualizations/2026/12/25/01a2aeb0-b0b0-72e3-afdf-db2b1c021c8e/catalogo-7.2/`. Chromium quedó abierto en Series de terror.

<!-- >>> Fase 7.3: ficha individual y publicaciones relacionadas -->
## Ficha pública de una obra

`obra.php` recibe un identificador positivo, consulta `ConsultarObra` por medio del repositorio y presenta los datos disponibles de película o serie, géneros, póster, sinopsis, tráiler y publicaciones relacionadas. El título de cada tarjeta del catálogo enlaza a su ficha. Las publicaciones se obtienen mediante una consulta preparada de `NoticiasObras` y `Noticias`, y enlazan con el detalle editorial existente mediante los identificadores codificados. Los casos sin obra responden 404, los identificadores inválidos 400 y los errores MySQL 503.

La aplicación amplía `ConsultarObra` y el contrato `RepositorioObras` con la lectura de publicaciones. `app/vistas/medios_obra.php` prepara archivos locales dentro de `imagen/`, URLs de vídeo HTTP(S) y enlaces a dominios conocidos de YouTube. Las URLs de YouTube válidas se convierten al reproductor de `youtube-nocookie.com`; las extensiones de vídeo admitidas para reproducción directa son MP4, WebM y OGG. Los datos se escapan para HTML. Los estilos añadidos se limitan a `.ficha-obra` y los enlaces de tarjetas del catálogo.

### Resultado de verificación

- `php tests/CatalogoObrasTest.php Noticias_pruebas_obras_41ef336f73`: 36 comprobaciones correctas (14 aisladas y de medios, 22 MySQL de solo lectura). Se verificaron las publicaciones de cada obra, tipos editoriales, publicación compartida y lista vacía. Se comprobó la conversión de enlaces YouTube y el rechazo de protocolos/orígenes inválidos, sin reproducción de un vídeo externo.
- Web aislada nueva: `http://localhost:55087/ov1/obra.php?id=1`, base `Noticias_pruebas_98c7df0cf810`. El preparador copió el póster y el WebM ficticios de `tests/recursos/` exclusivamente a la copia. Las seis tablas de la base original verificadas por el preparador permanecieron idénticas.
- Chromium visible: ficha de película abierta desde el catálogo filtrado, dos géneros, duración, sinopsis, estreno, director y póster cargado; reproducción WebM con avance real del tiempo; dos publicaciones relacionadas y apertura del detalle editorial; ficha de serie con temporadas, duración por episodio y tráiler ausente; publicación compartida y aviso de lista vacía; HTTP 400 y 404 para entradas no válidas e inexistentes; retorno al catálogo.
- Ningún error JavaScript de página capturado. Las capturas y resultados están en `/home/miguel/.codex/visualizations/2026/12/25/01a2aeb0-b0b0-72e3-afdf-db2b1c021c8e/ficha-7.3/`.
- Pendiente para fases 7.4 y 7.5: gestión de obras y sus relaciones en administración, críticas, puntuación media y moderación. La reproducción externa de YouTube requiere un enlace real disponible, y queda sin verificación de reproducción en este recorrido.

<!-- >>> Fase 7.4: administración de películas y series -->
## Gestión administrativa del catálogo

`admin/obras.php` incorpora un formulario compartido de alta y edición, enlazado desde `usuario/usuarioadmin.php` y `app/paginas/usuarioadmin.php`. Permite configurar título, tipo, sinopsis, estreno, director, duración, temporadas, rutas/URLs de póster y tráiler, géneros y noticias relacionadas. Para póster y vídeo admite rutas o enlaces existentes; la subida de archivos desde ese formulario no se incorporó en esta fase. Se mantiene la cabecera y el estilo básico del portal.

- `GuardarObra` valida los datos de negocio, límites, fecha, duración, temporadas, género obligatorio e identificadores, y deduplica selecciones.
- `RepositorioGestionObras` y `MySqlRepositorioGestionObras` separan los permisos y las escrituras de la página web. Todas las operaciones de datos y los vínculos se guardan en una transacción. Se bloquean los permisos utilizados y la obra editada durante el guardado; los errores revierten los cambios. Las críticas y las publicaciones originales permanecen al reemplazar los vínculos.
- Se exige sesión, token CSRF y el privilegio `Responsable` en todos los géneros actuales y seleccionados. Se puede relacionar cualquier publicación existente sin editarla. Los responsables parciales solo pueden editar obras cuyos géneros controlan. Una cuenta con solo `CrearNoticia` no administra el catálogo.
- Muestras: usuario 1 responsable de los tres géneros, usuario 2 solo `CrearNoticia`, usuario 3 responsable únicamente de Comedia. La copia web asigna a estas cuentas una contraseña ficticia conocida por el entorno de pruebas.

### Resultado en Chromium visible y MySQL

Nueva copia `http://localhost:53349/ov1/admin/obras.php`, base `Noticias_pruebas_1ae0859748aa`, carpeta `/tmp/cinefilo-web-yd349dq_`. Se verificaron nueve recorridos: acceso anónimo redirigido, alta y edición de película, alta y edición de serie, rollback ante noticia inexistente, rechazo de CSRF inválido, bloqueo de una cuenta sin permiso Responsable y bloqueo de géneros ajenos para responsable parcial. No se capturaron errores JavaScript de página.

| Obra ficticia | Estado final | Géneros | Noticias |
| --- | --- | --- | --- |
| 7 | Película administrativa editada, 92 min, sin temporadas | Comedia, Ficción | 2 |
| 8 | Serie administrativa editada, 42 min, 3 temporadas | Comedia | 1, 3 |

Se confirmó por consulta directa que quedaron 19 publicaciones y 6 críticas de muestra intactas en número. El preparador verificó que las seis tablas principales originales conservaron estructura y datos. `php tests/GestionObrasTest.php` pasó 11 comprobaciones aisladas, incluida validación previa a la escritura. Capturas y resultados: `/home/miguel/.codex/visualizations/2026/12/25/01a2aeb0-b0b0-72e3-afdf-db2b1c021c8e/admin-obras-7.4/`.

Queda la fase 7.5 de críticas y puntuaciones, y la revisión integral de permisos de otras funcionalidades existentes del paso 8.

<!-- >>> Fase 7.5: críticas, puntuaciones y moderación -->
## Valoraciones del público en las fichas

`app/criticas/` incluye la entidad `Critica`, `EstadoCritica`, `RepositorioCriticas`, los casos `ConsultarCriticas`, `GuardarCritica`, `ModerarCritica` y el adaptador `MySqlRepositorioCriticas`. Se reutiliza la tabla `Criticas` de la migración 002. El caso de consulta calcula media y total exclusivamente a partir de las críticas aprobadas; si no existen, la media es NULL. Los visitantes ven solo las aprobadas y los autores registrados pueden consultar su propia crítica incluso si está pendiente o rechazada.

`obra.php` incluye el promedio, las opiniones públicas y un formulario privado. `app/procesar/guardarcritica.php` exige sesión y token CSRF, obtiene el autor exclusivamente de la sesión y valida la puntuación 1–10 y los datos. El índice único permite actualizar de forma atómica la crítica del mismo usuario y obra; toda edición requiere nueva aprobación. Se limita el título a 150 caracteres y la opinión opcional a 2000 caracteres. Desde el login iniciado en la ficha se vuelve a esa obra.

`admin/criticas.php` permite filtrar por estado y aprobar/rechazar. Se exige el privilegio Responsable de todos los géneros de la obra, con comprobación final dentro de una transacción. La moderación bloquea la obra y la crítica durante el guardado y compara una huella de la versión revisada para evitar aprobar una edición posterior del autor. Una versión antigua devuelve HTTP 409. Se permite rechazar una crítica antes aprobada y volver a aprobar una rechazada.

### Resultado en Chromium visible

Nueva copia `http://localhost:53013/ov1/obra.php?id=1`, base `Noticias_pruebas_a429ca357412`, carpeta `/tmp/cinefilo-web-47hg0cz9`. El preparador confirmó la huella intacta de las seis tablas principales originales durante la preparación.

- Visitante anónimo: solo aprobadas, promedio 8,5 con dos valoraciones y obras sin aprobadas sin puntuación.
- Login desde ficha: retorno correcto y recuperación de la crítica propia.
- Editar la crítica de 8 a 10 la vuelve pendiente y la media pasa a 9; una edición posterior a 7 invalida una versión antigua del moderador (HTTP 409).
- Aprobación por responsable: crítica de 7 publicada, promedio 8 con dos aprobadas.
- Alta nueva de puntuación 6 en obra 2: pendiente, fuera del promedio. Responsable parcial de Comedia aprueba esa obra y la media es 6, y al rechazarla desaparece la nota pública. El autor sigue viendo su estado rechazado de forma privada.
- Se bloquearon puntuación 11, CSRF inválido, moderación por lector y moderación de obra de géneros ajenos por responsable parcial. Visitante anónimo redirigido al login desde moderación.
- Verificación MySQL: el usuario 2 conserva una sola crítica por obra, con puntuación 7 aprobada para obra 1 y puntuación 6 rechazada para obra 2. La media aprobada para obra 1 es 8, con dos críticas.
- Sin errores JavaScript de página durante el recorrido. `php tests/CriticasTest.php` pasó 13 comprobaciones aisladas. Capturas y resultados: `/home/miguel/.codex/visualizations/2026/12/25/01a2aeb0-b0b0-72e3-afdf-db2b1c021c8e/criticas-7.5/`.

La moderación de críticas se limita al catálogo. Los comentarios y likes de las noticias mantienen sus flujos propios. La siguiente fase 7.6 revisará la integración de los nuevos módulos.

<!-- >>> Fase 7.6: verificación conjunta de funcionalidades del paso 7 -->
## Recorrido integrado en Chromium visible

Se creó una copia nueva con `tests/PrepararWebPruebas.py`, base `Noticias_pruebas_f33ff36fa69d`, carpeta `/tmp/cinefilo-web-xne09i73` y URL `http://localhost:57191/ov1/`. La prueba [VerificarPaso7.py](tests/VerificarPaso7.py) automatizó los recorridos en una ventana Chromium real. Se añadió temporalmente una categoría ficticia sin obras para probar el resultado vacío y se retiró al terminar.

### Correcciones realizadas durante la revisión

| Archivo | Incidencia y corrección |
| --- | --- |
| `catalogo.php` | El catálogo añadía un segundo prefijo `/ov1` al póster que ya contenía esa ruta. Reutiliza `urlMedioObra`, igual que la ficha. |
| `usuario/usuarioadmin.php` | Sin invitación activa, el panel accedía a un registro nulo. Ahora presenta «Sin código activo» y escapa el código. |
| `script/scriptvalidacion.php` | La validación compartida intentaba registrar eventos en un formulario ausente en el alta principal. Se añadió una comprobación antes de acceder al formulario. |

### Resultado

Los 13 grupos de comprobaciones de Chromium finalizaron correctamente:

- Catálogo: once combinaciones de filtros, incluidos género sin tipo y resultado vacío, limpieza, parámetros inválidos y obra inexistente.
- Ficha pública: datos, póster cargado, reproducción del vídeo ficticio, enlaces y críticas aprobadas.
- Alta editorial: creación de una evaluación con imagen y redirección correcta a subnoticias. La publicación 152 se relacionó con el catálogo.
- Administración: altas y edición de película y serie; filtros actualizados, póster con prefijo `/ov1`, géneros, temporadas y noticias compartidas. Se comprobó rollback ante noticia inexistente y CSRF inválido.
- Críticas: retorno tras login, valoración pendiente sin efecto público, rechazo de puntuación inválida y acceso administrativo de lector. Se comprobó versión antigua de moderación (409), aprobación de la versión revisada, rechazo y privacidad de la crítica propia.
- Permisos: responsable parcial limitado a sus géneros, sesión anónima redirigida.
- Comprobación visual: catálogo y ficha a ancho real de 390 px con CDP, sin desbordamiento horizontal.
- No se capturaron errores JavaScript de página ni se observaron avisos PHP en el registro del servidor durante esta ejecución.
- MySQL: obra 7 con géneros Comedia y Ficción, obra 8 con Comedia; ambas enlazan noticias 3 y 152. El usuario 2 tiene una única crítica de 9 aprobada en obra 7 y una única crítica de 7 rechazada en obra 8. La huella de todas las tablas originales se comparó antes y después y coincide.

También pasaron `CrearPublicacionTest.php`, `GestionObrasTest.php`, `CriticasTest.php`, las pruebas aisladas de `CatalogoObrasTest.php` y la comprobación de sintaxis de los PHP modificados. Resultados y capturas en `/home/miguel/.codex/visualizations/2026/12/25/01a2aeb0-b0b0-72e3-afdf-db2b1c021c8e/paso7-integral/`. La ventana se dejó abierta en la ficha de la película nueva.

El paso 7 queda cerrado. Las pruebas se circunscriben al catálogo nuevo y su conexión con el flujo de alta editorial. La comprobación de reproducción externa de YouTube, edición y subida de vídeos en subnoticias, restantes interacciones de noticias, borrados y la auditoría general de permisos se mantienen para el paso 8. La instalación habitual conserva su esquema anterior a las migraciones.

<!-- >>> Fase 8.1: sesiones, usuarios y permisos editoriales -->
## Revisión de accesos y roles

La revisión detectó que las rutas antiguas confiaban principalmente en la sesión o en la asignación `Visualizacion`; algunas operaciones de edición de fotos y subnoticias no verificaban la autoría de todos los identificadores enviados. El panel de invitaciones no verificaba el rol. El registro aceptaba comparaciones de invitación y campos insuficientemente validados, y no comprobaba alias duplicados.

### Cambios

- `php/acceso.php` reúne inicio de sesión estricto con cookie HttpOnly, SameSite=Lax y Secure cuando hay HTTPS; autenticación con consulta preparada, regeneración del identificador y reinicio de los datos de sesión al autenticar. `logout/logout.php` destruye la sesión y elimina su cookie. Ambos formularios de login utilizan una misma autenticación y token CSRF.
- `app/vistas/panel_usuario.php` comparte la vista de ambos paneles, limita las categorías editoriales y las opciones de catálogo al rol pertinente, muestra/genera invitaciones exclusivamente para responsables y comprueba el CSRF. El layout privado comprueba siempre la sesión.
- Registro: invitación activa no vacía, comparación exacta, campos validados y comprobación de alias existente dentro de una transacción. Una cuenta nueva no recibe roles ni asignaciones automáticas. La contraseña se almacena con `password_hash`.
- Alta editorial: ambas rutas verifican `Privilegios` (`CrearNoticia` o `Responsable`) y `Visualizacion` de la categoría, con token CSRF; el adaptador comprueba también el permiso. Para acceder y editar publicaciones existentes se exige autoría y permiso vigente. Las subnoticias y comentarios de administración deben pertenecer a la noticia autorizada. Las redirecciones tras edición se construyen internamente. La ordenación valida todos los elementos y la noticia común antes de actualizar en una transacción.
- El catálogo y moderación conservan su política de responsable de todos los géneros. El inicio de sesión de esos endpoints utiliza la configuración común. Las interacciones públicas de las noticias se revisarán en 8.4.

### Estado de la base habitual

Una consulta de solo lectura confirmó tres registros en `Privilegios`: usuario 2 con CrearNoticia en categorías 1 y 3; usuario 3 Responsable en categoría 2. Ninguno tiene una asignación correspondiente en `Visualizacion`, y las asignaciones históricas observadas pertenecen al usuario 1, sin esos permisos. Por ello, **es necesario conciliar los permisos y las asignaciones antes de poner en uso estas correcciones en la base habitual**. No se otorgaron permisos ni se ejecutaron migraciones allí. En la copia ficticia se añadieron asignaciones coherentes para comprobar los roles. La política conserva la autoría existente; un responsable de categoría no puede editar directamente una noticia de otro autor.

### Resultados de pruebas

Base aislada `Noticias_pruebas_d4a42f4fc0e0`, carpeta `/tmp/cinefilo-web-88472a2f`, URL `http://localhost:35777/ov1/`. Chromium visible ejecutó 11 grupos de comprobaciones en dos recorridos:

- Nueve rutas privadas bloquean al anónimo; login alternativo correcto, credenciales incorrectas y CSRF inválido rechazados, cookie HttpOnly/SameSite, regeneración y sesión anterior bloqueada al salir. Secure solo se activa en HTTPS; la copia utiliza HTTP local.
- Responsable genera invitación; lector registra cuenta con código válido, se rechazan código incorrecto y alias duplicado. MySQL confirma una sola cuenta nueva con cero permisos y cero asignaciones. No se muestran opciones de administración a esa cuenta.
- CrearNoticia permite crear y editar una noticia propia en su categoría, mientras se deniegan categorías ajenas, invitaciones, edición de noticias y subnoticias de otro autor, ordenación ajena y token inválido. Se comprobó también el rechazo de ambas rutas de alta de subnoticias ajenas y el borrado de comentarios ajenos.
- Responsable parcial accede a las obras de su categoría y recibe 403 en las demás. La noticia 1, la subnoticia 134 y el comentario protegido se conservaron. La noticia 152 del autor de pruebas se editó correctamente. No se capturaron errores JavaScript ni se observaron avisos PHP durante el recorrido.
- `python3 tests/ProbarAltas.py` volvió a pasar en `Noticias_pruebas_504110971b39`, incluidas seis altas, validaciones, rechazo de categoría no autorizada, rollback de foto y conservación de las seis tablas originales. El preparador web también comprobó esas tablas originales. Las pruebas PHP aisladas anteriores pasan; prueba reproducible de accesos en `tests/VerificarAccesos.py`.

Capturas y resultados: `/home/miguel/.codex/visualizations/2026/12/25/01a2aeb0-b0b0-72e3-afdf-db2b1c021c8e/accesos-8.1/`.

Queda para 8.2 la comprobación funcional detallada de la edición, ordenación y borrados autorizados, archivos y relaciones; para 8.5, los casos de seguridad adicionales, incluidas condiciones concurrentes de registro y la revisión del mecanismo de cierre de sesión por GET heredado.

<!-- >>> Fase 8.2: mantenimiento transaccional de noticias y subnoticias -->
## Edición, ordenación y eliminación editorial

Se conservaron el criterio actual de orden de las noticias y el borrado definitivo confirmado. La portada general mantiene el orden por fecha y usa el identificador como desempate. El orden de las subnoticias usa posiciones positivas primero y, para las filas históricas sin posición, el identificador como desempate. El alta normaliza las posiciones existentes y añade al final; el borrado renumera las restantes. Las vistas de administración y detalle público aplican ese mismo criterio. El endpoint de ordenación exige una permutación completa y válida de una sola noticia autorizada. Los botones Subir/Bajar permiten ordenar aunque no se cargue Sortable; el arrastre sigue disponible cuando la biblioteca funciona.

El nuevo `MantenimientoPublicaciones` y su puerto separan validación de persistencia. El adaptador `MySqlMantenimientoPublicaciones` bloquea la noticia y comprueba autoría y permiso antes de escribir en una transacción. Las tres rutas de alta de subnoticias reutilizan el mismo flujo. La edición de noticia permite modificar título, subtítulo, tipo editorial y texto, así como reemplazar su primera imagen; la de subnoticia mantiene su posición y cambia su medio principal si se solicita. Los demás medios permanecen asociados. Los datos antiguos sin tipo conservan esa posibilidad.

El componente `ArchivosPublicacion` valida las imágenes antes de subirlas. Si falla el guardado, se descarta la imagen nueva. Después del commit, elimina únicamente archivos locales del directorio editorial que carecen de referencias en FotosP, Subnoticiafoto y, si existe el catálogo, en Obras.poster y Obras.trailer. Se protegen rutas externas, archivos compartidos, rutas fuera del directorio y enlaces simbólicos. El borrado definitivo elimina fotos, subnoticias, comentarios antiguos y actuales, reacciones, visitas, votos y notas. NoticiasObras usa su cascada; las obras y críticas permanecen.

### Resultado en Chromium y MySQL

Nueva copia `http://localhost:46733/ov1/admin/adminmodificar/modificar.php?categoria=1&noticia=1`, base `Noticias_pruebas_9d00f4e0737b`, carpeta `/tmp/cinefilo-web-l54ug50f`.

| Comprobación | Resultado |
| --- | --- |
| Edición de noticia con imagen compartida | Se conserva el fichero para otras noticias |
| Edición de título, subtítulo, tipo y foto exclusiva | Datos correctos; anterior eliminado después de confirmar |
| Fallo simulado con trigger al actualizar FotosP | Rollback del texto y foto, sin archivos huérfanos |
| Alta de tres subnoticias por las tres entradas | Todas al final, orden normalizado |
| Ordenación por botones y recarga | Mismo orden en administración y detalle público |
| Edición de subnoticia | Mantiene posición y reemplaza su archivo exclusivo |
| Borrado de subnoticia | Elimina archivo exclusivo y relación; orden restante correcto |
| Borrado de noticia con datos dependientes | Elimina relaciones y archivos exclusivos; obra, críticas e imagen compartida conservadas |
| Acceso a noticia ajena | HTTP 403 |

La noticia ficticia 152 se eliminó exclusivamente en la copia. Se comprobaron también los registros de Notas, Comentarios, votos, visitas, reacciones y vínculos con Obras. La comprobación de limpieza final confirmó que una URL externa no elimina un archivo local y que un archivo local sin referencias sí se retira. No se capturaron errores JavaScript ni avisos PHP durante el recorrido; el registro contiene únicamente el fallo de MySQL simulado de forma intencional. Las pruebas PHP aisladas anteriores continúan pasando. El preparador corroboró que las seis tablas principales originales conservaron estructura y datos.

Capturas y resultados: `/home/miguel/.codex/visualizations/2026/12/25/01a2aeb0-b0b0-72e3-afdf-db2b1c021c8e/editorial-8.2/`. Prueba reproducible: `tests/VerificarMantenimiento.py`. Se comprobó la ordenación mediante botones; el arrastre dependiente de la biblioteca no se probó en este recorrido. La ampliación y verificación de medios de subnoticias se documenta en la fase 8.3.

<!-- >>> Fase 8.3: medios de subnoticias y verificación integrada -->
## Medios de subnoticias

La implementación amplía `php/media.php` para reutilizar un renderizador de imágenes, vídeos locales y YouTube en el detalle público y en las vistas de administración. La vista previa del editor y las páginas de alta muestran esos mismos tipos. Los formularios permiten seleccionar archivos de imagen y vídeo local; la subida comprueba extensión y MIME detectado. Los enlaces de YouTube se aceptan mediante identificadores o URL de hosts admitidos. El reproductor añade atributos de accesibilidad y carga diferida cuando corresponde.

### Resultados de Chromium y MySQL

La copia aislada `Noticias_pruebas_d905f873a2d7` se abrió en Chromium visible en [detalle público](http://localhost:58281/ov1/mostrarnoticia.php?id=MQ==). Se comprobó el alta de una imagen PNG y un vídeo WebM desde administración, además de un enlace YouTube desde la segunda ruta de alta. La imagen se cargó; el WebM se reprodujo y avanzó `currentTime`. El iframe quedó en `youtube-nocookie` con el identificador esperado. No se reprodujo contenido externo de YouTube.

Se rechazaron una URL inválida y un archivo falso con extensión WebM. La edición de imagen a vídeo quedó guardada; el borrado desde el editor quitó la relación y limpió el archivo. Las consultas a MySQL confirmaron las altas, edición y borrado. No se capturaron errores JavaScript. El preparador confirmó que las seis tablas originales no cambiaron.

Se añadió una comprobación con MP4 H.264 sintético: el archivo se subió, se guardó en la base aislada y se reprodujo en Chromium visible. El aviso de incompatibilidad permaneció oculto mientras el MP4 podía reproducirse.

También se subieron archivos OGG y OGV con códec Theora. Chromium devolvió `canPlayType` vacío y no reprodujo estos archivos. El servidor sí respondió HTTP 200 con tipo `video/ogg`; el enlace de descarga alternativo respondió HTTP 200 para ambos. La interfaz ofrece esa descarga cuando el navegador no puede reproducir el archivo. Esto deja documentada una limitación del soporte de reproducción en el navegador; no se atribuye el fallo a una subida o respuesta HTTP incorrecta.

`php tests/MediosSubnoticiaTest.php` pasó 17 comprobaciones. También pasaron la sintaxis PHP, las comprobaciones JavaScript con Node, las pruebas PHP existentes y el renderizado por CLI. La base aislada fue `Noticias_pruebas_d905f873a2d7`; el preparador confirmó que las seis tablas originales no cambiaron. Captura del aviso: `/home/miguel/.codex/visualizations/2026/12/25/01a2aeb0-b0b0-72e3-afdf-db2b1c021c8e/fase-83/aviso-incompatibilidad.png`; el resto de capturas está en el mismo directorio.

La fase 8.3 queda verificada. El siguiente trabajo es la fase 8.4: comentarios, respuestas, reacciones, likes y restricciones. La compatibilidad OGG/OGV se conserva como limitación observada para la revisión integral de 8.6.

<!-- >>> Fase 8.4: comentarios, respuestas, reacciones y likes -->
## Verificación de interacciones de noticias

`tests/VerificarInteracciones.py` ejecutó 38 comprobaciones HTTP y MySQL con cuatro workers sobre una copia aislada recién preparada: base `Noticias_pruebas_ca9974d099e9`, carpeta `/tmp/cinefilo-web-9xvqq3f1` y [portal local](http://localhost:46519/ov1/). Por instrucción del usuario, no se abrió Chromium visible en esta fase; la observación conjunta en navegador queda para 8.6.

Se comprobaron comentarios y respuestas, campos y valores inválidos, CSRF, clientes con cookies distintas desde la misma IP, límite de tres comentarios, concurrencia de comentarios/votos/reacciones, permisos de administración y borrado con limpieza de sus relaciones. Se confirmó que las fechas de datos preexistentes permanecieron intactas. El preparador corroboró que las seis tablas originales no cambiaron.

La protección anónima se basa en IP y cookie según las reglas vigentes. Una cookie distinta identifica otro navegador/almacenamiento, pero no prueba que sea otra persona ni bloquea acciones coordinadas desde clientes distintos. La prueba y sus datos ficticios no cambian esta limitación de producto.

Para repetir con una copia nueva:

```bash
python3 tests/PrepararWebPruebas.py
python3 tests/VerificarInteracciones.py /tmp/cinefilo-web-<identificador>/acceso.json
```

La fase 8.4 queda verificada por HTTP y MySQL. Sigue la fase 8.5, revisión de seguridad y consistencia ante errores. La prueba conjunta en navegador corresponde a 8.6.

<!-- >>> Fase 8.5: sesión, registro y concurrencia -->
## Cierre de sesión y registro

`logout/logout.php` acepta solo POST con token CSRF. Los formularios de salida de cabecera y panel envían ese token; un GET responde 405 y un token inválido responde 403. El cierre elimina la cookie e invalida la sesión anterior. El registro conserva validación de invitación y campos, escapa el mensaje de error y maneja el error de alias duplicado sin presentar SQL al usuario.

La migración `database/migrations/003_unique_usuario_alias.sql` añade un índice único a `Usuarios.Alias` para evitar que dos registros simultáneos creen el mismo alias. Una consulta read-only previa a la base habitual encontró cero grupos duplicados. El preparador aplica la migración únicamente sobre la copia y omite su ejecución si ya encuentra el índice.

### Resultados de HTTP y MySQL

`tests/VerificarSeguridad.py` pasó 30 comprobaciones con HTTP y MySQL en cuatro procesos sobre la copia `Noticias_pruebas_7f417b9d013a`, carpeta `/tmp/cinefilo-web-gvt8r_6_`, [portal local](http://localhost:58903/ov1/). El registro concurrente produjo un solo usuario para el alias probado. Se verificaron intentos de XSS e identificadores manipulados, rollback de voto, las dos entradas de alta con imágenes/archivos, PNG válido y JPG falso, logout por GET/CSRF, sesión válida preservada ante CSRF erróneo e invalidación de la sesión anterior al cerrar. Las seis tablas originales permanecieron intactas. Por instrucción del usuario no se abrió Chromium visible; la prueba conjunta en navegador queda para 8.6.

Como regresión, `tests/VerificarInteracciones.py` volvió a pasar 38/38 en la copia separada `Noticias_pruebas_4bf733fb1a66`. `tests/ProbarAltas.py` adaptada pasó seis altas, permisos y rollback sobre `Noticias_pruebas_d0cd3e172f20`; la huella de las seis tablas originales permaneció intacta.

### Base habitual: pendientes antes de migrar

Las consultas read-only de MySQL encontraron 44 filas en `comentarios_noticias` sin noticia asociada, 12 votos en `votos_noticias` sin noticia y 0 reacciones sin comentario. No se modificaron estos datos ni se aplicó ninguna migración a la base habitual. Antes del despliegue hay que crear y verificar un respaldo, revisar y conciliar manualmente esos registros y las asignaciones `Privilegios`/`Visualizacion`; no se deben eliminar huérfanos automáticamente. Las migraciones 001, 002 y la nueva 003 siguen pendientes allí. Aplicarlas solo después de comprobar el estado del respaldo y con autorización explícita.

Para repetir los 30 recorridos en una copia recién preparada, sin ventana de navegador:

```bash
python3 tests/PrepararWebPruebas.py
python3 tests/VerificarSeguridad.py /tmp/cinefilo-web-<identificador>/acceso.json
```

La fase 8.5 queda verificada por HTTP y MySQL.

<!-- >>> Fase 8.6: recorrido integral funcional -->
## Recorrido integral del paso 8

La fase 8.6 se comprobó en Chromium visible y con regresiones HTTP/MySQL en copias aisladas. La copia visible fue `Noticias_pruebas_2d5207536612`, carpeta `/tmp/cinefilo-web-qr9drq00`, [portal local](http://localhost:46655/ov1/). El preparador confirmó que las seis tablas originales permanecieron intactas. La prueba de accesos se ajustó para esperar el estado 303 que devuelve el POST de logout.

Las suites `VerificarPaso7.py`, `VerificarAccesos.py` (11 grupos), `VerificarMantenimiento.py` (9 grupos), `VerificarInteracciones.py` (38/38), `VerificarSeguridad.py` (30/30) y `ProbarAltas.py` (seis altas con permisos y rollback) pasaron en copias aisladas. También pasaron `ProbarModeloObras.py`, `CatalogoObrasTest.php`, `CrearPublicacionTest.php`, `GestionObrasTest.php`, `CriticasTest.php` y `MediosSubnoticiaTest.php`.

En Chromium visible se revisaron catálogo, ficha y moderación, accesos, edición/orden/borrado editorial, comentarios, respuestas, reacciones, voto y detalle a 360/390 px. El WebM avanzó `currentTime`; YouTube usó iframe `youtube-nocookie` sin reproducir contenido externo. Las capturas revisadas no mostraron errores JavaScript.

**Límite multimedia:** MP4, OGG y OGV no se repitieron en 8.6 porque ya no estaban los clips sintéticos temporales. La evidencia de 8.3 confirma MP4 H.264 reproducible y OGG/OGV Theora no reproducibles en este Chromium, con descarga alternativa funcional. Capturas: `/home/miguel/.codex/visualizations/2026/12/25/01a2aeb0-b0b0-72e3-afdf-db2b1c021c8e/paso86-catalogo/`, `paso86-accesos-final/`, `paso86-mantenimiento/` y `paso86-interacciones/`.

La fase 8 queda funcionalmente verificada con ese límite registrado. La base habitual sigue sin cambios; migraciones 001/002/003, conciliación de permisos y revisión manual de 44 comentarios y 12 votos huérfanos siguen pendientes antes de desplegar.

<!-- >>> Integración de datos reales en la copia de pruebas -->
## Integración de la base antigua en la base aislada

Se integró `Noticias` en `Noticias_pruebas_2d5207536612`. La base habitual se usó solo como origen de lectura. Antes de aplicar, se guardaron volcados privados del origen y destino en `/tmp/ov1-integracion-20261229-144106-fa433e/`; el directorio tiene permisos 0700 y los SQL 0600. Se ensayó la combinación en una copia temporal antes de aplicarla al destino. No se probó restaurar los volcados.

El resultado conserva 50 noticias reales y las 20 noticias de prueba. Se copiaron los cuatro perfiles y sus valores del campo de credencial, con IDs reasignados para convivir con las tres cuentas ficticias. Las categorías históricas `UCM`, `Disney` y `HBO` se añadieron con IDs nuevos; las tres categorías principales se conservaron. Los IDs de noticias de prueba se movieron por encima de las referencias históricas para que los votos huérfanos no quedaran unidos a artículos ficticios.

Se añadieron 50 fichas de película DEMO y sus relaciones `NoticiasObras`, una por cada reseña real. Las 50 noticias reales quedaron como `evaluacion`. Cada una tiene un comentario aprobado con una sola separación de línea, es decir, dos líneas. Los campos actuales no vacíos de las noticias se conservaron. En la primera integración, las fichas DEMO usaron medios locales de muestra; la corrección registrada a continuación las enlazó con los medios originales de cada reseña.

### Verificación

La copia integrada tiene 70 noticias, 7 usuarios, 6 categorías de publicación, 14 visualizaciones, 58 obras, 61 relaciones de género, 58 vínculos noticia-obra, 8 críticas, 96 comentarios, 19 votos, 84 visitas y 20 reacciones. Se conservaron los 44 comentarios históricos sin noticia y 12 votos sin noticia sin asociarlos a registros de prueba.

`php tests/IntegrarDatosPruebas.php --aplicar` terminó con ensayo temporal y comprobaciones de conteos y relaciones. `php tests/VerificarDatosIntegrados.php Noticias_pruebas_2d5207536612` pasó los filtros de película/serie, los tres filtros de género, la ficha enlazada y los 50 comentarios. También pasaron `CatalogoObrasTest.php`, `GestionObrasTest.php`, `CriticasTest.php`, `CrearPublicacionTest.php` y `MediosSubnoticiaTest.php`. Una consulta HTTP al detalle real respondió 200 y mostró el comentario DEMO.

La copia web está en [Catálogo de pruebas](http://localhost:46655/ov1/catalogo.php) y una reseña con comentario en [El Resplandor](http://localhost:46655/ov1/mostrarnoticia.php?id=ODc=). La primera integración se comprobó por HTTP y desde el repositorio MySQL; no se hizo entonces un nuevo recorrido visual en Chromium. La base `Noticias` original conserva su esquema y sus filas.

<!-- >>> Corrección de medios y orden de la portada integrada -->
## Fotos y vídeos originales en las fichas DEMO

Se aplicó la migración de datos `004_enlazar_medios_integrados.sql` solo en `Noticias_pruebas_2d5207536612`. Cada una de las 50 fichas DEMO usa la foto de su noticia relacionada y el primer identificador de YouTube de sus subnoticias. La base habitual `Noticias` se mantuvo como origen de lectura. El respaldo previo a esta corrección está en `/tmp/ov1-integracion-20261229-151746-6f818f/`.

Las 20 publicaciones ficticias conservan sus filas; sus imágenes quedaron distintas y sus fechas se situaron antes de las reseñas reales. La portada mantiene el orden normal por fecha y muestra primero las 50 noticias integradas. El preparador futuro también asigna imágenes diferentes a sus 19 publicaciones ficticias.

`php tests/IntegrarDatosPruebas.php --actualizar-medios` pasó en una copia temporal antes de aplicar. `php tests/VerificarDatosIntegrados.php Noticias_pruebas_2d5207536612` pasó 16 comprobaciones, incluidas las 50 asociaciones foto/vídeo, 20 imágenes ficticias distintas y el orden de portada. También pasaron las suites unitarias de catálogo, gestión de obras, críticas, publicaciones y medios.

`tests/VerificarMediosIntegrados.py` pasó en Chromium visible: cargaron las fotos de portada, el póster de una ficha y las vistas previas de YouTube en la ficha y en el detalle de la noticia. No se inició la reproducción. Las capturas están en `/home/miguel/.codex/visualizations/2026/12/25/01a2aeb0-b0b0-72e3-afdf-db2b1c021c8e/paso-medios-integrados/`. No se modificaron archivos de diseño ni rutas públicas.

<!-- >>> Fase 9: diseño visual y revisión responsive -->
## Fase 9 — diseño visual responsive

La rama de trabajo es `fase-9-diseno-responsive`; el PR #1 permanece sin cambios. Se añadió la capa pública `estilo/saintcine-public.css`, se asignaron scopes de página en `index.php`, `catalogo.php`, `obra.php` y `mostrarnoticia.php`, y se incorporaron atributos y estado accesible al menú compartido en `app/vistas/cabecera.php`.

### Verificación de código

`php -l` pasó en los cinco PHP modificados: `index.php`, `catalogo.php`, `obra.php`, `mostrarnoticia.php` y `app/vistas/cabecera.php`. `git diff --check` también pasó.

### Chromium visible y responsive

La revisión se hizo en Chromium visible contra [la copia web temporal](http://localhost:46656/ov1/), conectada a `Noticias_pruebas_2d5207536612` con sesiones MySQL de solo lectura. Se revisaron 15 vistas: portada, catálogo, catálogo filtrado, ficha y detalle de noticia, cada una a 1440, 768 y 390 px. Todas respondieron HTTP 200; no se observó ningún documento más ancho que el viewport ni imágenes rotas en la muestra visible.

El menú informó `aria-expanded=false` cerrado y `true` abierto. Segundo clic, clic fuera y Escape lo cerraron y restauraron `false`; Escape devolvió el foco al botón. A 390 px, el carril desplazable avanzó `scrollLeft` de 0 a 61 con gesto táctil simulado y rueda. El arrastre con ratón no fue concluyente. El catálogo quedó completo y separado del control Siguiente; el filtro Terror permaneció activo y Siguiente conservó `menubar=1`.

No se enviaron formularios ni se escribieron bases; la copia solo tuvo transacciones de lectura. El único 404 identificado fue `/favicon.ico` en la raíz del servidor temporal, no un recurso de la aplicación. El iframe de YouTube apareció blanco en la captura y no se validó la reproducción externa.

Evidencias: `/tmp/ov1-fase9-visual/evidencia-final/` y `/home/miguel/.codex/visualizations/2026/12/25/01a2aeb0-b0b0-72e3-afdf-db2b1c021c8e/fase9-responsive/`. Esta revisión cubre los anchos y estados indicados; no certifica otros tamaños, arrastre de ratón ni reproducción de YouTube.

<!-- >>> Ajuste posterior: cabecera y pie con identidad Saint Cine -->
## Ajuste visual de cabecera y pie

Se sustituyeron los banners gráficos por una cabecera y un pie oscuros, con marca tipográfica “SAINT CINE” y acento amarillo. Las páginas públicas mantienen sus fondos claros. La navegación compartida muestra Inicio, Catálogo y Cuenta; en escritorio las categorías se ocultan en portada para no repetir la barra de filtros, mientras que se muestran en otras páginas. En móvil siguen en el menú desplegable. El pie incluye Inicio, Catálogo y Cuenta.

`php -l app/vistas/cabecera.php`, `php -l app/vistas/pie.php` y `git diff --check` pasaron antes del recorrido. Tras la revisión se ocultaron las categorías repetidas en la portada, se conservaron dentro del menú móvil y se sincronizó el nombre accesible Abrir/Cerrar del botón.

El recorrido con Playwright/Chromium usó una copia de código en `/tmp/saintcine-preview-root-ca83d2d/ov1/` conectada en solo lectura a `Noticias_pruebas_2d5207536612`. A 1440 px, portada y pie cargaron con enlaces; a 390 px, el menú abrió, cambió `aria-expanded`, cerró con Escape y devolvió el foco al botón. La página no excedió el viewport; no hubo imágenes rotas ni errores JavaScript. El enlace Catálogo abrió con el encabezado esperado. No se enviaron formularios ni se escribieron bases.

La primera captura del panel móvil mostró los enlaces centrados verticalmente. El ajuste de alineación se validó después en el recorrido documentado abajo. Los cambios posteriores a `ca83d2d` siguen sin commit en `app/vistas/cabecera.php` y `estilo/saintcine-public.css`; la copia temporal ya no tiene servidor activo.

<!-- >>> Auditoría de presentación y rutas principales -->
## Auditoría visual de rutas y acceso — 2026-12-29

Se revisó la documentación de continuidad (`AGENTS.md`, `README.md`, `MEMORY.md`, esta auditoría, `tests/README.md` y los documentos de `agentes/`). La revisión visual usó una copia de código temporal en `/tmp/ov1-auditoria-ca83d2d/ov1/`, conectada en solo lectura a la base aislada integrada `Noticias_pruebas_2d5207536612`; no se conectó a la base habitual ni se enviaron formularios.

### Páginas públicas

Portada, catálogo, ficha y detalle respondieron HTTP 200 a 390, 768 y 1440 px. En las 12 vistas el documento no excedió el ancho del viewport y la cabecera oscura y el pie se cargaron. El catálogo terminó de cargar sus 58 imágenes al recorrer la página, sin fallos ni cargas pendientes. No se capturaron errores JavaScript. El panel móvil abre con `aria-expanded=true`, cambia el nombre accesible a “Cerrar menú de navegación” y contiene Inicio, Catálogo, Cuenta y las categorías. Escape lo cierra, restablece el nombre y devuelve el foco al botón.

### Login y registro

En la auditoría inicial ambas rutas respondieron HTTP 200 a 390, 768 y 1440 px y no tuvieron desbordamiento horizontal, pero la cabecera carecía del marco visual compartido. **Hallazgo resuelto en la fase 9.3:** login y registro ahora cargan el diseño común, muestran la marca correctamente y se adaptan al móvil.

La misma revisión encontró estructura HTML incompleta en esas páginas. La fase 9.3 añadió `lang`, título y elementos de documento válidos, separó la cabecera del `<head>` y redujo el espacio excesivo antes del formulario en móvil.

### Cobertura de áreas privadas y documentación

En la auditoría inicial el panel y las rutas de administración protegían el contenido mediante redirección al login; su presentación autenticada se verificó después en 9.6 y 9.7. `AGENTS.md` indica `rediseno-moderno`, pero la rama real es `fase-9-diseno-responsive`. Las capturas iniciales del hallazgo están en `/tmp/ov1-auditoria-login-1440.png` y `/tmp/ov1-auditoria-login-mobile-device.png`.

Las fases 9.3 y 9.6 resolvieron los pendientes de acceso y de presentación privada señalados aquí. El cierre completo y la prueba integrada se registran a continuación.

El usuario acordó una segunda etapa de rediseño en siete fases (9.1 a 9.7), documentada en [MEMORY.md](MEMORY.md#plan-de-rediseño-acordado--segunda-etapa-de-la-fase-9). Las siete fases se completaron el 2026-12-30; el resultado final figura después de la fase 9.2.

## Fase 9.1 — marco compartido

Se añadió `estilo/marco-compartido.css` para aplicar la identidad de cabecera y pie a las páginas de acceso y administración que usan estilos anteriores. Se corrigió la estructura de login y registro y se añadieron enlaces directos a películas y series filtradas. La revisión con Chromium sin interfaz utilizó una copia temporal y base aislada. Portada, catálogo, ficha, noticia, login, registro y login alternativo respondieron 200 a 390 y 1440 px, con cabecera y pie oscuros y sin desbordamiento horizontal. La comprobación no incluyó páginas privadas con sesión iniciada. `php -l` pasó en los PHP modificados y `git diff --check` pasó.

## Fase 9.2 — navegación responsive

La cabecera compartida queda compacta y sticky. En móvil, el menú aparece como panel lateral semitransparente con blur y una capa oscura ligera; el contenido sigue visible detrás. La misma interacción se aplica a páginas públicas y al login mediante `estilo/saintcine-public.css` y `estilo/marco-compartido.css`. La cabecera marca la sección activa y la portada ya no repite Cuenta ni Catálogo en la barra de filtros.

La copia de revisión `/tmp/ov1-auditoria-ca83d2d/ov1/`, conectada en solo lectura a `Noticias_pruebas_2d5207536612`, se abrió en Chromium. Ocho rutas —portada, catálogo general y filtrado, ficha, noticia, login y registro— respondieron HTTP 200 a 390 y 1440 px (16 vistas); la cabecera compartida apareció en todas y no hubo errores JavaScript. A 390 px el menú abrió, cerró con toque exterior sin navegar y con Escape devolvió el foco al botón. La ruta de películas mostró `aria-current="page"`. El mismo panel y overlay funcionaron en login. Tras desplazar 600 px, la cabecera quedó a 8 px del borde en móvil y escritorio.

Vista interactiva: [portal local](http://127.0.0.1:49123/ov1/index.php). Evidencias: [menú móvil](/tmp/ov1-nav-menu.png) y [menú móvil en login](/tmp/ov1-nav-login.png). No se enviaron formularios ni se escribieron bases.

<!-- >>> Fases 9.3 a 9.7: autenticación, portada, catálogo y área privada -->
## Fases 9.3–9.7 — rediseño completo y prueba integrada (2026-12-30)

### Cambios implementados

- **Acceso:** login y registro tienen documento HTML válido, cabecera y pie compartidos y una tarjeta clara. En escritorio se muestran junto a una imagen cinematográfica; en móvil la tarjeta ocupa una columna y prioriza el formulario. Se conservaron acciones, nombres de campos, redirecciones, sesión y CSRF.
- **Portada:** la zona protagonista pasó a un carrusel horizontal de siete noticias destacadas con controles anterior/siguiente, indicador de posición, enlaces e imágenes. Soporta teclado y desplazamiento táctil, respeta movimiento reducido y conserva filtros y paginación.
- **Catálogo, fichas y noticias:** el catálogo muestra póster, tipo, título, géneros, sinopsis y promedio de críticas aprobadas, o “Sin valoraciones”. Géneros y valoraciones se incorporan mediante dos consultas agrupadas de lectura. Fichas y noticias presentan primero la imagen protagonista; se mantienen tráileres, publicaciones relacionadas, críticas y comentarios.
- **Área privada:** `usuario/usuarioadmin.php`, `admin/obras.php` y `admin/criticas.php` comparten una navegación lateral. Se modernizaron las tarjetas, formularios, críticas y herramientas administrativas, y se conservaron los destinos, nombres de controles, permisos y protección CSRF. En móvil los enlaces laterales envuelven su texto y no quedan cortados.

### Verificación

- Matriz visual de Chromium: portada, catálogo, filtros por tipo, ficha, detalle de noticia, login y registro a 320, 390, 768 y 1440 px. Resultado: 32 de 32 respuestas HTTP 200, cero desbordamientos horizontales, cero cabeceras inesperadas y cero errores JavaScript. Las siete imágenes del carrusel cargaron.
- Comprobación adicional de las rutas privadas `usuario/usuarioadmin.php`, `admin/obras.php` y `admin/criticas.php` a los mismos cuatro anchos: 12 respuestas HTTP 200, sin desbordamientos y con todos los nombres de navegación dentro de sus enlaces. El menú móvil abrió y se cerró con Escape, devolviendo el foco al botón.
- `VerificarPaso7.py` pasó en `Noticias_pruebas_513fc467dda4`: filtros y caso vacío, entradas inválidas, ficha, tráiler, alta/edición de obras, rollback, CSRF, crítica y moderación por permiso. La herramienta verificó que la estructura y los datos de las tablas originales seguían idénticos.
- `VerificarAccesos.py` pasó en `Noticias_pruebas_e9609bbdf9e4`: nueve rutas privadas, login alternativo, rechazo de credenciales/CSRF, sesión, invitaciones, registro, alias duplicado, altas, ediciones, permisos por categoría y comentarios. `ProbarAltas.py` pasó en `Noticias_pruebas_0fc580acd97c` para las dos entradas, seis altas ficticias, validación, permisos, rollback y archivos huérfanos; verificó que las seis tablas originales conservaron su huella.
- `VerificarMantenimiento.py` pasó en `Noticias_pruebas_a34a82bc8e09`: noticias, subnoticias, orden, rollback simulado, reemplazo y limpieza de medios, preservación de archivos compartidos y bloqueo de contenido ajeno. La prueba prepara explícitamente la foto compartida porque el preparador general asigna imágenes distintas a cada publicación.
- Pasaron `CrearPublicacionTest.php`, `CatalogoObrasTest.php`, `GestionObrasTest.php` y `CriticasTest.php`; también `php -l` en todos los PHP nuevos o modificados y `git diff --check`. El modelo de catálogo quedó validado antes en `Noticias_pruebas_obras_12a16d52e2` con la prueba de solo lectura.

### Demo y evidencias

La [demo interactiva local](http://localhost:42979/ov1/) es una copia limpia con la base ficticia `Noticias_pruebas_59006599c624`; no se conectó ni escribió en la base habitual. Las capturas del recorrido responsive están en `/tmp/ov1-fase9-final/`. Capturas y resultados de las pruebas integradas están en `/tmp/ov1-fase9-pruebas/`.

<!-- >>> Integración final del catálogo histórico en Noticias -->
## Catálogo integrado en la base habitual — 2026-12-30

Después de cerrar las siete fases del rediseño, se conectaron las noticias existentes con el catálogo de Saint Cine. La fuente `Noticias_pruebas_2d5207536612` pasó primero `php tests/VerificarDatosIntegrados.php` (16 comprobaciones). La simulación contra `Noticias` confirmó 50 publicaciones coincidentes, 50 obras DEMO y 50 relaciones de género antes de aplicar cambios.

### Cambios de base de datos

- Antes de escribir se creó `/tmp/ov1-respaldo-20261230-111740-43e586/Noticias.sql`. `mysqldump` terminó con código 0; el archivo no está vacío y contiene las seis tablas originales. La carpeta tiene permisos `0700` y el volcado `0600`; el archivo de cliente temporal se eliminó.
- Se aplicaron las migraciones `001_add_tipo_contenido_to_noticias.sql`, `002_crear_obras_y_criticas.sql` y `003_unique_usuario_alias.sql` en la base `Noticias`.
- Se copiaron solo 50 obras DEMO —todas películas—, sus 50 asociaciones de género, 50 vínculos de noticia y los 50 pares de póster/tráiler. Se marcaron esas mismas 50 publicaciones como `evaluacion`.
- Resultado de lectura posterior: 50 noticias, 4 usuarios, 50 fotos, 50 subnoticias, 50 obras, 50 asociaciones de género, 50 vínculos con noticias y 0 críticas. No se copiaron las 20 publicaciones de muestra, las ocho obras ficticias, las cuentas ni los comentarios de pruebas. Los 44 comentarios y 12 votos huérfanos preexistentes siguen intactos.
- La aplicación es idempotente: la simulación posterior no informó migraciones pendientes y la herramienta confirmó los 50 registros, enlaces y medios.

### Verificación de la web

Primero se preparó `Noticias_pruebas_e9e8a930f180`, una copia aislada de `Noticias` con cuentas y datos personales de perfil anonimizados. La integración pasó sus 50 comprobaciones. Chromium recorrió ocho rutas públicas a 320, 390, 768 y 1440 px, más las tres rutas privadas a esos cuatro anchos: 32 respuestas públicas y 12 privadas HTTP 200, cero desbordamientos, cero errores JavaScript, 50 imágenes cargadas y el iframe de YouTube presente. El menú respondió a Escape y la sesión de prueba abrió el panel y la administración.

Después se usó Chromium contra la web local conectada a la base habitual, sin iniciar sesión ni enviar formularios. Las 32 vistas públicas respondieron HTTP 200; la cabecera y el pie estuvieron presentes también en login, no hubo desbordamientos ni errores JavaScript, y cargaron los 50 pósteres. Se confirmó la ficha con iframe de YouTube y el detalle editorial. Las rutas privadas sin sesión redirigieron al login. Capturas y JSON: `/tmp/ov1-base-integrada-final/`.

También pasaron `php tests/CrearPublicacionTest.php`, `php tests/CatalogoObrasTest.php Noticias_pruebas_obras_12a16d52e2` en lectura, `php tests/GestionObrasTest.php` y `php tests/CriticasTest.php`.

El 2026-12-30 se limpiaron, con autorización, 44 comentarios sin noticia existente, las 19 reacciones asociadas a esos comentarios y 12 votos sin noticia. Una copia privada de las filas se guardó fuera de Git antes de la transacción. La comprobación posterior encontró cero comentarios sin noticia, cero votos sin noticia, cero reacciones sin comentario y cero reacciones asociadas a comentarios sin noticia.

La inspección de `information_schema.KEY_COLUMN_USAGE` confirmó que `comentarios_noticias.Idnoticia` y `votos_noticias.Idnoticia` no tienen clave foránea a `Noticias.Idnoticia`; tampoco existe clave foránea para `comentarios_noticias.parent_id` ni de `reacciones_comentarios.Idcomentario` a `comentarios_noticias.id`. Las tablas son InnoDB. Conviene preparar y probar en una base aislada una migración de integridad referencial para evitar nuevos huérfanos.

Los permisos confirmados siguen sin conciliarse con `Visualizacion`: el usuario 2 tiene `CrearNoticia` para Terror y Ficción; el usuario 3, `Responsable` para Comedia; ninguno tiene asignaciones en `Visualizacion`. El usuario 1 conserva nueve asignaciones en Terror, Comedia y Ficción, pero no tiene filas en `Privilegios`. No se modificaron permisos. La tabla `Visualizacion` permanece activa porque `Noticias.Idcategoria` la referencia y el flujo editorial la consulta junto con `Privilegios`; no retirarla hasta migrar esas dependencias. Las 50 fichas siguen siendo DEMO mientras se valida su metadata.

### Primera revisión de las 50 fichas DEMO — 2026-12-30

La revisión fue de solo lectura. El esquema anterior a la integración tenía las publicaciones históricas y sus fotos/subnoticias; la migración de catálogo añadió 50 filas en `Obras` y 50 vínculos en `NoticiasObras`. Las 50 obras actuales son películas y cada una enlaza con una noticia distinta.

- Las 50 filas tienen `fecha_estreno` en 2025 y director `Dirección ficticia DEMO`; sus duraciones van de 90 a 129 minutos de manera secuencial. Los nombres de obra son titulares editoriales con prefijo `DEMO`, no nombres canónicos de películas.
- En las 50 relaciones, `Obras.poster` coincide con la primera `FotosP.Foton` de la noticia y `Obras.trailer` con el primer ID de YouTube de 11 caracteres guardado en las subnoticias. Los 50 archivos locales de póster existen y los 50 IDs tienen el formato esperado. La asociación con una noticia no prueba por sí sola que el contenido represente esa obra.
- El inventario de solo lectura está en [CATALOGO_DEMO_INVENTARIO.csv](CATALOGO_DEMO_INVENTARIO.csv). No se modificó ninguna fila ni medio.
- No hay credencial de lectura de TMDb configurada en el entorno. La búsqueda oficial requiere un token Bearer; quedan pendientes los cruces con el catálogo de TMDb y la revisión de candidatos antes de corregir las fichas.

La base habitual previa a la integración ya tenía 50 noticias y sus 50 fotos y 50 subnoticias de vídeo. Las filas `Obras` con metadatos DEMO se incorporaron después al integrar el catálogo; los medios se reutilizaron desde las noticias relacionadas.

### Claves foráneas de interacciones — aplicadas y verificadas

Se añadió `database/migrations/005_integridad_interacciones.sql`. Añade referencias de comentarios y votos a noticias, de reacciones a comentarios y una relación compuesta de respuestas al comentario padre y a la misma noticia. Las eliminaciones dependientes se propagan con `ON DELETE CASCADE`.

`php tests/IntegridadInteraccionesTest.php` pasó en una base aislada creada para esa ejecución. Rechazó comentarios y votos de noticias inexistentes, respuestas sin padre y respuestas que apuntan a otra noticia; verificó el borrado en cascada de respuestas, reacciones y votos, y conservó los datos de otra noticia. La base temporal se eliminó al terminar. El 2026-12-30, con autorización, se aplicó la migración a `Noticias` después de crear y comprobar `/tmp/ov1-respaldo-20261230-212612-cb7a40/Noticias.sql`. La verificación posterior no encontró referencias inválidas ni migraciones pendientes y confirmó las 50 obras y noticias integradas.

### Protección HTTP de archivos internos — instalación pendiente

La configuración Apache efectiva usa `AllowOverride None`; no lee `.htaccess`. Antes de aplicar el cambio, comprobaciones de estado HTTP contra `http://localhost/ov1/` observaron HTTP 200 para `.git/HEAD`, el índice de `.git/`, `tests/`, `tests/README.md`, `MEMORY.md`, `AUDITORIA.md`, el inventario CSV y los endpoints `php/config.php` y `php/db_credentials.php`. Las respuestas de configuración PHP no tenían cuerpo. `database/` y un SQL de migración ya respondían 403.

Se preparó `deploy/apache/saintcine-security.conf`, que restringe `.git`, `database`, `tests`, `deploy`, carpetas internas, documentos y configuraciones PHP. Su sintaxis pasó con Apache. La instalación activa requiere privilegios de administrador: el proceso de trabajo no pudo escribir en `/etc/apache2` y no dispone de `sudo` sin interacción. Cuando se ejecute `sudo bash deploy/apache/install-saintcine-security.sh`, verificar con HTTP 403 para rutas internas y HTTP 200 para `index.php`.

<!-- >>> Refactorización segura de formularios y editor -->
## Refactorización de formularios editoriales y editor administrativo

Se redujo la duplicación de los formularios de alta sin cambiar sus direcciones públicas. `admin/grabar.php` y `app/paginas/grabar.php` delegan en `app/paginas/compartidas/grabar.php`, con el destino del formulario configurado para cada ruta. `admin/subnoticiagregar.php` y `app/paginas/subnoticiagregar.php` delegan en `app/paginas/compartidas/subnoticiagregar.php` y conservan sus procesadores respectivos. La vista común de subnoticias valida sesión, autoría y permiso, y carga publicación, foto y subnoticias con consultas preparadas.

El editor de 593 líneas se separó en un punto de entrada, [acciones.php](admin/adminmodificar/acciones.php), [datos.php](admin/adminmodificar/datos.php) y [vista.php](admin/adminmodificar/vista.php). El punto de entrada valida sesión y categoría, procesa acciones, carga datos y presenta la vista. Las consultas de lectura salieron del HTML y usan parámetros; la vista trabaja con arreglos ya preparados. La lógica de escrituras editoriales, el control CSRF, la comprobación de permisos, la limpieza posterior al commit y la transacción para borrar comentarios y respuestas se conservaron.

La eliminación de comentarios se movió a `app/contenido/aplicacion/EliminarArbolComentarios.php`, con el puerto `RepositorioComentariosEditorial` y el adaptador `MySqlRepositorioComentariosEditorial`. La entrada HTTP conserva el mapeo de acciones, CSRF, sesión y redirección; el adaptador vuelve a revisar autoría/permisos dentro de la transacción y conserva la eliminación del árbol de respuestas y sus reacciones.

El contador de visitas se movió a `app/contenido/aplicacion/RegistrarVisita.php`, `RepositorioVisitas` y `MySqlRepositorioVisitas`. `php/visitas.php` conserva `controlarVisitas()` como composición compatible para `mostrarnoticia.php`; el bloqueo de la noticia, la deduplicación por IP o cookie, el incremento transaccional y la preservación de la fecha continúan en el adaptador.

Los diez archivos PHP implicados pasaron `php -l` y `git diff --check` quedó limpio. No se ejecutaron recorridos de integración en esta edición. Un inventario estático deja como candidatos posteriores el registro y autenticación (`usuario/registro.php`, `php/acceso.php`), las consultas de portada y detalle (`index.php`, `mostrarnoticia.php`) y las lecturas de comentarios/reacciones y del editor. Conviene tratarlos por caso de uso, comenzando por el registro o una consulta pública acotada; no hacer una reescritura global.

La prueba `tests/ProbarAltas.py` ahora detecta si el esquema fuente ya tiene `Noticias.tipo_contenido` y aplica la migración 001 únicamente si falta. Esto permite preparar la base ficticia después de la integración de migraciones en la base habitual.

### Verificación de este cambio

- Pasaron `CrearPublicacionTest.php`, `CatalogoObrasTest.php`, `GestionObrasTest.php`, `CriticasTest.php` y `MediosSubnoticiaTest.php`.
- `ProbarAltas.py` pasó seis altas ficticias entre las dos entradas, validaciones de tipos y datos, permisos, sesión, rollback y limpieza de archivos. Confirmó que la estructura y los datos de las seis tablas originales conservaron su huella. La prueba usó `Noticias_pruebas_61475104fb5a`.
- `VerificarAccesos.py` pasó con Chromium en `Noticias_pruebas_e7bd4af69a75`: entradas privadas, login, alta de subnoticia, registro, edición propia y bloqueo de rutas ajenas. La primera ejecución descubrió una carga duplicada de `php/media.php`; se cambió a `require_once` y la repetición terminó con `FIN []`.
- `VerificarMantenimiento.py` pasó con Chromium en la base ficticia independiente `Noticias_pruebas_fb994639cb0d`: edición, rollback, altas, orden, reemplazo y borrado de subnoticias, preservación de medios compartidos y rechazo de contenido ajeno.
- `php -l` pasó en los diez PHP nuevos o modificados y `git diff --check` terminó limpio. La base habitual no se escribió.

<!-- >>> Precarga de imágenes, medios e interacciones editoriales -->
## Consultas agrupadas de portada y detalle

`index.php` ya no consulta la foto principal por cada noticia. Primero obtiene las filas del carrusel y del archivo; luego consulta en conjunto sus fotos y elige para cada noticia la primera según `IdFoto`, como hacía la consulta individual. `app/vistas/2columnas.php` quedó como vista de presentación. La portada obtiene una vez las categorías y vuelve a posicionar el resultado para reutilizarlo tanto en el marco de navegación como en los filtros.

`mostrarnoticia.php` obtiene la lista ordenada de subnoticias y consulta sus medios en un único grupo, respetando el orden `nsfoto`. También prepara comentarios aprobados, respuestas ordenadas por fecha y reacciones agrupadas. `renderComentario()` y `mostrarReacciones()` aceptan estos datos precargados; cuando se usan para la respuesta de una sola alta de comentario, conservan el modo de consulta individual.

### Verificación

- `VerificarInteracciones.py` pasó sus 38 verificaciones HTTP/MySQL en `Noticias_pruebas_6003b9dbd353`, incluidas respuestas, votos, reacciones, límites y borrado editorial.
- `VerificarPaso7.py` pasó en Chromium visible sobre `Noticias_pruebas_48dad68233a3`: filtros del catálogo, caso sin resultados, póster, tráiler, permisos, críticas y revisión móvil. La huella de las tablas originales quedó idéntica.
- En esa copia, una comprobación HTTP de la portada y `mostrarnoticia.php?id=MQ==` confirmó que los medios locales encontrados respondieron 200: 13 en portada y 1 en el detalle revisado.
- `php -l` pasó en `index.php`, `app/vistas/2columnas.php`, `mostrarnoticia.php`, `php/comentario.php` y `php/reacciones.php`; `git diff --check` no detectó errores. La base habitual no se modificó.

<!-- >>> Limpieza de archivos sin referencias de aplicación -->
## Limpieza conservadora de archivos sin uso — 2026-12-30

Se revisaron las referencias desde PHP, JavaScript, CSS, pruebas y documentación antes de retirar archivos. Se eliminaron:

- Hojas de estilo antiguas sin enlaces activos: `estilo/estilo2.css` y `estilo/estilomv.css`, además de `estilo/fondo.svg`, que solo utilizaba la segunda.
- La vista no incluida `app/vistas/3columnas.php`; `index.php` usa el carrusel y `app/vistas/2columnas.php`.
- `php/fotoredimensionar.php`, que no tenía llamadas ni inclusiones en la aplicación.
- Gráficos sin referencias actuales: `imagen/piedepag.svg`, `imagen/plantilla1.svg`, `imagen/plantilla1.svg-g3174-4294967244.png`, `imagen/likenegro.png`, `imagen/user.png` e `imagen/user.svg`.
- El archivo de Finder `imagen/.DS_Store`, que estaba ignorado por Git.

Se conserva `app/paginas/indexmv.php` porque aún es una ruta de compatibilidad que redirige a la portada actual y aparece en la comprobación de accesos. Se retiró `php/imagen1/` porque solo contenía tres directorios vacíos y el código actual guarda altas en `imagen/fotoserieypelis/`; se añadió una regla de Git para ignorar esos archivos generados. También se conservaron los archivos locales de credenciales, `database/noticias_dump.sql` (respaldo privado) y los ganchos ocultos de herramientas locales. No se borraron datos, credenciales ni volcados.

## Limpieza de guías de agentes — 2026-12-30

Se retiró la carpeta versionada `agentes/` y su referencia en el árbol de `README.md`. Sus cinco archivos describían una coordinación de subagentes y nombres de modelos anteriores; no tenían dependencias desde la aplicación. La carpeta oculta `.agents` está vacía y no está versionada, por lo que permanece como elemento local del entorno.

La revisión de referencias confirmó que `app/vistas/2columnas.php`, las hojas de estilo principales y los scripts compartidos siguen enlazados. `app/paginas/indexmv.php` continúa como ruta de compatibilidad y aparece en una prueba de seguridad. Las demos de `prototipos/` siguen citadas en el plan futuro. No se retiraron imágenes porque algunas se eligen desde filas de noticias en la base. No se encontró otro candidato versionado que pueda eliminarse con seguridad solo mediante búsquedas estáticas.
