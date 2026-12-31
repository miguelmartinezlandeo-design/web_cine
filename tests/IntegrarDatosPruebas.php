<?php
// >>> Combinar los datos reales con las muestras en una copia de pruebas
declare(strict_types=1);

require dirname(__DIR__) . '/php/db_credentials.php';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

const BASE_ORIGEN = 'Noticias';
const BASE_DESTINO = 'Noticias_pruebas_2d5207536612';

$conexion = new mysqli($servername, $username, $password);
$conexion->set_charset('utf8mb4');

// >>> Validar nombres de bases y tablas antes de usarlos en SQL
function identificador(string $nombre): string
{
    if (!preg_match('/^[A-Za-z0-9_]+$/', $nombre)) {
        throw new RuntimeException('Nombre de tabla o base no válido.');
    }
    return '`' . $nombre . '`';
}

function tabla(string $base, string $nombre): string
{
    return identificador($base) . '.' . identificador($nombre);
}

function filas(mysqli $conexion, string $base, string $nombre): array
{
    $resultado = $conexion->query('SELECT * FROM ' . tabla($base, $nombre));
    return $resultado->fetch_all(MYSQLI_ASSOC);
}

function contar(mysqli $conexion, string $base, string $nombre): int
{
    $resultado = $conexion->query('SELECT COUNT(*) AS cantidad FROM ' . tabla($base, $nombre));
    return (int) $resultado->fetch_assoc()['cantidad'];
}

function maximo(mysqli $conexion, string $base, string $nombre, string $columna): int
{
    $resultado = $conexion->query(
        'SELECT COALESCE(MAX(' . identificador($columna) . '), 0) AS maximo FROM ' . tabla($base, $nombre)
    );
    return (int) $resultado->fetch_assoc()['maximo'];
}

function cortarTexto(string $texto, int $limite): string
{
    if (function_exists('mb_substr')) {
        return mb_substr($texto, 0, $limite, 'UTF-8');
    }
    return substr($texto, 0, $limite);
}

function valorSql(mysqli $conexion, mixed $valor): string
{
    if ($valor === null) {
        return 'NULL';
    }
    return "'" . $conexion->real_escape_string((string) $valor) . "'";
}

function insertarFila(mysqli $conexion, string $base, string $nombre, array $fila): void
{
    $columnas = array_keys($fila);
    $nombres = implode(', ', array_map('identificador', $columnas));
    $valores = implode(', ', array_map(
        fn (mixed $valor): string => valorSql($conexion, $valor),
        array_values($fila)
    ));
    $conexion->query('INSERT INTO ' . tabla($base, $nombre) . ' (' . $nombres . ') VALUES (' . $valores . ')');
}

// >>> Guardar una huella sin imprimir el contenido de la base
function tablas(mysqli $conexion, string $base): array
{
    $consulta = $conexion->prepare(
        "SELECT TABLE_NAME FROM information_schema.TABLES
         WHERE TABLE_SCHEMA=? AND TABLE_TYPE='BASE TABLE' ORDER BY TABLE_NAME"
    );
    $consulta->bind_param('s', $base);
    $consulta->execute();
    return array_column($consulta->get_result()->fetch_all(MYSQLI_ASSOC), 'TABLE_NAME');
}

function columnasClave(mysqli $conexion, string $base, string $nombre): array
{
    $consulta = $conexion->prepare(
        "SELECT COLUMN_NAME FROM information_schema.STATISTICS
         WHERE TABLE_SCHEMA=? AND TABLE_NAME=? AND INDEX_NAME='PRIMARY' ORDER BY SEQ_IN_INDEX"
    );
    $consulta->bind_param('ss', $base, $nombre);
    $consulta->execute();
    return array_column($consulta->get_result()->fetch_all(MYSQLI_ASSOC), 'COLUMN_NAME');
}

function huellaBase(mysqli $conexion, string $base): string
{
    $huella = hash_init('sha256');
    foreach (tablas($conexion, $base) as $nombre) {
        hash_update($huella, $nombre . "\n");
        $clave = columnasClave($conexion, $base, $nombre);
        if (!$clave) {
            throw new RuntimeException("La tabla $nombre no tiene clave primaria para verificarla.");
        }
        $orden = implode(', ', array_map('identificador', $clave));
        $resultado = $conexion->query('SELECT * FROM ' . tabla($base, $nombre) . ' ORDER BY ' . $orden);
        while ($fila = $resultado->fetch_assoc()) {
            hash_update($huella, json_encode($fila, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE) . "\n");
        }
    }
    return hash_final($huella);
}

// >>> Crear respaldos privados antes de escribir en MySQL
function respaldarBase(string $servidor, string $usuario, string $clave, string $base, string $carpeta): string
{
    $archivo = $carpeta . '/' . $base . '.sql';
    $config = $carpeta . '/cliente.cnf';
    $escapar = static fn (string $valor): string => '"' . addcslashes($valor, "\\\"\n\r") . '"';
    $contenido = "[client]\n";
    $contenido .= 'host=' . $escapar($servidor) . "\n";
    $contenido .= 'user=' . $escapar($usuario) . "\n";
    $contenido .= 'password=' . $escapar($clave) . "\n";
    file_put_contents($config, $contenido, LOCK_EX);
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
        throw new RuntimeException('No se pudo iniciar mysqldump.');
    }
    fclose($pipes[0]);
    $error = stream_get_contents($pipes[2]);
    fclose($pipes[2]);
    $codigo = proc_close($proceso);
    if ($codigo !== 0 || !is_file($archivo) || filesize($archivo) === 0) {
        throw new RuntimeException('Falló el respaldo de ' . $base . ': ' . trim((string) $error));
    }
    chmod($archivo, 0600);
    return $archivo;
}

