<?php
require_once 'php/config.php';
require_once ROOT_PATH . 'php/entrada_salida.php';
require_once ROOT_PATH . 'app/vistas/medios_obra.php';

// >>> Validar la navegación antes de usarla en consultas o enlaces.
$filtros = filtrosPortadaPortal($_GET);
if ($filtros === null) {
    http_response_code(400);
    exit('Filtros de portada no válidos.');
}
$numero = $filtros['sigue'];
$menubar = $filtros['menubar'];

$query_menu = mysqli_query($conn, 'SELECT * FROM Categoriaprincipal');

?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="color-scheme" content="light">
<meta name="description" content="Portal de Noticias: las ultimas PELICULAS, Terror, Comedia y Ficcion en un solo lugar.">
<title>Portal de Noticias</title>
<link rel="stylesheet" href="<?= BASE_URL ?>estilo/index-modern.css?v=<?= filemtime(ROOT_PATH.'estilo/index-modern.css') ?>">
<?php
// Detección de móviles

/* ===============================
   CONSULTAS (NO TOCADAS)
================================= */
if ($menubar === 0) {

    $offset = ($numero === 2) ? 7 : 0;

    $phpnoticia  = "SELECT * FROM Noticias ORDER BY Fecha DESC, Idnoticia DESC LIMIT 7 OFFSET $offset";
    $nuevo_offset = $offset + 7;
    $phpnoticia1 = "SELECT * FROM Noticias ORDER BY Fecha DESC, Idnoticia DESC LIMIT 6 OFFSET $nuevo_offset";

} else {

    $menubar_clean = (int) $menubar;

    $base_query = "SELECT n.* FROM Noticias n 
                   JOIN Visualizacion v ON n.Idcategoria = v.Idcategoria
                   JOIN Categorias c ON v.Idcategoria1 = c.Idcategoria
                   JOIN Categoriaprincipal cp ON c.Idcategoriap = cp.Idcategoriap
                   WHERE cp.Idcategoriap = $menubar_clean
                   ORDER BY n.Idnoticia DESC";

    $offset = ($numero === 2) ? 7 : 0;
    $nuevo_offset = $offset + 7;
    $phpnoticia  = $base_query . " LIMIT 7 OFFSET $offset";
    $phpnoticia1 = $base_query . " LIMIT 6 OFFSET $nuevo_offset";
}

$result = mysqli_query($conn, $phpnoticia);
$noticiasDestacadasFilas = $result ? mysqli_fetch_all($result, MYSQLI_ASSOC) : [];
$resultadoArchivo = mysqli_query($conn, $phpnoticia1);
$noticiasArchivo = $resultadoArchivo ? mysqli_fetch_all($resultadoArchivo, MYSQLI_ASSOC) : [];

