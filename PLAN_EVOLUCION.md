# Saint Cine — Plan de evolución y descubrimiento de cine

Estado: planificación futura acordada mediante diez preguntas. La implementación empezará cuando el propietario decida iniciar la fase 10. Este documento amplía el rediseño de las fases 9.1–9.7 y la integración del catálogo histórico.

## 1. Concepto de producto

**Cine que te atrapa la mente.** Saint Cine se especializará en cine y series de terror, suspenso, misterio, ciencia ficción oscura y culto. La experiencia será visual, rápida y participativa, con una identidad cinematográfica propia y una lectura más profunda disponible en cada ficha. Se conserva la marca Saint Cine con su acento amarillo y la navegación oscura.

| Área | Contenido editorial | Ejemplo de criterio |
| --- | --- | --- |
| Terror & Tensión | Terror psicológico, sobrenatural, supervivencia y títulos de alta tensión | Hereditary |
| Mente & Intriga | Misterios, culto, giros de guion, viajes en el tiempo e intriga psicológica | Memento |
| Series | Miniseries y series afines a la temática | Thriller, misterio y ciencia ficción oscura |
| Cortos | Cortometrajes seleccionados con duración inferior a 20 minutos | Descubrimientos para una sesión breve |

Las áreas podrán solaparse. Las etiquetas describirán cualidades como giro de guion, bucle temporal, tensión alta, sobrenatural o final abierto. La duración y el tipo de la obra serán atributos propios del catálogo. Los géneros y los permisos editoriales existentes conservarán su función.

## 2. Diez decisiones del propietario

| Nº | Decisión consultada | Respuesta acordada |
| --- | --- | --- |
| 1 | Navegación | Cuatro áreas editoriales y accesos a Descubrir, Duelos y Cuenta. |
| 2 | Portada móvil | Feed vertical de tarjetas a pantalla casi completa. |
| 3 | Información de la tarjeta | Póster, gancho de una línea, año, duración y etiquetas. Tráiler al tocar. |
| 4 | Tipos y clasificación | Películas, series y cortos diferenciados, con áreas y etiquetas independientes. |
| 5 | Acciones personales | Guardar, ya vista, me interesa y listas personales. |
| 6 | Personalización | Elección inicial de gustos y adaptación según acciones, con opción de desactivar. |
| 7 | Duelos | Voto de cuenta registrada, resultado inmediato y siguiente duelo. |
| 8 | Clasificación | Elo por área y torneo semanal separado. |
| 9 | Metadatos externos | TMDb como fuente principal. Valorar OMDb tras revisar sus condiciones. |
| 10 | Evolución posterior | Perfil de gustos, retos y estadísticas personales. |

## 3. Experiencia propuesta

### Navegación y descubrimiento

- Móvil: portada de descubrimiento con una tarjeta casi a pantalla completa, desplazamiento vertical natural y controles con un toque. La barra inferior podría mostrar Descubrir, Duelos y Cuenta, con acceso a las cuatro áreas mediante un selector visible. En escritorio, utilizar una cuadrícula o columna de tarjetas con navegación visible.
- Cada tarjeta muestra una obra, un gancho sin spoilers de aproximadamente 15 palabras, año, duración y una etiqueta destacada. Acciones visibles para Guardar, Ya la vi, Me interesa, Ver ficha y reproducir tráiler. El gesto de deslizamiento puede tener botones equivalentes para teclado y lectores de pantalla.
- El feed carga grupos pequeños de tarjetas, evita repetir la misma obra en una sesión y recupera la posición al volver de una ficha. Debe ofrecer estado de carga, error y fin de resultados. El tráiler se reproduce por acción del usuario. La ficha y las noticias originales conservan la lectura extensa.
- Descubrimiento por tiempo disponible, nivel de tensión y temática. Un modo sorpresa seleccionará una obra según los filtros escogidos. Los usuarios podrán compartir un enlace a una ficha o a una lista pública cuando esa opción esté disponible.

### Duelos y comunidad