function iniciarRespaldo(string $servidor, string $usuario, string $clave): string
{
    $carpeta = sys_get_temp_dir() . '/ov1-integracion-' . gmdate('Ymd-His') . '-' . bin2hex(random_bytes(3));
    if (!mkdir($carpeta, 0700, true)) {
        throw new RuntimeException('No se pudo crear la carpeta privada de respaldo.');
    }
    respaldarBase($servidor, $usuario, $clave, BASE_ORIGEN, $carpeta);
    respaldarBase($servidor, $usuario, $clave, BASE_DESTINO, $carpeta);
    @unlink($carpeta . '/cliente.cnf');
    return $carpeta;
}

// >>> Copiar la estructura y las filas de la base de pruebas a un ensayo temporal
function clonarBase(mysqli $conexion, string $origen, string $destino): void
{
    $consulta = $conexion->prepare(
        'SELECT DEFAULT_CHARACTER_SET_NAME, DEFAULT_COLLATION_NAME FROM information_schema.SCHEMATA WHERE SCHEMA_NAME=?'
    );
    $consulta->bind_param('s', $origen);
    $consulta->execute();
    $datosBase = $consulta->get_result()->fetch_assoc();
    if (!$datosBase) {
        throw new RuntimeException('No se encontró la base que se va a ensayar.');
    }
    $charset = (string) $datosBase['DEFAULT_CHARACTER_SET_NAME'];
    $collation = (string) $datosBase['DEFAULT_COLLATION_NAME'];
    if (!preg_match('/^[A-Za-z0-9_]+$/', $charset) || !preg_match('/^[A-Za-z0-9_]+$/', $collation)) {
        throw new RuntimeException('La codificación de la base no es válida.');
    }
    $conexion->query('CREATE DATABASE ' . identificador($destino) . " CHARACTER SET $charset COLLATE $collation");

    $lista = tablas($conexion, $origen);
    $conexion->query('SET FOREIGN_KEY_CHECKS=0');
    try {
        foreach ($lista as $nombre) {
            $resultado = $conexion->query('SHOW CREATE TABLE ' . tabla($origen, $nombre));
            $definicion = $resultado->fetch_row()[1];
            $definicion = preg_replace('/^CREATE TABLE `[^`]+`/', 'CREATE TABLE ' . identificador($nombre), $definicion, 1);
            $conexion->select_db($destino);
            $conexion->query($definicion);
        }
        foreach ($lista as $nombre) {
            $conexion->query('INSERT INTO ' . tabla($destino, $nombre) . ' SELECT * FROM ' . tabla($origen, $nombre));
        }
    } finally {
        $conexion->query('SET FOREIGN_KEY_CHECKS=1');
    }
}

// >>> Reservar IDs de muestra por encima de toda referencia histórica
function maximoReferenciado(mysqli $conexion, string $base): int
{
    $maximo = 0;
    $tablasConNoticia = [
        'Noticias' => 'Idnoticia', 'FotosP' => 'Idnoticia', 'Notas' => 'Idnoticia',
        'Comentarios' => 'Idnoticia', 'subnoticias' => 'Idnoticia',
        'comentarios_noticias' => 'Idnoticia', 'votos_noticias' => 'Idnoticia',
        'visitas_noticias' => 'Idnoticia',
    ];
    foreach ($tablasConNoticia as $nombre => $columna) {
        $maximo = max($maximo, maximo($conexion, $base, $nombre, $columna));
    }
    return $maximo;
}

// >>> Revisar IDs repetidos antes de combinar tablas históricas
function contarChoques(mysqli $conexion, string $origen, string $destino, string $nombre, string $clave): int
{
    $sql = 'SELECT COUNT(*) cantidad FROM ' . tabla($origen, $nombre) . ' a JOIN ' . tabla($destino, $nombre)
        . ' b ON a.' . identificador($clave) . '=b.' . identificador($clave);
    return (int) $conexion->query($sql)->fetch_assoc()['cantidad'];
}

// >>> Detectar si la misma integración ya se ejecutó
function integracionCompleta(mysqli $conexion, string $origen, string $destino): bool
{
    $noticiasOrigen = contar($conexion, $origen, 'Noticias');
    $noticiasCompartidas = (int) $conexion->query(
        'SELECT COUNT(*) cantidad FROM ' . tabla($origen, 'Noticias') . ' a JOIN ' .
        tabla($destino, 'Noticias') . ' b ON b.Idnoticia=a.Idnoticia'
    )->fetch_assoc()['cantidad'];
    if ($noticiasOrigen !== 50 || $noticiasCompartidas !== 50) {
        return false;
    }

    $comentarios = (int) $conexion->query(
        'SELECT COUNT(*) cantidad FROM ' . tabla($destino, 'comentarios_noticias') . ' c JOIN ' .
        tabla($origen, 'Noticias') . " n ON n.Idnoticia=c.Idnoticia
         WHERE c.nombre LIKE 'Visitante DEMO %' AND c.estado='aprobado'
           AND LENGTH(c.comentario)-LENGTH(REPLACE(c.comentario, CHAR(10), ''))=1"
    )->fetch_assoc()['cantidad'];
    $obras = (int) $conexion->query(
        'SELECT COUNT(*) cantidad FROM ' . tabla($destino, 'NoticiasObras') . ' no JOIN ' .
        tabla($origen, 'Noticias') . ' n ON n.Idnoticia=no.Idnoticia JOIN ' .
        tabla($destino, 'Obras') . " o ON o.Idobra=no.Idobra AND o.titulo LIKE 'DEMO %'"
    )->fetch_assoc()['cantidad'];
    return $comentarios === 50 && $obras === 50;
}

