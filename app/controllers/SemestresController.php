<?php

require_once __DIR__ . '/../models/Semestres.php';

class SemestresController
{
    private PDO $conn;
    private Semestres $semestreModel;

    public function __construct(PDO $conn)
    {
        $this->conn = $conn;
        $this->semestreModel = new Semestres($conn);
    }

    private function esAdministrador(int $idUsuario): bool
    {
        $sql_ObtenerRol = "CALL obtener_por_id (:id)";
        $stmt_ObtenerRol = $this->conn->prepare($sql_ObtenerRol);
        $stmt_ObtenerRol->bindParam(':id', $idUsuario, PDO::PARAM_INT);
        $stmt_ObtenerRol->execute();

        $usuario = $stmt_ObtenerRol->fetch(PDO::FETCH_ASSOC);
        $stmt_ObtenerRol->closeCursor();

        return ($usuario['rol'] ?? '') === 'Administrador';
    }

    public function finalizar(array $data, int $idAdministrador): array
    {
        if ($idAdministrador <= 0) {
            return [
                'success' => false,
                'mensaje' => 'Administrador no válido.'
            ];
        }

        if (!$this->esAdministrador($idAdministrador)) {
            return [
                'success' => false,
                'mensaje' => 'No tienes permisos de administrador.'
            ];
        }

        if (!isset($data['iniciar_nuevo'])) {
            return [
                'success' => false,
                'mensaje' => 'Debes indicar si el nuevo semestre se iniciará ahora o después.'
            ];
        }

        $iniciarNuevo = filter_var(
            $data['iniciar_nuevo'],
            FILTER_VALIDATE_BOOLEAN,
            FILTER_NULL_ON_FAILURE
        );

        if ($iniciarNuevo === null) {
            return [
                'success' => false,
                'mensaje' => 'Opción de inicio de semestre no válida.'
            ];
        }

        try {
            $finalizado = $this->semestreModel->finalizar($idAdministrador, $iniciarNuevo);

            if (!$finalizado) {
                return [
                    'success' => false,
                    'mensaje' => 'No se pudo finalizar el semestre.'
                ];
            }

            $mensaje = $iniciarNuevo
                ? 'Semestre cerrado correctamente. El nuevo semestre quedó como Actual.'
                : 'Semestre cerrado correctamente. El nuevo semestre quedó como Programado.';

            return [
                'success' => true,
                'mensaje' => $mensaje
            ];
        } catch (PDOException $e) {
            error_log($e->getMessage());

            return [
                'success' => false,
                'mensaje' => 'Error al finalizar el semestre.'
            ];
        }
    }

    public function inicializar(array $data, int $idAdministrador): array
    {
        if ($idAdministrador <= 0) {
            return [
                'success' => false,
                'mensaje' => 'Administrador no válido.'
            ];
        }

        if (!$this->esAdministrador($idAdministrador)) {
            return [
                'success' => false,
                'mensaje' => 'No tienes permisos de administrador.'
            ];
        }

        $idSemestre = filter_var(
            $data['id_semestre'] ?? null,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );

        if ($idSemestre === false || $idSemestre === null) {
            return [
                'success' => false,
                'mensaje' => 'Semestre no válido.'
            ];
        }

        try {
            $iniciado = $this->semestreModel->inicializar($idSemestre, $idAdministrador);

            if (!$iniciado) {
                return [
                    'success' => false,
                    'mensaje' => 'No se pudo iniciar el semestre.'
                ];
            }

            return [
                'success' => true,
                'mensaje' => 'Semestre iniciado correctamente.'
            ];
        } catch (PDOException $e) {
            error_log($e->getMessage());

            return [
                'success' => false,
                'mensaje' => 'Error al iniciar el semestre.'
            ];
        }
    }

    public function filtrar(string $estado = '', string $semestre = ''): array
    {
        $estadoMinuscula = mb_strtolower(trim($estado), 'UTF-8');

        $mapaEstados = [
            'en curso'   => 'En curso',
            'programado' => 'Programado',
            'cerrado'    => 'Cerrado',
        ];

        $estadoLimpio = $mapaEstados[$estadoMinuscula] ?? '';
        $semestreLimpio = trim($semestre);

        $semestres = $this->semestreModel->filtrar($estadoLimpio, $semestreLimpio);
        $mapaAdmins = $this->semestreModel->listarAdministradores();

        return array_map(static function (array $fila) use ($mapaAdmins): array {
            $cerradoPorRaw = trim((string) ($fila['cerrado_por'] ?? ''));

            if ($cerradoPorRaw === '' || $cerradoPorRaw === '0') {
                $cerradoPorNombre = '—';
            } elseif (ctype_digit($cerradoPorRaw) && isset($mapaAdmins[(int) $cerradoPorRaw])) {
                $cerradoPorNombre = $mapaAdmins[(int) $cerradoPorRaw];
            } else {
                $cerradoPorNombre = $mapaAdmins[$cerradoPorRaw] ?? $cerradoPorRaw;
            }

            $fila['cerrado_por_nombre'] = $cerradoPorNombre;
            return $fila;
        }, $semestres);
    }

}