- Dos pósteres, una pregunta de preferencia y dos botones de voto. El usuario autenticado elige una obra o salta el duelo. Tras votar, ve porcentajes y cantidad de votos reales, con acceso al siguiente duelo.
- Clasificación Elo separada por área para comparar títulos de forma continua. El torneo semanal tendrá participantes, rondas y resultados propios. En la primera versión, las clasificaciones podrán mostrar un mínimo de votos y un estado provisional para títulos nuevos.
- Cada ficha podrá mostrar tres señales distintas: puntuación de críticas aprobadas de Saint Cine, puntuaciones externas identificadas por su fuente y posición de la obra en el ranking de duelos de su área.

### Perfil y hábitos de cine

- Biblioteca personal con obras guardadas, vistas y de interés. El usuario podrá organizar listas propias y revisar su historial de actividad.
- Perfil de gustos basado en áreas y etiquetas elegidas, con un resumen editable de preferencias. La personalización se podrá desactivar o reiniciar.
- Retos voluntarios, como descubrir cinco cortos o completar una selección de intriga. Las estadísticas mostrarán obras vistas, tiempo acumulado conocido, áreas favoritas, participación y evolución de los retos.
- Ideas para una etapa posterior: seguir listas públicas, selecciones colaborativas, calendario de estrenos, avisos elegidos por el usuario, enlaces de disponibilidad por país y una aplicación web instalable (PWA). Se priorizarán después de evaluar el uso de las funciones acordadas.

## 4. Punto de partida de la base de datos

La consulta de lectura de la base habitual `Noticias` confirmó 50 noticias, 50 obras, 50 relaciones obra-género, 50 relaciones noticia-obra, cuatro usuarios y cero críticas. Los géneros actuales en `Categoriaprincipal` son Terror, Comedia y Ficcion. Las 50 fichas importadas son DEMO y requieren revisión editorial de sus metadatos.

| Entidad actual | Papel en la evolución |
| --- | --- |
| `Obras` | Catálogo principal, con `Idobra`, tipo, título, sinopsis, estreno, director, duración, temporadas, póster y tráiler. Se ampliará para cortos y presentación rápida. |
| `Categoriaprincipal`, `ObrasCategorias` | Géneros y relaciones actuales. Permiten conservar el filtro y la autorización por género. |
| `Noticias`, `NoticiasObras`, `FotosP`, `subnoticias`, `Subnoticiafoto` | Publicaciones históricas, imágenes, vídeos y relaciones con el catálogo. Las fichas modernas seguirán enlazando estas publicaciones. |
| `Usuarios` | Identidad de quien guarda obras, vota y completa retos. Se reutilizará la sesión y la cuenta existente. |
| `Privilegios`, `Visualizacion`, `Categorias` | Permisos y asignaciones editoriales. Las nuevas áreas de navegación tendrán sus propias relaciones, de modo que un cambio en el menú no altere permisos. |
| `Criticas` | Una crítica por usuario y obra, de 1 a 10. Las aprobadas forman la media pública. El Elo y las notas externas estarán separados. |

Antes de importar nuevos datos, verificar los títulos y tipos de las 50 fichas, sus medios, fechas, duraciones y géneros. El contenido fuera de la nueva línea temática puede mantenerse en el catálogo o archivo y omitirse de las selecciones destacadas mediante estado editorial. Crear nuevos géneros como Suspenso o Misterio exigirá revisar sus asignaciones de permisos antes de habilitar edición.

## 5. Modelo de datos propuesto

Los nombres son propuestas de diseño. Se definirán tipos SQL, claves e índices en migraciones versionadas al implementar cada caso de uso.