function remapearNoticiasMuestra(mysqli $conexion, string $base, int $primerId): array
{
    $resultado = $conexion->query('SELECT Idnoticia FROM ' . tabla($base, 'Noticias') . ' ORDER BY Idnoticia');
    $mapa = [];
    $siguiente = $primerId;
    while ($fila = $resultado->fetch_assoc()) {
        $mapa[(int) $fila['Idnoticia']] = $siguiente++;
    }

    $hijas = [
        ['FotosP', 'Idnoticia'], ['Notas', 'Idnoticia'], ['Comentarios', 'Idnoticia'],
        ['subnoticias', 'Idnoticia'], ['comentarios_noticias', 'Idnoticia'],
        ['votos_noticias', 'Idnoticia'], ['visitas_noticias', 'Idnoticia'],
        ['NoticiasObras', 'Idnoticia'],
    ];
    $conexion->query('SET FOREIGN_KEY_CHECKS=0');
    try {
        foreach ($mapa as $anterior => $nuevo) {
            foreach ($hijas as [$nombre, $columna]) {
                $consulta = $conexion->prepare(
                    'UPDATE ' . tabla($base, $nombre) . ' SET ' . identificador($columna) . '=? WHERE ' . identificador($columna) . '=?'
                );
                $consulta->bind_param('ii', $nuevo, $anterior);
                $consulta->execute();
            }
            $consulta = $conexion->prepare(
                'UPDATE ' . tabla($base, 'Noticias') . ' SET Idnoticia=? WHERE Idnoticia=?'
            );
            $consulta->bind_param('ii', $nuevo, $anterior);
            $consulta->execute();
        }
    } finally {
        $conexion->query('SET FOREIGN_KEY_CHECKS=1');
    }
    return $mapa;
}

// >>> Obtener la foto y el primer vídeo de YouTube de una noticia real
function mediosOriginalesNoticia(mysqli $conexion, string $base, int $idNoticia): array
{
    $consultaFoto = $conexion->prepare(
        'SELECT Foton FROM ' . tabla($base, 'FotosP') . ' WHERE Idnoticia=? ORDER BY IdFoto LIMIT 1'
    );
    $consultaFoto->bind_param('i', $idNoticia);
    $consultaFoto->execute();
    $foto = $consultaFoto->get_result()->fetch_assoc()['Foton'] ?? null;

    $consultaVideo = $conexion->prepare(
        'SELECT sf.foto FROM ' . tabla($base, 'subnoticias') . ' s
         JOIN ' . tabla($base, 'Subnoticiafoto') . ' sf ON sf.Idsubnoticias=s.Idsubnoticias
         WHERE s.Idnoticia=? AND sf.foto REGEXP \'^[A-Za-z0-9_-]{11}$\'
         ORDER BY sf.nsfoto LIMIT 1'
    );
    $consultaVideo->bind_param('i', $idNoticia);
    $consultaVideo->execute();
    $video = $consultaVideo->get_result()->fetch_assoc()['foto'] ?? null;

    return ['poster' => $foto, 'trailer' => $video];
}

// >>> Dar variedad a las muestras y ponerlas detrás de las noticias antiguas
function prepararNoticiasMuestra(mysqli $conexion, string $origen, string $destino, array $mapa): void
{
    if (!$mapa) {
        return;
    }

    $consulta = $conexion->query(
        'SELECT Foton FROM ' . tabla($origen, 'FotosP') .
        " WHERE Foton IS NOT NULL AND Foton<>'' GROUP BY Foton ORDER BY MIN(IdFoto)"
    );
    $fotos = array_column($consulta->fetch_all(MYSQLI_ASSOC), 'Foton');
    $idsMuestra = array_values($mapa);
    if (count($fotos) < count($idsMuestra)) {
        throw new RuntimeException('Faltan fotos distintas para las publicaciones de muestra.');
    }

    $actualizarFoto = $conexion->prepare(
        'UPDATE ' . tabla($destino, 'FotosP') . ' SET Foton=? WHERE Idnoticia=?'
    );
    foreach ($idsMuestra as $indice => $idNoticia) {
        $ruta = $fotos[$indice];
        $actualizarFoto->bind_param('si', $ruta, $idNoticia);
        $actualizarFoto->execute();
    }

    $resultadoFecha = $conexion->query(
        'SELECT MIN(Fecha) AS fecha FROM ' . tabla($origen, 'Noticias')
    )->fetch_assoc();
    if (empty($resultadoFecha['fecha'])) {
        throw new RuntimeException('No se pudo encontrar la fecha de las noticias reales.');
    }
    $fechaMuestra = (new DateTimeImmutable($resultadoFecha['fecha']))->modify('-1 second')->format('Y-m-d H:i:s');
    $actualizarFecha = $conexion->prepare(
        'UPDATE ' . tabla($destino, 'Noticias') . ' SET Fecha=? WHERE Idnoticia=?'
    );
    foreach ($idsMuestra as $idNoticia) {
        $actualizarFecha->bind_param('si', $fechaMuestra, $idNoticia);
        $actualizarFecha->execute();
    }
}

// >>> Aplicar la migración de medios solo sobre una copia de pruebas
function ejecutarMigracionMedios(mysqli $conexion, string $base): void
{
    $archivo = dirname(__DIR__) . '/database/migrations/004_enlazar_medios_integrados.sql';
    $sql = file_get_contents($archivo);
    if ($sql === false) {
        throw new RuntimeException('No se pudo leer la migración de medios.');
    }
    $conexion->select_db($base);
    $conexion->multi_query($sql);
    do {
        $resultado = $conexion->store_result();
        if ($resultado instanceof mysqli_result) {
            $resultado->free();
        }
    } while ($conexion->more_results() && $conexion->next_result());
}

