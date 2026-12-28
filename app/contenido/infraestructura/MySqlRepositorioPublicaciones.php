<?php
// >>> Adaptador MySQL para publicaciones y sus imágenes
namespace App\Contenido\Infraestructura;

use App\Contenido\Puertos\RepositorioPublicaciones;
use DomainException;
use mysqli;
use RuntimeException;
use Throwable;

final class MySqlRepositorioPublicaciones implements RepositorioPublicaciones
{
    private mysqli $conexion;

    public function __construct(mysqli $conexion)
    {
        $this->conexion = $conexion;
    }

    public function crear(
        int $categoriaPrincipal,
        int $idUsuario,
        string $tipoContenido,
        string $titulo,
        string $subtitulo,
        string $texto,
        string $rutaImagen
    ): int {
        $this->conexion->begin_transaction();

        try {
            $idVisualizacion = $this->buscarVisualizacion($categoriaPrincipal, $idUsuario);
            if ($idVisualizacion === null) {
                throw new DomainException('No hay una categoría disponible para esta cuenta.');
            }

            $consultaNoticia = $this->conexion->prepare(
                'INSERT INTO Noticias (Idcategoria, Titulo, Descrititulo, Texto, Idusuario, tipo_contenido)
                 VALUES (?, ?, ?, ?, ?, ?)'
            );
            $consultaNoticia->bind_param(
                'isssis',
                $idVisualizacion,
                $titulo,
                $subtitulo,
                $texto,
                $idUsuario,
                $tipoContenido
            );
            if (!$consultaNoticia->execute()) {
                throw new RuntimeException('No se pudo guardar la noticia.');
            }
            $idNoticia = (int) $consultaNoticia->insert_id;
            $consultaNoticia->close();

            $consultaFoto = $this->conexion->prepare(
                'INSERT INTO FotosP (Idnoticia, Foton) VALUES (?, ?)'
            );
            $consultaFoto->bind_param('is', $idNoticia, $rutaImagen);
            if (!$consultaFoto->execute()) {
                throw new RuntimeException('No se pudo guardar la imagen de la noticia.');
            }
            $consultaFoto->close();

            $this->conexion->commit();
            return $idNoticia;
        } catch (Throwable $error) {
            $this->conexion->rollback();
            throw $error;
        }
    }

    private function buscarVisualizacion(int $categoriaPrincipal, int $idUsuario): ?int
    {
        $consulta = $this->conexion->prepare(
            'SELECT v.Idcategoria
             FROM Visualizacion v
             JOIN Categorias c ON c.Idcategoria = v.Idcategoria1
             JOIN Privilegios p ON p.Idcategoria = c.Idcategoriap AND p.Idusuario = v.Idusuario
             WHERE c.Idcategoriap = ? AND v.Idusuario = ? AND p.privilegio IN (\'CrearNoticia\', \'Responsable\')
             ORDER BY v.Idcategoria
             LIMIT 1 LOCK IN SHARE MODE'
        );
        $consulta->bind_param('ii', $categoriaPrincipal, $idUsuario);
        $consulta->execute();
        $consulta->bind_result($idVisualizacion);
        $encontrado = $consulta->fetch();
        $consulta->close();

        return $encontrado ? (int) $idVisualizacion : null;
    }
}