| Fase | Entidad o cambio | Campos y relaciones principales |
| --- | --- | --- |
| 10.2 | `Obras` | Añadir `corto` a los tipos permitidos. Incorporar `gancho`, estado editorial, posible imagen de fondo y datos de verificación. `duracion` expresa minutos. Un corto de esta sección debe tener duración positiva e inferior a 20 minutos al publicarse. Una serie conserva las temporadas y puede tener duración por episodio. |
| 10.2 | `AreasEditoriales`, `ObrasAreas` | Identificador, nombre, slug, orden y estado; relación única obra-área, con posibilidad de varias áreas por obra. |
| 10.2 | `Etiquetas`, `ObrasEtiquetas` | Nombre, slug y relación única obra-etiqueta. Soporta filtros de tema, tono e intensidad. |
| 10.3 | `ObrasFuentes`, `ValoracionesExternas` | Identidad externa por proveedor y tipo, URL de origen, fecha de consulta; puntuación, escala, cantidad de votos si existe y fecha de actualización. Evitar duplicados de proveedor y obra. |
| 10.5 | `UsuarioObras` | Clave única usuario-obra y estados independientes de guardada, vista e interés, fecha de última actividad y fecha de visionado cuando se marque. |
| 10.5 | `ListasUsuario`, `ListasObras` | Propietario, título, visibilidad privada por defecto; relación lista-obra única con posición y fecha de alta. |
| 10.6 | `PreferenciasUsuario`, `UsuarioAreas`, `UsuarioEtiquetas` | Consentimiento y estado de personalización, áreas y etiquetas preferidas. Los intereses se podrán modificar y reiniciar. |
| 10.6 | `EventosDescubrimiento` | Solo los eventos necesarios para mejorar el feed, por ejemplo pasar, guardar o abrir ficha. Registrar identidad y fecha con conservación limitada, cuando la personalización esté activada. |
| 10.7 | `Duelos`, `VotosDuelo` | Identificador, dos obras distintas, área, estado y periodo. Un único voto por cuenta y duelo, con obra elegida que pertenezca a la pareja. Impedir parejas duplicadas dentro del mismo periodo y área. |
| 10.8 | `RankingObras`, `HistorialElo` | Clave obra-área, puntuación, partidas y fecha; evento por voto aplicado con valores anteriores y posteriores. Permite reconstruir resultados en orden. |
| 10.8 | `Torneos`, `TorneoParticipantes`, `TorneoDuelos` | Área, fechas, estado, obras inscritas, rondas, duelos asociados y resultados. Reglas de desempate y cierre por ronda. |
| 10.9 | `Retos`, `RetosUsuario` | Definición, periodo, condición y objetivo; participación voluntaria, progreso y finalización por cuenta. Las estadísticas se calculan inicialmente a partir de `UsuarioObras` y los votos. |

### Relaciones principales

```mermaid
erDiagram
    OBRAS ||--o{ OBRASAREAS : pertenece
    AREASEDITORIALES ||--o{ OBRASAREAS : clasifica
    OBRAS ||--o{ OBRASETIQUETAS : tiene
    ETIQUETAS ||--o{ OBRASETIQUETAS : describe
    OBRAS ||--o{ NOTICIASOBRAS : relaciona
    NOTICIAS ||--o{ NOTICIASOBRAS : contiene
    USUARIOS ||--o{ USUARIOOBRAS : registra
    OBRAS ||--o{ USUARIOOBRAS : integra
    USUARIOS ||--o{ LISTASUSUARIO : crea
    LISTASUSUARIO ||--o{ LISTASOBRAS : incluye
    OBRAS ||--o{ LISTASOBRAS : aparece
    AREASEDITORIALES ||--o{ DUELOS : organiza
    OBRAS ||--o{ DUELOS : participa
    USUARIOS ||--o{ VOTOSDUELO : emite
    DUELOS ||--o{ VOTOSDUELO : recibe
    OBRAS ||--o{ RANKINGOBRAS : puntua
    AREASEDITORIALES ||--o{ RANKINGOBRAS : agrupa
    OBRAS ||--o{ VALORACIONESEXTERNAS : obtiene
    OBRAS ||--o{ CRITICAS : recibe
    USUARIOS ||--o{ CRITICAS : escribe
```

## 6. Hoja de ruta por fases

