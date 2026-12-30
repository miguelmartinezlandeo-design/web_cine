<?php
// >>> Navegación lateral compartida del área privada y sus herramientas.
$seccionActivaAdmin = $seccionActivaAdmin ?? 'resumen';
$mostrarHerramientasAdmin = $mostrarHerramientasAdmin ?? false;
?>
<aside class="admin-sidebar" aria-label="Navegación de la cuenta">
    <div class="admin-sidebar-identidad">
        <p class="admin-kicker"><?= $seccionActivaAdmin === 'resumen' ? 'CUENTA' : 'ADMINISTRACIÓN' ?></p>
        <h2><?= $seccionActivaAdmin === 'resumen' ? 'Panel de usuario' : 'Saint Cine' ?></h2>
        <p><?= htmlspecialchars(trim(($_SESSION['nombre'] ?? '') . ' ' . ($_SESSION['apellido'] ?? '')), ENT_QUOTES, 'UTF-8') ?></p>
    </div>

    <nav class="admin-sidebar-nav" aria-label="Secciones privadas">
        <a href="<?= BASE_URL ?>usuario/usuarioadmin.php" <?= $seccionActivaAdmin === 'resumen' ? 'aria-current="page"' : '' ?>>Resumen</a>
        <a href="<?= BASE_URL ?>catalogo.php">Ver catálogo</a>
        <?php if ($mostrarHerramientasAdmin): ?>
            <a href="<?= BASE_URL ?>admin/obras.php" <?= $seccionActivaAdmin === 'obras' ? 'aria-current="page"' : '' ?>>Administrar películas y series</a>
            <a href="<?= BASE_URL ?>admin/criticas.php" <?= $seccionActivaAdmin === 'criticas' ? 'aria-current="page"' : '' ?>>Moderar críticas</a>
        <?php endif; ?>
    </nav>

    <form class="admin-sidebar-logout" method="post" action="<?= BASE_URL ?>logout/logout.php">
        <input type="hidden" name="csrf" value="<?= htmlspecialchars(tokenPortal(), ENT_QUOTES, 'UTF-8') ?>">
        <button type="submit">Cerrar sesión</button>
    </form>
</aside>
