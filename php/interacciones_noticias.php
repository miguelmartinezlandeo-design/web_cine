<?php
require_once __DIR__ . '/acceso.php';
require_once __DIR__ . '/../app/contenido/dominio/FiltroComentarios.php';
require_once __DIR__ . '/../app/contenido/puertos/RepositorioInteraccionesNoticias.php';
require_once __DIR__ . '/../app/contenido/aplicacion/InteraccionesNoticias.php';
require_once __DIR__ . '/../app/contenido/infraestructura/MySqlInteraccionesNoticias.php';

use App\Contenido\Aplicacion\InteraccionesNoticias;
use App\Contenido\Infraestructura\MySqlInteraccionesNoticias;

// >>> Identidad anónima del navegador compartida con el detalle de noticia.
function visitantePortal(): array
{
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    if (!is_string($ip) || !filter_var($ip, FILTER_VALIDATE_IP)) {
        throw new InvalidArgumentException('Dirección de visitante no válida.');
    }

    $cookie = $_COOKIE['usuario_unico'] ?? '';
    // Conservar los identificadores válidos emitidos por la versión anterior.
    if (!is_string($cookie) || !preg_match('/^(?:user_[a-f0-9]{13}\.[0-9]{8}|[a-f0-9]{64})$/D', $cookie)) {
        $cookie = bin2hex(random_bytes(32));
        setcookie('usuario_unico', $cookie, [
            'expires' => time() + 86400 * 30,
            'path' => '/',
            'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        $_COOKIE['usuario_unico'] = $cookie;
    }
    return ['ip' => $ip, 'cookie_id' => $cookie];
}

function interaccionesNoticias(mysqli $conn): InteraccionesNoticias
{
    return new InteraccionesNoticias(new MySqlInteraccionesNoticias($conn));
}

// >>> El formato del formulario se comprueba antes de llamar a la aplicación.
function enteroInteraccion(string $campo, bool $opcional = false): ?int
{
    $valor = $_POST[$campo] ?? '';
    if ($opcional && $valor === '') return null;
    if ((!is_string($valor) && !is_int($valor)) || filter_var($valor, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 2147483647]]) === false) {
        throw new InvalidArgumentException('Identificador no válido.');
    }
    return (int) $valor;
}

function textoInteraccion(string $campo): string
{
    $valor = $_POST[$campo] ?? '';
    if (!is_string($valor)) throw new InvalidArgumentException('Datos del formulario no válidos.');
    return $valor;
}

function responderInteraccion(array $datos, int $codigo = 200): void
{
    http_response_code($codigo);
    echo json_encode($datos, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

// >>> Todas las escrituras públicas usan POST, sesión anónima y token CSRF.
function procesarInteraccion(callable $accion): void
{
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        header('Allow: POST');
        responderInteraccion(['status' => 'error', 'msg' => 'Método no permitido.'], 405);
    }
    iniciarSesionPortal();
    if (!tokenPortalValido($_POST['csrf'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) {
        responderInteraccion(['status' => 'error', 'msg' => 'Solicitud no autorizada. Recarga la página.'], 403);
    }
    session_write_close();

    try {
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
        require __DIR__ . '/config.php';
        responderInteraccion($accion($conn, visitantePortal()));
    } catch (InvalidArgumentException $error) {
        responderInteraccion(['status' => 'error', 'msg' => $error->getMessage()], 400);
    } catch (DomainException $error) {
        responderInteraccion(['status' => 'error', 'msg' => $error->getMessage()], 422);
    } catch (Throwable $error) {
        error_log($error->getMessage());
        responderInteraccion(['status' => 'error', 'msg' => 'No se pudo guardar la interacción.'], 500);
    }
}