// >>> Cargar la foto principal de todas las tarjetas en una sola consulta.
$idsNoticiasPortada = array_values(array_unique(array_map(
    static fn(array $noticia): int => (int) $noticia['Idnoticia'],
    array_merge($noticiasDestacadasFilas, $noticiasArchivo)
)));
$fotosPrincipales = [];
if ($idsNoticiasPortada) {
    $idsSql = implode(',', $idsNoticiasPortada);
    $consultaFotos = mysqli_query($conn, "SELECT Idnoticia, Foton FROM FotosP
        WHERE Idnoticia IN ($idsSql) ORDER BY Idnoticia, IdFoto");
    if ($consultaFotos) {
        while ($foto = mysqli_fetch_assoc($consultaFotos)) {
            $idNoticia = (int) $foto['Idnoticia'];
            if (!array_key_exists($idNoticia, $fotosPrincipales)) {
                $fotosPrincipales[$idNoticia] = $foto['Foton'];
            }
        }
    }
}
?>
<!-- >>> Capa visual común de las páginas públicas -->
<link rel="stylesheet" href="<?= BASE_URL ?>estilo/saintcine-public.css?v=<?= filemtime(ROOT_PATH . 'estilo/saintcine-public.css') ?>">
</head>
<body class="portada saintcine-public">

<a class="saltar-al-contenido" href="#contenido">Saltar al contenido</a>

<?php require_once 'app/vistas/cabecera.php'; ?>

<main id="contenido" class="area-noticias-moderna">

    <div class="navbar-filtros" role="group" aria-label="Filtros de noticias y paginación">

        <!-- >>> Filtros de portada; Cuenta y Catálogo están en la cabecera común. -->
        <nav class="nav-filtros filtro-botones" aria-label="Filtrar noticias por categoria">

            <a href="index.php"
            class="<?= $menubar === 0 ? 'activo' : '' ?>"
            <?= $menubar === 0 ? 'aria-current="page"' : '' ?>>
            Todas
            </a>

            <?php
            if ($query_menu) mysqli_data_seek($query_menu, 0);
            if($query_menu && mysqli_num_rows($query_menu) > 0){
                while ($valores = mysqli_fetch_assoc($query_menu)) {

                    $idCategoria = (int) $valores['Idcategoriap'];
                    $activo = $menubar === $idCategoria ? "activo" : "";

                    echo "<a href='index.php?menubar=".$idCategoria."' class='$activo'"
                        . ($activo ? ' aria-current="page"' : '') . ">"
                        . escaparPortal($valores['nombre'])
                        . "</a>";
                }
            }
            ?>

        </nav>

        <!-- 3. DERECHA: Paginacion -->

        <div class="nav-paginacion">

            <?php if ($numero === 2): ?>
                <a href="index.php?sigue=&amp;menubar=<?= $menubar ?>" class="btn-paginacion">
                    <span aria-hidden="true">&larr;</span> Anterior
                </a>
            <?php else: ?>
               <a href="index.php?sigue=2&amp;menubar=<?= $menubar ?>" class="btn-paginacion">
                    Siguiente <span aria-hidden="true">&rarr;</span>
                </a>
            <?php endif; ?>

        </div>

    </div>

<?php
// >>> Preparar el carrusel desde las filas y fotos ya cargadas.
$noticiasDestacadas = [];
foreach ($noticiasDestacadasFilas as $noticia) {
        $idNoticia = (int) $noticia['Idnoticia'];
        $noticiasDestacadas[] = [
            'id' => $idNoticia,
            'titulo' => (string) $noticia['Titulo'],
            'imagen' => urlMedioObra($fotosPrincipales[$idNoticia] ?? null),
        ];
}
?>
<?php if ($noticiasDestacadas): ?>
    <section class="carrusel-destacadas" aria-label="Noticias destacadas" aria-roledescription="carrusel">
        <header class="carrusel-encabezado">
            <div>
                <p class="carrusel-etiqueta">Saint Cine recomienda</p>
                <h2 id="titulo-carrusel-destacadas">Noticias destacadas</h2>
            </div>
            <div class="carrusel-controles" role="group" aria-label="Controles del carrusel">
                <span id="estado-carrusel-destacadas" aria-live="polite" aria-atomic="true">Noticia 1 de <?= count($noticiasDestacadas) ?></span>
                <button type="button" class="carrusel-anterior" aria-label="Noticia anterior" aria-controls="pista-destacadas" disabled>&larr;</button>
                <button type="button" class="carrusel-siguiente" aria-label="Noticia siguiente" aria-controls="pista-destacadas" <?= count($noticiasDestacadas) < 2 ? 'disabled' : '' ?>>&rarr;</button>
            </div>
        </header>
        <div class="carrusel-viewport" id="pista-destacadas" role="region" aria-labelledby="titulo-carrusel-destacadas" tabindex="0">
            <div class="carrusel-pista">
                <?php foreach ($noticiasDestacadas as $indice => $destacada): ?>
                    <?php $idCodificado = urlencode(base64_encode((string) $destacada['id'])); ?>
                    <article class="carrusel-destacada" role="group" aria-roledescription="diapositiva" aria-label="Noticia <?= $indice + 1 ?> de <?= count($noticiasDestacadas) ?>">
                        <a href="<?= BASE_URL ?>mostrarnoticia.php?id=<?= $idCodificado ?>">
                            <?php if ($destacada['imagen'] !== null): ?>
                                <img src="<?= escaparPortal($destacada['imagen']) ?>" alt="" <?= $indice === 0 ? 'fetchpriority="high"' : 'loading="lazy"' ?>>
                            <?php else: ?>
                                <span class="carrusel-sin-imagen">Imagen no disponible</span>
                            <?php endif; ?>
                            <span class="carrusel-texto">
                                <span class="carrusel-indice">Destacada <?= $indice + 1 ?></span>
                                <span class="carrusel-titulo"><?= escaparPortal($destacada['titulo']) ?></span>
                                <span class="carrusel-enlace">Leer noticia <span aria-hidden="true">&rarr;</span></span>
                            </span>
                        </a>
                    </article>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
<?php endif; ?>

    <section class="seccion-archivo" aria-labelledby="titulo-archivo">
        <h2 class="titulo-seccion" id="titulo-archivo">
            <span class="antetitulo-seccion">Archivo</span>
            Mas Noticias
        </h2>
        <?php require_once 'app/vistas/2columnas.php'; ?>
    </section>

</main>

<script>
/* AGENTS.md - Carril de categorias con scroll horizontal flotante.
   Prioritario: que se pueda desplazar con la rueda del raton y, tambien, con
   arrastre (click y arrastrar) en escritorio. El arrastre con el dedo ya
   funciona via -webkit-overflow-scrolling:touch.

   Reglas:
   - Traduce deltaY a scrollLeft cuando hay desbordamiento y cursor sobre carril.
   - No intercepta si hay deltaX (trackpad) o si esta en borde (deja pasar).
   - Permite drag con raton: isDown + mousemove actualiza scrollLeft usando
     el offset inicial del cursor respecto al carril. */
(function () {
    var carril = document.querySelector('.nav-filtros');
    if (!carril) return;

    // 1) Rueda del raton / trackpad
    carril.addEventListener('wheel', function (e) {
        var max = carril.scrollWidth - carril.clientWidth;
        if (max <= 0) return;
        if (Math.abs(e.deltaX) > Math.abs(e.deltaY)) return;

        var antes = carril.scrollLeft;
        if ((antes <= 0 && e.deltaY < 0) || (antes >= max && e.deltaY > 0)) return;

        e.preventDefault();
        carril.scrollLeft = antes + e.deltaY;
    }, { passive: false });

    // 2) Arrastre con raton (click y arrastrar)
    var UMbral = 5;           // px de margen para distinguir clic de arrastre
    var isDown = false;
    var movido = false;
    var inicioX = 0;
    var inicioScroll = 0;
    var inicioClienteX = 0;

    carril.addEventListener('mousedown', function (e) {
        if (e.button !== 0) return;
        isDown = true;
        movido = false;
        inicioClienteX = e.clientX;
        inicioScroll = carril.scrollLeft;
        carril.classList.add('filtro-botones--dragging');
        e.preventDefault();
    });

    document.addEventListener('mousemove', function (e) {
        if (!isDown) return;
        e.preventDefault();
        if (Math.abs(e.clientX - inicioClienteX) > UMbral) movido = true;
        carril.scrollLeft = inicioScroll - (e.clientX - inicioClienteX);
    });

    document.addEventListener('mouseup', function () {
        if (!isDown) return;
        isDown = false;
        carril.classList.remove('filtro-botones--dragging');
    });

    // Tras un arrastre real el navegador aun dispara click sobre la pilora:
    // se cancela para no navegar a la categoria por accident.
    carril.addEventListener('click', function (e) {
        if (!movido) return;
        movido = false;
        e.preventDefault();
        e.stopPropagation();
    }, true);

    // 3) Cursor de "agarrar" solo cuando hay contenido que desplazar
    if (carril.scrollWidth - carril.clientWidth > 0) {
        carril.style.cursor = 'grab';
    }
})();
</script>
<script>
// >>> Controles accesibles del carrusel de noticias destacadas.
(function () {
    var carrusel = document.querySelector('.carrusel-destacadas');
    if (!carrusel) return;

    var pista = carrusel.querySelector('.carrusel-viewport');
    var diapositivas = Array.from(carrusel.querySelectorAll('.carrusel-destacada'));
    var anterior = carrusel.querySelector('.carrusel-anterior');
    var siguiente = carrusel.querySelector('.carrusel-siguiente');
    var estado = carrusel.querySelector('#estado-carrusel-destacadas');
    var indiceActual = 0;
    var actualizando = false;

    function actualizarEstado() {
        actualizando = false;
        if (!diapositivas.length) return;
        var centroPista = pista.scrollLeft + pista.clientWidth / 2;
        var distanciaMinima = Infinity;
        diapositivas.forEach(function (diapositiva, indice) {
            var centroDiapositiva = diapositiva.offsetLeft + diapositiva.offsetWidth / 2;
            var distancia = Math.abs(centroDiapositiva - centroPista);
            if (distancia < distanciaMinima) {
                distanciaMinima = distancia;
                indiceActual = indice;
            }
        });
        anterior.disabled = indiceActual === 0;
        siguiente.disabled = indiceActual === diapositivas.length - 1;
        estado.textContent = 'Noticia ' + (indiceActual + 1) + ' de ' + diapositivas.length;
    }

    function irA(indice) {
        var destino = diapositivas[Math.max(0, Math.min(indice, diapositivas.length - 1))];
        var movimientoReducido = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        pista.scrollTo({ left: destino.offsetLeft, behavior: movimientoReducido ? 'auto' : 'smooth' });
        actualizarEstado();
    }

    anterior.addEventListener('click', function () { irA(indiceActual - 1); });
    siguiente.addEventListener('click', function () { irA(indiceActual + 1); });
    pista.addEventListener('scroll', function () {
        if (actualizando) return;
        actualizando = true;
        window.requestAnimationFrame(actualizarEstado);
    }, { passive: true });
    pista.addEventListener('keydown', function (evento) {
        if (evento.key === 'ArrowRight' && !siguiente.disabled) {
            evento.preventDefault();
            irA(indiceActual + 1);
        } else if (evento.key === 'ArrowLeft' && !anterior.disabled) {
            evento.preventDefault();
            irA(indiceActual - 1);
        }
    });
    actualizarEstado();
})();
</script>

<?php
require_once 'script/script.php';
require_once 'app/vistas/pie.php';
?>

</body>
</html>
<?php mysqli_close($conn); ?>
