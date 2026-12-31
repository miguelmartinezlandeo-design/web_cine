<?php
// >>> Tipos válidos del catálogo de obras
namespace App\Obras\Dominio;

final class TipoObra
{
    public const PELICULA = 'pelicula';
    public const SERIE = 'serie';

    public static function esValido(string $tipo): bool
    {
        return in_array($tipo, [self::PELICULA, self::SERIE], true);
    }
}
