<?php
// >>> Datos de una película o serie independientes de MySQL
namespace App\Obras\Dominio;

final class Obra
{
    public function __construct(
        public readonly int $id,
        public readonly string $titulo,
        public readonly string $tipo,
        public readonly string $sinopsis,
        public readonly ?string $fechaEstreno,
        public readonly ?string $director,
        public readonly ?int $duracion,
        public readonly ?int $temporadas,
        public readonly ?string $poster,
        public readonly ?string $trailer
    ) {
    }
}
