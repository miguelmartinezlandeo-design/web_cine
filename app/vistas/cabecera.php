<div class="wrapper">
<header class="cabecera-app">
<link rel="stylesheet" href="<?= BASE_URL ?>estilo/estilo1.css?v=<?= filemtime(ROOT_PATH.'estilo/estilo1.css') ?>">
<link rel="stylesheet" href="<?= BASE_URL ?>estilo/botonvuelta.css?v=<?= filemtime(ROOT_PATH.'estilo/botonvuelta.css') ?>">
<link rel="stylesheet" href="<?= BASE_URL ?>estilo/marco-compartido.css?v=<?= filemtime(ROOT_PATH.'estilo/marco-compartido.css') ?>">

                    <!-- >>> Marca y navegación compartidas de Saint Cine -->
                    <button type="button" class="hamburger" id="hamburger" aria-label="Abrir menú de navegación" aria-controls="menuMovil" aria-expanded="false">☰</button>

                    <div class="logo-app">
                    <a class="marca-saintcine" href="<?= BASE_URL ?>index.php" aria-label="Saint Cine, inicio">SAINT <span>CINE</span></a>
                    </div>

                    <?php
                    $archivoActual = basename($_SERVER['PHP_SELF']);
                    $tipoActual = is_string($_GET['tipo'] ?? null) ? $_GET['tipo'] : '';
                    $categoriaActual = is_string($_GET['menubar'] ?? null) ? $_GET['menubar'] : '';
                    ?>

                    <?php if($archivoActual == 'modificar.php' || $archivoActual == 'grabar.php' || $archivoActual == 'subnoticiagregar.php'): ?>

                    <div class="acciones-app-derecha">

                    <form method="post" action="<?= BASE_URL ?>logout/logout.php">
                    <input type="hidden" name="csrf" value="<?= htmlspecialchars(tokenPortal(), ENT_QUOTES, 'UTF-8') ?>">
                    <button type="submit" class="btn-logout" style="border:0;cursor:pointer;"
                    onclick="return confirm('¿Cerrar sesión?')">🚪 Salir</button>
                    </form>

                    </div>

                    <?php endif; ?>

                    <nav class="menu-movil" id="menuMovil" aria-label="Navegación principal">

                    <a href="<?= BASE_URL ?>index.php" <?= $archivoActual === 'index.php' && $categoriaActual === '' ? 'aria-current="page"' : '' ?>>Inicio</a>
                    <a href="<?= BASE_URL ?>catalogo.php?tipo=pelicula" <?= $archivoActual === 'catalogo.php' && $tipoActual === 'pelicula' ? 'aria-current="page"' : '' ?>>Películas</a>
                    <a href="<?= BASE_URL ?>catalogo.php?tipo=serie" <?= $archivoActual === 'catalogo.php' && $tipoActual === 'serie' ? 'aria-current="page"' : '' ?>>Series</a>
                    <a href="<?= BASE_URL ?>catalogo.php" <?= $archivoActual === 'catalogo.php' && $tipoActual === '' ? 'aria-current="page"' : '' ?>>Catálogo</a>
                    <a href="<?= BASE_URL ?>usuario/usuario.php" <?= in_array($archivoActual, ['usuario.php', 'usuarioadmin.php', 'registro.php'], true) ? 'aria-current="page"' : '' ?>>Cuenta</a>
                    <?php if(isset($query_menu)): ?>
                    <?php while ($cat = mysqli_fetch_assoc($query_menu)): ?>

                    <a class="enlace-categoria" href="<?= BASE_URL ?>index.php?menubar=<?= (int) $cat['Idcategoriap'] ?>" <?= $categoriaActual === (string) $cat['Idcategoriap'] ? 'aria-current="page"' : '' ?>>
                    <?= htmlspecialchars($cat['nombre'], ENT_QUOTES, 'UTF-8') ?>
                    </a>

                    <?php endwhile; ?>
                    <?php endif; ?>

                    <?php if($archivoActual == 'modificar.php' || $archivoActual == 'grabar.php' || $archivoActual == 'subnoticiagregar.php'): ?>

                    <form method="post" action="<?= BASE_URL ?>logout/logout.php">
                    <input type="hidden" name="csrf" value="<?= htmlspecialchars(tokenPortal(), ENT_QUOTES, 'UTF-8') ?>">
                    <button type="submit" class="link-salir" style="border:0;background:transparent;text-align:left;width:100%;cursor:pointer;"
                    onclick="return confirm('¿Cerrar sesión?')">🚪 Salir</button>
                    </form>

                    <?php endif; ?>

                    </nav>
</header>

<script>
                            document.addEventListener("DOMContentLoaded", function(){

                    const hamburger = document.getElementById("hamburger");
                    const menuMovil = document.getElementById("menuMovil");

                    if(hamburger && menuMovil){

                    // >>> Mantener el estado accesible sincronizado con el menú.
                    function cambiarMenu(abierto){
                    menuMovil.classList.toggle("activo", abierto);
                    hamburger.setAttribute("aria-expanded", String(abierto));
                    hamburger.setAttribute("aria-label", abierto ? "Cerrar menú de navegación" : "Abrir menú de navegación");
                    hamburger.textContent = abierto ? "×" : "☰";
                    if(!abierto){
                    hamburger.focus();
                    }
                    }

                    hamburger.addEventListener("click", function(){
                    cambiarMenu(!menuMovil.classList.contains("activo"));
                    });

                    document.addEventListener("click", function(e){
                    if(!menuMovil.contains(e.target) && !hamburger.contains(e.target)){
                    cambiarMenu(false);
                    }
                    });

                    document.addEventListener("keydown", function(e){
                    if(e.key === "Escape" && menuMovil.classList.contains("activo")){
                    cambiarMenu(false);
                    hamburger.focus();
                    }
                    });

                    }

                    });
</script>
