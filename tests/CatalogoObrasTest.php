<?php
// >>> Pruebas del catálogo con un puerto falso y MySQL aislado de solo lectura
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}
require_once __DIR__ . '/../app/obras/cargar.php';

use App\Obras\Aplicacion\ConsultarObra;
use App\Obras\Aplicacion\ListarGeneros;
use App\Obras\Aplicacion\ListarObras;
use App\Obras\Dominio\Obra;
use App\Obras\Infraestructura\MySqlRepositorioObras;
use App\Obras\Puertos\RepositorioObras;

function comprobar(bool $condicion, string $mensaje): void
{
    if (!$condicion) {
        throw new RuntimeException($mensaje);
    }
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

// >>> Aplicación independiente de la base de datos
final class RepositorioObrasFalso implements RepositorioObras
{
    public array $filtros = [];
    public int $llamadas = 0;

    public function listar(?string $tipo, ?int $idGenero): array
    {
        $this->llamadas++;
        $this->filtros = [$tipo, $idGenero];
        return [];
    }

    public function buscarPorId(int $id): ?Obra
    {
        $this->llamadas++;
        return null;
    }

    public function listarGeneros(?int $idObra = null): array
    {
        $this->llamadas++;
        return [];
    }
    public function listarPublicaciones(int $idObra): array
    {
        $this->llamadas++;
        return [];
    }
}

$falso = new RepositorioObrasFalso();
$listar = new ListarObras($falso);
$consultar = new ConsultarObra($falso);
$listar->ejecutar('serie', 1);
comprobar($falso->filtros === ['serie', 1], 'El caso de uso transmite ambos filtros al puerto');
rechazar(fn() => $listar->ejecutar('noticia'), 'Rechaza un tipo editorial como tipo de obra');
rechazar(fn() => $listar->ejecutar('serie', 0), 'Rechaza un identificador de género inválido');
rechazar(fn() => $consultar->ejecutar(-1), 'Rechaza un identificador de obra inválido');
comprobar($falso->llamadas === 1, 'Los datos inválidos no llegan al repositorio');
comprobar($consultar->ejecutar(99) === null, 'Una obra inexistente devuelve null');
comprobar($falso->llamadas === 2, 'No consulta géneros de una obra inexistente');

// >>> Comprobar la preparación de medios sin acceder a servicios externos.
define('BASE_URL', '/ov1/');
require_once __DIR__ . '/../app/vistas/medios_obra.php';
comprobar(prepararTrailerObra('imagen/pruebas/trailer-prueba.webm') === ['tipo' => 'video', 'url' => '/ov1/imagen/pruebas/trailer-prueba.webm'], 'Tráiler local WebM');
comprobar(prepararTrailerObra('https://www.youtube.com/watch?v=DEMO1234567') === ['tipo' => 'youtube', 'url' => 'https://www.youtube-nocookie.com/embed/DEMO1234567'], 'Conversión segura a iframe YouTube');
comprobar(prepararTrailerObra('https://youtu.be/DEMO1234567') === ['tipo' => 'youtube', 'url' => 'https://www.youtube-nocookie.com/embed/DEMO1234567'], 'Enlace corto YouTube');
comprobar(prepararTrailerObra('https://youtube.com.ejemplo.test/watch?v=DEMO1234567') === null, 'Rechaza un origen que imita YouTube');
comprobar(prepararTrailerObra('javascript:alert(1)') === null, 'Rechaza protocolo no permitido');
comprobar(prepararTrailerObra('imagen/../secreto.mp4') === null, 'Rechaza rutas locales fuera de imagen');
comprobar(prepararTrailerObra(null) === null, 'Tráiler ausente');

if (!isset($argv[1])) {
    echo "Pruebas de aplicación completadas. Indica una base de pruebas para comprobar MySQL.\n";
    exit;
}

// >>> Conectar directamente a una base de muestras del paso 6
$basePruebas = $argv[1];
if (!preg_match('/^Noticias_pruebas_obras_[a-f0-9]{10}$/D', $basePruebas)) {
    throw new InvalidArgumentException('Indica una base aislada creada por ProbarModeloObras.php.');
}
require __DIR__ . '/../php/db_credentials.php';
if (strcasecmp($basePruebas, $database) === 0) {
    throw new InvalidArgumentException('La base habitual no es válida para esta prueba.');
}
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$conn = new mysqli($servername, $username, $password, $basePruebas);
$conn->set_charset('utf8mb4');
$conn->begin_transaction(MYSQLI_TRANS_START_READ_ONLY);

function identificadores(array $obras): array
{
    $ids = array_map(fn(Obra $obra) => $obra->id, $obras);
    sort($ids);
    return $ids;
}

try {
    $repositorio = new MySqlRepositorioObras($conn);
    $listar = new ListarObras($repositorio);
    $consultar = new ConsultarObra($repositorio);
    $listarGeneros = new ListarGeneros($repositorio);

    comprobar(identificadores($listar->ejecutar()) === [1, 2, 3, 4, 5, 6], 'Catálogo sin filtros y sin duplicados');
    comprobar(identificadores($listar->ejecutar('pelicula')) === [1, 2, 3], 'Todas las películas');
    comprobar(identificadores($listar->ejecutar('serie')) === [4, 5, 6], 'Todas las series');
    comprobar(identificadores($listar->ejecutar(null, 3)) === [1, 3, 5, 6], 'Género sin seleccionar tipo');
    foreach ([
        ['serie', 1, [4]], ['serie', 2, [5]], ['serie', 3, [5, 6]],
        ['pelicula', 1, [1]], ['pelicula', 2, [2]], ['pelicula', 3, [1, 3]],
    ] as [$tipo, $genero, $esperados]) {
        comprobar(identificadores($listar->ejecutar($tipo, $genero)) === $esperados, "Filtro $tipo y género $genero");
    }
    comprobar($listar->ejecutar('serie', 999) === [], 'Sin resultados para un género inexistente');
    $generos = $listarGeneros->ejecutar();
    $idsGeneros = array_column($generos, 'id');
    sort($idsGeneros);
    comprobar($idsGeneros === [1, 2, 3], 'Los géneros proceden de Categoriaprincipal');
    $ficha = $consultar->ejecutar(1);
    comprobar($ficha['obra']->titulo === 'La última señal' && $ficha['obra']->tipo === 'pelicula' && $ficha['obra']->duracion === 98 && $ficha['obra']->temporadas === null, 'Ficha de película con duración y sin temporadas');
    $idsGeneros = array_column($ficha['generos'], 'id');
    sort($idsGeneros);
    comprobar($idsGeneros === [1, 3], 'Ficha de una película con dos géneros');
    $ficha = $consultar->ejecutar(4);
    comprobar($ficha['obra']->tipo === 'serie' && $ficha['obra']->temporadas === 2, 'Ficha de serie con temporadas');
    comprobar($ficha['obra']->poster === null && $ficha['obra']->trailer === null, 'Conserva los medios opcionales sin valor');
    comprobar($consultar->ejecutar(999) === null, 'Obra inexistente en MySQL');
    // >>> Publicaciones relacionadas sin mezclar obras ni noticias generales
    $publicaciones = $consultar->ejecutar(1)['publicaciones'];
    $ids = array_column($publicaciones, 'id');
    sort($ids);
    comprobar($ids === [1, 2], 'La película muestra solo sus dos publicaciones relacionadas');
    $tipos = array_column($publicaciones, 'tipo');
    sort($tipos);
    comprobar($tipos === ['evaluacion', 'noticia'], 'Conserva el tipo editorial de cada publicación');
    comprobar(array_column($consultar->ejecutar(2)['publicaciones'], 'id') === [3], 'Publicación vinculada a película');
    comprobar(array_column($consultar->ejecutar(5)['publicaciones'], 'id') === [3], 'La misma publicación vinculada a una serie');
    comprobar($consultar->ejecutar(4)['publicaciones'] === [], 'Serie sin publicaciones relacionadas devuelve lista vacía');
} finally {
    $conn->rollback();
    $conn->close();
}
echo "Catálogo verificado en $basePruebas (solo lectura).\n";
