<?php
// >>> Validación de los cambios editoriales, independiente de HTTP y MySQL
namespace App\Contenido\Aplicacion;

use App\Contenido\Dominio\TipoPublicacion;
use App\Contenido\Puertos\RepositorioMantenimientoPublicaciones;
use InvalidArgumentException;

final class MantenimientoPublicaciones
{
    public function __construct(private RepositorioMantenimientoPublicaciones $repositorio)
    {
    }

    public function editarNoticia(int $id, int $usuario, string $titulo, string $texto, ?string $subtitulo, ?string $tipo, ?string $imagen): array
    {
        $this->validarTexto($titulo, $texto, 200);
        if ($subtitulo !== null && mb_strlen($subtitulo) > 150) {
            throw new InvalidArgumentException('El subtítulo supera los 150 caracteres.');
        }
        if ($tipo !== null && $tipo !== '' && !TipoPublicacion::esValido($tipo)) {
            throw new InvalidArgumentException('Tipo de publicación no válido.');
        }
        return $this->repositorio->editarNoticia($id, $usuario, trim($titulo), trim($texto), $subtitulo, $tipo, $imagen);
    }

    public function crearSubnoticia(int $id, int $usuario, string $titulo, string $texto, string $medio): void
    {
        $this->validarTexto($titulo, $texto, 150);
        // >>> Las subnoticias admiten los tres tipos de medio editorial.
        if ($medio === '') throw new InvalidArgumentException('Selecciona una imagen, un vídeo o un enlace de YouTube.');
        $this->repositorio->crearSubnoticia($id, $usuario, trim($titulo), trim($texto), $medio);
    }

    public function editarSubnoticia(int $id, int $usuario, string $titulo, string $texto, ?string $medio): array
    {
        $this->validarTexto($titulo, $texto, 150);
        return $this->repositorio->editarSubnoticia($id, $usuario, trim($titulo), trim($texto), $medio);
    }

    public function eliminarSubnoticia(int $id, int $usuario): array
    {
        return $this->repositorio->eliminarSubnoticia($id, $usuario);
    }

    public function eliminarNoticia(int $id, int $usuario): array
    {
        return $this->repositorio->eliminarNoticia($id, $usuario);
    }

    public function ordenarSubnoticias(int $noticia, int $usuario, array $ids): void
    {
        if (!$ids || count(array_unique($ids)) !== count($ids)) {
            throw new InvalidArgumentException('El orden debe contener cada subnoticia una sola vez.');
        }
        $this->repositorio->ordenarSubnoticias($noticia, $usuario, $ids);
    }

    private function validarTexto(string $titulo, string $texto, int $maximo): void
    {
        if (trim($titulo) === '' || mb_strlen(trim($titulo)) > $maximo || trim($texto) === '' || strlen(trim($texto)) > 65535) {
            throw new InvalidArgumentException('Introduce un título y un texto válidos.');
        }
    }
}
