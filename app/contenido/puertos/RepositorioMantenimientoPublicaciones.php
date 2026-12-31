<?php
// >>> Contrato para mantener publicaciones existentes y sus subnoticias
namespace App\Contenido\Puertos;

interface RepositorioMantenimientoPublicaciones
{
    public function editarNoticia(int $id, int $usuario, string $titulo, string $texto, ?string $subtitulo, ?string $tipo, ?string $imagen): array;
    public function crearSubnoticia(int $id, int $usuario, string $titulo, string $texto, string $medio): void;
    public function editarSubnoticia(int $id, int $usuario, string $titulo, string $texto, ?string $medio): array;
    public function eliminarSubnoticia(int $id, int $usuario): array;
    public function eliminarNoticia(int $id, int $usuario): array;
    public function ordenarSubnoticias(int $noticia, int $usuario, array $ids): void;
}
