<?php

require_once __DIR__ . '/../models/Semestres.php';

class SemestresController
{
    private PDO $conn;
    private Semestres $semestreModel;

    public function __construct(PDO $conn)
    {
        $this->conn          = $conn;
        $this->semestreModel = new Semestres($conn);
    }

    private function esAdministrador(int $idUsuario): bool
    {
        $sql_ObtenerRol  = "CALL obtener_por_id (:id)";
        $stmt_ObtenerRol = $this->conn->prepare($sql_ObtenerRol);
        $stmt_ObtenerRol->bindParam(':id', $idUsuario, PDO::PARAM_INT);
        $stmt_ObtenerRol->execute();

        $usuario = $stmt_ObtenerRol->fetch(PDO::FETCH_ASSOC);
        $stmt_ObtenerRol->closeCursor();

        return ($usuario['rol'] ?? '') === 'Administrador';
    }

    public function finalizar(array $datos, int $idUsuario): array
    {
        if ($idUsuario <= 0) {
            return [
                'success' => false,
                'mensaje' => 'Administrador no válido.'
            ];
        }

        if (!$this->esAdministrador($idUsuario)) {
            return [
                'success' => false,
                'mensaje' => 'No tienes permisos de administrador.'
            ];
        }

        if (!isset($datos['iniciar_nuevo'])) {
            return [
                'success' => false,
                'mensaje' => 'Debes indicar si el nuevo semestre se iniciará ahora o después.'
            ];
        }

        $iniciarNuevo = filter_var(
            $datos['iniciar_nuevo'],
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
            $finalizado = $this->semestreModel->finalizar($idUsuario, $iniciarNuevo);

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

    public function inicializar(array $datos, int $idUsuario): array
    {
        if ($idUsuario <= 0) {
            return [
                'success' => false,
                'mensaje' => 'Administrador no válido.'
            ];
        }

        if (!$this->esAdministrador($idUsuario)) {
            return [
                'success' => false,
                'mensaje' => 'No tienes permisos de administrador.'
            ];
        }

        $idSemestre = filter_var(
            $datos['id_semestre'] ?? null,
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
            $iniciado = $this->semestreModel->inicializar($idSemestre, $idUsuario);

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

    private function obtenerNombreUsuarioPorId(int $idUsuario): ?string
    {
        if ($idUsuario <= 0) {
            return null;
        }

        $sql = "CALL obtener_por_id(:id)";
        $stmt = $this->conn->prepare($sql);
        $stmt->bindParam(':id', $idUsuario, PDO::PARAM_INT);
        $stmt->execute();

        $usuario = $stmt->fetch(PDO::FETCH_ASSOC);
        $stmt->closeCursor();

        if (!is_array($usuario)) {
            return null;
        }

        $nombreCompleto = trim((string) ($usuario['nombre_completo'] ?? ''));
        if ($nombreCompleto !== '') {
            return $nombreCompleto;
        }

        $nombres = trim((string) ($usuario['nombres'] ?? ''));
        $apellidos = trim((string) ($usuario['apellidos'] ?? ''));
        $combinado = trim($nombres . ' ' . $apellidos);

        if ($combinado !== '') {
            return $combinado;
        }

        foreach (['nombre', 'usuario', 'correo_electronico'] as $campo) {
            $valor = trim((string) ($usuario[$campo] ?? ''));
            if ($valor !== '') {
                return $valor;
            }
        }

        return null;
    }

    public function filtrar(string $estado = '', string $semestre = ''): array
    {
        $estadoMinuscula = mb_strtolower(trim($estado), 'UTF-8');

        $mapaEstados = [
            'en curso'   => 'En curso',
            'programado' => 'Programado',
            'cerrado'    => 'Cerrado',
        ];

        $estadoLimpio   = $mapaEstados[$estadoMinuscula] ?? '';
        $semestreLimpio = trim($semestre);

        $semestres     = $this->semestreModel->filtrar($estadoLimpio, $semestreLimpio);
        $mapaAdmins    = $this->semestreModel->listarAdministradores();
        $cacheUsuarios = [];

        return array_map(function (array $fila) use ($mapaAdmins, &$cacheUsuarios): array {
            $cerradoPorRaw = trim((string) (
                $fila['cerrado_por']
                ?? $fila['id_cerrado_por']
                ?? $fila['cerrado_por_id']
                ?? ''
            ));

            if ($cerradoPorRaw === '' || $cerradoPorRaw === '0') {
                $cerradoPorNombre = '—';
            } elseif (ctype_digit($cerradoPorRaw)) {
                $id = (int) $cerradoPorRaw;

                if (isset($mapaAdmins[$id])) {
                    $cerradoPorNombre = $mapaAdmins[$id];
                } elseif (isset($mapaAdmins[$cerradoPorRaw])) {
                    $cerradoPorNombre = $mapaAdmins[$cerradoPorRaw];
                } else {
                    if (!array_key_exists($id, $cacheUsuarios)) {
                        $cacheUsuarios[$id] = $this->obtenerNombreUsuarioPorId($id);
                    }
                    $cerradoPorNombre = $cacheUsuarios[$id] ?? $cerradoPorRaw;
                }
            } else {
                $cerradoPorNombre = $mapaAdmins[$cerradoPorRaw] ?? $cerradoPorRaw;
            }

            $fila['cerrado_por_nombre'] = $cerradoPorNombre;
            return $fila;
        }, $semestres);
    }
}