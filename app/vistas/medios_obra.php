<?php
// >>> Preparar medios de la ficha para su presentación en el navegador
function urlMedioObra(?string $ruta): ?string
{
    if ($ruta === null || trim($ruta) === '') {
        return null;
    }
    $ruta = trim($ruta);
    // >>> No permitir controles, rutas ambiguas ni credenciales dentro de la URL.
    if (preg_match('/[\x00-\x1F\x7F\\\\]/', $ruta)) return null;
    $partes = parse_url($ruta);
    if (!$partes) {
        return null;
    }
    if (isset($partes['scheme'])) {
        if (in_array(strtolower($partes['scheme']), ['http', 'https'], true)
            && isset($partes['host']) && !isset($partes['user']) && !isset($partes['pass'])) {
            return $ruta;
        }
        return null;
    }
    // Los archivos locales del portal viven dentro de imagen/.
    if (isset($partes['host'])) return null;
    $rutaLocal = ltrim($ruta, '/');
    if (str_starts_with($rutaLocal, 'ov1/')) {
        $rutaLocal = substr($rutaLocal, 4);
    }
    $camino = rawurldecode(parse_url($rutaLocal, PHP_URL_PATH) ?? '');
    if (!str_starts_with($rutaLocal, 'imagen/') || str_contains($camino, '..')
        || preg_match('/[\x00-\x1F\x7F\\\\]/', $camino) || preg_match('/%[0-9a-f]{2}/i', $camino)) {
        return null;
    }
    return BASE_URL . $rutaLocal;
}

// >>> Identificador de YouTube compartido por fichas y subnoticias.
function idMedioYouTube(?string $ruta): ?string
{
    $ruta = trim($ruta ?? '');
    if (preg_match('/^[A-Za-z0-9_-]{11}$/D', $ruta)) return $ruta;
    $url = urlMedioObra($ruta);
    if ($url === null) {
        return null;
    }
    $partes = parse_url($url);
    $host = strtolower($partes['host'] ?? '');
    $camino = $partes['path'] ?? '';
    $id = '';
    if ($host === 'youtu.be') {
        $id = trim($camino, '/');
    } elseif (in_array($host, ['youtube.com', 'www.youtube.com', 'm.youtube.com', 'www.youtube-nocookie.com', 'youtube-nocookie.com'], true)) {
        if ($camino === '/watch') {
            parse_str($partes['query'] ?? '', $parametros);
            $id = $parametros['v'] ?? '';
        } elseif (preg_match('~^/(?:embed|shorts)/([A-Za-z0-9_-]+)$~', $camino, $coincidencias)) {
            $id = $coincidencias[1];
        }
    }
    return is_string($id) && preg_match('/^[A-Za-z0-9_-]{11}$/D', $id) ? $id : null;
}

// >>> Tráiler de YouTube o vídeo directo, con orígenes y formatos conocidos
function prepararTrailerObra(?string $ruta): ?array
{
    $id = idMedioYouTube($ruta);
    if ($id !== null) return ['tipo' => 'youtube', 'url' => 'https://www.youtube-nocookie.com/embed/' . $id];
    $url = urlMedioObra($ruta);
    if ($url === null) return null;
    $camino = parse_url($url, PHP_URL_PATH) ?? '';
    $extension = strtolower(pathinfo($camino, PATHINFO_EXTENSION));
    if (in_array($extension, ['mp4', 'webm', 'ogg', 'ogv'], true)) {
        return ['tipo' => 'video', 'url' => $url];
    }
    return null;
}
