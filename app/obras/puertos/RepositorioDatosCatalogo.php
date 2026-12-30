<?php
// >>> Lectura agrupada de datos públicos para las tarjetas del catálogo
namespace App\Obras\Puertos;

interface RepositorioDatosCatalogo
{
    /** @param int[] $ids @return array<int, array{generos: string[], promedio: ?float, total: int}> */
    public function obtenerDatosCatalogo(array $ids): array;
}