function verificarMediosIntegrados(mysqli $conexion, string $base): void
{
    $totalDemo = (int) $conexion->query(
        'SELECT COUNT(*) cantidad FROM ' . tabla($base, 'Obras') . " WHERE titulo LIKE 'DEMO %'"
    )->fetch_assoc()['cantidad'];
    $fotosCorrectas = (int) $conexion->query(
        'SELECT COUNT(*) cantidad FROM ' . tabla($base, 'Obras') . ' o
         JOIN ' . tabla($base, 'NoticiasObras') . ' no ON no.Idobra=o.Idobra
         JOIN (SELECT Idnoticia, MIN(IdFoto) AS IdFoto FROM ' . tabla($base, 'FotosP') . ' GROUP BY Idnoticia) primera
           ON primera.Idnoticia=no.Idnoticia
         JOIN ' . tabla($base, 'FotosP') . ' f ON f.IdFoto=primera.IdFoto
         WHERE o.titulo LIKE \'DEMO %\' AND o.poster=f.Foton'
    )->fetch_assoc()['cantidad'];
    $videosCorrectos = (int) $conexion->query(
        'SELECT COUNT(*) cantidad FROM ' . tabla($base, 'Obras') . ' o
         JOIN ' . tabla($base, 'NoticiasObras') . ' no ON no.Idobra=o.Idobra
         JOIN ' . tabla($base, 'subnoticias') . ' s ON s.Idnoticia=no.Idnoticia
         JOIN ' . tabla($base, 'Subnoticiafoto') . ' sf ON sf.Idsubnoticias=s.Idsubnoticias
         WHERE o.titulo LIKE \'DEMO %\' AND sf.foto REGEXP \'^[A-Za-z0-9_-]{11}$\'
           AND sf.nsfoto=(SELECT MIN(sf2.nsfoto) FROM ' . tabla($base, 'subnoticias') . ' s2
                          JOIN ' . tabla($base, 'Subnoticiafoto') . ' sf2 ON sf2.Idsubnoticias=s2.Idsubnoticias
                          WHERE s2.Idnoticia=no.Idnoticia AND sf2.foto REGEXP \'^[A-Za-z0-9_-]{11}$\')
           AND o.trailer=sf.foto'
    )->fetch_assoc()['cantidad'];
    $fotosMuestra = (int) $conexion->query(
        'SELECT COUNT(DISTINCT f.Foton) cantidad FROM ' . tabla($base, 'Noticias') . ' n
         JOIN ' . tabla($base, 'FotosP') . ' f ON f.Idnoticia=n.Idnoticia WHERE n.Idnoticia BETWEEN 1152 AND 1171'
    )->fetch_assoc()['cantidad'];
    $fechasCorrectas = (int) $conexion->query(
        'SELECT (MAX(CASE WHEN Idnoticia BETWEEN 1152 AND 1171 THEN Fecha END)
                 < MIN(CASE WHEN Idnoticia BETWEEN 87 AND 136 THEN Fecha END)) AS correcto
         FROM ' . tabla($base, 'Noticias')
    )->fetch_assoc()['correcto'];

    if ($totalDemo !== 50 || $fotosCorrectas !== 50 || $videosCorrectos !== 50
        || $fotosMuestra !== 20 || $fechasCorrectas !== 1) {
        throw new RuntimeException('La migración no dejó las fotos, vídeos y orden de portada esperados.');
    }
}

