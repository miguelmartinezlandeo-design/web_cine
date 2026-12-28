<?php
// >>> Adaptador MySQL para críticas del público y moderación
namespace App\Criticas\Infraestructura;

use App\Criticas\Dominio\Critica;
use App\Criticas\Puertos\RepositorioCriticas;
use DomainException;
use mysqli;
use OutOfBoundsException;
use Throwable;
use UnexpectedValueException;

final class MySqlRepositorioCriticas implements RepositorioCriticas
{
    public function __construct(private mysqli $conexion)
    {
    }

    // >>> Solo las críticas aprobadas forman parte de la vista pública
    public function listarAprobadas(int $idObra): array
    {
        $consulta = $this->conexion->prepare(
            "SELECT c.titulo, c.opinion, c.puntuacion, c.fecha_creacion, u.Alias AS autor
             FROM Criticas c JOIN Usuarios u ON c.Idusuario = u.Idusuario
             WHERE c.Idobra = ? AND c.estado = 'aprobada'
             ORDER BY c.fecha_actualizacion DESC, c.Idcritica DESC"
        );
        $consulta->bind_param('i', $idObra);
        $consulta->execute();
        $criticas = $consulta->get_result()->fetch_all(MYSQLI_ASSOC);
        $consulta->close();
        return $criticas;
    }

    public function buscarPropia(int $idObra, int $idUsuario): ?array
    {
        $consulta = $this->conexion->prepare(
            'SELECT titulo, opinion, puntuacion, estado FROM Criticas WHERE Idobra = ? AND Idusuario = ?'
        );
        $consulta->bind_param('ii', $idObra, $idUsuario);
        $consulta->execute();
        $critica = $consulta->get_result()->fetch_assoc();
        $consulta->close();
        return $critica ?: null;
    }

    // >>> Una sola crítica por usuario y obra; editarla la devuelve a pendiente
    public function guardar(Critica $critica): void
    {
        $idObra = $critica->idObra;
        $idUsuario = $critica->idUsuario;
        $titulo = $critica->titulo;
        $opinion = $critica->opinion;
        $puntuacion = $critica->puntuacion;
        $consulta = $this->conexion->prepare(
            "INSERT INTO Criticas (Idobra, Idusuario, titulo, opinion, puntuacion, estado)
             VALUES (?, ?, ?, ?, ?, 'pendiente')
             ON DUPLICATE KEY UPDATE titulo = ?, opinion = ?, puntuacion = ?, estado = 'pendiente'"
        );
        $consulta->bind_param('iississi', $idObra, $idUsuario, $titulo, $opinion, $puntuacion, $titulo, $opinion, $puntuacion);
        $consulta->execute();
        $consulta->close();
    }

    // >>> Los responsables moderan únicamente obras cuyos géneros controlan
    public function listarModerables(int $idUsuario, ?string $estado): array
    {
        $consulta = $this->conexion->prepare(
            "SELECT c.Idcritica AS id, c.Idobra AS id_obra, c.titulo, c.opinion, c.puntuacion,
                    c.estado, c.fecha_actualizacion, o.titulo AS obra, u.Alias AS autor
             FROM Criticas c JOIN Obras o ON o.Idobra = c.Idobra JOIN Usuarios u ON u.Idusuario = c.Idusuario
             WHERE (? IS NULL OR c.estado = ?)
               AND EXISTS (SELECT 1 FROM Privilegios p WHERE p.Idusuario = ? AND p.privilegio = 'Responsable')
               AND NOT EXISTS (
                   SELECT 1 FROM ObrasCategorias oc WHERE oc.Idobra = c.Idobra
                   AND NOT EXISTS (SELECT 1 FROM Privilegios p WHERE p.Idusuario = ?
                       AND p.Idcategoria = oc.Idcategoriap AND p.privilegio = 'Responsable')
               )
             ORDER BY c.fecha_actualizacion DESC, c.Idcritica DESC"
        );
        $consulta->bind_param('ssii', $estado, $estado, $idUsuario, $idUsuario);
        $consulta->execute();
        $criticas = $consulta->get_result()->fetch_all(MYSQLI_ASSOC);
        $consulta->close();
        foreach ($criticas as &$critica) {
            $critica['version'] = $this->version($critica);
        }
        unset($critica);
        return $criticas;
    }

    // >>> Revalidar permisos y versión dentro de la transacción de moderación
    public function moderar(int $idCritica, int $idUsuario, string $estado, string $version): void
    {
        $this->conexion->begin_transaction();
        try {
            $consulta = $this->conexion->prepare(
                "SELECT Idcategoria FROM Privilegios WHERE Idusuario = ? AND privilegio = 'Responsable' FOR SHARE"
            );
            $consulta->bind_param('i', $idUsuario);
            $consulta->execute();
            $permitidos = array_map('intval', array_column($consulta->get_result()->fetch_all(), 0));
            $consulta->close();
            if (!$permitidos) {
                throw new DomainException('No tienes permiso para moderar críticas.');
            }
            $consulta = $this->conexion->prepare('SELECT Idobra FROM Criticas WHERE Idcritica = ?');
            $consulta->bind_param('i', $idCritica);
            $consulta->execute();
            $fila = $consulta->get_result()->fetch_row();
            $consulta->close();
            if (!$fila) {
                throw new OutOfBoundsException('La crítica no existe.');
            }
            $idObra = (int) $fila[0];
            // El mismo bloqueo de obra se utiliza en la administración de géneros.
            $consulta = $this->conexion->prepare('SELECT Idobra FROM Obras WHERE Idobra = ? FOR UPDATE');
            $consulta->bind_param('i', $idObra);
            $consulta->execute();
            $existe = $consulta->get_result()->fetch_row();
            $consulta->close();
            if (!$existe) {
                throw new OutOfBoundsException('La obra no existe.');
            }
            $consulta = $this->conexion->prepare('SELECT Idcategoriap FROM ObrasCategorias WHERE Idobra = ? FOR SHARE');
            $consulta->bind_param('i', $idObra);
            $consulta->execute();
            $generos = array_map('intval', array_column($consulta->get_result()->fetch_all(), 0));
            $consulta->close();
            if (array_diff($generos, $permitidos)) {
                throw new DomainException('No tienes permiso para moderar esta obra.');
            }
            $consulta = $this->conexion->prepare(
                'SELECT titulo, opinion, puntuacion, estado, fecha_actualizacion FROM Criticas WHERE Idcritica = ? AND Idobra = ? FOR UPDATE'
            );
            $consulta->bind_param('ii', $idCritica, $idObra);
            $consulta->execute();
            $critica = $consulta->get_result()->fetch_assoc();
            $consulta->close();
            if (!$critica) {
                throw new OutOfBoundsException('La crítica no existe.');
            }
            if (!hash_equals($this->version($critica), $version)) {
                throw new UnexpectedValueException('La crítica cambió. Vuelve a revisar su contenido.');
            }
            $consulta = $this->conexion->prepare('UPDATE Criticas SET estado = ? WHERE Idcritica = ?');
            $consulta->bind_param('si', $estado, $idCritica);
            $consulta->execute();
            $consulta->close();
            $this->conexion->commit();
        } catch (Throwable $error) {
            $this->conexion->rollback();
            throw $error;
        }
    }

    // >>> Evitar aprobar contenido que el autor editó después de abrir la lista
    private function version(array $critica): string
    {
        return hash('sha256', json_encode([
            $critica['titulo'], $critica['opinion'], (int) $critica['puntuacion'],
            $critica['estado'], $critica['fecha_actualizacion'],
        ], JSON_THROW_ON_ERROR));
    }
}
