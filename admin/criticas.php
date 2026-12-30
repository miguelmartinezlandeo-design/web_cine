<?php
// >>> Panel de moderación de críticas del catálogo

require_once __DIR__ . '/../php/config.php';
iniciarSesionPortal();
require_once __DIR__ . '/../app/obras/cargar.php';
require_once __DIR__ . '/../app/criticas/cargar.php';

use App\Criticas\Aplicacion\ModerarCritica;
use App\Criticas\Infraestructura\MySqlRepositorioCriticas;
use App\Obras\Infraestructura\MySqlRepositorioGestionObras;

if (empty($_SESSION['id']) || empty($_SESSION['usuario'])) {
    header('Location: ' . BASE_URL . 'usuario/usuario.php');
    exit;
}
$idUsuario = (int) $_SESSION['id'];
$_SESSION['csrf_moderacion'] ??= bin2hex(random_bytes(32));
$criticas = [];
$aviso = '';
$mostrar = false;
$estadoFiltro = 'pendiente';
$exito = $_SESSION['mensaje_moderacion'] ?? '';
unset($_SESSION['mensaje_moderacion']);

function escaparModeracion(string $texto): string
{
    return htmlspecialchars($texto, ENT_QUOTES, 'UTF-8');
}

try {
    $gestion = new MySqlRepositorioGestionObras($conn);
    if (!$gestion->generosPermitidos($idUsuario)) {
        throw new DomainException('Necesitas el permiso Responsable para moderar críticas.');
    }
    $moderacion = new ModerarCritica(new MySqlRepositorioCriticas($conn));
    $recibido = $_GET['estado'] ?? 'pendiente';
    if (!is_string($recibido) || !in_array($recibido, ['', 'pendiente', 'aprobada', 'rechazada'], true)) {
        throw new InvalidArgumentException('Filtro de estado no válido.');
    }
    $estadoFiltro = $recibido;
    $mostrar = true;
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!is_string($_POST['csrf'] ?? null) || !hash_equals($_SESSION['csrf_moderacion'], $_POST['csrf'])) {
            throw new DomainException('La solicitud no tiene una sesión válida.');
        }
        $idCritica = is_string($_POST['id_critica'] ?? null) ? filter_var($_POST['id_critica'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 2147483647]]) : false;
        $estado = $_POST['estado'] ?? '';
        $version = $_POST['version'] ?? '';
        if ($idCritica === false || !is_string($estado) || !is_string($version)) {
            throw new InvalidArgumentException('Datos de moderación no válidos.');
        }
        $moderacion->ejecutar($idCritica, $idUsuario, $estado, $version);
        $_SESSION['mensaje_moderacion'] = 'Crítica ' . $estado . ' correctamente.';
        header('Location: ' . BASE_URL . 'admin/criticas.php?estado=' . urlencode($estadoFiltro), true, 303);
        exit;
    }
    $criticas = $moderacion->listar($idUsuario, $estadoFiltro === '' ? null : $estadoFiltro);
} catch (InvalidArgumentException $error) {
    http_response_code(400);
    $aviso = $error->getMessage();
} catch (DomainException $error) {
    http_response_code(403);
    $aviso = $error->getMessage();
} catch (OutOfBoundsException $error) {
    http_response_code(404);
    $aviso = $error->getMessage();
} catch (UnexpectedValueException $error) {
    http_response_code(409);
    $aviso = $error->getMessage();
} catch (mysqli_sql_exception $error) {
    http_response_code(503);
    error_log($error->getMessage());
    $aviso = 'No se pudo acceder a las críticas en este momento.';
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Moderar críticas | Saint Cine</title>
    <link rel="stylesheet" href="<?= BASE_URL ?>estilo/catalogo.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>estilo/admin.css?v=<?= filemtime(ROOT_PATH . 'estilo/admin.css') ?>">
</head>
<body>
<?php require ROOT_PATH . 'app/vistas/layout_privado_cabezera.php'; ?>
<main class="admin-dashboard admin-tools-dashboard" id="contenido">
    <?php $seccionActivaAdmin = 'criticas'; $mostrarHerramientasAdmin = true; include ROOT_PATH . 'app/vistas/navegacion_admin.php'; ?>
    <div class="admin-dashboard-content">
      <section class="catalogo moderacion-criticas">
    <h1>Moderar críticas del público</h1>
    <?php if ($aviso !== ''): ?><p role="alert"><?= escaparModeracion($aviso) ?></p><?php endif; ?>
    <?php if ($exito !== ''): ?><p role="status"><?= escaparModeracion($exito) ?></p><?php endif; ?>
    <?php if ($mostrar): ?>
        <!-- >>> Selección de críticas por estado -->
        <form class="catalogo-filtros" action="criticas.php" method="get">
            <div><label for="estado">Estado</label><select id="estado" name="estado">
                <?php foreach (['pendiente' => 'Pendientes', 'aprobada' => 'Aprobadas', 'rechazada' => 'Rechazadas', '' => 'Todas'] as $valor => $nombre): ?>
                    <option value="<?= $valor ?>" <?= $estadoFiltro === $valor ? 'selected' : '' ?>><?= $nombre ?></option>
                <?php endforeach; ?>
            </select></div>
            <button type="submit">Filtrar</button>
        </form>
        <?php if (!$criticas && $aviso === ''): ?><p>No hay críticas para este estado.</p><?php endif; ?>
        <!-- >>> Aprobar o rechazar el contenido que se está revisando -->
        <?php foreach ($criticas as $critica): ?>
            <article class="critica-publica critica-moderable" data-idcritica="<?= (int) $critica['id'] ?>">
                <p><a href="<?= BASE_URL ?>obra.php?id=<?= (int) $critica['id_obra'] ?>"><?= escaparModeracion($critica['obra']) ?></a></p>
                <h2><?= escaparModeracion($critica['titulo']) ?></h2>
                <p><?= escaparModeracion($critica['autor']) ?> · <?= (int) $critica['puntuacion'] ?>/10 · <?= escaparModeracion($critica['estado']) ?></p>
                <?php if ($critica['opinion'] !== null): ?><p><?= nl2br(escaparModeracion($critica['opinion'])) ?></p><?php endif; ?>
                <form method="post" action="criticas.php?estado=<?= urlencode($estadoFiltro) ?>" class="moderacion-acciones">
                    <input type="hidden" name="csrf" value="<?= escaparModeracion($_SESSION['csrf_moderacion']) ?>">
                    <input type="hidden" name="id_critica" value="<?= (int) $critica['id'] ?>">
                    <input type="hidden" name="version" value="<?= escaparModeracion($critica['version']) ?>">
                    <button name="estado" value="aprobada" <?= $critica['estado'] === 'aprobada' ? 'disabled' : '' ?>>Aprobar</button>
                    <button name="estado" value="rechazada" <?= $critica['estado'] === 'rechazada' ? 'disabled' : '' ?>>Rechazar</button>
                </form>
            </article>
        <?php endforeach; ?>
    <?php endif; ?>
      </section>
    </div>
</main>
<?php require ROOT_PATH . 'app/vistas/layout_privado_pie.php'; ?>
