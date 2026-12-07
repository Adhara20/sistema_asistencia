<?php


require_once __DIR__ . '/Conexion.php';

class Asistencia
{
    private PDO $conexion;

    public function __construct()
    {
        $conexionBD = new Conexion();
        $this->conexion = $conexionBD->conectar();
    }

    public function consultarAccionAsistencia(string $codigo): array
    {
        $sql = 'CALL consultar_accion_asistencia(:codigo)';

        $stmt = $this->conexion->prepare($sql);
        $stmt->bindParam(':codigo', $codigo, PDO::PARAM_STR);
        $stmt->execute();

        $resultado = $stmt->fetch(PDO::FETCH_ASSOC);

        $stmt->closeCursor();

        if ($resultado === false) {
            throw new RuntimeException(
                'El procedimiento no devolvió un resultado.'
            );
        }

        return $resultado;
    }

    public function registrarAsistencia(string $codigo): array
    {
        $sql = 'CALL registrar_asistencia(:codigo)';

        $stmt = $this->conexion->prepare($sql);
        $stmt->bindParam(':codigo', $codigo, PDO::PARAM_STR);
        $stmt->execute();

        $asistencia = $stmt->fetch(PDO::FETCH_ASSOC);

        $stmt->closeCursor();

        if ($asistencia === false) {
            throw new RuntimeException(
                'El procedimiento no devolvió un resultado.'
            );
        }

        return $asistencia;
    }
}
