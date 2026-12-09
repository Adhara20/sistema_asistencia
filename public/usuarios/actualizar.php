<?php

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

$idSesion = filter_var(
    $_SESSION['id_usuario'] ?? null,
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1]]
);

$rolSesion = $_SESSION['rol'] ?? null;

if (
    $idSesion === false
    || !in_array(
        $rolSesion,
        ['Empleado', 'Administrador', 'Registradora'],
        true
    )
) {
    http_response_code(403);
    exit('No tienes permiso para acceder a esta página.');
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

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

    <title>Actualizar contraseña | Sistema de Asistencia</title>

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

            <div class="flex flex-col items-center w-full px-4 py-6 sm:py-8">

                <h2 class="text-title font-bold text-primary text-center mb-1">
                    Actualizar Contraseña
                </h2>

                <p class="text-description text-gris text-center mb-6">
                    Ingresa tu contraseña actual y define una nueva.
                </p>

                <form
                    id="formActualizarPassword"
                    action=""
                    method="POST"
                    class="w-full max-w-[260px] sm:max-w-xs flex flex-col gap-3.5"
                >

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= h($_SESSION['csrf_token']) ?>"
                    >

                    <div class="w-full">

                        <label
                            for="password_actual"
                            class="block text-label font-medium text-gris mb-2"
                        >
                            Contraseña Actual
                        </label>

                        <input
                            type="password"
                            id="password_actual"
                            name="password_actual"
                            class="text-input input-lg w-full"
                            placeholder="Ingrese contraseña actual..."
                            autocomplete="current-password"
                            required
                        >

                    </div>

                    <div class="w-full">

                        <label
                            for="password_nueva"
                            class="block text-label font-medium text-gris mb-2"
                        >
                            Nueva Contraseña
                        </label>

                        <input
                            type="password"
                            id="password_nueva"
                            name="password_nueva"
                            class="text-input input-lg w-full"
                            placeholder="Ingrese nueva contraseña..."
                            autocomplete="new-password"
                            minlength="8"
                            required
                        >

                    </div>

                    <div class="w-full">

                        <label
                            for="password_confirmar"
                            class="block text-label font-medium text-gris mb-2"
                        >
                            Confirmar Nueva Contraseña
                        </label>

                        <input
                            type="password"
                            id="password_confirmar"
                            name="password_confirmar"
                            class="text-input input-lg w-full"
                            placeholder="Confirme nueva contraseña..."
                            autocomplete="new-password"
                            minlength="8"
                            required
                        >

                    </div>

                    <p class="text-xs text-gris">
                        Mínimo 8 caracteres, una mayúscula,
                        un número y un carácter especial.
                    </p>

                    <div class="w-full flex justify-center mt-5">

                        <button
                            type="submit"
                            class="btn-registrar"
                        >
                            Actualizar
                        </button>

                    </div>

                </form>

            </div>

        </div>

    </main>

</div>

<script
    type="module"
    src="http://localhost:5173/resources/js/usuarios/actualizar.js"
></script>

</body>
</html>