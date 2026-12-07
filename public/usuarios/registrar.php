<?php

session_start();

// Token CSRF: se genera una vez por sesión y viaja en un input oculto.
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

require_once dirname(__DIR__, 2) . '/app/models/Conexion.php';
require_once dirname(__DIR__, 2) . '/app/controllers/UsuariosController.php';

$conexion = new Conexion();
$conn = $conexion->conectar();

$controller = new UsuariosController($conn);
$departamentos = $controller->obtenerDepartamentos();

// El tipo de usuario NO se elige a mano: viene de la lista desde la que se entra
// (ej. registrar_usuario.php?rol=Administrador). Si alguien lo manipula, cae a Empleado.
$titulos = [
    'Empleado'      => 'Registrar Empleado',
    'Administrador' => 'Registrar Administrador',
    'Registradora'  => 'Registrar Registradora',
];
$rol = $_GET['rol'] ?? 'Empleado';
if (!array_key_exists($rol, $titulos)) {
    $rol = 'Empleado';
}

?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistema de Asistencia</title>
    <script type="module" src="http://localhost:5173/resources/css/app.css"></script>
    <script type="module" src="http://localhost:5173/resources/css/sidebar.css"></script>
</head>
<body>

    <div class="app-layout">

        <?php
        include('../complementos/sidebar.php');
        include('../complementos/header.php');
        ?>

        <main class="app-main-container">

            <div class="card-formulario">

                <h2 class="text-title font-bold text-primary text-center mb-1"><?= htmlspecialchars($titulos[$rol], ENT_QUOTES, 'UTF-8') ?></h2>
                <p class="text-description text-gris text-center mb-6">Todos los campos son obligatorios</p>

                <div class="space-y-6">

                    <form id="formRegistroUsuario" class="space-y-6">

                        <input type="hidden" id="csrf_token" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
                        <!-- El servidor vuelve a validar este valor; aquí solo viaja. -->
                        <input type="hidden" name="rol" value="<?= htmlspecialchars($rol, ENT_QUOTES, 'UTF-8') ?>">

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">

                        <?php if ($rol === 'Registradora'): ?>

                            <!-- Registradora: solo ubicación. El ID (REG-001) lo genera el procedure. -->
                            <div>
                                <label class="block text-label font-medium text-gris mb-1">ID del dispositivo</label>
                                <input type="text" class="text-input input-lg" value="Se genera automáticamente" disabled>
                            </div>
                            <div>
                                <label for="nombres" class="block text-label font-medium text-gris mb-1">Nombre / Ubicación</label>
                                <input type="text" id="nombres" name="nombres" class="text-input input-lg" maxlength="80" placeholder="Ej. Entrada principal" required>
                            </div>

                        <?php else: ?>

                            <div>
                                <label for="num_empleado" class="block text-label font-medium text-gris mb-1">Número de empleado</label>
                                <input type="text" id="num_empleado" name="num_empleado" class="text-input input-lg" maxlength="10" placeholder="Ingresa número de empleado..." required>
                            </div>
                            <div>
                                <label for="nombres" class="block text-label font-medium text-gris mb-1">Nombres</label>
                                <input type="text" id="nombres" name="nombres" class="text-input input-lg" maxlength="80" placeholder="Ingresa nombres..." required>
                            </div>
                            <div>
                                <label for="apellidos" class="block text-label font-medium text-gris mb-1">Apellidos</label>
                                <input type="text" id="apellidos" name="apellidos" class="text-input input-lg" maxlength="80" placeholder="Ingresa apellidos..." required>
                            </div>
                            <div>
                                <label for="puesto" class="block text-label font-medium text-gris mb-1">Puesto</label>
                                <input type="text" id="puesto" name="puesto" class="text-input input-lg" maxlength="30" placeholder="Ingresa el puesto..." required>
                            </div>

                            <?php if ($rol === 'Empleado'): ?>
                                <!-- Solo el empleado elige departamento; el admin va a RH automático. -->
                                <div>
                                    <label for="departamento" class="block text-label font-medium text-gris mb-1">Departamento</label>
                                    <select id="departamento" name="departamento" class="text-input input-lg" required>
                                        <option value="" disabled selected hidden>Selecciona un departamento...</option>
                                        <?php foreach ($departamentos as $dept): ?>
                                            <option value="<?= (int) $dept['id_departamento'] ?>">
                                                <?= htmlspecialchars($dept['departamento'], ENT_QUOTES, 'UTF-8') ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            <?php endif; ?>

                            <div>
                                <label for="correo" class="block text-label font-medium text-gris mb-1">Correo electrónico</label>
                                <input type="email" id="correo" name="correo" class="text-input input-lg" maxlength="100" placeholder="Ingresa el correo electrónico..." required>
                            </div>

                        <?php endif; ?>

                            <div>
                                <label for="password" class="block text-label font-medium text-gris mb-1">Contraseña</label>
                                <!-- new-password evita que el navegador rellene la contraseña del admin -->
                                <input type="password" id="password" name="password" class="text-input input-lg" autocomplete="new-password" placeholder="Ingresa una contraseña..." required>
                                <p class="text-xs text-gris mt-1">Mínimo 8 caracteres, una mayúscula, un número y un carácter especial.</p>
                            </div>
                        </div>

                        <div class="flex flex-col-reverse sm:flex-row sm:justify-end gap-3 pt-4 border-t border-gray-200">
                            <a href="lista_usuarios.php" class="px-5 py-2.5 text-sm font-bold text-gray-700 bg-white border border-gray-300 rounded-lg hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-gray-200 transition-all text-center">
                                Cancelar
                            </a>
                            <button type="submit" class="px-6 py-2.5 text-sm font-bold text-white bg-blue-600 rounded-lg hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500/30 transition-all cursor-pointer">
                                Registrar
                            </button>
                        </div>
                    </form>
                </div>

            </div>
        </main>

    </div>

<script type="module" src="http://localhost:5173/resources/js/usuarios/registrar.js"></script>

</body>
</html>