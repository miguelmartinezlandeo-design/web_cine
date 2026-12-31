<?php
// >>> Aprobar o rechazar una crítica mediante su versión revisada
namespace App\Criticas\Aplicacion;

use App\Criticas\Dominio\EstadoCritica;
use App\Criticas\Puertos\RepositorioCriticas;
use InvalidArgumentException;

final class ModerarCritica
{
    public function __construct(private RepositorioCriticas $repositorio)
    {
    }

    public function listar(int $idUsuario, ?string $estado): array
    {
        if ($idUsuario <= 0 || ($estado !== null && !EstadoCritica::esValido($estado))) {
            throw new InvalidArgumentException('Filtro de moderación no válido.');
        }
        return $this->repositorio->listarModerables($idUsuario, $estado);
    }

    public function ejecutar(int $idCritica, int $idUsuario, string $estado, string $version): void
    {
        if ($idCritica <= 0 || $idUsuario <= 0 || !in_array($estado, [EstadoCritica::APROBADA, EstadoCritica::RECHAZADA], true) || !preg_match('/^[a-f0-9]{64}$/D', $version)) {
            throw new InvalidArgumentException('Datos de moderación no válidos.');
        }
        $this->repositorio->moderar($idCritica, $idUsuario, $estado, $version);
    }
}
