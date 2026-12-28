<?php
// >>> Entrada web del usuario para crear una publicación

require_once __DIR__ . '/../../php/config.php';
iniciarSesionPortal();
require_once __DIR__ . '/../contenido/dominio/TipoPublicacion.php';
require_once __DIR__ . '/../contenido/puertos/RepositorioPublicaciones.php';
require_once __DIR__ . '/../contenido/aplicacion/CrearPublicacion.php';
require_once __DIR__ . '/../contenido/infraestructura/MySqlRepositorioPublicaciones.php';

use App\Contenido\Aplicacion\CrearPublicacion;
use App\Contenido\Infraestructura\MySqlRepositorioPublicaciones;

if (empty($_SESSION['id']) || empty($_SESSION['usuario'])) {
    header('Location: ' . BASE_URL . 'usuario/usuario.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Método no permitido');
}

// >>> Validar la solicitud y el archivo recibido
exigirTokenPortal($_POST['csrf'] ?? null);
$categoria = (int) ($_POST['categoria'] ?? 0);
exigirCategoriaEditorial($conn, (int) $_SESSION['id'], $categoria);
$tipoContenido = is_string($_POST['tipo_contenido'] ?? null) ? $_POST['tipo_contenido'] : '';
$titulo = trim(is_string($_POST['titulo'] ?? null) ? $_POST['titulo'] : '');
$subtitulo = trim(is_string($_POST['subtitulo'] ?? null) ? $_POST['subtitulo'] : '');
$texto = trim(is_string($_POST['textoarea'] ?? null) ? $_POST['textoarea'] : '');
$imagen = $_FILES['imagen'] ?? null;
$extPermitidas = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'avif', 'jfif'];
$ext = strtolower(pathinfo(is_array($imagen) ? ($imagen['name'] ?? '') : '', PATHINFO_EXTENSION));

if (!is_array($imagen) || ($imagen['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK
    || !in_array($ext, $extPermitidas, true)) {
    http_response_code(400);
    exit('Selecciona una imagen válida.');
}

// >>> Guardar la imagen y ejecutar el caso de uso
$directorio = $_SERVER['DOCUMENT_ROOT'] . '/ov1/imagen/fotoserieypelis/';
$nombreFinal = uniqid('noticia_', true) . '.' . $ext;
$rutaFisica = $directorio . $nombreFinal;
$rutaBaseDatos = '/imagen/fotoserieypelis/' . $nombreFinal;

if (!move_uploaded_file($imagen['tmp_name'], $rutaFisica)) {
    http_response_code(500);
    exit('No se pudo guardar la imagen.');
}

try {
    $repositorio = new MySqlRepositorioPublicaciones($conn);
    $crearPublicacion = new CrearPublicacion($repositorio);
    $idNoticia = $crearPublicacion->ejecutar(
        $categoria,
        (int) $_SESSION['id'],
        $tipoContenido,
        $titulo,
        $subtitulo,
        $texto,
        $rutaBaseDatos
    );
} catch (InvalidArgumentException $error) {
    unlink($rutaFisica);
    http_response_code(400);
    exit($error->getMessage());
} catch (DomainException $error) {
    unlink($rutaFisica);
    http_response_code(400);
    exit($error->getMessage());
} catch (Throwable $error) {
    unlink($rutaFisica);
    error_log($error->getMessage());
    http_response_code(500);
    exit('No se pudo guardar la publicación. Comprueba que la migración esté aplicada.');
}

// >>> Continuar con las subnoticias
$idCodificado = base64_encode($idNoticia);
header('Location: ' . BASE_URL . 'app/paginas/subnoticiagregar.php?id=' . $idCodificado);
exit;
?>
