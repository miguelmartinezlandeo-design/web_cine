<?php
// >>> Composición de las entradas web de mantenimiento editorial
require_once ROOT_PATH . 'app/contenido/dominio/TipoPublicacion.php';
require_once ROOT_PATH . 'app/contenido/dominio/TipoEliminacionComentario.php';
require_once ROOT_PATH . 'app/contenido/puertos/RepositorioMantenimientoPublicaciones.php';
require_once ROOT_PATH . 'app/contenido/puertos/RepositorioComentariosEditorial.php';
require_once ROOT_PATH . 'app/contenido/aplicacion/MantenimientoPublicaciones.php';
require_once ROOT_PATH . 'app/contenido/aplicacion/EliminarArbolComentarios.php';
require_once ROOT_PATH . 'app/contenido/infraestructura/MySqlMantenimientoPublicaciones.php';
require_once ROOT_PATH . 'app/contenido/infraestructura/MySqlRepositorioComentariosEditorial.php';
require_once ROOT_PATH . 'app/contenido/infraestructura/ArchivosPublicacion.php';
require_once ROOT_PATH . 'app/vistas/medios_obra.php';

use App\Contenido\Aplicacion\MantenimientoPublicaciones;
use App\Contenido\Aplicacion\EliminarArbolComentarios;
use App\Contenido\Infraestructura\MySqlMantenimientoPublicaciones;
use App\Contenido\Infraestructura\MySqlRepositorioComentariosEditorial;
use App\Contenido\Infraestructura\ArchivosPublicacion;

function mantenimientoEditorial(mysqli $conn): MantenimientoPublicaciones
{
    return new MantenimientoPublicaciones(new MySqlMantenimientoPublicaciones($conn));
}

function eliminarArbolComentariosEditorial(mysqli $conn): EliminarArbolComentarios
{
    return new EliminarArbolComentarios(new MySqlRepositorioComentariosEditorial($conn));
}

function textoEditorial(string $campo): string
{
    $valor = $_POST[$campo] ?? '';
    if (!is_string($valor)) throw new InvalidArgumentException('Datos del formulario no válidos.');
    return trim($valor);
}

function youtubeEditorial(string $valor): string
{
    // >>> Aceptar un identificador o una URL de un dominio de YouTube.
    $id = idMedioYouTube($valor);
    if ($id === null) throw new InvalidArgumentException('Enlace de YouTube no válido.');
    return $id;
}

// >>> Formulario compartido: el nuevo archivo se descarta si MySQL revierte
function guardarSubnoticiaEditorial(mysqli $conn, int $noticia, int $usuario, string $titulo, string $texto, string $tipo, ?array $archivo, string $youtube): void
{
    $archivos = new ArchivosPublicacion($conn, ROOT_PATH);
    $ruta = null;
    try {
        if ($tipo === 'imagen' || $tipo === 'video') {
            if ($youtube !== '') throw new InvalidArgumentException('Selecciona solo un medio.');
            $ruta = $archivos->subirMedio($archivo, $tipo);
            $medio = $ruta ?? '';
        } elseif ($tipo === 'youtube') {
            if ($archivo && ($archivo['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                throw new InvalidArgumentException('Selecciona solo un medio.');
            }
            $medio = youtubeEditorial($youtube);
        } else {
            throw new InvalidArgumentException('Tipo de medio no válido.');
        }
        mantenimientoEditorial($conn)->crearSubnoticia($noticia, $usuario, $titulo, $texto, $medio);
    } catch (Throwable $error) {
        if ($ruta !== null) $archivos->limpiar([$ruta]);
        throw $error;
    }
}
