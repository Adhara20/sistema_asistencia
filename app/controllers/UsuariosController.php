<?php

require_once __DIR__ . '/../models/Usuarios.php';
require_once __DIR__ . '/../models/Departamentos.php';
require_once __DIR__ . '/AsistenciaController.php';


/**
 * Responsabilidad: validar los datos, decidir qué método del modelo ejecutar
 * y devolver el resultado. No habla de HTTP, HTML ni SweetAlert.
 */
class UsuariosController
{
    private Usuarios $usuarioModel;
    private Departamentos $departamentoModel;
    private AsistenciaController $asistenciaController;

    public function __construct(PDO $conn)
    {
        $this->usuarioModel = new Usuarios($conn);
        $this->departamentoModel = new Departamentos($conn);
        $this->asistenciaController = new AsistenciaController();

    }

    public function obtenerDepartamentos(): array
    {
        return $this->departamentoModel->obtenerTodos();
    }

    /**
     * Registra un usuario según su rol.
     * Devuelve SIEMPRE un arreglo ['success' => bool, 'mensaje' => string].
     * Así el endpoint ya no compara textos (frágil) y solo lee 'success'.
     */
    public function registrar(array $post): array
    {
        $rol           = $post['rol'] ?? '';
        $codigoUsuario = trim($post['num_empleado'] ?? '');
        $nombres       = trim($post['nombres'] ?? '');
        $apellidos     = trim($post['apellidos'] ?? '');
        $puesto        = trim($post['puesto'] ?? '');
        $correo        = trim($post['correo'] ?? '');
        $password      = (string) ($post['password'] ?? '');

        // El rol viene del formulario, pero el servidor NO confía en él: se revalida.
        if (!in_array($rol, ['Empleado', 'Administrador', 'Registradora'], true)) {
            return $this->respuesta(false, 'Rol de usuario no válido.');
        }

        // Campos que todos los roles necesitan.
        if ($nombres === '' || $password === '') {
            return $this->respuesta(false, 'Completa los campos obligatorios.');
        }

        // Longitudes máximas = tamaño de las columnas/parámetros de los procedures.
        // mb_strlen cuenta caracteres (strlen contaría de más con acentos y ñ).
        if (mb_strlen($nombres) > 80 || mb_strlen($apellidos) > 80
            || mb_strlen($puesto) > 30 || mb_strlen($correo) > 100
            || mb_strlen($codigoUsuario) > 10) {
            return $this->respuesta(false, 'Alguno de los campos excede la longitud permitida.');
        }

        // Datos que se mandarán al modelo (se van llenando según el rol).
        $data = ['nombres' => $nombres, 'password' => $password];

        // Empleado y Administrador comparten estos campos.
        if ($rol === 'Empleado' || $rol === 'Administrador') {
            if ($codigoUsuario === '' || $apellidos === '' || $puesto === '' || $correo === '') {
                return $this->respuesta(false, 'Completa los campos obligatorios.');
            }
            if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
                return $this->respuesta(false, 'Correo electrónico inválido.');
            }

            $data['codigo_usuario']     = $codigoUsuario;
            $data['apellidos']          = $apellidos;
            $data['puesto']             = $puesto;
            $data['correo_electronico'] = $correo;
        }

        // Solo el Empleado elige departamento (el Administrador va a RH
        // automáticamente, lo asigna el procedure registrar_admin).
        if ($rol === 'Empleado') {
            $fkDepartamento = filter_var(
                $post['departamento'] ?? '',
                FILTER_VALIDATE_INT,
                ['options' => ['min_range' => 1]]
            );
            if ($fkDepartamento === false) {
                return $this->respuesta(false, 'Selecciona un departamento válido.');
            }
            $data['fk_departamento'] = $fkDepartamento;
        }

        // Reglas de contraseña del PDF (se validan una sola vez, en un método aparte).
        $errorPassword = $this->validarPassword($password);
        if ($errorPassword !== null) {
            return $this->respuesta(false, $errorPassword);
        }

