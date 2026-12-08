<?php
function requerir_rol(string ...$rolesPermitidos): void
{
    if (empty($_SESSION['id_usuario'])) {
        http_response_code(401);
        echo json_encode(['success' => false, 'mensaje' => 'Debes iniciar sesión.']);
        exit;
    }

    if (!in_array($_SESSION['rol'] ?? '', $rolesPermitidos, true)) {
        http_response_code(403);
        echo json_encode(['success' => false, 'mensaje' => 'No tienes permiso para realizar esta acción.']);
        exit;
    }
}

function cargar_env(string $ruta): void
{
    if (!is_file($ruta)) return;
    foreach (file($ruta, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $line = trim($line);
        if ($line === '' || $line[0] === '#' || !str_contains($line, '=')) continue;
        [$k, $v] = explode('=', $line, 2);
        $_ENV[trim($k)] = trim($v);
    }
}