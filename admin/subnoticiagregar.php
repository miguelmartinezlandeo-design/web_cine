<?php
// >>> Mantener la ruta administrativa y compartir la página de subnoticias.
require_once __DIR__ . '/../php/config.php';
if (!defined('EN_ADMIN')) define('EN_ADMIN', true);

$rutaProcesarSubnoticia = BASE_URL . 'admin/grabarnuevosubnoticia1.php';
require ROOT_PATH . 'app/paginas/compartidas/subnoticiagregar.php';
