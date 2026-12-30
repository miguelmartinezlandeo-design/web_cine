<?php
// >>> Preparar los datos de la vista con consultas parametrizadas.
$consultaNoticias = $conn->prepare("SELECT n.Idnoticia, n.Titulo
    FROM Noticias n
    JOIN Visualizacion v ON n.Idcategoria=v.Idcategoria
    JOIN Categorias c ON v.Idcategoria1=c.Idcategoria
    JOIN Categoriaprincipal cp ON c.Idcategoriap=cp.Idcategoriap
    WHERE n.Idusuario=? AND cp.Idcategoriap=?
    ORDER BY n.Fecha DESC");
$consultaNoticias->bind_param('ii', $idUsuario, $categoria);
$consultaNoticias->execute();
$noticiasDisponibles = $consultaNoticias->get_result()->fetch_all(MYSQLI_ASSOC);
$consultaNoticias->close();

$noticia = null;
$foto = null;
$estadisticas = ['visitas' => 0, 'comentarios' => 0, 'subnoticias' => 0, 'reacciones' => 0];
$subnoticias = [];
$comentarios = [];

if ($noticiaSeleccionada > 0) {
    $consultaNoticia = $conn->prepare("SELECT n.*,
        (SELECT f.Foton FROM FotosP f WHERE f.Idnoticia=n.Idnoticia ORDER BY f.IdFoto LIMIT 1) AS foto_principal
        FROM Noticias n WHERE n.Idnoticia=? AND n.Idusuario=?");
    $consultaNoticia->bind_param('ii', $noticiaSeleccionada, $idUsuario);
    $consultaNoticia->execute();
    $noticia = $consultaNoticia->get_result()->fetch_assoc();
    $consultaNoticia->close();

    if ($noticia) {
        $foto = $noticia['foto_principal'] === null ? null : ['Foton' => $noticia['foto_principal']];

        $consultaEstadisticas = $conn->prepare("SELECT n.visitas,
            (SELECT COUNT(*) FROM comentarios_noticias c WHERE c.Idnoticia=n.Idnoticia) AS comentarios,
            (SELECT COUNT(*) FROM subnoticias s WHERE s.Idnoticia=n.Idnoticia) AS subnoticias,
            (SELECT COUNT(*) FROM reacciones_comentarios r
             JOIN comentarios_noticias c ON c.id=r.Idcomentario WHERE c.Idnoticia=n.Idnoticia) AS reacciones
            FROM Noticias n WHERE n.Idnoticia=? AND n.Idusuario=?");
        $consultaEstadisticas->bind_param('ii', $noticiaSeleccionada, $idUsuario);
        $consultaEstadisticas->execute();
        $resultadoEstadisticas = $consultaEstadisticas->get_result()->fetch_assoc();
        $consultaEstadisticas->close();
        if ($resultadoEstadisticas) {
            $estadisticas = array_map('intval', $resultadoEstadisticas);
        }

        $consultaSubnoticias = $conn->prepare("SELECT s.*,
            (SELECT f.foto FROM Subnoticiafoto f
             WHERE f.Idsubnoticias=s.Idsubnoticias ORDER BY f.nsFoto LIMIT 1) AS foto
            FROM subnoticias s WHERE s.Idnoticia=?
            ORDER BY CASE WHEN s.orden > 0 THEN 0 ELSE 1 END,
                     CASE WHEN s.orden > 0 THEN s.orden ELSE s.Idsubnoticias END, s.Idsubnoticias");
        $consultaSubnoticias->bind_param('i', $noticiaSeleccionada);
        $consultaSubnoticias->execute();
        $subnoticias = $consultaSubnoticias->get_result()->fetch_all(MYSQLI_ASSOC);
        $consultaSubnoticias->close();

        $consultaComentarios = $conn->prepare('SELECT id, parent_id, nombre, comentario, fecha
            FROM comentarios_noticias WHERE Idnoticia=? ORDER BY fecha DESC');
        $consultaComentarios->bind_param('i', $noticiaSeleccionada);
        $consultaComentarios->execute();
        $filasComentarios = $consultaComentarios->get_result()->fetch_all(MYSQLI_ASSOC);
        $consultaComentarios->close();

        $indiceComentarios = [];
        foreach ($filasComentarios as $filaComentario) {
            if ($filaComentario['parent_id'] === null) {
                $filaComentario['respuestas'] = [];
                $indiceComentarios[(int) $filaComentario['id']] = count($comentarios);
                $comentarios[] = $filaComentario;
            }
        }
        foreach ($filasComentarios as $filaComentario) {
            $idPadre = $filaComentario['parent_id'] === null ? null : (int) $filaComentario['parent_id'];
            if ($idPadre !== null && isset($indiceComentarios[$idPadre])) {
                $comentarios[$indiceComentarios[$idPadre]]['respuestas'][] = $filaComentario;
            }
        }
    }
}
