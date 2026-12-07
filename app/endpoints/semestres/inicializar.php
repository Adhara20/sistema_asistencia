<?php

session_start();

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        'success' => false,
        'mensaje' => 'Método no permitido.'
    ]);
    exit;
}

$tokenRecibido = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
$tokenSesion = $_SESSION['csrf_token'] ?? '';

if (
    $tokenRecibido === '' ||
    $tokenSesion === '' ||
    !hash_equals($tokenSesion, $tokenRecibido)
) {
    http_response_code(403);
    echo json_encode([
        'success' => false,
        'mensaje' => 'Token CSRF inválido.',
        'recibido' => $tokenRecibido,
        'sesion' => $tokenSesion
    ]);
    exit;
}

require_once dirname(__DIR__, 2) . '/models/Conexion.php';
require_once dirname(__DIR__, 2) . '/controllers/SemestresController.php';

try {
    $conexion = new Conexion();
    $conn = $conexion->conectar();

    $rawInput = file_get_contents('php://input');
    $data = json_decode($rawInput, true);

    if (!is_array($data)) {
        $data = $_POST;
    }

    $idAdministrador = (int) ($_SESSION['id_usuario'] ?? $_SESSION['id'] ?? 0);

    $controller = new SemestresController($conn);
    $resultado = $controller->inicializar($data, $idAdministrador);

    $correcto = (bool) ($resultado['success'] ?? false);
    $mensaje = (string) ($resultado['mensaje'] ?? 'No se pudo completar la operación.');

    http_response_code($correcto ? 200 : 400);

    echo json_encode([
        'success' => $correcto,
        'mensaje' => $mensaje
    ]);
} catch (Throwable $e) {
    error_log($e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'mensaje' => 'Ocurrió un error interno al iniciar el semestre.'
    ]);
}