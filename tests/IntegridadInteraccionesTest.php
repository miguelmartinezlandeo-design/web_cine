<?php
// >>> Verificar claves foráneas de interacciones en una base aislada
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}

require __DIR__ . '/../php/db_credentials.php';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$conexion = new mysqli($servername, $username, $password);
$conexion->set_charset('utf8mb4');
$baseOrigen = $database;
$basePruebas = 'Noticias_pruebas_integridad_' . bin2hex(random_bytes(5));

function comprobarIntegridad(bool $condicion, string $mensaje): void
{
    if (!$condicion) {
        throw new RuntimeException($mensaje);
    }
    echo "OK: $mensaje\n";
}

function ejecutarSqlIntegridad(mysqli $conexion, string $sql): void
{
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
            throw new RuntimeException('Falló la migración de integridad.');
        }
    } while (true);
}

function insertarComentarioPrueba(mysqli $conexion, int $noticia, ?int $padre, string $sufijo): int
{
    $consulta = $conexion->prepare(
        "INSERT INTO comentarios_noticias (Idnoticia,nombre,comentario,ip,cookie_id,estado,parent_id)
         VALUES (?, 'Prueba', 'Comentario ficticio de integridad', '192.0.2.10', ?, 'aprobado', ?)"
    );
    $cookie = 'integridad-' . $sufijo;
    $consulta->bind_param('isi', $noticia, $cookie, $padre);
    $consulta->execute();
    return $conexion->insert_id;
}

function esperarRechazoFk(mysqli $conexion, string $sql, string $mensaje): void
{
    try {
        $conexion->query($sql);
    } catch (mysqli_sql_exception $error) {
        comprobarIntegridad($error->getCode() === 1452, $mensaje);
        return;
    }
    throw new RuntimeException("La base permitió una relación inválida: $mensaje");
}

function contarIntegridad(mysqli $conexion, string $sql): int
{
    return (int) $conexion->query($sql)->fetch_row()[0];
}

if (!preg_match('/^[A-Za-z0-9_]+$/', $baseOrigen)) {
    throw new RuntimeException('La base de origen configurada no es válida.');
}

