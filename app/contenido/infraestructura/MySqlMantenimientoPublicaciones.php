<?php
// >>> Adaptador de mantenimiento: las modificaciones relacionadas son atómicas
namespace App\Contenido\Infraestructura;

use App\Contenido\Puertos\RepositorioMantenimientoPublicaciones;
use DomainException;
use InvalidArgumentException;
use mysqli;
use Throwable;

final class MySqlMantenimientoPublicaciones implements RepositorioMantenimientoPublicaciones
{
    public const ORDEN_SUB = 'CASE WHEN orden > 0 THEN 0 ELSE 1 END, CASE WHEN orden > 0 THEN orden ELSE Idsubnoticias END, Idsubnoticias';

    public function __construct(private mysqli $conexion) {}

    private function filas(string $sql, array $datos): array
    {
        $consulta = $this->conexion->prepare($sql);
        $consulta->execute($datos);
        $filas = $consulta->get_result()->fetch_all(MYSQLI_ASSOC);
        $consulta->close();
        return $filas;
    }

    private function ejecutar(string $sql, array $datos): void
    {
        $consulta = $this->conexion->prepare($sql);
        $consulta->execute($datos);
        $consulta->close();
    }

    private function transaccion(callable $accion)
    {
        $this->conexion->begin_transaction();
        try {
            $resultado = $accion();
            $this->conexion->commit();
            return $resultado;
        } catch (Throwable $error) {
            $this->conexion->rollback();
            throw $error;
        }
    }

