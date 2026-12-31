<?php
// >>> Puerto para guardar una publicación y su imagen
namespace App\Contenido\Puertos;

interface RepositorioPublicaciones
{
    public function crear(
        int $categoriaPrincipal,
        int $idUsuario,
        string $tipoContenido,
        string $titulo,
        string $subtitulo,
        string $texto,
        string $rutaImagen
    ): int;
}