$conexion->query("CREATE DATABASE `$basePruebas` CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci");
try {
    foreach (['Noticias', 'comentarios_noticias', 'reacciones_comentarios', 'votos_noticias'] as $tabla) {
        $conexion->query("CREATE TABLE `$basePruebas`.`$tabla` LIKE `$baseOrigen`.`$tabla`");
    }
    $conexion->select_db($basePruebas);
    ejecutarSqlIntegridad($conexion, file_get_contents(__DIR__ . '/../database/migrations/005_integridad_interacciones.sql') ?: '');

    $conexion->query(
        "INSERT INTO Noticias (Idnoticia,Idcategoria,Titulo,Texto,Idusuario)
         VALUES (9101,1,'Prueba integridad 1','Datos ficticios',1),
                (9102,1,'Prueba integridad 2','Datos ficticios',1)"
    );

    esperarRechazoFk(
        $conexion,
        "INSERT INTO comentarios_noticias (Idnoticia,nombre,comentario,ip,cookie_id) VALUES (9999,'Prueba','Inválido','192.0.2.1','fk-comentario-news')",
        'Un comentario no puede apuntar a una noticia inexistente.'
    );

    $raizUno = insertarComentarioPrueba($conexion, 9101, null, 'raiz-1');
    esperarRechazoFk(
        $conexion,
        "INSERT INTO comentarios_noticias (Idnoticia,nombre,comentario,ip,cookie_id,parent_id) VALUES (9101,'Prueba','Inválido','192.0.2.1','fk-parent-missing',9999)",
        'Una respuesta no puede apuntar a un comentario inexistente.'
    );
    esperarRechazoFk(
        $conexion,
        "INSERT INTO comentarios_noticias (Idnoticia,nombre,comentario,ip,cookie_id,parent_id) VALUES (9102,'Prueba','Inválido','192.0.2.1','fk-parent-news'," . $raizUno . ')',
        'Una respuesta no puede pertenecer a otra noticia que su comentario padre.'
    );
    esperarRechazoFk(
        $conexion,
        "INSERT INTO reacciones_comentarios (Idcomentario,ip,cookie_id,tipo) VALUES (9999,'192.0.2.1','fk-reaccion','love')",
        'Una reacción no puede apuntar a un comentario inexistente.'
    );
    esperarRechazoFk(
        $conexion,
        "INSERT INTO votos_noticias (Idnoticia,ip,cookie_id,tipo) VALUES (9999,'192.0.2.1','fk-voto','like')",
        'Un voto no puede apuntar a una noticia inexistente.'
    );

    $respuestaUno = insertarComentarioPrueba($conexion, 9101, $raizUno, 'respuesta-1');
    $raizDos = insertarComentarioPrueba($conexion, 9102, null, 'raiz-2');
    $reaccionUno = $conexion->prepare(
        "INSERT INTO reacciones_comentarios (Idcomentario,ip,cookie_id,tipo) VALUES (?, '192.0.2.11', ?, 'love')"
    );
    $cookieReaccionUno = 'reaccion-' . $respuestaUno;
    $reaccionUno->bind_param('is', $respuestaUno, $cookieReaccionUno);
    $reaccionUno->execute();
    $reaccionDos = $conexion->prepare(
        "INSERT INTO reacciones_comentarios (Idcomentario,ip,cookie_id,tipo) VALUES (?, '192.0.2.12', ?, 'wow')"
    );
    $cookieReaccionDos = 'reaccion-' . $raizDos;
    $reaccionDos->bind_param('is', $raizDos, $cookieReaccionDos);
    $reaccionDos->execute();

    $votoUno = $conexion->prepare(
        "INSERT INTO votos_noticias (Idnoticia,ip,cookie_id,tipo) VALUES (9101,'192.0.2.21','voto-9101','like')"
    );
    $votoUno->execute();
    $votoDos = $conexion->prepare(
        "INSERT INTO votos_noticias (Idnoticia,ip,cookie_id,tipo) VALUES (9102,'192.0.2.22','voto-9102','like')"
    );
    $votoDos->execute();

    $conexion->query('DELETE FROM comentarios_noticias WHERE id=' . $raizUno);
    comprobarIntegridad(
        contarIntegridad($conexion, 'SELECT COUNT(*) FROM comentarios_noticias WHERE Idnoticia=9101') === 0
            && contarIntegridad($conexion, 'SELECT COUNT(*) FROM reacciones_comentarios WHERE Idcomentario=' . $respuestaUno) === 0,
        'Borrar un comentario principal elimina respuestas y reacciones descendientes.'
    );

    $raizUnoNuevo = insertarComentarioPrueba($conexion, 9101, null, 'raiz-1-recreada');
    $respuestaUnoNueva = insertarComentarioPrueba($conexion, 9101, $raizUnoNuevo, 'respuesta-1-recreada');
    $nuevaReaccion = $conexion->prepare(
        "INSERT INTO reacciones_comentarios (Idcomentario,ip,cookie_id,tipo) VALUES (?, '192.0.2.13', ?, 'haha')"
    );
    $cookieNuevaReaccion = 'reaccion-' . $respuestaUnoNueva;
    $nuevaReaccion->bind_param('is', $respuestaUnoNueva, $cookieNuevaReaccion);
    $nuevaReaccion->execute();

    $conexion->query('DELETE FROM Noticias WHERE Idnoticia=9101');
    comprobarIntegridad(
        contarIntegridad($conexion, 'SELECT COUNT(*) FROM comentarios_noticias WHERE Idnoticia=9101') === 0
            && contarIntegridad($conexion, 'SELECT COUNT(*) FROM reacciones_comentarios r LEFT JOIN comentarios_noticias c ON c.id=r.Idcomentario WHERE c.id IS NULL') === 0
            && contarIntegridad($conexion, 'SELECT COUNT(*) FROM votos_noticias WHERE Idnoticia=9101') === 0,
        'Borrar una noticia elimina comentarios, respuestas, reacciones y votos dependientes.'
    );
    comprobarIntegridad(
        contarIntegridad($conexion, 'SELECT COUNT(*) FROM comentarios_noticias WHERE Idnoticia=9102') === 1
            && contarIntegridad($conexion, 'SELECT COUNT(*) FROM reacciones_comentarios r JOIN comentarios_noticias c ON c.id=r.Idcomentario WHERE c.Idnoticia=9102') === 1
            && contarIntegridad($conexion, 'SELECT COUNT(*) FROM votos_noticias WHERE Idnoticia=9102') === 1,
        'Las relaciones válidas de otra noticia permanecen intactas.'
    );

    echo "Base aislada verificada: $basePruebas\n";
} finally {
    $conexion->query("DROP DATABASE IF EXISTS `$basePruebas`");
    $conexion->close();
}
