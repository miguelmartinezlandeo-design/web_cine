<?php
// >>> Puerto para registrar visitas a publicaciones
namespace App\Contenido\Puertos;

interface RepositorioVisitas
{
    public function registrar(int $noticia, string $ip, string $cookie): int;
}
