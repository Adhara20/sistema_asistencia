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

    // HISTORIAL DE ASISTENCIA -------------------------------------------->>


    public function consultarHistorial(
        int $idConsultante,
        ?int $idSemestre = null,
        string $alcance = 'PERSONAL',
        ?string $fechaDesde = null,
        ?string $fechaHasta = null,
        ?string $empleado = null,
        ?int $idDepartamento = null,
        ?string $estatusEntrada = null,
        ?string $estatusSalida = null
    ): array {

        $sql = 'CALL filtrar_asistencia(
            :id_consultante,
            :id_semestre,
            :fecha_desde,
            :fecha_hasta,
            :empleado,
            :id_departamento,
            :estatus_entrada,
            :estatus_salida,
            :alcance
        )';

        $stmt = $this->conexion->prepare($sql);

        $stmt->bindValue(':id_consultante', $idConsultante, PDO::PARAM_INT);

        $stmt->bindValue(':id_semestre', $idSemestre, $idSemestre === null ? PDO::PARAM_NULL : PDO::PARAM_INT);

        $stmt->bindValue(':fecha_desde', $fechaDesde, $fechaDesde === null ? PDO::PARAM_NULL : PDO::PARAM_STR);

        $stmt->bindValue(':fecha_hasta', $fechaHasta, $fechaHasta === null ? PDO::PARAM_NULL : PDO::PARAM_STR);

        $stmt->bindValue(':empleado', $empleado, $empleado === null ? PDO::PARAM_NULL : PDO::PARAM_STR);

        $stmt->bindValue(':id_departamento', $idDepartamento, $idDepartamento === null ? PDO::PARAM_NULL : PDO::PARAM_INT);

        $stmt->bindValue(':estatus_entrada', $estatusEntrada, $estatusEntrada === null ? PDO::PARAM_NULL : PDO::PARAM_STR);

        $stmt->bindValue(':estatus_salida', $estatusSalida, $estatusSalida === null ? PDO::PARAM_NULL : PDO::PARAM_STR);

        $stmt->bindValue(':alcance', $alcance, PDO::PARAM_STR);

        $stmt->execute();

        $resultados = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $stmt->closeCursor();

        return $resultados;
    }

    public function contarRetardos(
        int $idUsuario,
        int $idSemestre
    ): int {

        $sql = 'CALL contar_retardos(:id_usuario, :id_semestre, @total_retardos)';

        $stmt = $this->conexion->prepare($sql);
        $stmt->bindValue(':id_usuario', $idUsuario, PDO::PARAM_INT);
        $stmt->bindValue(':id_semestre', $idSemestre, PDO::PARAM_INT);
        $stmt->execute();
        $stmt->closeCursor();

        $stmt = $this->conexion->query('SELECT @total_retardos AS total_retardos');
        $resultado = $stmt->fetch(PDO::FETCH_ASSOC);
        $stmt->closeCursor();

        return (int) ($resultado['total_retardos'] ?? 0);
    }

}
