<?php
// >>> Procesar acciones editoriales antes de cargar la vista.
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
            require_once ROOT_PATH . 'php/mantenimiento_editorial.php';
            $tipoBorrado = $accion === 'eliminar_completo'
                ? App\Contenido\Dominio\TipoEliminacionComentario::COMENTARIO
                : App\Contenido\Dominio\TipoEliminacionComentario::RESPUESTA;
            eliminarArbolComentariosEditorial($conn)->ejecutar($noticiaObjetivo, $idElemento, $idUsuario, $tipoBorrado);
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
