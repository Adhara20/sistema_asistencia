<?php

declare(strict_types=1);

class Horario
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function obtenerIdActualPorSemestre(int $idSemestre): int
    {
        $sql = "CALL obtener_id_horario_actual(:p_id_semestre, @p_id_horario)";
        $stmt = $this->db->prepare($sql);
        $stmt->bindParam(':p_id_semestre', $idSemestre, PDO::PARAM_INT);
        $stmt->execute();
        $stmt->closeCursor();

        $sqlSalida = "SELECT @p_id_horario AS id_horario";
        $stmtSalida = $this->db->prepare($sqlSalida);
        $stmtSalida->execute();
        $fila = $stmtSalida->fetch(PDO::FETCH_ASSOC);
        $stmtSalida->closeCursor();

        $idHorario = (int) ($fila['id_horario'] ?? 0);

        if ($idHorario <= 0) {
            throw new RuntimeException('No se obtuvo un horario actual válido.');
        }

        return $idHorario;
    }

    public function obtenerHorasActualesPorSemestre(int $idSemestre): array
    {
        $sql = "CALL obtener_hora_entrada_salida(:h_id_semestre, @h_hora_entrada, @h_hora_salida_programada)";
        $stmt = $this->db->prepare($sql);
        $stmt->bindParam(':h_id_semestre', $idSemestre, PDO::PARAM_INT);
        $stmt->execute();
        $stmt->closeCursor();

        $sqlSalida = "SELECT @h_hora_entrada AS hora_entrada, @h_hora_salida_programada AS hora_salida";
        $stmtSalida = $this->db->prepare($sqlSalida);
        $stmtSalida->execute();
        $fila = $stmtSalida->fetch(PDO::FETCH_ASSOC);
        $stmtSalida->closeCursor();

        return [
            'hora_entrada' => $fila['hora_entrada'] ?? null,
            'hora_salida'  => $fila['hora_salida'] ?? null,
        ];
    }

    public function actualizarActual(string $horaEntrada, string $horaSalida): array
    {
        $sql = "CALL actualizar_horario(:p_hora_entrada, :p_hora_salida)";
        $stmt = $this->db->prepare($sql);

        $stmt->bindParam(':p_hora_entrada', $horaEntrada, PDO::PARAM_STR);
        $stmt->bindParam(':p_hora_salida', $horaSalida, PDO::PARAM_STR);
        $stmt->execute();

        $resultado = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
        $stmt->closeCursor();

        return $resultado;
    }
    
}