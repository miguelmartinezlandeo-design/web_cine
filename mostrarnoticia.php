<?php
require_once 'php/config.php';
require_once 'php/reacciones.php';
require_once 'php/comentario.php';
require_once 'php/media.php';
require_once 'app/vistas/medios_obra.php';
require_once 'php/visitas.php';
require_once ROOT_PATH . 'php/interacciones_noticias.php';
require_once ROOT_PATH . 'php/entrada_salida.php';
/* ===============================
   1. Obtener ID seguro
================================= */
$id = noticiaCodificadaPortal($_GET['id'] ?? $_POST['id'] ?? '');

if ($id === null) {
    header('Location: index.php');
    exit;
}

/* ===============================
   2. Obtener noticia principal
================================= */
$sql = "SELECT * FROM Noticias WHERE Idnoticia = '$id'";
$res = mysqli_query($conn, $sql);
$noticia = mysqli_fetch_array($res);

if (!$noticia) {
    header('Location: index.php');
    exit;
}

// >>> Sesión e identidad antes de enviar HTML o cookies.
iniciarSesionPortal();
$visitante = visitantePortal();
$csrfInteracciones = tokenPortal();
// Una incidencia en las visitas no debe impedir leer la noticia.
$visitas_actuales = (int) ($noticia['visitas'] ?? 0);
try {
    $visitas_actuales = controlarVisitas($conn, $id, $visitante['ip'], $visitante['cookie_id']);
} catch (Throwable $error) {
    error_log($error->getMessage());
}
$consultaFotoPrincipal = mysqli_query($conn, "SELECT Foton FROM FotosP WHERE Idnoticia = '$id' ORDER BY IdFoto LIMIT 1");
$fotoPrincipal = $consultaFotoPrincipal ? mysqli_fetch_assoc($consultaFotoPrincipal) : null;
$urlFotoPrincipal = urlMedioObra($fotoPrincipal['Foton'] ?? null);

