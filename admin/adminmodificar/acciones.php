<?php
// >>> Procesar acciones editoriales antes de cargar la vista.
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
