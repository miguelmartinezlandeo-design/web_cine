<?php
// >>> Contar una visita por IP o cookie sin alterar la fecha de publicación.
function controlarVisitas(mysqli $conn, int $id, string $ip, string $cookieId): int
{
    $conn->begin_transaction();
    try {
        $noticia = $conn->prepare('SELECT visitas FROM Noticias WHERE Idnoticia=? FOR UPDATE');
        $noticia->bind_param('i', $id);
        $noticia->execute();
        $datos = $noticia->get_result()->fetch_assoc();
        $noticia->close();
        if (!$datos) throw new RuntimeException('Noticia no encontrada.');

        $consulta = $conn->prepare('SELECT id FROM visitas_noticias WHERE Idnoticia=? AND (ip=? OR cookie_id=?) LIMIT 1');
        $consulta->bind_param('iss', $id, $ip, $cookieId);
        $consulta->execute();
        $existe = $consulta->get_result()->num_rows > 0;
        $consulta->close();
        $visitas = (int) $datos['visitas'];
        if (!$existe) {
            $insercion = $conn->prepare('INSERT INTO visitas_noticias (Idnoticia, ip, cookie_id) VALUES (?, ?, ?)');
            $insercion->bind_param('iss', $id, $ip, $cookieId);
            $insercion->execute();
            $insercion->close();
            $actualizar = $conn->prepare('UPDATE Noticias SET visitas=COALESCE(visitas,0)+1, Fecha=Fecha WHERE Idnoticia=?');
            $actualizar->bind_param('i', $id);
            $actualizar->execute();
            $actualizar->close();
            $visitas++;
        }
        $conn->commit();
        return $visitas;
    } catch (Throwable $error) {
        $conn->rollback();
        throw $error;
    }
}
