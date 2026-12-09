<?php

declare(strict_types=1);

require_once __DIR__ . '/../models/Horario.php';
require_once __DIR__ . '/../models/Semestres.php';

class HorarioController
{
    private PDO $conn;
    private Horario $horarioModel;
    private Semestres $semestreModel;

    public function __construct(PDO $conn)
    {
        $this->conn = $conn;
        $this->horarioModel = new Horario($conn);
        $this->semestreModel = new Semestres($conn);
    }

    private function esAdministrador(int $idUsuario): bool
    {
        if ($idUsuario <= 0) {
            return false;
        }

        $sql_ObtenerRol = "CALL obtener_por_id (:id)";
        $stmt_ObtenerRol = $this->conn->prepare($sql_ObtenerRol);
        $stmt_ObtenerRol->bindParam(':id', $idUsuario, PDO::PARAM_INT);
        $stmt_ObtenerRol->execute();

        $usuario = $stmt_ObtenerRol->fetch(PDO::FETCH_ASSOC);
        $stmt_ObtenerRol->closeCursor();

        $rol = trim((string) ($usuario['rol'] ?? ''));

        return mb_strtolower($rol, 'UTF-8') === 'administrador';
    }

    private function traducirError(Throwable $e, string $fallback): string
    {
        $msg = $e->getMessage();

        foreach ([
            'No existe un semestre vigente',
            'Existe más de un semestre vigente',
            'No se encontró un horario actual para el semestre',
            'Hay varios horarios actuales para este semestre',
            'La hora de salida debe ser posterior a la hora de entrada',
        ] as $conocido) {
            if (str_contains($msg, $conocido)) {
                return $conocido . '.';
            }
        }

        return $fallback;
    }

    private function normalizarHora(mixed $valor): ?string
    {
        if (!is_string($valor)) {
            return null;
        }

        $hora = trim($valor);

        if (preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $hora) === 1) {
            return $hora . ':00';
        }

        if (preg_match('/^([01]\d|2[0-3]):[0-5]\d:[0-5]\d$/', $hora) === 1) {
            return $hora;
        }

        return null;
    }

    private function resolverIdSemestreVigente(): int
    {
        $vigente = $this->semestreModel->obtenerVigente();

        $idSemestre = is_array($vigente)
            ? (int) ($vigente['id_semestre'] ?? 0)
            : (int) $vigente;

        if ($idSemestre <= 0) {
            throw new RuntimeException('No existe un semestre vigente.');
        }

        return $idSemestre;
    }

    public function obtenerHorarioVigente(): array
    {
        try {
            $idSemestre = $this->resolverIdSemestreVigente();

            try {
                $idHorario = $this->horarioModel->obtenerIdActualPorSemestre($idSemestre);
                $horas = $this->horarioModel->obtenerHorasActualesPorSemestre($idSemestre);

                return [
                    'success' => true,
                    'horario' => [
                        'id_semestre'  => $idSemestre,
                        'id_horario'   => $idHorario,
                        'hora_entrada' => $horas['hora_entrada'],
                        'hora_salida'  => $horas['hora_salida'],
                    ],
                ];
            } catch (PDOException | RuntimeException $e) {
                error_log('Sin horario actual para semestre ' . $idSemestre . ': ' . $e->getMessage());

                return [
                    'success' => true,
                    'id_semestre' => $idSemestre,
                    'horario' => null,
                    'mensaje' => 'Este semestre aún no tiene un horario asignado. Captura entrada y salida para guardarlo.',
                ];
            }
        } catch (PDOException | RuntimeException $e) {
            error_log('Error en HorarioController::obtenerHorarioVigente: ' . $e->getMessage());

            return [
                'success' => false,
                'mensaje' => $this->traducirError($e, 'No se pudo cargar el horario del semestre vigente.'),
            ];
        }
    }

    public function actualizarHorario(array $data): array
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $idUsuario = (int) (
            $_SESSION['id_usuario']
            ?? $_SESSION['usuario']['id_usuario']
            ?? $_SESSION['id']
            ?? 0
        );

        error_log('Validando rol horario - SESSION: ' . json_encode($_SESSION) . ' | idUsuario: ' . $idUsuario);

        try {
            if (!$this->esAdministrador($idUsuario)) {
                return [
                    'success' => false,
                    'code'    => 403,
                    'mensaje' => 'Solo el Administrador puede modificar los horarios.',
                ];
            }
        } catch (PDOException | RuntimeException $e) {
            error_log('Error al validar rol en HorarioController::actualizarHorario: ' . $e->getMessage());

            return [
                'success' => false,
                'mensaje' => 'No se pudo verificar el rol del usuario.',
            ];
        }

        $horaEntrada = $this->normalizarHora($data['hora_entrada'] ?? null);
        $horaSalida = $this->normalizarHora($data['hora_salida'] ?? null);

        if ($horaEntrada === null || $horaSalida === null) {
            return [
                'success' => false,
                'mensaje' => 'Debes ingresar una hora de entrada y salida válidas.',
            ];
        }

        if ($horaSalida <= $horaEntrada) {
            return [
                'success' => false,
                'mensaje' => 'La hora de salida debe ser posterior a la hora de entrada.',
            ];
        }

        try {
            $resultado = $this->horarioModel->actualizarActual($horaEntrada, $horaSalida);

            return [
                'success' => true,
                'mensaje' => (string) ($resultado['mensaje'] ?? 'Horario actualizado correctamente.'),
                'horario' => $resultado,
            ];
        } catch (PDOException | RuntimeException $e) {
            error_log('Error en HorarioController::actualizarHorario: ' . $e->getMessage());

            return [
                'success' => false,
                'mensaje' => $this->traducirError($e, 'Error al guardar el horario.'),
            ];
        }
    }
}