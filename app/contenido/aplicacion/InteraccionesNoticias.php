<?php
namespace App\Contenido\Aplicacion;

use App\Contenido\Dominio\FiltroComentarios;
use App\Contenido\Puertos\RepositorioInteraccionesNoticias;
use InvalidArgumentException;

// >>> Validaciones comunes para comentarios, votos y reacciones.
final class InteraccionesNoticias
{
    public function __construct(private RepositorioInteraccionesNoticias $repositorio) {}

    public function comentar(int $noticia, string $nombre, string $texto, string $ip, string $cookie, ?int $padre = null): array
    {
        $this->validarIdentidad($noticia, $ip, $cookie);
        $nombre = trim($nombre);
        $texto = trim($texto);
        if (!$this->textoValido($nombre, 80)) {
            throw new InvalidArgumentException('Introduce un nombre de entre 1 y 80 caracteres.');
        }
        if (!$this->textoValido($texto, 200)) {
            throw new InvalidArgumentException('Introduce un comentario de entre 1 y 200 caracteres.');
        }
        if ($padre !== null && $padre <= 0) {
            throw new InvalidArgumentException('Comentario de origen no válido.');
        }
        return $this->repositorio->comentar($noticia, $nombre, FiltroComentarios::filtrar($texto), $ip, $cookie, $padre);
    }

    public function votar(int $noticia, string $tipo, string $ip, string $cookie): array
    {
        $this->validarIdentidad($noticia, $ip, $cookie);
        if (!in_array($tipo, ['like', 'dislike'], true)) {
            throw new InvalidArgumentException('Tipo de voto no válido.');
        }
        return $this->repositorio->votar($noticia, $tipo, $ip, $cookie);
    }

    public function reaccionar(int $comentario, string $tipo, string $ip, string $cookie): array
    {
        $this->validarIdentidad($comentario, $ip, $cookie);
        if (!in_array($tipo, ['love', 'haha', 'wow', 'sad', 'angry'], true)) {
            throw new InvalidArgumentException('Tipo de reacción no válido.');
        }
        return $this->repositorio->reaccionar($comentario, $tipo, $ip, $cookie);
    }

    private function validarIdentidad(int $id, string $ip, string $cookie): void
    {
        if ($id <= 0 || !filter_var($ip, FILTER_VALIDATE_IP) || $cookie === '' || strlen($cookie) > 100) {
            throw new InvalidArgumentException('Datos de la interacción no válidos.');
        }
    }

    private function textoValido(string $texto, int $limite): bool
    {
        return mb_check_encoding($texto, 'UTF-8')
            && preg_match('/[^\p{Z}\s]/u', $texto) === 1
            && mb_strlen($texto, 'UTF-8') <= $limite;
    }
}
