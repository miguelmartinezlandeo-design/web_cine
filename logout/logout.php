<?php
// >>> Cerrar la sesión y eliminar su cookie del navegador.
require_once __DIR__ . '/../php/acceso.php';
iniciarSesionPortal();
$_SESSION = [];
$cookie = session_get_cookie_params();
setcookie(session_name(), '', time() - 3600, $cookie['path'], $cookie['domain'], $cookie['secure'], $cookie['httponly']);
session_destroy();
header('Location: /ov1/index.php');
exit;
