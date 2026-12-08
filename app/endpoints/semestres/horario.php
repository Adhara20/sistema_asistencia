<?php

declare(strict_types=1);

session_start();

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode([
        'success' => false,
        'mensaje' => 'Método no permitido.',
    ]);
    exit;
}

require_once dirname(__DIR__, 2) . '/models/Conexion.php';
require_once dirname(__DIR__, 2) . '/controllers/HorarioController.php';

try {
    $conn = (new Conexion())->conectar();
    $controller = new HorarioController($conn);
    $resultado = $controller->obtenerHorarioVigente();

    if (!$resultado['success']) {
        http_response_code(400);
    }

    echo json_encode($resultado);
} catch (Throwable $e) {
    error_log('Error inesperado en obtener_horario.php: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'mensaje' => 'Error interno al consultar el horario.',
    ]);
}