// >>> Insertar datos antiguos manteniendo el mapa de sus relaciones
function integrarDatos(mysqli $conexion, string $origen, string $destino): array
{
    $conteosEsperados = [];
    $tablasOrigen = tablas($conexion, $origen);
    foreach (tablas($conexion, $destino) as $nombre) {
        $conteosEsperados[$nombre] = contar($conexion, $destino, $nombre);
        if ($nombre !== 'Categoriaprincipal' && in_array($nombre, $tablasOrigen, true)) {
            $conteosEsperados[$nombre] += contar($conexion, $origen, $nombre);
        }
    }
    foreach (['Obras', 'ObrasCategorias', 'NoticiasObras'] as $nombre) {
        $conteosEsperados[$nombre] += 50;
    }
    $conteosEsperados['comentarios_noticias'] += 50;

    $limiteId = max(maximoReferenciado($conexion, $origen), maximoReferenciado($conexion, $destino));
    $primerIdNoticiaMuestra = $limiteId + 1000;
    $conexion->query(
        'ALTER TABLE ' . tabla($destino, 'Noticias') . ' AUTO_INCREMENT=' . $primerIdNoticiaMuestra
    );
    $conexion->begin_transaction();
    try {
        $mapaNoticiasMuestra = remapearNoticiasMuestra($conexion, $destino, $primerIdNoticiaMuestra);
        prepararNoticiasMuestra($conexion, $origen, $destino, $mapaNoticiasMuestra);

        $mapaUsuarios = [];
        $siguienteUsuario = maximo($conexion, $destino, 'Usuarios', 'Idusuario') + 1;
        foreach (filas($conexion, $origen, 'Usuarios') as $fila) {
            $idAnterior = (int) $fila['Idusuario'];
            $mapaUsuarios[$idAnterior] = $siguienteUsuario;
            $fila['Idusuario'] = $siguienteUsuario++;
            insertarFila($conexion, $destino, 'Usuarios', $fila);
        }

        $mapaCategorias = [];
        $siguienteCategoria = maximo($conexion, $destino, 'Categorias', 'Idcategoria') + 1;
        foreach (filas($conexion, $origen, 'Categorias') as $fila) {
            $idAnterior = (int) $fila['Idcategoria'];
            $mapaCategorias[$idAnterior] = $siguienteCategoria;
            $fila['Idcategoria'] = $siguienteCategoria++;
            insertarFila($conexion, $destino, 'Categorias', $fila);
        }

        $mapaVisualizaciones = [];
        $siguienteVisualizacion = maximo($conexion, $destino, 'Visualizacion', 'Idcategoria') + 1;
        foreach (filas($conexion, $origen, 'Visualizacion') as $fila) {
            $idAnterior = (int) $fila['Idcategoria'];
            $mapaVisualizaciones[$idAnterior] = $siguienteVisualizacion;
            $fila['Idcategoria'] = $siguienteVisualizacion++;
            if ($fila['Idcategoria1'] !== null) {
                $fila['Idcategoria1'] = $mapaCategorias[(int) $fila['Idcategoria1']];
            }
            if ($fila['Idusuario'] !== null) {
                $fila['Idusuario'] = $mapaUsuarios[(int) $fila['Idusuario']];
            }
            insertarFila($conexion, $destino, 'Visualizacion', $fila);
        }

        // >>> Completar descripciones vacías sin cambiar las categorías de prueba
        foreach (filas($conexion, $origen, 'Categoriaprincipal') as $fila) {
            $consulta = $conexion->prepare(
                'UPDATE ' . tabla($destino, 'Categoriaprincipal') .
                ' SET descripcion=COALESCE(NULLIF(descripcion,\'\'),?) WHERE Idcategoriap=? AND nombre=?'
            );
            $consulta->bind_param('sis', $fila['descripcion'], $fila['Idcategoriap'], $fila['nombre']);
            $consulta->execute();
        }

        foreach (filas($conexion, $origen, 'Privilegios') as $fila) {
            $fila['Idusuario'] = $mapaUsuarios[(int) $fila['Idusuario']];
            insertarFila($conexion, $destino, 'Privilegios', $fila);
        }

        $noticiasReales = [];
        foreach (filas($conexion, $origen, 'Noticias') as $fila) {
            $fila['Idcategoria'] = $mapaVisualizaciones[(int) $fila['Idcategoria']];
            $fila['Idusuario'] = $mapaUsuarios[(int) $fila['Idusuario']];
            $fila['tipo_contenido'] = 'evaluacion';
            $noticiasReales[] = $fila;
            insertarFila($conexion, $destino, 'Noticias', $fila);
        }

        foreach (['FotosP', 'Notas', 'Comentarios', 'subnoticias', 'Subnoticiafoto',
                  'comentarios_noticias', 'reacciones_comentarios', 'votos_noticias',
                  'visitas_noticias', 'codigo_invitacion'] as $nombre) {
            foreach (filas($conexion, $origen, $nombre) as $fila) {
                insertarFila($conexion, $destino, $nombre, $fila);
            }
        }

        // >>> Completar solo valores vacíos de las fichas ficticias ya existentes
        $poster = 'imagen/pruebas/poster-prueba.png';
        $trailer = 'imagen/pruebas/trailer-prueba.webm';
        $conexion->query(
            "UPDATE " . tabla($destino, 'Obras') . " SET
                director=COALESCE(NULLIF(director,''),'Dirección ficticia DEMO'),
                poster=COALESCE(NULLIF(poster,''),'$poster'),
                trailer=COALESCE(NULLIF(trailer,''),'$trailer')"
        );

        // >>> Crear una ficha DEMO relacionada por cada reseña real
        $generosDemo = ['UCM' => 1, 'Disney' => 2, 'HBO' => 3];
        $obrasCreadas = 0;
        $comentariosCreados = 0;
        $indice = 0;
        foreach ($noticiasReales as $noticia) {
            $idNoticia = (int) $noticia['Idnoticia'];
            $consulta = $conexion->prepare(
                'SELECT c.nombre FROM ' . tabla($origen, 'Noticias') . ' n
                 JOIN ' . tabla($origen, 'Visualizacion') . ' v ON v.Idcategoria=n.Idcategoria
                 JOIN ' . tabla($origen, 'Categorias') . ' c ON c.Idcategoria=v.Idcategoria1
                 WHERE n.Idnoticia=?'
            );
            $consulta->bind_param('i', $idNoticia);
            $consulta->execute();
            $categoria = (string) ($consulta->get_result()->fetch_assoc()['nombre'] ?? '');
            $genero = $generosDemo[$categoria] ?? 3;

            $tituloNoticia = (string) $noticia['Titulo'];
            $tituloDemo = 'DEMO · ' . cortarTexto($tituloNoticia, 185);
            $sinopsisDemo = 'Ficha DEMO para probar el catálogo y su relación con la reseña: ' . $tituloNoticia;
            $medios = mediosOriginalesNoticia($conexion, $origen, $idNoticia);
            $obra = [
                'titulo' => $tituloDemo,
                'tipo' => 'pelicula',
                'sinopsis' => $sinopsisDemo,
                'fecha_estreno' => '2025-01-15',
                'director' => 'Dirección ficticia DEMO',
                'duracion' => 90 + ($indice % 40),
                'temporadas' => null,
                'poster' => $medios['poster'] ?: $poster,
                'trailer' => $medios['trailer'] ?: $trailer,
            ];
            insertarFila($conexion, $destino, 'Obras', $obra);
            $idObra = (int) $conexion->insert_id;

            insertarFila($conexion, $destino, 'ObrasCategorias', [
                'Idobra' => $idObra,
                'Idcategoriap' => $genero,
            ]);
            insertarFila($conexion, $destino, 'NoticiasObras', [
                'Idnoticia' => $idNoticia,
                'Idobra' => $idObra,
            ]);
            $obrasCreadas++;

            // >>> Una opinión breve y visible de prueba por cada reseña real
            $lineaUno = 'La reseña de «' . $tituloNoticia . '» me animó a volver a ver la película.';
            $lineaDos = 'El análisis de sus detalles está muy interesante.';
            $comentario = $lineaUno . "\n" . $lineaDos;
            insertarFila($conexion, $destino, 'comentarios_noticias', [
                'Idnoticia' => $idNoticia,
                'nombre' => 'Visitante DEMO ' . str_pad((string) ($indice + 1), 2, '0', STR_PAD_LEFT),
                'comentario' => $comentario,
                'ip' => '192.0.2.' . ($indice + 1),
                'cookie_id' => 'integracion-demo-' . $idNoticia,
                'estado' => 'aprobado',
            ]);
            $comentariosCreados++;
            $indice++;
        }

        $resultado = [
            'noticias_muestra' => count($mapaNoticiasMuestra),
            'noticias_reales' => count($noticiasReales),
            'obras_demo' => $obrasCreadas,
            'comentarios_demo' => $comentariosCreados,
        ];
        verificarBase($conexion, $origen, $destino, $resultado, $conteosEsperados);
        $conexion->commit();
        return $resultado;
    } catch (Throwable $error) {
        $conexion->rollback();
        throw $error;
    }
}

