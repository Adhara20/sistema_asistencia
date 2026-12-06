
<?php

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);

    echo json_encode([
        'success' => false,
        'mensaje' => 'Método no permitido.'
    ]);

    exit;
}

session_start();

// Validar que la sesión corresponda a una registradora.
// COMENTAR SÍ REQUIERE TESTEAR Y AÚN NO HAY LOGIN ->>>>>
if (
    !isset($_SESSION['id_usuario']) ||
    ($_SESSION['rol'] ?? '') !== 'Registradora'
) {
    http_response_code(403);

    echo json_encode([
        'success' => false,
        'mensaje' => 'No tienes permiso para consultar asistencias.'
    ]);

    exit;
}
// <<<<----

// Validar el token CSRF.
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

// Cargar el controlador.
// El modelo gestiona la conexión PDO.
require_once dirname(__DIR__, 2) . '/controllers/AsistenciaController.php';

try {
    $controller = new AsistenciaController();

    // Consultar la acción sin registrar la asistencia.
    $resultado = $controller->consultarAccion($_POST);

    if (!$resultado['ok']) {
        http_response_code(400);

        echo json_encode([
            'success' => false,
            'mensaje' => $resultado['mensaje']
        ]);

        exit;
    }

    http_response_code(200);

    echo json_encode([
        'success' => true,
        'datos' => $resultado['datos']
    ]);


} catch (PDOException $e) {
    error_log($e->getMessage());

    // Errores de validación generados por los procedimientos.
    if ($e->getCode() === '45000') {
        $detalle = $e->errorInfo[2] ?? '';

        // MySQL suele anteponer el código 1644 al mensaje de SIGNAL.
        $mensaje = preg_replace('/^1644\s+/', '', $detalle);

        http_response_code(400);

        echo json_encode([
            'success' => false,
            'mensaje' => $mensaje ?: 'No se pudo procesar la solicitud.'
        ]);

        exit;
    }

    // Cualquier otro error de base de datos.
    http_response_code(500);

    echo json_encode([
        'success' => false,
        'mensaje' => 'Ocurrió un error interno. Inténtalo nuevamente.'
    ]);

} catch (Throwable $e) {
    error_log($e->getMessage());

    http_response_code(500);

    echo json_encode([
        'success' => false,
        'mensaje' => 'Ocurrió un error interno. Inténtalo nuevamente.'
    ]);
}
