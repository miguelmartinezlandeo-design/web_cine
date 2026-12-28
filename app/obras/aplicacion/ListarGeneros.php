<?php
// >>> Caso de uso: obtener los géneros disponibles para el filtro
namespace App\Obras\Aplicacion;

use App\Obras\Puertos\RepositorioObras;

final class ListarGeneros
{
    public function __construct(private RepositorioObras $repositorio)
    {
    }

    public function ejecutar(): array
    {
        return $this->repositorio->listarGeneros();
    }
}
