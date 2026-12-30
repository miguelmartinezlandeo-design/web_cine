<?php
require_once 'reacciones.php';
    
function renderComentario($conn, $comentario, ?array $respuestasPorPadre = null, ?array $reaccionesPorComentario = null){

    $esRespuesta = !empty($comentario['parent_id']);
    $idComentario = (int) $comentario['id'];

    $clase = $esRespuesta 
        ? "comentario-item respuesta-item"
        : "comentario-item";

    echo "<div class='$clase' data-id='$idComentario'>";

    echo "<strong>".htmlspecialchars($comentario['nombre'], ENT_QUOTES, 'UTF-8')."</strong>";
    echo "<p>".nl2br(htmlspecialchars($comentario['comentario'], ENT_QUOTES, 'UTF-8'))."</p>";

    // Mostrar reacciones SIEMPRE
    $reacciones = $reaccionesPorComentario === null ? null : ($reaccionesPorComentario[$idComentario] ?? []);
    mostrarReacciones($conn, $idComentario, $reacciones);

    if(!$esRespuesta){

        echo "<button class='btn-responder'>Responder</button>";
        echo "<div class='respuestas'>";

        if ($respuestasPorPadre === null) {
            $respuestas = mysqli_query($conn, "SELECT * FROM comentarios_noticias
                WHERE parent_id=$idComentario AND Idnoticia=" . (int) $comentario['Idnoticia'] . "
                  AND estado='aprobado' ORDER BY fecha ASC");
            while ($resp = mysqli_fetch_assoc($respuestas)) {
                renderComentario($conn, $resp);
            }
        } else {
            foreach ($respuestasPorPadre[$idComentario] ?? [] as $respuesta) {
                renderComentario($conn, $respuesta, $respuestasPorPadre, $reaccionesPorComentario);
            }
        }

        echo "</div>";
    }

    echo "</div>";
}