    // >>> Bloquear la noticia y comprobar nuevamente autoría y permiso vigente
    private function bloquearNoticia(int $id, int $usuario): array
    {
        $filas = $this->filas("SELECT n.* FROM Noticias n JOIN Visualizacion v ON v.Idcategoria=n.Idcategoria
            JOIN Categorias c ON c.Idcategoria=v.Idcategoria1
            JOIN Privilegios p ON p.Idcategoria=c.Idcategoriap AND p.Idusuario=n.Idusuario
            WHERE n.Idnoticia=? AND n.Idusuario=? AND p.privilegio IN ('CrearNoticia','Responsable') FOR UPDATE", [$id, $usuario]);
        if (!$filas) throw new DomainException('No tienes permiso para modificar esta publicación.');
        return $filas[0];
    }

    private function bloquearSubnoticia(int $id, int $usuario): int
    {
        $filas = $this->filas('SELECT Idnoticia FROM subnoticias WHERE Idsubnoticias=?', [$id]);
        if (!$filas) throw new DomainException('La subnoticia no existe.');
        $noticia = (int) $filas[0]['Idnoticia'];
        $this->bloquearNoticia($noticia, $usuario);
        if (!$this->filas('SELECT Idsubnoticias FROM subnoticias WHERE Idsubnoticias=? AND Idnoticia=? FOR UPDATE', [$id, $noticia])) {
            throw new DomainException('La subnoticia no existe.');
        }
        return $noticia;
    }

    // >>> Mantener el medio anterior hasta confirmar la edición
    public function editarNoticia(int $id, int $usuario, string $titulo, string $texto, ?string $subtitulo, ?string $tipo, ?string $imagen): array
    {
        return $this->transaccion(function () use ($id, $usuario, $titulo, $texto, $subtitulo, $tipo, $imagen) {
            $anterior = $this->bloquearNoticia($id, $usuario);
            $this->ejecutar('UPDATE Noticias SET Titulo=?,Texto=?,Descrititulo=?,tipo_contenido=? WHERE Idnoticia=?',
                [$titulo, $texto, $subtitulo ?? $anterior['Descrititulo'], $tipo === '' ? null : ($tipo ?? $anterior['tipo_contenido']), $id]);
            if ($imagen === null) return [];
            $fotos = $this->filas('SELECT IdFoto,Foton FROM FotosP WHERE Idnoticia=? ORDER BY IdFoto LIMIT 1', [$id]);
            if ($fotos) {
                $this->ejecutar('UPDATE FotosP SET Foton=? WHERE IdFoto=?', [$imagen, $fotos[0]['IdFoto']]);
                return [$fotos[0]['Foton']];
            }
            $this->ejecutar('INSERT INTO FotosP (Idnoticia,Foton) VALUES (?,?)', [$id, $imagen]);
            return [];
        });
    }

    private function idsOrdenados(int $noticia): array
    {
        return array_map('intval', array_column($this->filas('SELECT Idsubnoticias FROM subnoticias WHERE Idnoticia=? ORDER BY ' . self::ORDEN_SUB . ' FOR UPDATE', [$noticia]), 'Idsubnoticias'));
    }

    private function guardarOrden(int $noticia, array $ids): void
    {
        foreach ($ids as $posicion => $id) {
            $this->ejecutar('UPDATE subnoticias SET orden=? WHERE Idsubnoticias=? AND Idnoticia=?', [$posicion + 1, $id, $noticia]);
        }
    }

    // >>> Normalizar las posiciones heredadas antes de añadir al final
    public function crearSubnoticia(int $id, int $usuario, string $titulo, string $texto, string $medio): void
    {
        $this->transaccion(function () use ($id, $usuario, $titulo, $texto, $medio) {
            $this->bloquearNoticia($id, $usuario);
            $ids = $this->idsOrdenados($id);
            $this->guardarOrden($id, $ids);
            $this->ejecutar('INSERT INTO subnoticias (Idnoticia,subtitulo,descripcion,orden) VALUES (?,?,?,?)', [$id, $titulo, $texto, count($ids) + 1]);
            $nuevo = $this->conexion->insert_id;
            $this->ejecutar('INSERT INTO Subnoticiafoto (Idsubnoticias,foto) VALUES (?,?)', [$nuevo, $medio]);
        });
    }

    public function editarSubnoticia(int $id, int $usuario, string $titulo, string $texto, ?string $medio): array
    {
        return $this->transaccion(function () use ($id, $usuario, $titulo, $texto, $medio) {
            $this->bloquearSubnoticia($id, $usuario);
            $this->ejecutar('UPDATE subnoticias SET subtitulo=?,descripcion=? WHERE Idsubnoticias=?', [$titulo, $texto, $id]);
            if ($medio === null) return [];
            $fotos = $this->filas('SELECT nsfoto,foto FROM Subnoticiafoto WHERE Idsubnoticias=? ORDER BY nsfoto LIMIT 1', [$id]);
            if ($fotos) {
                $this->ejecutar('UPDATE Subnoticiafoto SET foto=? WHERE nsfoto=?', [$medio, $fotos[0]['nsfoto']]);
                return [$fotos[0]['foto']];
            }
            $this->ejecutar('INSERT INTO Subnoticiafoto (Idsubnoticias,foto) VALUES (?,?)', [$id, $medio]);
            return [];
        });
    }

    public function ordenarSubnoticias(int $noticia, int $usuario, array $ids): void
    {
        $this->transaccion(function () use ($noticia, $usuario, $ids) {
            $this->bloquearNoticia($noticia, $usuario);
            $actuales = $this->idsOrdenados($noticia);
            if (count($actuales) !== count($ids) || array_diff($actuales, $ids) || array_diff($ids, $actuales)) {
                throw new InvalidArgumentException('El orden no coincide con las subnoticias actuales. Recarga la página.');
            }
            $this->guardarOrden($noticia, $ids);
        });
    }

    public function eliminarSubnoticia(int $id, int $usuario): array
    {
        return $this->transaccion(function () use ($id, $usuario) {
            $noticia = $this->bloquearSubnoticia($id, $usuario);
            $rutas = array_column($this->filas('SELECT foto FROM Subnoticiafoto WHERE Idsubnoticias=?', [$id]), 'foto');
            $this->ejecutar('DELETE FROM Subnoticiafoto WHERE Idsubnoticias=?', [$id]);
            $this->ejecutar('DELETE FROM subnoticias WHERE Idsubnoticias=?', [$id]);
            $this->guardarOrden($noticia, $this->idsOrdenados($noticia));
            return $rutas;
        });
    }

    // >>> Borrado definitivo de la publicación y sus datos dependientes
    public function eliminarNoticia(int $id, int $usuario): array
    {
        return $this->transaccion(function () use ($id, $usuario) {
            $this->bloquearNoticia($id, $usuario);
            $rutas = array_column($this->filas('SELECT Foton FROM FotosP WHERE Idnoticia=?', [$id]), 'Foton');
            $rutas = array_merge($rutas, array_column($this->filas('SELECT f.foto FROM Subnoticiafoto f JOIN subnoticias s ON s.Idsubnoticias=f.Idsubnoticias WHERE s.Idnoticia=?', [$id]), 'foto'));
            $this->ejecutar('DELETE f FROM Subnoticiafoto f JOIN subnoticias s ON s.Idsubnoticias=f.Idsubnoticias WHERE s.Idnoticia=?', [$id]);
            $this->ejecutar('DELETE r FROM reacciones_comentarios r JOIN comentarios_noticias c ON c.id=r.Idcomentario WHERE c.Idnoticia=?', [$id]);
            foreach (['subnoticias','FotosP','comentarios_noticias','votos_noticias','visitas_noticias','Notas','Comentarios'] as $tabla) {
                $this->ejecutar("DELETE FROM `$tabla` WHERE Idnoticia=?", [$id]);
            }
            // NoticiasObras tiene ON DELETE CASCADE; las obras y sus críticas se conservan.
            $this->ejecutar('DELETE FROM Noticias WHERE Idnoticia=?', [$id]);
            return $rutas;
        });
    }
}
