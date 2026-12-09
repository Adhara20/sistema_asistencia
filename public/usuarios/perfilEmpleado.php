<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

$idSesion = filter_var($_SESSION['id_usuario'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$rolSesion = $_SESSION['rol'] ?? null;
if ($idSesion === false || !in_array($rolSesion, ['Empleado', 'Administrador'], true)) {
    http_response_code(403);
    exit('No tienes permiso para consultar este perfil.');
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

require_once dirname(__DIR__, 2) . '/app/models/Conexion.php';
require_once dirname(__DIR__, 2) . '/app/controllers/UsuariosController.php';

$conexion = new Conexion();
$conn = $conexion->conectar();
$controller = new UsuariosController($conn);

// Estos nombres coinciden exactamente con los filtros que valida AsistenciaController.
$filtros = [
    'fecha_desde' => trim((string) ($_GET['fecha_desde'] ?? '')),
    'fecha_hasta' => trim((string) ($_GET['fecha_hasta'] ?? '')),
    'estatus_entrada' => trim((string) ($_GET['estatus_entrada'] ?? '')),
    'estatus_salida' => trim((string) ($_GET['estatus_salida'] ?? '')),
];
$filtros = array_filter($filtros, static fn($v) => $v !== '');

$resultado = $controller->consultarPerfil(
    ['id_usuario' => (int) $idSesion, 'rol' => $rolSesion],
    $filtros
);

if (empty($resultado['ok'])) {
    http_response_code(400);
    exit(htmlspecialchars((string) ($resultado['mensaje'] ?? 'No se pudo cargar el perfil.'), ENT_QUOTES, 'UTF-8'));
}

$perfil = $resultado['perfil'];
$historial = is_array($resultado['historial'] ?? null) ? $resultado['historial'] : [];
$retardosRaw = $resultado['retardos_semestre'] ?? null;
if (is_numeric($retardosRaw)) {
    $retardos = (int) $retardosRaw;
} elseif (is_array($retardosRaw)) {
    $retardos = (int) ($retardosRaw['retardos'] ?? $retardosRaw['total_retardos'] ?? $retardosRaw['total'] ?? 0);
} else {
    $retardos = null;
}

function h($value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function firstValue(array $row, array $keys, string $default = '—'): string
{
    foreach ($keys as $key) {
        if (array_key_exists($key, $row) && $row[$key] !== null && $row[$key] !== '') {
            return (string) $row[$key];
        }
    }
    return $default;
}

$nombreCompleto = trim((string) $perfil['nombres'] . ' ' . (string) ($perfil['apellidos'] ?? ''));
$iniciales = mb_strtoupper(
    mb_substr(trim((string) ($perfil['nombres'] ?? '')), 0, 1)
    . mb_substr(trim((string) ($perfil['apellidos'] ?? '')), 0, 1)
);
$estadoActivo = ($perfil['estatus'] ?? '') === 'Activo';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mi perfil | Sistema de Asistencia</title>
    <script type="module" src="http://localhost:5173/resources/css/app.css"></script>
    <script type="module" src="http://localhost:5173/resources/css/sidebar.css"></script>
    <script type="module" src="http://localhost:5173/resources/css/listas.css"></script>
    <script type="module" src="http://localhost:5173/resources/css/perfil.css"></script>
</head>
<body>
<input type="hidden" id="csrf_token" value="<?= h($_SESSION['csrf_token']) ?>">

<div class="app-layout">
    <?php include __DIR__ . '/../complementos/sidebar.php'; ?>
    <?php include __DIR__ . '/../complementos/header.php'; ?>

    <main class="app-main-container">
        <div class="card-listas">
            <section class="modulo-perfil">
                <a href="javascript:history.back()" class="perfil-volver">← Volver</a>

                <div class="perfil-encabezado">
                    <div class="perfil-identidad">
                        <div class="perfil-avatar" id="perfil-avatar"><?= h($iniciales !== '' ? $iniciales : '--') ?></div>
                        <div>
                            <h2 class="perfil-nombre" id="perfil-nombre"><?= h($nombreCompleto) ?></h2>
                            <p class="perfil-subtitulo" id="perfil-subtitulo"><?= h($perfil['puesto']) ?> · <?= h($perfil['rol']) ?></p>
                            <span class="estado-registro <?= $estadoActivo ? 'estado-activo' : '' ?>" id="perfil-estatus">
                                <span class="estado-indicador"></span><?= h($perfil['estatus']) ?>
                            </span>
                        </div>
                    </div>
                    <div class="perfil-acciones">
                        <a href="actualizar.php" class="boton-agregar-registro">Actualizar contraseña</a>
                    </div>
                </div>

                <h3 class="perfil-seccion-titulo">Información del usuario</h3>
                <div class="perfil-datos">
                    <div class="perfil-dato"><p class="perfil-dato-etiqueta">No. Empleado</p><p class="perfil-dato-valor" id="perfil-codigo"><?= h($perfil['codigo_usuario']) ?></p></div>
                    <div class="perfil-dato"><p class="perfil-dato-etiqueta">Nombres</p><p class="perfil-dato-valor" id="perfil-nombres"><?= h($perfil['nombres']) ?></p></div>
                    <div class="perfil-dato"><p class="perfil-dato-etiqueta">Apellidos</p><p class="perfil-dato-valor" id="perfil-apellidos"><?= h($perfil['apellidos'] ?? '') ?></p></div>
                    <div class="perfil-dato"><p class="perfil-dato-etiqueta">Correo electrónico</p><p class="perfil-dato-valor" id="perfil-correo"><?= h($perfil['correo_electronico']) ?></p></div>
                    <div class="perfil-dato"><p class="perfil-dato-etiqueta">Puesto</p><p class="perfil-dato-valor" id="perfil-puesto"><?= h($perfil['puesto']) ?></p></div>
                    <div class="perfil-dato"><p class="perfil-dato-etiqueta">Departamento</p><p class="perfil-dato-valor" id="perfil-departamento"><?= h($perfil['departamento'] ?? 'No asignado') ?></p></div>
                </div>

                <div class="perfil-contadores">
                    <div class="contador-card">
                        <p class="contador-titulo">Retardos (semestre actual)</p>
                        <p class="contador-valor" id="perfil-retardos"><?= $retardos === null ? '—' : $retardos ?></p>
                        <p class="contador-estado" id="estado-retardos">Retardos registrados en el semestre actual</p>
                    </div>
                </div>
            </section>
        </div>

        <div class="card-listas">
            <section class="modulo-listas">
                <div class="lista-encabezado">
                    <div class="lista-titulos">
                        <h2 class="lista-titulo">Historial de asistencia</h2>
                        <p class="lista-descripcion">Entradas, salidas y retardos del usuario.</p>
                    </div>
                </div>

                <details class="filtros-desplegables" <?= !empty($filtros) ? 'open' : '' ?>>
                    <summary class="boton-filtros" aria-label="Mostrar u ocultar filtros" title="Filtros adicionales">
                        <svg viewBox="0 0 24 24" aria-hidden="true" class="icono-filtro"><path d="M4 5h16l-6.5 7.5V19l-3 1v-7.5L4 5Z"></path></svg>
                    </summary>
                    <form method="GET" class="panel-filtros">
                        <h3 class="filtros-titulo">Filtrar historial</h3>
                        <div class="filtros-campos">
                            <div class="campo-filtro">
                                <label for="filtro-fecha-desde">Desde</label>
                                <input type="date" id="filtro-fecha-desde" name="fecha_desde" class="control-filtro" value="<?= h($filtros['fecha_desde'] ?? '') ?>">
                            </div>
                            <div class="campo-filtro">
                                <label for="filtro-fecha-hasta">Hasta</label>
                                <input type="date" id="filtro-fecha-hasta" name="fecha_hasta" class="control-filtro" value="<?= h($filtros['fecha_hasta'] ?? '') ?>">
                            </div>
                            <div class="campo-filtro">
                                <label for="filtro-entrada">Estatus de entrada</label>
                                <select id="filtro-entrada" name="estatus_entrada" class="control-filtro">
                                    <option value="">Todos</option>
                                    <option value="A tiempo" <?= ($filtros['estatus_entrada'] ?? '') === 'A tiempo' ? 'selected' : '' ?>>A tiempo</option>
                                    <option value="Retraso" <?= ($filtros['estatus_entrada'] ?? '') === 'Retraso' ? 'selected' : '' ?>>Retraso</option>
                                </select>
                            </div>
                            <div class="campo-filtro">
                                <label for="filtro-salida">Estatus de salida</label>
                                <select id="filtro-salida" name="estatus_salida" class="control-filtro">
                                    <option value="">Todos</option>
                                    <option value="Horas Completas" <?= ($filtros['estatus_salida'] ?? '') === 'Horas Completas' ? 'selected' : '' ?>>Horas completas</option>
                                    <option value="Horas Incompletas" <?= ($filtros['estatus_salida'] ?? '') === 'Horas Incompletas' ? 'selected' : '' ?>>Horas incompletas</option>
                                    <option value="Tiempo Extra" <?= ($filtros['estatus_salida'] ?? '') === 'Tiempo Extra' ? 'selected' : '' ?>>Tiempo extra</option>
                                </select>
                            </div>
                        </div>
                        <div class="filtros-acciones">
                            <a href="perfilEmpleado.php" class="boton-limpiar-filtros">Limpiar</a>
                            <button type="submit" class="boton-aplicar-filtros">Aplicar filtros</button>
                        </div>
                    </form>
                </details>

                <div class="lista-tabla-contenedor">
                    <table class="lista-tabla" id="tabla-historial-perfil">
                        <thead>
                            <tr>
                                <th scope="col">Fecha</th>
                                <th scope="col">Entrada</th>
                                <th scope="col">Salida</th>
                                <th scope="col">Estatus entrada</th>
                                <th scope="col">Estatus salida</th>
                            </tr>
                        </thead>
                        <tbody id="cuerpo-historial-perfil">
                        <?php if ($historial === []): ?>
                            <tr><td colspan="5">No hay registros de asistencia para los filtros seleccionados.</td></tr>
                        <?php else: ?>
                            <?php foreach ($historial as $registro): ?>
                                <tr>
                                    <td><?= h(firstValue($registro, ['fecha', 'fecha_asistencia', 'dia'])) ?></td>
                                    <td><?= h(firstValue($registro, ['hora_entrada', 'entrada', 'horaEntrada'])) ?></td>
                                    <td><?= h(firstValue($registro, ['hora_salida', 'salida', 'horaSalida'])) ?></td>
                                    <td><?= h(firstValue($registro, ['estatus_entrada', 'estado_entrada', 'estatusEntrada'])) ?></td>
                                    <td><?= h(firstValue($registro, ['estatus_salida', 'estado_salida', 'estatusSalida'])) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </main>
</div>
</body>
</html>
