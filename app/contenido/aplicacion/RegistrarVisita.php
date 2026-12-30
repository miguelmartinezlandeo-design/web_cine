<?php
// >>> Validar la identidad de una visita antes de persistirla
namespace App\Contenido\Aplicacion;

use App\Contenido\Puertos\RepositorioVisitas;
use InvalidArgumentException;

final class RegistrarVisita
{
    public function __construct(private RepositorioVisitas $repositorio)
    {
    }

    public function ejecutar(int $noticia, string $ip, string $cookie): int
    {
        if ($noticia <= 0 || !filter_var($ip, FILTER_VALIDATE_IP) || $cookie === '' || strlen($cookie) > 100) {
            throw new InvalidArgumentException('Datos de visita no válidos.');
        }

        return $this->repositorio->registrar($noticia, $ip, $cookie);
    }
}
