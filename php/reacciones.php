<?php

function mostrarReacciones($conn, $comentario_id, ?array $reaccionesCargadas = null){
    $comentario_id = (int) $comentario_id;
    $contador = [
        'love'=>0,
        'haha'=>0,
        'angry'=>0,
        'wow'=>0,
        'sad'=>0
    ];

    if ($reaccionesCargadas === null) {
        $reacciones = mysqli_query($conn, "SELECT tipo, COUNT(*) AS total
            FROM reacciones_comentarios WHERE Idcomentario=$comentario_id GROUP BY tipo");
        while ($r = mysqli_fetch_assoc($reacciones)) {
            if (array_key_exists($r['tipo'], $contador)) $contador[$r['tipo']] = (int) $r['total'];
        }
    } else {
        foreach ($reaccionesCargadas as $tipo => $total) {
            if (array_key_exists($tipo, $contador)) $contador[$tipo] = (int) $total;
        }
    }

    echo "<div class='reacciones' data-comentario='$comentario_id'>";
    echo "<button data-tipo='love'>❤️ <span>".$contador['love']."</span></button>";
    echo "<button data-tipo='haha'>😂 <span>".$contador['haha']."</span></button>";
    echo "<button data-tipo='wow'>😮 <span>".$contador['wow']."</span></button>";
    echo "<button data-tipo='sad'>😢 <span>".$contador['sad']."</span></button>";
    echo "<button data-tipo='angry'>😡 <span>".$contador['angry']."</span></button>";
    echo "</div>";

}
?>
