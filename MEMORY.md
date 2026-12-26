# Memoria del plan del portal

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
