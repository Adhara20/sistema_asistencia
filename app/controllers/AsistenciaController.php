
<?php

require_once __DIR__ . '/../models/Asistencia.php';

class AsistenciaController
{
    private Asistencia $modeloAsistencia;

    public function __construct()
    {
        $this->modeloAsistencia = new Asistencia();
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
}
