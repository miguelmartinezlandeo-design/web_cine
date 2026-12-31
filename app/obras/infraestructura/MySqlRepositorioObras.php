<?php
// >>> Adaptador MySQL de lectura del catálogo
namespace App\Obras\Infraestructura;

use App\Obras\Dominio\Obra;
use App\Obras\Puertos\RepositorioObras;
use mysqli;

final class MySqlRepositorioObras implements RepositorioObras
{
    public function __construct(private mysqli $conexion)
    {
    }

    // >>> Filtros combinables; EXISTS evita repetir las obras con varios géneros
    public function listar(?string $tipo, ?int $idGenero): array
    {
        $consulta = $this->conexion->prepare(
            'SELECT o.* FROM Obras o
             WHERE (? IS NULL OR o.tipo = ?)
               AND (? IS NULL OR EXISTS (
                   SELECT 1 FROM ObrasCategorias oc
                   WHERE oc.Idobra = o.Idobra AND oc.Idcategoriap = ?
               ))
             ORDER BY o.titulo, o.Idobra'
        );
        $consulta->bind_param('ssii', $tipo, $tipo, $idGenero, $idGenero);
        $consulta->execute();
        $resultado = $consulta->get_result();
        $obras = [];
        while ($fila = $resultado->fetch_assoc()) {
            $obras[] = $this->convertirObra($fila);
        }
        $consulta->close();

        return $obras;
    }

    // >>> Consultar una obra por su clave primaria
    public function buscarPorId(int $id): ?Obra
    {
        $consulta = $this->conexion->prepare('SELECT * FROM Obras WHERE Idobra = ?');
        $consulta->bind_param('i', $id);
        $consulta->execute();
        $fila = $consulta->get_result()->fetch_assoc();
        $consulta->close();

        return $fila ? $this->convertirObra($fila) : null;
    }

    // >>> Obtener las categorías actuales, o las asociadas a una obra
    public function listarGeneros(?int $idObra = null): array
    {
        $consulta = $this->conexion->prepare(
            'SELECT c.Idcategoriap, c.nombre FROM Categoriaprincipal c
             WHERE (? IS NULL OR EXISTS (
                 SELECT 1 FROM ObrasCategorias oc
                 WHERE oc.Idcategoriap = c.Idcategoriap AND oc.Idobra = ?
             ))
             ORDER BY c.nombre, c.Idcategoriap'
        );
        $consulta->bind_param('ii', $idObra, $idObra);
        $consulta->execute();
        $resultado = $consulta->get_result();
        $generos = [];
        while ($fila = $resultado->fetch_assoc()) {
            $generos[] = ['id' => (int) $fila['Idcategoriap'], 'nombre' => $fila['nombre']];
        }
        $consulta->close();

        return $generos;
    }

    // >>> Publicaciones vinculadas a la ficha mediante NoticiasObras
    public function listarPublicaciones(int $idObra): array
    {
        $consulta = $this->conexion->prepare(
            'SELECT n.Idnoticia, n.Titulo, n.Descrititulo, n.tipo_contenido, n.Fecha
             FROM Noticias n
             JOIN NoticiasObras no ON n.Idnoticia = no.Idnoticia
             WHERE no.Idobra = ?
             ORDER BY n.Fecha DESC, n.Idnoticia DESC'
        );
        $consulta->bind_param('i', $idObra);
        $consulta->execute();
        $resultado = $consulta->get_result();
        $publicaciones = [];
        while ($fila = $resultado->fetch_assoc()) {
            $publicaciones[] = [
                'id' => (int) $fila['Idnoticia'],
                'titulo' => $fila['Titulo'],
                'resumen' => $fila['Descrititulo'],
                'tipo' => $fila['tipo_contenido'],
                'fecha' => $fila['Fecha'],
            ];
        }
        $consulta->close();

        return $publicaciones;
    }

    // >>> Traducir las columnas de MySQL al modelo de dominio
    private function convertirObra(array $fila): Obra
    {
        return new Obra(
            (int) $fila['Idobra'],
            $fila['titulo'],
            $fila['tipo'],
            $fila['sinopsis'],
            $fila['fecha_estreno'],
            $fila['director'],
            $fila['duracion'] !== null ? (int) $fila['duracion'] : null,
            $fila['temporadas'] !== null ? (int) $fila['temporadas'] : null,
            $fila['poster'],
            $fila['trailer']
        );
    }
}
