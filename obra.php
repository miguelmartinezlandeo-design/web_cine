<?php
// >>> Entrada pública de la ficha individual de una obra

require_once __DIR__ . '/php/config.php';
iniciarSesionPortal();
require_once __DIR__ . '/app/obras/cargar.php';
require_once __DIR__ . '/app/vistas/medios_obra.php';
require_once __DIR__ . '/app/criticas/cargar.php';

use App\Obras\Aplicacion\ConsultarObra;
use App\Obras\Dominio\TipoObra;
use App\Obras\Infraestructura\MySqlRepositorioObras;
use App\Criticas\Aplicacion\ConsultarCriticas;
use App\Criticas\Infraestructura\MySqlRepositorioCriticas;

$ficha = null;
$aviso = '';
$valoraciones = null;
$mensajeCritica = '';
$idUsuario = !empty($_SESSION['id']) && !empty($_SESSION['usuario']) ? (int) $_SESSION['id'] : null;
if ($idUsuario !== null) {
    $_SESSION['csrf_criticas'] ??= bin2hex(random_bytes(32));
}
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
        } else {
            // >>> Obtener puntuación pública y la crítica privada del usuario actual
            $valoraciones = (new ConsultarCriticas(new MySqlRepositorioCriticas($conn)))->ejecutar($id, $idUsuario);
            $mensajeCritica = $_SESSION['mensaje_critica'][$id] ?? '';
            unset($_SESSION['mensaje_critica'][$id]);
        }
    } catch (mysqli_sql_exception $error) {
        http_response_code(503);
        error_log($error->getMessage());
        $aviso = 'La ficha no está disponible en este momento.';
        $ficha = null;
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
<!-- >>> Capa visual común de las páginas públicas -->
<link rel="stylesheet" href="<?= BASE_URL ?>estilo/saintcine-public.css?v=<?= filemtime(ROOT_PATH . 'estilo/saintcine-public.css') ?>">
</head>
<body class="saintcine-public pagina-ficha">
<!-- >>> Acceso directo al contenido principal -->
<a class="saltar-al-contenido" href="#contenido">Saltar al contenido</a>
<?php require __DIR__ . '/app/vistas/cabecera.php'; ?>
<main class="catalogo ficha-obra" id="contenido">
    <a class="ficha-volver" href="catalogo.php">Volver al catálogo</a>
    <?php if ($obra === null): ?>
        <h1>Ficha de obra</h1>
        <p role="alert"><?= escaparFicha($aviso) ?></p>
    <?php else: ?>
        <!-- >>> Información y géneros de la obra -->
        <div class="ficha-resumen">
            <?php $poster = urlMedioObra($obra->poster); ?>
            <?php if ($poster): ?>
                <img class="ficha-poster" src="<?= escaparFicha($poster) ?>" alt="Póster de <?= escaparFicha($obra->titulo) ?>">
            <?php else: ?>
                <div class="catalogo-sin-poster">Sin póster</div>
            <?php endif; ?>
            <div class="ficha-contenido">
                <h1><?= escaparFicha($obra->titulo) ?></h1>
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
                <!-- >>> Puntuación pública calculada solamente con críticas aprobadas -->
                <p class="ficha-puntuacion" id="puntuacion-obra">
                    <?php if ($valoraciones['media'] === null): ?>
                        Sin puntuación del público
                    <?php else: ?>
                        <strong><?= number_format($valoraciones['media'], 1, ',', '.') ?>/10</strong>
                        (<?= $valoraciones['total'] ?> <?= $valoraciones['total'] === 1 ? 'valoración' : 'valoraciones' ?>)
                    <?php endif; ?>
                </p>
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

        <!-- >>> Críticas públicas y formulario privado de valoración -->
        <section class="ficha-criticas" id="criticas">
            <h2>Críticas del público</h2>
            <?php if ($mensajeCritica !== ''): ?><p role="status"><?= escaparFicha($mensajeCritica) ?></p><?php endif; ?>
            <?php if ($idUsuario === null): ?>
                <p><a href="<?= BASE_URL ?>usuario/usuario.php?obra=<?= $obra->id ?>">Inicia sesión para escribir una crítica</a>.</p>
            <?php else: ?>
                <?php $propia = $valoraciones['propia']; ?>
                <?php if ($propia): ?><p>Estado de tu crítica: <strong id="estado-critica"><?= escaparFicha($propia['estado']) ?></strong></p><?php endif; ?>
                <form class="admin-obra-form" id="form-critica" method="post" action="<?= BASE_URL ?>app/procesar/guardarcritica.php">
                    <input type="hidden" name="csrf" value="<?= escaparFicha($_SESSION['csrf_criticas']) ?>">
                    <input type="hidden" name="id_obra" value="<?= $obra->id ?>">
                    <label for="titulo-critica">Título de tu crítica</label>
                    <input id="titulo-critica" name="titulo" maxlength="150" required value="<?= escaparFicha($propia['titulo'] ?? '') ?>">
                    <label for="puntuacion-critica">Puntuación del 1 al 10</label>
                    <select id="puntuacion-critica" name="puntuacion" required>
                        <option value="">Selecciona una puntuación</option>
                        <?php for ($nota = 1; $nota <= 10; $nota++): ?>
                            <option value="<?= $nota ?>" <?= (int) ($propia['puntuacion'] ?? 0) === $nota ? 'selected' : '' ?>><?= $nota ?></option>
                        <?php endfor; ?>
                    </select>
                    <label for="opinion-critica">Opinión (opcional)</label>
                    <textarea id="opinion-critica" name="opinion" maxlength="2000" rows="4"><?= escaparFicha($propia['opinion'] ?? '') ?></textarea>
                    <p>Tu crítica quedará pendiente de aprobación cuando la guardes.</p>
                    <button type="submit"><?= $propia ? 'Actualizar crítica' : 'Enviar crítica' ?></button>
                </form>
            <?php endif; ?>
            <h3>Opiniones aprobadas</h3>
            <?php if (!$valoraciones['criticas']): ?>
                <p>Todavía no hay críticas aprobadas.</p>
            <?php endif; ?>
            <div class="criticas-publicas">
                <?php foreach ($valoraciones['criticas'] as $critica): ?>
                    <article class="critica-publica">
                        <h4><?= escaparFicha($critica['titulo']) ?></h4>
                        <p><strong><?= (int) $critica['puntuacion'] ?>/10</strong> · <?= escaparFicha($critica['autor']) ?></p>
                        <?php if ($critica['opinion'] !== null): ?><p><?= nl2br(escaparFicha($critica['opinion'])) ?></p><?php endif; ?>
                    </article>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>
</main>
<?php require __DIR__ . '/app/vistas/pie.php'; ?>
