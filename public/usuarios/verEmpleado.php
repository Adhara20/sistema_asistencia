
<?php

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

// =====================================================
// VALIDAR PERMISOS
// =====================================================

if (
    ($_SESSION['rol'] ?? '') !== 'Administrador'
    || empty($_SESSION['id_usuario'])
) {
    http_response_code(403);
    exit('No tienes permiso para consultar empleados.');
}

// =====================================================
// VALIDAR CÓDIGO RECIBIDO
// =====================================================

$codigo = trim((string) ($_GET['codigo'] ?? ''));

if ($codigo === '' || mb_strlen($codigo) > 10) {
    http_response_code(400);
    exit('Código de usuario no válido.');
}

// =====================================================
// CONEXIÓN Y CONSULTA
// =====================================================

require_once dirname(__DIR__, 2) . '/app/models/Conexion.php';
require_once dirname(__DIR__, 2) . '/app/controllers/UsuariosController.php';

try {

    $conexion = new Conexion();
    $conn = $conexion->conectar();

    $controller = new UsuariosController($conn);

    // Consultar al usuario seleccionado, no al usuario de la sesión.
    $resultado = $controller->consultarUsuario($codigo, $_SESSION);

    if (empty($resultado['ok'])) {
        http_response_code(404);
        exit(htmlspecialchars(
            $resultado['mensaje'] ?? 'No se encontró el usuario.',
            ENT_QUOTES,
            'UTF-8'
        ));
    }

    $usuario = $resultado['usuario'];

    // Esta pantalla permite consultar empleados y administradores.
    if (!in_array($usuario['rol'] ?? '', ['Empleado', 'Administrador'], true)) {
        http_response_code(404);
        exit('No se encontró un usuario válido.');
    }

} catch (Throwable $e) {

    error_log('Error al consultar empleado: ' . $e->getMessage());

    http_response_code(500);
    exit('Ocurrió un error al consultar los datos del usuario.');
}

// =====================================================
// PREPARAR DATOS
// =====================================================

