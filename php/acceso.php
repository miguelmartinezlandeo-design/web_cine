<?php
// >>> Sesión, autenticación y permisos compartidos por las entradas web
function iniciarSesionPortal(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start([
            'use_strict_mode' => 1,
            'use_only_cookies' => 1,
            'cookie_httponly' => true,
            'cookie_samesite' => 'Lax',
            'cookie_secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        ]);
    }
}

function usuarioPortal(): ?int
{
    return !empty($_SESSION['id']) && !empty($_SESSION['usuario']) ? (int) $_SESSION['id'] : null;
}

function exigirSesionPortal(): int
{
    iniciarSesionPortal();
    $id = usuarioPortal();
    if ($id === null) {
        header('Location: ' . BASE_URL . 'usuario/usuario.php');
        exit;
    }
    header('Cache-Control: no-store');
    return $id;
}

function autenticarPortal(mysqli $conn, $alias, $clave): bool
{
    if (!is_string($alias) || !is_string($clave) || $clave === '') return false;
    $alias = trim($alias);
    $consulta = $conn->prepare('SELECT Idusuario,Alias,Nombre,Apellidos,contrasena FROM Usuarios WHERE Alias=?');
    $consulta->bind_param('s', $alias);
    $consulta->execute();
    $resultado = $consulta->get_result();
    $usuario = $resultado->num_rows === 1 ? $resultado->fetch_assoc() : null;
    $consulta->close();
    if (!$usuario || !password_verify($clave, $usuario['contrasena'])) return false;
    session_regenerate_id(true);
    $_SESSION = [
        'id' => (int) $usuario['Idusuario'], 'usuario' => $usuario['Alias'],
        'nombre' => $usuario['Nombre'], 'apellido' => $usuario['Apellidos'],
    ];
    return true;
}

// >>> Token compartido por los formularios editoriales y de cuenta
function tokenPortal(): string
{
    $_SESSION['csrf_portal'] ??= bin2hex(random_bytes(32));
    return $_SESSION['csrf_portal'];
}
function tokenPortalValido($token): bool
{
    return is_string($token) && isset($_SESSION['csrf_portal']) && hash_equals($_SESSION['csrf_portal'], $token);
}
function exigirTokenPortal($token): void
{
    if (!tokenPortalValido($token)) {
        http_response_code(403);
        exit('Solicitud no autorizada. Vuelve a abrir el formulario.');
    }
}

function esResponsablePortal(mysqli $conn, int $usuario): bool
{
    $consulta = $conn->prepare("SELECT 1 FROM Privilegios WHERE Idusuario=? AND privilegio='Responsable' LIMIT 1");
    $consulta->bind_param('i', $usuario);
    $consulta->execute();
    $permitido = $consulta->get_result()->num_rows > 0;
    $consulta->close();
    return $permitido;
}

// >>> Crear noticias requiere permiso de categoría y una asignación de Visualizacion
function categoriasEditoriales(mysqli $conn, int $usuario): array
{
    $consulta = $conn->prepare("SELECT DISTINCT cp.Idcategoriap, cp.nombre FROM Categoriaprincipal cp
        JOIN Privilegios p ON p.Idcategoria=cp.Idcategoriap
        JOIN Categorias c ON c.Idcategoriap=cp.Idcategoriap
        JOIN Visualizacion v ON v.Idcategoria1=c.Idcategoria AND v.Idusuario=p.Idusuario
        WHERE p.Idusuario=? AND p.privilegio IN ('CrearNoticia','Responsable') ORDER BY cp.nombre");
    $consulta->bind_param('i', $usuario);
    $consulta->execute();
    $categorias = $consulta->get_result()->fetch_all(MYSQLI_ASSOC);
    $consulta->close();
    return $categorias;
}
function exigirCategoriaEditorial(mysqli $conn, int $usuario, int $categoria): void
{
    if (!in_array($categoria, array_map('intval', array_column(categoriasEditoriales($conn, $usuario), 'Idcategoriap')), true)) {
        http_response_code(403);
        exit('No tienes permiso editorial para esta categoría.');
    }
}

// >>> La edición de noticias y sus elementos exige autoría y permiso vigente
function noticiaEditablePortal(mysqli $conn, int $usuario, int $noticia, ?int $categoria = null): bool
{
    $consulta = $conn->prepare("SELECT 1 FROM Noticias n JOIN Visualizacion v ON v.Idcategoria=n.Idcategoria
        JOIN Categorias c ON c.Idcategoria=v.Idcategoria1 JOIN Privilegios p ON p.Idcategoria=c.Idcategoriap AND p.Idusuario=n.Idusuario
        WHERE n.Idnoticia=? AND n.Idusuario=? AND p.privilegio IN ('CrearNoticia','Responsable')
        AND (? IS NULL OR c.Idcategoriap=?) LIMIT 1");
    $consulta->bind_param('iiii', $noticia, $usuario, $categoria, $categoria);
    $consulta->execute();
    $permitido = $consulta->get_result()->num_rows > 0;
    $consulta->close();
    return $permitido;
}
function noticiaDeElementoPortal(mysqli $conn, string $tipo, int $id): int
{
    $sql = $tipo === 'sub' ? 'SELECT Idnoticia FROM subnoticias WHERE Idsubnoticias=?' : 'SELECT Idnoticia FROM comentarios_noticias WHERE id=?';
    $consulta = $conn->prepare($sql);
    $consulta->bind_param('i', $id);
    $consulta->execute();
    $fila = $consulta->get_result()->fetch_row();
    $consulta->close();
    return (int) ($fila[0] ?? 0);
}
function exigirNoticiaEditable(mysqli $conn, int $usuario, int $noticia, ?int $categoria = null): void
{
    if (!noticiaEditablePortal($conn, $usuario, $noticia, $categoria)) {
        http_response_code(403);
        exit('No tienes permiso para modificar esta publicación.');
    }
}
