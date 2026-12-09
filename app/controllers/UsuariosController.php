<?php

require_once __DIR__ . '/../models/Usuarios.php';
require_once __DIR__ . '/../models/Departamentos.php';
require_once __DIR__ . '/../services/Correo.php';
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
    private Correo $correoService;

    public function __construct(PDO $conn)
    {
        $this->usuarioModel = new Usuarios($conn);
        $this->departamentoModel = new Departamentos($conn);
        $this->asistenciaController = new AsistenciaController();
        $this->correoService = new Correo();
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
        $codigoUsuario = trim((string) ($post['num_empleado'] ?? ''));
        $nombres       = trim((string) ($post['nombres'] ?? ''));
        $apellidos     = trim((string) ($post['apellidos'] ?? ''));
        $puesto        = trim((string) ($post['puesto'] ?? ''));
        $correo        = trim((string) ($post['correo'] ?? ''));
        $password      = (string) ($post['password'] ?? '');

        if (!in_array($rol, ['Empleado', 'Administrador', 'Registradora'], true)) {
            return $this->respuesta(false, 'Rol de usuario no válido.');
        }

        if ($nombres === '' || $password === '') {
            return $this->respuesta(false, 'Completa los campos obligatorios.');
        }

        if (mb_strlen($nombres) > 80 || mb_strlen($apellidos) > 80
            || mb_strlen($puesto) > 30 || mb_strlen($correo) > 100
            || mb_strlen($codigoUsuario) > 10) {
            return $this->respuesta(false, 'Alguno de los campos excede la longitud permitida.');
        }

        $data = ['nombres' => $nombres, 'password' => $password];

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

        $errorPassword = $this->validarPassword($password);
        if ($errorPassword !== null) {
            return $this->respuesta(false, $errorPassword);
        }

        try {
            if ($rol !== 'Registradora') {
                if ($this->usuarioModel->existeCodigoUsuario($codigoUsuario)) {
                    return $this->respuesta(false, 'Ese número de empleado ya está registrado.');
                }
                if ($this->usuarioModel->existeCorreo($correo)) {
                    return $this->respuesta(false, 'Ese correo electrónico ya está registrado.');
                }
            }

            $this->usuarioModel->crear($data, $rol);

            // Las registradoras no tienen correo y no requieren verificación.
            if ($rol === 'Registradora') {
                return $this->respuesta(true, 'Registradora creada correctamente.');
            }

            // El token original solo se envía por correo. En la BD se guarda SHA-256.
            $token = bin2hex(random_bytes(32));
            $tokenHash = hash('sha256', $token);

            try {
                if (!$this->usuarioModel->guardarTokenVerificacion($correo, $tokenHash)) {
                    error_log('No se pudo guardar el token de verificación para: ' . $correo);
                    return $this->respuesta(
                        true,
                        'La cuenta se creó, pero no se pudo preparar la verificación. Contacta al administrador del sistema.'
                    );
                }

                $nombreCompleto = trim($nombres . ' ' . $apellidos);
                $this->correoService->enviarVerificacion($correo, $nombreCompleto, $token);
            } catch (Throwable $mailError) {
                // La cuenta queda creada y pendiente de verificación. No exponer credenciales SMTP.
                error_log('Error enviando verificación de correo: ' . $mailError->getMessage());
                return $this->respuesta(
                    true,
                    'La cuenta se creó, pero no se pudo enviar el correo de verificación. Revisa la configuración SMTP o solicita un nuevo envío.'
                );
            }

            return $this->respuesta(
                true,
                'Usuario registrado. Enviamos un enlace de verificación a tu correo; debes abrirlo antes de iniciar sesión.'
            );

        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                return $this->respuesta(false, 'El correo electrónico o número de empleado ya está registrado.');
            }

            error_log($e->getMessage());
            return $this->respuesta(false, 'Ocurrió un error al registrar el usuario.');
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
        $codigo   = trim((string) ($post['num_empleado'] ?? ''));
        $password = (string) ($post['password'] ?? '');

        if ($codigo === '' || $password === '') {
            return $this->respuesta(false, 'Ingresa tu número de empleado y tu contraseña.');
        }

        $generico = 'Número de empleado o contraseña incorrectos.';

        try {
            $usuario = mb_strlen($codigo) <= 10
                ? $this->usuarioModel->obtenerParaLogin($codigo)
                : null;

            if ($usuario === null) {
                password_hash($password, PASSWORD_DEFAULT);
                return $this->respuesta(false, $generico);
            }

            if (!password_verify($password, $usuario['password'])
                || $usuario['estatus'] !== 'Activo'
                || !in_array($usuario['rol'], ['Empleado', 'Administrador', 'Registradora'], true)) {
                return $this->respuesta(false, $generico);
            }

            if (in_array($usuario['rol'], ['Empleado', 'Administrador'], true)
                && (int) ($usuario['correo_verificado'] ?? 0) !== 1) {
                return $this->respuesta(
                    false,
                    'Tu correo todavía no está verificado. Revisa tu bandeja de entrada y abre el enlace de verificación.'
                );
            }

            return [
                'success' => true,
                'mensaje' => 'Inicio de sesión correcto.',
                'usuario' => [
                    'id_usuario' => (int) $usuario['id_usuario'],
                    // Conserva la regla actual: el admin que entra con credenciales usa vista de empleado.
                    'rol' => $usuario['rol'] === 'Registradora' ? 'Registradora' : 'Empleado',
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

        $autoload = dirname(__DIR__, 2) . '/vendor/autoload.php';
        if (!is_file($autoload)) {
            error_log('No se encontró vendor/autoload.php.');
            return $this->respuesta(false, 'Error de configuración del inicio de sesión con Google.');
        }
        require_once $autoload;

        $clientId = $_ENV['GOOGLE_CLIENT_ID'] ?? getenv('GOOGLE_CLIENT_ID') ?: '';
        if ($clientId === '') {
            error_log('Falta GOOGLE_CLIENT_ID en el .env');
            return $this->respuesta(false, 'Error de configuración del inicio de sesión con Google.');
        }

        try {
            $client = new \Google\Client(['client_id' => $clientId]);
            $payload = $client->verifyIdToken($idToken);
        } catch (Throwable $e) {
            error_log($e->getMessage());
            $payload = false;
        }

        // Google debe confirmar el token, el correo y el identificador único (sub).
        if (!$payload
            || empty($payload['email'])
            || empty($payload['email_verified'])
            || empty($payload['sub'])) {
            return $this->respuesta(false, 'No se pudo verificar tu cuenta de Google.');
        }

        try {
            // El procedure devuelve administradores activos y su estado de verificación local.
            $admin = $this->usuarioModel->obtenerAdminPorCorreo((string) $payload['email']);

            if ($admin === null) {
                return $this->respuesta(false, 'Esta cuenta de Google no tiene acceso como administrador.');
            }

            if ((int) ($admin['correo_verificado'] ?? 0) !== 1) {
                return $this->respuesta(
                    false,
                    'Primero debes verificar el correo registrado en el Sistema de Asistencia.'
                );
            }

            $googleSub = (string) $payload['sub'];
            $idGoogleGuardado = $admin['id_google'] ?? null;

            if ($idGoogleGuardado === null || $idGoogleGuardado === '') {
                // Primer acceso: vincula este Google sub al administrador.
                if (!$this->usuarioModel->vincularGoogleAdmin((int) $admin['id_usuario'], $googleSub)) {
                    return $this->respuesta(false, 'No se pudo vincular esta cuenta de Google.');
                }
            } elseif (!hash_equals((string) $idGoogleGuardado, $googleSub)) {
                // No permitas reemplazar silenciosamente la cuenta de Google ya vinculada.
                return $this->respuesta(false, 'Esta cuenta de administrador ya está vinculada a otra cuenta de Google.');
            }

        } catch (PDOException $e) {
            error_log($e->getMessage());
            return $this->respuesta(false, 'Error al iniciar sesión.');
        }

        return [
            'success' => true,
            'mensaje' => 'Inicio de sesión correcto.',
            'usuario' => [
                'id_usuario' => (int) $admin['id_usuario'],
                'rol' => 'Administrador',
            ],
        ];
    }


    /**
     * Procesa el token recibido desde verificar_correo.php.
     * El token se valida como hexadecimal y el modelo solo envía su SHA-256 a MySQL.
     */
    public function confirmarVerificacionCorreo(string $token): bool
    {
        if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
            return false;
        }

        return $this->usuarioModel->completarVerificacionCorreo(hash('sha256', $token));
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

 public function consultarUsuario(string $codigo, array $sesion): array
    {
        $idSesion = filter_var(
            $sesion['id_usuario'] ?? null,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );
        $rolSesion = $sesion['rol'] ?? null;
        $sinPermiso = 'No tienes permiso para consultar este perfil.';

        if ($idSesion === false || !in_array($rolSesion, ['Empleado', 'Administrador'], true)) {
            return ['ok' => false, 'mensaje' => $sinPermiso];
        }

        $codigo = trim($codigo);
        if ($codigo === '' || mb_strlen($codigo) > 10) {
            return ['ok' => false, 'mensaje' => 'Usuario no válido.'];
        }

        try {
            $id = $this->usuarioModel->obtenerIdPorCodigo($codigo);

            if ($rolSesion !== 'Administrador') {
                // Un empleado que pide el perfil de otra persona recibe SIEMPRE la misma
                // negativa (exista o no el código): así no puede descubrir códigos.
                if ($id === null || $id !== $idSesion) {
                    return ['ok' => false, 'mensaje' => $sinPermiso];
                }
            } elseif ($id === null) {
                return ['ok' => false, 'mensaje' => 'Usuario no encontrado.'];
            }

            $usuario = $this->usuarioModel->obtenerPorId($id);
            if ($usuario === null) {
                return ['ok' => false, 'mensaje' => 'Usuario no encontrado.'];
            }

            // Lista blanca de campos que pueden salir (aunque el procedure cambie después).
            $permitidos = [
    'codigo_usuario',
    'nombres',
    'apellidos',
    'rol',
    'departamento',
    'puesto',
    'correo_electronico',
    'estatus',
    'fecha_alta',
    'fecha_registro',
    'fecha_creacion',
    'created_at'
];
            return ['ok' => true, 'usuario' => array_intersect_key($usuario, array_flip($permitidos))];

        } catch (PDOException $e) {
            error_log($e->getMessage());
            return ['ok' => false, 'mensaje' => 'Ocurrió un error al consultar el usuario.'];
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
/** Devuelve los datos completos para las pantallas de edición y consulta. */
public function obtenerPorId(int $idUsuario): ?array
{
    if ($idUsuario < 1) {
        return null;
    }

    try {
        return $this->usuarioModel->obtenerPorId($idUsuario);
    } catch (Throwable $e) {
        error_log('Error al obtener usuario: ' . $e->getMessage());
        return null;
    }
}

/** Actualiza un empleado o administrador. Solo debe invocarse desde un endpoint protegido para administradores. */
public function editar(int $id, array $post): array
{
    if ($id < 1) {
        return $this->respuesta(false, 'Usuario no válido.');
    }

    try {
        $actual = $this->usuarioModel->obtenerPorId($id);
        if (!$actual || !in_array($actual['rol'], ['Empleado', 'Administrador'], true)) {
            return $this->respuesta(false, 'No se encontró un empleado o administrador válido.');
        }

        $codigo = trim((string) ($post['num_empleado'] ?? ''));
        $nombres = trim((string) ($post['nombres'] ?? ''));
        $apellidos = trim((string) ($post['apellidos'] ?? ''));
        $puesto = trim((string) ($post['puesto'] ?? ''));
        $correo = strtolower(trim((string) ($post['correo'] ?? '')));
        $passwordNueva = (string) ($post['password'] ?? '');

        if ($codigo === '' || $nombres === '' || $apellidos === '' || $puesto === '' || $correo === '') {
            return $this->respuesta(false, 'Completa todos los campos obligatorios.');
        }

        if (mb_strlen($codigo) > 10 || mb_strlen($nombres) > 80 || mb_strlen($apellidos) > 80
            || mb_strlen($puesto) > 30 || mb_strlen($correo) > 100) {
            return $this->respuesta(false, 'Alguno de los campos excede la longitud permitida.');
        }

        if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
            return $this->respuesta(false, 'Correo electrónico inválido.');
        }

        if ($this->usuarioModel->existeCodigoUsuario($codigo, $id)) {
            return $this->respuesta(false, 'Ese número de empleado ya pertenece a otro usuario.');
        }

        if ($this->usuarioModel->existeCorreo($correo, $id)) {
            return $this->respuesta(false, 'Ese correo electrónico ya pertenece a otro usuario.');
        }

        $departamento = null;
        if ($actual['rol'] === 'Empleado') {
            $departamento = filter_var(
                $post['departamento'] ?? '',
                FILTER_VALIDATE_INT,
                ['options' => ['min_range' => 1]]
            );
            if ($departamento === false) {
                return $this->respuesta(false, 'Selecciona un departamento válido.');
            }
        }

        if ($passwordNueva !== '') {
            $errorPassword = $this->validarPassword($passwordNueva);
            if ($errorPassword !== null) {
                return $this->respuesta(false, $errorPassword);
            }
        }

        $correoAnterior = strtolower(trim((string) $actual['correo_electronico']));
        $correoCambio = $correoAnterior !== $correo;

        if ($actual['rol'] === 'Empleado') {
            $this->usuarioModel->actualizarEmpleado(
                $id, $codigo, $nombres, $apellidos, $puesto, (int) $departamento, $correo
            );
        } else {
            $this->usuarioModel->actualizarAdmin(
                $id, $codigo, $nombres, $apellidos, $puesto, $correo
            );
        }

        if ($passwordNueva !== '') {
            $hash = password_hash($passwordNueva, PASSWORD_DEFAULT);
            $this->usuarioModel->actualizarPassword($id, $hash);
        }

        if ($correoCambio) {
            // Los procedimientos actualizar_empleado/actualizar_admin deben poner
            // correo_verificado=0 y borrar tokens anteriores cuando cambia el correo.
            $token = bin2hex(random_bytes(32));
            $tokenHash = hash('sha256', $token);

            if (!$this->usuarioModel->guardarTokenVerificacion($correo, $tokenHash)) {
                return $this->respuesta(
                    true,
                    'Los datos se actualizaron, pero no se pudo preparar la verificación del nuevo correo.'
                );
            }

            try {
                $nombreCompleto = trim($nombres . ' ' . $apellidos);
                $envio = $this->correoService->enviarVerificacion($correo, $nombreCompleto, $token);
                if ($envio === false) {
                    return $this->respuesta(
                        true,
                        'Los datos se actualizaron. El nuevo correo quedó pendiente de verificación, pero no se pudo enviar el mensaje.'
                    );
                }
            } catch (Throwable $e) {
                error_log('Error enviando verificación tras editar usuario: ' . $e->getMessage());
                return $this->respuesta(
                    true,
                    'Los datos se actualizaron. El nuevo correo quedó pendiente de verificación, pero falló el envío.'
                );
            }
        }

        return $this->respuesta(true, 'Usuario actualizado correctamente.');

    } catch (PDOException $e) {
        error_log('Error editando usuario: ' . $e->getMessage());
        if ($e->getCode() === '23000') {
            return $this->respuesta(false, 'El código o correo ya está registrado.');
        }
        return $this->respuesta(false, 'Ocurrió un error al actualizar el usuario.');
    } catch (Throwable $e) {
        error_log('Error editando usuario: ' . $e->getMessage());
        return $this->respuesta(false, 'Ocurrió un error al actualizar el usuario.');
    }
}

/** Cambia la contraseña del usuario que inició sesión. */
public function cambiarPassword(int $idUsuario, array $post): array
{
    if ($idUsuario < 1) {
        return $this->respuesta(false, 'Sesión no válida.');
    }

    $actual = (string) ($post['password_actual'] ?? '');
    $nueva = (string) ($post['password_nueva'] ?? '');
    $confirmacion = (string) ($post['password_confirmar'] ?? '');

    if ($actual === '' || $nueva === '' || $confirmacion === '') {
        return $this->respuesta(false, 'Completa todos los campos.');
    }

    if (!hash_equals($nueva, $confirmacion)) {
        return $this->respuesta(false, 'La nueva contraseña y su confirmación no coinciden.');
    }

    $errorPassword = $this->validarPassword($nueva);
    if ($errorPassword !== null) {
        return $this->respuesta(false, $errorPassword);
    }

    try {
        $hashActual = $this->usuarioModel->obtenerHashPassword($idUsuario);
        if ($hashActual === null || !password_verify($actual, $hashActual)) {
            return $this->respuesta(false, 'La contraseña actual es incorrecta.');
        }

        if (password_verify($nueva, $hashActual)) {
            return $this->respuesta(false, 'La nueva contraseña debe ser diferente de la actual.');
        }

        $nuevoHash = password_hash($nueva, PASSWORD_DEFAULT);
        $this->usuarioModel->actualizarPassword($idUsuario, $nuevoHash);

        return $this->respuesta(true, 'Tu contraseña se actualizó correctamente.');

    } catch (Throwable $e) {
        error_log('Error cambiando contraseña: ' . $e->getMessage());
        return $this->respuesta(false, 'No se pudo actualizar la contraseña.');
    }
}
/**
 * Obtener el ID interno mediante el código de usuario.
 */
public function obtenerIdPorCodigo(string $codigo): ?int
{
    $codigo = trim($codigo);

    if ($codigo === '' || mb_strlen($codigo) > 10) {
        return null;
    }

    return $this->usuarioModel->obtenerIdPorCodigo($codigo);
}

}
