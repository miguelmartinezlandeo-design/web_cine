<?php
namespace App\Contenido\Puertos;

// >>> Operaciones persistentes sobre las interacciones del lector.
interface RepositorioInteraccionesNoticias
{
    public function comentar(int $noticia, string $nombre, string $texto, string $ip, string $cookie, ?int $padre): array;
    public function votar(int $noticia, string $tipo, string $ip, string $cookie): array;
    public function reaccionar(int $comentario, string $tipo, string $ip, string $cookie): array;
}
