<?php
// >>> Obtener géneros y valoraciones para las obras listadas
namespace App\Obras\Aplicacion;

use App\Obras\Puertos\RepositorioDatosCatalogo;

final class ConsultarDatosCatalogo
{
    public function __construct(private RepositorioDatosCatalogo $repositorio)
    {
    }

    public function ejecutar(array $obras): array
    {
        return $this->repositorio->obtenerDatosCatalogo(array_map(fn($obra) => $obra->id, $obras));
    }
}
