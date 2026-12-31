<?php
// >>> Verificar el renderizado de los medios sin usar la base de datos.
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}

define('BASE_URL', '/ov1/');
require_once __DIR__ . '/../php/media.php';

function comprobar(bool $condicion, string $mensaje): void
{
    if (!$condicion) throw new RuntimeException($mensaje);
    echo "OK: $mensaje\n";
}

function htmlMedio(?string $ruta, string $descripcion = ''): string
{
    ob_start();
    renderMedia($ruta, $descripcion);
    return ob_get_clean();
}

$id = 'DEMO1234567';
$urlYoutube = 'https://www.youtube-nocookie.com/embed/' . $id;
$youtube = [
    $id,
    'https://www.youtube.com/watch?v=' . $id,
    'https://youtu.be/' . $id . '?t=10',
    'https://m.youtube.com/shorts/' . $id,
    $urlYoutube,
];
foreach ($youtube as $valor) {
    $html = htmlMedio($valor, 'Vídeo de prueba');
    comprobar(str_contains($html, '<iframe src="' . $urlYoutube . '"'), 'YouTube: ' . $valor);
}

$rutasInvalidas = [
    'https://youtube.com.ejemplo.test/watch?v=' . $id,
    'https://www.youtube.com/watch?v=' . $id . 'A',
    'javascript:alert(1)',
    'imagen/../secreto.mp4',
    null,
];
foreach ($rutasInvalidas as $ruta) {
    $html = htmlMedio($ruta);
    comprobar($html === '<p class="media-placeholder">Medio no disponible.</p>', 'Rechazar medio inválido: ' . ($ruta ?? 'vacío'));
}

foreach (['mp4', 'webm', 'ogg', 'ogv'] as $extension) {
    $ruta = 'imagen/fotoserieypelis/clip.' . $extension;
    $html = htmlMedio('/ov1/' . $ruta);
    comprobar(str_contains($html, '<video controls') && str_contains($html, 'src="/ov1/' . $ruta . '"'), 'Vídeo local: ' . $extension);
}

$html = htmlMedio('imagen/fotoserieypelis/clip.ogv?dato=1&b=2');
comprobar(str_contains($html, 'role="status" hidden') && str_contains($html, 'href="/ov1/imagen/fotoserieypelis/clip.ogv?dato=1&amp;b=2" download'), 'Alternativa de descarga segura ante un error de reproducción');

$html = htmlMedio('https://ejemplo.test/imagen.png?a=1&b=2', 'Foto "de prueba"');
comprobar(str_contains($html, '<img src="https://ejemplo.test/imagen.png?a=1&amp;b=2"'), 'Imagen con URL absoluta escapada');
comprobar(str_contains($html, 'alt="Foto &quot;de prueba&quot;"'), 'Escapar la descripción multimedia');
