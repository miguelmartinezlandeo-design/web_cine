<?php
// >>> Verificar el catálogo y los comentarios de la base integrada
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}

require_once __DIR__ . '/../app/obras/cargar.php';
require_once __DIR__ . '/../app/vistas/medios_obra.php';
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
    comprobarIntegracion(
        str_starts_with($ficha['obra']->poster ?? '', 'imagen/'),
        'La ficha usa la foto local de su noticia relacionada.'
    );
    $trailer = prepararTrailerObra($ficha['obra']->trailer);
    comprobarIntegracion($trailer !== null && $trailer['tipo'] === 'youtube', 'La ficha usa el vídeo de YouTube original.');

    $mediosCorrectos = $conexion->query(
        "SELECT COUNT(*) cantidad FROM Obras o
         JOIN NoticiasObras no ON no.Idobra=o.Idobra
         JOIN (SELECT Idnoticia, MIN(IdFoto) IdFoto FROM FotosP GROUP BY Idnoticia) primera
           ON primera.Idnoticia=no.Idnoticia
         JOIN FotosP f ON f.IdFoto=primera.IdFoto
         JOIN subnoticias s ON s.Idnoticia=no.Idnoticia
         JOIN Subnoticiafoto sf ON sf.Idsubnoticias=s.Idsubnoticias
         WHERE o.titulo LIKE 'DEMO %' AND o.poster=f.Foton
           AND sf.nsfoto=(SELECT MIN(sf2.nsfoto) FROM subnoticias s2
                          JOIN Subnoticiafoto sf2 ON sf2.Idsubnoticias=s2.Idsubnoticias
                          WHERE s2.Idnoticia=no.Idnoticia AND sf2.foto REGEXP '^[A-Za-z0-9_-]{11}$')
           AND o.trailer=sf.foto"
    )->fetch_assoc();
    comprobarIntegracion((int) $mediosCorrectos['cantidad'] === 50, 'Las 50 fichas DEMO coinciden con la foto y el vídeo de su noticia.');

    $muestras = $conexion->query(
        'SELECT COUNT(DISTINCT f.Foton) cantidad FROM Noticias n
         JOIN FotosP f ON f.Idnoticia=n.Idnoticia WHERE n.Idnoticia BETWEEN 1152 AND 1171'
    )->fetch_assoc();
    comprobarIntegracion((int) $muestras['cantidad'] === 20, 'Las 20 publicaciones ficticias tienen fotos distintas.');
    $fechas = $conexion->query(
        'SELECT (MAX(CASE WHEN Idnoticia BETWEEN 1152 AND 1171 THEN Fecha END)
                 < MIN(CASE WHEN Idnoticia BETWEEN 87 AND 136 THEN Fecha END)) AS correcto
         FROM Noticias'
    )->fetch_assoc();
    comprobarIntegracion((int) $fechas['correcto'] === 1, 'Las noticias reales aparecen antes que las publicaciones ficticias.');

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
