<?php
// >>> Catálogo de tipos permitidos para una publicación
namespace App\Contenido\Dominio;

final class TipoPublicacion
{
    public const NOTICIA = 'noticia';
    public const EVALUACION = 'evaluacion';
    public const RETROSPECTIVA = 'retrospectiva';

    public static function esValido(string $tipo): bool
    {
        return in_array($tipo, [
            self::NOTICIA,
            self::EVALUACION,
            self::RETROSPECTIVA,
        ], true);
    }
}
