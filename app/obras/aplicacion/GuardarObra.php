<?php
// >>> Reglas de alta y edición independientes de HTTP y MySQL
namespace App\Obras\Aplicacion;

use App\Obras\Dominio\Obra;
use App\Obras\Dominio\TipoObra;
use App\Obras\Puertos\RepositorioGestionObras;
use DateTimeImmutable;
use InvalidArgumentException;

final class GuardarObra
{
    public function __construct(private RepositorioGestionObras $repositorio)
    {
    }

    public function ejecutar(Obra $obra, array $generos, array $publicaciones, int $idUsuario): int
    {
        if ($obra->id < 0 || $idUsuario <= 0 || !TipoObra::esValido($obra->tipo)) {
            throw new InvalidArgumentException('Datos de obra o usuario no válidos.');
        }
        if (trim($obra->titulo) === '' || mb_strlen($obra->titulo) > 200 || trim($obra->sinopsis) === '' || strlen($obra->sinopsis) > 65535) {
            throw new InvalidArgumentException('Introduce un título y una sinopsis válidos.');
        }
        if (mb_strlen($obra->director ?? '') > 150 || mb_strlen($obra->poster ?? '') > 500 || mb_strlen($obra->trailer ?? '') > 500) {
            throw new InvalidArgumentException('Alguno de los campos supera la longitud permitida.');
        }
        if ($obra->fechaEstreno !== null) {
            $fecha = DateTimeImmutable::createFromFormat('!Y-m-d', $obra->fechaEstreno);
            if (!$fecha || $fecha->format('Y-m-d') !== $obra->fechaEstreno || $fecha->format('Y') < '1000') {
                throw new InvalidArgumentException('La fecha de estreno no es válida.');
            }
        }
        if ($obra->duracion !== null && ($obra->duracion < 1 || $obra->duracion > 2147483647)) {
            throw new InvalidArgumentException('La duración debe ser positiva.');
        }
        if ($obra->temporadas !== null && ($obra->tipo !== TipoObra::SERIE || $obra->temporadas < 1 || $obra->temporadas > 2147483647)) {
            throw new InvalidArgumentException('Solo las series pueden tener un número positivo de temporadas.');
        }
        if (!$generos) {
            throw new InvalidArgumentException('Selecciona al menos un género.');
        }
        foreach (array_merge($generos, $publicaciones) as $id) {
            if (!is_int($id) || $id <= 0 || $id > 2147483647) {
                throw new InvalidArgumentException('Las relaciones seleccionadas no son válidas.');
            }
        }

        return $this->repositorio->guardar(
            $obra, array_values(array_unique($generos)), array_values(array_unique($publicaciones)), $idUsuario
        );
    }
}
