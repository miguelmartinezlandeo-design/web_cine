<?php
// >>> Prueba aislada del caso de uso de administración de obras
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}
require_once __DIR__ . '/../app/obras/cargar.php';

use App\Obras\Aplicacion\GuardarObra;
use App\Obras\Dominio\Obra;
use App\Obras\Puertos\RepositorioGestionObras;

final class GestionObrasFalsa implements RepositorioGestionObras
{
    public int $llamadas = 0;
    public array $generos = [];
    public array $publicaciones = [];
    public function generosPermitidos(int $idUsuario): array { return []; }
    public function listarEditables(int $idUsuario): array { return []; }
    public function publicacionesDisponibles(): array { return []; }
    public function guardar(Obra $obra, array $generos, array $publicaciones, int $idUsuario): int
    {
        $this->llamadas++;
        $this->generos = $generos;
        $this->publicaciones = $publicaciones;
        return $obra->id ?: 42;
    }
}

function comprobar(bool $condicion, string $mensaje): void
{
    if (!$condicion) throw new RuntimeException($mensaje);
    echo "OK: $mensaje\n";
}

function rechazar(callable $accion, string $mensaje): void
{
    try {
        $accion();
    } catch (InvalidArgumentException $error) {
        echo "OK: $mensaje\n";
        return;
    }
    throw new RuntimeException($mensaje);
}

$repositorio = new GestionObrasFalsa();
$guardar = new GuardarObra($repositorio);
$pelicula = new Obra(0, 'Película de prueba', 'pelicula', 'Sinopsis', '2026-02-15', null, 90, null, null, null);
$serie = new Obra(42, 'Serie de prueba', 'serie', 'Sinopsis', null, null, 42, 3, null, null);
comprobar($guardar->ejecutar($pelicula, [1,1,3], [2,2], 1) === 42, 'Alta de película');
comprobar($repositorio->generos === [1,3] && $repositorio->publicaciones === [2], 'Elimina selecciones duplicadas');
comprobar($guardar->ejecutar($serie, [2], [], 1) === 42, 'Edición de serie, sin noticias opcionales');
rechazar(fn() => $guardar->ejecutar($pelicula, [], [], 1), 'Exige al menos un género');
rechazar(fn() => $guardar->ejecutar($pelicula, [0], [], 1), 'Rechaza identificadores de género inválidos');
rechazar(fn() => $guardar->ejecutar($pelicula, [1], [-1], 1), 'Rechaza identificadores de noticias inválidos');
rechazar(fn() => $guardar->ejecutar($pelicula, [1], [], 0), 'Rechaza usuario inválido');
rechazar(fn() => $guardar->ejecutar(new Obra(0, 'Prueba', 'pelicula', 'Sinopsis', null, null, 90, 2, null, null), [1], [], 1), 'Rechaza temporadas en una película');
rechazar(fn() => $guardar->ejecutar(new Obra(0, 'Prueba', 'serie', 'Sinopsis', '2026-02-30', null, 42, 2, null, null), [1], [], 1), 'Rechaza fecha imposible');
rechazar(fn() => $guardar->ejecutar(new Obra(0, '', 'noticia', 'Sinopsis', null, null, null, null, null, null), [1], [], 1), 'Rechaza tipo editorial como obra');
comprobar($repositorio->llamadas === 2, 'Los datos inválidos no llegan al adaptador');
