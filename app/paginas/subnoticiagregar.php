<?php

header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");
require_once __DIR__ . '/../../php/config.php';
iniciarSesionPortal();
// >>> Mismo reproductor multimedia que en el detalle público.
require_once ROOT_PATH . 'php/media.php';
require_once ROOT_PATH . 'php/entrada_salida.php';

if(empty($_SESSION['id'])){
    header("Location: " . BASE_URL . "index.php");
    exit;
}

// >>> Aceptar únicamente identificadores de noticia codificados válidos.
$id = noticiaCodificadaPortal($_GET['id'] ?? null);
if ($id === null) {
    http_response_code(400);
    exit('Identificador no válido.');
}
// >>> Comprobar el autor y el permiso antes de mostrar la subnoticia.
exigirNoticiaEditable($conn, (int) $_SESSION['id'], $id);

/* NOTICIA (y comprobar que pertenece al usuario logueado) */
$stmt = $conn->prepare("SELECT * FROM Noticias WHERE Idnoticia=?");
$stmt->bind_param("i", $id);
$stmt->execute();
$noticia = $stmt->get_result()->fetch_assoc();

if(!$noticia || $noticia['Idusuario'] != $_SESSION['id']){
    header("Location: " . BASE_URL . "index.php");
    exit;
}

/* FOTO PRINCIPAL */
$stmtf = $conn->prepare("SELECT * FROM FotosP WHERE Idnoticia=? ORDER BY IdFoto LIMIT 1");
$stmtf->bind_param("i", $id);
$stmtf->execute();
$foto = $stmtf->get_result()->fetch_assoc();

?>

<?php include ROOT_PATH . 'app/vistas/layout_privado_cabezera.php'; ?>

<div class="wrapper">

<h2 class="titulo-admin">Agregar Subnoticias</h2>
<!-- >>> Resultado de la escritura transaccional -->
<?php if (isset($_SESSION['mensaje_subnoticia'])): ?>
<p role="status"><?= htmlspecialchars($_SESSION['mensaje_subnoticia']) ?></p>
<?php unset($_SESSION['mensaje_subnoticia']); endif; ?>
<?php if (isset($_SESSION['error_subnoticia'])): ?>
<p role="alert"><?= htmlspecialchars($_SESSION['error_subnoticia']) ?></p>
<?php unset($_SESSION['error_subnoticia']); endif; ?>

<!-- NOTICIA PRINCIPAL -->
<div class="noticia-principal">

    <!-- >>> Escapar los datos de las publicaciones antes de mostrarlos. -->
    <h3><?= escaparPortal($noticia['Titulo']) ?></h3>

    <?php $url = urlMedioObra($foto['Foton'] ?? null); ?>
    <?php if ($url !== null): ?>
        <img src="<?= escaparPortal($url) ?>" class="img-principal" alt="Portada">
    <?php endif; ?>

    <p class="subtitulo"><?= escaparPortal($noticia['Descrititulo']) ?></p>
    <p class="texto"><?= nl2br(escaparPortal($noticia['Texto'])) ?></p>

</div>

<!-- FORMULARIO -->
<div class="form-admin">

<form   id="formSubnoticia"
        enctype="multipart/form-data"
        method="post"
        action="<?= BASE_URL ?>app/procesar/grabarnuevosubnoticia1.php" >

            <input type="hidden" name="csrf" value="<?= tokenPortal() ?>">
            <input type="hidden" name="id" value="<?php echo base64_encode($id); ?>">

            <label>Subtítulo</label>
            <input type="text" name="subnoticiax" required>

            <!-- >>> Alta de imágenes, vídeos locales y YouTube -->
            <label>Tipo</label>
            <div class="radio-group">
            <label><input type="radio" name="rad" value="0" required> Imagen</label>
            <label><input type="radio" name="rad" value="1"> YouTube</label>
            <label><input type="radio" name="rad" value="2"> Vídeo local</label>
            </div>

            <label>Archivo de imagen o vídeo</label>
            <input type="file" name="imagen" accept=".jpg,.jpeg,.jfif,.png,.gif,.webp,.avif,.mp4,.webm,.ogg,.ogv">

            <label>YouTube (ID o enlace)</label>
            <input type="text" name="youtubev" placeholder="https://youtu.be/...">

            <label>Texto</label>
            <textarea name="textogrande" rows="6" required></textarea>

            <button type="submit" class="btn-primario">Guardar Subnoticia</button>

            <p id="avisoSub" style="color:red"></p>

</form>

</div>

<!-- SUBNOTICIAS -->
<h3 class="titulo-secundario">Subnoticias agregadas</h3>

<?php

$sqlsub="
SELECT s.*, (SELECT f.foto FROM Subnoticiafoto f WHERE f.Idsubnoticias=s.Idsubnoticias ORDER BY f.nsFoto LIMIT 1) AS foto
FROM subnoticias s
WHERE s.Idnoticia=$id
ORDER BY CASE WHEN s.orden > 0 THEN 0 ELSE 1 END, CASE WHEN s.orden > 0 THEN s.orden ELSE s.Idsubnoticias END, s.Idsubnoticias
";

$ressub=mysqli_query($conn,$sqlsub);

while($sub=mysqli_fetch_assoc($ressub)){
?>

<div class="subnoticia">

<h4><?= escaparPortal($sub['subtitulo']) ?></h4>

<!-- >>> Vista previa de cualquier medio admitido -->
<?php if ($sub['foto']) renderMedia($sub['foto'], $sub['subtitulo']); ?>

<p><?= nl2br(escaparPortal($sub['descripcion'])) ?></p>

</div>

<?php } ?>

</div>

<?php include ROOT_PATH . 'app/vistas/layout_privado_pie.php'; ?>
<?php require_once ROOT_PATH . 'script/scriptvalidacion.php'; ?>

<?php mysqli_close($conn); ?>


