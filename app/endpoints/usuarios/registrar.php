<?php
/**
 * Responsabilidad: puerta de entrada de Axios. Revisa método HTTP, CSRF y
 * (después) permisos; llama al controlador y responde JSON.
 */

header('Content-Type: application/json; charset=utf-8');

//Solo se acepta POST (esta operación modifica datos).
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'mensaje' => 'Método no permitido.']);
    exit;
}

session_start();

//Protección CSRF: el token del header debe coincidir con el de la sesión.
//    hash_equals compara en tiempo constante (evita ataques por temporización).
$tokenRecibido = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
$tokenSesion   = $_SESSION['csrf_token'] ?? '';

if ($tokenRecibido === '' || $tokenSesion === '' || !hash_equals($tokenSesion, $tokenRecibido)) {
    http_response_code(403);
    echo json_encode(['success' => false, 'mensaje' => 'Token CSRF inválido.']);
    exit;
}

//Permisos: solo un administrador (que entró con Google) puede registrar usuarios.
require_once dirname(__DIR__, 2) . '/helpers/auth.php';
requerir_rol('Administrador');

require_once dirname(__DIR__, 2) . '/models/Conexion.php';
require_once dirname(__DIR__, 2) . '/controllers/UsuariosController.php';

try {
    $conexion   = new Conexion();
    $conn       = $conexion->conectar();
    $controller = new UsuariosController($conn);

    // El controlador ya devuelve ['success' => bool, 'mensaje' => string].
    $resultado = $controller->registrar($_POST);

    // 201 = creado, 400 = el dato no sirvió.
    http_response_code($resultado['success'] ? 201 : 400);
    echo json_encode($resultado);

} catch (Throwable $e) {
    // Fallo inesperado: detalle al log, mensaje genérico al usuario.
    error_log($e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'mensaje' => 'Ocurrió un error interno al registrar el usuario.'
    ]);
}