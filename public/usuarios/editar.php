<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

// Solo administradores pueden editar usuarios.
if (
    ($_SESSION['rol'] ?? null) !== 'Administrador'
    || empty($_SESSION['id_usuario'])
) {
    http_response_code(403);
    exit('No tienes permiso para editar usuarios.');
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

require_once dirname(__DIR__, 2) . '/app/models/Conexion.php';
require_once dirname(__DIR__, 2) . '/app/controllers/UsuariosController.php';

$conexion = new Conexion();
$conn = $conexion->conectar();
$controller = new UsuariosController($conn);

// La lista envía ?codigo=...; también aceptamos ?id=...
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    $codigo = trim((string) ($_GET['codigo'] ?? ''));

    if ($codigo !== '' && mb_strlen($codigo) <= 10) {
        $id = $controller->obtenerIdPorCodigo($codigo);
    }
}

if (!$id || $id < 1) {
    http_response_code(400);
    exit('Identificador de usuario no válido.');
}

$usuario = $controller->obtenerPorId((int) $id);

if (
    !$usuario
    || !in_array($usuario['rol'] ?? '', ['Empleado', 'Administrador'], true)
) {
    http_response_code(404);
    exit('No se encontró el usuario solicitado.');
}

$departamentos = $usuario['rol'] === 'Empleado'
    ? $controller->obtenerDepartamentos()
    : [];

function h($value): string
{
    return htmlspecialchars(
        (string) ($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Editar usuario | Sistema de Asistencia</title>

    <script type="module" src="http://localhost:5173/resources/css/app.css"></script>
    <script type="module" src="http://localhost:5173/resources/css/sidebar.css"></script>
    <script type="module" src="http://localhost:5173/resources/css/form.css"></script>
</head>

<body>

<div class="app-layout">

    <?php include __DIR__ . '/../complementos/sidebar.php'; ?>
    <?php include __DIR__ . '/../complementos/header.php'; ?>

    <main class="app-main-container">

        <div class="card-formulario">

            <h2 class="text-title font-bold text-primary text-center mb-1">
                Editar Usuario
            </h2>

            <p class="text-description text-gris text-center mb-6">
                Actualiza la información de la cuenta.
            </p>

            <form
                id="formEditarUsuario"
                action=""
                method="POST"
                class="space-y-6"
                data-tipo-lista="<?= $usuario['rol'] === 'Administrador' ? 'administradores' : 'empleados' ?>"
            >

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= h($_SESSION['csrf_token']) ?>"
                >

                <input
                    type="hidden"
                    name="id_usuario"
                    value="<?= (int) $id ?>"
                >

                <!-- BLOQUE 1 -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">

                    <div>
                        <label for="nombres" class="block text-label font-medium text-gris mb-1">
                            Nombres
                        </label>

                        <input
                            type="text"
                            id="nombres"
                            name="nombres"
                            class="text-input input-lg w-full"
                            value="<?= h($usuario['nombres']) ?>"
                            maxlength="80"
                            required
                        >
                    </div>

                    <div>
                        <label for="apellidos" class="block text-label font-medium text-gris mb-1">
                            Apellidos
                        </label>

                        <input
                            type="text"
                            id="apellidos"
                            name="apellidos"
                            class="text-input input-lg w-full"
                            value="<?= h($usuario['apellidos']) ?>"
                            maxlength="80"
                            required
                        >
                    </div>

                    <?php if ($usuario['rol'] === 'Empleado'): ?>

                        <div>
                            <label for="departamento" class="block text-label font-medium text-gris mb-1">
                                Departamento
                            </label>

                            <select
                                id="departamento"
                                name="departamento"
                                class="text-input input-lg w-full"
                                required
                            >
                                <option value="" disabled>
                                    Selecciona un departamento...
                                </option>

                                <?php foreach ($departamentos as $dept): ?>

                                    <option
                                        value="<?= (int) $dept['id_departamento'] ?>"
                                        <?= (int) $dept['id_departamento'] === (int) ($usuario['fk_departamento'] ?? 0) ? 'selected' : '' ?>
                                    >
                                        <?= h($dept['departamento']) ?>
                                    </option>

                                <?php endforeach; ?>

                            </select>
                        </div>

                    <?php else: ?>

                        <div>
                            <label class="block text-label font-medium text-gris mb-1">
                                Departamento
                            </label>

                            <input
                                type="text"
                                class="text-input input-lg w-full"
                                value="<?= h($usuario['departamento'] ?? 'Recursos Humanos') ?>"
                                disabled
                            >
                        </div>

                    <?php endif; ?>

                    <div>
                        <label for="puesto" class="block text-label font-medium text-gris mb-1">
                            Puesto
                        </label>

                        <input
                            type="text"
                            id="puesto"
                            name="puesto"
                            class="text-input input-lg w-full"
                            value="<?= h($usuario['puesto']) ?>"
                            maxlength="30"
                            required
                        >
                    </div>

                </div>

                <hr class="border-gray-200">

                <!-- BLOQUE 2 -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">

                    <div>
                        <label for="num_empleado" class="block text-label font-medium text-gris mb-1">
                            Número de empleado
                        </label>

                        <input
                            type="text"
                            id="num_empleado"
                            name="num_empleado"
                            class="text-input input-lg w-full"
                            value="<?= h($usuario['codigo_usuario']) ?>"
                            maxlength="10"
                            required
                        >
                    </div>

                    <div>
                        <label for="correo" class="block text-label font-medium text-gris mb-1">
                            Correo electrónico
                        </label>

                        <input
                            type="email"
                            id="correo"
                            name="correo"
                            class="text-input input-lg w-full"
                            value="<?= h($usuario['correo_electronico']) ?>"
                            maxlength="100"
                            required
                        >
                    </div>

                    <div class="md:col-span-2">

                        <label for="password" class="block text-label font-medium text-gris mb-1">
                            Nueva contraseña (opcional)
                        </label>

                        <input
                            type="password"
                            id="password"
                            name="password"
                            class="text-input input-lg w-full"
                            placeholder="Dejar vacío para no cambiarla"
                            autocomplete="new-password"
                        >

                        <p class="text-xs text-gris mt-1">
                            Si la cambias: mínimo 8 caracteres, una mayúscula,
                            un número y un carácter especial.
                        </p>

                    </div>

                </div>

                <!-- BOTONES -->
                <div class="flex flex-col-reverse sm:flex-row sm:justify-end gap-3 pt-4 border-t border-gray-200">

                    <a
                        href="lista.php"
                        class="px-5 py-2.5 text-sm font-bold text-gray-700 bg-white border border-gray-300 rounded-lg text-center"
                    >
                        Cancelar
                    </a>

                    <button
                        type="submit"
                        class="px-6 py-2.5 text-sm font-bold text-white bg-blue-600 rounded-lg hover:bg-blue-700"
                    >
                        Guardar cambios
                    </button>

                </div>

            </form>

        </div>

    </main>

</div>

<script
    type="module"
    src="http://localhost:5173/resources/js/usuarios/editar.js"
></script>

</body>
</html>