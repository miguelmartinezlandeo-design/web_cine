<?php
session_start();
require_once __DIR__ . '/../../php/config.php';

if (empty($_SESSION['id']) || empty($_SESSION['usuario'])) {
    header("Location: " . BASE_URL . "usuario/usuario.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Método no permitido');
}

// >>> Validar datos de la publicación
$categoria = (int) ($_POST['categoria'] ?? 0);
$tipoContenido = $_POST['tipo_contenido'] ?? '';
$tiposPermitidos = ['noticia', 'evaluacion', 'retrospectiva'];
$titulo = trim($_POST['titulo'] ?? '');
$subtitulo = trim($_POST['subtitulo'] ?? '');
$texto = trim($_POST['textoarea'] ?? '');
$imagen = $_FILES['imagen'] ?? null;

if ($categoria <= 0 || !in_array($tipoContenido, $tiposPermitidos, true)
    || $titulo === '' || $subtitulo === '' || $texto === '') {
    http_response_code(400);
    exit('Completa los datos de la publicación.');
}

$extPermitidas = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'avif', 'jfif'];
$ext = strtolower(pathinfo($imagen['name'] ?? '', PATHINFO_EXTENSION));
if (!$imagen || $imagen['error'] !== UPLOAD_ERR_OK || !in_array($ext, $extPermitidas, true)) {
    http_response_code(400);
    exit('Selecciona una imagen válida.');
}

// >>> Buscar la categoría asignada al usuario
$consultaCategoria = $conn->prepare(
    'SELECT v.Idcategoria
     FROM Visualizacion v
     JOIN Categorias c ON c.Idcategoria = v.Idcategoria1
     WHERE c.Idcategoriap = ? AND v.Idusuario = ?
     ORDER BY v.Idcategoria
     LIMIT 1'
);
$idUsuario = (int) $_SESSION['id'];
$consultaCategoria->bind_param('ii', $categoria, $idUsuario);
$consultaCategoria->execute();
$resultadoCategoria = $consultaCategoria->get_result();
$filaCategoria = $resultadoCategoria->fetch_assoc();
$consultaCategoria->close();

if (!$filaCategoria) {
    http_response_code(400);
    exit('No hay una categoría disponible para esta cuenta.');
}

// >>> Crear la noticia con su tipo
$insertar = $conn->prepare(
    'INSERT INTO Noticias (Idcategoria, Titulo, Descrititulo, Texto, Idusuario, tipo_contenido)
     VALUES (?, ?, ?, ?, ?, ?)'
);
$idVisualizacion = (int) $filaCategoria['Idcategoria'];
$insertar->bind_param('isssis', $idVisualizacion, $titulo, $subtitulo, $texto, $idUsuario, $tipoContenido);

if (!$insertar->execute()) {
    http_response_code(500);
    exit('No se pudo guardar la noticia. Comprueba que la migración esté aplicada.');
}

$idNoticia = (int) $insertar->insert_id;
$insertar->close();

// >>> Guardar la imagen principal
$directorio = $_SERVER['DOCUMENT_ROOT'] . '/ov1/imagen/fotoserieypelis/';
$nombreFinal = uniqid('noticia_', true) . '.' . $ext;
$rutaFisica = $directorio . $nombreFinal;
$rutaBaseDatos = '/imagen/fotoserieypelis/' . $nombreFinal;

if (!move_uploaded_file($imagen['tmp_name'], $rutaFisica)) {
    http_response_code(500);
    exit('No se pudo guardar la imagen.');
}

$insertarFoto = $conn->prepare('INSERT INTO FotosP (Idnoticia, Foton) VALUES (?, ?)');
$insertarFoto->bind_param('is', $idNoticia, $rutaBaseDatos);
if (!$insertarFoto->execute()) {
    unlink($rutaFisica);
    http_response_code(500);
    exit('No se pudo guardar la imagen de la noticia.');
}
$insertarFoto->close();

// >>> Continuar con las subnoticias
$idCodificado = base64_encode($idNoticia);
header('Location: ' . BASE_URL . 'app/paginas/subnoticiagregar.php?id=' . $idCodificado);
exit;
?>
