
-- =============================================
-- DASHBOARD: ASISTENCIA DE HOY
-- Solo muestra usuarios activos.
-- =============================================

DROP PROCEDURE IF EXISTS dashboard_asistencia_hoy;
DELIMITER $$

CREATE PROCEDURE dashboard_asistencia_hoy()
BEGIN
    DECLARE v_id_semestre INT DEFAULT NULL;

    CALL obtener_semestre_vigente(v_id_semestre);

    SELECT
        a.id_asistencia,
        u.id_usuario,
        u.codigo_usuario AS numero_empleado,
        CONCAT_WS(' ', u.nombres, u.apellidos) AS nombre_completo,
        d.departamento,
        a.entrada,
        a.estatus_entrada
    FROM asistencia AS a
    INNER JOIN usuarios AS u
        ON a.fk_usuario = u.id_usuario
    LEFT JOIN departamentos AS d
        ON u.fk_departamento = d.id_departamento
    WHERE a.fecha = CURDATE()
      AND a.fk_semestre = v_id_semestre
      AND u.estatus = 'Activo'
      AND u.rol = 'Empleado'
    ORDER BY a.entrada ASC;
END $$

DELIMITER ;


-- =============================================
-- DASHBOARD: RESUMEN DEL SEMESTRE
-- Incluye registros de usuarios activos e inactivos.
-- =============================================

DROP PROCEDURE IF EXISTS dashboard_resumen_semestre;
DELIMITER $$

CREATE PROCEDURE dashboard_resumen_semestre()
BEGIN
    DECLARE v_id_semestre INT DEFAULT NULL;

    CALL obtener_semestre_vigente(v_id_semestre);

    SELECT
        COUNT(*) AS total_registros,

        COALESCE(SUM(
            CASE
                WHEN a.estatus_entrada = 'A tiempo' THEN 1
                ELSE 0
            END
        ), 0) AS entradas_a_tiempo,

        COALESCE(SUM(
            CASE
                WHEN a.estatus_entrada = 'Retraso' THEN 1
                ELSE 0
            END
        ), 0) AS total_retardos,

        COALESCE(
            ROUND(
                100.0 * SUM(
                    CASE
                        WHEN a.estatus_entrada = 'A tiempo' THEN 1
                        ELSE 0
                    END
                ) / NULLIF(COUNT(*), 0),
                2
            ),
            0
        ) AS porcentaje_puntualidad

    FROM asistencia AS a
    WHERE a.fk_semestre = v_id_semestre;
END $$

DELIMITER ;


-- =============================================
-- DASHBOARD: NOTIFICACIONES ADMINISTRATIVAS
-- Solo notificaciones pendientes de usuarios activos.
-- =============================================

DROP PROCEDURE IF EXISTS dashboard_notificaciones_admin;
DELIMITER $$

CREATE PROCEDURE dashboard_notificaciones_admin()
BEGIN
    SELECT
        n.id_notificacion,
        n.tipo,
        n.mensaje,
        n.estatus,
        n.fk_empleado,
        u.codigo_usuario AS numero_empleado,
        CONCAT_WS(' ', u.nombres, u.apellidos) AS nombre_completo,
        d.departamento
    FROM notificaciones AS n
    INNER JOIN usuarios AS u
        ON n.fk_empleado = u.id_usuario
    LEFT JOIN departamentos AS d
        ON u.fk_departamento = d.id_departamento
    WHERE n.estatus = 'Pendiente'
      AND u.estatus = 'Activo'
      AND u.rol = 'Empleado'
    ORDER BY n.id_notificacion DESC;
END $$

DELIMITER ;
