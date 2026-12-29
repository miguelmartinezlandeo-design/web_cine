<?php
// >>> Verificar el catálogo y los comentarios de la base integrada
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}

require_once __DIR__ . '/../app/obras/cargar.php';
require __DIR__ . '/../php/db_credentials.php';

use App\Obras\Aplicacion\ConsultarObra;
use App\Obras\Aplicacion\ListarObras;
use App\Obras\Aplicacion\ListarGeneros;
use App\Obras\Infraestructura\MySqlRepositorioObras;
use App\Obras\Dominio\Obra;

const BASE_INTEGRADA = 'Noticias_pruebas_2d5207536612';

function comprobarIntegracion(bool $correcto, string $mensaje): void
{
    if (!$correcto) {
        throw new RuntimeException($mensaje);
    }
    echo "OK: $mensaje\n";
}

if (($argv[1] ?? '') !== BASE_INTEGRADA || strcasecmp($database, BASE_INTEGRADA) === 0) {
    throw new InvalidArgumentException('Indica la base integrada de pruebas, no la base habitual.');
}

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$conexion = new mysqli($servername, $username, $password, BASE_INTEGRADA);
$conexion->set_charset('utf8mb4');
$conexion->begin_transaction(MYSQLI_TRANS_START_READ_ONLY);

try {
    $repositorio = new MySqlRepositorioObras($conexion);
    $listar = new ListarObras($repositorio);
    $consultar = new ConsultarObra($repositorio);
    $listarGeneros = new ListarGeneros($repositorio);

    $todas = $listar->ejecutar();
    $peliculas = $listar->ejecutar('pelicula');
    $series = $listar->ejecutar('serie');
    comprobarIntegracion(count($todas) === 58, 'El catálogo lista las 58 obras sin perder muestras.');
    comprobarIntegracion(count($peliculas) === 54, 'El filtro película devuelve las 50 fichas demo y las 4 muestras.');
    comprobarIntegracion(count($series) === 4, 'El filtro serie conserva las 4 series de muestra.');

    foreach ([1, 2, 3] as $idGenero) {
        $resultado = $listar->ejecutar('pelicula', $idGenero);
        $ids = array_map(fn (Obra $obra): int => $obra->id, $resultado);
        comprobarIntegracion(count($ids) > 0 && count($ids) === count(array_unique($ids)), "Filtro de película y género $idGenero.");
    }

    $demo = null;
    foreach ($peliculas as $obra) {
        if (str_starts_with($obra->titulo, 'DEMO · ')) {
            $demo = $obra;
            break;
        }
    }
    comprobarIntegracion($demo instanceof Obra, 'Encuentra una ficha demo enlazada con una reseña real.');
    $ficha = $consultar->ejecutar($demo->id);
    comprobarIntegracion(count($ficha['publicaciones']) === 1, 'La ficha muestra su noticia relacionada.');
    comprobarIntegracion($ficha['publicaciones'][0]['tipo'] === 'evaluacion', 'La noticia relacionada está clasificada como evaluación.');
    comprobarIntegracion($ficha['obra']->poster === 'imagen/pruebas/poster-prueba.png', 'La ficha usa el póster de prueba.');
    comprobarIntegracion($ficha['obra']->trailer === 'imagen/pruebas/trailer-prueba.webm', 'La ficha usa el tráiler WebM de prueba.');

    $comentarios = $conexion->query(
        "SELECT COUNT(*) cantidad FROM comentarios_noticias
         WHERE nombre LIKE 'Visitante DEMO %' AND estado='aprobado'
           AND LENGTH(comentario)-LENGTH(REPLACE(comentario, CHAR(10), ''))=1"
    )->fetch_assoc();
    comprobarIntegracion((int) $comentarios['cantidad'] === 50, 'Hay un comentario aprobado de dos líneas por noticia real.');

    $generos = $listarGeneros->ejecutar();
    $idsGeneros = array_map(fn (array $genero): int => $genero['id'], $generos);
    sort($idsGeneros);
    comprobarIntegracion($idsGeneros === [1, 2, 3], 'Los géneros siguen usando las categorías existentes.');
} finally {
    $conexion->rollback();
    $conexion->close();
}
