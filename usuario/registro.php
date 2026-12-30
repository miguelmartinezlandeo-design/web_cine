<?php


require_once '../php/config.php';
iniciarSesionPortal();

$error="";
$ok="";


// >>> El registro requiere invitación activa y no concede privilegios editoriales.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!tokenPortalValido($_POST['csrf'] ?? null)) {
        http_response_code(403);
        $error = 'Solicitud no válida.';
    } else {
        $campos = [];
        foreach (['codigo','alias','nombre','apellido','email','password'] as $campo) {
            $valor = $_POST[$campo] ?? '';
            $campos[$campo] = is_string($valor) ? ($campo === 'password' ? $valor : trim($valor)) : '';
        }
        $conn->begin_transaction();
        try {
            $invitacion = $conn->query('SELECT codigo FROM codigo_invitacion WHERE activo=1 ORDER BY id DESC LIMIT 1 FOR SHARE')->fetch_assoc();
            if (!$invitacion || $campos['codigo'] === '' || !hash_equals($invitacion['codigo'], $campos['codigo'])) {
                throw new InvalidArgumentException('Código de invitación incorrecto');
            }
            if ($campos['alias'] === '' || mb_strlen($campos['alias']) > 30 || strlen($campos['password']) > 72 || mb_strlen($campos['password']) < 8 || mb_strlen($campos['password']) > 50 || mb_strlen($campos['nombre']) > 255 || mb_strlen($campos['apellido']) > 255 || mb_strlen($campos['email']) > 255 || ($campos['email'] !== '' && !filter_var($campos['email'], FILTER_VALIDATE_EMAIL))) {
                throw new InvalidArgumentException('Revisa los datos. La contraseña debe tener entre 8 y 50 caracteres.');
            }
            $consulta = $conn->prepare('SELECT Idusuario FROM Usuarios WHERE Alias=? FOR UPDATE');
            $consulta->bind_param('s', $campos['alias']);
            if (!$consulta->execute()) throw new RuntimeException('No se pudo revisar el alias.');
            $existe = $consulta->get_result()->num_rows > 0;
            $consulta->close();
            if ($existe) throw new InvalidArgumentException('Ese alias ya está registrado.');
            $hash = password_hash($campos['password'], PASSWORD_DEFAULT);
            $consulta = $conn->prepare('INSERT INTO Usuarios (Alias,Nombre,Apellidos,email,contrasena) VALUES (?,?,?,?,?)');
            $consulta->bind_param('sssss', $campos['alias'], $campos['nombre'], $campos['apellido'], $campos['email'], $hash);
            if (!$consulta->execute()) throw new RuntimeException('No se pudo crear el usuario.');
            $consulta->close();
            $conn->commit();
            $ok = 'Usuario creado correctamente';
        } catch (InvalidArgumentException $fallo) {
            $conn->rollback();
            $error = $fallo->getMessage();
        } catch (mysqli_sql_exception $fallo) {
            $conn->rollback();
            if ((int) $fallo->getCode() === 1062) {
                $error = 'Ese alias ya está registrado.';
            } else {
                error_log($fallo->getMessage());
                $error = 'No se pudo crear el usuario. Inténtalo de nuevo.';
            }
        } catch (Throwable $fallo) {
            $conn->rollback();
            error_log($fallo->getMessage());
            $error = 'No se pudo crear el usuario. Inténtalo de nuevo.';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Crear usuario | Saint Cine</title>
<link rel="stylesheet" href="<?= BASE_URL ?>estilo/usuario.css?v=<?= filemtime(ROOT_PATH . 'estilo/usuario.css') ?>">
</head>
<body class="pagina-acceso">
<?php include (__DIR__.'/../app/vistas/cabecera.php'); ?>

<!-- >>> Registro con imagen y formulario -->
<main class="acceso acceso-registro" id="contenido">
    <div class="acceso-imagen" aria-hidden="true"></div>
    <section class="acceso-tarjeta" aria-labelledby="titulo-registro">
        <p class="acceso-marca">SAINT <span>CINE</span></p>
        <h1 id="titulo-registro">Crear usuario</h1>
        <p class="acceso-intro">Utiliza tu invitación para crear una cuenta.</p>
        <?php if ($error): ?>
            <p class="error-msg" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
        <?php endif; ?>
        <?php if ($ok): ?>
            <p class="ok-msg" role="status"><?= htmlspecialchars($ok, ENT_QUOTES, 'UTF-8') ?></p>
        <?php endif; ?>
        <form method="post" class="acceso-formulario">
            <input type="hidden" name="csrf" value="<?= tokenPortal() ?>">
            <label for="codigo">Código de invitación</label>
            <input id="codigo" type="text" name="codigo" required>
            <label for="alias">Alias</label>
            <input id="alias" type="text" name="alias" autocomplete="username" required>
            <label for="nombre">Nombre</label>
            <input id="nombre" type="text" name="nombre" autocomplete="given-name">
            <label for="apellido">Apellidos</label>
            <input id="apellido" type="text" name="apellido" autocomplete="family-name">
            <label for="email">Email</label>
            <input id="email" type="email" name="email" autocomplete="email">
            <label for="password">Contraseña</label>
            <input id="password" type="password" name="password" autocomplete="new-password" required>
            <div class="acceso-botones">
                <input type="submit" value="Crear usuario">
                <input type="reset" value="Borrar">
            </div>
        </form>
        <p class="acceso-alternativa">¿Ya tienes cuenta? <a href="usuario.php">Iniciar sesión</a></p>
    </section>
</main>
<?php include (__DIR__.'/../app/vistas/pie.php'); ?>
