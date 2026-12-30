<?php
// >>> Tipos de borrado admitidos para comentarios editoriales
namespace App\Contenido\Dominio;

final class TipoEliminacionComentario
{
    public const COMENTARIO = 'comentario';
    public const RESPUESTA = 'respuesta';

    public static function esValido(string $tipo): bool
    {
        return in_array($tipo, [self::COMENTARIO, self::RESPUESTA], true);
    }
}
