
<?php

class Usuarios
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    // =====================================================
    // EXISTENCIA DE CÓDIGO DE USUARIO
    // =====================================================

    /**
     * Comprueba si un código ya pertenece a otro usuario.
     *
     * $idExcluir = null: registro nuevo.
     * $idExcluir = ID: edición, excluye al usuario actual.
     */
    public function existeCodigoUsuario(
        string $codigoUsuario,
        ?int $idExcluir = null
    ): bool {

        $stmt = $this->db->prepare(
            "CALL existeCodigoUsuario(:codigo, :id_excluir)"
        );

        $stmt->bindValue(':codigo', $codigoUsuario, PDO::PARAM_STR);

        $stmt->bindValue(
            ':id_excluir',
            $idExcluir,
            $idExcluir === null ? PDO::PARAM_NULL : PDO::PARAM_INT
        );

        $stmt->execute();

        $existe = (bool) $stmt->fetchColumn();

        $stmt->closeCursor();

        return $existe;
    }


    // =====================================================
    // EXISTENCIA DE CORREO
    // =====================================================

    /**
     * Comprueba si un correo pertenece a otra cuenta.
     *
     * $excluirId = null: registro.
     * $excluirId = ID: actualización.
     */
    public function existeCorreo(
        string $correo,
        ?int $excluirId = null
    ): bool {

        $stmt = $this->db->prepare(
            "CALL existeCorreo(:correo, :excluir)"
        );

        $stmt->bindValue(':correo', $correo, PDO::PARAM_STR);

        $stmt->bindValue(
            ':excluir',
            $excluirId,
            $excluirId === null ? PDO::PARAM_NULL : PDO::PARAM_INT
        );

        $stmt->execute();

        $existe = (bool) $stmt->fetchColumn();

        $stmt->closeCursor();

        return $existe;
    }


    // =====================================================
    // VERIFICACIÓN DE CORREO
    // =====================================================

    /**
     * Guarda el hash del token de verificación.
     * El procedimiento establece una expiración de 24 horas.
     */
    public function guardarTokenVerificacion(
        string $correo,
        string $tokenHash
    ): bool {

        $stmt = $this->db->prepare(
            "CALL crear_verificacion_correo(:correo, :token_hash)"
        );

        $stmt->bindValue(':correo', $correo, PDO::PARAM_STR);
        $stmt->bindValue(':token_hash', $tokenHash, PDO::PARAM_STR);

        $stmt->execute();

        $actualizado = (bool) $stmt->fetchColumn();

        $stmt->closeCursor();

        return $actualizado;
    }


    /**
     * Marca como verificado el correo asociado
     * a un token válido y vigente.
     */
    public function completarVerificacionCorreo(
        string $tokenHash
    ): bool {

        $stmt = $this->db->prepare(
            "CALL completar_verificacion_correo(:token_hash)"
        );

        $stmt->bindValue(':token_hash', $tokenHash, PDO::PARAM_STR);

        $stmt->execute();

        $verificado = (bool) $stmt->fetchColumn();

        $stmt->closeCursor();

        return $verificado;
    }


    // =====================================================
    // VINCULACIÓN CON GOOGLE
    // =====================================================

    /**
     * Vincula el ID de Google a un administrador
     * que ya tiene su correo verificado.
     */
    public function vincularGoogleAdmin(
        int $idUsuario,
        string $idGoogle
    ): bool {

        $stmt = $this->db->prepare(
            "CALL vincular_google_admin(:id_usuario, :id_google)"
        );

        $stmt->bindValue(':id_usuario', $idUsuario, PDO::PARAM_INT);
        $stmt->bindValue(':id_google', $idGoogle, PDO::PARAM_STR);

        $stmt->execute();

        $vinculado = (bool) $stmt->fetchColumn();

        $stmt->closeCursor();

        return $vinculado;
    }


    // =====================================================
    // REGISTRAR USUARIOS
    // =====================================================

    /**
     * Crea un usuario dependiendo de su rol.
     * La contraseña se almacena mediante password_hash().
     */
    public function crear(array $data, string $rol): bool
    {
        $passwordHash = password_hash(
            $data['password'],
            PASSWORD_DEFAULT
        );

        $tokenUsuario = bin2hex(random_bytes(32));

        switch ($rol) {

            case 'Empleado':

                $sql = "CALL registrar_empleado(
                    :codigo,
                    :nombres,
                    :apellidos,
                    :puesto,
                    :departamento,
                    :correo,
                    :password,
                    :token,
                    :id_google,
                    :correo_verificado
                )";

                $parametros = [
                    ':codigo'            => $data['codigo_usuario'],
                    ':nombres'           => $data['nombres'],
                    ':apellidos'          => $data['apellidos'],
                    ':puesto'            => $data['puesto'],
                    ':departamento'      => (int) $data['fk_departamento'],
                    ':correo'            => $data['correo_electronico'],
                    ':password'          => $passwordHash,
                    ':token'             => $tokenUsuario,
                    ':id_google'         => null,
                    ':correo_verificado' => 0,
                ];

                break;


            case 'Administrador':

                $sql = "CALL registrar_admin(
                    :codigo,
                    :nombres,
                    :apellidos,
                    :puesto,
                    :correo,
                    :password,
                    :token,
                    :id_google,
                    :correo_verificado
                )";

                $parametros = [
                    ':codigo'            => $data['codigo_usuario'],
                    ':nombres'           => $data['nombres'],
                    ':apellidos'          => $data['apellidos'],
                    ':puesto'            => $data['puesto'],
                    ':correo'            => $data['correo_electronico'],
                    ':password'          => $passwordHash,
                    ':token'             => $tokenUsuario,
                    ':id_google'         => null,
                    ':correo_verificado' => 0,
                ];

                break;


            case 'Registradora':

                $sql = "CALL registrar_registradora(
                    :ubicacion,
                    :password,
                    :token
                )";

                $parametros = [
                    ':ubicacion' => $data['nombres'],
                    ':password'  => $passwordHash,
                    ':token'     => $tokenUsuario,
                ];

                break;


            default:

                throw new InvalidArgumentException(
                    'Rol no válido.'
                );
        }

        $stmt = $this->db->prepare($sql);

        foreach ($parametros as $nombre => $valor) {

            if ($valor === null) {
                $tipo = PDO::PARAM_NULL;
            } elseif (is_int($valor)) {
                $tipo = PDO::PARAM_INT;
            } else {
                $tipo = PDO::PARAM_STR;
            }

            $stmt->bindValue($nombre, $valor, $tipo);
        }

        $stmt->execute();

        $stmt->closeCursor();

        return true;
    }


    // =====================================================
    // LOGIN CON CREDENCIALES
    // =====================================================

    /**
     * Obtiene los datos para validar el inicio de sesión.
     */
    public function obtenerParaLogin(string $codigo): ?array
    {
        $stmt = $this->db->prepare(
            "CALL login_credenciales(:codigo)"
        );

        $stmt->bindValue(':codigo', $codigo, PDO::PARAM_STR);

        $stmt->execute();

        $fila = $stmt->fetch(PDO::FETCH_ASSOC);

        $stmt->closeCursor();

        return $fila ?: null;
    }


    // =====================================================
    // LOGIN CON GOOGLE
    // =====================================================

    /**
     * Busca un administrador activo por su correo electrónico.
     */
    public function obtenerAdminPorCorreo(
        string $correo
    ): ?array {

        $stmt = $this->db->prepare(
            "CALL login_google(:correo)"
        );

        $stmt->bindValue(':correo', $correo, PDO::PARAM_STR);

        $stmt->execute();

        $fila = $stmt->fetch(PDO::FETCH_ASSOC);

        $stmt->closeCursor();

        return $fila ?: null;
    }


    // =====================================================
    // LISTAS Y FILTROS
    // =====================================================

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


    /**
     * Obtiene el listado de usuarios según su tipo.
     */
    public function listar(string $tipo): array
    {
        if (!isset(self::PROCEDURES_INDEX[$tipo])) {
            throw new InvalidArgumentException(
                'Tipo de lista no válido.'
            );
        }

        $stmt = $this->db->query(
            "CALL " . self::PROCEDURES_INDEX[$tipo] . "()"
        );

        $filas = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $stmt->closeCursor();

        return $filas;
    }


    /**
     * Filtra usuarios por búsqueda, estatus y departamento.
     * El departamento únicamente aplica a empleados.
     */
    public function filtrar(
        string $tipo,
        ?string $busqueda,
        ?string $estatus,
        ?int $departamento
    ): array {

        if (!isset(self::PROCEDURES_FILTRO[$tipo])) {
            throw new InvalidArgumentException(
                'Tipo de lista no válido.'
            );
        }

        $procedure = self::PROCEDURES_FILTRO[$tipo];

        if ($tipo === 'empleados') {

            $stmt = $this->db->prepare(
                "CALL {$procedure}(
                    :busqueda,
                    :estatus,
                    :departamento
                )"
            );

            $stmt->bindValue(
                ':departamento',
                $departamento,
                $departamento === null
                    ? PDO::PARAM_NULL
                    : PDO::PARAM_INT
            );

        } else {

            $stmt = $this->db->prepare(
                "CALL {$procedure}(:busqueda, :estatus)"
            );
        }

        $stmt->bindValue(
            ':busqueda',
            $busqueda,
            $busqueda === null
                ? PDO::PARAM_NULL
                : PDO::PARAM_STR
        );

        $stmt->bindValue(
            ':estatus',
            $estatus,
            $estatus === null
                ? PDO::PARAM_NULL
                : PDO::PARAM_STR
        );

        $stmt->execute();

        $filas = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $stmt->closeCursor();

        return $filas;
    }


    // =====================================================
    // OBTENER ID POR CÓDIGO
    // =====================================================

    /**
     * Obtiene el ID interno mediante el código de usuario.
     * Utiliza el procedimiento obtener_id_por_codigo_usuario.
     */
    public function obtenerIdPorCodigo(string $codigo): ?int
    {
        $stmt = $this->db->prepare(
            "CALL obtener_id_por_codigo_usuario(:codigo, @u_id)"
        );

        $stmt->bindValue(':codigo', $codigo, PDO::PARAM_STR);

        $stmt->execute();

        $stmt->closeCursor();

        // Recupera la variable OUT del procedimiento almacenado.
        $id = $this->db->query(
            "SELECT @u_id"
        )->fetchColumn();

        return ($id === false || $id === null)
            ? null
            : (int) $id;
    }


    // =====================================================
    // DAR DE BAJA
    // =====================================================

    /**
     * Cambia el estatus del usuario a Baja.
     * No elimina el registro.
     */
    public function darBaja(int $idUsuario): void
    {
        $stmt = $this->db->prepare(
            "CALL dar_baja(:id)"
        );

        $stmt->bindValue(':id', $idUsuario, PDO::PARAM_INT);

        $stmt->execute();

        $stmt->closeCursor();
    }


    // =====================================================
    // OBTENER USUARIO POR ID
    // =====================================================

    /**
     * Obtiene los datos de un usuario para perfil y edición.
     */
    public function obtenerPorId(int $idUsuario): ?array
    {
        $stmt = $this->db->prepare(
            "CALL obtener_por_id(:id_usuario)"
        );

        $stmt->bindValue(
            ':id_usuario',
            $idUsuario,
            PDO::PARAM_INT
        );

        $stmt->execute();

        $usuario = $stmt->fetch(PDO::FETCH_ASSOC);

        $stmt->closeCursor();

        return $usuario ?: null;
    }


    // =====================================================
    // EDITAR EMPLEADO
    // =====================================================

    /**
     * Actualiza los datos de un empleado.
     * El procedimiento reinicia la verificación
     * si cambia el correo electrónico.
     */
    public function actualizarEmpleado(
        int $id,
        string $codigo,
        string $nombres,
        string $apellidos,
        string $puesto,
        int $departamento,
        string $correo
    ): void {

        $stmt = $this->db->prepare(
            "CALL actualizar_empleado(
                :id,
                :codigo,
                :nombres,
                :apellidos,
                :puesto,
                :departamento,
                :correo
            )"
        );

        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->bindValue(':codigo', $codigo, PDO::PARAM_STR);
        $stmt->bindValue(':nombres', $nombres, PDO::PARAM_STR);
        $stmt->bindValue(':apellidos', $apellidos, PDO::PARAM_STR);
        $stmt->bindValue(':puesto', $puesto, PDO::PARAM_STR);
        $stmt->bindValue(':departamento', $departamento, PDO::PARAM_INT);
        $stmt->bindValue(':correo', $correo, PDO::PARAM_STR);

        $stmt->execute();

        $stmt->closeCursor();
    }


    // =====================================================
    // EDITAR ADMINISTRADOR
    // =====================================================

    /**
     * Actualiza los datos de un administrador.
     * El procedimiento reinicia la verificación
     * si cambia el correo electrónico.
     */
    public function actualizarAdmin(
        int $id,
        string $codigo,
        string $nombres,
        string $apellidos,
        string $puesto,
        string $correo
    ): void {

        $stmt = $this->db->prepare(
            "CALL actualizar_admin(
                :id,
                :codigo,
                :nombres,
                :apellidos,
                :puesto,
                :correo
            )"
        );

        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->bindValue(':codigo', $codigo, PDO::PARAM_STR);
        $stmt->bindValue(':nombres', $nombres, PDO::PARAM_STR);
        $stmt->bindValue(':apellidos', $apellidos, PDO::PARAM_STR);
        $stmt->bindValue(':puesto', $puesto, PDO::PARAM_STR);
        $stmt->bindValue(':correo', $correo, PDO::PARAM_STR);

        $stmt->execute();

        $stmt->closeCursor();
    }


    // =====================================================
    // CONTRASEÑAS
    // =====================================================

    /**
     * Obtiene el hash actual de la contraseña.
     */
    public function obtenerHashPassword(
        int $idUsuario
    ): ?string {

        $stmt = $this->db->prepare(
            "CALL validar_pass(:id)"
        );

        $stmt->bindValue(':id', $idUsuario, PDO::PARAM_INT);

        $stmt->execute();

        $hash = $stmt->fetchColumn();

        $stmt->closeCursor();

        return ($hash === false || $hash === null)
            ? null
            : (string) $hash;
    }


    /**
     * Guarda una nueva contraseña previamente cifrada.
     */
    public function actualizarPassword(
        int $idUsuario,
        string $hash
    ): void {

        $stmt = $this->db->prepare(
            "CALL actualizar_pass(:id, :new_pass)"
        );

        $stmt->bindValue(':id', $idUsuario, PDO::PARAM_INT);
        $stmt->bindValue(':new_pass', $hash, PDO::PARAM_STR);

        $stmt->execute();

        $stmt->closeCursor();
    }
}
