<?php
// >>> Ordenar subnoticias únicamente de una publicación autorizada
require_once __DIR__ . '/../../php/config.php';
iniciarSesionPortal();
header('Content-Type: application/json');
$idUsuario = usuarioPortal();
if ($idUsuario === null || !tokenPortalValido($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) {
    http_response_code(403);
    exit(json_encode(['status'=>'error','msg'=>'No autorizado']));
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit(json_encode(['status'=>'error','msg'=>'Método no permitido']));
}
$datos = json_decode(file_get_contents('php://input'), true);
if (!is_array($datos) || !$datos) {
    http_response_code(400);
    exit(json_encode(['status'=>'error','msg'=>'Datos no válidos']));
}
$noticia = null;
foreach ($datos as $item) {
    if (!is_array($item) || !isset($item['id'], $item['orden']) || !filter_var($item['id'], FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]) || !filter_var($item['orden'], FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]])) {
        http_response_code(400);
        exit(json_encode(['status'=>'error','msg'=>'Orden no válido']));
    }
    $padre = noticiaDeElementoPortal($conn, 'sub', (int) $item['id']);
    if (!noticiaEditablePortal($conn, $idUsuario, $padre) || ($noticia !== null && $padre !== $noticia)) {
        http_response_code(403);
        exit(json_encode(['status'=>'error','msg'=>'No autorizado']));
    }
    $noticia = $padre;
}
$conn->begin_transaction();
try {
    $stmt = $conn->prepare('UPDATE subnoticias SET orden=? WHERE Idsubnoticias=? AND Idnoticia=?');
    foreach ($datos as $item) {
        $orden = (int) $item['orden'];
        $id = (int) $item['id'];
        $stmt->bind_param('iii', $orden, $id, $noticia);
        $stmt->execute();
    }
    $stmt->close();
    $conn->commit();
} catch (Throwable $error) {
    $conn->rollback();
    error_log($error->getMessage());
    http_response_code(500);
    exit(json_encode(['status'=>'error','msg'=>'No se pudo guardar el orden']));
}
echo json_encode(['status'=>'ok']);
