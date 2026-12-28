<?php
// >>> Adaptador de escritura y permisos del catálogo
namespace App\Obras\Infraestructura;

use App\Obras\Dominio\Obra;
use App\Obras\Puertos\RepositorioGestionObras;
use DomainException;
use mysqli;
use OutOfBoundsException;
use Throwable;

final class MySqlRepositorioGestionObras implements RepositorioGestionObras
{
    public function __construct(private mysqli $conexion)
    {
    }

    public function generosPermitidos(int $idUsuario): array
    {
        $consulta = $this->conexion->prepare(
            "SELECT c.Idcategoriap AS id, c.nombre FROM Categoriaprincipal c
             JOIN Privilegios p ON p.Idcategoria = c.Idcategoriap
             WHERE p.Idusuario = ? AND p.privilegio = 'Responsable' ORDER BY c.nombre"
        );
        $consulta->bind_param('i', $idUsuario);
        $consulta->execute();
        $generos = $consulta->get_result()->fetch_all(MYSQLI_ASSOC);
        $consulta->close();
        return $generos;
    }

    // >>> Solo son editables las obras cuyos géneros controla el responsable
    public function listarEditables(int $idUsuario): array
    {
        $consulta = $this->conexion->prepare(
            "SELECT o.Idobra AS id, o.titulo, o.tipo FROM Obras o
             WHERE NOT EXISTS (
                 SELECT 1 FROM ObrasCategorias oc WHERE oc.Idobra = o.Idobra
                 AND NOT EXISTS (SELECT 1 FROM Privilegios p WHERE p.Idusuario = ?
                     AND p.Idcategoria = oc.Idcategoriap AND p.privilegio = 'Responsable')
             ) ORDER BY o.titulo, o.Idobra"
        );
        $consulta->bind_param('i', $idUsuario);
        $consulta->execute();
        $obras = $consulta->get_result()->fetch_all(MYSQLI_ASSOC);
        $consulta->close();
        return $obras;
    }

    public function publicacionesDisponibles(): array
    {
        return $this->conexion->query(
            'SELECT Idnoticia AS id, Titulo AS titulo FROM Noticias ORDER BY Fecha DESC, Idnoticia DESC'
        )->fetch_all(MYSQLI_ASSOC);
    }

    // >>> Guardar datos y relaciones juntos, con comprobación final de permisos
    public function guardar(Obra $obra, array $generos, array $publicaciones, int $idUsuario): int
    {
        $this->conexion->begin_transaction();
        try {
            // Bloquear los permisos utilizados mientras se actualiza la obra.
            $consulta = $this->conexion->prepare(
                "SELECT Idcategoria FROM Privilegios WHERE Idusuario = ? AND privilegio = 'Responsable' FOR SHARE"
            );
            $consulta->bind_param('i', $idUsuario);
            $consulta->execute();
            $permitidos = array_map('intval', array_column($consulta->get_result()->fetch_all(), 0));
            $consulta->close();
            if (!$permitidos || !$generos || array_diff($generos, $permitidos)) {
                throw new DomainException('No tienes permiso para gestionar todos los géneros seleccionados.');
            }

            $id = $obra->id;
            if ($id > 0) {
                $consulta = $this->conexion->prepare('SELECT Idobra FROM Obras WHERE Idobra = ? FOR UPDATE');
                $consulta->bind_param('i', $id);
                $consulta->execute();
                $existe = $consulta->get_result()->fetch_row();
                $consulta->close();
                if (!$existe) {
                    throw new OutOfBoundsException('La obra no existe.');
                }
                $actuales = array_column((new MySqlRepositorioObras($this->conexion))->listarGeneros($id), 'id');
                if (array_diff($actuales, $permitidos)) {
                    throw new DomainException('No tienes permiso para editar todos los géneros de esta obra.');
                }
            }

            $id = $this->guardarDatos($obra);
            $this->guardarRelaciones($id, $generos, $publicaciones);
            $this->conexion->commit();
            return $id;
        } catch (Throwable $error) {
            $this->conexion->rollback();
            throw $error;
        }
    }

    // >>> Crear o actualizar la ficha sin modificar sus críticas
    private function guardarDatos(Obra $obra): int
    {
        $titulo = $obra->titulo;
        $tipo = $obra->tipo;
        $sinopsis = $obra->sinopsis;
        $fecha = $obra->fechaEstreno;
        $director = $obra->director;
        $duracion = $obra->duracion;
        $temporadas = $obra->temporadas;
        $poster = $obra->poster;
        $trailer = $obra->trailer;
        $id = $obra->id;
        if ($id === 0) {
            $consulta = $this->conexion->prepare(
                'INSERT INTO Obras (titulo,tipo,sinopsis,fecha_estreno,director,duracion,temporadas,poster,trailer) VALUES (?,?,?,?,?,?,?,?,?)'
            );
            $consulta->bind_param('sssssiiss', $titulo, $tipo, $sinopsis, $fecha, $director, $duracion, $temporadas, $poster, $trailer);
        } else {
            $consulta = $this->conexion->prepare(
                'UPDATE Obras SET titulo=?,tipo=?,sinopsis=?,fecha_estreno=?,director=?,duracion=?,temporadas=?,poster=?,trailer=? WHERE Idobra=?'
            );
            $consulta->bind_param('sssssiissi', $titulo, $tipo, $sinopsis, $fecha, $director, $duracion, $temporadas, $poster, $trailer, $id);
        }
        $consulta->execute();
        if ($id === 0) {
            $id = (int) $consulta->insert_id;
        }
        $consulta->close();
        return $id;
    }

    // >>> Reemplazar únicamente los vínculos de la obra editada
    private function guardarRelaciones(int $id, array $generos, array $publicaciones): void
    {
        $consulta = $this->conexion->prepare('DELETE FROM ObrasCategorias WHERE Idobra=?');
        $consulta->bind_param('i', $id);
        $consulta->execute();
        $consulta->close();
        $consulta = $this->conexion->prepare('INSERT INTO ObrasCategorias (Idobra,Idcategoriap) VALUES (?,?)');
        foreach ($generos as $genero) {
            $consulta->bind_param('ii', $id, $genero);
            $consulta->execute();
        }
        $consulta->close();

        $consulta = $this->conexion->prepare('DELETE FROM NoticiasObras WHERE Idobra=?');
        $consulta->bind_param('i', $id);
        $consulta->execute();
        $consulta->close();
        $consulta = $this->conexion->prepare('INSERT INTO NoticiasObras (Idobra,Idnoticia) VALUES (?,?)');
        foreach ($publicaciones as $publicacion) {
            $consulta->bind_param('ii', $id, $publicacion);
            $consulta->execute();
        }
        $consulta->close();
    }
}
