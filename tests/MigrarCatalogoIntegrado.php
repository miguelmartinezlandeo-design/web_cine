<?php
// >>> Trasladar solo el catálogo vinculado a las noticias originales
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}

require dirname(__DIR__) . '/php/db_credentials.php';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

const BASE_INTEGRADA = 'Noticias_pruebas_2d5207536612';
const MIGRACIONES = [
    'tipo' => 'database/migrations/001_add_tipo_contenido_to_noticias.sql',
    'catalogo' => 'database/migrations/002_crear_obras_y_criticas.sql',
    'alias' => 'database/migrations/003_unique_usuario_alias.sql',
    'integridad_interacciones' => 'database/migrations/005_integridad_interacciones.sql',
];

$destino = $argv[1] ?? $database;
$aplicar = ($argv[2] ?? '') === '--aplicar';
if (($argv[2] ?? '') !== '' && !$aplicar) {
    throw new InvalidArgumentException('La opción disponible es --aplicar.');
}
if ($destino !== 'Noticias' && !preg_match('/^Noticias_pruebas_[a-f0-9]{12}$/', $destino)) {
    throw new InvalidArgumentException('El destino debe ser Noticias o una base de pruebas aislada.');
}
if ($destino === BASE_INTEGRADA) {
    throw new InvalidArgumentException('La base integrada es solo lectura y no puede ser el destino.');
}

$conexion = new mysqli($servername, $username, $password);
$conexion->set_charset('utf8mb4');

// >>> Delimitar nombres SQL a bases y tablas locales válidas
function identificadorMigracion(string $nombre): string
{
    if (!preg_match('/^[A-Za-z0-9_]+$/', $nombre)) {
        throw new RuntimeException('Identificador SQL no válido.');
    }
    return '`' . $nombre . '`';
}

function tablaMigracion(string $base, string $tabla): string
{
    return identificadorMigracion($base) . '.' . identificadorMigracion($tabla);
}

function tieneTabla(mysqli $conexion, string $base, string $tabla): bool
{
    $consulta = $conexion->prepare(
        'SELECT COUNT(*) cantidad FROM information_schema.TABLES WHERE TABLE_SCHEMA=? AND TABLE_NAME=? AND TABLE_TYPE=\'BASE TABLE\''
    );
    $consulta->bind_param('ss', $base, $tabla);
    $consulta->execute();
    return (int) $consulta->get_result()->fetch_assoc()['cantidad'] > 0;
}

function tieneColumna(mysqli $conexion, string $base, string $tabla, string $columna): bool
{
    $consulta = $conexion->prepare(
        'SELECT COUNT(*) cantidad FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=? AND TABLE_NAME=? AND COLUMN_NAME=?'
    );
    $consulta->bind_param('sss', $base, $tabla, $columna);
    $consulta->execute();
    return (int) $consulta->get_result()->fetch_assoc()['cantidad'] > 0;
}

function tieneIndice(mysqli $conexion, string $base, string $tabla, string $indice): bool
{
    $consulta = $conexion->prepare(
        'SELECT COUNT(*) cantidad FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=? AND TABLE_NAME=? AND INDEX_NAME=?'
    );
    $consulta->bind_param('sss', $base, $tabla, $indice);
    $consulta->execute();
    return (int) $consulta->get_result()->fetch_assoc()['cantidad'] > 0;
}

function tieneForaneaMigracion(mysqli $conexion, string $base, string $tabla, string $nombre): bool
{
    $consulta = $conexion->prepare(
        'SELECT COUNT(*) cantidad FROM information_schema.TABLE_CONSTRAINTS
         WHERE CONSTRAINT_SCHEMA=? AND TABLE_NAME=? AND CONSTRAINT_NAME=? AND CONSTRAINT_TYPE=\'FOREIGN KEY\''
    );
    $consulta->bind_param('sss', $base, $tabla, $nombre);
    $consulta->execute();
    return (int) $consulta->get_result()->fetch_assoc()['cantidad'] > 0;
}

function contarFilas(mysqli $conexion, string $base, string $tabla): int
{
    return (int) $conexion->query(
        'SELECT COUNT(*) cantidad FROM ' . tablaMigracion($base, $tabla)
    )->fetch_assoc()['cantidad'];
}

