<?php

class Semestres
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function listar(): array
    {
        $sql_IndexSemestre = "CALL index_semestres()";
        $stmt_IndexSemestre = $this->db->prepare($sql_IndexSemestre);
        $stmt_IndexSemestre->execute();

        $semestres = $stmt_IndexSemestre->fetchAll(PDO::FETCH_ASSOC);
        $stmt_IndexSemestre->closeCursor();

        return $semestres ?: [];
    }

    public function inicializar(int $idSemestre, int $idAdministrador): bool
    {
        $sql_InicializarSemestre = "CALL inicializar_semestre (:id_semestre, :id_administrador)";
        $stmt_InicializarSemestre = $this->db->prepare($sql_InicializarSemestre);

        $stmt_InicializarSemestre->bindParam(':id_semestre', $idSemestre, PDO::PARAM_INT);
        $stmt_InicializarSemestre->bindParam(':id_administrador', $idAdministrador, PDO::PARAM_INT);
        $stmt_InicializarSemestre->execute();
        $stmt_InicializarSemestre->closeCursor();

        return true;
    }

    public function finalizar(int $idAdministrador, bool $iniciarNuevo): bool
    {
        $sql_FinalizarSemestre = "CALL finalizar_semestre (:id_administrador, :iniciar_nuevo)";
        $stmt_FinalizarSemestre = $this->db->prepare($sql_FinalizarSemestre);

        $iniciarNuevoInt = $iniciarNuevo ? 1 : 0;

        $stmt_FinalizarSemestre->bindParam(':id_administrador', $idAdministrador, PDO::PARAM_INT);
        $stmt_FinalizarSemestre->bindParam(':iniciar_nuevo', $iniciarNuevoInt, PDO::PARAM_INT);
        $stmt_FinalizarSemestre->execute();
        $stmt_FinalizarSemestre->closeCursor();

        return true;
    }

    public function listarAdministradores(): array
    {
        $sql_IndexAdministradores = "CALL index_administradores()";
        $stmt_IndexAdministradores = $this->db->prepare($sql_IndexAdministradores);
        $stmt_IndexAdministradores->execute();

        $admins = $stmt_IndexAdministradores->fetchAll(PDO::FETCH_ASSOC);
        $stmt_IndexAdministradores->closeCursor();

        $mapaAdmins = [];
        foreach ($admins ?: [] as $admin) {
            $nombres = trim((string) ($admin['nombres'] ?? ''));
            $apellidos = trim((string) ($admin['apellidos'] ?? ''));
            $nombreCompleto = trim($nombres . ' ' . $apellidos);

            if ($nombreCompleto === '') {
                continue;
            }

            foreach (['id_usuario', 'id_administrador', 'id'] as $campoId) {
                if (isset($admin[$campoId]) && (int) $admin[$campoId] > 0) {
                    $mapaAdmins[(int) $admin[$campoId]] = $nombreCompleto;
                }
            }

            $codigo = trim((string) ($admin['codigo_usuario'] ?? ''));
            if ($codigo !== '') {
                $mapaAdmins[$codigo] = $nombreCompleto;
                if (ctype_digit($codigo)) {
                    $mapaAdmins[(int) $codigo] = $nombreCompleto;
                }
            }
        }

        return $mapaAdmins;
    }

    public function filtrar(string $estado = '', string $semestre = ''): array
    {
        $sql = "CALL filtrar_semestres(:p_estatus, :p_semestre)";

        $stmt = $this->db->prepare($sql);
        $estadoLimpio = trim($estado);
        $semestreLimpio = trim($semestre);
        $estadoParam = $estadoLimpio !== '' ? $estadoLimpio : null;
        $semestreParam = $semestreLimpio !== '' ? $semestreLimpio : null;

        $stmt->bindParam(':p_estatus', $estadoParam, $estadoParam === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $stmt->bindParam(':p_semestre', $semestreParam, $semestreParam === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $stmt->execute();
        $filas = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $stmt->closeCursor();

        return $filas ?: [];
    }

    public function obtenerVigente(): int
    {
        $sql = "CALL obtener_semestre_vigente(@s_id_semestre)";
        $stmt = $this->db->prepare($sql);
        $stmt->execute();
        $stmt->closeCursor();

        $sqlSalida = "SELECT @s_id_semestre AS id_semestre";
        $stmtSalida = $this->db->prepare($sqlSalida);
        $stmtSalida->execute();
        $fila = $stmtSalida->fetch(PDO::FETCH_ASSOC);
        $stmtSalida->closeCursor();

        $idSemestre = (int) ($fila['id_semestre'] ?? 0);

        if ($idSemestre <= 0) {
            throw new RuntimeException('No existe un semestre vigente');
        }

        return $idSemestre;
    }

}