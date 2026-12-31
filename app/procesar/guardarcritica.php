<?php
// >>> Entrada web del usuario para crear o actualizar su propia crítica

require_once __DIR__ . '/../../php/config.php';
iniciarSesionPortal();
require_once __DIR__ . '/../criticas/cargar.php';

use App\Criticas\Aplicacion\GuardarCritica;
use App\Criticas\Dominio\Critica;
use App\Criticas\Infraestructura\MySqlRepositorioCriticas;

if (empty($_SESSION['id']) || empty($_SESSION['usuario'])) {
    header('Location: ' . BASE_URL . 'usuario/usuario.php');
    exit;
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Método no permitido.');
}
if (!is_string($_POST['csrf'] ?? null) || !isset($_SESSION['csrf_criticas']) || !hash_equals($_SESSION['csrf_criticas'], $_POST['csrf'])) {
    http_response_code(403);
    exit('La solicitud no tiene una sesión válida.');
}

try {
    $idObra = is_string($_POST['id_obra'] ?? null)
        ? filter_var($_POST['id_obra'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 2147483647]]) : false;
    $puntuacion = is_string($_POST['puntuacion'] ?? null)
        ? filter_var($_POST['puntuacion'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 10]]) : false;
    $titulo = $_POST['titulo'] ?? '';
    $opinion = $_POST['opinion'] ?? '';
    if ($idObra === false || $puntuacion === false || !is_string($titulo) || !is_string($opinion)) {
        throw new InvalidArgumentException('Datos de la crítica no válidos.');
    }
    $opinion = trim($opinion);
    $critica = new Critica($idObra, (int) $_SESSION['id'], trim($titulo), $opinion === '' ? null : $opinion, $puntuacion);
    (new GuardarCritica(new MySqlRepositorioCriticas($conn)))->ejecutar($critica);
    $_SESSION['mensaje_critica'][$idObra] = 'Tu crítica se ha guardado y está pendiente de moderación.';
    header('Location: ' . BASE_URL . 'obra.php?id=' . $idObra . '#criticas', true, 303);
    exit;
} catch (InvalidArgumentException $error) {
    http_response_code(400);
    header('Content-Type: text/plain; charset=UTF-8');
    exit($error->getMessage());
} catch (mysqli_sql_exception $error) {
    if ($error->getCode() === 1452) {
        http_response_code(404);
        exit('La obra o el usuario no existe.');
    }
    http_response_code(503);
    error_log($error->getMessage());
    exit('No se pudo guardar tu crítica.');
}