function ejecutarMigracion(mysqli $conexion, string $ruta): void
{
    $sql = file_get_contents(dirname(__DIR__) . '/' . $ruta);
    if ($sql === false || trim($sql) === '') {
        throw new RuntimeException('No se pudo leer una migración SQL.');
    }
    $conexion->multi_query($sql);
    do {
        $resultado = $conexion->store_result();
        if ($resultado instanceof mysqli_result) {
            $resultado->free();
        }
        if (!$conexion->more_results()) {
            break;
        }
        if (!$conexion->next_result()) {
            throw new RuntimeException('Falló la aplicación de una migración SQL.');
        }
    } while (true);
}

// >>> Crear un volcado privado antes de tocar la base habitual
function respaldarBaseMigracion(string $servidor, string $usuario, string $clave, string $base): string
{
    $carpeta = sys_get_temp_dir() . '/ov1-respaldo-' . gmdate('Ymd-His') . '-' . bin2hex(random_bytes(3));
    if (!mkdir($carpeta, 0700, true)) {
        throw new RuntimeException('No se pudo crear el directorio privado del respaldo.');
    }
    $archivo = $carpeta . '/' . $base . '.sql';
    $config = $carpeta . '/cliente.cnf';
    $escapar = static fn (string $valor): string => '"' . addcslashes($valor, "\\\"\n\r") . '"';
    $contenido = "[client]\n";
    $contenido .= 'host=' . $escapar($servidor) . "\n";
    $contenido .= 'user=' . $escapar($usuario) . "\n";
    $contenido .= 'password=' . $escapar($clave) . "\n";
    if (file_put_contents($config, $contenido, LOCK_EX) === false) {
        throw new RuntimeException('No se pudo preparar la configuración privada de respaldo.');
    }
    chmod($config, 0600);

    $comando = [
        '/usr/bin/mysqldump',
        '--defaults-extra-file=' . $config,
        '--single-transaction',
        '--routines',
        '--triggers',
        '--events',
        '--set-gtid-purged=OFF',
        '--databases',
        $base,
    ];
    $canales = [0 => ['pipe', 'r'], 1 => ['file', $archivo, 'wb'], 2 => ['pipe', 'w']];
    $proceso = proc_open($comando, $canales, $pipes);
    if (!is_resource($proceso)) {
        @unlink($config);
        throw new RuntimeException('No se pudo iniciar mysqldump.');
    }
    fclose($pipes[0]);
    $error = stream_get_contents($pipes[2]);
    fclose($pipes[2]);
    $codigo = proc_close($proceso);
    @unlink($config);
    if ($codigo !== 0 || !is_file($archivo) || filesize($archivo) === 0) {
        throw new RuntimeException('Falló el respaldo: ' . trim((string) $error));
    }
    chmod($archivo, 0600);
    $volcado = file_get_contents($archivo);
    if ($volcado === false || !str_contains($volcado, 'CREATE TABLE `Noticias`')) {
        throw new RuntimeException('El respaldo no contiene la tabla principal esperada.');
    }
    foreach (['Usuarios', 'FotosP', 'Subnoticiafoto', 'comentarios_noticias', 'votos_noticias'] as $tabla) {
        if (!str_contains($volcado, 'CREATE TABLE `' . $tabla . '`')) {
            throw new RuntimeException('El respaldo no contiene todas las tablas originales.');
        }
    }
    return $archivo;
}

if (!tieneTabla($conexion, BASE_INTEGRADA, 'Obras')) {
    throw new RuntimeException('No existe la base integrada de origen o no tiene catálogo.');
}
if (!tieneTabla($conexion, $destino, 'Noticias') || !tieneTabla($conexion, $destino, 'Usuarios')) {
    throw new RuntimeException('El destino no tiene las tablas originales de Saint Cine.');
}
foreach (['comentarios_noticias', 'reacciones_comentarios', 'votos_noticias'] as $tabla) {
    if (!tieneTabla($conexion, $destino, $tabla)) {
        throw new RuntimeException('Falta una tabla de interacciones necesaria para verificar el destino.');
    }
}