// >>> Comprobar relaciones principales y cantidad de datos generados
function verificarBase(mysqli $conexion, string $origen, string $destino, array $resultado, array $conteosEsperados): void
{
    foreach ($conteosEsperados as $nombre => $cantidad) {
        $real = contar($conexion, $destino, $nombre);
        if ($real !== $cantidad) {
            throw new RuntimeException("Conteo inesperado en $nombre: $real, se esperaban $cantidad.");
        }
    }
    if ($resultado['noticias_reales'] !== 50 || $resultado['obras_demo'] !== 50 || $resultado['comentarios_demo'] !== 50) {
        throw new RuntimeException('No se generó una ficha y un comentario por cada noticia real.');
    }

    $relaciones = [
        'SELECT COUNT(*) cantidad FROM ' . tabla($destino, 'Noticias') . ' n LEFT JOIN ' .
            tabla($destino, 'Visualizacion') . ' v ON v.Idcategoria=n.Idcategoria WHERE v.Idcategoria IS NULL',
        'SELECT COUNT(*) cantidad FROM ' . tabla($destino, 'Visualizacion') . ' v LEFT JOIN ' .
            tabla($destino, 'Categorias') . ' c ON c.Idcategoria=v.Idcategoria1 WHERE v.Idcategoria1 IS NOT NULL AND c.Idcategoria IS NULL',
        'SELECT COUNT(*) cantidad FROM ' . tabla($destino, 'Noticias') . ' n LEFT JOIN ' .
            tabla($destino, 'Usuarios') . ' u ON u.Idusuario=n.Idusuario WHERE u.Idusuario IS NULL',
        'SELECT COUNT(*) cantidad FROM ' . tabla($destino, 'NoticiasObras') . ' no LEFT JOIN ' .
            tabla($destino, 'Noticias') . ' n ON n.Idnoticia=no.Idnoticia LEFT JOIN ' .
            tabla($destino, 'Obras') . ' o ON o.Idobra=no.Idobra WHERE n.Idnoticia IS NULL OR o.Idobra IS NULL',
        'SELECT COUNT(*) cantidad FROM ' . tabla($destino, 'ObrasCategorias') . ' oc LEFT JOIN ' .
            tabla($destino, 'Obras') . ' o ON o.Idobra=oc.Idobra LEFT JOIN ' .
            tabla($destino, 'Categoriaprincipal') . ' cp ON cp.Idcategoriap=oc.Idcategoriap
             WHERE o.Idobra IS NULL OR cp.Idcategoriap IS NULL',
        'SELECT COUNT(*) cantidad FROM ' . tabla($destino, 'Criticas') . ' cr LEFT JOIN ' .
            tabla($destino, 'Obras') . ' o ON o.Idobra=cr.Idobra LEFT JOIN ' .
            tabla($destino, 'Usuarios') . ' u ON u.Idusuario=cr.Idusuario WHERE o.Idobra IS NULL OR u.Idusuario IS NULL',
    ];
    foreach ($relaciones as $sql) {
        if ((int) $conexion->query($sql)->fetch_assoc()['cantidad'] !== 0) {
            throw new RuntimeException('Se encontró una relación rota en la base integrada.');
        }
    }

    $conteo = $conexion->query(
        'SELECT COUNT(*) cantidad FROM ' . tabla($origen, 'Noticias') . ' n JOIN ' . tabla($destino, 'Noticias') .
        " t ON t.Idnoticia=n.Idnoticia WHERE t.tipo_contenido='evaluacion'"
    )->fetch_assoc();
    if ((int) $conteo['cantidad'] !== 50) {
        throw new RuntimeException('No se clasificaron las 50 reseñas reales como evaluación.');
    }
    $conteo = $conexion->query(
        'SELECT COUNT(*) cantidad FROM ' . tabla($destino, 'comentarios_noticias') . ' c JOIN ' .
        tabla($origen, 'Noticias') . ' n ON n.Idnoticia=c.Idnoticia' .
        " WHERE c.nombre LIKE 'Visitante DEMO %' AND c.estado='aprobado'
          AND LENGTH(c.comentario)-LENGTH(REPLACE(c.comentario, CHAR(10), ''))=1"
    )->fetch_assoc();
    if ((int) $conteo['cantidad'] !== 50) {
        throw new RuntimeException('Los comentarios DEMO no son exactamente dos líneas cada uno.');
    }

    $sinComentario = $conexion->query(
        'SELECT COUNT(*) cantidad FROM (
            SELECT n.Idnoticia, COUNT(c.id) total FROM ' . tabla($origen, 'Noticias') . ' n
            LEFT JOIN ' . tabla($destino, 'comentarios_noticias') .
            " c ON c.Idnoticia=n.Idnoticia AND c.nombre LIKE 'Visitante DEMO %'
            GROUP BY n.Idnoticia HAVING COUNT(c.id)<>1
        ) pendientes"
    )->fetch_assoc();
    if ((int) $sinComentario['cantidad'] !== 0) {
        throw new RuntimeException('Alguna noticia real no tiene exactamente un comentario DEMO.');
    }

    $sinObra = $conexion->query(
        'SELECT COUNT(*) cantidad FROM (
            SELECT n.Idnoticia, COUNT(no.Idobra) total FROM ' . tabla($origen, 'Noticias') . ' n
            LEFT JOIN ' . tabla($destino, 'NoticiasObras') . ' no ON no.Idnoticia=n.Idnoticia
            LEFT JOIN ' . tabla($destino, 'Obras') . " o ON o.Idobra=no.Idobra AND o.titulo LIKE 'DEMO %'
            GROUP BY n.Idnoticia HAVING COUNT(o.Idobra)<>1
        ) pendientes"
    )->fetch_assoc();
    if ((int) $sinObra['cantidad'] !== 0) {
        throw new RuntimeException('Alguna noticia real no tiene exactamente una ficha DEMO enlazada.');
    }

    $origenes = $conexion->query(
        'SELECT COUNT(*) cantidad FROM ' . tabla($origen, 'comentarios_noticias') . ' c
         LEFT JOIN ' . tabla($origen, 'Noticias') . ' n ON n.Idnoticia=c.Idnoticia
         WHERE n.Idnoticia IS NULL'
    )->fetch_assoc();
    if ((int) $origenes['cantidad'] !== 44) {
        throw new RuntimeException('El conteo de comentarios antiguos sin noticia cambió.');
    }
    $huerfanosVisibles = $conexion->query(
        'SELECT COUNT(*) cantidad FROM ' . tabla($origen, 'votos_noticias') . ' v
         LEFT JOIN ' . tabla($origen, 'Noticias') . ' n ON n.Idnoticia=v.Idnoticia
         LEFT JOIN ' . tabla($destino, 'Noticias') . ' prueba ON prueba.Idnoticia=v.Idnoticia
         WHERE n.Idnoticia IS NULL AND prueba.Idnoticia IS NOT NULL'
    )->fetch_assoc();
    if ((int) $huerfanosVisibles['cantidad'] !== 0) {
        throw new RuntimeException('Un voto huérfano quedó enlazado a una noticia de muestra.');
    }
}

