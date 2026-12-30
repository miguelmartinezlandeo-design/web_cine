<?php
// >>> Coordinar el borrado editorial sin depender de HTTP ni MySQL
namespace App\Contenido\Aplicacion;

use App\Contenido\Dominio\TipoEliminacionComentario;
use App\Contenido\Puertos\RepositorioComentariosEditorial;
use InvalidArgumentException;

final class EliminarArbolComentarios
{
    public function __construct(private RepositorioComentariosEditorial $repositorio)
    {
    }

    public function ejecutar(int $noticia, int $comentario, int $usuario, string $tipo): void
    {
        if ($noticia <= 0 || $comentario <= 0 || $usuario <= 0) {
            throw new InvalidArgumentException('Identificadores de borrado no válidos.');
        }
        if (!TipoEliminacionComentario::esValido($tipo)) {
            throw new InvalidArgumentException('Tipo de comentario no válido.');
        }

        $this->repositorio->eliminarArbol($noticia, $comentario, $usuario, $tipo);
    }
}
