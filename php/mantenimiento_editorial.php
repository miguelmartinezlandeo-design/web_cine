<?php
// >>> Composición de las entradas web de mantenimiento editorial
require_once ROOT_PATH . 'app/contenido/dominio/TipoPublicacion.php';
require_once ROOT_PATH . 'app/contenido/puertos/RepositorioMantenimientoPublicaciones.php';
require_once ROOT_PATH . 'app/contenido/aplicacion/MantenimientoPublicaciones.php';
require_once ROOT_PATH . 'app/contenido/infraestructura/MySqlMantenimientoPublicaciones.php';
require_once ROOT_PATH . 'app/contenido/infraestructura/ArchivosPublicacion.php';
require_once ROOT_PATH . 'app/vistas/medios_obra.php';

use App\Contenido\Aplicacion\MantenimientoPublicaciones;
use App\Contenido\Infraestructura\MySqlMantenimientoPublicaciones;
use App\Contenido\Infraestructura\ArchivosPublicacion;

function mantenimientoEditorial(mysqli $conn): MantenimientoPublicaciones
{
    return new MantenimientoPublicaciones(new MySqlMantenimientoPublicaciones($conn));
}

function textoEditorial(string $campo): string
{
    $valor = $_POST[$campo] ?? '';
    if (!is_string($valor)) throw new InvalidArgumentException('Datos del formulario no válidos.');
    return trim($valor);
}

function youtubeEditorial(string $valor): string
{
    if (preg_match('/^[A-Za-z0-9_-]{11}$/D', $valor)) return $valor;
    $trailer = prepararTrailerObra($valor);
    if (!$trailer || $trailer['tipo'] !== 'youtube') throw new InvalidArgumentException('Enlace de YouTube no válido.');
    return basename(parse_url($trailer['url'], PHP_URL_PATH));
}

// >>> Formulario compartido: el nuevo archivo se descarta si MySQL revierte
function guardarSubnoticiaEditorial(mysqli $conn, int $noticia, int $usuario, string $titulo, string $texto, string $tipo, ?array $archivo, string $youtube): void
{
    $archivos = new ArchivosPublicacion($conn, ROOT_PATH);
    $ruta = null;
    try {
        if ($tipo === 'imagen') {
            $ruta = $archivos->subirImagen($archivo);
            $medio = $ruta ?? '';
        } elseif ($tipo === 'youtube') {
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
