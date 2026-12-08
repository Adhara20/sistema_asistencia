
<?php

require_once __DIR__ . '/../models/Conexion.php';
require_once __DIR__ . '/../models/Asistencia.php';
require_once __DIR__ . '/../models/Semestres.php';


class AsistenciaController
{
    private Asistencia $modeloAsistencia;
    private Semestres $modeloSemestres;

    public function __construct()
    {
        $this->modeloAsistencia = new Asistencia();

        $conexionBD = new Conexion();
        $db = $conexionBD->conectar();

        $this->modeloSemestres = new Semestres($db);
    }

    public function registrar(array $datos): array
    {
        $codigo = $this->validarFormatoCodigo($datos);

        if (is_array($codigo)) {
            return $codigo;
        }

        $resultado = $this->modeloAsistencia->registrarAsistencia($codigo);

        return [
            'ok' => true,
            'datos' => $resultado
        ];
    }

    public function consultarAccion(array $datos): array
    {
        $codigo = $this->validarFormatoCodigo($datos);

        if (is_array($codigo)) {
            return $codigo;
        }

        $resultado = $this->modeloAsistencia
            ->consultarAccionAsistencia($codigo);

        return [
            'ok' => true,
            'datos' => $resultado
        ];
    }

    private function validarFormatoCodigo(array $datos): string|array
    {
        $codigo = $datos['codigo'] ?? null;

        if (!is_string($codigo)) {
            return [
                'ok' => false,
                'mensaje' => 'Debes proporcionar un código válido.'
            ];
        }

        $codigo = trim($codigo);

        if ($codigo === '') {
            return [
                'ok' => false,
                'mensaje' => 'El código del empleado es obligatorio.'
            ];
        }

        if (strlen($codigo) > 10) {
            return [
                'ok' => false,
                'mensaje' => 'El código no puede superar los 10 caracteres.'
            ];
        }

        return $codigo;
    }

    // HISTORIAL DE ASISTENCIA --------------------------------------------->>>

    public function consultarHistorial(array $datos, array $sesion): array
    {
        // El usuario debe estar autenticado.
        $idConsultante = $sesion['id_usuario'] ?? null;
        $rol = $sesion['rol'] ?? null;
        // Metodo por el que logeo (credenciales o google)
        $metodoLogin = $sesion['metodo_login'] ?? null;

        if (!is_int($idConsultante) || $idConsultante <= 0) {
            return [
                'ok' => false,
                'mensaje' => 'La sesión no contiene un usuario válido.'
            ];
        }

        // Determinar el alcance según la sesión autenticada.
        if ($rol === 'Empleado') {
            $alcance = 'PERSONAL';
        } elseif (
            $rol === 'Administrador'
            && $metodoLogin === 'credenciales'
        ) {
            $alcance = 'PERSONAL';
        } elseif (
            $rol === 'Administrador'
            && $metodoLogin === 'google'
        ) {
            $alcance = 'GENERAL';
        } else {
            return [
                'ok' => false,
                'mensaje' => 'No tienes permiso para consultar el historial.'
            ];
        }

        // Validar y normalizar filtros.
        $idSemestre = $this->validarIdOpcional(
            $datos['id_semestre'] ?? null
        );

        if ($idSemestre === false) {
            return [
                'ok' => false,
                'mensaje' => 'El semestre seleccionado no es válido.'
            ];
        }

        $idDepartamento = $this->validarIdOpcional(
            $datos['id_departamento'] ?? null
        );

        if ($idDepartamento === false) {
            return [
                'ok' => false,
                'mensaje' => 'El departamento seleccionado no es válido.'
            ];
        }

        $fechaDesde = $this->validarFechaOpcional(
            $datos['fecha_desde'] ?? null
        );

        $fechaHasta = $this->validarFechaOpcional(
            $datos['fecha_hasta'] ?? null
        );

        if ($fechaDesde === false || $fechaHasta === false) {
            return [
                'ok' => false,
                'mensaje' => 'Las fechas proporcionadas no son válidas.'
            ];
        }

        if (
            $fechaDesde !== null
            && $fechaHasta !== null
            && $fechaDesde > $fechaHasta
        ) {
            return [
                'ok' => false,
                'mensaje' => 'La fecha inicial no puede ser posterior a la final.'
            ];
        }

        $empleado = $datos['empleado'] ?? null;

        if ($empleado !== null && !is_string($empleado)) {
            return [
                'ok' => false,
                'mensaje' => 'El filtro de empleado no es válido.'
            ];
        }

        $empleado = $empleado !== null ? trim($empleado) : null;

        $estatusEntrada = $datos['estatus_entrada'] ?? null;
        $estatusSalida = $datos['estatus_salida'] ?? null;

        if (
            $estatusEntrada !== null
            && !in_array($estatusEntrada, ['A tiempo', 'Retraso'], true)
        ) {
            return [
                'ok' => false,
                'mensaje' => 'El estatus de entrada no es válido.'
            ];
        }

        if (
            $estatusSalida !== null
            && !in_array(
                $estatusSalida,
                ['Horas Completas', 'Horas Incompletas', 'Tiempo Extra'],
                true
            )
        ) {
            return [
                'ok' => false,
                'mensaje' => 'El estatus de salida no es válido.'
            ];
        }

        // Los filtros generales no deben alterar el historial personal.
        if ($alcance === 'PERSONAL') {
            $empleado = null;
            $idDepartamento = null;
        }

        $resultado = $this->modeloAsistencia->consultarHistorial(
            $idConsultante,
            $idSemestre,
            $alcance,
            $fechaDesde,
            $fechaHasta,
            $empleado,
            $idDepartamento,
            $estatusEntrada,
            $estatusSalida
        );

        return [
            'ok' => true,
            'datos' => $resultado
        ];
    }


    private function validarIdOpcional(mixed $valor): int|false|null
    {
        if ($valor === null || $valor === '') {
            return null;
        }

        if (!is_int($valor) && !(
            is_string($valor) && ctype_digit($valor)
        )) {
            return false;
        }

        $id = filter_var($valor, FILTER_VALIDATE_INT);

        return ($id !== false && $id > 0) ? $id : false;
    }

    private function validarFechaOpcional(mixed $valor): string|false|null
    {
        if ($valor === null || $valor === '') {
            return null;
        }

        if (!is_string($valor)) {
            return false;
        }

        $fecha = DateTimeImmutable::createFromFormat('!Y-m-d', $valor);
        $errores = DateTimeImmutable::getLastErrors();

        if (
            $fecha === false
            || ($errores !== false
                && ($errores['warning_count'] > 0
                    || $errores['error_count'] > 0))
            || $fecha->format('Y-m-d') !== $valor
        ) {
            return false;
        }

        return $valor;
    }

    public function consultarRetardosSemestreActual(
        int $idUsuario
    ): int {
        $idSemestre = $this->modeloSemestres->obtenerVigente();

        return $this->modeloAsistencia->contarRetardos(
            $idUsuario,
            $idSemestre
        );
    }

}
