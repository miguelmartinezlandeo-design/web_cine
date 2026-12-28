<?php
// >>> Alta editorial común: validar el archivo y limpiar si falla el guardado.
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/../app/contenido/dominio/TipoPublicacion.php';
require_once __DIR__ . '/../app/contenido/puertos/RepositorioPublicaciones.php';
require_once __DIR__ . '/../app/contenido/aplicacion/CrearPublicacion.php';
require_once __DIR__ . '/../app/contenido/infraestructura/MySqlRepositorioPublicaciones.php';
require_once __DIR__ . '/../app/contenido/infraestructura/ArchivosPublicacion.php';

use App\Contenido\Aplicacion\CrearPublicacion;
use App\Contenido\Infraestructura\ArchivosPublicacion;
use App\Contenido\Infraestructura\MySqlRepositorioPublicaciones;

function crearPublicacionWeb(string $destino): void
{
    global $conn;
    $usuario = exigirSesionPortal();
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        exit('Método no permitido');
    }
    exigirTokenPortal($_POST['csrf'] ?? null);
    $categoria = filter_var($_POST['categoria'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($categoria === false || $categoria === null) {
        http_response_code(400);
        exit('Categoría no válida.');
    }
    exigirCategoriaEditorial($conn, $usuario, $categoria);
    $archivos = new ArchivosPublicacion($conn, ROOT_PATH);
    $ruta = null;
    try {
        $imagen = $_FILES['imagen'] ?? null;
        if (!is_array($imagen)) throw new InvalidArgumentException('Selecciona una imagen válida.');
        $ruta = $archivos->subirImagen($imagen);
        if ($ruta === null) throw new InvalidArgumentException('Selecciona una imagen válida.');
        $campos = [];
        foreach (['tipo_contenido', 'titulo', 'subtitulo', 'textoarea'] as $campo) {
            if (!isset($_POST[$campo]) || !is_string($_POST[$campo])) throw new InvalidArgumentException('Datos de publicación no válidos.');
            $campos[$campo] = trim($_POST[$campo]);
        }
        $crear = new CrearPublicacion(new MySqlRepositorioPublicaciones($conn));
        $id = $crear->ejecutar($categoria, $usuario, $campos['tipo_contenido'], $campos['titulo'], $campos['subtitulo'], $campos['textoarea'], $ruta);
    } catch (InvalidArgumentException | DomainException $error) {
        if ($ruta !== null) $archivos->limpiar([$ruta]);
        http_response_code(400);
        exit($error->getMessage());
    } catch (Throwable $error) {
        if ($ruta !== null) $archivos->limpiar([$ruta]);
        error_log('Error al crear publicación: ' . $error->getMessage());
        http_response_code(500);
        exit('No se pudo guardar la publicación.');
    }
    header('Location: ' . $destino . '?id=' . base64_encode((string) $id));
    exit;
}
