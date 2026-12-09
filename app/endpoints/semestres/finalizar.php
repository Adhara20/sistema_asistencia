<?php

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

require_once dirname(__DIR__, 2) . '/models/Conexion.php';
require_once dirname(__DIR__, 2) . '/controllers/SemestresController.php';

try {
    $conexion   = new Conexion();
    $conn       = $conexion->conectar();
    $controller = new SemestresController($conn);

    $rawInput = file_get_contents('php://input');
    $datos    = json_decode($rawInput, true);

    if (!is_array($datos)) {
        $datos = $_POST;
    }

    $idUsuario = (int) ($_SESSION['id_usuario'] ?? $_SESSION['id'] ?? 0);
    $resultado = $controller->finalizar($datos, $idUsuario);

    if (!$resultado['success']) {
        http_response_code(400);
        echo json_encode(['success' => false, 'mensaje' => $resultado['mensaje']]);
        exit;
    }

    http_response_code(200);
    echo json_encode([
        'success' => true,
        'mensaje' => $resultado['mensaje'],
    ]);
} catch (Throwable $e) {
    error_log($e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'mensaje' => 'Ocurrió un error interno al finalizar el semestre.']);
}