| Fase | Trabajo | Resultado verificable |
| --- | --- | --- |
| 10.1 — Preparación técnica | Inventariar rutas, permisos, dependencias de las antiguas bases de pruebas, registros huérfanos y archivos de despliegue. Preparar respaldo, migraciones reproducibles y base aislada. Revisar las rutas editoriales duplicadas y priorizar su unificación conservando las URLs. | Entorno de pruebas regenerable, esquema documentado y casos de uso anteriores operativos. |
| 10.2 — Catálogo y áreas | Añadir cortos, áreas, etiquetas, ganchos y estado editorial. Adaptar `TipoObra`, `Obra`, repositorios MySQL, filtros, formularios y validaciones. Revisar las 50 fichas DEMO y sus asignaciones, prestando atención a los permisos. | Una película de intriga, una de terror, una serie y un corto se clasifican y filtran correctamente; permanecen accesibles las 50 noticias y sus medios. |
| 10.3 — Metadatos externos | Crear importación desde TMDb por coincidencia confirmada de título, año y tipo. Añadir adaptador de proveedor, sincronización programable, puntuaciones externas y revisión previa a la publicación. Evaluar OMDb como integración posterior. | Se pueden enriquecer fichas sin duplicarlas, conservando las correcciones editoriales y mostrando fuente y fecha de las notas. Si falla el proveedor, la ficha local sigue disponible. |
| 10.4 — Feed visual | Definir prototipo móvil y de escritorio; implementar navegación de cuatro áreas, scroll vertical, tarjetas, paginación por cursor, búsqueda y filtros. Añadir acciones de vista y reproducción, accesibilidad y estados vacíos. | Descubrir funciona por tacto, ratón y teclado. La navegación a ficha conserva posición; los cuatro tamaños 320, 390, 768 y 1440 px funcionan correctamente. |
| 10.5 — Biblioteca personal | Implementar Guardar, Ya la vi, Me interesa, creación/edición de listas y sincronización persistente con la cuenta actual. | Tras cerrar y abrir sesión se recuperan las acciones y listas. Cada usuario solo puede modificar sus propios datos. |
| 10.6 — Personalización | Selección inicial de gustos, algoritmo sencillo de afinidad, variedad, novedad y exclusión opcional de vistas. Añadir motivo de recomendación, modo sorpresa, control de personalización y reinicio. | Dos perfiles con gustos distintos reciben resultados acordes; un usuario puede volver a la selección editorial y borrar sus señales de personalización. |
| 10.7 — Duelos rápidos | Diseñar pantalla VS, emparejar obras del área, intercalar lados, registrar votos de cuenta autenticada y mostrar resultados reales con avance al siguiente duelo. | Cada cuenta vota una vez por duelo; reintentos y clics rápidos no duplican votos. Resultados y porcentajes coinciden con MySQL; se puede saltar un duelo. |
| 10.8 — Elo y torneos | Crear clasificación Elo por área con historial de actualizaciones y torneo semanal con inscripción, rondas, apertura, cierre y desempate. Definir horario de procesamiento y reglas de mínimo de votos. | Una secuencia de votos puede reconstruir el ranking; las actualizaciones concurrentes no pierden puntos. Al cerrar el torneo, resultados y campeón quedan consultables. |
| 10.9 — Perfil, retos y estadísticas | Mostrar gustos, listas, historial, contadores y retos voluntarios. Contabilizar duración conocida y distinguir series de cortos y películas. | Las estadísticas coinciden con los datos del usuario y cada reto progresa una vez por actividad válida. El usuario controla la visibilidad del perfil y de las listas. |
| 10.10 — Beta y optimización | Probar recorridos completos y accesibilidad, optimizar imágenes, consultas e índices, revisión de rendimiento y errores. Medir participación y priorizar solicitudes reales de comunidad antes de añadir PWA o funciones sociales. | Chrome automatiza rutas públicas, privadas y nuevas funciones sobre una copia aislada. Existe un informe de rendimiento, resultados, respaldo y procedimiento de actualización. |

### Orden de entrega

- Primera versión: 10.1–10.5. Catálogo fiable, áreas, feed, ficha visual y biblioteca personal.
- Segunda versión: 10.6–10.8. Personalización, duelos, ranking y torneo semanal.
- Tercera versión: 10.9–10.10. Perfil, retos, estadísticas y cierre de la beta.

## 7. Decisiones técnicas y reglas de implementación

