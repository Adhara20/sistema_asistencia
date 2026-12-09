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
require_once dirname(__DIR__, 2) . '/controllers/SemestresController.php';

try {
    $conexion = new Conexion();
    $conn = $conexion->conectar();

    $estado = (string) ($_GET['estado'] ?? '');

    $controller = new SemestresController($conn);
    $semestres = $controller->filtrar($estado);

    echo json_encode([
        'success'   => true,
        'semestres' => $semestres,
    ]);
} catch (Throwable $e) {
    error_log('Error en filtrar.php: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'mensaje' => 'Error al obtener los semestres filtrados.',
    ]);
}