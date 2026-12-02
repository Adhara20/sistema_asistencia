
<?php

require_once __DIR__ . '/../models/Usuarios.php';
require_once __DIR__ . '/../models/Departamentos.php';

class UsuariosController
{
    private Usuarios $usuarioModel;
    private Departamentos $departamentoModel;

    public function __construct(PDO $conn)
    {
        $this->usuarioModel = new Usuarios($conn);
        $this->departamentoModel = new Departamentos($conn);
    }

    // Obtener departamentos desde el modelo Departamentos
    public function obtenerDepartamentos(): array
    {
        return $this->departamentoModel->obtenerTodos();
    }

    // Registrar un usuario según su rol
    public function registrar(array $post): string
    {
        $rol = $post['rol'] ?? '';

        $codigoUsuario = trim($post['num_empleado'] ?? '');
        $nombres = trim($post['nombres'] ?? '');
        $apellidos = trim($post['apellidos'] ?? '');
        $puesto = trim($post['puesto'] ?? '');
        $correo = trim($post['correo'] ?? '');
        $password = (string) ($post['password'] ?? '');

        // Validar el rol recibido
        if (!in_array($rol, ['Empleado', 'Administrador', 'Registradora'], true)) {
            return "Rol de usuario no válido.";
        }

        // Validar los campos comunes
        if ($nombres === '' ||  $password === '') {
            return "Completa los campos obligatorios.";
        }

        // Validar campos específicos según el rol
        $data = [
            'codigo_usuario' => $codigoUsuario,
            'nombres' => $nombres,
            'password' => $password
        ];


        if ($rol === 'Empleado' || $rol === 'Administrador') {
            if ($codigoUsuario === '' ||  $apellidos === '' || $puesto === '' || $correo === '') {
                return "Completa los campos obligatorios.";
            }

            // Validar formato de correo
            if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
                return "Correo electrónico inválido.";
            }

            $data['apellidos'] = $apellidos;
            $data['puesto'] = $puesto;
            $data['correo_electronico'] = $correo;
        }

        if ($rol === 'Empleado') {
            $fkDepartamento = filter_var(
                $post['departamento'] ?? '',
                FILTER_VALIDATE_INT,
                ['options' => ['min_range' => 1]]
            );

            if ($fkDepartamento === false) {
                return "Selecciona un departamento válido.";
            }

            $data['fk_departamento'] = $fkDepartamento;
        }

        // Validar la contraseña

        // Mínimo 8 caracteres
        if (strlen($password) < 8) {
            return "La contraseña debe tener al menos 8 caracteres.";
        }

        // Al nmenos una minuscyula
        if (!preg_match('/[a-z]/', $password)) {
            return "La contraseña debe contener al menos una letra minúscula.";
        }
        // Al menos una mayuscula
        if (!preg_match('/[A-Z]/', $password)) {
            return "La contraseña debe contener al menos una letra mayúscula.";
        }
        // Al menos un número
        if (!preg_match('/[0-9]/', $password)) {
            return "La contraseña debe contener al menos un número.";
        }
        // Al menos un caracter especial
        if (!preg_match('/[^a-zA-Z0-9]/', $password)) {
            return "La contraseña debe contener al menos un carácter especial.";
        }

        try {
            $creado = $this->usuarioModel->crear($data, $rol);

            return $creado
                ? "Usuario registrado correctamente."
                : "No se pudo registrar el usuario.";

        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                return "El correo electrónico o código de usuario ya está registrado.";
            }

            // Registrar el error real en el log del servidor.
            error_log($e->getMessage());

            return "Error al registrar el usuario.";
        }
    }
}
