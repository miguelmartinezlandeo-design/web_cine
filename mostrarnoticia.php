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

<?php
/* ===============================
   4. Subnoticias
================================= */
$res_sub = mysqli_query($conn, "SELECT * FROM subnoticias WHERE Idnoticia = '$id' ORDER BY CASE WHEN orden > 0 THEN 0 ELSE 1 END, CASE WHEN orden > 0 THEN orden ELSE Idsubnoticias END, Idsubnoticias");

while($sub = mysqli_fetch_array($res_sub)){

    echo "<div class='subnoticia-item'>";

    if(!empty($sub['Titulo'])){
        echo "<h2>".escaparPortal($sub['Titulo'])."</h2>";
    }

    $id_sub = (int) $sub['Idsubnoticias'];
    // >>> Mismo orden y reproductor multimedia que en administración.
    $res_sf = mysqli_query($conn, "SELECT * FROM Subnoticiafoto WHERE Idsubnoticias = '$id_sub' ORDER BY nsfoto");

	/*=======================================================
	 aquí me están dando los videos y las fotos y el YouTube mediante la web media.php
============================================================ */
				while($sf = mysqli_fetch_array($res_sf)){
						renderMedia($sf['foto'], $sf['descripcion'] ?? $sub['subtitulo'] ?? '');
				}

    $texto_mostrar = $sub['Texto'] ?? $sub['subtitulo'] ?? '';
    if(!empty($texto_mostrar)){
        echo "<div class='texto-sub'><b>".nl2br(escaparPortal($texto_mostrar))."</b></div>";
		echo "<div class='texto-sub'>".nl2br(escaparPortal($sub['descripcion']))."</div>";
    }

    echo "</div>";
}
?>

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

											<?php
																			
											$res_com = mysqli_query($conn,"
												SELECT * FROM comentarios_noticias
												WHERE Idnoticia='$id'
												AND estado='aprobado'
												AND parent_id IS NULL
												ORDER BY fecha DESC
											");
													?>		
											<div class="lista-comentarios">
													<?php
													while($com = mysqli_fetch_assoc($res_com)){
														renderComentario($conn, $com);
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
