
<?php

require_once __DIR__ . '/Conexion.php';

class Dashboard
{
    private PDO $conexion;

    public function __construct()
    {
        $conexionBD = new Conexion();
        $this->conexion = $conexionBD->conectar();
    }

    public function obtenerAsistenciaHoy(): array
    {
        $sql = "CALL dashboard_asistencia_hoy()";

        $stmt = $this->conexion->prepare($sql);
        $stmt->execute();

        $datos = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $stmt->closeCursor();

        return $datos;
    }

    public function obtenerResumenSemestre(): array
    {
        $sql = "CALL dashboard_resumen_semestre()";

        $stmt = $this->conexion->prepare($sql);
        $stmt->execute();

        $datos = $stmt->fetch(PDO::FETCH_ASSOC);

        $stmt->closeCursor();

        // El procedimiento de resumen devuelve una sola fila.
        return $datos ?: [
            'total_registros' => 0,
            'entradas_a_tiempo' => 0,
            'total_retardos' => 0,
            'porcentaje_puntualidad' => 0
        ];
    }

    public function obtenerNotificacionesAdmin(): array
    {
        $sql = "CALL dashboard_notificaciones_admin()";

        $stmt = $this->conexion->prepare($sql);
        $stmt->execute();

        $datos = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $stmt->closeCursor();

        return $datos;
    }
}
