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
<link rel="stylesheet" href="<?= BASE_URL ?>estilo/admin.css?v=<?= filemtime(ROOT_PATH . 'estilo/admin.css') ?>">

<!-- >>> Panel privado en dos columnas, con navegación y tareas agrupadas. -->
<main class="admin-dashboard" id="contenido">
    <?php $seccionActivaAdmin = 'resumen'; $mostrarHerramientasAdmin = $responsable; include ROOT_PATH . 'app/vistas/navegacion_admin.php'; ?>

    <div class="admin-dashboard-content">
        <header class="admin-dashboard-heading">
            <p class="admin-kicker">SAINT CINE · ÁREA PRIVADA</p>
            <h1>¿Qué quieres hacer hoy?</h1>
            <p>Accede a tus tareas editoriales y herramientas según tus permisos.</p>
        </header>

        <?php if ($categorias): ?>
            <section class="admin-card admin-card-mantenimiento" aria-labelledby="titulo-mantenimiento">
                <div class="admin-card-heading">
                    <p class="admin-kicker">EDICIÓN</p>
                    <h3 id="titulo-mantenimiento">Mantenimiento editorial</h3>
                    <p>Elige una acción y una de tus categorías asignadas.</p>
                </div>
                <form method="post" class="admin-mantenimiento-form">
                    <input type="hidden" name="csrf" value="<?= htmlspecialchars(tokenPortal(), ENT_QUOTES, 'UTF-8') ?>">
                    <fieldset class="admin-opciones">
                        <legend>Acción</legend>
                        <label class="admin-opcion">
                            <input type="radio" name="Mantenimiento" value="0" required>
                            <span><strong>Crear publicación</strong><small>Redacta una noticia o artículo nuevo.</small></span>
                        </label>
                        <label class="admin-opcion">
                            <input type="radio" name="Mantenimiento" value="1">
                            <span><strong>Modificar publicación</strong><small>Abre una publicación que puedas editar.</small></span>
                        </label>
                    </fieldset>
                    <label class="admin-campo" for="categoria-editorial">Categoría</label>
                    <select id="categoria-editorial" name="menubar" required>
                        <option value="">Selecciona una categoría</option>
                        <?php foreach ($categorias as $categoria): ?>
                            <option value="<?= (int) $categoria['Idcategoriap'] ?>"><?= htmlspecialchars($categoria['nombre'], ENT_QUOTES, 'UTF-8') ?></option>
                        <?php endforeach; ?>
                    </select>
                    <button class="admin-boton-principal" type="submit">Continuar</button>
                </form>
            </section>
        <?php else: ?>
            <section class="admin-card admin-empty-state" aria-labelledby="titulo-sin-categorias">
                <p class="admin-kicker">EDICIÓN</p>
                <h3 id="titulo-sin-categorias">No tienes categorías editoriales asignadas</h3>
                <p>Cuando tengas una categoría asignada, aparecerá aquí la opción para crear o modificar publicaciones.</p>
            </section>
        <?php endif; ?>

        <?php if ($responsable): ?>
            <section class="admin-tool-grid" aria-label="Herramientas de administración">
                <article class="admin-card admin-tool-card">
                    <p class="admin-kicker">CATÁLOGO</p>
                    <h3>Películas y series</h3>
                    <p>Administra obras, géneros, pósteres y relaciones con publicaciones.</p>
                    <a class="admin-card-link" href="<?= BASE_URL ?>admin/obras.php">Abrir catálogo administrativo</a>
                </article>
                <article class="admin-card admin-tool-card">
                    <p class="admin-kicker">COMUNIDAD</p>
                    <h3>Críticas del público</h3>
                    <p>Revisa las críticas y decide cuáles aparecen en las fichas públicas.</p>
                    <a class="admin-card-link" href="<?= BASE_URL ?>admin/criticas.php">Abrir moderación</a>
                </article>
            </section>

            <section class="admin-card admin-invite-card" aria-labelledby="titulo-invitacion">
                <div>
                    <p class="admin-kicker">ACCESO</p>
                    <h3 id="titulo-invitacion">Invitaciones</h3>
                    <p>Código activo: <strong><?= htmlspecialchars($codigo['codigo'] ?? 'Sin código activo', ENT_QUOTES, 'UTF-8') ?></strong></p>
                </div>
                <form method="post">
                    <input type="hidden" name="csrf" value="<?= htmlspecialchars(tokenPortal(), ENT_QUOTES, 'UTF-8') ?>">
                    <button class="admin-boton-secundario" name="nuevo_codigo" value="1">Generar nuevo código</button>
                </form>
            </section>
        <?php endif; ?>
    </div>
</main>
<?php include ROOT_PATH . 'app/vistas/layout_privado_pie.php'; ?>
