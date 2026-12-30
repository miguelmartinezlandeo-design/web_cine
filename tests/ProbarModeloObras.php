<?php
// >>> Preparar y verificar el modelo del paso 6 en una base aislada
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}

require __DIR__ . '/../php/db_credentials.php';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$conn = new mysqli($servername, $username, $password, $database);
$conn->set_charset('utf8mb4');
$baseOriginal = $database;
$basePruebas = 'Noticias_pruebas_obras_' . bin2hex(random_bytes(5));

function comprobar(bool $condicion, string $mensaje): void
{
    if (!$condicion) {
        throw new RuntimeException($mensaje);
    }
    echo "OK: $mensaje\n";
}

// >>> Comparar la base original sin mostrar sus datos
function huella(mysqli $conn): string
{
    $datos = [];
    $tablas = $conn->query("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'")->fetch_all();
    foreach ($tablas as $fila) {
        $tabla = str_replace('`', '``', $fila[0]);
        $estructura = $conn->query("SHOW CREATE TABLE `$tabla`")->fetch_row()[1];
        $filas = $conn->query("SELECT * FROM `$tabla`")->fetch_all(MYSQLI_ASSOC);
        $filas = array_map(fn($fila) => json_encode($fila, JSON_THROW_ON_ERROR), $filas);
        sort($filas);
        $datos[$tabla] = [$estructura, $filas];
    }
    ksort($datos);
    return hash('sha256', json_encode($datos, JSON_THROW_ON_ERROR));
}

function ejecutarSql(mysqli $conn, string $archivo): void
{
    $conn->multi_query(file_get_contents($archivo));
    do {
        if ($resultado = $conn->store_result()) {
            $resultado->free();
        }
    } while ($conn->more_results() && $conn->next_result());
}

function rechazar(mysqli $conn, string $sql, int $codigo, string $mensaje): void
{
    $conn->begin_transaction();
    try {
        $conn->query($sql);
    } catch (mysqli_sql_exception $error) {
        $conn->rollback();
        comprobar($error->getCode() === $codigo, $mensaje);
        return;
    }
    $conn->rollback();
    throw new RuntimeException("La base permitió: $mensaje");
}

function ids(mysqli $conn, string $sql): array
{
    $filas = $conn->query($sql)->fetch_all();
    return array_map(fn($fila) => (int) $fila[0], $filas);
}

$antes = huella($conn);
$estructuras = [];
$tablas = $conn->query("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'")->fetch_all();
foreach ($tablas as $fila) {
    $tabla = str_replace('`', '``', $fila[0]);
    $estructuras[] = $conn->query("SHOW CREATE TABLE `$tabla`")->fetch_row()[1];
}