- Mantener PHP, JavaScript y MySQL. Ampliar el módulo `app/obras/` y crear módulos `app/descubrimiento/`, `app/biblioteca/`, `app/duelos/`, `app/retos/` y, cuando se implemente, `app/perfil/`. Cada caso de uso tendrá dominio, aplicación, puertos y adaptadores en infraestructura cuando corresponda. Las rutas públicas PHP podrán ser entradas HTTP pequeñas, reutilizando la configuración y las vistas compartidas. Evitar una capa nueva por anticipado si el caso de uso aún no existe.
- Reutilizar `Obras.Idobra` y `Usuarios.Idusuario` con claves foráneas. Mantener escrituras relacionadas en transacciones, consultas preparadas, validación de sesión y CSRF. Crear índices sobre las búsquedas reales (área, tipo, etiquetas, usuario, fecha, periodo de duelo). Los endpoints del navegador devolverán respuestas JSON comprobables.
- Revisar con el propietario la apertura del registro a lectores. El alta actual requiere invitación. Los permisos editoriales continuarán separados de los permisos de un usuario que solo participa en el feed y los duelos.
- El Elo representa una preferencia relativa, con puntuación inicial propuesta de 1500 y factor de ajuste inicial de 32, ambos revisables. Cada voto válido actualizará las dos obras con una diferencia de puntos calculada según su probabilidad esperada. La inserción del voto y los cambios de Elo serán atómicos; se bloquearán las dos filas del ranking en orden estable. Un historial único por voto permitirá detectar aplicaciones repetidas y reconstruir el orden de cálculo. El torneo semanal conservará resultados separados del ranking general del área.
- Las notas de comunidad, externas y Elo se mostrarán por separado con sus escalas y procedencia. Una obra sin críticas aprobadas mostrará que aún no tiene valoraciones. Una respuesta externa sin dato dejará ese campo vacío.
- Añadir y validar cada migración en una base aislada antes de aplicarla a `Noticias`. Conservar relaciones, medios históricos y cuentas. Revisar el respaldo y obtener autorización para escribir en la base habitual. Mantener los scripts de preparación de pruebas y evitar que dependan de una base temporal específica. Registrar los resultados de cada fase y sus commits en `MEMORY.md` y `AUDITORIA.md`.

## 8. Fuente de datos externa

Se eligió TMDb para comenzar. Su documentación ofrece búsqueda por título, consulta de fichas, imágenes y datos localizados. El plan incluye buscar en español, guardar la referencia original y confirmar editorialmente las coincidencias dudosas. La aplicación consultará el proveedor desde PHP con una credencial local fuera de Git. Se revisarán atribución, licencia, límites de uso y condiciones de conservación de datos antes de integrar.

TMDb indica que su API de desarrolladores se ofrece para uso no comercial con atribución y que el uso comercial requiere consultar sus condiciones de licencia. OMDb anuncia una clave gratuita de hasta 1.000 solicitudes al día y licencia no comercial CC BY-NC 4.0 para su contenido. Valorar esta segunda fuente incluyendo la disponibilidad y condiciones de las calificaciones de terceros. Los datos pueden estar ausentes o cambiar, por lo que todas las puntuaciones deberán registrar fuente y actualización.

Documentación oficial consultada para el diseño:

- [TMDb — búsqueda y fichas](https://developer.themoviedb.org/docs/search-and-query-for-details)
- [TMDb — idiomas](https://developer.themoviedb.org/docs/languages)
- [TMDb — imágenes](https://developer.themoviedb.org/docs/image-basics)
- [TMDb — uso, licencia y atribución](https://developer.themoviedb.org/docs/faq)
- [OMDb — API y uso](https://www.omdbapi.com/)
- [OMDb — claves y límites](https://www.omdbapi.com/apikey.aspx)

## 9. Cómo evaluar el éxito

Las medidas de producto serán las obras guardadas por sesión de descubrimiento, aperturas de ficha, usuarios que regresan, porcentaje de duelos iniciados que terminan en voto, listas creadas y participación voluntaria en retos. Usar métricas agregadas y los mínimos datos necesarios. Para una primera beta conviene comparar estas medidas antes y después de cada versión, con tiempos de carga y accesibilidad como criterios técnicos.

La prioridad inmediata cuando se retome este plan será la fase 10.1, seguida por el catálogo editorial y el prototipo del feed. Se recomienda lanzar cuanto antes un recorrido pequeño de descubrimiento y votación que permita recoger opiniones del usuario real antes de ampliar las funciones sociales.
