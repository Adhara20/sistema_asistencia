<?php

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

header('Content-Type: application/json; charset=utf-8');

function responderJson(int $status, array $data): void
{
    http_response_code($status);

    echo json_encode(
        $data,
        JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE
    );

    exit;
}

$idUsuario = filter_var(
    $_SESSION['id_usuario'] ?? null,
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1]]
);

$rol = $_SESSION['rol'] ?? null;

if (
    $idUsuario === false
    || !in_array(
        $rol,
        ['Empleado', 'Administrador', 'Registradora'],
        true
    )
) {
    responderJson(403, [
        'success' => false,
        'mensaje' => 'No tienes permiso para realizar esta acción.'
    ]);
}

// Solo POST.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    responderJson(405, [
        'success' => false,
        'mensaje' => 'Método no permitido.'
    ]);
}

// Validar CSRF.
$csrfSession = (string) ($_SESSION['csrf_token'] ?? '');
$csrfRequest = (string) ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');

if (
    $csrfSession === ''
    || $csrfRequest === ''
    || !hash_equals($csrfSession, $csrfRequest)
) {
    responderJson(403, [
        'success' => false,
        'mensaje' => 'La sesión expiró o la solicitud no es válida.'
    ]);
}

require_once dirname(__DIR__, 2) . '/models/Conexion.php';
require_once dirname(__DIR__, 2) . '/controllers/UsuariosController.php';

try {

    $conexion = new Conexion();
    $conn = $conexion->conectar();

    $controller = new UsuariosController($conn);

    $resultado = $controller->cambiarPassword(
        (int) $idUsuario,
        $_POST
    );

    responderJson(
        !empty($resultado['success']) ? 200 : 422,
        $resultado
    );

} catch (Throwable $e) {

    error_log('Endpoint actualizar contraseña: ' . $e->getMessage());

    responderJson(500, [
        'success' => false,
        'mensaje' => 'Ocurrió un error interno al actualizar la contraseña.'
    ]);
}