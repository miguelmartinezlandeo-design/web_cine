<?php


require_once __DIR__ . '/../../php/config.php';
iniciarSesionPortal();

$error="";

// >>> Autenticación común, con regeneración de sesión y token de formulario.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!tokenPortalValido($_POST['csrf'] ?? null)) {
        http_response_code(403);
        $error = 'Solicitud no válida. Vuelve a iniciar sesión.';
    } elseif (autenticarPortal($conn, $_POST['usuario'] ?? '', $_POST['contrasena'] ?? '')) {
        header('Location: ' . BASE_URL . "app/paginas/usuarioadmin.php");
        exit;
    } else {
        $error = 'Usuario o contraseña incorrectos';
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8" name="viewport" content="width=device-width, initial-scale=1.0">
<title>Mi primer usuario</title>
<link rel="stylesheet" href="<?= BASE_URL ?>estilo/estilo1.css?v=6">
</head>

<body>
    <div class="Table">
        <?php
                    include ROOT_PATH . 'app/vistas/cabecera.php';
        ?>
        <div class="wrapper">
                <div class="main-content">
                    <div class="login-box"> 
                                    <h2>Login</h2>

                            <?php if($error): ?>
                            <p style="color:red;"><?php echo $error; ?></p>
                            <?php endif; ?>

                                <form method="post">
                                    <input type="hidden" name="csrf" value="<?= tokenPortal() ?>">
                                    
                                      <label>  Usuario   : </label><br><input type="text" name="usuario" maxlength="30"><br>
                                      <label>  Contraseña   :</label><br><input type="password" name="contrasena" maxlength="50"><br>
                                            <div class="botones-login">
                                                <input type="submit" value="Enviar">
                                                <input type="reset" value="Borrar">
                                            </div>
                                </form>
                    </div>
                </div>
              <?php
                            include ROOT_PATH . 'app/vistas/pie.php';

                ?>
        </div>
    </div>

</body>
</html>
