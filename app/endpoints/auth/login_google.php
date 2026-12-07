<?php
/**
 *auth/login_google.php  (solo administradores)
 * Recibe en $_POST['credential'] el ID token que Google entregó al navegador.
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

require_once dirname(__DIR__, 2) . '/models/Conexion.php';
require_once dirname(__DIR__, 2) . '/controllers/UsuariosController.php';

try {
    $conexion   = new Conexion();
    $conn       = $conexion->conectar();
    $controller = new UsuariosController($conn);

    // El controlador verifica el token con Google y busca al administrador.
    $resultado = $controller->loginGoogle((string) ($_POST['credential'] ?? ''));

    if (!$resultado['success']) {
        http_response_code(401);
        echo json_encode(['success' => false, 'mensaje' => $resultado['mensaje']]);
        exit;
    }

    session_regenerate_id(true);
    $_SESSION['id_usuario']   = $resultado['usuario']['id_usuario'];
    $_SESSION['rol']          = $resultado['usuario']['rol'];
    $_SESSION['metodo_login'] = 'google';
    $_SESSION['csrf_token']   = bin2hex(random_bytes(32));

    http_response_code(200);
    echo json_encode([
        'success' => true,
        'mensaje' => $resultado['mensaje'],
        'rol'     => $_SESSION['rol'],
    ]);

} catch (Throwable $e) {
    error_log($e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'mensaje' => 'Ocurrió un error interno al iniciar sesión.']);
}