<?php
/**
 *auth/cerrar_sesion.php
 * POST + CSRF (para que otro sitio no pueda cerrarte la sesión con un enlace).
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

//Vaciar los datos de sesión en memoria.
$_SESSION = [];

// 2) Borrar la cookie de sesión del navegador.
if (ini_get('session.use_cookies')) {
    $p = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
}

// 3) Destruir la sesión en el servidor.
session_destroy();

echo json_encode(['success' => true, 'mensaje' => 'Sesión cerrada.']);