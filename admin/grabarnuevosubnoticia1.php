<?php

require_once '../php/config.php';
iniciarSesionPortal();

header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");

if(empty($_SESSION['id'])){
    header("Location: " . BASE_URL . "usuario/usuario.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Método no permitido');
}
exigirTokenPortal($_POST['csrf'] ?? null);
$idx = is_string($_POST['id'] ?? null) ? (int) base64_decode($_POST['id'], true) : 0;
exigirNoticiaEditable($conn, (int) $_SESSION['id'], $idx);
require_once ROOT_PATH . 'php/mantenimiento_editorial.php';
try {
    $tipo = textoEditorial('rad');
    // >>> Tipos de medio disponibles en el formulario de alta.
    $tipos = ['0' => 'imagen', '1' => 'youtube', '2' => 'video'];
    guardarSubnoticiaEditorial($conn, $idx, (int) $_SESSION['id'], textoEditorial('subnoticiax'), textoEditorial('textogrande'),
        $tipos[$tipo] ?? '', $_FILES['imagen'] ?? null, textoEditorial('youtubev'));
    $_SESSION['mensaje_subnoticia'] = 'Subnoticia creada correctamente.';
} catch (Throwable $error) {
    $_SESSION['error_subnoticia'] = $error instanceof InvalidArgumentException ? $error->getMessage() : 'No se pudo guardar la subnoticia.';
    if (!($error instanceof InvalidArgumentException)) error_log($error->getMessage());
}
header('Location: ' . BASE_URL . 'admin/subnoticiagregar.php?id=' . urlencode(base64_encode((string) $idx)), true, 303);
exit;