function hEmpleado($valor): string
{
    return htmlspecialchars(
        (string) ($valor ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}

$nombres = trim((string) ($usuario['nombres'] ?? ''));
$apellidos = trim((string) ($usuario['apellidos'] ?? ''));

$nombreCompleto = trim($nombres . ' ' . $apellidos);

if ($nombreCompleto === '') {
    $nombreCompleto = 'Usuario';
}

// Iniciales del usuario.
$partesNombre = preg_split(
    '/\s+/u',
    $nombreCompleto,
    -1,
    PREG_SPLIT_NO_EMPTY
);

$iniciales = '';

foreach (array_slice($partesNombre ?: [], 0, 2) as $parte) {
    $iniciales .= mb_strtoupper(mb_substr($parte, 0, 1));
}

$codigoUsuario = $usuario['codigo_usuario'] ?? 'No disponible';
$correo = $usuario['correo_electronico'] ?? 'No registrado';
$puesto = $usuario['puesto'] ?? 'No registrado';
$rol = $usuario['rol'] ?? 'No disponible';
$estatus = $usuario['estatus'] ?? 'No disponible';

$departamento = $usuario['departamento'] ?? null;

if (empty($departamento)) {
    $departamento = $rol === 'Administrador'
        ? 'No aplica'
        : 'No disponible';
}

// Fecha de alta, si el procedimiento la devuelve.
$fechaAltaRaw =
    $usuario['fecha_alta']
    ?? $usuario['fecha_registro']
    ?? $usuario['fecha_creacion']
    ?? $usuario['created_at']
    ?? null;

$fechaAlta = 'No disponible';

if (!empty($fechaAltaRaw)) {
    $timestamp = strtotime((string) $fechaAltaRaw);

    if ($timestamp !== false) {
        $fechaAlta = date('d/m/Y', $timestamp);
    }
}

$claseEstatus = $estatus === 'Activo'
    ? 'estado-activo'
    : 'estado-inactivo';

?>

<!DOCTYPE html>
<html lang="es">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Ver empleado | Sistema de Asistencia</title>

    <script type="module" src="http://localhost:5173/resources/css/app.css"></script>
    <script type="module" src="http://localhost:5173/resources/css/sidebar.css"></script>
    <script type="module" src="http://localhost:5173/resources/css/listas.css"></script>
    <script type="module" src="http://localhost:5173/resources/css/perfil.css"></script>

</head>

<body>

<div class="app-layout">

    <?php
        include('../complementos/sidebar.php');
        include('../complementos/header.php');
    ?>

    <main class="app-main-container">

        <div class="card-listas">

            <section class="modulo-perfil">

                <!-- VOLVER A LA PANTALLA ANTERIOR -->
                <a
                    href="lista.php"
                    class="perfil-volver"
                    id="btnVolver"
                >
                    ← Volver
                </a>

                <!-- ENCABEZADO -->
                <div class="perfil-encabezado">

                    <div class="perfil-identidad">

                        <div class="perfil-avatar">
                            <?= hEmpleado($iniciales) ?>
                        </div>

                        <div>

                            <h2 class="perfil-nombre">
                                <?= hEmpleado($nombreCompleto) ?>
                            </h2>

                            <p class="perfil-subtitulo">
                                <?= hEmpleado($puesto) ?>
                                ·
                                <?= hEmpleado($rol) ?>
                            </p>

                            <span class="estado-registro <?= hEmpleado($claseEstatus) ?>">

                                <span class="estado-indicador"></span>

                                <?= hEmpleado($estatus) ?>

                            </span>

                        </div>

                    </div>

                </div>

                <!-- INFORMACIÓN DEL USUARIO -->
                <h3 class="perfil-seccion-titulo">
                    Información del usuario
                </h3>

                <div class="perfil-datos">

                    <div class="perfil-dato">
                        <p class="perfil-dato-etiqueta">No. Empleado</p>
                        <p class="perfil-dato-valor">
                            <?= hEmpleado($codigoUsuario) ?>
                        </p>
                    </div>

                    <div class="perfil-dato">
                        <p class="perfil-dato-etiqueta">Nombres</p>
                        <p class="perfil-dato-valor">
                            <?= hEmpleado($nombres) ?>
                        </p>
                    </div>

                    <div class="perfil-dato">
                        <p class="perfil-dato-etiqueta">Apellidos</p>
                        <p class="perfil-dato-valor">
                            <?= hEmpleado($apellidos) ?>
                        </p>
                    </div>

                    <div class="perfil-dato">
                        <p class="perfil-dato-etiqueta">Correo electrónico</p>
                        <p class="perfil-dato-valor">
                            <?= hEmpleado($correo) ?>
                        </p>
                    </div>

                    <div class="perfil-dato">
                        <p class="perfil-dato-etiqueta">Puesto</p>
                        <p class="perfil-dato-valor">
                            <?= hEmpleado($puesto) ?>
                        </p>
                    </div>

                    <div class="perfil-dato">
                        <p class="perfil-dato-etiqueta">Departamento</p>
                        <p class="perfil-dato-valor">
                            <?= hEmpleado($departamento) ?>
                        </p>
                    </div>

                    <div class="perfil-dato">
                        <p class="perfil-dato-etiqueta">Rol</p>
                        <p class="perfil-dato-valor">
                            <?= hEmpleado($rol) ?>
                        </p>
                    </div>

                    <div class="perfil-dato">
                        <p class="perfil-dato-etiqueta">Fecha de alta</p>
                        <p class="perfil-dato-valor">
                            <?= hEmpleado($fechaAlta) ?>
                        </p>
                    </div>

                </div>

            </section>

        </div>

    </main>

</div>

<!-- =====================================================
     REGRESAR A LA PANTALLA ANTERIOR
===================================================== -->

<script>

document.getElementById('btnVolver').addEventListener('click', function(event) {

    const anterior = document.referrer;

    if (!anterior) return;

    try {

        const urlAnterior = new URL(anterior);

        if (urlAnterior.origin === window.location.origin) {
            event.preventDefault();
            window.history.back();
        }

    } catch (error) {
        // Se conserva lista.php como destino alternativo.
    }

});

</script>

</body>
</html>
