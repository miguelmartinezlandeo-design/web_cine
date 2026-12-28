<?php
namespace App\Contenido\Infraestructura;

use App\Contenido\Puertos\RepositorioInteraccionesNoticias;
use DomainException;
use mysqli;
use Throwable;

// >>> Las interacciones se guardan bajo el bloqueo de la noticia.
final class MySqlInteraccionesNoticias implements RepositorioInteraccionesNoticias
{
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

    private function transaccion(callable $accion): array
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

    private function bloquearNoticia(int $noticia): void
    {
        if (!$this->filas('SELECT Idnoticia FROM Noticias WHERE Idnoticia=? FOR UPDATE', [$noticia])) {
            throw new DomainException('La noticia no existe.');
        }
    }

    private function esComentarioRaizPublicado(int $noticia, int $comentario): bool
    {
        return (bool) $this->filas("SELECT id FROM comentarios_noticias
            WHERE id=? AND Idnoticia=? AND estado='aprobado' AND parent_id IS NULL", [$comentario, $noticia]);
    }

    // >>> Máximo de tres comentarios y respuestas por IP y noticia.
    public function comentar(int $noticia, string $nombre, string $texto, string $ip, string $cookie, ?int $padre): array
    {
        return $this->transaccion(function () use ($noticia, $nombre, $texto, $ip, $cookie, $padre) {
            $this->bloquearNoticia($noticia);
            if ($padre !== null && !$this->esComentarioRaizPublicado($noticia, $padre)) {
                throw new DomainException('Solo puedes responder a un comentario publicado de esta noticia.');
            }
            $total = $this->filas('SELECT COUNT(*) AS total FROM comentarios_noticias WHERE Idnoticia=? AND ip=?', [$noticia, $ip]);
            if ((int) $total[0]['total'] >= 3) {
                throw new DomainException('Máximo 3 comentarios y respuestas por noticia.');
            }
            if ($this->filas('SELECT id FROM comentarios_noticias WHERE Idnoticia=? AND ip=? AND comentario=? LIMIT 1', [$noticia, $ip, $texto])) {
                throw new DomainException('Comentario repetido.');
            }
            $this->ejecutar("INSERT INTO comentarios_noticias (Idnoticia,nombre,comentario,ip,cookie_id,estado,parent_id)
                VALUES (?,?,?,?,?,'aprobado',?)", [$noticia, $nombre, $texto, $ip, $cookie, $padre]);
            $id = $this->conexion->insert_id;
            return $this->filas('SELECT * FROM comentarios_noticias WHERE id=?', [$id])[0];
        });
    }

    // >>> Un voto por navegador, con su contador en la misma transacción.
    public function votar(int $noticia, string $tipo, string $ip, string $cookie): array
    {
        return $this->transaccion(function () use ($noticia, $tipo, $ip, $cookie) {
            $this->bloquearNoticia($noticia);
            $repetido = (bool) $this->filas('SELECT id FROM votos_noticias WHERE Idnoticia=? AND cookie_id=? LIMIT 1', [$noticia, $cookie]);
            if (!$repetido) {
                $this->ejecutar('INSERT INTO votos_noticias (Idnoticia,ip,cookie_id,tipo) VALUES (?,?,?,?)', [$noticia, $ip, $cookie, $tipo]);
                // Al actualizar el contador, mantener la fecha original de publicación.
                $sql = $tipo === 'like'
                    ? 'UPDATE Noticias SET me_gusta=COALESCE(me_gusta,0)+1, Fecha=Fecha WHERE Idnoticia=?'
                    : 'UPDATE Noticias SET no_me_gusta=COALESCE(no_me_gusta,0)+1, Fecha=Fecha WHERE Idnoticia=?';
                $this->ejecutar($sql, [$noticia]);
            }
            $totales = $this->filas('SELECT me_gusta,no_me_gusta FROM Noticias WHERE Idnoticia=?', [$noticia])[0];
            return [
                'repetido' => $repetido,
                'likes' => (int) $totales['me_gusta'],
                'dislikes' => (int) $totales['no_me_gusta'],
            ];
        });
    }

    // >>> Una reacción por navegador, únicamente sobre comentarios visibles.
    public function reaccionar(int $comentario, string $tipo, string $ip, string $cookie): array
    {
        $origen = $this->filas('SELECT Idnoticia FROM comentarios_noticias WHERE id=?', [$comentario]);
        if (!$origen) throw new DomainException('El comentario no existe.');
        $noticia = (int) $origen[0]['Idnoticia'];
        return $this->transaccion(function () use ($noticia, $comentario, $tipo, $ip, $cookie) {
            $this->bloquearNoticia($noticia);
            $filas = $this->filas("SELECT parent_id FROM comentarios_noticias
                WHERE id=? AND Idnoticia=? AND estado='aprobado'", [$comentario, $noticia]);
            if (!$filas || ($filas[0]['parent_id'] !== null && !$this->esComentarioRaizPublicado($noticia, (int) $filas[0]['parent_id']))) {
                throw new DomainException('El comentario no está publicado.');
            }
            $repetido = (bool) $this->filas('SELECT id FROM reacciones_comentarios WHERE Idcomentario=? AND cookie_id=? LIMIT 1', [$comentario, $cookie]);
            if (!$repetido) {
                $this->ejecutar('INSERT INTO reacciones_comentarios (Idcomentario,ip,cookie_id,tipo) VALUES (?,?,?,?)', [$comentario, $ip, $cookie, $tipo]);
            }
            $contador = array_fill_keys(['love', 'haha', 'wow', 'sad', 'angry'], 0);
            foreach ($this->filas('SELECT tipo,COUNT(*) AS total FROM reacciones_comentarios WHERE Idcomentario=? GROUP BY tipo', [$comentario]) as $fila) {
                if (isset($contador[$fila['tipo']])) $contador[$fila['tipo']] = (int) $fila['total'];
            }
            return ['repetido' => $repetido, 'contador' => $contador];
        });
    }
}
