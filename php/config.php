<?php
// >>> Conexión compartida con errores detallados solo en el registro del servidor.
require_once __DIR__ . '/acceso.php';
require_once __DIR__ . '/db_credentials.php';
define('ROOT_PATH', $_SERVER['DOCUMENT_ROOT'] . '/ov1/');
define('BASE_URL', '/ov1/');
try {
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    $conn = mysqli_connect($servername, $username, $password, $database);
    mysqli_set_charset($conn, 'utf8mb4');
} catch (Throwable $error) {
    error_log('Error de conexión de Saint Cine: ' . $error->getMessage());
    http_response_code(503);
    exit('El servicio no está disponible. Inténtalo más tarde.');
}
