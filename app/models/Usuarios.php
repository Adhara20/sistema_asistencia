<?php

class Usuarios
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function existeCorreoOCodigo(string $correoElectronico, string $codigoUsuario): bool
    {
        $sql_codigo = "CALL existeCodigoUsuario(:codigo)";
        $stmt_codigo = $this->db->prepare($sql_codigo);
        $stmt_codigo->bindParam(':codigo', $codigoUsuario, PDO::PARAM_STR);
        $stmt_codigo->execute();

        $existeCodigo = (bool) $stmt_codigo->fetchColumn();

        $stmt_codigo->closeCursor();

        if ($existeCodigo) {
            return true;
        }

        $sql_correo = "CALL existeCorreo(:correo, NULL)";
        $stmt_correo = $this->db->prepare($sql_correo);
        $stmt_correo->bindParam(':correo', $codigoUsuario, PDO::PARAM_STR);
        $stmt_correo->execute();

        $existeCorreo = (bool) $stmt_correo->fetchColumn();

        $stmt_correo->closeCursor();

        return $existeCorreo;

    }

    public function obtenerDepartamentos(): array
    {
        $sql = "SELECT id_departamento, departamento
                FROM departamentos
                ORDER BY departamento ASC";

        $stmt = $this->db->query($sql);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }


    public function crear(array $data, string $rol): bool
    {
        // Generar el hash de la contraseña
        $passwordHash = password_hash($data['password'], PASSWORD_DEFAULT);

        // Generar el token del usuario
        $tokenUsuario = bin2hex(random_bytes(32));

        // Ejecutar procedimiento de acuerdo al rol
        switch ($rol) {
            case 'Empleado':
                $sql = "CALL registrar_empleado(
                    :codigo, :nombres, :apellidos, :puesto,
                    :departamento, :correo, :password, :token
                )";

                $parametros = [
                    ':codigo' => $data['codigo_usuario'],
                    ':nombres' => $data['nombres'],
                    ':apellidos' => $data['apellidos'],
                    ':puesto' => $data['puesto'],
                    ':departamento' => (int) $data['fk_departamento'],
                    ':correo' => $data['correo_electronico'],
                    ':password' => $passwordHash,
                    ':token' => $tokenUsuario
                ];
                break;

            case 'Administrador':
                $sql = "CALL registrar_admin(
                    :codigo, :nombres, :apellidos, :puesto,
                    :correo, :password, :token
                )";

                $parametros = [
                    ':codigo' => $data['codigo_usuario'],
                    ':nombres' => $data['nombres'],
                    ':apellidos' => $data['apellidos'],
                    ':puesto' => $data['puesto'],
                    ':correo' => $data['correo_electronico'],
                    ':password' => $passwordHash,
                    ':token' => $tokenUsuario
                ];
                break;

            case 'Registradora':
                $sql = "CALL registrar_registradora(
                    :ubicacion, :password, :token
                )";

                $parametros = [
                    ':ubicacion' => $data['nombres'],
                    ':password' => $passwordHash,
                    ':token' => $tokenUsuario
                ];
                break;

            default:
                throw new InvalidArgumentException('Rol no válido.');
        }

        // Preparar y ejecutar el procedimiento
        $stmt = $this->db->prepare($sql);
        $stmt->execute($parametros);
        $stmt->closeCursor();

        return true;
    }

}
