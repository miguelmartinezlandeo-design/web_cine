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
- **Paso 2:** pendiente; se abrió la portada en Chrome, pero aún falta revisar formularios, navegación y persistencia de extremo a extremo.
- **Paso 3:** completado y guardado en el commit `bb34d6f` (estabilización de filtros y accesos administrativos).
- **Paso 4:** preparado en el código y pendiente de validar contra la base local después de aplicar la migración.
- **Paso 5:** primera separación implementada para el caso de uso de creación de publicaciones. Queda pendiente validarla junto con la migración del paso 4 en desarrollo.

### Cambios del paso 4

- Migración versionada en `database/migrations/001_add_tipo_contenido_to_noticias.sql`. Añade `Noticias.tipo_contenido` nullable y conserva sin clasificar las noticias existentes.
- Formularios de `app/paginas/grabar.php` y `admin/grabar.php` ofrecen los mismos tres tipos.
- Procesadores `app/procesar/grabarnuevo1.php` y `admin/grabarnuevo1.php` validan el tipo, comprueban la sesión y la carga de imagen, resuelven la categoría usando las relaciones reales de la base y guardan con consultas preparadas.
- `.gitignore` permite versionar los SQL de `database/migrations/` y mantiene ignorado el resto de `database/`.
- `AGENTS.md` ya describe el esquema observado y la migración.
- La migración todavía no está aplicada a MySQL. Antes de probar altas hay que aplicarla en desarrollo y revisar las tres opciones en ambos formularios.

<!-- >>> Paso 5: registrar cambios y validación pendiente -->
### Cambios del paso 5

- `app/contenido/dominio/TipoPublicacion.php` mantiene la lista de tipos válidos.
- `app/contenido/aplicacion/CrearPublicacion.php` valida la solicitud de negocio y llama a un puerto, sin conocer consultas SQL.
- `app/contenido/puertos/RepositorioPublicaciones.php` define el contrato de persistencia.
- `app/contenido/infraestructura/MySqlRepositorioPublicaciones.php` implementa el contrato, resuelve la categoría del usuario, guarda noticia e imagen con consultas preparadas y agrupa ambas inserciones en una transacción.
- `app/procesar/grabarnuevo1.php` y `admin/grabarnuevo1.php` conservan sus rutas, control de sesión, recepción de imagen y redirecciones. Ya no duplican consultas SQL para crear la publicación.
- No se ha aplicado la migración ni se ha probado el alta contra MySQL. La ruta de creación necesita que el cambio del paso 4 esté aplicado primero.

### Pruebas realizadas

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

## Siguiente acción

Preparar una base aislada de pruebas, aplicar allí `database/migrations/001_add_tipo_contenido_to_noticias.sql` y probar las altas desde ambas rutas. Conectar Opera Browser Connector para revisar visualmente el flujo. Después volver al paso 2 y terminar la revisión funcional antes de diseñar cambios visuales.
