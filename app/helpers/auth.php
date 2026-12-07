<?php
/**
 * Verifica en el SERVIDOR que haya sesión iniciada y que el rol esté permitido.
 * Ocultar un botón en la interfaz no es seguridad: cada endpoint debe llamar esto.
 * Requiere session_start() ya ejecutado.
 *   requerir_rol('Administrador');
 *   requerir_rol('Empleado', 'Administrador');
 */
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
