<?php
// >>> Prueba aislada del caso de uso de creación de publicaciones
require_once __DIR__ . '/../app/contenido/dominio/TipoPublicacion.php';
require_once __DIR__ . '/../app/contenido/puertos/RepositorioPublicaciones.php';
require_once __DIR__ . '/../app/contenido/aplicacion/CrearPublicacion.php';

use App\Contenido\Aplicacion\CrearPublicacion;
use App\Contenido\Puertos\RepositorioPublicaciones;

final class RepositorioPublicacionesFalso implements RepositorioPublicaciones
{
    public int $llamadas = 0;
    public array $datosGuardados = [];

    public function crear(
        int $categoriaPrincipal,
        int $idUsuario,
        string $tipoContenido,
        string $titulo,
        string $subtitulo,
        string $texto,
        string $rutaImagen
    ): int {
        $this->llamadas++;
        $this->datosGuardados = func_get_args();
        return 123;
    }
}

function comprobar(bool $condicion, string $mensaje): void
{
    if (!$condicion) {
        throw new RuntimeException($mensaje);
    }
}

function debeRechazar(callable $accion, string $mensaje): void
{
    try {
        $accion();
    } catch (InvalidArgumentException $error) {
        return;
    }

    throw new RuntimeException($mensaje);
}

$repositorio = new RepositorioPublicacionesFalso();
$casoDeUso = new CrearPublicacion($repositorio);

// >>> Caso válido: guarda una publicación y devuelve su identificador
$idNoticia = $casoDeUso->ejecutar(
    2,
    7,
    'evaluacion',
    'Título de prueba',
    'Resumen de prueba',
    'Texto de prueba',
    '/imagen/prueba.jpg'
);

comprobar($idNoticia === 123, 'El caso de uso no devolvió el identificador esperado.');
comprobar($repositorio->llamadas === 1, 'El repositorio no recibió la publicación válida.');
comprobar($repositorio->datosGuardados[2] === 'evaluacion', 'El tipo no llegó al repositorio.');

// >>> Casos inválidos: rechaza el tipo y los campos vacíos
debeRechazar(
    fn() => $casoDeUso->ejecutar(2, 7, 'otro', 'Título', 'Resumen', 'Texto', '/imagen/prueba.jpg'),
    'El caso de uso aceptó un tipo no permitido.'
);
debeRechazar(
    fn() => $casoDeUso->ejecutar(2, 7, 'noticia', 'Título', 'Resumen', '', '/imagen/prueba.jpg'),
    'El caso de uso aceptó el texto vacío.'
);
comprobar($repositorio->llamadas === 1, 'Los datos inválidos llegaron al repositorio.');

echo "OK: creación válida y validaciones del caso de uso\n";
?>
