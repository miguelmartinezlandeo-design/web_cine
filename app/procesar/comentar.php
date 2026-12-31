<?php
// >>> Publicar un comentario anónimo o responder a uno de la misma noticia.
require_once __DIR__ . '/../../php/interacciones_noticias.php';

procesarInteraccion(function (mysqli $conn, array $visitante): array {
    require_once ROOT_PATH . 'php/comentario.php';
    $comentario = interaccionesNoticias($conn)->comentar(
        enteroInteraccion('id'), textoInteraccion('nombre'), textoInteraccion('comentario'),
        $visitante['ip'], $visitante['cookie_id'], enteroInteraccion('parent_id', true)
    );
    ob_start();
    try {
        renderComentario($conn, $comentario);
        $html = ob_get_contents();
    } finally {
        ob_end_clean();
    }
    return [
        'status' => 'ok',
        'html' => $html,
        'parent_id' => $comentario['parent_id'] === null ? null : (int) $comentario['parent_id'],
    ];
});