// >>> Ejecutar primero una simulación; --aplicar hace la integración real
if ($database !== BASE_ORIGEN) {
    throw new RuntimeException('La conexión local no apunta a la base habitual esperada.');
}

$tablasOrigen = tablas($conexion, BASE_ORIGEN);
$tablasDestino = tablas($conexion, BASE_DESTINO);
if (!$tablasOrigen || !$tablasDestino || !in_array('Obras', $tablasDestino, true)) {
    throw new RuntimeException('Falta una de las dos bases o el catálogo en la base de pruebas.');
}

$categoriasPrincipalesIguales = $conexion->query(
    'SELECT COUNT(*) cantidad FROM ' . tabla(BASE_ORIGEN, 'Categoriaprincipal') . ' a
     JOIN ' . tabla(BASE_DESTINO, 'Categoriaprincipal') .
    ' b ON a.Idcategoriap=b.Idcategoriap AND a.nombre=b.nombre'
)->fetch_assoc();
if ((int) $categoriasPrincipalesIguales['cantidad'] !== contar($conexion, BASE_ORIGEN, 'Categoriaprincipal')) {
    throw new RuntimeException('Las categorías principales no coinciden entre origen y destino.');
}

$motorIncorrecto = $conexion->query(
    "SELECT COUNT(*) cantidad FROM information_schema.TABLES
     WHERE TABLE_SCHEMA='" . $conexion->real_escape_string(BASE_DESTINO) . "'
       AND TABLE_TYPE='BASE TABLE' AND ENGINE<>'InnoDB'"
)->fetch_assoc();
if ((int) $motorIncorrecto['cantidad'] !== 0) {
    throw new RuntimeException('La base de pruebas contiene tablas que no permiten una transacción segura.');
}

$columnaTipo = $conexion->query(
    "SELECT COUNT(*) cantidad FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA='" . $conexion->real_escape_string(BASE_DESTINO) . "'
       AND TABLE_NAME='Noticias' AND COLUMN_NAME='tipo_contenido'"
)->fetch_assoc();
$indiceAlias = $conexion->query(
    "SELECT COUNT(*) cantidad FROM information_schema.STATISTICS
     WHERE TABLE_SCHEMA='" . $conexion->real_escape_string(BASE_DESTINO) . "'
       AND TABLE_NAME='Usuarios' AND INDEX_NAME='uq_usuarios_alias' AND NON_UNIQUE=0"
)->fetch_assoc();
if ((int) $columnaTipo['cantidad'] !== 1 || (int) $indiceAlias['cantidad'] !== 1) {
    throw new RuntimeException('La base destino no tiene preparadas las migraciones 001–003.');
}

$noticiasCompartidas = (int) $conexion->query(
    'SELECT COUNT(*) cantidad FROM ' . tabla(BASE_ORIGEN, 'Noticias') . ' a JOIN ' .
    tabla(BASE_DESTINO, 'Noticias') . ' b ON b.Idnoticia=a.Idnoticia'
)->fetch_assoc()['cantidad'];

// >>> Corregir los medios de una integración ya existente, primero en ensayo
if (in_array('--actualizar-medios', $argv, true)) {
    if ($noticiasCompartidas !== 50 || !integracionCompleta($conexion, BASE_ORIGEN, BASE_DESTINO)) {
        throw new RuntimeException('La base aislada no contiene la integración completa esperada.');
    }

    $huellaOriginal = huellaBase($conexion, BASE_ORIGEN);
    $baseEnsayoMedios = 'Noticias_pruebas_medios_' . bin2hex(random_bytes(3));
    try {
        clonarBase($conexion, BASE_DESTINO, $baseEnsayoMedios);
        ejecutarMigracionMedios($conexion, $baseEnsayoMedios);
        verificarMediosIntegrados($conexion, $baseEnsayoMedios);
        $conexion->query('DROP DATABASE ' . identificador($baseEnsayoMedios));

        if (!in_array('--aplicar', $argv, true)) {
            echo "SIMULACIÓN DE MEDIOS OK\n";
            echo "Las 50 fichas DEMO usarán la foto y el vídeo de sus noticias.\n";
            echo "Las 20 publicaciones ficticias tendrán fotos distintas y quedarán después.\n";
            echo "No se escribió en ninguna base. Para aplicar: php tests/IntegrarDatosPruebas.php --actualizar-medios --aplicar\n";
            exit(0);
        }

        $carpetaRespaldo = iniciarRespaldo($servername, $username, $password);
        $conexion->begin_transaction();
        try {
            ejecutarMigracionMedios($conexion, BASE_DESTINO);
            verificarMediosIntegrados($conexion, BASE_DESTINO);
            $conexion->commit();
        } catch (Throwable $error) {
            $conexion->rollback();
            throw $error;
        }
        if (huellaBase($conexion, BASE_ORIGEN) !== $huellaOriginal) {
            throw new RuntimeException('La base habitual cambió durante la migración de medios.');
        }
        echo "Medios integrados y verificados.\n";
        echo 'Respaldo privado: ' . $carpetaRespaldo . "\n";
        echo "Base actualizada: " . BASE_DESTINO . "\n";
        exit(0);
    } catch (Throwable $error) {
        $conexion->query('DROP DATABASE IF EXISTS ' . identificador($baseEnsayoMedios));
        throw $error;
    }
}

