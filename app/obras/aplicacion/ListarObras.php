<?php
// >>> Caso de uso: listar películas y series con filtros opcionales
namespace App\Obras\Aplicacion;

use App\Obras\Dominio\Obra;
use App\Obras\Dominio\TipoObra;
use App\Obras\Puertos\RepositorioObras;
use InvalidArgumentException;

final class ListarObras
{
    public function __construct(private RepositorioObras $repositorio)
    {
    }

    /** @return Obra[] */
    public function ejecutar(?string $tipo = null, ?int $idGenero = null): array
    {
        if ($tipo !== null && !TipoObra::esValido($tipo)) {
            throw new InvalidArgumentException('El tipo de obra no es válido.');
        }
        if ($idGenero !== null && $idGenero <= 0) {
            throw new InvalidArgumentException('El género no es válido.');
        }

        return $this->repositorio->listar($tipo, $idGenero);
    }
}
