<?php

header('Content-Type: application/json; charset=utf-8');

// MMM--AJUSTAR EL METODO--MMM
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);

    echo json_encode([
        'success' => false,
        'mensaje' => 'Método no permitido.'
    ]);

    exit;
}

session_start();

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
        'mensaje' => 'Token CSRF inválido.'
    ]);

    exit;
}

require_once dirname(__DIR__, 2) . '/models/Conexion.php';
// MMMM-- Ajustar el controlador al que se valla a utiliza--MMM
require_once dirname(__DIR__, 2) . '/controllers/UsuariosController.php';

try {
    $conexion = new Conexion();
    $conn = $conexion->conectar();

    //Crear el controlador con esa conexión
    $controller = new UsuariosController($conn);
    // MMM--AJUSTAR EL NOMBRE DEL CONTROLADOR-MMM

    //M-- Recibir los datos enviados por Axios
    $mensaje = $controller->registrar($_POST);
    // MMM--CAMBIAR EL METODO-MMM

    // El controlador actual devuelve un mensaje de texto.
    // Después conviene cambiarlo para devolver una respuesta estructurada.
    $correcto = $mensaje === 'Usuario registrado correctamente.';
    // MMM--CAMBIAR EL MENSAJE-MMM

    http_response_code($correcto ? 201 : 400);

    echo json_encode([
        'success' => $correcto,
        'mensaje' => $mensaje
    ]);

} catch (Throwable $e) {
    error_log($e->getMessage());

    http_response_code(500);

    echo json_encode([
        'success' => false,
        // MMMMM-- Cambiar el mensaje --MMMMM
        'mensaje' => 'Ocurrió un error interno al registrar el usuario.'
    ]);
}
