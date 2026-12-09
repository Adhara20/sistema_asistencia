
<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

$tokenCSRF = $_SESSION['csrf_token'] ?? '';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistema de Asistencia</title>

    <script type="module" src="http://localhost:5173/resources/css/app.css"></script>
    <script type="module" src="http://localhost:5173/resources/css/sidebar.css"></script>
    <script type="module" src="http://localhost:5173/resources/css/dash.css"></script>
    <script type="module" src="http://localhost:5173/resources/js/app.js"></script>
    <!-- <script type="module" src="http://localhost:5173/resources/js/dashboard/administrador.js"></script> -->
</head>
<body>

    <input
        type="hidden"
        id="csrf_token"
        value="<?= htmlspecialchars($tokenCSRF, ENT_QUOTES, 'UTF-8') ?>"
    >

    <div class="app-layout">

        <?php
        include('../complementos/sidebar.php');
include('../complementos/header.php');
?>

        <main class="app-main-container">
            <section class="modulo-dashboard">
                <div class="dashboard-grid">

                    <!-- Asistencia de hoy -->
                    <div class="dashboard-card">
                        <h2 class="dashboard-card-titulo">¿Quiénes llegaron hoy?</h2>
                        <p class="dashboard-card-descripcion">Registro de entradas del día</p>

                        <div class="metricas">
                            <div class="metrica">
                                <p class="metrica-etiqueta">Total</p>
                                <p class="metrica-valor" id="total-hoy">0</p>
                            </div>

                            <div class="metrica metrica-exito">
                                <p class="metrica-etiqueta">A tiempo</p>
                                <p class="metrica-valor">
                                    <span id="a-tiempo-hoy">0</span>
                                    <span class="metrica-porcentaje" id="porcentaje-a-tiempo-hoy">(0%)</span>
                                </p>
                            </div>

                            <div class="metrica metrica-alerta">
                                <p class="metrica-etiqueta">Retardos</p>
                                <p class="metrica-valor">
                                    <span id="retardos-hoy">0</span>
                                    <span class="metrica-porcentaje" id="porcentaje-retardos-hoy">(0%)</span>
                                </p>
                            </div>
                        </div>

                        <ul class="dashboard-lista" id="lista-asistencia-hoy">
                            <li class="dashboard-vacio">Cargando asistencias...</li>
                        </ul>
                    </div>

                    <!-- Resumen de asistencia del semestre -->
                    <div class="dashboard-card">
                        <h2 class="dashboard-card-titulo">Asistencia total</h2>
                        <p class="dashboard-card-descripcion">Acumulado del semestre actual</p>

                        <div class="metricas metricas-1">
                            <div class="metrica metrica-grande">
                                <p class="metrica-etiqueta">Total de asistencias</p>
                                <p class="metrica-valor" id="total-registros">0</p>
                            </div>
                        </div>

                        <div class="metricas metricas-2">
                            <div class="metrica metrica-exito metrica-grande">
                                <p class="metrica-etiqueta">A tiempo</p>
                                <p class="metrica-valor" id="entradas-a-tiempo">0</p>
                            </div>

                            <div class="metrica metrica-alerta metrica-grande">
                                <p class="metrica-etiqueta">Retardos</p>
                                <p class="metrica-valor" id="total-retardos">0</p>
                            </div>
                        </div>

                        <p class="metrica-etiqueta">Puntualidad del semestre</p>
                        <p class="metrica-valor" id="porcentaje-puntualidad">0%</p>
                    </div>

                    <!-- Advertencias -->
                    <!-- <div class="dashboard-card">
                        <h2 class="dashboard-card-titulo">¿Quiénes están en riesgo?</h2>
                        <p class="dashboard-card-descripcion">
                            Empleados con advertencias pendientes por retardos
                        </p>

                        <ul class="dashboard-lista" id="lista-riesgo">
                            <li class="dashboard-vacio">Cargando notificaciones...</li>
                        </ul>
                    </div> -->

                    <!-- Avisos de despido -->
                    <!-- <div class="dashboard-card">
                        <h2 class="dashboard-card-titulo">¿Quiénes están en proceso de despido?</h2>
                        <p class="dashboard-card-descripcion">
                            Empleados con avisos pendientes para revisión de Recursos Humanos
                        </p>

                        <ul class="dashboard-lista" id="lista-despido">
                            <li class="dashboard-vacio">Cargando notificaciones...</li>
                        </ul>
                    </div> -->

                </div>
            </section>
        </main>
    </div>

<script type="module" src="http://localhost:5173/resources/js/dashboard/admin.js"></script>
</body>

</body>
</html>
