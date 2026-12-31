<?php
// >>> Contrato para consultar, guardar y moderar críticas
namespace App\Criticas\Puertos;

use App\Criticas\Dominio\Critica;

interface RepositorioCriticas
{
    public function listarAprobadas(int $idObra): array;
    public function buscarPropia(int $idObra, int $idUsuario): ?array;
    public function guardar(Critica $critica): void;
    public function listarModerables(int $idUsuario, ?string $estado): array;
    public function moderar(int $idCritica, int $idUsuario, string $estado, string $version): void;
}
