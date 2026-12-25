<?php
session_start();

require_once '../../php/config.php';

if(empty($_SESSION['id'])){
    header("HTTP/1.1 403 Forbidden");
    echo json_encode(["status"=>"error","msg"=>"No autorizado"]);
    exit;
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    echo json_encode(["status"=>"error","msg"=>"Método no permitido"]);
    exit;
}

$data = json_decode(file_get_contents("php://input"),true);
if (!is_array($data)) {
    http_response_code(400);
    echo json_encode(["status"=>"error","msg"=>"Datos no válidos"]);
    exit;
}

$stmt = $conn->prepare("
    UPDATE subnoticias s
    JOIN Noticias n ON n.Idnoticia = s.Idnoticia
    SET s.orden = ?
    WHERE s.Idsubnoticias = ?
      AND n.Idusuario = ?
");

foreach($data as $item){
    if (!is_array($item) || !isset($item['orden'], $item['id']) || !is_numeric($item['orden']) || !is_numeric($item['id'])) {
        http_response_code(400);
        echo json_encode(["status"=>"error","msg"=>"Elemento de orden no válido"]);
        exit;
    }

    $orden = (int) $item['orden'];
    $idSubnoticia = (int) $item['id'];
    $idUsuario = (int) $_SESSION['id'];
    $stmt->bind_param("iii", $orden, $idSubnoticia, $idUsuario);
    $stmt->execute();
}

echo json_encode(["status"=>"ok"]);
