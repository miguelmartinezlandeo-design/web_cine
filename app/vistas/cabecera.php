<div class="wrapper">
<header class="cabecera-app">
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="stylesheet" href="<?= BASE_URL ?>estilo/estilo1.css?v=<?= filemtime(ROOT_PATH.'estilo/estilo1.css') ?>">
<link rel="stylesheet" href="<?= BASE_URL ?>estilo/botonvuelta.css?v=<?= filemtime(ROOT_PATH.'estilo/botonvuelta.css') ?>">
<link rel="stylesheet" href="<?= BASE_URL ?>estilo/marco-compartido.css?v=<?= filemtime(ROOT_PATH.'estilo/marco-compartido.css') ?>">

                    <!-- >>> Marca y navegación compartidas de Saint Cine -->
                    <button type="button" class="hamburger" id="hamburger" aria-label="Abrir menú de navegación" aria-controls="menuMovil" aria-expanded="false">☰</button>

                    <div class="logo-app">
                    <a class="marca-saintcine" href="<?= BASE_URL ?>index.php" aria-label="Saint Cine, inicio">SAINT <span>CINE</span></a>
                    </div>

                    <!-- acciones derecha -->
                    <div class="acciones-app">

                    <?php
                    $archivoActual = basename($_SERVER['PHP_SELF']);
                    if($archivoActual !== 'index.php'):
                    ?>

                    <a href="<?= BASE_URL ?>index.php" class="btn-ver-sitio" title="Volver a la página principal">
                    Inicio
                    </a>

                    <?php
                    endif;
                    ?>

                    </div>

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

                    <a href="<?= BASE_URL ?>index.php">Inicio</a>
                    <a href="<?= BASE_URL ?>catalogo.php?tipo=pelicula">Películas</a>
                    <a href="<?= BASE_URL ?>catalogo.php?tipo=serie">Series</a>
                    <a href="<?= BASE_URL ?>catalogo.php">Catálogo</a>
                    <a href="<?= BASE_URL ?>usuario/usuario.php">Cuenta</a>
                    <?php if(isset($query_menu)): ?>
                    <?php while ($cat = mysqli_fetch_assoc($query_menu)): ?>

                    <a class="enlace-categoria" href="<?= BASE_URL ?>index.php?menubar=<?= (int) $cat['Idcategoriap'] ?>">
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