// >>> Verificar integridad existente antes de añadir claves foráneas
$referenciasInvalidas = [
    'comentarios sin noticia' => 'SELECT COUNT(*) FROM ' . tablaMigracion($destino, 'comentarios_noticias') . ' c
        LEFT JOIN ' . tablaMigracion($destino, 'Noticias') . ' n ON n.Idnoticia=c.Idnoticia WHERE n.Idnoticia IS NULL',
    'respuestas sin padre válido' => 'SELECT COUNT(*) FROM ' . tablaMigracion($destino, 'comentarios_noticias') . ' c
        LEFT JOIN ' . tablaMigracion($destino, 'comentarios_noticias') . ' p ON p.id=c.parent_id
        WHERE c.parent_id IS NOT NULL AND (p.id IS NULL OR p.Idnoticia<>c.Idnoticia)',
    'reacciones sin comentario' => 'SELECT COUNT(*) FROM ' . tablaMigracion($destino, 'reacciones_comentarios') . ' r
        LEFT JOIN ' . tablaMigracion($destino, 'comentarios_noticias') . ' c ON c.id=r.Idcomentario WHERE c.id IS NULL',
    'votos sin noticia' => 'SELECT COUNT(*) FROM ' . tablaMigracion($destino, 'votos_noticias') . ' v
        LEFT JOIN ' . tablaMigracion($destino, 'Noticias') . ' n ON n.Idnoticia=v.Idnoticia WHERE n.Idnoticia IS NULL',
];
foreach ($referenciasInvalidas as $tipo => $sql) {
    if ((int) $conexion->query($sql)->fetch_row()[0] !== 0) {
        throw new RuntimeException('El destino conserva ' . $tipo . '; no se aplicará la migración.');
    }
}

// >>> Exigir las 50 relaciones verificadas de noticias antiguas con obras DEMO
$integradas = $conexion->query(
    'SELECT COUNT(*) obras, COUNT(DISTINCT no.Idobra) obras_relacionadas,
            COUNT(DISTINCT no.Idnoticia) noticias_relacionadas
     FROM ' . tablaMigracion(BASE_INTEGRADA, 'Obras') . ' o
     LEFT JOIN ' . tablaMigracion(BASE_INTEGRADA, 'NoticiasObras') . ' no ON no.Idobra=o.Idobra
     WHERE o.titulo LIKE \'DEMO %\''
)->fetch_assoc();
if ((int) $integradas['obras'] !== 50 || (int) $integradas['obras_relacionadas'] !== 50
    || (int) $integradas['noticias_relacionadas'] !== 50) {
    throw new RuntimeException('La base integrada no conserva las 50 relaciones esperadas.');
}

$noticiasDestino = contarFilas($conexion, $destino, 'Noticias');
$noticiasCoincidentes = (int) $conexion->query(
    'SELECT COUNT(DISTINCT n.Idnoticia) cantidad FROM ' . tablaMigracion($destino, 'Noticias') . ' n
     JOIN ' . tablaMigracion(BASE_INTEGRADA, 'NoticiasObras') . ' no ON no.Idnoticia=n.Idnoticia
     JOIN ' . tablaMigracion(BASE_INTEGRADA, 'Obras') . ' o ON o.Idobra=no.Idobra AND o.titulo LIKE \'DEMO %\''
)->fetch_assoc()['cantidad'];
if ($noticiasDestino !== 50 || $noticiasCoincidentes !== 50) {
    throw new RuntimeException('El destino debe contener las mismas 50 noticias originales.');
}

$categoriasAusentes = (int) $conexion->query(
    'SELECT COUNT(*) cantidad FROM ' . tablaMigracion(BASE_INTEGRADA, 'ObrasCategorias') . ' oc
     JOIN ' . tablaMigracion(BASE_INTEGRADA, 'Obras') . ' o ON o.Idobra=oc.Idobra AND o.titulo LIKE \'DEMO %\'
     LEFT JOIN ' . tablaMigracion($destino, 'Categoriaprincipal') . ' c ON c.Idcategoriap=oc.Idcategoriap
     WHERE c.Idcategoriap IS NULL'
)->fetch_assoc()['cantidad'];
if ($categoriasAusentes !== 0) {
    throw new RuntimeException('Faltan géneros originales necesarios para las obras.');
}

$foraneasEsperadas = [
    'comentarios_noticias' => ['fk_comentarios_noticia', 'fk_comentarios_padre'],
    'reacciones_comentarios' => ['fk_reacciones_comentario'],
    'votos_noticias' => ['fk_votos_noticia'],
];
$cantidadForaneas = 0;
foreach ($foraneasEsperadas as $tabla => $nombres) {
    foreach ($nombres as $nombre) {
        $cantidadForaneas += tieneForaneaMigracion($conexion, $destino, $tabla, $nombre) ? 1 : 0;
    }
}
if ($cantidadForaneas !== 0 && $cantidadForaneas !== 4) {
    throw new RuntimeException('El destino tiene una migración parcial de integridad; se detiene sin cambios.');
}

