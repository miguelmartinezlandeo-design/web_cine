<?php
// >>> Controlador de entrada del editor editorial.
require_once __DIR__ . '/../../php/config.php';
require_once ROOT_PATH . 'php/entrada_salida.php';
iniciarSesionPortal();
if (!defined('EN_ADMIN')) define('EN_ADMIN', true);

$idUsuario = exigirSesionPortal();
$categoria = exigirEnteroPortal($_GET['categoria'] ?? null);
$seleccion = $_GET['noticia'] ?? '';
$noticiaSeleccionada = $seleccion === '' ? 0 : exigirEnteroPortal($seleccion, 0);
exigirCategoriaEditorial($conn, $idUsuario, $categoria);

// >>> Mantener la seguridad y las transacciones en el controlador.
require __DIR__ . '/acciones.php';
require __DIR__ . '/datos.php';
require_once ROOT_PATH . 'php/media.php';

header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Cache-Control: post-check=0, pre-check=0', false);
header('Pragma: no-cache');

require __DIR__ . '/vista.php';
mysqli_close($conn);
