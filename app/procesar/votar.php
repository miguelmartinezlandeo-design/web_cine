<?php
// >>> Voto de noticia y actualización conjunta de sus totales.
require_once __DIR__ . '/../../php/interacciones_noticias.php';

procesarInteraccion(function (mysqli $conn, array $visitante): array {
    $resultado = interaccionesNoticias($conn)->votar(
        enteroInteraccion('id'), textoInteraccion('tipo'), $visitante['ip'], $visitante['cookie_id']
    );
    return [
        'status' => $resultado['repetido'] ? 'ya_voto' : 'ok',
        'msg' => $resultado['repetido'] ? 'Ya has votado en esta noticia.' : 'Voto registrado.',
        'likes' => $resultado['likes'],
        'dislikes' => $resultado['dislikes'],
    ];
});