        try {
            // Duplicados: la registradora no tiene número de empleado ni correo.
            if ($rol !== 'Registradora') {
                if ($this->usuarioModel->existeCodigoUsuario($codigoUsuario)) {
                    return $this->respuesta(false, 'Ese número de empleado ya está registrado.');
                }
                if ($this->usuarioModel->existeCorreo($correo)) {
                    return $this->respuesta(false, 'Ese correo electrónico ya está registrado.');
                }
            }

            $this->usuarioModel->crear($data, $rol);
            return $this->respuesta(true, 'Usuario registrado correctamente.');

        } catch (PDOException $e) {
            // Respaldo: si dos peticiones simultáneas pasan el "existe..." al mismo
            // tiempo, el UNIQUE de la BD lo detiene y cae aquí (código 23000).
            if ($e->getCode() === '23000') {
                return $this->respuesta(false, 'El correo electrónico o número de empleado ya está registrado.');
            }

            // El detalle real solo va al log del servidor, nunca al usuario.
            error_log($e->getMessage());
            return $this->respuesta(false, 'Error al registrar el usuario.');
        }
    }

    /**
     * LOGIN CON CREDENCIALES (número de empleado + contraseña).
     * Lo usan empleados, administradores y registradoras (dispositivos, con su
     * ID tipo REG-001). Un administrador que entra por aquí entra como EMPLEADO
     * (así lo pide el PDF); para entrar como administrador debe usar Google.
     * Por eso el rol de sesión devuelto es 'Empleado' salvo para la registradora.
     * El controlador NO crea la sesión: eso lo hace el endpoint.
     */
    public function login(array $post): array
    {
        $codigo   = trim($post['num_empleado'] ?? '');
        $password = (string) ($post['password'] ?? '');

        if ($codigo === '' || $password === '') {
            return $this->respuesta(false, 'Ingresa tu número de empleado y tu contraseña.');
        }

        // UN SOLO mensaje para cualquier fallo (código inexistente, contraseña
        // mala, usuario dado de baja...). Si dijéramos cuál falló, un atacante
        // podría descubrir qué números de empleado existen.
        $generico = 'Número de empleado o contraseña incorrectos.';

        try {
            $usuario = mb_strlen($codigo) <= 10
                ? $this->usuarioModel->obtenerParaLogin($codigo)
                : null;

            if ($usuario === null) {
                // Verificar un hash tarda; si el usuario no existe respondiéramos
                // al instante y la diferencia de tiempo delataría que no existe.
                // Gastamos un tiempo equivalente.
                password_hash($password, PASSWORD_DEFAULT);
                return $this->respuesta(false, $generico);
            }

            // password_verify compara la contraseña contra el hash guardado.
            if (!password_verify($password, $usuario['password'])
                || $usuario['estatus'] !== 'Activo'
                || !in_array($usuario['rol'], ['Empleado', 'Administrador', 'Registradora'], true)) {
                return $this->respuesta(false, $generico);
            }

            return [
                'success' => true,
                'mensaje' => 'Inicio de sesión correcto.',
                'usuario' => [
                    'id_usuario' => (int) $usuario['id_usuario'],
                    // Admin por credenciales = vista de empleado (ver nota del método).
                    'rol'        => $usuario['rol'] === 'Registradora' ? 'Registradora' : 'Empleado',
                ],
            ];

        } catch (PDOException $e) {
            error_log($e->getMessage());
            return $this->respuesta(false, 'Error al iniciar sesión.');
        }
    }

    /**
     * LOGIN CON GOOGLE (solo administradores).
     * Recibe el "ID token" (JWT) que entrega Google al navegador y lo VERIFICA
     * en el servidor: firma, audiencia (que sea para TU app), emisor y expiración.
     * Nunca se debe confiar en un correo que mande el navegador sin verificar.
     */
    public function loginGoogle(string $idToken): array
    {
        if ($idToken === '') {
            return $this->respuesta(false, 'No se recibió la credencial de Google.');
        }

        require_once dirname(__DIR__, 2) . '/vendor/autoload.php';

        $clientId = $_ENV['GOOGLE_CLIENT_ID'] ?? '';
        if ($clientId === '') {
            error_log('Falta GOOGLE_CLIENT_ID en el .env');
            return $this->respuesta(false, 'Error de configuración del inicio de sesión con Google.');
        }

        try {
            $client  = new \Google\Client(['client_id' => $clientId]);
            $payload = $client->verifyIdToken($idToken); // false si es inválido
        } catch (Throwable $e) {
            error_log($e->getMessage());
            $payload = false;
        }

        // email_verified: Google confirma que el correo realmente es de esa persona.
        if (!$payload || empty($payload['email']) || empty($payload['email_verified'])) {
            return $this->respuesta(false, 'No se pudo verificar tu cuenta de Google.');
        }

        try {
            // El procedure login_google solo devuelve administradores ACTIVOS.
            $admin = $this->usuarioModel->obtenerAdminPorCorreo($payload['email']);
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return $this->respuesta(false, 'Error al iniciar sesión.');
        }

        if ($admin === null) {
            return $this->respuesta(false, 'Esta cuenta de Google no tiene acceso como administrador.');
        }

        return [
            'success' => true,
            'mensaje' => 'Inicio de sesión correcto.',
            'usuario' => [
                'id_usuario' => (int) $admin['id_usuario'],
                'rol'        => 'Administrador',
            ],
        ];
    }


    // LISTAS (index / filtrar) y BAJA

    private const TIPOS_LISTA = ['administradores', 'empleados', 'registradoras'];

    /** index(): lista por defecto (solo Activos). El endpoint ya verificó que sea administrador. */
    public function index(string $tipo): array
    {
        if (!in_array($tipo, self::TIPOS_LISTA, true)) {
            return $this->respuesta(false, 'Tipo de lista no válido.');
        }

        try {
            return ['success' => true, 'datos' => $this->usuarioModel->listar($tipo)];
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return $this->respuesta(false, 'Error al consultar la lista.');
        }
    }

    /**
     * filtrar(): valida los criterios que llegan del navegador y los pasa al modelo.
     * Criterios: busqueda (nombre/ubicación o código), estatus y departamento.
     */
    public function filtrar(string $tipo, array $criterios): array
    {
        if (!in_array($tipo, self::TIPOS_LISTA, true)) {
            return $this->respuesta(false, 'Tipo de lista no válido.');
        }

        // --- búsqueda ---
        $busqueda = trim((string) ($criterios['busqueda'] ?? ''));
        if (mb_strlen($busqueda) > 100) {
            return $this->respuesta(false, 'La búsqueda es demasiado larga.');
        }
        // En LIKE, % y _ son comodines. Se escapan para que se busquen como texto
        // normal (si no, buscar "%" devolvería todo).
        $busqueda = $busqueda === '' ? null : addcslashes($busqueda, '%_\\');

        // --- estatus: solo dos valores válidos; vacío = predeterminado (Activo) ---
        $estatus = trim((string) ($criterios['estatus'] ?? ''));
        if ($estatus === '') {
            $estatus = null;
        } elseif (!in_array($estatus, ['Activo', 'Baja'], true)) {
            return $this->respuesta(false, 'Estatus no válido.');
        }

        // --- departamento: solo aplica a empleados ---
        $departamento = null;
        $valorDepto = $criterios['departamento'] ?? '';
        if ($tipo === 'empleados' && $valorDepto !== '') {
            $departamento = filter_var($valorDepto, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if ($departamento === false) {
                return $this->respuesta(false, 'Departamento no válido.');
            }
        }

        try {
            return [
                'success' => true,
                'datos'   => $this->usuarioModel->filtrar($tipo, $busqueda, $estatus, $departamento),
            ];
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return $this->respuesta(false, 'Error al consultar la lista.');
        }
    }

    /**
     * darBaja(): cambia el estatus a 'Baja' (nunca borra).
     * $idSesion es el id del administrador que lo pide; sirve para impedir
     * que se dé de baja a sí mismo (se quedaría sin acceso).
     */
    public function darBaja(string $codigo, int $idSesion): array
    {
        $codigo = trim($codigo);
        if ($codigo === '' || mb_strlen($codigo) > 10) {
            return $this->respuesta(false, 'Usuario no válido.');
        }

        try {
            $id = $this->usuarioModel->obtenerIdPorCodigo($codigo);

            if ($id === null) {
                return $this->respuesta(false, 'El usuario no existe.');
            }
            if ($id === $idSesion) {
                return $this->respuesta(false, 'No puedes darte de baja a ti mismo.');
            }

            $this->usuarioModel->darBaja($id);
            return $this->respuesta(true, 'Usuario dado de baja correctamente.');

        } catch (PDOException $e) {
            error_log($e->getMessage());
            return $this->respuesta(false, 'Error al dar de baja al usuario.');
        }
    }

    /**
     * Devuelve null si la contraseña es válida, o el texto del error si no.
     * Reglas del PDF: 8+ caracteres, una mayúscula, un número, un especial.
     */
    private function validarPassword(string $password): ?string
    {
        if (strlen($password) < 8) {
            return 'La contraseña debe tener al menos 8 caracteres.';
        }
        if (!preg_match('/[A-Z]/', $password)) {
            return 'La contraseña debe contener al menos una letra mayúscula.';
        }
        if (!preg_match('/[0-9]/', $password)) {
            return 'La contraseña debe contener al menos un número.';
        }
        if (!preg_match('/[^a-zA-Z0-9]/', $password)) {
            return 'La contraseña debe contener al menos un carácter especial.';
        }
        return null;
    }

    private function respuesta(bool $success, string $mensaje): array
    {
        return ['success' => $success, 'mensaje' => $mensaje];
    }


    // Adhara: Consultar Perfil --->
    public function consultarPerfil(
        array $sesion,
        array $filtros = []
    ): array {

        // Obtener el ID de usuario y convertirlo a entero.
        $idUsuario = filter_var(
            $sesion['id_usuario'] ?? null,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );

        // Obtener el rol de la sesión.
        $rol = $sesion['rol'] ?? null;

        // Validar la sesión y el rol.
        if (
            $idUsuario === false
            || !in_array($rol, ['Empleado', 'Administrador'], true)
        ) {
            return [
                'ok' => false,
                'mensaje' => 'No tienes permiso para consultar este perfil.'
            ];
        }

        try {
            // Obtener los datos del usuario.
            $perfil = $this->usuarioModel->obtenerPorId($idUsuario);

            if ($perfil === null) {
                return [
                    'ok' => false,
                    'mensaje' => 'No se encontró el perfil del usuario.'
                ];
            }


            // Consultar los retardos que lleva en el semestre actual
            $retardosSemestre = $this->asistenciaController->consultarRetardosSemestreActual($idUsuario);


            // Obtener el historial personal aplicando los filtros recibidos.
            $historial = $this->consultarHistorialPersonal(
                $sesion,
                $filtros
            );

            if (!$historial['ok']) {
                return $historial;
            }

            // Retornar perfil e historial filtrado.
            return [
                'ok' => true,
                'perfil' => $perfil,
                'historial' => $historial['datos'],
                'retardos_semestre' => $retardosSemestre
            ];

        } catch (PDOException $e) {
            error_log($e->getMessage());

            return [
                'ok' => false,
                'mensaje' => 'Ocurrió un error al consultar el perfil.'
            ];
        }
    }


    // HISTORIAL DE ASISTENCIA PERSONAL ----------------------------->>>>>
    public function consultarHistorialPersonal(array $sesion, array $filtros = []): array
    {
        // - Obtener el rol de la sesión
        $rol = $sesion['rol'] ?? null;

        // - Validar que sea las Registradoras
        if (!in_array($rol, ['Empleado', 'Administrador'], true)) {
            return [
                'ok' => false,
                'mensaje' => 'No tienes permiso para consultar el historial.'
            ];
        }

        // - Obtener el tipo de Acceso (si fue con credenciales )
        $sesionPersonal = $sesion;
        // - Forzar que el metodo de login sea por credenciales
        // Así el Administrador no verá el historial general en el perfil
        // sino, el del empleado del perfil

        $sesionPersonal['metodo_login'] = 'credenciales';

        // Retornar el metodo de consultarHistorial con el tipo de Acceso
        return $this->asistenciaController->consultarHistorial(
            $filtros,
            $sesionPersonal
        );
    }
}
