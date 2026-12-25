<?php
// >>> Caso de uso para crear una publicación
namespace App\Contenido\Aplicacion;

use App\Contenido\Dominio\TipoPublicacion;
use App\Contenido\Puertos\RepositorioPublicaciones;
use InvalidArgumentException;

final class CrearPublicacion
{
    private RepositorioPublicaciones $repositorio;

    public function __construct(RepositorioPublicaciones $repositorio)
    {
        $this->repositorio = $repositorio;
    }

    public function ejecutar(
        int $categoriaPrincipal,
        int $idUsuario,
        string $tipoContenido,
        string $titulo,
        string $subtitulo,
        string $texto,
        string $rutaImagen
    ): int {
        if ($categoriaPrincipal <= 0 || $idUsuario <= 0) {
            throw new InvalidArgumentException('La categoría o el usuario no son válidos.');
        }

        if (!TipoPublicacion::esValido($tipoContenido)) {
            throw new InvalidArgumentException('El tipo de publicación no es válido.');
        }

        if ($titulo === '' || $subtitulo === '' || $texto === '' || $rutaImagen === '') {
            throw new InvalidArgumentException('Faltan datos de la publicación.');
        }

        return $this->repositorio->crear(
            $categoriaPrincipal,
            $idUsuario,
            $tipoContenido,
            $titulo,
            $subtitulo,
            $texto,
            $rutaImagen
        );
    }
}
