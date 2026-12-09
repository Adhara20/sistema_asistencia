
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
         * Guarda el hash de un token de verificación para un empleado o administrador.
         * El procedimiento establece la expiración a 24 horas usando la hora de MySQL.
         */
        public function guardarTokenVerificacion(string $correo, string $tokenHash): bool
        {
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
         * Marca como verificado al usuario asociado a un token válido y vigente.
         */
        public function completarVerificacionCorreo(string $tokenHash): bool
        {
            $stmt = $this->db->prepare(
                "CALL completar_verificacion_correo(:token_hash)"
            );
            $stmt->bindValue(':token_hash', $tokenHash, PDO::PARAM_STR);
            $stmt->execute();
            $verificado = (bool) $stmt->fetchColumn();
            $stmt->closeCursor();

            return $verificado;
        }

        /**
         * Vincula el ID (sub) de Google a un administrador ya verificado.
         * El procedimiento evita que un mismo ID de Google se vincule a dos usuarios.
         */
        public function vincularGoogleAdmin(int $idUsuario, string $idGoogle): bool
        {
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

        /**
         * Crea un usuario llamando al procedure que corresponde a su rol.
         * Los datos ya vienen validados por el controlador.
         */
        public function crear(array $data, string $rol): bool
        {
            // La contraseña se almacena siempre como hash, nunca en texto plano.
            $passwordHash = password_hash($data['password'], PASSWORD_DEFAULT);
            $tokenUsuario = bin2hex(random_bytes(32));

            switch ($rol) {
                case 'Empleado':
                    // registrar_empleado recibe exactamente 10 argumentos.
                    $sql = "CALL registrar_empleado(
                        :codigo, :nombres, :apellidos, :puesto,
                        :departamento, :correo, :password, :token,
                        :id_google, :correo_verificado
                    )";
                    $parametros = [
                        ':codigo'            => $data['codigo_usuario'],
                        ':nombres'           => $data['nombres'],
                        ':apellidos'         => $data['apellidos'],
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
                    // registrar_admin recibe exactamente 9 argumentos.
                    $sql = "CALL registrar_admin(
                        :codigo, :nombres, :apellidos, :puesto,
                        :correo, :password, :token,
                        :id_google, :correo_verificado
                    )";
                    $parametros = [
                        ':codigo'            => $data['codigo_usuario'],
                        ':nombres'           => $data['nombres'],
                        ':apellidos'         => $data['apellidos'],
                        ':puesto'            => $data['puesto'],
                        ':correo'            => $data['correo_electronico'],
                        ':password'          => $passwordHash,
                        ':token'             => $tokenUsuario,
                        ':id_google'         => null,
                        ':correo_verificado' => 0,
                    ];
                    break;

                case 'Registradora':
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
        /*
 * PEGA ESTOS MÉTODOS DENTRO DE la clase Usuarios, antes de su llave final.
 * No reemplazan los métodos que ya tienes.
 */

/** Comprueba si otro usuario utiliza el mismo código. */
public function existeCodigoUsuarioExcepto(string $codigo, int $idExcluir): bool
{
    $stmt = $this->db->prepare(
        'SELECT EXISTS(
            SELECT 1 FROM usuarios
            WHERE codigo_usuario = :codigo
              AND id_usuario <> :id
        )'
    );
    $stmt->bindValue(':codigo', $codigo, PDO::PARAM_STR);
    $stmt->bindValue(':id', $idExcluir, PDO::PARAM_INT);
    $stmt->execute();
    $existe = (bool) $stmt->fetchColumn();
    $stmt->closeCursor();

    return $existe;
}

/** Actualiza los datos de un empleado. El SP debe reiniciar la verificación si cambia el correo. */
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
        'CALL actualizar_empleado(
            :id, :codigo, :nombres, :apellidos, :puesto, :departamento, :correo
        )'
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

/** Actualiza los datos de un administrador. */
public function actualizarAdmin(
    int $id,
    string $codigo,
    string $nombres,
    string $apellidos,
    string $puesto,
    string $correo
): void {
    $stmt = $this->db->prepare(
        'CALL actualizar_admin(
            :id, :codigo, :nombres, :apellidos, :puesto, :correo
        )'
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

/** Obtiene el hash actual para verificar la contraseña ingresada. */
public function obtenerHashPassword(int $idUsuario): ?string
{
    $stmt = $this->db->prepare('CALL validar_pass(:id)');
    $stmt->bindValue(':id', $idUsuario, PDO::PARAM_INT);
    $stmt->execute();
    $hash = $stmt->fetchColumn();
    $stmt->closeCursor();

    return $hash === false || $hash === null ? null : (string) $hash;
}

/** Guarda un hash nuevo de contraseña. */
public function actualizarPassword(int $idUsuario, string $passwordHash): void
{
    $stmt = $this->db->prepare('CALL actualizar_pass(:id, :new_pass)');
    $stmt->bindValue(':id', $idUsuario, PDO::PARAM_INT);
    $stmt->bindValue(':new_pass', $passwordHash, PDO::PARAM_STR);
    $stmt->execute();
    $stmt->closeCursor();
}

    }
