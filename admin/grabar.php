<?php
// >>> Mantener la ruta administrativa y compartir la página de alta.
require_once __DIR__ . '/../php/config.php';
if (!defined('EN_ADMIN')) define('EN_ADMIN', true);

$rutaProcesarPublicacion = BASE_URL . 'admin/grabarnuevo1.php';
require ROOT_PATH . 'app/paginas/compartidas/grabar.php';
