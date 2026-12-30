<?php
// >>> Componer el caso de uso de visitas para la entrada pública.
require_once __DIR__ . '/../app/contenido/puertos/RepositorioVisitas.php';
require_once __DIR__ . '/../app/contenido/aplicacion/RegistrarVisita.php';
require_once __DIR__ . '/../app/contenido/infraestructura/MySqlRepositorioVisitas.php';

use App\Contenido\Aplicacion\RegistrarVisita;
use App\Contenido\Infraestructura\MySqlRepositorioVisitas;

function controlarVisitas(mysqli $conn, int $id, string $ip, string $cookieId): int
{
    return (new RegistrarVisita(new MySqlRepositorioVisitas($conn)))->ejecutar($id, $ip, $cookieId);
}
