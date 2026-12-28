<?php
// >>> Pruebas aisladas de los casos de uso de críticas
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}
require_once __DIR__ . '/../app/criticas/cargar.php';

use App\Criticas\Aplicacion\ConsultarCriticas;
use App\Criticas\Aplicacion\GuardarCritica;
use App\Criticas\Aplicacion\ModerarCritica;
use App\Criticas\Dominio\Critica;
use App\Criticas\Puertos\RepositorioCriticas;

final class RepositorioCriticasFalso implements RepositorioCriticas
{
    public array $aprobadas = [];
    public int $guardadas = 0;
    public int $consultasPropias = 0;
    public array $moderadas = [];
    public function listarAprobadas(int $idObra): array { return $this->aprobadas; }
    public function buscarPropia(int $idObra, int $idUsuario): ?array
    {
        $this->consultasPropias++;
        return ['estado' => 'pendiente', 'puntuacion' => 1];
    }
    public function guardar(Critica $critica): void { $this->guardadas++; }
    public function listarModerables(int $idUsuario, ?string $estado): array { return []; }
    public function moderar(int $idCritica, int $idUsuario, string $estado, string $version): void
    {
        $this->moderadas[] = [$idCritica, $idUsuario, $estado];
    }
}

function comprobar(bool $condicion, string $mensaje): void
{
    if (!$condicion) throw new RuntimeException($mensaje);
    echo "OK: $mensaje\n";
}
function rechazar(callable $accion, string $mensaje): void
{
    try {
        $accion();
    } catch (InvalidArgumentException $error) {
        echo "OK: $mensaje\n";
        return;
    }
    throw new RuntimeException($mensaje);
}

$falso = new RepositorioCriticasFalso();
$consultar = new ConsultarCriticas($falso);
$guardar = new GuardarCritica($falso);
$moderar = new ModerarCritica($falso);
comprobar($consultar->ejecutar(1)['media'] === null, 'Sin aprobadas no existe puntuación');
$falso->aprobadas = [['puntuacion' => 8], ['puntuacion' => 9]];
$resumen = $consultar->ejecutar(1, 2);
comprobar($resumen['media'] === 8.5 && $resumen['total'] === 2, 'Promedio y total de aprobadas');
comprobar($resumen['propia']['estado'] === 'pendiente', 'Consulta privada de la crítica propia');
comprobar($consultar->ejecutar(1)['propia'] === null && $falso->consultasPropias === 1, 'Visitante anónimo no consulta crítica privada');
$guardar->ejecutar(new Critica(1, 2, 'Buena obra', null, 10));
comprobar($falso->guardadas === 1, 'Crítica válida con opinión opcional');
rechazar(fn() => $guardar->ejecutar(new Critica(1, 2, 'Prueba', null, 0)), 'Rechaza puntuación inferior a 1');
rechazar(fn() => $guardar->ejecutar(new Critica(1, 2, 'Prueba', null, 11)), 'Rechaza puntuación superior a 10');
rechazar(fn() => $guardar->ejecutar(new Critica(1, 0, 'Prueba', null, 8)), 'Rechaza usuario inválido');
rechazar(fn() => $guardar->ejecutar(new Critica(1, 2, ' ', null, 8)), 'Rechaza título vacío');
rechazar(fn() => $guardar->ejecutar(new Critica(1, 2, 'Prueba', str_repeat('a', 2001), 8)), 'Rechaza opinión demasiado larga');
rechazar(fn() => $moderar->ejecutar(1, 1, 'pendiente', str_repeat('a', 64)), 'Rechaza decisión de moderación inválida');
rechazar(fn() => $moderar->ejecutar(1, 1, 'aprobada', 'incorrecta'), 'Rechaza versión de moderación inválida');
$moderar->ejecutar(1, 1, 'aprobada', str_repeat('a', 64));
$moderar->ejecutar(2, 1, 'rechazada', str_repeat('a', 64));
comprobar($falso->moderadas === [[1,1,'aprobada'],[2,1,'rechazada']] && $falso->guardadas === 1, 'Solo las operaciones válidas llegan al puerto');
