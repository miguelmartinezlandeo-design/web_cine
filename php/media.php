<?php
require_once __DIR__ . '/../app/vistas/medios_obra.php';

// >>> Un mismo reproductor para el detalle público y las vistas editoriales.
function renderMedia(?string $item, string $descripcion = ''): void
{
    $trailer = prepararTrailerObra($item);
    $titulo = htmlspecialchars($descripcion ?: 'Medio de la subnoticia', ENT_QUOTES, 'UTF-8');

    if ($trailer !== null) {
        $url = htmlspecialchars($trailer['url'], ENT_QUOTES, 'UTF-8');
        if ($trailer['tipo'] === 'youtube') {
            echo '<div class="video-responsive"><iframe src="' . $url . '" title="' . $titulo . '" '
                . 'allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share" '
                . 'referrerpolicy="strict-origin-when-cross-origin" loading="lazy" allowfullscreen></iframe></div>';
        } else {
            // >>> Mostrar una alternativa si el navegador no reconoce el códec o falla la carga.
            $mostrarError = "this.closest('.video-responsive').querySelector('.video-error').hidden = false";
            echo '<div class="video-responsive"><video controls playsinline preload="metadata" aria-label="' . $titulo . '" '
                . 'onerror="' . $mostrarError . '"><source src="' . $url . '" onerror="' . $mostrarError . '">'
                . 'Tu navegador no puede reproducir este vídeo.</video>'
                . '<p class="video-error" role="status" hidden>Este navegador no ha podido reproducir el vídeo. '
                . '<a href="' . $url . '" download>Descargar vídeo</a></p></div>';
        }
        return;
    }

    $url = urlMedioObra($item);
    $extension = strtolower(pathinfo(parse_url($url ?? '', PHP_URL_PATH) ?? '', PATHINFO_EXTENSION));
    if ($url !== null && in_array($extension, ['jpg', 'jpeg', 'jfif', 'png', 'gif', 'webp', 'avif'], true)) {
        echo '<div class="foto-subnoticia"><img src="' . htmlspecialchars($url, ENT_QUOTES, 'UTF-8')
            . '" alt="' . $titulo . '" loading="lazy"></div>';
        return;
    }

    echo '<p class="media-placeholder">Medio no disponible.</p>';
}
