<?php


header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");

require_once __DIR__ . '/../../php/config.php';
require_once ROOT_PATH . 'php/entrada_salida.php';
iniciarSesionPortal();
define('EN_ADMIN', true);

if(empty($_SESSION['id'])){
    header("Location: " . BASE_URL . "index.php");
    exit;
}

// >>> Comprobar categoría, autoría y token antes de cualquier modificación.
$idUsuario = exigirSesionPortal();
$categoria = exigirEnteroPortal($_GET['categoria'] ?? null);
$seleccion = $_GET['noticia'] ?? '';
$noticiaSeleccionada = $seleccion === '' ? 0 : exigirEnteroPortal($seleccion, 0);
exigirCategoriaEditorial($conn, $idUsuario, $categoria);

// >>> Eliminar comentarios y sus respuestas junto con todas sus reacciones
function eliminarArbolComentarioEditorial(mysqli $conn, int $noticia, int $idComentario, int $usuario, string $accion): void
{
    $conn->begin_transaction();
    try {
        // >>> Bloquear y volver a validar la noticia antes de sus comentarios
        $permiso = $conn->prepare("SELECT n.Idnoticia FROM Noticias n
            JOIN Visualizacion v ON v.Idcategoria=n.Idcategoria
            JOIN Categorias c ON c.Idcategoria=v.Idcategoria1
            JOIN Privilegios p ON p.Idcategoria=c.Idcategoriap AND p.Idusuario=n.Idusuario
            WHERE n.Idnoticia=? AND n.Idusuario=?
              AND p.privilegio IN ('CrearNoticia','Responsable') FOR UPDATE");
        if (!$permiso) throw new RuntimeException('No se pudo revisar el permiso editorial.');
        $permiso->bind_param('ii', $noticia, $usuario);
        if (!$permiso->execute() || !$permiso->get_result()->fetch_assoc()) {
            throw new DomainException('El permiso editorial ya no está vigente.');
        }
        $permiso->close();

        $consulta = $conn->prepare("SELECT c.id, c.parent_id, padre.id AS padre_id, padre.parent_id AS padre_parent_id
            FROM comentarios_noticias c
            LEFT JOIN comentarios_noticias padre ON padre.id=c.parent_id AND padre.Idnoticia=c.Idnoticia
            WHERE c.id=? AND c.Idnoticia=? FOR UPDATE");
        if (!$consulta) throw new RuntimeException('No se pudo revisar el comentario.');
        $consulta->bind_param('ii', $idComentario, $noticia);
        if (!$consulta->execute()) throw new RuntimeException('No se pudo revisar el comentario.');
        $comentario = $consulta->get_result()->fetch_assoc();
        $consulta->close();
        if (!$comentario) throw new DomainException('El comentario no pertenece a esta noticia.');

        $esRespuesta = $comentario['parent_id'] !== null;
        if (($accion === 'eliminar_completo' && $esRespuesta) || ($accion === 'eliminar_respuesta' && !$esRespuesta)) {
            throw new DomainException('El tipo de comentario no coincide con la acción.');
        }
        if ($esRespuesta && ($comentario['padre_id'] === null || $comentario['padre_parent_id'] !== null)) {
            throw new DomainException('La respuesta no pertenece a un comentario principal válido.');
        }

        // >>> Reunir los descendientes para que ninguna respuesta quede huérfana
        $ids = [(int) $comentario['id']];
        for ($indice = 0; $indice < count($ids); $indice++) {
            $hijos = $conn->prepare('SELECT id FROM comentarios_noticias WHERE parent_id=? AND Idnoticia=? FOR UPDATE');
            if (!$hijos) throw new RuntimeException('No se pudieron revisar las respuestas.');
            $hijos->bind_param('ii', $ids[$indice], $noticia);
            if (!$hijos->execute()) throw new RuntimeException('No se pudieron revisar las respuestas.');
            $filas = $hijos->get_result()->fetch_all(MYSQLI_ASSOC);
            $hijos->close();
            foreach ($filas as $fila) {
                $idHijo = (int) $fila['id'];
                if (!in_array($idHijo, $ids, true)) $ids[] = $idHijo;
            }
        }

        $borrarReacciones = $conn->prepare('DELETE FROM reacciones_comentarios WHERE Idcomentario=?');
        $borrarComentario = $conn->prepare('DELETE FROM comentarios_noticias WHERE id=? AND Idnoticia=?');
        if (!$borrarReacciones || !$borrarComentario) throw new RuntimeException('No se pudieron preparar los borrados.');
        foreach ($ids as $id) {
            $borrarReacciones->bind_param('i', $id);
            if (!$borrarReacciones->execute()) throw new RuntimeException('No se pudieron borrar las reacciones.');
            $borrarComentario->bind_param('ii', $id, $noticia);
            if (!$borrarComentario->execute()) throw new RuntimeException('No se pudo borrar el comentario.');
        }
        $borrarReacciones->close();
        $borrarComentario->close();
        $conn->commit();
    } catch (Throwable $error) {
        $conn->rollback();
        throw $error;
    }
}

if ($noticiaSeleccionada > 0) {
    exigirNoticiaEditable($conn, $idUsuario, $noticiaSeleccionada, $categoria);
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    exigirTokenPortal($_POST['csrf'] ?? null);
    $accion = $_POST['accion'] ?? '';
    // >>> No convertir arrays u otros datos malformados a identificadores.
    if (!is_string($accion)) {
        http_response_code(400);
        exit('Acción no válida.');
    }
    switch ($accion) {
        case 'actualizar_noticia':
        case 'crear_sub':
        case 'eliminar_noticia':
            $noticiaObjetivo = exigirEnteroPortal($_POST['idnoticia'] ?? null);
            break;
        case 'actualizar_sub':
        case 'eliminar_sub':
            $idElemento = exigirEnteroPortal($_POST['idsub'] ?? null);
            $noticiaObjetivo = noticiaDeElementoPortal($conn, 'sub', $idElemento);
            break;
        case 'eliminar_respuesta':
        case 'eliminar_completo':
            $idElemento = exigirEnteroPortal($_POST['idcom'] ?? null);
            $noticiaObjetivo = noticiaDeElementoPortal($conn, 'comentario', $idElemento);
            break;
        default:
            http_response_code(400);
            exit('Acción no válida.');
    }
    exigirNoticiaEditable($conn, $idUsuario, $noticiaObjetivo, $categoria);
    $retornoEdicion = BASE_URL . 'admin/adminmodificar/modificar.php?categoria=' . $categoria . '&noticia=' . $noticiaObjetivo;
    // >>> Borrado confirmado de comentario o respuesta, validando noticia y nivel
    if (in_array($accion, ['eliminar_respuesta', 'eliminar_completo'], true)) {
        try {
            eliminarArbolComentarioEditorial($conn, $noticiaObjetivo, $idElemento, $idUsuario, $accion);
            $_SESSION['mensaje'] = $accion === 'eliminar_completo'
                ? 'Comentario y respuestas eliminados.' : 'Respuesta y sus respuestas eliminadas.';
        } catch (Throwable $error) {
            $_SESSION['mensaje_error'] = 'No se pudo eliminar el comentario. Recarga la página e inténtalo de nuevo.';
            error_log($error->getMessage());
        }
        header('Location: ' . $retornoEdicion, true, 303);
        exit;
    }
}
/* 🔒 Seguridad: solo el dueño */
$stmtNoticias = $conn->prepare("
    SELECT n.*
    FROM Noticias n
    JOIN Visualizacion v ON n.Idcategoria = v.Idcategoria
    JOIN Categorias c ON v.Idcategoria1 = c.Idcategoria
    JOIN Categoriaprincipal cp ON c.Idcategoriap = cp.Idcategoriap
    WHERE n.Idusuario = ?
      AND cp.Idcategoriap = ?
    ORDER BY n.Fecha DESC
");
$stmtNoticias->bind_param("ii", $_SESSION['id'], $categoria);
$stmtNoticias->execute();
$res_noticias = $stmtNoticias->get_result();

// >>> Mantenimiento transaccional de noticias y subnoticias.
require_once ROOT_PATH . 'php/mantenimiento_editorial.php';
require_once ROOT_PATH . 'php/media.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && in_array($accion, ['actualizar_noticia','crear_sub','actualizar_sub','eliminar_sub','eliminar_noticia'], true)) {
    $mantenimiento = mantenimientoEditorial($conn);
    $archivos = new App\Contenido\Infraestructura\ArchivosPublicacion($conn, ROOT_PATH);
    $rutaNueva = null;
    try {
        $rutasAnteriores = [];
        switch ($accion) {
            case 'actualizar_noticia':
                $rutaNueva = $archivos->subirImagen($_FILES['imagen'] ?? null);
                $rutasAnteriores = $mantenimiento->editarNoticia($noticiaObjetivo, $idUsuario, textoEditorial('titulo'), textoEditorial('texto'),
                    isset($_POST['subtitulo']) ? textoEditorial('subtitulo') : null,
                    isset($_POST['tipo_contenido']) ? textoEditorial('tipo_contenido') : null, $rutaNueva);
                $mensaje = 'Noticia actualizada correctamente.';
                break;
            case 'crear_sub':
                guardarSubnoticiaEditorial($conn, $noticiaObjetivo, $idUsuario, textoEditorial('titulo_sub'), textoEditorial('texto_sub'), textoEditorial('tipo_sub'), $_FILES['media_sub'] ?? null, textoEditorial('youtube_sub'));
                $mensaje = 'Subnoticia creada correctamente.';
                break;
            case 'actualizar_sub':
                $youtube = textoEditorial('youtube_sub');
                // >>> Reemplazar el medio por una imagen o un vídeo local.
                $rutaNueva = $archivos->subirMedio($_FILES['media_sub'] ?? null);
                if ($rutaNueva !== null && $youtube !== '') throw new InvalidArgumentException('Selecciona solo un medio nuevo.');
                $medio = $youtube !== '' ? youtubeEditorial($youtube) : $rutaNueva;
                $rutasAnteriores = $mantenimiento->editarSubnoticia($idElemento, $idUsuario, textoEditorial('titulo_sub'), textoEditorial('texto_sub'), $medio);
                $mensaje = 'Subnoticia actualizada correctamente.';
                break;
            case 'eliminar_sub':
                $rutasAnteriores = $mantenimiento->eliminarSubnoticia($idElemento, $idUsuario);
                $mensaje = 'Subnoticia eliminada correctamente.';
                break;
            case 'eliminar_noticia':
                $rutasAnteriores = $mantenimiento->eliminarNoticia($noticiaObjetivo, $idUsuario);
                $mensaje = 'Noticia eliminada correctamente.';
                $retornoEdicion = BASE_URL . 'admin/adminmodificar/modificar.php?categoria=' . $categoria;
                break;
        }
        $archivos->limpiar($rutasAnteriores);
        unset($_SESSION['mensaje_error']);
        $_SESSION['mensaje'] = $mensaje;
    } catch (Throwable $error) {
        if ($rutaNueva !== null) $archivos->limpiar([$rutaNueva]);
        unset($_SESSION['mensaje']);
        $_SESSION['mensaje_error'] = $error instanceof InvalidArgumentException || $error instanceof DomainException
            ? $error->getMessage() : 'No se pudo completar el cambio. Los datos anteriores se conservan.';
        if (!($error instanceof InvalidArgumentException) && !($error instanceof DomainException)) error_log($error->getMessage());
    }
    header('Location: ' . $retornoEdicion, true, 303);
    exit;
}

header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
                                            header("Cache-Control: post-check=0, pre-check=0", false);
                                            header("Pragma: no-cache");
?>

<?php include ROOT_PATH . 'app/vistas/layout_privado_cabezera.php'; ?>
<html>
    <head>
    <link href="../../estilo/admin.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.0/Sortable.min.js"></script>
    </head>
<body>

<a class="admin-editor-return" href="<?= BASE_URL ?>usuario/usuarioadmin.php">Volver al panel de usuario</a>

                                        <div class="admin-tabs">
                                            <div class="admin-tab active" data-tab="noticia">Noticia</div>
                                            <div class="admin-tab" data-tab="sub">Subnoticias</div>
                                            <div class="admin-tab" data-tab="com">Comentarios</div>
                                        </div>

        <div class="admin-container">
            <div class="tab-content active" id="tab-noticia">             
            <h2>Seleccionar noticia</h2>
                                <?php
                                if(isset($_SESSION['mensaje'])){
                                    echo "<div class='mensaje-ok'>".escaparPortal($_SESSION['mensaje'])."</div>";
                                    unset($_SESSION['mensaje']);
                                }elseif(isset($_SESSION['mensaje_error'])){
                                        echo "<div class='mensaje-error'>".escaparPortal($_SESSION['mensaje_error'])."</div>";
                                        unset($_SESSION['mensaje_error']);
                                    }
                                ?>
                        <form method="GET">
                            <input type="hidden" name="categoria" value="<?= $categoria ?>">

                            <select name="noticia" onchange="this.form.submit()">
                                <option value="">-- Selecciona noticia --</option>

                                <?php while($n = mysqli_fetch_assoc($res_noticias)){ ?>
                                    <option value="<?= $n['Idnoticia'] ?>"
                                        <?= $noticiaSeleccionada == $n['Idnoticia'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($n['Titulo']) ?>
                                    </option>
                                <?php } ?>

                            </select>
                        </form>
                                                            <?php

                                                            /* VISITAS */
                                                            $resVisitas = mysqli_query($conn,"
                                                            SELECT visitas
                                                            FROM Noticias
                                                            WHERE Idnoticia='$noticiaSeleccionada'
                                                            ");

                                                            $visitas = mysqli_fetch_assoc($resVisitas)['visitas'] ?? 0;


                                                            /* COMENTARIOS */
                                                            $resComentarios = mysqli_query($conn,"
                                                            SELECT COUNT(*) total
                                                            FROM comentarios_noticias
                                                            WHERE Idnoticia='$noticiaSeleccionada'
                                                            ");

                                                            $comentarios = mysqli_fetch_assoc($resComentarios)['total'];


                                                            /* SUBNOTICIAS */
                                                            $resSub = mysqli_query($conn,"
                                                            SELECT COUNT(*) total
                                                            FROM subnoticias
                                                            WHERE Idnoticia='$noticiaSeleccionada'
                                                            ");

                                                            $subnoticias = mysqli_fetch_assoc($resSub)['total'];


                                                            /* REACCIONES */
                                                            $resReacciones = mysqli_query($conn,"
                                                            SELECT COUNT(*) total
                                                            FROM reacciones_comentarios rc
                                                            JOIN comentarios_noticias c
                                                            ON rc.Idcomentario = c.id
                                                            WHERE c.Idnoticia='$noticiaSeleccionada'
                                                            ");

                                                            $reacciones = mysqli_fetch_assoc($resReacciones)['total'];

                                                            ?>
                        <?php

                        if($noticiaSeleccionada){

                            $sql = mysqli_query($conn,"
                                SELECT * FROM Noticias
                                WHERE Idnoticia='$noticiaSeleccionada'
                                AND Idusuario='".$_SESSION['id']."'
                            ");

                            $noticia = mysqli_fetch_assoc($sql);

                            if($noticia){
                        ?>

                                        <h3>Modificar Noticia</h3>
                                                                        <div class="panel-estadisticas">

                                                                        <div class="stat-box">
                                                                        <span class="stat-icon">👁</span>
                                                                        <span class="stat-num"><?= $visitas ?></span>
                                                                        <span class="stat-label">Visitas</span>
                                                                        </div>

                                                                        <div class="stat-box">
                                                                        <span class="stat-icon">💬</span>
                                                                        <span class="stat-num"><?= $comentarios ?></span>
                                                                        <span class="stat-label">Comentarios</span>
                                                                        </div>

                                                                        <div class="stat-box">
                                                                        <span class="stat-icon">🧩</span>
                                                                        <span class="stat-num"><?= $subnoticias ?></span>
                                                                        <span class="stat-label">Subnoticias</span>
                                                                        </div>

                                                                        <div class="stat-box">
                                                                        <span class="stat-icon">❤️</span>
                                                                        <span class="stat-num"><?= $reacciones ?></span>
                                                                        <span class="stat-label">Reacciones</span>
                                                                        </div>

                                                                        </div>
                                                <form method="POST"
                                                    enctype="multipart/form-data">

                                                    <input type="hidden" name="csrf" value="<?= tokenPortal() ?>">
                                                    <input type="hidden" name="accion" value="actualizar_noticia">
                                                    <input type="hidden" name="idnoticia"
                                                    value="<?= $noticia['Idnoticia'] ?>">

                                                    <label>Título</label>
                                                    <input type="text" name="titulo"
                                                    value="<?= htmlspecialchars($noticia['Titulo']) ?>">

                                                    <!-- >>> Campos editoriales de la noticia -->
                                                    <label>Subtítulo</label>
                                                    <input name="subtitulo" maxlength="150" value="<?= htmlspecialchars($noticia['Descrititulo'] ?? '') ?>">
                                                    <label>Tipo de publicación</label>
                                                    <select name="tipo_contenido">
                                                        <?php foreach ([''=>'Sin clasificar','noticia'=>'Noticia','evaluacion'=>'Evaluación','retrospectiva'=>'Retrospectiva'] as $valor=>$etiqueta): ?>
                                                            <option value="<?= $valor ?>" <?= ($noticia['tipo_contenido'] ?? '') === $valor ? 'selected' : '' ?>><?= $etiqueta ?></option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                    <label>Texto</label>
                                                    <textarea name="texto" required><?= htmlspecialchars($noticia['Texto']) ?></textarea>
                                                    <?php
                                                        $res_foto = mysqli_query($conn,"
                                                            SELECT * FROM FotosP
                                                            WHERE Idnoticia='".$noticia['Idnoticia']."' ORDER BY IdFoto LIMIT 1
                                                        ");
                                                        $foto = mysqli_fetch_assoc($res_foto);
                                                        ?>

                                                        <!-- >>> Normalizar y escapar la foto antes de presentar la vista previa. -->
                                                        <?php $urlFoto = urlMedioObra($foto['Foton'] ?? null); ?>
                                                        <?php if($urlFoto !== null): ?>
                                                        <img src="<?= escaparPortal($urlFoto) ?>" width="200" alt="Portada">
                                                        <?php else: ?>
                                                        <p>Esta noticia no tiene imagen principal.</p>
                                                        <?php endif; ?>

                                                        <br><br>

                                                        <label><?= $foto ? 'Cambiar imagen' : 'Añadir imagen' ?></label>
                                                        <input type="file" name="imagen">

                                                        <br><br>

                                                        <button type="submit">Guardar cambios</button>

                                                </form>
                                                            <form method="POST" 
                                                                onsubmit="return confirm('¿Eliminar noticia completa?')">

                                                                <input type="hidden" name="csrf" value="<?= tokenPortal() ?>">
                                                    <input type="hidden" name="accion" value="eliminar_noticia">
                                                                <input type="hidden" name="idnoticia" value="<?= $noticia['Idnoticia'] ?>">

                                                                <button class="btn-eliminar">
                                                                    🗑 Eliminar noticia
                                                                </button>

                                                            </form>
                                                <?php 
                            }
                        }                   

                                                                $resSub = mysqli_query($conn,"
                                                            SELECT s.* FROM subnoticias s
                                                            WHERE s.Idnoticia='$noticiaSeleccionada'
                                                            ORDER BY CASE WHEN s.orden > 0 THEN 0 ELSE 1 END, CASE WHEN s.orden > 0 THEN s.orden ELSE s.Idsubnoticias END, s.Idsubnoticias
                                                        ");

                                                        if(mysqli_num_rows($resSub) == 0){
                                                               echo "<p class='sin-sub'>No hay subnoticias aún.</p>";
                                                                }
                                                ?>
        </div>
        <div class="tab-content" id="tab-sub">
            <h3>Subnoticias</h3>
            <!-- >>> Mensaje del guardado de orden y controles accesibles -->
            <p id="resultado-orden" role="status" aria-live="polite"></p>
            <?php echo '<div class="sub-grid" id="sortable-subnoticias">'; 
                     while($sub = mysqli_fetch_assoc($resSub)): ?>

                                  <form class="sub-box"
                                                        data-id="<?= $sub['Idsubnoticias'] ?>"
                                                        method="POST"
                                                        enctype="multipart/form-data">
                                    <input type="hidden" name="csrf" value="<?= tokenPortal() ?>">
                                                    <input type="hidden" name="accion" value="actualizar_sub">
                                    <input type="hidden" name="idsub" value="<?= $sub['Idsubnoticias'] ?>">

                                    <div class="orden-subnoticia">
                                        <button type="button" class="subir-sub" aria-label="Subir subnoticia">↑ Subir</button>
                                        <button type="button" class="bajar-sub" aria-label="Bajar subnoticia">↓ Bajar</button>
                                    </div>
                                    <label>Título</label>
                                    <input type="text" name="titulo_sub"
                                        value="<?= htmlspecialchars($sub['subtitulo']) ?>">

                                    <label>Texto</label>
                                    <textarea name="texto_sub"><?= htmlspecialchars($sub['descripcion']) ?></textarea>

                                    <label>Nuevo YouTube (ID o link)</label>
                                    <input type="text" name="youtube_sub">

                                    <!-- >>> Vista previa compartida de imagen, vídeo o YouTube -->
                                    <?php
                                    $resMedia = mysqli_query($conn, "SELECT foto FROM Subnoticiafoto WHERE Idsubnoticias='" . $sub['Idsubnoticias'] . "' ORDER BY nsfoto LIMIT 1");
                                    $media = mysqli_fetch_assoc($resMedia);
                                    ?>
                                    <div class="preview-media">
                                        <?php renderMedia($media['foto'] ?? null, $sub['subtitulo']); ?>
                                    </div>

                                    <label>O reemplazar el medio principal por una imagen o vídeo local</label>
                                    <input type="file" name="media_sub" accept=".jpg,.jpeg,.jfif,.png,.gif,.webp,.avif,.mp4,.webm,.ogg,.ogv">

                                    <button type="submit">Guardar subnoticia</button>

                                    <button type="submit"
                                            name="accion"
                                            value="eliminar_sub"
                                            formnovalidate
                                            onclick="return confirm('¿Eliminar subnoticia?')">
                                    Eliminar
                                    </button>

                                    </form>

                 <?php endwhile;
                 echo '</div>'; ?>

                 <h3>Agregar nueva subnoticia</h3>

                                            <form method="POST" enctype="multipart/form-data">

                                                <input type="hidden" name="csrf" value="<?= tokenPortal() ?>">
                                                    <input type="hidden" name="accion" value="crear_sub">
                                                <input type="hidden" name="idnoticia" value="<?= $noticiaSeleccionada ?>">

                                                <label>Título</label>
                                                <input type="text" name="titulo_sub" required>

                                                <label>Texto</label>
                                                <textarea name="texto_sub" required></textarea>

                                                <!-- >>> Alta de imágenes, vídeos locales y YouTube -->
                                                <label>Tipo</label>
                                                <div>
                                                    <label><input type="radio" name="tipo_sub" value="imagen" required> Imagen</label>
                                                    <label><input type="radio" name="tipo_sub" value="youtube"> YouTube</label>
                                                    <label><input type="radio" name="tipo_sub" value="video"> Vídeo local</label>
                                                </div>

                                                <label>Archivo de imagen o vídeo</label>
                                                <input type="file" name="media_sub" accept=".jpg,.jpeg,.jfif,.png,.gif,.webp,.avif,.mp4,.webm,.ogg,.ogv">

                                                <label>YouTube (ID o enlace)</label>
                                                <input type="text" name="youtube_sub">

                                                <button type="submit">Agregar subnoticia</button>

                                            </form>
       </div>
       <div class="tab-content" id="tab-com">             
                                        <h3>Comentarios</h3>

                                        <?php
                                        $resCom = mysqli_query($conn,"
                                            SELECT * FROM comentarios_noticias
                                            WHERE Idnoticia='$noticiaSeleccionada'
                                            AND parent_id IS NULL
                                            ORDER BY fecha DESC
                                        ");

                                        while($com = mysqli_fetch_assoc($resCom)){
                                        ?>

                                        <div style="border:1px solid #ccc;padding:10px;margin:10px 0;">

                                        <strong><?= htmlspecialchars($com['nombre'] ?? '', ENT_QUOTES, 'UTF-8') ?></strong>
                                        <p><?= nl2br(htmlspecialchars($com['comentario'] ?? '', ENT_QUOTES, 'UTF-8')) ?></p>

                                        <form method="POST" style="display:inline;">
                                            <input type="hidden" name="csrf" value="<?= tokenPortal() ?>">
                                                    <input type="hidden" name="accion" value="eliminar_completo">
                                            <input type="hidden" name="idcom" value="<?= $com['id'] ?>">
                                            <button onclick="return confirm('¿Eliminar comentario y todas sus respuestas?')">
                                                Eliminar comentario completo
                                            </button>
                                        </form>

                                        <?php
                                            // Cargar respuestas
                                            $resResp = mysqli_query($conn,"
                                                SELECT * FROM comentarios_noticias
                                                WHERE parent_id='".$com['id']."'
                                            ");

                                            while($resp = mysqli_fetch_assoc($resResp)){
                                        ?>
                                                <div style="margin-left:40px;border-left:3px solid #ddd;padding-left:10px;">

                                                    <strong><?= htmlspecialchars($resp['nombre'] ?? '', ENT_QUOTES, 'UTF-8') ?></strong>
                                                    <p><?= nl2br(htmlspecialchars($resp['comentario'] ?? '', ENT_QUOTES, 'UTF-8')) ?></p>

                                                    <form method="POST" style="display:inline;">
                                                        <input type="hidden" name="csrf" value="<?= tokenPortal() ?>">
                                                    <input type="hidden" name="accion" value="eliminar_respuesta">
                                                        <input type="hidden" name="idcom" value="<?= $resp['id'] ?>">
                                                        <button onclick="return confirm('¿Eliminar esta respuesta?')">
                                                            Eliminar respuesta
                                                        </button>
                                                    </form>

                                                </div>
                                        <?php
                                            }
                                        ?>
                                        </div>

                                        <?php } ?>
            </div>

                                                 
                       <?php
                                                   
                        mysqli_close($conn);
                        include ROOT_PATH . 'app/vistas/layout_privado_pie.php';
                        ?>
            </div>  
        </body>
                            <script>

                            window.APP = {
                                baseUrl: "<?= BASE_URL ?>",
                                usuario: <?= json_encode($_SESSION['id'] ?? null) ?>,
                                noticia: <?= json_encode($noticiaSeleccionada ?? null) ?>,
                                categoria: <?= json_encode($categoria ?? null) ?>,
                                csrf: <?= json_encode(tokenPortal()) ?>
                            };

                            <?php
                            require_once ROOT_PATH.'js/modificar.js';
                            ?>
                            </script>
    </html>

