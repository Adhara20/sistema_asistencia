<?php
/**
 * Devuelve la lista de un tipo de usuario. Sin criterios -> index() (solo Activos);
 * con criterios -> filtrar(). Solo administradores.
 * Parámetros: tipo (obligatorio), busqueda, estatus, departamento.
 */

header('Content-Type: application/json; charset=utf-8');

// Solo lectura: GET. (No hace falta CSRF porque no modifica nada.)
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['success' => false, 'mensaje' => 'Método no permitido.']);
    exit;
}

session_start();

require_once dirname(__DIR__, 2) . '/helpers/auth.php';
requerir_rol('Administrador'); // el servidor decide, no la interfaz

require_once dirname(__DIR__, 2) . '/models/Conexion.php';
require_once dirname(__DIR__, 2) . '/controllers/UsuariosController.php';

try {
    $conexion   = new Conexion();
    $conn       = $conexion->conectar();
    $controller = new UsuariosController($conn);

    $tipo = (string) ($_GET['tipo'] ?? '');

    // ¿Llegó algún criterio? Si no, usamos la lista por defecto.
    $hayFiltros = trim((string) ($_GET['busqueda'] ?? '')) !== ''
        || trim((string) ($_GET['estatus'] ?? '')) !== ''
        || trim((string) ($_GET['departamento'] ?? '')) !== '';

    $resultado = $hayFiltros
        ? $controller->filtrar($tipo, $_GET)
        : $controller->index($tipo);

    http_response_code($resultado['success'] ? 200 : 400);
    echo json_encode($resultado);

} catch (Throwable $e) {
    error_log($e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'mensaje' => 'Ocurrió un error interno al consultar la lista.']);
}