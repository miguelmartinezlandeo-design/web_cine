<?php
// >>> Entrada administrativa para altas y edición del catálogo

require_once __DIR__ . '/../php/config.php';
iniciarSesionPortal();
require_once __DIR__ . '/../app/obras/cargar.php';
require_once __DIR__ . '/../app/vistas/medios_obra.php';

use App\Obras\Aplicacion\ConsultarObra;
use App\Obras\Aplicacion\GuardarObra;
use App\Obras\Dominio\Obra;
use App\Obras\Infraestructura\MySqlRepositorioObras;
use App\Obras\Infraestructura\MySqlRepositorioGestionObras;

if (empty($_SESSION['id']) || empty($_SESSION['usuario'])) {
    header('Location: ' . BASE_URL . 'usuario/usuario.php');
    exit;
}
$idUsuario = (int) $_SESSION['id'];
$_SESSION['csrf_obras'] ??= bin2hex(random_bytes(32));
$csrf = $_SESSION['csrf_obras'];
$aviso = '';
$exito = $_SESSION['mensaje_obras'] ?? '';
unset($_SESSION['mensaje_obras']);
$mostrarFormulario = false;
$editables = [];
$generos = [];
$publicaciones = [];
$generosElegidos = [];
$publicacionesElegidas = [];
$id = 0;
$datos = array_fill_keys(['titulo','tipo','sinopsis','fecha','director','duracion','temporadas','poster','trailer'], '');
$datos['tipo'] = 'pelicula';

function escaparAdminObras(string $valor): string
{
    return htmlspecialchars($valor, ENT_QUOTES, 'UTF-8');
}

// >>> Validar valores HTTP antes de construir el modelo de dominio
function enteroObra($valor, int $minimo): int
{
    $entero = is_string($valor) ? filter_var($valor, FILTER_VALIDATE_INT, ['options' => ['min_range' => $minimo, 'max_range' => 2147483647]]) : false;
    if ($entero === false) {
        throw new InvalidArgumentException('Introduce un número válido.');
    }
    return $entero;
}

function idsSeleccionados($valores): array
{
    if (!is_array($valores)) {
        throw new InvalidArgumentException('La selección no es válida.');
    }
    return array_map(fn($valor) => enteroObra($valor, 1), $valores);
}

