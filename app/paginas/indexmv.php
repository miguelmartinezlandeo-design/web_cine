<?php
require_once __DIR__ . '/../../php/entrada_salida.php';

// >>> La portada actual ya es adaptable a móviles y valida sus filtros.
$filtros = filtrosPortadaPortal($_GET);
if ($filtros === null) {
    http_response_code(400);
    exit('Filtros de portada no válidos.');
}
header('Location: ../../index.php?' . http_build_query($filtros), true, 302);
exit;
