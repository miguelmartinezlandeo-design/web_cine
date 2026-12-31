<?php
// >>> Archivos editoriales: validar antes de guardar y limpiar solo medios sin referencias
namespace App\Contenido\Infraestructura;

use InvalidArgumentException;
use mysqli;
use RuntimeException;

final class ArchivosPublicacion
{
    public function __construct(private mysqli $conexion, private string $raiz) {}

    public function subirImagen(?array $archivo): ?string
    {
        return $this->subirMedio($archivo, 'imagen');
    }

    // >>> Una subnoticia puede recibir imágenes y vídeos locales.
    public function subirMedio(?array $archivo, ?string $tipo = null): ?string
    {
        if (!$archivo || ($archivo['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return null;
        $nombre = $archivo['name'] ?? '';
        $temporal = $archivo['tmp_name'] ?? '';
        if (($archivo['error'] ?? null) !== UPLOAD_ERR_OK || !is_string($nombre) || !is_string($temporal) || !is_uploaded_file($temporal)) {
            throw new InvalidArgumentException('No se pudo recibir el archivo. Comprueba el tamaño permitido.');
        }
        $extension = strtolower(pathinfo($nombre, PATHINFO_EXTENSION));
        $imagenes = ['jpg'=>'image/jpeg','jpeg'=>'image/jpeg','jfif'=>'image/jpeg','png'=>'image/png','gif'=>'image/gif','webp'=>'image/webp','avif'=>'image/avif'];
        $videos = ['mp4'=>'video/mp4','webm'=>'video/webm','ogg'=>'video/ogg','ogv'=>'video/ogg'];
        $formatos = $imagenes + $videos;
        if ($tipo === 'imagen') $formatos = $imagenes;
        if ($tipo === 'video') $formatos = $videos;
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($temporal);
        if (!isset($formatos[$extension]) || $formatos[$extension] !== $mime) {
            throw new InvalidArgumentException('Formato de ' . ($tipo === 'imagen' ? 'imagen' : 'archivo') . ' no permitido.');
        }
        $ruta = 'imagen/fotoserieypelis/noticia_' . bin2hex(random_bytes(12)) . '.' . $extension;
        if (!move_uploaded_file($temporal, $this->raiz . $ruta)) {
            throw new RuntimeException('No se pudo guardar el archivo.');
        }
        return $ruta;
    }

    private function rutaLocal(string $ruta, bool $referencia = false): ?string
    {
        $partes = parse_url($ruta);
        if (!$partes || (!$referencia && (isset($partes['scheme']) || isset($partes['host'])))) return null;
        // Una URL que referencia la misma ruta se conserva por precaución.
        $ruta = ltrim(rawurldecode($partes['path'] ?? ''), '/');
        if (str_starts_with($ruta, 'ov1/')) $ruta = substr($ruta, 4);
        // Solo archivos dentro del directorio editorial; nunca URLs ni rutas de sistema.
        if (!preg_match('~^imagen/fotoserieypelis/[^/\\\\]+$~D', $ruta) || str_contains(rawurldecode($ruta), '..') || str_contains($ruta, '%')) return null;
        return $ruta;
    }

    // >>> Tras el commit, conservar los archivos usados por otra foto, póster o tráiler
    public function limpiar(array $rutas): void
    {
        if (!$rutas) return;
        try {
            $referencias = [];
            $consultas = ['SELECT Foton AS ruta FROM FotosP', 'SELECT foto AS ruta FROM Subnoticiafoto'];
            if ($this->conexion->query("SHOW TABLES LIKE 'Obras'")->num_rows) {
                $consultas[] = 'SELECT poster AS ruta FROM Obras WHERE poster IS NOT NULL';
                $consultas[] = 'SELECT trailer AS ruta FROM Obras WHERE trailer IS NOT NULL';
            }
            foreach ($consultas as $sql) {
                foreach ($this->conexion->query($sql)->fetch_all(MYSQLI_ASSOC) as $fila) {
                    $local = $this->rutaLocal($fila['ruta'] ?? '', true);
                    if ($local !== null) $referencias[$local] = true;
                }
            }
            foreach (array_unique($rutas) as $ruta) {
                $local = $this->rutaLocal($ruta ?? '');
                if ($local === null || isset($referencias[$local])) continue;
                $archivo = $this->raiz . $local;
                $directorio = realpath($this->raiz . 'imagen/fotoserieypelis');
                $real = realpath($archivo);
                if ($directorio && $real && dirname($real) === $directorio && is_file($archivo) && !is_link($archivo)) {
                    if (!unlink($archivo)) error_log('No se pudo limpiar un archivo editorial sin referencias.');
                }
            }
        } catch (\Throwable $error) {
            // Una limpieza posterior al commit no debe presentar el guardado como fallido.
            error_log('Error al limpiar medios editoriales: ' . $error->getMessage());
        }
    }
}
