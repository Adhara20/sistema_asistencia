<?php

declare(strict_types=1);

session_start();

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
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
    $rawInput = file_get_contents('php://input');
    $jsonData = is_string($rawInput) && $rawInput !== ''
        ? json_decode($rawInput, true)
        : null;

    $data = is_array($jsonData) ? $jsonData : $_POST;

    $conn = (new Conexion())->conectar();
    $controller = new HorarioController($conn);
    $respuesta = $controller->actualizarHorario($data);

    if (!$respuesta['success']) {
        http_response_code((int) ($respuesta['code'] ?? 400));
    }

    echo json_encode($respuesta);
} catch (Throwable $e) {
    error_log('Error inesperado en actualizar_horario.php: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'mensaje' => 'Error interno al guardar el horario.',
    ]);
    
}