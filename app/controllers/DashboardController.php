
<?php

require_once __DIR__ . '/../models/Dashboard.php';

class DashboardController
{
    private Dashboard $dashboard;

    public function __construct(Dashboard $dashboard)
    {
        $this->dashboard = $dashboard;
    }

    public function obtenerDashboardAdministrador(
        array $sesion
    ): array {
        // Validar que exista una sesión de administrador.
        if (
            !isset($sesion['id_usuario'], $sesion['rol'])
            || $sesion['rol'] !== 'Administrador'
        ) {
            throw new RuntimeException(
                'No tienes permiso para consultar este dashboard'
            );
        }

        // Consultar los datos de cada sección.
        $asistenciaHoy = $this->dashboard
            ->obtenerAsistenciaHoy();

        $resumenSemestre = $this->dashboard
            ->obtenerResumenSemestre();

        $notificaciones = $this->dashboard
            ->obtenerNotificacionesAdmin();

        // Preparar los datos para el endpoint.
        return [
            'asistencia_hoy' => $asistenciaHoy,
            'resumen_semestre' => $resumenSemestre,
            'notificaciones' => $notificaciones
        ];
    }
}
