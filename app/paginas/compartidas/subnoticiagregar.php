<?php
// >>> Cargar una sola vista desde las dos rutas editoriales compatibles.
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
iniciarSesionPortal();
require_once ROOT_PATH . 'php/media.php';
require_once ROOT_PATH . 'php/entrada_salida.php';

if (usuarioPortal() === null) {
    header('Location: ' . BASE_URL . 'index.php');
    exit;
}

$id = noticiaCodificadaPortal($_GET['id'] ?? null);
if ($id === null) {
    http_response_code(400);
    exit('Identificador no válido.');
}
$idUsuario = exigirSesionPortal();
exigirNoticiaEditable($conn, $idUsuario, $id);

$consultaNoticia = $conn->prepare('SELECT Idusuario, Titulo, Descrititulo, Texto FROM Noticias WHERE Idnoticia=?');
$consultaNoticia->bind_param('i', $id);
$consultaNoticia->execute();
$noticia = $consultaNoticia->get_result()->fetch_assoc();
$consultaNoticia->close();
if (!$noticia || (int) $noticia['Idusuario'] !== $idUsuario) {
    header('Location: ' . BASE_URL . 'index.php');
    exit;
}

$consultaFoto = $conn->prepare('SELECT Foton FROM FotosP WHERE Idnoticia=? ORDER BY IdFoto LIMIT 1');
$consultaFoto->bind_param('i', $id);
$consultaFoto->execute();
$foto = $consultaFoto->get_result()->fetch_assoc();
$consultaFoto->close();

$consultaSubnoticias = $conn->prepare("SELECT s.*, (SELECT f.foto FROM Subnoticiafoto f
    WHERE f.Idsubnoticias=s.Idsubnoticias ORDER BY f.nsFoto LIMIT 1) AS foto
    FROM subnoticias s WHERE s.Idnoticia=?
    ORDER BY CASE WHEN s.orden > 0 THEN 0 ELSE 1 END,
             CASE WHEN s.orden > 0 THEN s.orden ELSE s.Idsubnoticias END, s.Idsubnoticias");
$consultaSubnoticias->bind_param('i', $id);
$consultaSubnoticias->execute();
$subnoticias = $consultaSubnoticias->get_result()->fetch_all(MYSQLI_ASSOC);
$consultaSubnoticias->close();

include ROOT_PATH . 'app/vistas/layout_privado_cabezera.php';
?>
<div class="wrapper">
    <h2 class="titulo-admin">Agregar Subnoticias</h2>

    <!-- >>> Mensajes breves tras guardar o rechazar una subnoticia -->
    <?php if (isset($_SESSION['mensaje_subnoticia'])): ?>
        <p role="status"><?= escaparPortal($_SESSION['mensaje_subnoticia']) ?></p>
        <?php unset($_SESSION['mensaje_subnoticia']); ?>
    <?php endif; ?>
    <?php if (isset($_SESSION['error_subnoticia'])): ?>
        <p role="alert"><?= escaparPortal($_SESSION['error_subnoticia']) ?></p>
        <?php unset($_SESSION['error_subnoticia']); ?>
    <?php endif; ?>

    <div class="noticia-principal">
        <h3><?= escaparPortal($noticia['Titulo']) ?></h3>
        <?php $url = urlMedioObra($foto['Foton'] ?? null); ?>
        <?php if ($url !== null): ?>
            <img src="<?= escaparPortal($url) ?>" class="img-principal" alt="Portada">
        <?php endif; ?>
        <p class="subtitulo"><?= escaparPortal($noticia['Descrititulo']) ?></p>
        <p class="texto"><?= nl2br(escaparPortal($noticia['Texto'])) ?></p>
    </div>

    <div class="form-admin">
        <form id="formSubnoticia" enctype="multipart/form-data" method="post"
              action="<?= escaparPortal($rutaProcesarSubnoticia) ?>">
            <input type="hidden" name="csrf" value="<?= escaparPortal(tokenPortal()) ?>">
            <input type="hidden" name="id" value="<?= escaparPortal(base64_encode((string) $id)) ?>">
            <label>Subtítulo</label>
            <input type="text" name="subnoticiax" required>

            <!-- >>> Tipos de medio admitidos por la entrada editorial -->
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

    <h3 class="titulo-secundario">Subnoticias agregadas</h3>
    <?php foreach ($subnoticias as $sub): ?>
        <div class="subnoticia">
            <h4><?= escaparPortal($sub['subtitulo'] ?? '') ?></h4>
            <?php if (!empty($sub['foto'])) renderMedia($sub['foto'], $sub['subtitulo'] ?? ''); ?>
            <p><?= nl2br(escaparPortal($sub['descripcion'] ?? '')) ?></p>
        </div>
    <?php endforeach; ?>
</div>

<?php
include ROOT_PATH . 'app/vistas/layout_privado_pie.php';
require_once ROOT_PATH . 'script/scriptvalidacion.php';
mysqli_close($conn);
