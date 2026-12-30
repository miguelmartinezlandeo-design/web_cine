<?php
// >>> Adaptador MySQL para eliminar comentarios con permisos y transacción
namespace App\Contenido\Infraestructura;

use App\Contenido\Dominio\TipoEliminacionComentario;
use App\Contenido\Puertos\RepositorioComentariosEditorial;
use DomainException;
use mysqli;
use RuntimeException;
use Throwable;

final class MySqlRepositorioComentariosEditorial implements RepositorioComentariosEditorial
{
    public function __construct(private mysqli $conexion)
    {
    }

    private function filas(string $sql, array $datos): array
    {
        $consulta = $this->conexion->prepare($sql);
        if (!$consulta || !$consulta->execute($datos)) {
            throw new RuntimeException('No se pudo consultar el comentario editorial.');
        }
        $filas = $consulta->get_result()->fetch_all(MYSQLI_ASSOC);
        $consulta->close();
        return $filas;
    }

    private function ejecutar(string $sql, array $datos): void
    {
        $consulta = $this->conexion->prepare($sql);
        if (!$consulta || !$consulta->execute($datos)) {
            throw new RuntimeException('No se pudo completar el borrado editorial.');
        }
        $consulta->close();
    }

    // >>> Bloquear la noticia y revisar autoría y permiso vigente dentro de la transacción
    public function eliminarArbol(int $noticia, int $comentario, int $usuario, string $tipo): void
    {
        $this->conexion->begin_transaction();
        try {
            $permiso = $this->filas("SELECT n.Idnoticia FROM Noticias n
                JOIN Visualizacion v ON v.Idcategoria=n.Idcategoria
                JOIN Categorias c ON c.Idcategoria=v.Idcategoria1
                JOIN Privilegios p ON p.Idcategoria=c.Idcategoriap AND p.Idusuario=n.Idusuario
                WHERE n.Idnoticia=? AND n.Idusuario=?
                  AND p.privilegio IN ('CrearNoticia','Responsable') FOR UPDATE", [$noticia, $usuario]);
            if (!$permiso) {
                throw new DomainException('El permiso editorial ya no está vigente.');
            }

            $filasComentario = $this->filas("SELECT c.id, c.parent_id, padre.id AS padre_id, padre.parent_id AS padre_parent_id
                FROM comentarios_noticias c
                LEFT JOIN comentarios_noticias padre ON padre.id=c.parent_id AND padre.Idnoticia=c.Idnoticia
                WHERE c.id=? AND c.Idnoticia=? FOR UPDATE", [$comentario, $noticia]);
            if (!$filasComentario) {
                throw new DomainException('El comentario no pertenece a esta noticia.');
            }
            $fila = $filasComentario[0];
            $esRespuesta = $fila['parent_id'] !== null;
            if (($tipo === TipoEliminacionComentario::COMENTARIO && $esRespuesta)
                || ($tipo === TipoEliminacionComentario::RESPUESTA && !$esRespuesta)) {
                throw new DomainException('El tipo de comentario no coincide con la acción.');
            }
            if ($esRespuesta && ($fila['padre_id'] === null || $fila['padre_parent_id'] !== null)) {
                throw new DomainException('La respuesta no pertenece a un comentario principal válido.');
            }

            // >>> Recoger todas las respuestas antes de borrar, incluso si hay niveles heredados
            $ids = [(int) $fila['id']];
            for ($indice = 0; $indice < count($ids); $indice++) {
                $hijos = $this->filas(
                    'SELECT id FROM comentarios_noticias WHERE parent_id=? AND Idnoticia=? FOR UPDATE',
                    [$ids[$indice], $noticia]
                );
                foreach ($hijos as $hijo) {
                    $idHijo = (int) $hijo['id'];
                    if (!in_array($idHijo, $ids, true)) {
                        $ids[] = $idHijo;
                    }
                }
            }

            foreach ($ids as $id) {
                $this->ejecutar('DELETE FROM reacciones_comentarios WHERE Idcomentario=?', [$id]);
                $this->ejecutar('DELETE FROM comentarios_noticias WHERE id=? AND Idnoticia=?', [$id, $noticia]);
            }
            $this->conexion->commit();
        } catch (Throwable $error) {
            $this->conexion->rollback();
            throw $error;
        }
    }
}
