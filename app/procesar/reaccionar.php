<?php
// >>> Reacción sobre un comentario visible, única por navegador.
require_once __DIR__ . '/../../php/interacciones_noticias.php';

procesarInteraccion(function (mysqli $conn, array $visitante): array {
    $resultado = interaccionesNoticias($conn)->reaccionar(
        enteroInteraccion('id'), textoInteraccion('tipo'), $visitante['ip'], $visitante['cookie_id']
    );
    return [
        'status' => $resultado['repetido'] ? 'ya_reacciono' : 'ok',
        'msg' => $resultado['repetido'] ? 'Ya has reaccionado a este comentario.' : 'Reacción registrada.',
        'contador' => $resultado['contador'],
    ];
});
