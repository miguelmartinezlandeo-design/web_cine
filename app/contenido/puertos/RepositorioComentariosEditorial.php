<?php
// >>> Puerto para borrar un comentario y su árbol de respuestas
namespace App\Contenido\Puertos;

interface RepositorioComentariosEditorial
{
    public function eliminarArbol(int $noticia, int $comentario, int $usuario, string $tipo): void;
}
