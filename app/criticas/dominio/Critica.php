<?php
// >>> Valoración del público, identificada por obra y usuario
namespace App\Criticas\Dominio;

final class Critica
{
    public function __construct(
        public readonly int $idObra,
        public readonly int $idUsuario,
        public readonly string $titulo,
        public readonly ?string $opinion,
        public readonly int $puntuacion
    ) {
    }
}
