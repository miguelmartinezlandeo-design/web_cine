<?php


require_once '../php/config.php';
iniciarSesionPortal();
    

$error="";

// >>> Volver a una ficha concreta cuando el login se inició desde sus críticas
$obraDestino = is_string($_GET['obra'] ?? null) ? filter_var($_GET['obra'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 2147483647]]) : false;

// >>> Autenticación común, con regeneración de sesión y token de formulario.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!tokenPortalValido($_POST['csrf'] ?? null)) {
        http_response_code(403);
        $error = 'Solicitud no válida. Vuelve a iniciar sesión.';
    } elseif (autenticarPortal($conn, $_POST['usuario'] ?? '', $_POST['contrasena'] ?? '')) {
        if ($obraDestino !== false) {
            header('Location: ' . BASE_URL . 'obra.php?id=' . $obraDestino . '#criticas');
            exit;
        }
        header('Location: ' . BASE_URL . "usuario/usuarioadmin.php");
        exit;
    } else {
        $error = 'Usuario o contraseña incorrectos';
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Iniciar sesión | Saint Cine</title>
<link rel="stylesheet" href="<?= BASE_URL ?>estilo/usuario.css?v=<?= filemtime(ROOT_PATH . 'estilo/usuario.css') ?>">
</head>
<body class="pagina-acceso">
<?php include (__DIR__.'/../app/vistas/cabecera.php'); ?>

<!-- >>> Acceso con imagen y formulario -->
<main class="acceso" id="contenido">
    <div class="acceso-imagen" aria-hidden="true"></div>
    <section class="acceso-tarjeta" aria-labelledby="titulo-acceso">
        <p class="acceso-marca">SAINT <span>CINE</span></p>
        <h1 id="titulo-acceso">Iniciar sesión</h1>
        <p class="acceso-intro">Entra en tu cuenta para participar en Saint Cine.</p>
        <?php if ($error): ?>
            <p class="error-msg" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
        <?php endif; ?>
        <form method="post" class="acceso-formulario">
            <input type="hidden" name="csrf" value="<?= tokenPortal() ?>">
            <label for="usuario">Usuario</label>
            <input id="usuario" type="text" name="usuario" maxlength="30" autocomplete="username">
            <label for="contrasena">Contraseña</label>
            <input id="contrasena" type="password" name="contrasena" maxlength="50" autocomplete="current-password">
            <div class="acceso-botones">
                <input type="submit" value="Entrar">
                <input type="reset" value="Borrar">
            </div>
        </form>
        <p class="acceso-alternativa">¿Tienes una invitación? <a href="registro.php">Crear usuario</a></p>
    </section>
</main>
<?php include (__DIR__.'/../app/vistas/pie.php'); ?>
