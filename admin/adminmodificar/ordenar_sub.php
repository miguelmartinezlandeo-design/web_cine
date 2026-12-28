<?php
// >>> Orden completo de una única publicación autorizada
require_once __DIR__ . '/../../php/config.php';
iniciarSesionPortal();
require_once ROOT_PATH . 'php/mantenimiento_editorial.php';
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
try {
    $datos = json_decode(file_get_contents('php://input'), true);
    if (!is_array($datos) || !$datos) throw new InvalidArgumentException('Datos no válidos');
    $orden = [];
    $noticia = null;
    foreach ($datos as $item) {
        if (!is_array($item) || !isset($item['id'], $item['orden']) || !filter_var($item['id'], FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]) || !filter_var($item['orden'], FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]])) {
            throw new InvalidArgumentException('Orden no válido');
        }
        $id = (int) $item['id'];
        $posicion = (int) $item['orden'];
        if (isset($orden[$posicion])) throw new InvalidArgumentException('Posición repetida');
        $padre = noticiaDeElementoPortal($conn, 'sub', $id);
        if (!noticiaEditablePortal($conn, $idUsuario, $padre) || ($noticia !== null && $padre !== $noticia)) throw new DomainException('No autorizado');
        $noticia = $padre;
        $orden[$posicion] = $id;
    }
    ksort($orden);
    if (array_keys($orden) !== range(1, count($orden))) throw new InvalidArgumentException('Las posiciones deben ser consecutivas');
    mantenimientoEditorial($conn)->ordenarSubnoticias($noticia, $idUsuario, array_values($orden));
    echo json_encode(['status'=>'ok']);
} catch (InvalidArgumentException $error) {
    http_response_code(400);
    echo json_encode(['status'=>'error','msg'=>$error->getMessage()]);
} catch (DomainException $error) {
    http_response_code(403);
    echo json_encode(['status'=>'error','msg'=>$error->getMessage()]);
} catch (Throwable $error) {
    error_log($error->getMessage());
    http_response_code(500);
    echo json_encode(['status'=>'error','msg'=>'No se pudo guardar el orden']);
}
