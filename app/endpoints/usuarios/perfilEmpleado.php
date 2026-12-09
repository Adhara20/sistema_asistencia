<?php

header('Content-Type: application/json; charset=utf-8');

// Validar metodo HTTPS
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);

    echo json_encode([
        'success' => false,
        'mensaje' => 'Método no permitido.'
    ]);

    exit;
}

session_start();

// Verificar que exista una sesión autenticada.
if (
    !isset($_SESSION['id_usuario'], $_SESSION['rol'])
    || !in_array(
        $_SESSION['rol'],
        ['Empleado', 'Administrador'],
        true
    )
) {
    http_response_code(401);

    echo json_encode([
        'success' => false,
        'mensaje' => 'Debes iniciar sesión para consultar tu perfil.'
    ]);

    exit;
}

// Validar CSRF.
$tokenRecibido = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
$tokenSesion = $_SESSION['csrf_token'] ?? '';

if (
    !is_string($tokenRecibido)
    || !is_string($tokenSesion)
    || $tokenRecibido === ''
    || $tokenSesion === ''
    || !hash_equals($tokenSesion, $tokenRecibido)
) {
    http_response_code(403);

    echo json_encode([
        'success' => false,
        'mensaje' => 'Token CSRF inválido.'
    ]);

    exit;
}

require_once dirname(__DIR__, 2) . '/models/Conexion.php';
require_once dirname(__DIR__, 2) . '/controllers/UsuariosController.php';

try {

    $conexion = new Conexion();
    $conn = $conexion->conectar();

    $controller = new UsuariosController($conn);

    // Recibir únicamente los filtros permitidos.
    $obtenerFiltro = static function (string $nombre): ?string {
        $valor = $_POST[$nombre] ?? null;

        if (!is_string($valor)) {
            return null;
        }

        $valor = trim($valor);

        return $valor === '' ? null : $valor;
    };

    $filtros = [
        'fecha_desde' => $obtenerFiltro('fecha_desde'),
        'fecha_hasta' => $obtenerFiltro('fecha_hasta'),
        'estatus_entrada' => $obtenerFiltro('estatus_entrada'),
        'estatus_salida' => $obtenerFiltro('estatus_salida'),
    ];

    $resultado = $controller->consultarPerfil($_SESSION, $filtros);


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
        'perfil' => $resultado['perfil'],
        'historial' => $resultado['historial'],
        'retardos_semestre' => $resultado['retardos_semestre']

    ]);

} catch (Throwable $e) {
    error_log($e->getMessage());

    http_response_code(500);

    echo json_encode([
        'success' => false,
        'mensaje' => 'Ocurrió un error interno al consultar el perfil.'
    ]);
}