$migraciones = [
    'tipo' => !tieneColumna($conexion, $destino, 'Noticias', 'tipo_contenido'),
    'catalogo' => !tieneTabla($conexion, $destino, 'Obras'),
    'alias' => !tieneIndice($conexion, $destino, 'Usuarios', 'uq_usuarios_alias'),
    'integridad_interacciones' => $cantidadForaneas === 0,
];
$tablasCatalogo = ['Obras', 'ObrasCategorias', 'NoticiasObras', 'Criticas'];
$tablasExistentes = count(array_filter(
    $tablasCatalogo,
    fn (string $tabla): bool => tieneTabla($conexion, $destino, $tabla)
));
if ($tablasExistentes !== 0 && $tablasExistentes !== count($tablasCatalogo)) {
    throw new RuntimeException('El catálogo del destino está parcialmente creado; se detiene sin cambios.');
}

$aliasDuplicados = (int) $conexion->query(
    'SELECT COUNT(*) cantidad FROM (
        SELECT Alias FROM ' . tablaMigracion($destino, 'Usuarios') . ' GROUP BY Alias HAVING COUNT(*)>1
     ) duplicados'
)->fetch_assoc()['cantidad'];
if ($aliasDuplicados !== 0) {
    throw new RuntimeException('Hay alias duplicados; la migración de índice único no se puede aplicar.');
}

$totalObrasDestino = $tablasExistentes ? contarFilas($conexion, $destino, 'Obras') : 0;
$totalDemoDestino = $tablasExistentes
    ? (int) $conexion->query(
        'SELECT COUNT(*) cantidad FROM ' . tablaMigracion($destino, 'Obras') . ' WHERE titulo LIKE \'DEMO %\''
    )->fetch_assoc()['cantidad']
    : 0;
if ($totalObrasDestino !== 0 && ($totalObrasDestino !== 50 || $totalDemoDestino !== 50)) {
    throw new RuntimeException('El destino ya tiene obras ajenas a esta migración; se detiene sin combinarlas.');
}

$obrasCategoriasOrigen = (int) $conexion->query(
    'SELECT COUNT(*) cantidad FROM ' . tablaMigracion(BASE_INTEGRADA, 'ObrasCategorias') . ' oc
     JOIN ' . tablaMigracion(BASE_INTEGRADA, 'Obras') . ' o ON o.Idobra=oc.Idobra AND o.titulo LIKE \'DEMO %\''
)->fetch_assoc()['cantidad'];
if ($obrasCategoriasOrigen !== 50) {
    throw new RuntimeException('Cada obra DEMO debe conservar una relación de género.');
}
$relacionesDestino = $tablasExistentes
    ? (int) $conexion->query(
        'SELECT COUNT(*) cantidad FROM ' . tablaMigracion($destino, 'NoticiasObras') . ' no
         JOIN ' . tablaMigracion($destino, 'Obras') . ' o ON o.Idobra=no.Idobra AND o.titulo LIKE \'DEMO %\''
    )->fetch_assoc()['cantidad']
    : 0;
$categoriasDestino = $tablasExistentes ? contarFilas($conexion, $destino, 'ObrasCategorias') : 0;
if ($totalObrasDestino === 50 && ($relacionesDestino !== 50 || $categoriasDestino !== $obrasCategoriasOrigen)) {
    throw new RuntimeException('El catálogo ya existe, pero sus relaciones están incompletas.');
}

echo 'Destino: ' . $destino . "\n";
echo 'Origen integrado: ' . BASE_INTEGRADA . "\n";
echo 'Noticias originales conservadas: ' . $noticiasDestino . "\n";
echo "Obras DEMO verificadas para transferir: 50\n";
echo 'Relaciones de género: ' . $obrasCategoriasOrigen . "\n";
echo 'Migraciones pendientes: ' . implode(', ', array_keys(array_filter($migraciones))) . "\n";
echo $aplicar ? "Modo: aplicar\n" : "Modo: simulación; no se escribió en MySQL.\n";
if (!$aplicar) {
    exit(0);
}

if ($destino === 'Noticias') {
    $respaldo = respaldarBaseMigracion($servername, $username, $password, $destino);
    echo 'Respaldo privado creado y comprobado: ' . $respaldo . "\n";
}

// >>> Aplicar solo cambios aditivos después de validar la copia
$conexion->select_db($destino);
foreach ($migraciones as $nombre => $pendiente) {
    if ($pendiente) {
        ejecutarMigracion($conexion, MIGRACIONES[$nombre]);
    }
}

