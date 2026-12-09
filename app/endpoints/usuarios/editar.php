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

// Solo administradores pueden editar usuarios.
if (
    ($_SESSION['rol'] ?? null) !== 'Administrador'
    || empty($_SESSION['id_usuario'])
) {
    responderJson(403, [
        'success' => false,
        'mensaje' => 'No tienes permiso para editar usuarios.'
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

// Validar ID.
$id = filter_var(
    $_POST['id_usuario'] ?? null,
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1]]
);

if ($id === false || $id === null) {
    responderJson(400, [
        'success' => false,
        'mensaje' => 'El identificador del usuario no es válido.'
    ]);
}

require_once dirname(__DIR__, 2) . '/models/Conexion.php';
require_once dirname(__DIR__, 2) . '/controllers/UsuariosController.php';

try {

    $conexion = new Conexion();
    $conn = $conexion->conectar();

    $controller = new UsuariosController($conn);

    $resultado = $controller->editar(
        (int) $id,
        $_POST
    );

    responderJson(
        !empty($resultado['success']) ? 200 : 422,
        $resultado
    );

} catch (Throwable $e) {

    error_log('Endpoint editar usuario: ' . $e->getMessage());

    responderJson(500, [
        'success' => false,
        'mensaje' => 'Ocurrió un error interno al actualizar el usuario.'
    ]);
}