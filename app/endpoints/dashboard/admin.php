
<?php

header('Content-Type: application/json; charset=utf-8');

// 1. Validar método HTTP.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);

    echo json_encode([
        'success' => false,
        'mensaje' => 'Método no permitido.'
    ]);

    exit;
}

// 2. Iniciar sesión.
session_start();

// 3. Validar que exista una sesión.
if (
    !isset($_SESSION['id_usuario']) ||
    !isset($_SESSION['rol'])
) {
    http_response_code(401);

    echo json_encode([
        'success' => false,
        'mensaje' => 'Debes iniciar sesión para consultar el dashboard.'
    ]);

    exit;
}

// 4. Validar que el usuario sea administrador.
if ($_SESSION['rol'] !== 'Administrador') {
    http_response_code(403);

    echo json_encode([
        'success' => false,
        'mensaje' => 'No tienes permiso para consultar este dashboard.'
    ]);

    exit;
}

// 5. Validar token CSRF.
$tokenRecibido = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
$tokenSesion = $_SESSION['csrf_token'] ?? '';

if (
    !is_string($tokenRecibido) ||
    !is_string($tokenSesion) ||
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

// 6. Cargar el controlador.
require_once dirname(__DIR__, 2)
    . '/controllers/DashboardController.php';

try {
    // Crear el modelo y el controlador.
    $dashboard = new Dashboard();
    $controller = new DashboardController($dashboard);

    // Consultar usando exclusivamente la sesión validada.
    $datos = $controller->obtenerDashboardAdministrador(
        $_SESSION
    );

    http_response_code(200);

    echo json_encode([
        'success' => true,
        'mensaje' => 'Dashboard consultado correctamente.',
        'datos' => $datos
    ]);

} catch (PDOException $e) {
    error_log($e->getMessage());

    // Errores lanzados por SIGNAL SQLSTATE '45000'.
    if ($e->getCode() === '45000') {
        $detalle = $e->errorInfo[2] ?? '';
        $mensaje = preg_replace('/^1644\s+/', '', $detalle);

        http_response_code(400);

        echo json_encode([
            'success' => false,
            'mensaje' => $mensaje
                ?: 'No se pudo consultar el dashboard.'
        ]);

        exit;
    }

    http_response_code(500);

    echo json_encode([
        'success' => false,
        'mensaje' => 'Ocurrió un error interno. Inténtalo nuevamente.'
    ]);

} catch (RuntimeException $e) {
    error_log($e->getMessage());

    http_response_code(403);

    echo json_encode([
        'success' => false,
        'mensaje' => $e->getMessage()
    ]);

} catch (Throwable $e) {
    error_log($e->getMessage());

    http_response_code(500);

    echo json_encode([
        'success' => false,
        'mensaje' => 'Ocurrió un error interno. Inténtalo nuevamente.'
    ]);
}
