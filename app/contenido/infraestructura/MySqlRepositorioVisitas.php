<?php
// >>> Adaptador MySQL para contar una visita por IP o cookie
namespace App\Contenido\Infraestructura;

use App\Contenido\Puertos\RepositorioVisitas;
use RuntimeException;
use mysqli;
use Throwable;

final class MySqlRepositorioVisitas implements RepositorioVisitas
{
    public function __construct(private mysqli $conexion)
    {
    }

    private function filas(string $sql, array $datos): array
    {
        $consulta = $this->conexion->prepare($sql);
        if (!$consulta || !$consulta->execute($datos)) {
            throw new RuntimeException('No se pudo consultar la visita.');
        }
        $filas = $consulta->get_result()->fetch_all(MYSQLI_ASSOC);
        $consulta->close();
        return $filas;
    }

    private function ejecutar(string $sql, array $datos): void
    {
        $consulta = $this->conexion->prepare($sql);
        if (!$consulta || !$consulta->execute($datos)) {
            throw new RuntimeException('No se pudo guardar la visita.');
        }
        $consulta->close();
    }

    public function registrar(int $noticia, string $ip, string $cookie): int
    {
        $this->conexion->begin_transaction();
        try {
            $datos = $this->filas('SELECT visitas FROM Noticias WHERE Idnoticia=? FOR UPDATE', [$noticia]);
            if (!$datos) {
                throw new RuntimeException('Noticia no encontrada.');
            }

            $existe = $this->filas(
                'SELECT id FROM visitas_noticias WHERE Idnoticia=? AND (ip=? OR cookie_id=?) LIMIT 1',
                [$noticia, $ip, $cookie]
            );
            $visitas = (int) $datos[0]['visitas'];
            if (!$existe) {
                $this->ejecutar(
                    'INSERT INTO visitas_noticias (Idnoticia, ip, cookie_id) VALUES (?, ?, ?)',
                    [$noticia, $ip, $cookie]
                );
                // >>> No alterar la fecha editorial al incrementar el contador
                $this->ejecutar(
                    'UPDATE Noticias SET visitas=COALESCE(visitas,0)+1, Fecha=Fecha WHERE Idnoticia=?',
                    [$noticia]
                );
                $visitas++;
            }
            $this->conexion->commit();
            return $visitas;
        } catch (Throwable $error) {
            $this->conexion->rollback();
            throw $error;
        }
    }
}
