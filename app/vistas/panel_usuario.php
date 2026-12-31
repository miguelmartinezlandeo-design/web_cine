<?php
// >>> Panel común, con permisos y acciones comprobados antes de imprimir HTML
$idUsuario = exigirSesionPortal();
$categorias = categoriasEditoriales($conn, $idUsuario);
$responsable = esResponsablePortal($conn, $idUsuario);
$codigo = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    exigirTokenPortal($_POST['csrf'] ?? null);
    if (isset($_POST['nuevo_codigo'])) {
        if (!$responsable) {
            http_response_code(403);
            exit('No tienes permiso para gestionar invitaciones.');
        }
        $conn->begin_transaction();
        try {
            $conn->query('UPDATE codigo_invitacion SET activo=0 WHERE activo=1');
            $nuevo = bin2hex(random_bytes(4));
            $consulta = $conn->prepare('INSERT INTO codigo_invitacion(codigo,activo) VALUES (?,1)');
            $consulta->bind_param('s', $nuevo);
            $consulta->execute();
            $consulta->close();
            $conn->commit();
        } catch (Throwable $error) {
            $conn->rollback();
            throw $error;
        }
        header('Location: usuarioadmin.php', true, 303);
        exit;
    }
    $categoria = filter_var($_POST['menubar'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $accion = $_POST['Mantenimiento'] ?? '';
    if ($categoria === false || !in_array($accion, ['0','1'], true)) {
        http_response_code(400);
        exit('Selecciona una categoría y una acción válidas.');
    }
    exigirCategoriaEditorial($conn, $idUsuario, $categoria);
    $ruta = $accion === '0' ? $rutaAltaPortal : 'admin/adminmodificar/modificar.php';
    header('Location: ' . BASE_URL . $ruta . '?categoria=' . $categoria, true, 303);
    exit;
}
if ($responsable) {
    $codigo = $conn->query('SELECT codigo FROM codigo_invitacion WHERE activo=1 ORDER BY id DESC LIMIT 1')->fetch_assoc();
}
include ROOT_PATH . 'app/vistas/layout_privado_cabezera.php';
?>
<div class="admin-panel">
    <h2>Panel de usuario</h2>
    <p>Bienvenido: <?= htmlspecialchars(($_SESSION['nombre'] ?? '') . ' ' . ($_SESSION['apellido'] ?? ''), ENT_QUOTES, 'UTF-8') ?></p>
    <p><a href="<?= BASE_URL ?>catalogo.php">Ver catálogo</a></p>
    <form method="post" action="<?= BASE_URL ?>logout/logout.php">
        <input type="hidden" name="csrf" value="<?= htmlspecialchars(tokenPortal(), ENT_QUOTES, 'UTF-8') ?>">
        <button type="submit">Cerrar sesión</button>
    </form>
    <?php if ($responsable): ?>
        <p><a href="<?= BASE_URL ?>admin/obras.php">Administrar películas y series</a></p>
        <p><a href="<?= BASE_URL ?>admin/criticas.php">Moderar críticas del público</a></p>
    <?php endif; ?>
    <?php if ($categorias): ?>
        <form method="post">
            <input type="hidden" name="csrf" value="<?= tokenPortal() ?>">
            <h3>Mantenimiento</h3>
            <label><input type="radio" name="Mantenimiento" value="0" required> Agregar</label><br>
            <label><input type="radio" name="Mantenimiento" value="1"> Modificar</label><br><br>
            <select name="menubar" required>
                <option value="">Selecciona:</option>
                <?php foreach ($categorias as $categoria): ?>
                    <option value="<?= (int) $categoria['Idcategoriap'] ?>"><?= htmlspecialchars($categoria['nombre'], ENT_QUOTES, 'UTF-8') ?></option>
                <?php endforeach; ?>
            </select>
            <br><br><input type="submit" value="Continuar">
        </form>
    <?php else: ?>
        <p>No tienes categorías editoriales asignadas.</p>
    <?php endif; ?>
    <?php if ($responsable): ?>
        <div class="codigo-invite">Código invitación actual: <strong><?= htmlspecialchars($codigo['codigo'] ?? 'Sin código activo', ENT_QUOTES, 'UTF-8') ?></strong></div>
        <form method="post">
            <input type="hidden" name="csrf" value="<?= tokenPortal() ?>">
            <button name="nuevo_codigo" value="1">Generar nuevo código</button>
        </form>
    <?php endif; ?>
</div>
<?php include ROOT_PATH . 'app/vistas/layout_privado_pie.php'; ?>