// >>> Cargar subnoticias y todos sus medios antes de presentar la vista.
$consultaSubnoticias = $conn->prepare("SELECT * FROM subnoticias WHERE Idnoticia=?
    ORDER BY CASE WHEN orden > 0 THEN 0 ELSE 1 END,
             CASE WHEN orden > 0 THEN orden ELSE Idsubnoticias END, Idsubnoticias");
$consultaSubnoticias->bind_param('i', $id);
$consultaSubnoticias->execute();
$subnoticias = $consultaSubnoticias->get_result()->fetch_all(MYSQLI_ASSOC);
$consultaSubnoticias->close();

$mediosSubnoticia = [];
$idsSubnoticias = array_map(static fn(array $subnoticia): int => (int) $subnoticia['Idsubnoticias'], $subnoticias);
if ($idsSubnoticias) {
    $idsSql = implode(',', $idsSubnoticias);
    $consultaMedios = mysqli_query($conn, "SELECT Idsubnoticias, foto, descripcion FROM Subnoticiafoto
        WHERE Idsubnoticias IN ($idsSql) ORDER BY Idsubnoticias, nsfoto");
    if ($consultaMedios) {
        while ($medio = mysqli_fetch_assoc($consultaMedios)) {
            $mediosSubnoticia[(int) $medio['Idsubnoticias']][] = $medio;
        }
    }
}

// >>> Cargar comentarios, respuestas y sus reacciones por grupos.
$consultaComentarios = $conn->prepare("SELECT * FROM comentarios_noticias
    WHERE Idnoticia=? AND estado='aprobado'
    ORDER BY CASE WHEN parent_id IS NULL THEN 0 ELSE 1 END,
             CASE WHEN parent_id IS NULL THEN fecha END DESC,
             CASE WHEN parent_id IS NOT NULL THEN fecha END ASC, id ASC");
$consultaComentarios->bind_param('i', $id);
$consultaComentarios->execute();
$filasComentarios = $consultaComentarios->get_result()->fetch_all(MYSQLI_ASSOC);
$consultaComentarios->close();

$comentariosPrincipales = [];
$respuestasPorPadre = [];
$idsComentarios = [];
foreach ($filasComentarios as $comentario) {
    if ($comentario['parent_id'] === null) {
        $comentariosPrincipales[] = $comentario;
        $respuestasPorPadre[(int) $comentario['id']] = [];
        $idsComentarios[] = (int) $comentario['id'];
    }
}
foreach ($filasComentarios as $comentario) {
    if ($comentario['parent_id'] === null) continue;
    $idPadre = (int) $comentario['parent_id'];
    if (array_key_exists($idPadre, $respuestasPorPadre)) {
        $respuestasPorPadre[$idPadre][] = $comentario;
        $idsComentarios[] = (int) $comentario['id'];
    }
}

$reaccionesPorComentario = [];
if ($idsComentarios) {
    $idsSql = implode(',', array_unique($idsComentarios));
    $consultaReacciones = mysqli_query($conn, "SELECT Idcomentario, tipo, COUNT(*) AS total
        FROM reacciones_comentarios WHERE Idcomentario IN ($idsSql) GROUP BY Idcomentario, tipo");
    if ($consultaReacciones) {
        while ($reaccion = mysqli_fetch_assoc($consultaReacciones)) {
            $reaccionesPorComentario[(int) $reaccion['Idcomentario']][$reaccion['tipo']] = (int) $reaccion['total'];
        }
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="csrf-interacciones" content="<?= escaparPortal($csrfInteracciones) ?>">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= escaparPortal($noticia['Titulo']) ?></title>
<link href="estilo/estilo1.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&family=Merriweather:wght@400;700&display=swap" rel="stylesheet">
<!-- >>> Capa visual común de las páginas públicas -->
<link rel="stylesheet" href="<?= BASE_URL ?>estilo/saintcine-public.css?v=<?= filemtime(ROOT_PATH . 'estilo/saintcine-public.css') ?>">
</head>
<body class="saintcine-public pagina-noticia">
<!-- >>> Acceso directo al contenido principal -->
<a class="saltar-al-contenido" href="#contenido">Saltar al contenido</a>

<div class="wrapper">
<?php require_once 'app/vistas/cabecera.php'; ?>

<article class="noticia-completa" id="contenido">
<?php if ($urlFotoPrincipal !== null): ?>
    <figure class="foto-noticia-principal">
        <img src="<?= escaparPortal($urlFotoPrincipal) ?>" alt="Imagen de la noticia: <?= escaparPortal($noticia['Titulo']) ?>" fetchpriority="high">
    </figure>
<?php endif; ?>

<header class="header-noticia">
<h1><?= escaparPortal($noticia['Titulo']) ?></h1>
<span class="fecha">Publicado el: <?= escaparPortal($noticia['Fecha']) ?></span>
</header>
				<div class="votos-form">

					<button type="button"
							class="btn-like"
							data-id="<?= $id ?>"
							data-tipo="like">
						👍 <span id="likes-count"><?= (int) $noticia['me_gusta'] ?></span>
					</button>

					<button type="button"
							class="btn-dislike"
							data-id="<?= $id ?>"
							data-tipo="dislike">
						👎 <span id="dislikes-count"><?= (int) $noticia['no_me_gusta'] ?></span>
					</button>

				</div>

<?php
echo "<div class='contador-visitas'>
👁 ".$visitas_actuales." visitas
</div>";

/*====================================
La opción de me gusta y no me gusta y el contador de visitas que tenemos arriba
======================================*/
?>
<div class="contenido-noticia">
<!-- >>> Escapar el texto antes de conservar los saltos de línea -->
<?= nl2br(escaparPortal($noticia['Texto'])) ?>
</div>

<div class="subnoticias-contenedor">

<?php foreach ($subnoticias as $sub): ?>
    <div class="subnoticia-item">
        <?php if (!empty($sub['Titulo'])): ?>
            <h2><?= escaparPortal($sub['Titulo']) ?></h2>
        <?php endif; ?>
        <?php foreach ($mediosSubnoticia[(int) $sub['Idsubnoticias']] ?? [] as $medio): ?>
            <?php renderMedia($medio['foto'], $medio['descripcion'] ?? $sub['subtitulo'] ?? ''); ?>
        <?php endforeach; ?>
        <?php $textoMostrar = $sub['Texto'] ?? $sub['subtitulo'] ?? ''; ?>
        <?php if (!empty($textoMostrar)): ?>
            <div class="texto-sub"><b><?= nl2br(escaparPortal($textoMostrar)) ?></b></div>
            <div class="texto-sub"><?= nl2br(escaparPortal($sub['descripcion'] ?? '')) ?></div>
        <?php endif; ?>
    </div>
<?php endforeach; ?>

</div>
</article>

				<div class="comentarios-seccion">
					<h3>💬 Comentarios</h3>
					<!-- >>> Nombres accesibles para los campos del comentario -->
					<form id="form-comentario" class="form-comentario">
					<input type="hidden" name="id" value="<?= $id ?>">	
					<input type="text" name="nombre" aria-label="Tu nombre" placeholder="Tu nombre" required maxlength="80">
						<textarea name="comentario"
								aria-label="Tu comentario"
								placeholder="Escribe tu comentario..."
								maxlength="200"
								required></textarea>

						<button type="submit" name="enviar_comentario">
							Enviar comentario
						</button>
					</form>
					<div id="mensaje-comentario"></div>
				</div>

											<div class="lista-comentarios">
													<?php
													foreach ($comentariosPrincipales as $com) {
														renderComentario($conn, $com, $respuestasPorPadre, $reaccionesPorComentario);
													}
													?>
											</div>



					
				<?php 
				require_once 'app/vistas/pie.php'; 
				?>
</div>
<!-- >>> Identificador interno usado por las respuestas. -->
<input type="hidden" id="id-noticia" value="<?= $id ?>">
<script type="module" src="js/core.js?v=<?= filemtime(ROOT_PATH.'js/core.js') ?>"></script>
</body>
</html>

<?php mysqli_close($conn); ?>
