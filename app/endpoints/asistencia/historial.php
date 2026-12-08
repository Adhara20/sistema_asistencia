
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


error_log('--- DIAGNOSTICO CSRF ---');
error_log('Sesion PHP: ' . session_id());
error_log(
    'Token recibido: ' .
    (isset($_SERVER['HTTP_X_CSRF_TOKEN']) ? 'SI' : 'NO')
);
error_log(
    'Token en sesion: ' .
    (isset($_SESSION['csrf_token']) ? 'SI' : 'NO')
);

$tokenRecibido = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
$tokenSesion = $_SESSION['csrf_token'] ?? '';

error_log('Token recibido vacio: ' . ($tokenRecibido === '' ? 'SI' : 'NO'));
error_log('Token sesion vacio: ' . ($tokenSesion === '' ? 'SI' : 'NO'));
error_log(
    'Tokens coinciden: ' .
    (
        is_string($tokenRecibido) &&
        is_string($tokenSesion) &&
        $tokenRecibido !== '' &&
        hash_equals($tokenSesion, $tokenRecibido)
            ? 'SI'
            : 'NO'
    )
);


// Validar que exista una sesión.
if (
    !isset($_SESSION['id_usuario']) ||
    !isset($_SESSION['rol'])
) {
    http_response_code(401);

    echo json_encode([
        'success' => false,
        'mensaje' => 'Debes iniciar sesión para consultar el historial.'
    ]);

    exit;
}

// VALIDAD QUE NO SEA UNA REGISTRADORA
if ($_SESSION['rol'] === 'Registradora') {
    http_response_code(403);

    echo json_encode([
        'success' => false,
        'mensaje' => 'No tienes permiso para consultar el historial.'
    ]);

    exit;
}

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

require_once dirname(__DIR__, 2) . '/controllers/AsistenciaController.php';

try {
    $controller = new AsistenciaController();

    // Determinar el alcance para mostrar historial personal o general
    // utilizando la sesión, no un valor enviado por Axios.
    $resultado = $controller->consultarHistorial(
        $_POST,
        $_SESSION
    );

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

    if ($e->getCode() === '45000') {
        $detalle = $e->errorInfo[2] ?? '';
        $mensaje = preg_replace('/^1644\s+/', '', $detalle);

        http_response_code(400);

        echo json_encode([
            'success' => false,
            'mensaje' => $mensaje ?: 'No se pudo consultar el historial.'
        ]);

        exit;
    }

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