$conexion->begin_transaction();
try {
    if ($totalObrasDestino === 0) {
        $conexion->query(
            'INSERT INTO ' . tablaMigracion($destino, 'Obras') . '
                (Idobra,titulo,tipo,sinopsis,fecha_estreno,director,duracion,temporadas,poster,trailer,fecha_creacion)
             SELECT Idobra,titulo,tipo,sinopsis,fecha_estreno,director,duracion,temporadas,poster,trailer,fecha_creacion
             FROM ' . tablaMigracion(BASE_INTEGRADA, 'Obras') . ' WHERE titulo LIKE \'DEMO %\''
        );
        $conexion->query(
            'INSERT INTO ' . tablaMigracion($destino, 'ObrasCategorias') . ' (Idobra,Idcategoriap)
             SELECT oc.Idobra,oc.Idcategoriap FROM ' . tablaMigracion(BASE_INTEGRADA, 'ObrasCategorias') . ' oc
             JOIN ' . tablaMigracion(BASE_INTEGRADA, 'Obras') . ' o ON o.Idobra=oc.Idobra AND o.titulo LIKE \'DEMO %\''
        );
        $conexion->query(
            'INSERT INTO ' . tablaMigracion($destino, 'NoticiasObras') . ' (Idnoticia,Idobra)
             SELECT no.Idnoticia,no.Idobra FROM ' . tablaMigracion(BASE_INTEGRADA, 'NoticiasObras') . ' no
             JOIN ' . tablaMigracion(BASE_INTEGRADA, 'Obras') . ' o ON o.Idobra=no.Idobra AND o.titulo LIKE \'DEMO %\''
        );
    }
    $conexion->query(
        'UPDATE ' . tablaMigracion($destino, 'Noticias') . ' n
         JOIN ' . tablaMigracion($destino, 'NoticiasObras') . ' no ON no.Idnoticia=n.Idnoticia
         JOIN ' . tablaMigracion($destino, 'Obras') . ' o ON o.Idobra=no.Idobra AND o.titulo LIKE \'DEMO %\'
         SET n.tipo_contenido=\'evaluacion\' WHERE n.tipo_contenido IS NULL'
    );

    $resumen = $conexion->query(
        'SELECT COUNT(*) obras,
                SUM(o.tipo=\'pelicula\') peliculas,
                COUNT(DISTINCT no.Idnoticia) noticias,
                SUM(o.poster IS NOT NULL AND o.poster<>\'\') posters,
                SUM(o.trailer IS NOT NULL AND o.trailer<>\'\') trailers
         FROM ' . tablaMigracion($destino, 'Obras') . ' o
         LEFT JOIN ' . tablaMigracion($destino, 'NoticiasObras') . ' no ON no.Idobra=o.Idobra
         WHERE o.titulo LIKE \'DEMO %\''
    )->fetch_assoc();
    $tiposEvaluacion = (int) $conexion->query(
        'SELECT COUNT(DISTINCT n.Idnoticia) cantidad FROM ' . tablaMigracion($destino, 'Noticias') . ' n
         JOIN ' . tablaMigracion($destino, 'NoticiasObras') . ' no ON no.Idnoticia=n.Idnoticia
         JOIN ' . tablaMigracion($destino, 'Obras') . ' o ON o.Idobra=no.Idobra AND o.titulo LIKE \'DEMO %\'
         WHERE n.tipo_contenido=\'evaluacion\''
    )->fetch_assoc()['cantidad'];
    $postersCoinciden = (int) $conexion->query(
        'SELECT COUNT(*) cantidad FROM ' . tablaMigracion($destino, 'Obras') . ' o
         JOIN ' . tablaMigracion(BASE_INTEGRADA, 'Obras') . ' fuente ON fuente.Idobra=o.Idobra
         WHERE fuente.titulo LIKE \'DEMO %\' AND o.poster=fuente.poster AND o.trailer=fuente.trailer'
    )->fetch_assoc()['cantidad'];
    if ((int) $resumen['obras'] !== 50 || (int) $resumen['peliculas'] !== 50
        || (int) $resumen['noticias'] !== 50 || (int) $resumen['posters'] !== 50
        || (int) $resumen['trailers'] !== 50 || $tiposEvaluacion !== 50 || $postersCoinciden !== 50) {
        throw new RuntimeException('La validación de filas, relaciones, tipos o medios no coincide.');
    }
    $conexion->commit();
} catch (Throwable $error) {
    $conexion->rollback();
    throw $error;
}

echo "Aplicación y verificación completadas: 50 obras, 50 noticias, 50 pósteres y 50 tráileres.\n";
$conexion->close();
