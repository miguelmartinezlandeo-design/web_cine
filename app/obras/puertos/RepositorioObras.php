<?php
// >>> Contrato de lectura del catálogo
namespace App\Obras\Puertos;

use App\Obras\Dominio\Obra;

interface RepositorioObras
{
    /** @return Obra[] */
    public function listar(?string $tipo, ?int $idGenero): array;

    public function buscarPorId(int $id): ?Obra;

    /** @return array<int, array{id: int, nombre: string}> */
    public function listarGeneros(?int $idObra = null): array;

    /** @return array<int, array{id: int, titulo: string, resumen: ?string, tipo: ?string, fecha: string}> */
    public function listarPublicaciones(int $idObra): array;
}
