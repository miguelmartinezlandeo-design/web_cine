<?php
// >>> Entrada pública del catálogo y validación de los filtros
require_once __DIR__ . '/php/config.php';
require_once __DIR__ . '/app/obras/cargar.php';
require_once __DIR__ . '/app/vistas/medios_obra.php';

use App\Obras\Aplicacion\ListarGeneros;
use App\Obras\Aplicacion\ConsultarDatosCatalogo;
use App\Obras\Aplicacion\ListarObras;
use App\Obras\Dominio\TipoObra;
use App\Obras\Infraestructura\MySqlRepositorioObras;

$tipo = null;
$idGenero = null;
$obras = [];
$datosCatalogo = [];
$generos = [];
$aviso = '';

function escaparCatalogo(string $texto): string
{
    return htmlspecialchars($texto, ENT_QUOTES, 'UTF-8');
}

try {
    $repositorio = new MySqlRepositorioObras($conn);
    $generos = (new ListarGeneros($repositorio))->ejecutar();
    $tipoRecibido = $_GET['tipo'] ?? '';
    $generoRecibido = $_GET['genero'] ?? '';

    if (!is_string($tipoRecibido) || ($tipoRecibido !== '' && !TipoObra::esValido($tipoRecibido))) {
        throw new InvalidArgumentException('Selecciona un tipo de obra válido.');
    }
    $tipo = $tipoRecibido === '' ? null : $tipoRecibido;

    if ($generoRecibido !== '') {
        $idGenero = is_string($generoRecibido)
            ? filter_var($generoRecibido, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])
            : false;
        if ($idGenero === false || !in_array($idGenero, array_column($generos, 'id'), true)) {
            $idGenero = null;
            throw new InvalidArgumentException('Selecciona un género disponible.');
        }
    }

    $obras = (new ListarObras($repositorio))->ejecutar($tipo, $idGenero);
    $datosCatalogo = (new ConsultarDatosCatalogo($repositorio))->ejecutar($obras);
} catch (InvalidArgumentException $error) {
    http_response_code(400);
    $aviso = $error->getMessage();
} catch (mysqli_sql_exception $error) {
    http_response_code(503);
    error_log($error->getMessage());
    $aviso = 'El catálogo no está disponible en este momento.';
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Catálogo | Saint Cine</title>
    <link rel="stylesheet" href="<?= BASE_URL ?>estilo/catalogo.css">
<!-- >>> Capa visual común de las páginas públicas -->
<link rel="stylesheet" href="<?= BASE_URL ?>estilo/saintcine-public.css?v=<?= filemtime(ROOT_PATH . 'estilo/saintcine-public.css') ?>">
</head>
<body class="saintcine-public pagina-catalogo">
<!-- >>> Acceso directo al contenido principal -->
<a class="saltar-al-contenido" href="#contenido">Saltar al contenido</a>
<?php require __DIR__ . '/app/vistas/cabecera.php'; ?>
<main class="catalogo" id="contenido">
    <h1>Catálogo de películas y series</h1>

    <!-- >>> Filtros combinables que se conservan en la URL -->
    <form class="catalogo-filtros" action="catalogo.php" method="get">
        <div>
            <label for="tipo">Tipo de contenido</label>
            <select id="tipo" name="tipo">
                <option value="" <?= $tipo === null ? 'selected' : '' ?>>Todas</option>
                <option value="pelicula" <?= $tipo === 'pelicula' ? 'selected' : '' ?>>Películas</option>
                <option value="serie" <?= $tipo === 'serie' ? 'selected' : '' ?>>Series</option>
            </select>
        </div>
        <div>
            <label for="genero">Género</label>
            <select id="genero" name="genero">
                <option value="" <?= $idGenero === null ? 'selected' : '' ?>>Todos</option>
                <?php foreach ($generos as $genero): ?>
                    <option value="<?= $genero['id'] ?>" <?= $idGenero === $genero['id'] ? 'selected' : '' ?>>
                        <?= escaparCatalogo($genero['nombre']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <button type="submit">Filtrar</button>
        <a href="catalogo.php">Limpiar filtros</a>
    </form>

    <!-- >>> Resultados del caso de uso ListarObras -->
    <?php if ($aviso !== ''): ?>
        <p role="alert" class="catalogo-aviso"><?= escaparCatalogo($aviso) ?></p>
    <?php else: ?>
        <p class="catalogo-total" aria-live="polite"><?= count($obras) ?> <?= count($obras) === 1 ? 'obra encontrada' : 'obras encontradas' ?></p>
        <?php if (!$obras): ?>
            <p class="catalogo-aviso">No hay obras para los filtros seleccionados.</p>
        <?php endif; ?>
        <div class="catalogo-lista">
            <?php foreach ($obras as $obra): ?>
                <article class="catalogo-obra" data-idobra="<?= $obra->id ?>" data-tipo="<?= escaparCatalogo($obra->tipo) ?>">
                    <?php // >>> Usar la misma ruta de póster que la ficha individual.
                    $poster = urlMedioObra($obra->poster); ?>
                    <?php if ($poster !== null): ?>
                        <img src="<?= escaparCatalogo($poster) ?>" alt="Póster de <?= escaparCatalogo($obra->titulo) ?>" loading="lazy">
                    <?php else: ?>
                        <div class="catalogo-sin-poster">Sin póster</div>
                    <?php endif; ?>
                    <div class="catalogo-datos">
                        <p class="catalogo-tipo"><?= $obra->tipo === TipoObra::SERIE ? 'Serie' : 'Película' ?><?php if ($obra->fechaEstreno): ?> · <?= escaparCatalogo(substr($obra->fechaEstreno, 0, 4)) ?><?php endif; ?></p>
                        <!-- >>> Abrir la ficha individual de la obra -->
                        <h2><a href="obra.php?id=<?= $obra->id ?>"><?= escaparCatalogo($obra->titulo) ?></a></h2>
                        <!-- >>> Géneros y puntuación pública de la obra -->
                        <?php $datos = $datosCatalogo[$obra->id]; ?>
                        <p class="catalogo-generos"><?= $datos['generos'] ? escaparCatalogo(implode(' · ', $datos['generos'])) : 'Sin géneros' ?></p>
                        <p class="catalogo-valoracion"><?php if ($datos['promedio'] !== null): ?>
                            <strong><?= number_format($datos['promedio'], 1, ',', '') ?>/10</strong>
                            <span>(<?= $datos['total'] ?> <?= $datos['total'] === 1 ? 'valoración' : 'valoraciones' ?>)</span>
                        <?php else: ?>Sin valoraciones<?php endif; ?></p>
                        <p><?= escaparCatalogo($obra->sinopsis) ?></p>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</main>
<?php require __DIR__ . '/app/vistas/pie.php'; ?>
