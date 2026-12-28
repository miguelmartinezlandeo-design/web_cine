<?php
// >>> Contrato de administración del catálogo
namespace App\Obras\Puertos;

use App\Obras\Dominio\Obra;

interface RepositorioGestionObras
{
    public function generosPermitidos(int $idUsuario): array;
    public function listarEditables(int $idUsuario): array;
    public function publicacionesDisponibles(): array;
    public function guardar(Obra $obra, array $generos, array $publicaciones, int $idUsuario): int;
}