if ($noticiasCompartidas > 0) {
    if (integracionCompleta($conexion, BASE_ORIGEN, BASE_DESTINO)) {
        echo "La integración ya está aplicada; no se escribió en ninguna base.\n";
        exit(0);
    }
    throw new RuntimeException('La base destino ya contiene parte de la integración; no se repetirá automáticamente.');
}

$aliasRepetidos = $conexion->query(
    'SELECT COUNT(*) cantidad FROM ' . tabla(BASE_ORIGEN, 'Usuarios') . ' a JOIN ' . tabla(BASE_DESTINO, 'Usuarios') . ' b ON a.Alias=b.Alias'
)->fetch_assoc();
if ((int) $aliasRepetidos['cantidad'] !== 0) {
    throw new RuntimeException('Hay alias repetidos entre la base real y la copia de pruebas.');
}

$claves = [
    'Noticias' => 'Idnoticia', 'FotosP' => 'IdFoto', 'subnoticias' => 'Idsubnoticias',
    'Subnoticiafoto' => 'nsfoto', 'comentarios_noticias' => 'id',
    'reacciones_comentarios' => 'id', 'votos_noticias' => 'id',
    'visitas_noticias' => 'id', 'codigo_invitacion' => 'id', 'Notas' => 'Notasid',
    'Comentarios' => 'Idcomentario',
];
foreach ($claves as $nombre => $clave) {
    if (contarChoques($conexion, BASE_ORIGEN, BASE_DESTINO, $nombre, $clave) !== 0) {
        throw new RuntimeException("Hay IDs repetidos en $nombre; no se hará la integración automática.");
    }
}

$huellaOriginal = huellaBase($conexion, BASE_ORIGEN);
$conteosIniciales = [];
foreach ($tablasDestino as $nombre) {
    $conteosIniciales[$nombre] = contar($conexion, BASE_DESTINO, $nombre);
}

if (!in_array('--aplicar', $argv, true)) {
    echo "SIMULACIÓN OK\n";
    echo 'Noticias originales: ' . contar($conexion, BASE_ORIGEN, 'Noticias') . "\n";
    echo 'Noticias actuales de prueba: ' . contar($conexion, BASE_DESTINO, 'Noticias') . "\n";
    echo 'Obras actuales de prueba: ' . contar($conexion, BASE_DESTINO, 'Obras') . "\n";
    echo "No se escribió en ninguna base. Para aplicar: php tests/IntegrarDatosPruebas.php --aplicar\n";
    exit(0);
}

$carpetaRespaldo = iniciarRespaldo($servername, $username, $password);
$baseEnsayo = 'Noticias_pruebas_ensayo_' . bin2hex(random_bytes(3));
try {
    clonarBase($conexion, BASE_DESTINO, $baseEnsayo);
    $resultadoEnsayo = integrarDatos($conexion, BASE_ORIGEN, $baseEnsayo);
    if (huellaBase($conexion, BASE_ORIGEN) !== $huellaOriginal) {
        throw new RuntimeException('La base original cambió durante el ensayo; no se aplicará el resultado.');
    }

    $resultadoFinal = integrarDatos($conexion, BASE_ORIGEN, BASE_DESTINO);
    if (huellaBase($conexion, BASE_ORIGEN) !== $huellaOriginal) {
        throw new RuntimeException('La huella de la base original cambió; revisar antes de continuar.');
    }
    foreach ($conteosIniciales as $nombre => $cantidadInicial) {
        if ($nombre === 'Categoriaprincipal' || in_array($nombre, ['Obras', 'ObrasCategorias', 'NoticiasObras'], true)) {
            continue;
        }
        $cantidadOrigen = in_array($nombre, $tablasOrigen, true) ? contar($conexion, BASE_ORIGEN, $nombre) : 0;
        $agregadosDemo = $nombre === 'comentarios_noticias' ? 50 : 0;
        if (contar($conexion, BASE_DESTINO, $nombre) !== $cantidadInicial + $cantidadOrigen + $agregadosDemo) {
            throw new RuntimeException("No se conservó el conteo previsto de $nombre.");
        }
    }
    $conexion->query('DROP DATABASE ' . identificador($baseEnsayo));
    echo "Integración completada y verificada.\n";
    echo 'Respaldo privado: ' . $carpetaRespaldo . "\n";
    echo 'Noticias conservadas: 50 reales + 20 de prueba.\n';
    echo 'Usuarios: 4 reales con credenciales copiadas + 3 de prueba.\n';
    echo 'Obras: 8 de prueba + 50 fichas DEMO relacionadas.\n';
    echo 'Comentarios DEMO: 50, aprobados y de dos líneas.\n';
} catch (Throwable $error) {
    $conexion->query('DROP DATABASE IF EXISTS ' . identificador($baseEnsayo));
    throw $error;
}
