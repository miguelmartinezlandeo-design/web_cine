<?php
// >>> Mostrar críticas aprobadas y calcular la puntuación pública
namespace App\Criticas\Aplicacion;

use App\Criticas\Puertos\RepositorioCriticas;
use InvalidArgumentException;

final class ConsultarCriticas
{
    public function __construct(private RepositorioCriticas $repositorio)
    {
    }

    public function ejecutar(int $idObra, ?int $idUsuario = null): array
    {
        if ($idObra <= 0 || ($idUsuario !== null && $idUsuario <= 0)) {
            throw new InvalidArgumentException('Datos de consulta no válidos.');
        }
        $criticas = $this->repositorio->listarAprobadas($idObra);
        $total = count($criticas);
        return [
            'criticas' => $criticas,
            'total' => $total,
            'media' => $total > 0 ? array_sum(array_column($criticas, 'puntuacion')) / $total : null,
            'propia' => $idUsuario === null ? null : $this->repositorio->buscarPropia($idObra, $idUsuario),
        ];
    }
}
