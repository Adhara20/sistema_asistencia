<?php
/**
 *Solo administradores. Modifica datos -> POST + CSRF.
 */

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'mensaje' => 'Método no permitido.']);
    exit;
}

session_start();

$tokenRecibido = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
$tokenSesion   = $_SESSION['csrf_token'] ?? '';

if ($tokenRecibido === '' || $tokenSesion === '' || !hash_equals($tokenSesion, $tokenRecibido)) {
    http_response_code(403);
    echo json_encode(['success' => false, 'mensaje' => 'Token CSRF inválido.']);
    exit;
}

require_once dirname(__DIR__, 2) . '/helpers/auth.php';
requerir_rol('Administrador');

require_once dirname(__DIR__, 2) . '/models/Conexion.php';
require_once dirname(__DIR__, 2) . '/controllers/UsuariosController.php';

try {
    $conexion   = new Conexion();
    $conn       = $conexion->conectar();
    $controller = new UsuariosController($conn);

    // El id del administrador sale de la SESIÓN (no del navegador, que se podría manipular).
    $resultado = $controller->darBaja(
        (string) ($_POST['codigo_usuario'] ?? ''),
        (int) $_SESSION['id_usuario']
    );

    http_response_code($resultado['success'] ? 200 : 400);
    echo json_encode($resultado);

} catch (Throwable $e) {
    error_log($e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'mensaje' => 'Ocurrió un error interno al dar de baja al usuario.']);
}