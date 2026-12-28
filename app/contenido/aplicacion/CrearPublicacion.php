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

        // >>> Validar codificación y tamaños antes de guardar en MySQL.
        foreach ([$titulo, $subtitulo, $texto] as $valor) {
            if (!mb_check_encoding($valor, 'UTF-8') || trim($valor) === '' || str_contains($valor, "\0")) {
                throw new InvalidArgumentException('Los textos de la publicación no son válidos.');
            }
        }
        if (mb_strlen($titulo, 'UTF-8') > 200 || mb_strlen($subtitulo, 'UTF-8') > 150 || strlen($texto) > 65535) {
            throw new InvalidArgumentException('Los textos superan el tamaño permitido.');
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
