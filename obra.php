<?php
// >>> Entrada pública de la ficha individual de una obra
require_once __DIR__ . '/php/config.php';
require_once __DIR__ . '/app/obras/cargar.php';
require_once __DIR__ . '/app/vistas/medios_obra.php';

use App\Obras\Aplicacion\ConsultarObra;
use App\Obras\Dominio\TipoObra;
use App\Obras\Infraestructura\MySqlRepositorioObras;

$ficha = null;
$aviso = '';
$recibido = $_GET['id'] ?? '';
$id = is_string($recibido) ? filter_var($recibido, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) : false;

function escaparFicha(string $texto): string
{
    return htmlspecialchars($texto, ENT_QUOTES, 'UTF-8');
}

if ($id === false) {
    http_response_code(400);
    $aviso = 'Selecciona una película o serie válida.';
} else {
    try {
        $repositorio = new MySqlRepositorioObras($conn);
        $ficha = (new ConsultarObra($repositorio))->ejecutar($id);
        if ($ficha === null) {
            http_response_code(404);
            $aviso = 'La obra solicitada no existe.';
        }
    } catch (mysqli_sql_exception $error) {
        http_response_code(503);
        error_log($error->getMessage());
        $aviso = 'La ficha no está disponible en este momento.';
    }
}
$obra = $ficha['obra'] ?? null;
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $obra ? escaparFicha($obra->titulo) : 'Ficha de obra' ?> | Saint Cine</title>
    <link rel="stylesheet" href="<?= BASE_URL ?>estilo/catalogo.css">
</head>
<body>
<?php require __DIR__ . '/app/vistas/cabecera.php'; ?>
<main class="catalogo ficha-obra" id="contenido">
    <a class="ficha-volver" href="catalogo.php">Volver al catálogo</a>
    <?php if ($obra === null): ?>
        <h1>Ficha de obra</h1>
        <p role="alert"><?= escaparFicha($aviso) ?></p>
    <?php else: ?>
        <!-- >>> Información y géneros de la obra -->
        <h1><?= escaparFicha($obra->titulo) ?></h1>
        <div class="ficha-resumen">
            <?php $poster = urlMedioObra($obra->poster); ?>
            <?php if ($poster): ?>
                <img class="ficha-poster" src="<?= escaparFicha($poster) ?>" alt="Póster de <?= escaparFicha($obra->titulo) ?>">
            <?php else: ?>
                <div class="catalogo-sin-poster">Sin póster</div>
            <?php endif; ?>
            <div>
                <dl class="ficha-datos">
                    <dt>Tipo</dt><dd><?= $obra->tipo === TipoObra::SERIE ? 'Serie' : 'Película' ?></dd>
                    <?php if ($ficha['generos']): ?>
                        <dt>Géneros</dt><dd><?= escaparFicha(implode(', ', array_column($ficha['generos'], 'nombre'))) ?></dd>
                    <?php endif; ?>
                    <?php if ($obra->fechaEstreno): ?>
                        <dt>Estreno</dt><dd><time datetime="<?= escaparFicha($obra->fechaEstreno) ?>"><?= escaparFicha($obra->fechaEstreno) ?></time></dd>
                    <?php endif; ?>
                    <?php if ($obra->director): ?>
                        <dt>Dirección</dt><dd><?= escaparFicha($obra->director) ?></dd>
                    <?php endif; ?>
                    <?php if ($obra->duracion !== null): ?>
                        <dt>Duración<?= $obra->tipo === TipoObra::SERIE ? ' por episodio' : '' ?></dt><dd><?= $obra->duracion ?> min</dd>
                    <?php endif; ?>
                    <?php if ($obra->tipo === TipoObra::SERIE && $obra->temporadas !== null): ?>
                        <dt>Temporadas</dt><dd><?= $obra->temporadas ?></dd>
                    <?php endif; ?>
                </dl>
                <h2>Sinopsis</h2>
                <p><?= nl2br(escaparFicha($obra->sinopsis)) ?></p>
            </div>
        </div>

        <!-- >>> Tráiler opcional en YouTube o vídeo local/remoto -->
        <section class="ficha-trailer">
            <h2>Tráiler</h2>
            <?php $trailer = prepararTrailerObra($obra->trailer); ?>
            <?php if ($trailer === null): ?>
                <p>Tráiler no disponible.</p>
            <?php elseif ($trailer['tipo'] === 'youtube'): ?>
                <iframe src="<?= escaparFicha($trailer['url']) ?>" title="Tráiler de <?= escaparFicha($obra->titulo) ?>" loading="lazy" allowfullscreen></iframe>
            <?php else: ?>
                <video src="<?= escaparFicha($trailer['url']) ?>" controls preload="metadata" playsinline></video>
            <?php endif; ?>
        </section>

        <!-- >>> Noticias, evaluaciones y retrospectivas asociadas -->
        <section class="ficha-publicaciones">
            <h2>Publicaciones relacionadas</h2>
            <?php if (!$ficha['publicaciones']): ?>
                <p>Todavía no hay publicaciones relacionadas.</p>
            <?php else: ?>
                <ul>
                    <?php foreach ($ficha['publicaciones'] as $publicacion): ?>
                        <li data-idnoticia="<?= $publicacion['id'] ?>">
                            <?php $tipos = ['noticia' => 'Noticia', 'evaluacion' => 'Evaluación', 'retrospectiva' => 'Retrospectiva']; ?>
                            <p class="catalogo-tipo"><?= escaparFicha($tipos[$publicacion['tipo'] ?? ''] ?? 'Publicación') ?></p>
                            <a href="<?= BASE_URL ?>mostrarnoticia.php?id=<?= urlencode(base64_encode((string) $publicacion['id'])) ?>"><?= escaparFicha($publicacion['titulo']) ?></a>
                            <?php if ($publicacion['resumen']): ?><p><?= escaparFicha($publicacion['resumen']) ?></p><?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </section>
    <?php endif; ?>
</main>
<?php require __DIR__ . '/app/vistas/pie.php'; ?>