// >>> Copiar únicamente estructuras y seleccionar la base recién creada
$conn->query("CREATE DATABASE `$basePruebas` CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci");
$conn->select_db($basePruebas);
comprobar($conn->query('SELECT DATABASE()')->fetch_row()[0] === $basePruebas, 'Base aislada seleccionada');
echo "Base: $basePruebas\n";
try {
    $conn->query('SET FOREIGN_KEY_CHECKS=0');
    foreach ($estructuras as $estructura) {
        $conn->query($estructura);
    }
    $conn->query('SET FOREIGN_KEY_CHECKS=1');
    if (!$conn->query("SHOW COLUMNS FROM Noticias LIKE 'tipo_contenido'")->num_rows) {
        ejecutarSql($conn, __DIR__ . '/../database/migrations/001_add_tipo_contenido_to_noticias.sql');
    }
    ejecutarSql($conn, __DIR__ . '/../database/migrations/002_crear_obras_y_criticas.sql');
    // >>> Asegurar la misma integridad de interacciones en la copia aislada
    $foraneasInteracciones = [
        'fk_comentarios_noticia', 'fk_comentarios_padre',
        'fk_reacciones_comentario', 'fk_votos_noticia',
    ];
    $presentes = 0;
    $consultaForanea = $conn->prepare(
        "SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS
         WHERE CONSTRAINT_SCHEMA=DATABASE() AND CONSTRAINT_NAME=? AND CONSTRAINT_TYPE='FOREIGN KEY'"
    );
    foreach ($foraneasInteracciones as $nombreForanea) {
        $consultaForanea->bind_param('s', $nombreForanea);
        $consultaForanea->execute();
        $presentes += (int) $consultaForanea->get_result()->fetch_row()[0];
    }
    $consultaForanea->close();
    if ($presentes === 0) {
        ejecutarSql($conn, __DIR__ . '/../database/migrations/005_integridad_interacciones.sql');
    } elseif ($presentes !== count($foraneasInteracciones)) {
        throw new RuntimeException('La copia tiene una migración parcial de integridad.');
    }
    ejecutarSql($conn, __DIR__ . '/datos_obras.sql');

    // >>> Combinaciones reales de tipo y género, sin repetir obras
    comprobar(ids($conn, "SELECT Idobra FROM Obras WHERE tipo='pelicula' ORDER BY Idobra") === [1, 2, 3], 'Todas las películas');
    comprobar(ids($conn, "SELECT Idobra FROM Obras WHERE tipo='serie' ORDER BY Idobra") === [4, 5, 6], 'Todas las series');
    $filtro = "SELECT o.Idobra FROM Obras o JOIN ObrasCategorias oc ON o.Idobra=oc.Idobra";
    $casos = [
        ['serie', 1, [4]], ['serie', 2, [5]], ['serie', 3, [5, 6]],
        ['pelicula', 1, [1]], ['pelicula', 2, [2]], ['pelicula', 3, [1, 3]],
    ];
    foreach ($casos as [$tipo, $genero, $esperados]) {
        $consulta = "$filtro WHERE o.tipo='$tipo' AND oc.Idcategoriap=$genero ORDER BY o.Idobra";
        comprobar(ids($conn, $consulta) === $esperados, "Filtro $tipo + género $genero");
    }
    comprobar(ids($conn, 'SELECT DISTINCT o.Idobra FROM Obras o JOIN ObrasCategorias oc ON o.Idobra=oc.Idobra WHERE oc.Idcategoriap IN (1,3) ORDER BY o.Idobra') === [1, 3, 4, 5, 6], 'Varios géneros sin duplicar resultados');
    comprobar(ids($conn, 'SELECT Idnoticia FROM NoticiasObras WHERE Idobra=1 ORDER BY Idnoticia') === [1, 2], 'Varias publicaciones de una obra');
    comprobar(ids($conn, 'SELECT Idobra FROM NoticiasObras WHERE Idnoticia=3 ORDER BY Idobra') === [2, 5], 'Una publicación sobre varias obras');
    comprobar(ids($conn, 'SELECT n.Idnoticia FROM Noticias n LEFT JOIN NoticiasObras no ON n.Idnoticia=no.Idnoticia WHERE no.Idobra IS NULL') === [4], 'Publicación sin obra asociada');
    $media = $conn->query("SELECT AVG(puntuacion) FROM Criticas WHERE Idobra=1 AND estado='aprobada'")->fetch_row()[0];
    comprobar((float) $media === 8.5, 'Media de críticas aprobadas: 8,5');
    comprobar($conn->query("SELECT AVG(puntuacion) FROM Criticas WHERE Idobra=6 AND estado='aprobada'")->fetch_row()[0] === null, 'Obra sin críticas aprobadas queda sin nota');

    // >>> Integridad: duplicados, claves foráneas y reglas de negocio
    rechazar($conn, 'INSERT INTO ObrasCategorias VALUES (1,1)', 1062, 'Rechaza género repetido');
    rechazar($conn, 'INSERT INTO NoticiasObras VALUES (1,1)', 1062, 'Rechaza vínculo repetido');
    rechazar($conn, 'INSERT INTO ObrasCategorias VALUES (999,1)', 1452, 'Rechaza obra inexistente');
    rechazar($conn, 'INSERT INTO ObrasCategorias VALUES (1,999)', 1452, 'Rechaza género inexistente');
    rechazar($conn, 'INSERT INTO NoticiasObras VALUES (999,1)', 1452, 'Rechaza noticia inexistente');
    rechazar($conn, "INSERT INTO Criticas (Idobra,Idusuario,titulo,puntuacion) VALUES (1,2,'Duplicada',9)", 1062, 'Una crítica por usuario y obra');
    rechazar($conn, "INSERT INTO Criticas (Idobra,Idusuario,titulo,puntuacion) VALUES (2,999,'Sin autor',9)", 1452, 'Rechaza usuario inexistente');
    rechazar($conn, "INSERT INTO Criticas (Idobra,Idusuario,titulo,puntuacion) VALUES (999,1,'Sin obra',9)", 1452, 'Rechaza crítica sin obra');
    rechazar($conn, "INSERT INTO Criticas (Idobra,Idusuario,titulo,puntuacion) VALUES (2,1,'Fuera de rango',11)", 3819, 'Rechaza puntuación superior a 10');
    rechazar($conn, "INSERT INTO Criticas (Idobra,Idusuario,titulo,puntuacion) VALUES (2,1,'Fuera de rango',0)", 3819, 'Rechaza puntuación inferior a 1');
    rechazar($conn, "INSERT INTO Obras (titulo,tipo,sinopsis,temporadas) VALUES ('Prueba','pelicula','Ficticia',2)", 3819, 'Una película no tiene temporadas');
    rechazar($conn, "INSERT INTO Obras (titulo,tipo,sinopsis,duracion) VALUES ('Prueba','serie','Ficticia',-1)", 3819, 'Rechaza duración negativa');
    rechazar($conn, "INSERT INTO Obras (titulo,tipo,sinopsis,temporadas) VALUES ('Prueba','serie','Ficticia',0)", 3819, 'Rechaza temporadas menores de uno');

    // >>> Confirmar edición y borrados relacionados sin alterar las muestras
    $conn->begin_transaction();
    try {
        $conn->query("UPDATE Criticas SET puntuacion=10 WHERE Idobra=1 AND Idusuario=2");
        comprobar((int) $conn->query('SELECT puntuacion FROM Criticas WHERE Idobra=1 AND Idusuario=2')->fetch_row()[0] === 10, 'Permite actualizar una crítica');
        $conn->query('DELETE FROM Obras WHERE Idobra=1');
        comprobar(ids($conn, 'SELECT Idobra FROM ObrasCategorias WHERE Idobra=1') === [], 'Borrado de obra elimina vínculos de género');
        comprobar(ids($conn, 'SELECT Idobra FROM NoticiasObras WHERE Idobra=1') === [], 'Borrado de obra elimina vínculos de noticias');
        comprobar(ids($conn, 'SELECT Idobra FROM Criticas WHERE Idobra=1') === [], 'Borrado de obra elimina sus críticas');
        comprobar(ids($conn, 'SELECT Idnoticia FROM Noticias WHERE Idnoticia IN (1,2) ORDER BY Idnoticia') === [1,2], 'Las publicaciones permanecen al borrar la obra');
    } finally {
        $conn->rollback();
    }
    foreach (['Obras', 'ObrasCategorias', 'NoticiasObras', 'Criticas'] as $tabla) {
        echo "$tabla: " . $conn->query("SELECT COUNT(*) FROM `$tabla`")->fetch_row()[0] . " filas\n";
    }
} finally {
    $conn->select_db($baseOriginal);
    comprobar(huella($conn) === $antes, 'Esquema y datos de la base original idénticos');
}
echo "Base aislada conservada: $basePruebas\n";