try {
    $gestion = new MySqlRepositorioGestionObras($conn);
    $generos = $gestion->generosPermitidos($idUsuario);
    if (!$generos) {
        throw new DomainException('Necesitas el permiso Responsable para administrar el catálogo.');
    }
    $editables = $gestion->listarEditables($idUsuario);
    $publicaciones = $gestion->publicacionesDisponibles();
    $esPost = $_SERVER['REQUEST_METHOD'] === 'POST';
    $id = enteroObra($esPost ? ($_POST['id'] ?? '') : ($_GET['id'] ?? '0'), 0);

    if ($id > 0) {
        $ficha = (new ConsultarObra(new MySqlRepositorioObras($conn)))->ejecutar($id);
        if (!$ficha) {
            throw new OutOfBoundsException('La obra no existe.');
        }
        if (!in_array($id, array_map('intval', array_column($editables, 'id')), true)) {
            throw new DomainException('No tienes permiso para editar esta obra.');
        }
        $obra = $ficha['obra'];
        $datos = [
            'titulo' => $obra->titulo, 'tipo' => $obra->tipo, 'sinopsis' => $obra->sinopsis,
            'fecha' => $obra->fechaEstreno ?? '', 'director' => $obra->director ?? '',
            'duracion' => (string) ($obra->duracion ?? ''), 'temporadas' => (string) ($obra->temporadas ?? ''),
            'poster' => $obra->poster ?? '', 'trailer' => $obra->trailer ?? '',
        ];
        $generosElegidos = array_column($ficha['generos'], 'id');
        $publicacionesElegidas = array_column($ficha['publicaciones'], 'id');
    }
    $mostrarFormulario = true;

    if ($esPost) {
        // >>> Proteger la escritura de solicitudes externas a la sesión
        if (!is_string($_POST['csrf'] ?? null) || !hash_equals($csrf, $_POST['csrf'])) {
            throw new DomainException('La solicitud no tiene una sesión válida. Vuelve a abrir el formulario.');
        }
        foreach ($datos as $campo => $valor) {
            $recibido = $_POST[$campo] ?? '';
            if (!is_string($recibido)) {
                throw new InvalidArgumentException('Datos del formulario no válidos.');
            }
            $datos[$campo] = trim($recibido);
        }
        $generosElegidos = idsSeleccionados($_POST['generos'] ?? []);
        $publicacionesElegidas = idsSeleccionados($_POST['publicaciones'] ?? []);
        if ($datos['poster'] !== '' && urlMedioObra($datos['poster']) === null) {
            throw new InvalidArgumentException('Introduce una ruta de póster válida.');
        }
        if ($datos['trailer'] !== '' && prepararTrailerObra($datos['trailer']) === null) {
            throw new InvalidArgumentException('Introduce un enlace de YouTube o un vídeo MP4, WebM u OGG válido.');
        }
        $obra = new Obra(
            $id, $datos['titulo'], $datos['tipo'], $datos['sinopsis'],
            $datos['fecha'] ?: null, $datos['director'] === '' ? null : $datos['director'],
            $datos['duracion'] === '' ? null : enteroObra($datos['duracion'], 1),
            $datos['temporadas'] === '' ? null : enteroObra($datos['temporadas'], 1),
            $datos['poster'] === '' ? null : $datos['poster'], $datos['trailer'] === '' ? null : $datos['trailer']
        );
        $idGuardado = (new GuardarObra($gestion))->ejecutar($obra, $generosElegidos, $publicacionesElegidas, $idUsuario);
        $_SESSION['mensaje_obras'] = $id === 0 ? 'Obra creada correctamente.' : 'Obra actualizada correctamente.';
        header('Location: ' . BASE_URL . 'admin/obras.php?id=' . $idGuardado, true, 303);
        exit;
    }
} catch (InvalidArgumentException $error) {
    http_response_code(400);
    $aviso = $error->getMessage();
} catch (DomainException $error) {
    http_response_code(403);
    $aviso = $error->getMessage();
} catch (OutOfBoundsException $error) {
    http_response_code(404);
    $aviso = $error->getMessage();
} catch (mysqli_sql_exception $error) {
    if ($error->getCode() === 1452) {
        http_response_code(400);
        $aviso = 'Alguna publicación o género seleccionado ya no existe.';
    } else {
        http_response_code(503);
        error_log($error->getMessage());
        $aviso = 'No se pudo acceder al catálogo en este momento.';
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Administrar catálogo | Saint Cine</title>
    <link rel="stylesheet" href="<?= BASE_URL ?>estilo/catalogo.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>estilo/admin.css?v=<?= filemtime(ROOT_PATH . 'estilo/admin.css') ?>">
</head>
<body>
<?php require ROOT_PATH . 'app/vistas/layout_privado_cabezera.php'; ?>
<main class="admin-dashboard admin-tools-dashboard" id="contenido">
    <?php $seccionActivaAdmin = 'obras'; $mostrarHerramientasAdmin = true; include ROOT_PATH . 'app/vistas/navegacion_admin.php'; ?>
    <div class="admin-dashboard-content">
      <section class="catalogo admin-obras">
    <h1>Administrar películas y series</h1>
    <?php if ($aviso !== ''): ?><p role="alert" class="catalogo-aviso"><?= escaparAdminObras($aviso) ?></p><?php endif; ?>
    <?php if ($exito !== ''): ?><p role="status" class="catalogo-aviso"><?= escaparAdminObras($exito) ?></p><?php endif; ?>
    <?php if ($generos): ?>
        <!-- >>> Seleccionar una obra existente o crear otra -->
        <form method="get" class="catalogo-filtros" action="obras.php">
            <div><label for="seleccionar-obra">Obra</label>
                <select id="seleccionar-obra" name="id">
                    <option value="0">Nueva obra</option>
                    <?php foreach ($editables as $editable): ?>
                        <option value="<?= (int) $editable['id'] ?>" <?= (int) $editable['id'] === $id ? 'selected' : '' ?>><?= escaparAdminObras($editable['titulo']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button type="submit">Abrir</button>
            <a href="obras.php">Nueva obra</a>
        </form>
    <?php endif; ?>
    <?php if ($mostrarFormulario): ?>
        <!-- >>> Formulario compartido de alta y edición -->
        <h2><?= $id > 0 ? 'Editar obra' : 'Crear obra' ?></h2>
        <?php if ($id > 0): ?><p><a href="<?= BASE_URL ?>obra.php?id=<?= $id ?>">Ver ficha pública</a></p><?php endif; ?>
        <form method="post" action="obras.php" class="admin-obra-form">
            <input type="hidden" name="id" value="<?= $id ?>">
            <input type="hidden" name="csrf" value="<?= escaparAdminObras($csrf) ?>">
            <label for="titulo">Título</label><input id="titulo" name="titulo" maxlength="200" required value="<?= escaparAdminObras($datos['titulo']) ?>">
            <label for="tipo">Tipo de contenido</label><select id="tipo" name="tipo" required>
                <option value="pelicula" <?= $datos['tipo'] === 'pelicula' ? 'selected' : '' ?>>Película</option>
                <option value="serie" <?= $datos['tipo'] === 'serie' ? 'selected' : '' ?>>Serie</option>
            </select>
            <label for="sinopsis">Sinopsis</label><textarea id="sinopsis" name="sinopsis" rows="4" required><?= escaparAdminObras($datos['sinopsis']) ?></textarea>
            <label for="fecha">Fecha de estreno</label><input id="fecha" name="fecha" type="date" value="<?= escaparAdminObras($datos['fecha']) ?>">
            <label for="director">Dirección</label><input id="director" name="director" maxlength="150" value="<?= escaparAdminObras($datos['director']) ?>">
            <label for="duracion">Duración en minutos (por episodio si es serie)</label><input id="duracion" name="duracion" type="number" min="1" value="<?= escaparAdminObras($datos['duracion']) ?>">
            <label for="temporadas">Temporadas (solo series)</label><input id="temporadas" name="temporadas" type="number" min="1" value="<?= escaparAdminObras($datos['temporadas']) ?>">
            <label for="poster">Póster (URL o ruta dentro de imagen/)</label><input id="poster" name="poster" maxlength="500" value="<?= escaparAdminObras($datos['poster']) ?>">
            <label for="trailer">Tráiler (YouTube o ruta/URL de vídeo)</label><input id="trailer" name="trailer" maxlength="500" value="<?= escaparAdminObras($datos['trailer']) ?>">
            <fieldset><legend>Géneros de la obra</legend>
                <?php foreach ($generos as $genero): $valor = (int) $genero['id']; ?>
                    <label class="admin-obra-opcion"><input type="checkbox" name="generos[]" value="<?= $valor ?>" <?= in_array($valor, $generosElegidos, true) ? 'checked' : '' ?>> <?= escaparAdminObras($genero['nombre']) ?></label>
                <?php endforeach; ?>
            </fieldset>
            <fieldset><legend>Publicaciones relacionadas</legend>
                <div class="admin-obra-publicaciones">
                    <?php foreach ($publicaciones as $publicacion): $valor = (int) $publicacion['id']; ?>
                        <label class="admin-obra-opcion"><input type="checkbox" name="publicaciones[]" value="<?= $valor ?>" <?= in_array($valor, $publicacionesElegidas, true) ? 'checked' : '' ?>> <?= escaparAdminObras($publicacion['titulo']) ?></label>
                    <?php endforeach; ?>
                </div>
            </fieldset>
            <button type="submit"><?= $id > 0 ? 'Guardar cambios' : 'Crear obra' ?></button>
        </form>
    <?php endif; ?>
      </section>
    </div>
</main>
<script>
// >>> Las temporadas solo se aplican al seleccionar serie
const tipoObra = document.getElementById('tipo');
const temporadasObra = document.getElementById('temporadas');
if (tipoObra && temporadasObra) {
    function actualizarTemporadas() {
        temporadasObra.disabled = tipoObra.value !== 'serie';
        if (temporadasObra.disabled) temporadasObra.value = '';
    }
    tipoObra.addEventListener('change', actualizarTemporadas);
    actualizarTemporadas();
}
</script>
<?php require ROOT_PATH . 'app/vistas/layout_privado_pie.php'; ?>
