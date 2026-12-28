<?php
// >>> Caso de uso: consultar una ficha, sus géneros y publicaciones
namespace App\Obras\Aplicacion;

use App\Obras\Dominio\Obra;
use App\Obras\Puertos\RepositorioObras;
use InvalidArgumentException;

final class ConsultarObra
{
    public function __construct(private RepositorioObras $repositorio)
    {
    }

    /** @return array{obra: Obra, generos: array, publicaciones: array}|null */
    public function ejecutar(int $id): ?array
    {
        if ($id <= 0) {
            throw new InvalidArgumentException('El identificador de obra no es válido.');
        }
        $obra = $this->repositorio->buscarPorId($id);
        if ($obra === null) {
            return null;
        }

        return [
            'obra' => $obra,
            'generos' => $this->repositorio->listarGeneros($id),
            'publicaciones' => $this->repositorio->listarPublicaciones($id),
        ];
    }
}
