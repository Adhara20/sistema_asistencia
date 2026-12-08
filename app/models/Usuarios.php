
<?php
class Usuarios
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    /**
     * Revisa si un número de empleado / ID de dispositivo ya existe.
     */
    public function existeCodigoUsuario(string $codigoUsuario): bool
    {
        // prepare() + parámetro con nombre = protección contra inyección SQL:
        // el valor viaja separado de la consulta y la BD nunca lo ejecuta como código.
        $stmt = $this->db->prepare("CALL existeCodigoUsuario(:codigo)");
        $stmt->bindValue(':codigo', $codigoUsuario, PDO::PARAM_STR);
        $stmt->execute();

        // El procedure devuelve una columna "existe" (1 o 0).
        $existe = (bool) $stmt->fetchColumn();

        // Un CALL deja resultados pendientes en la conexión; si no se cierran,
        // la siguiente consulta falla
        $stmt->closeCursor();
        return $existe;
    }

    /**
     * Revisa si un correo ya pertenece a otra cuenta.
     * $excluirId = null  -> registro (revisa todos los usuarios)
     * $excluirId = X     -> actualización (ignora al usuario X, para que no marque como repetido su propio correo).
     */
    public function existeCorreo(string $correo, ?int $excluirId = null): bool
    {
        $stmt = $this->db->prepare("CALL existeCorreo(:correo, :excluir)");
        $stmt->bindValue(':correo', $correo, PDO::PARAM_STR);
        $stmt->bindValue(':excluir', $excluirId, $excluirId === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
        $stmt->execute();
        $existe = (bool) $stmt->fetchColumn();
        $stmt->closeCursor();

        return $existe;
    }

    /**
     * Crea un usuario llamando al procedure que corresponde a su rol.
     * Los datos ya vienen validados por el controlador.
     */
    public function crear(array $data, string $rol): bool
    {
        // La contraseña NUNCA se guarda en texto plano: se guarda su hash.
        // El hash se verifica después con password_verify() en el login.
        $passwordHash = password_hash($data['password'], PASSWORD_DEFAULT);

        // Token único del usuario (64 caracteres hexadecimales).
        $tokenUsuario = bin2hex(random_bytes(32));

        switch ($rol) {
            case 'Empleado':
                $sql = "CALL registrar_empleado(
    :codigo, :nombres, :apellidos, :puesto,
    :departamento, :correo, :password, :token,
    :id_google, :correo_verificado
)";
                $parametros = [
                    ':codigo'       => $data['codigo_usuario'],
                    ':nombres'      => $data['nombres'],
                    ':apellidos'    => $data['apellidos'],
                    ':puesto'       => $data['puesto'],
                    ':departamento' => (int) $data['fk_departamento'],
                    ':correo'       => $data['correo_electronico'],
                    ':password'     => $passwordHash,
                    ':token'        => $tokenUsuario,
                    ':id_google'          => null,
                    ':correo_verificado'  => 0
                ];
                break;

            case 'Administrador':
                // El procedure asigna solo el departamento RH (id 1).
                $sql = "CALL registrar_empleado(
    :codigo, :nombres, :apellidos, :puesto,
    :departamento, :correo, :password, :token,
    :id_google, :correo_verificado)";               
             $parametros = [
                    ':codigo'    => $data['codigo_usuario'],
                    ':nombres'   => $data['nombres'],
                    ':apellidos' => $data['apellidos'],
                    ':puesto'    => $data['puesto'],
                    ':correo'    => $data['correo_electronico'],
                    ':password'  => $passwordHash,
                    ':token'     => $tokenUsuario,
                    ':id_google'          => null,
                    ':correo_verificado'  => 0
                ];
                break;

            case 'Registradora':
                // El procedure genera solo el ID (REG-001, REG-002...).
                // "nombres" funciona aquí como Nombre/Ubicación.
                $sql = "CALL registrar_registradora(:ubicacion, :password, :token)";
                $parametros = [
                    ':ubicacion' => $data['nombres'],
                    ':password'  => $passwordHash,
                    ':token'     => $tokenUsuario,
                ];
                break;

            default:
                throw new InvalidArgumentException('Rol no válido.');
        }

        $stmt = $this->db->prepare($sql);

        foreach ($parametros as $nombre => $valor) {
        $tipo = PDO::PARAM_STR;

        if ($valor === null) {
        $tipo = PDO::PARAM_NULL;
        } elseif (is_int($valor)) {
        $tipo = PDO::PARAM_INT;
    }

    $stmt->bindValue($nombre, $valor, $tipo);
}

         $stmt->execute();
        $stmt->closeCursor();

        return true;
        }
    /**
    * Datos para el login con número de empleado (procedure login_credenciales).
    * Devuelve id_usuario, codigo_usuario, password (HASH), rol y estatus,
    * o null si el código no existe. El hash NUNCA sale del servidor.
    */
    public function obtenerParaLogin(string $codigo): ?array
    {
        $stmt = $this->db->prepare("CALL login_credenciales(:codigo)");
        $stmt->bindValue(':codigo', $codigo, PDO::PARAM_STR);
        $stmt->execute();

        $fila = $stmt->fetch(PDO::FETCH_ASSOC);
        $stmt->closeCursor();

        return $fila ?: null; // fetch devuelve false si no hay fila
    }

    /**
     * Para el login con Google (procedure login_google): busca un ADMINISTRADOR
     * ACTIVO con ese correo. Devuelve id_usuario, correo, rol y estatus, o null.
     */
    public function obtenerAdminPorCorreo(string $correo): ?array
    {
        $stmt = $this->db->prepare("CALL login_google(:correo)");
        $stmt->bindValue(':correo', $correo, PDO::PARAM_STR);
        $stmt->execute();

        $fila = $stmt->fetch(PDO::FETCH_ASSOC);
        $stmt->closeCursor();

        return $fila ?: null;
    }
    // ------------------------------------------------------------------
    // LISTAS (index / filtrar) y BAJA
    // ------------------------------------------------------------------

    // Lista BLANCA de procedures: el nombre de un procedure NO se puede mandar
    // como parámetro (prepare solo protege valores, no nombres), así que se
    // elige de este mapa. Lo que venga del usuario jamás se concatena al SQL.
    private const PROCEDURES_INDEX = [
        'administradores' => 'index_administradores',
        'empleados'       => 'index_empleados',
        'registradoras'   => 'index_registradoras',
    ];

    private const PROCEDURES_FILTRO = [
        'administradores' => 'filtrar_administradores',
        'empleados'       => 'filtrar_empleados',
        'registradoras'   => 'filtrar_registradoras',
    ];

    /** index(): lista por defecto (solo usuarios Activos) del tipo indicado. */
    public function listar(string $tipo): array
    {
        if (!isset(self::PROCEDURES_INDEX[$tipo])) {
            throw new InvalidArgumentException('Tipo de lista no válido.');
        }

        $stmt = $this->db->query("CALL " . self::PROCEDURES_INDEX[$tipo] . "()");
        $filas = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $stmt->closeCursor();

        return $filas;
    }

    /**
     * filtrar(): lista con criterios. Cada criterio en null = "no filtrar por eso".
     * Si $estatus es null el procedure muestra solo los Activos.
     * $departamento solo aplica a empleados (las demás listas lo ignoran).
     */
    public function filtrar(string $tipo, ?string $busqueda, ?string $estatus, ?int $departamento): array
    {
        if (!isset(self::PROCEDURES_FILTRO[$tipo])) {
            throw new InvalidArgumentException('Tipo de lista no válido.');
        }

        $procedure = self::PROCEDURES_FILTRO[$tipo];

        if ($tipo === 'empleados') {
            $stmt = $this->db->prepare("CALL {$procedure}(:busqueda, :estatus, :departamento)");
            $stmt->bindValue(
                ':departamento',
                $departamento,
                $departamento === null ? PDO::PARAM_NULL : PDO::PARAM_INT
            );
        } else {
            $stmt = $this->db->prepare("CALL {$procedure}(:busqueda, :estatus)");
        }

        // Un valor null hay que enviarlo como PARAM_NULL para que el procedure
        // lo reciba como NULL de verdad (y no como texto vacío).
        $stmt->bindValue(':busqueda', $busqueda, $busqueda === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $stmt->bindValue(':estatus', $estatus, $estatus === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $stmt->execute();

        $filas = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $stmt->closeCursor();

        return $filas;
    }

    /**
     * La interfaz identifica a los usuarios por su código (número de empleado /
     * REG-001), no por la clave primaria. Este método lo traduce al id interno
     * usando el procedure obtener_id_por_codigo_usuario (tiene un parámetro OUT).
     * Devuelve null si el código no existe.
     */
    public function obtenerIdPorCodigo(string $codigo): ?int
    {
        // Con PDO, un parámetro OUT se recibe en una variable de sesión de MySQL (@u_id)
        // que luego se lee con un SELECT.
        $stmt = $this->db->prepare("CALL obtener_id_por_codigo_usuario(:codigo, @u_id)");
        $stmt->bindValue(':codigo', $codigo, PDO::PARAM_STR);
        $stmt->execute();
        $stmt->closeCursor();

        $id = $this->db->query("SELECT @u_id")->fetchColumn();

        return $id === false || $id === null ? null : (int) $id;
    }

    /** darBaja(): NO borra el registro, solo cambia el estatus a 'Baja'. */
    public function darBaja(int $idUsuario): void
    {
        $stmt = $this->db->prepare("CALL dar_baja(:id)");
        $stmt->bindValue(':id', $idUsuario, PDO::PARAM_INT);
        $stmt->execute();
        $stmt->closeCursor();
    }

    // Metodo para obtener los datos del usuario (para perfil y editar)
    public function obtenerPorId(int $idUsuario): ?array
    {
        // Procedure
        $sql = 'CALL obtener_por_id(:id_usuario)';
        // Preparar
        $stmt = $this->db->prepare($sql);
        // Vincular parametros
        $stmt->bindValue(':id_usuario', $idUsuario, PDO::PARAM_INT);
        // Ejecutar
        $stmt->execute();
        // Guardar en arreglo asociativo
        $usuario = $stmt->fetch(PDO::FETCH_ASSOC);
        // Cerrar consoulta
        $stmt->closeCursor();
        // Retornar resultado
        return $usuario ?: null;
    }
}
