<?php

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'mensaje' => 'Método no permitido.']);
    exit;
}

session_start();

// CSRF también en el login: el token se creó al cargar la vista login.php.
$tokenRecibido = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
$tokenSesion   = $_SESSION['csrf_token'] ?? '';

if ($tokenRecibido === '' || $tokenSesion === '' || !hash_equals($tokenSesion, $tokenRecibido)) {
    http_response_code(403);
    echo json_encode(['success' => false, 'mensaje' => 'Token CSRF inválido.']);
    exit;
}

require_once dirname(__DIR__, 2) . '/models/Conexion.php';
require_once dirname(__DIR__, 2) . '/controllers/UsuariosController.php';

try {
    $conexion   = new Conexion();
    $conn       = $conexion->conectar();
    $controller = new UsuariosController($conn);

    $resultado = $controller->login($_POST);

    if (!$resultado['success']) {
        http_response_code(401);
        echo json_encode(['success' => false, 'mensaje' => $resultado['mensaje']]);
        exit;
    }
    
    // Nuevo ID de sesión al autenticar: evita "fijación de sesión" (que un
    // atacante te haya dado de antemano el ID de sesión que ahora quedaría logueado).
    session_regenerate_id(true);
    $_SESSION['id_usuario']   = $resultado['usuario']['id_usuario'];
    $_SESSION['rol']          = $resultado['usuario']['rol'];
    $_SESSION['metodo_login'] = 'credenciales';
    $_SESSION['csrf_token']   = bin2hex(random_bytes(32)); // token nuevo ya autenticado

    http_response_code(200);
    echo json_encode([
        'success' => true,
        'mensaje' => $resultado['mensaje'],
        'rol'     => $_SESSION['rol'], // JS lo usa para decidir a qué página ir
    ]);

} catch (Throwable $e) {
    error_log($e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'mensaje' => 'Ocurrió un error interno al iniciar sesión.']);
}