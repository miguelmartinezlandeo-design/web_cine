# Web de pruebas del paso 2

<!-- >>> Acceso y recorrido manual del portal aislado -->
La instancia actual está disponible en [Portada de pruebas](http://localhost:54005/ov1/index.php).

1. Abre [Login](http://localhost:54005/ov1/usuario/usuario.php). Usa `pruebas` y la contraseña facilitada en el chat o en `/tmp/cinefilo-web-io25bqfb/acceso.json`.
2. Revisa el panel y abre [Alta administrativa](http://localhost:54005/ov1/admin/grabar.php?categoria=1).
3. Elige un tipo, añade una imagen JPG o PNG y completa título, resumen y texto. Guarda y comprueba la página de subnoticias.
4. Repite desde [Alta alternativa](http://localhost:54005/ov1/app/paginas/grabar.php?categoria=1).
5. Vuelve a la portada y comprueba que las noticias nuevas tengan imagen y detalle. Revisa también filtros, paginación y cierre de sesión.

Esta parte describe la copia ficticia `Noticias_pruebas_68193bd4553c` del paso 2. La base integrada `Noticias_pruebas_2d5207536612` se documenta al final de este archivo; contiene una copia de noticias reales y datos de muestra para el portal.

## Mantener o volver a preparar el entorno

Si el servidor se cierra, pero existe la carpeta, ejecuta desde una terminal:

```bash
php -d session.save_path=/tmp/cinefilo-web-io25bqfb/sesiones -d session.name=OV1PRUEBAS -S 127.0.0.1:54005 -t /tmp/cinefilo-web-io25bqfb
```

Mantén esa terminal abierta. Si el puerto ya está ocupado, comprueba primero si la web sigue abierta; no arranques un segundo servidor sobre el mismo puerto.

Para preparar una instancia nueva:

```bash
cd /var/www/html/ov1
python3 tests/PrepararWebPruebas.py
```

Requiere PHP con mysqli, Python 3 y acceso MySQL con permiso de creación de bases. El script imprime la nueva URL y las credenciales ficticias. Cada ejecución crea otra base y carpeta; no borra las anteriores. Las carpetas de `/tmp` pueden desaparecer al reiniciar el equipo. Este preparador no copia perfiles originales. La integración específica de la base `Noticias_pruebas_2d5207536612` sí conserva los perfiles y el campo de credencial originales, tal como se autorizó; no publiques esa base ni la conectes a producción.

<!-- >>> Recorrido completado en navegador visible -->
## Resultado de la revisión básica

El recorrido de login, alta, subnoticia con imagen, filtros, paginación, comentario, like y cierre de sesión se comprobó en Chromium visible sobre esta copia. Puedes ver la noticia y su comentario en [Resultado de pruebas](http://localhost:54005/ov1/mostrarnoticia.php?id=MTUy). El comentario y el voto permanecen guardados; repetirlos puede activar las restricciones existentes de duplicados.

La ventana se dejó abierta con la sesión cerrada. Es Chromium ejecutado mediante WSLg; sus acciones se automatizaron con Playwright. Las capturas son de esa ventana real. El entorno de pruebas continúa separado de la instalación habitual. Las comprobaciones detalladas y las funciones aún no cubiertas figuran en [AUDITORIA.md](../AUDITORIA.md). El estado y el siguiente paso están en [MEMORY.md](../MEMORY.md).

<!-- >>> Paso 6: comprobación de catálogo y relaciones -->
## Prueba del modelo de obras

Desde la raíz del proyecto, ejecutar:

```bash
php tests/ProbarModeloObras.php
```

Requiere PHP CLI con mysqli y permiso para crear una base MySQL nueva. Copia las estructuras existentes en una base `Noticias_pruebas_obras_<identificador>`, aplica las migraciones 001 si hace falta, 002 y 005 si todavía falta integridad de interacciones, inserta [datos ficticios](datos_obras.sql) y verifica las combinaciones película/serie y género, las críticas y la integridad de las relaciones. La base queda disponible para inspección, y se verifica la huella de la base original al terminar. Esta prueba es del modelo de datos, la integración con la web se realiza en el paso 7.

<!-- >>> Fase 7.1: pruebas de los casos de uso y del adaptador -->
## Prueba de arquitectura del catálogo

```bash
php tests/CatalogoObrasTest.php
php tests/CatalogoObrasTest.php Noticias_pruebas_obras_41ef336f73
```

La primera orden usa un repositorio falso y comprueba la validación. La segunda añade pruebas reales de lectura en la base de muestras del paso 6. Si ya no existe esa base, ejecutar `php tests/ProbarModeloObras.php` y usar el nuevo nombre que imprime. El script valida que se seleccione una base aislada y usa una transacción de solo lectura. La fase 7.2 conectará las consultas al catálogo visible.

<!-- >>> Fase 7.2: acceso y comprobación del catálogo -->
## Instancia web con catálogo

La última copia está en [Catálogo de pruebas](http://localhost:58623/ov1/catalogo.php), base `Noticias_pruebas_2cb88211d9a8`. Desde la portada se accede con el enlace Catálogo. Contiene seis obras ficticias y sus géneros, publicaciones y críticas. Se puede seleccionar tipo y género, pulsar Filtrar, recargar y Limpiar filtros. La ficha individual se implementará en 7.3.

Para recrearla ejecutar `python3 tests/PrepararWebPruebas.py`, que incorpora 001, 002, 003 y 005 cuando hacen falta, junto con los datos de muestra. Si se necesita reiniciar la misma copia y existe su carpeta, usar:

```bash
php -d session.save_path=/tmp/cinefilo-web-0auwhbxh/sesiones -d session.name=OV1PRUEBAS -S 127.0.0.1:58623 -t /tmp/cinefilo-web-0auwhbxh
```

La cuenta y URL se guardan en `/tmp/cinefilo-web-0auwhbxh/acceso.json`. Las pruebas de Chromium y sus resultados están documentados en [AUDITORIA.md](../AUDITORIA.md).

<!-- >>> Fase 7.3: fichas y medios de muestra -->
## Fichas individuales en la copia actual

La última web está en [Catálogo](http://localhost:55087/ov1/catalogo.php). Abrir [La última señal](http://localhost:55087/ov1/obra.php?id=1) para comprobar el póster, tráiler local ficticio y noticias relacionadas. [Vecinos imposibles](http://localhost:55087/ov1/obra.php?id=5) muestra datos de una serie y una publicación compartida con otra obra.

`tests/recursos/` contiene un póster gráfico de muestra y un vídeo WebM original corto, sin audio. `python3 tests/PrepararWebPruebas.py` copia estos medios a la nueva web de pruebas y los asocia a la película ficticia. La reproducción y las publicaciones se verificaron en Chromium visible. Las pruebas del caso de uso y del adaptador también cubren los vínculos y la preparación de URLs de tráiler mediante `php tests/CatalogoObrasTest.php` y su variante con base aislada.

Para reiniciar esta copia si existe su carpeta:

```bash
php -d session.save_path=/tmp/cinefilo-web-_kei688q/sesiones -d session.name=OV1PRUEBAS -S 127.0.0.1:55087 -t /tmp/cinefilo-web-_kei688q
```

La URL y la cuenta ficticia están en `/tmp/cinefilo-web-_kei688q/acceso.json`.

<!-- >>> Fase 7.4: prueba del mantenimiento de obras -->
## Administración del catálogo en la copia actual

[Administrar películas y series](http://localhost:53349/ov1/admin/obras.php) en la base `Noticias_pruebas_1ae0859748aa`. Iniciar sesión con `pruebas` para administrar los tres géneros. Las cuentas `lector_ficticio` (solo CrearNoticia) y `ana_ficticia` (Responsable de Comedia) usan la misma contraseña ficticia de esta copia, guardada dentro de `/tmp/cinefilo-web-yd349dq_/acceso.json`.

Las obras creadas durante la prueba están en [película ID 7](http://localhost:53349/ov1/obra.php?id=7) y [serie ID 8](http://localhost:53349/ov1/obra.php?id=8). Se comprobaron alta, edición, vínculos y permisos, incluida la reversión de datos si se envía una relación inexistente. Para probar reglas de negocio sin base de datos ejecutar `php tests/GestionObrasTest.php`.

Para preparar una copia nueva con las cuentas ficticias, ejecutar `python3 tests/PrepararWebPruebas.py`. Para reiniciar la misma copia, si existe su carpeta:

```bash
php -d session.save_path=/tmp/cinefilo-web-yd349dq_/sesiones -d session.name=OV1PRUEBAS -S 127.0.0.1:53349 -t /tmp/cinefilo-web-yd349dq_
```

<!-- >>> Fase 7.5: prueba de críticas y moderación -->
## Críticas y valoración pública

Última copia: [ficha de La última señal](http://localhost:53013/ov1/obra.php?id=1) y [panel de moderación](http://localhost:53013/ov1/admin/criticas.php), base `Noticias_pruebas_a429ca357412`.

- `lector_ficticio` puede crear o actualizar su crítica y ver su estado; no puede moderar.
- `pruebas` puede moderar obras de los tres géneros y `ana_ficticia` únicamente las que controla por su permiso de Comedia. La contraseña ficticia común está en `/tmp/cinefilo-web-47hg0cz9/acceso.json`.
- Tras las pruebas, la obra 1 tiene una media aprobada de 8 con dos valoraciones, y la obra 2 una crítica rechazada que solo ve su autor. Para iniciar otra copia con muestras originales ejecutar `python3 tests/PrepararWebPruebas.py`.
- Ejecutar `php tests/CriticasTest.php` para comprobar los casos de uso sin MySQL. El recorrido visible está registrado en [AUDITORIA.md](../AUDITORIA.md).

Para reiniciar la misma copia si existe su carpeta:

```bash
php -d session.save_path=/tmp/cinefilo-web-47hg0cz9/sesiones -d session.name=OV1PRUEBAS -S 127.0.0.1:53013 -t /tmp/cinefilo-web-47hg0cz9
```

<!-- >>> Fase 7.6: recorrido de integración del catálogo -->
## Verificación conjunta del paso 7

La copia resultante está en [catálogo](http://localhost:57191/ov1/catalogo.php), base `Noticias_pruebas_f33ff36fa69d`. La [película ID 7](http://localhost:57191/ov1/obra.php?id=7) y la [serie ID 8](http://localhost:57191/ov1/obra.php?id=8) fueron creadas y editadas durante el recorrido.

Para repetir, preparar una copia nueva, disponer de Playwright para Python y Chromium con ventana visible, y utilizar el `acceso.json` que imprime el preparador:

```bash
python3 tests/PrepararWebPruebas.py
python3 tests/VerificarPaso7.py /tmp/cinefilo-web-<identificador>/acceso.json --salida /tmp/paso7-capturas
```

La prueba exige una instalación recién creada con las muestras iniciales. Valida la identidad de la base aislada, crea y corrige datos ficticios a través de la web, compara la huella de todas las tablas originales y deja abierto Chromium al finalizar. Opción `--chromium` para indicar otro ejecutable de Chromium. Las capturas, registro de navegador y resultados JSON se guardan en la carpeta indicada. Los resultados detallados figuran en [AUDITORIA.md](../AUDITORIA.md).

La copia actual se puede reiniciar si sigue disponible su carpeta:

```bash
php -d session.save_path=/tmp/cinefilo-web-xne09i73/sesiones -d session.name=OV1PRUEBAS -S 127.0.0.1:57191 -t /tmp/cinefilo-web-xne09i73
```

<!-- >>> Fase 8.1: verificación de accesos y permisos -->
## Copia de pruebas de usuarios y roles

[Panel de usuario](http://localhost:35777/ov1/usuario/usuarioadmin.php), base `Noticias_pruebas_d4a42f4fc0e0`. La cuenta `pruebas` es responsable de las tres categorías; `lector_ficticio` tiene CrearNoticia de Terror y su asignación; `ana_ficticia` es Responsable de Comedia y tiene la asignación correspondiente. Las credenciales ficticias se encuentran en `/tmp/cinefilo-web-88472a2f/acceso.json`.

Para repetir, preparar una copia nueva, usar Playwright y Chromium visible y pasar el `acceso.json` generado:

```bash
python3 tests/PrepararWebPruebas.py
python3 tests/VerificarAccesos.py /tmp/cinefilo-web-<identificador>/acceso.json --salida /tmp/accesos-capturas
python3 tests/ProbarAltas.py
```

La prueba de accesos crea una invitación, un usuario ficticio y contenido en esa copia. Requiere una instancia nueva para evitar alias y contenido repetidos. Los resultados detallados figuran en [AUDITORIA.md](../AUDITORIA.md). Para reiniciar la última instancia si sigue su carpeta:

```bash
php -d session.save_path=/tmp/cinefilo-web-88472a2f/sesiones -d session.name=OV1PRUEBAS -S 127.0.0.1:35777 -t /tmp/cinefilo-web-88472a2f
```

<!-- >>> Fase 8.2: edición, orden y borrado editorial -->
## Verificación de mantenimiento

La última copia está abierta en [Administración de noticias](http://localhost:46733/ov1/admin/adminmodificar/modificar.php?categoria=1&noticia=1), base `Noticias_pruebas_9d00f4e0737b`. El usuario ficticio `pruebas` y su contraseña están en `/tmp/cinefilo-web-l54ug50f/acceso.json`.

Para repetir, crea una copia nueva e indica la ruta de su archivo de acceso (requiere Playwright y Chromium visible):

```bash
python3 tests/PrepararWebPruebas.py
python3 tests/VerificarMantenimiento.py /tmp/cinefilo-web-<identificador>/acceso.json --salida /tmp/editorial-capturas
```

La prueba crea, edita y borra publicaciones ficticias. Simula un fallo de MySQL con un trigger temporal que retira al finalizar. Solo acepta una base de pruebas; verifica las relaciones y archivos mediante consultas a la copia. Los resultados están en [AUDITORIA.md](../AUDITORIA.md). Para reiniciar la última instancia si conserva su carpeta:

```bash
php -d session.save_path=/tmp/cinefilo-web-l54ug50f/sesiones -d session.name=OV1PRUEBAS -S 127.0.0.1:46733 -t /tmp/cinefilo-web-l54ug50f
```

<!-- >>> Pruebas unitarias de medios de subnoticias -->
## Medios de subnoticias — fase 8.3

Ejecuta `php tests/MediosSubnoticiaTest.php` para comprobar los tipos de medio, las URL de YouTube, formatos de archivo y validaciones. Pasaron 17 comprobaciones. La verificación integrada en Chromium y MySQL aislado se documenta en [AUDITORIA.md](../AUDITORIA.md); la copia usada fue `Noticias_pruebas_d905f873a2d7`.

En Chromium visible, el MP4 H.264 sintético se reprodujo. Los archivos OGG/OGV Theora se subieron y respondieron HTTP 200 como `video/ogg`, pero `canPlayType` quedó vacío; no se reprodujeron y se comprobó el enlace alternativo de descarga (HTTP 200). La revisión continúa con la fase 8.4; esta limitación se conserva para el recorrido integral de 8.6.

<!-- >>> Fase 8.4: pruebas de interacciones por HTTP y MySQL -->
## Interacciones de noticias — fase 8.4

Reproduce las comprobaciones sobre una copia aislada nueva:

```bash
python3 tests/PrepararWebPruebas.py
python3 tests/VerificarInteracciones.py /tmp/cinefilo-web-<identificador>/acceso.json
```

La herramienta acepta solo la base de pruebas creada por el preparador y ejecuta 38 comprobaciones HTTP/MySQL con cuatro workers. Cubre comentarios, respuestas, validaciones, CSRF, cookies distintas desde una IP, límites, concurrencia, permisos, borrado y limpieza. Por instrucción del usuario, este recorrido no abre Chromium visible; la prueba conjunta en navegador está prevista para 8.6. Una cookie distinta no demuestra que haya una persona distinta ni impide abuso coordinado. Resultados y límites están en [AUDITORIA.md](../AUDITORIA.md).

<!-- >>> Fase 8.5: sesión y registro -->
## Sesión y registro — fase 8.5

Prepara una copia nueva y ejecuta la verificación HTTP/MySQL, sin navegador visible:

```bash
python3 tests/PrepararWebPruebas.py
python3 tests/VerificarSeguridad.py /tmp/cinefilo-web-<identificador>/acceso.json
```

La prueba pasó 30 comprobaciones con cuatro procesos, incluida concurrencia de registro con un alias único, intentos XSS/IDs, rollback, altas por ambas rutas, validación de archivos y logout POST/CSRF. La migración `003_unique_usuario_alias.sql` se aplica por el preparador solo en la base aislada. Última copia: `Noticias_pruebas_7f417b9d013a`, `/tmp/cinefilo-web-gvt8r_6_`, [portal local](http://localhost:58903/ov1/).

<!-- >>> Cierre del paso 8 en fase 8.6 -->
## Fase 8.6 — recorrido conjunto

La verificación integrada en Chromium visible y las suites de regresión se registran en [AUDITORIA.md](../AUDITORIA.md). Se usaron copias aisladas por suite; la base habitual no se modificó. Las evidencias visuales están bajo `/home/miguel/.codex/visualizations/2026/12/25/01a2aeb0-b0b0-72e3-afdf-db2b1c021c8e/paso86-*`.

Playwright está instalado en un entorno persistente. Ejecuta las pruebas que usan Chromium con `/home/miguel/.local/share/saintcine-playwright/bin/python`; se conectan por CDP al Chromium disponible. MP4/OGG/OGV no se repitieron durante 8.6 porque faltaban los clips temporales. La comprobación anterior de 8.3 y su alternativa OGG/OGV están descritas en la auditoría.

La base habitual no se modificó. La consulta de solo lectura registró 44 comentarios sin noticia, 12 votos sin noticia, 0 reacciones sin comentario y 0 grupos de alias duplicados. Antes de desplegar, crear y verificar un respaldo, revisar y conciliar manualmente los huérfanos y permisos; no borrarlos automáticamente. Las migraciones 001, 002 y 003 siguen pendientes allí. Consulta [AUDITORIA.md](../AUDITORIA.md) para el detalle.

Esta nota registra el estado al cierre de 8.6. La migración posterior de 2026-12-30 y el estado actual de `Noticias` se documentan al final de este archivo.

También pasaron las regresiones: `tests/VerificarInteracciones.py` 38/38 sobre la copia separada `Noticias_pruebas_4bf733fb1a66`, y `tests/ProbarAltas.py` adaptada con seis altas, permisos y rollback sobre `Noticias_pruebas_d0cd3e172f20`. La huella de las seis tablas originales quedó intacta en esta última prueba.

<!-- >>> Integración de la base antigua en la copia de pruebas -->
## Base integrada con datos reales y muestras

La base aislada `Noticias_pruebas_2d5207536612` conserva las 50 noticias antiguas, las 20 noticias de muestra y las 8 obras ficticias existentes. Se añadieron 50 fichas de catálogo DEMO enlazadas, un comentario aprobado de dos líneas por noticia real y valores DEMO para metadatos vacíos que correspondían. Los perfiles y valores de credencial originales se copiaron a esta base; la base habitual `Noticias` no se escribió.

La simulación no escribe. Para repetir la integración hace falta restaurar primero el estado inicial de la base destino desde un respaldo privado y luego ejecutar:

```bash
php tests/IntegrarDatosPruebas.php
php tests/IntegrarDatosPruebas.php --aplicar
php tests/VerificarDatosIntegrados.php Noticias_pruebas_2d5207536612
```

`--aplicar` guarda volcados privados del origen y del destino en `/tmp`, ensaya primero la copia y solo después integra en la base de pruebas indicada. La ejecución ya aplicada se detecta y termina sin repetir inserciones. El verificador consulta en solo lectura el catálogo, los filtros, las fichas, las noticias relacionadas y los comentarios.

La copia web integrada está disponible en [Catálogo](http://localhost:46655/ov1/catalogo.php). Para ver una reseña con su comentario de muestra, abre [El Resplandor](http://localhost:46655/ov1/mostrarnoticia.php?id=ODc=). El servidor de pruebas debe seguir activo en el equipo local.

<!-- >>> Medios originales visibles en la copia integrada -->
## Fotos y vídeos de la base integrada

La migración de datos [004_enlazar_medios_integrados.sql](../database/migrations/004_enlazar_medios_integrados.sql) asocia cada ficha DEMO con la primera foto y el primer vídeo de YouTube de su noticia. Solo se aplica a `Noticias_pruebas_2d5207536612`; no es una migración para la base habitual.

Para simular la actualización y luego aplicarla con respaldo:

```bash
php tests/IntegrarDatosPruebas.php --actualizar-medios
php tests/IntegrarDatosPruebas.php --actualizar-medios --aplicar
php tests/VerificarDatosIntegrados.php Noticias_pruebas_2d5207536612
```

El preparador usa imágenes distintas en sus 19 publicaciones ficticias. Para recorrer en Chromium visible la portada, una ficha DEMO y el detalle editorial:

```bash
/home/miguel/.local/share/saintcine-playwright/bin/python tests/VerificarMediosIntegrados.py http://localhost:46655/ov1/ --salida /home/miguel/.codex/visualizations/2026/12/25/01a2aeb0-b0b0-72e3-afdf-db2b1c021c8e/paso-medios-integrados
```

La prueba confirma que las noticias reales aparecen primero, sus fotos cargan y los reproductores de YouTube responden. Las capturas muestran la portada, una ficha DEMO y el detalle de una noticia.

<!-- >>> Fase 9: revisión responsive visible -->
## Fase 9 — revisión responsive

La revisión confirmada usó Chromium visible en [la copia temporal](http://localhost:46656/ov1/), conectada a `Noticias_pruebas_2d5207536612` con sesiones MySQL de solo lectura. Se inspeccionaron portada, catálogo, catálogo filtrado, ficha y detalle de noticia a 1440, 768 y 390 px (15 vistas). Todas respondieron HTTP 200; no se observó documento más ancho que el viewport ni imágenes rotas en la muestra visible.

Para repetir la revisión, abre esa copia en Chromium visible y recorre las cinco vistas en esos tres anchos. En 390 px, comprueba el menú con segundo clic, clic exterior y Escape, el carril horizontal con gesto táctil y rueda, y la persistencia del filtro y parámetro al pulsar Siguiente. Esta verificación fue manual; no se documenta un comando de prueba automatizada específico para la fase 9.

El menú cambió `aria-expanded` false→true al abrir, volvió a false al cerrar y Escape devolvió el foco al botón. El carril registró `scrollLeft` 0→61 con gesto táctil simulado y rueda; el arrastre con ratón no fue concluyente. Catálogo quedó completo y separado de Siguiente; Terror siguió seleccionado y Siguiente conservó `menubar=1`.

No se enviaron formularios ni se escribieron bases. El 404 de `/favicon.ico` era de la raíz del servidor temporal. El iframe de YouTube apareció blanco y no se validó reproducción externa. Evidencias: `/tmp/ov1-fase9-visual/evidencia-final/` y `/home/miguel/.codex/visualizations/2026/12/25/01a2aeb0-b0b0-72e3-afdf-db2b1c021c8e/fase9-responsive/`; el detalle está en [AUDITORIA.md](../AUDITORIA.md).

<!-- >>> Cierre visual responsive, fases 9.3 a 9.7 -->
## Cierre de fase 9 — segunda etapa

La [demo navegable actual](http://localhost:42979/ov1/) es una copia limpia de datos ficticios. El recorrido visual de Chromium revisó portada, catálogo, filtros, ficha, noticia, login y registro a 320, 390, 768 y 1440 px: 32 respuestas HTTP 200, sin desbordamientos ni errores JavaScript, con las siete imágenes del carrusel cargadas. Las rutas privadas de panel, obras y moderación también se revisaron en esos cuatro anchos.

Para repetir los tres recorridos funcionales con cuentas ficticias, prepara una copia nueva antes de cada script:

```bash
python3 tests/PrepararWebPruebas.py
python3 tests/VerificarPaso7.py /tmp/cinefilo-web-<identificador>/acceso.json --salida /tmp/paso7-capturas
python3 tests/PrepararWebPruebas.py
python3 tests/VerificarAccesos.py /tmp/cinefilo-web-<identificador>/acceso.json --salida /tmp/accesos-capturas
python3 tests/PrepararWebPruebas.py
python3 tests/VerificarMantenimiento.py /tmp/cinefilo-web-<identificador>/acceso.json --salida /tmp/editorial-capturas
```

Los tres recorridos pasaron el 2026-12-30 en Chromium visible y bases separadas. Sus capturas están en `/tmp/ov1-fase9-pruebas/`; las capturas responsive están en `/tmp/ov1-fase9-final/`. La memoria y la auditoría incluyen el detalle y el alcance de cada prueba.

<!-- >>> Migración del catálogo integrado y verificación Chrome -->
## Catálogo integrado en la base habitual

`tests/MigrarCatalogoIntegrado.php` valida la fuente integrada `Noticias_pruebas_2d5207536612` y transfiere únicamente sus 50 obras DEMO enlazadas a las 50 publicaciones originales de `Noticias`. Comprueba los géneros y medios, aplica las migraciones 001/002/003/005 y marca esos artículos como `evaluacion`. La simulación no escribe. Al aplicar sobre `Noticias`, crea primero un volcado privado con `mysqldump` en `/tmp/ov1-respaldo-<fecha>-<id>/`; solo sigue si puede comprobar el archivo y las tablas esperadas.

```bash
php tests/MigrarCatalogoIntegrado.php Noticias
php tests/MigrarCatalogoIntegrado.php Noticias --aplicar
```

La herramienta también acepta un destino nuevo `Noticias_pruebas_<12 caracteres hexadecimales>` para validar en aislamiento. No uses como destino la base fuente. La aplicación es idempotente: la simulación informa las migraciones pendientes y la herramienta vuelve a validar los conteos y las relaciones. La aplicación del 2026-12-30 conservó 50 noticias, 50 fotos, 50 subnoticias y cuatro usuarios; no copió las publicaciones/cuentas de muestra ni sus comentarios.

<!-- >>> Prueba de claves foráneas de interacciones -->
## Integridad de comentarios, respuestas, reacciones y votos

```bash
php tests/IntegridadInteraccionesTest.php
```

La prueba crea una base nueva con nombres `Noticias_pruebas_integridad_<identificador>`, copia solo las estructuras necesarias y carga filas ficticias. Comprueba que se rechacen comentarios y votos con noticias inexistentes, respuestas sin padre o en otra noticia, y reacciones sin comentario. También verifica las eliminaciones en cascada. La prueba borra su base aislada al terminar y no modifica la base de origen.

La migración `database/migrations/005_integridad_interacciones.sql` añade las claves foráneas a noticias/comentarios. La respuesta queda vinculada al mismo artículo que su comentario padre. La herramienta de integración revisa primero que no haya referencias inválidas y se detiene si encuentra una migración parcial.

<!-- >>> Protección de Apache -->
## Proteger archivos internos en Apache

El servidor actual usa `AllowOverride None`, por lo que un `.htaccess` del proyecto no puede establecer estas reglas. Para bloquear `.git`, `database`, `tests`, `deploy`, documentos internos, volcados y archivos de configuración PHP, ejecutar desde la raíz con privilegios de administrador:

```bash
sudo bash deploy/apache/install-saintcine-security.sh
```

El instalador copia una configuración acotada a `/var/www/html/ov1`, ejecuta `apache2ctl configtest` y recarga Apache de forma gradual. Después comprobar que `/ov1/.git/HEAD`, `/ov1/tests/`, `/ov1/database/`, `/ov1/MEMORY.md` y `/ov1/php/db_credentials.php` respondan 403; `/ov1/index.php` debe seguir respondiendo 200.

Para preparar la copia web privada desde `Noticias`, anonimizar perfiles e inspeccionar rutas con Chromium:

```bash
python3 tests/PrepararWebIntegrada.py
python3 tests/VerificarWebIntegrada.py /tmp/cinefilo-web-integrada-<identificador>/acceso.json --salida /tmp/ov1-integrada-test --chromium /snap/bin/chromium
```

El preparador crea otra base aislada y deja un servidor PHP temporal activo. `acceso.json` contiene una clave ficticia y tiene permisos privados. El verificador recorre páginas públicas y privadas autenticadas a 320, 390, 768 y 1440 px, comprueba los 50 pósteres, el menú, el tráiler y los desbordamientos. En la integración de 2026-12-30, Chromium también revisó en solo lectura el sitio local conectado a `Noticias`: 32 vistas públicas HTTP 200, 50 pósteres cargados, cabecera/pie incluidos en login, cero desbordamientos y cero errores JavaScript; las rutas privadas sin sesión redirigieron al login. Capturas del recorrido: `/tmp/ov1-base-integrada-final/`.

<!-- >>> Refactorización de páginas editoriales -->
## Refactorización de formularios y editor

Las entradas `admin/grabar.php` y `app/paginas/grabar.php` conservan sus rutas y comparten el formulario de alta en `app/paginas/compartidas/grabar.php`. Las dos entradas de subnoticias también conservan su dirección y comparten `app/paginas/compartidas/subnoticiagregar.php`; cada una sigue enviando al procesador que corresponde a su ruta.

El editor `admin/adminmodificar/modificar.php` ahora coordina `acciones.php`, `datos.php` y `vista.php`. Las consultas de lectura están fuera del HTML y usan parámetros; la transacción y los permisos de las acciones se conservan. Se comprobó el cambio con las pruebas unitarias, `ProbarAltas.py`, `VerificarAccesos.py` y `VerificarMantenimiento.py` en copias aisladas. Los resultados actuales están en la última sección de [AUDITORIA.md](../AUDITORIA.md).

`ProbarAltas.py` detecta si la copia de tablas ya incluye `Noticias.tipo_contenido`; aplica la migración 001 solo cuando todavía falta. Así funciona tanto con el esquema anterior como con la base habitual ya migrada.

<!-- >>> Precarga de fotos y medios editoriales -->
## Consultas agrupadas de portada y detalle

La portada carga juntas las fotos principales de las tarjetas destacadas y del archivo. `mostrarnoticia.php` carga una vez las subnoticias y todos sus medios; también prepara comentarios, respuestas y reacciones antes de renderizar. Para repetir las comprobaciones, usa `VerificarInteracciones.py` y `VerificarPaso7.py`, cada uno en una copia recién creada con `PrepararWebPruebas.py`.

La comprobación actual pasó con `VerificarInteracciones.py` (38 verificaciones) y `VerificarPaso7.py` en Chromium visible. Las bases se aislaron por recorrido y la prueba de catálogo confirmó que las tablas originales mantuvieron la misma huella.
