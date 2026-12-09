use sistema_asistencia;
-- OBTENER ASISTENCIA DEL DÍA
DROP PROCEDURE IF EXISTS obtener_asistencia_dia;
DELIMITER $$
CREATE PROCEDURE obtener_asistencia_dia(
    IN a_id_usuario INT,
    OUT a_id_asistencia INT,
    OUT a_entrada_real TIME
)
BEGIN
    SET a_id_asistencia = NULL;
    SET a_entrada_real = NULL;

    SELECT id_asistencia, entrada
    INTO a_id_asistencia, a_entrada_real
    FROM asistencia
    WHERE fk_usuario = a_id_usuario
      AND fecha = CURDATE()
      AND salida IS NULL
    LIMIT 1
    FOR UPDATE;
END $$
DELIMITER ;

-- CONTAR LAS HORAS

DROP PROCEDURE IF EXISTS contar_horas;
DELIMITER $$

CREATE PROCEDURE contar_horas(
    IN a_entrada_real TIME,
    IN a_hora_actual TIME,
    IN a_hora_salida_programada TIME,
    OUT a_total_horas TIME,
    OUT a_estatus_salida VARCHAR(30)
)
BEGIN
    -- Calcular el tiempo real trabajado.
    SET a_total_horas = TIMEDIFF(
        a_hora_actual,
        a_entrada_real
    );

    -- Menos de 8 horas trabajadas.
    IF a_total_horas < '08:00:00' THEN

        SET a_estatus_salida = 'Horas Incompletas';

    -- De 8 horas hasta antes de 9 horas.
    ELSEIF a_total_horas < '09:00:00' THEN

        SET a_estatus_salida = 'Horas Completas';

    -- 9 horas o más.
    ELSE

        SET a_estatus_salida = 'Tiempo Extra';

    END IF;

END $$

DELIMITER ;


-- REGISTRAR SALIDA

DROP PROCEDURE IF EXISTS registrar_salida;
DELIMITER $$

CREATE PROCEDURE registrar_salida(
    IN a_id_asistencia INT,
    IN a_hora_actual TIME,
    IN a_estatus_salida VARCHAR(30)
)
BEGIN
    UPDATE asistencia
    SET salida = a_hora_actual,
        estatus_salida = a_estatus_salida
    WHERE id_asistencia = a_id_asistencia
      AND salida IS NULL;

    IF ROW_COUNT() <> 1 THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT =
            'No se pudo registrar la salida de la asistencia';
    END IF;
END $$

DELIMITER ;

-- REGISTRAR ENTRADA
DROP PROCEDURE IF EXISTS registrar_entrada;
DELIMITER $$
CREATE PROCEDURE registrar_entrada(
    IN a_id_semestre INT,
    IN a_id_usuario INT,
    IN a_entrada_real TIME,
    IN a_estatus_entrada VARCHAR(20)
)
BEGIN
    INSERT INTO asistencia (
        fecha,
        fk_semestre,
        fk_usuario,
        entrada,
        salida,
        estatus_entrada,
        estatus_salida
    )
    VALUES (
        CURDATE(),
        a_id_semestre,
        a_id_usuario,
        a_entrada_real,
        NULL,
        a_estatus_entrada,
        NULL
    );
END $$
DELIMITER ;

-- CONTAR RETARDOS
DROP PROCEDURE IF EXISTS contar_retardos;
DELIMITER $$
CREATE PROCEDURE contar_retardos(
    IN a_id_usuario INT,
    IN a_id_semestre INT,
    OUT a_retardos INT
)
BEGIN
    SELECT COUNT(*)
    INTO a_retardos
    FROM asistencia
    WHERE fk_usuario = a_id_usuario
      AND fk_semestre = a_id_semestre
      AND estatus_entrada = 'Retraso';
END $$
DELIMITER ;

-- REGISTRAR ASISTENCIA
DROP PROCEDURE IF EXISTS registrar_asistencia;
DELIMITER $$

CREATE PROCEDURE registrar_asistencia(
    IN p_codigo VARCHAR(10)
)
BEGIN
    -- Variables del empleado y del semestre.
    DECLARE v_id_usuario INT DEFAULT NULL;
    DECLARE v_id_semestre INT DEFAULT NULL;

    -- Variables del horario.
    DECLARE v_hora_entrada TIME DEFAULT NULL;
    DECLARE v_hora_salida_programada TIME DEFAULT NULL;
    DECLARE v_hora_actual TIME DEFAULT NULL;

    -- Variables de asistencia.
    DECLARE v_id_asistencia INT DEFAULT NULL;
    DECLARE v_entrada_real TIME DEFAULT NULL;
    DECLARE v_estatus_entrada VARCHAR(20) DEFAULT NULL;
    DECLARE v_estatus_salida VARCHAR(30) DEFAULT NULL;
    DECLARE v_total_horas TIME DEFAULT NULL;

    -- Variables de validación y retardos.
    DECLARE v_registros INT DEFAULT 0;
    DECLARE v_retardos INT DEFAULT 0;

    -- Revertir la transacción ante cualquier error SQL.
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    START TRANSACTION;

    -- 1. Obtener y bloquear al empleado.
    -- El bloque local controla cuando el SELECT no encuentra filas.
    BEGIN
        DECLARE CONTINUE HANDLER FOR NOT FOUND
            SET v_id_usuario = NULL;

        SELECT id_usuario
        INTO v_id_usuario
        FROM usuarios
        WHERE codigo_usuario = p_codigo
          AND estatus = 'Activo'
          AND rol <> 'Registradora'
        FOR UPDATE;
    END;

    IF v_id_usuario IS NULL THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT =
            'El usuario no existe, está inactivo o no puede registrar asistencia';
    END IF;

    -- Obtener la hora después de bloquear al empleado.
    SET v_hora_actual = CURTIME();

    -- 2. Obtener el semestre vigente.
    CALL obtener_semestre_vigente(v_id_semestre);

    IF v_id_semestre IS NULL THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT =
            'No se pudo determinar el semestre vigente';
    END IF;

    -- 3. Comprobar que exista exactamente un horario actual.
    SELECT COUNT(*)
    INTO v_registros
    FROM horario
    WHERE fk_semestre = v_id_semestre
      AND estatus = 'Actual';

    IF v_registros = 0 THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT =
            'No existe un horario actual para el semestre';
    ELSEIF v_registros > 1 THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT =
            'Existe más de un horario actual para el semestre';
    END IF;

    -- Obtener las horas programadas.
    CALL obtener_hora_entrada_salida(
        v_id_semestre,
        v_hora_entrada,
        v_hora_salida_programada
    );

    IF v_hora_entrada IS NULL
       OR v_hora_salida_programada IS NULL THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT =
            'No se pudo obtener el horario del semestre';
    END IF;

    -- 4. Contar las asistencias abiertas de hoy.
    SELECT COUNT(*)
    INTO v_registros
    FROM asistencia
    WHERE fk_usuario = v_id_usuario
      AND fecha = CURDATE()
      AND salida IS NULL;

    IF v_registros > 1 THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT =
            'Existen varias asistencias abiertas hoy. Contacte a RH';
    END IF;

    -- 5A. Existe una entrada abierta: registrar salida.
    IF v_registros = 1 THEN

        -- Inicializar y recuperar la asistencia abierta.
        SET v_id_asistencia = NULL;
        SET v_entrada_real = NULL;

        BEGIN
            DECLARE CONTINUE HANDLER FOR NOT FOUND
            BEGIN
                SET v_id_asistencia = NULL;
                SET v_entrada_real = NULL;
            END;

            CALL obtener_asistencia_dia(
                v_id_usuario,
                v_id_asistencia,
                v_entrada_real
            );
        END;

        IF v_id_asistencia IS NULL
           OR v_entrada_real IS NULL THEN
            SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT =
                'No se pudo obtener la asistencia abierta';
        END IF;

        -- Calcular duración y estatus de salida.
        CALL contar_horas(
            v_entrada_real,
            v_hora_actual,
            v_hora_salida_programada,
            v_total_horas,
            v_estatus_salida
        );

        -- Actualizar la asistencia existente.
        CALL registrar_salida(
            v_id_asistencia,
            v_hora_actual,
            v_estatus_salida
        );

        COMMIT;

        SELECT
            'salida' AS accion,
            'Salida registrada correctamente' AS mensaje,
            v_estatus_salida AS estatus,
            v_total_horas AS total_horas,
            NULL AS retardos_semestre;

    ELSE

        -- 5B. No existe una entrada abierta.
        -- Comprobar si ya existe una asistencia hoy.
        SELECT COUNT(*)
        INTO v_registros
        FROM asistencia
        WHERE fk_usuario = v_id_usuario
          AND fecha = CURDATE();

        IF v_registros > 0 THEN
            SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT =
                'Hoy ya registró su entrada y salida';
        END IF;

        -- Determinar si la entrada es puntual o tardía.
        IF v_hora_actual <= v_hora_entrada THEN
            SET v_estatus_entrada = 'A tiempo';
        ELSE
            SET v_estatus_entrada = 'Retraso';
        END IF;

        SET v_entrada_real = v_hora_actual;

        -- Registrar la entrada.
        CALL registrar_entrada(
            v_id_semestre,
            v_id_usuario,
            v_entrada_real,
            v_estatus_entrada
        );

        -- Contar los retardos del semestre.
        CALL contar_retardos(
            v_id_usuario,
            v_id_semestre,
            v_retardos
        );

        -- Generar notificaciones al alcanzar los umbrales.
        IF v_estatus_entrada = 'Retraso' THEN

            IF v_retardos = 5 THEN
                CALL registrar_advertencia(v_id_usuario);

            ELSEIF v_retardos = 6 THEN
                CALL registrar_aviso_despido(v_id_usuario);
            END IF;

        END IF;

        COMMIT;

        SELECT
            'entrada' AS accion,
            'Entrada registrada correctamente' AS mensaje,
            v_estatus_entrada AS estatus,
            NULL AS total_horas,
            v_retardos AS retardos_semestre;

    END IF;

END $$

DELIMITER ;



-- FILTRAR ASISTENCIAS


DROP PROCEDURE IF EXISTS filtrar_asistencia;
DELIMITER $$

CREATE PROCEDURE filtrar_asistencia(
    IN p_id_consultante INT,
    IN p_id_semestre INT,
    IN p_fecha_desde DATE,
    IN p_fecha_hasta DATE,
    IN p_empleado VARCHAR(100),
    IN p_id_departamento INT,
    IN p_estatus_entrada VARCHAR(20),
    IN p_estatus_salida VARCHAR(30),
    IN p_alcance VARCHAR(10)
)
BEGIN
    DECLARE v_rol VARCHAR(20) DEFAULT NULL;
    DECLARE v_cantidad INT DEFAULT 0;
    DECLARE v_id_semestre INT DEFAULT NULL;

    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        RESIGNAL;
    END;

    -- 1. Validar al consultante.
    SELECT COUNT(*)
    INTO v_cantidad
    FROM usuarios
    WHERE id_usuario = p_id_consultante
      AND estatus = 'Activo';

    IF v_cantidad = 0 THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT =
            'El usuario consultante no existe o está inactivo';
    END IF;

    SELECT rol
    INTO v_rol
    FROM usuarios
    WHERE id_usuario = p_id_consultante;

    -- 2. Validar rol y alcance solicitado.
    IF v_rol = 'Registradora' THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT =
            'Las registradoras no pueden consultar asistencias';
    END IF;

    IF p_alcance IS NULL
       OR p_alcance NOT IN ('PERSONAL', 'GENERAL') THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'El alcance de consulta no es válido';
    END IF;

    IF p_alcance = 'GENERAL'
       AND v_rol <> 'Administrador' THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT =
            'Solo los administradores pueden consultar el historial general';
    END IF;

    -- 3. Validar rango de fechas.
    IF p_fecha_desde IS NOT NULL
       AND p_fecha_hasta IS NOT NULL
       AND p_fecha_desde > p_fecha_hasta THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT =
            'La fecha inicial no puede ser posterior a la fecha final';
    END IF;

    -- 4. Validar estatus de entrada.
    IF p_estatus_entrada IS NOT NULL
       AND p_estatus_entrada NOT IN ('A tiempo', 'Retraso') THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'El estatus de entrada no es válido';
    END IF;

    -- 5. Validar estatus de salida.
    IF p_estatus_salida IS NOT NULL
       AND p_estatus_salida NOT IN (
           'Horas Completas',
           'Horas Incompletas',
           'Tiempo Extra'
       ) THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'El estatus de salida no es válido';
    END IF;

    -- 6. Determinar el semestre.
    IF p_id_semestre IS NULL THEN
        CALL obtener_semestre_vigente(v_id_semestre);
    ELSE
        SELECT COUNT(*)
        INTO v_cantidad
        FROM semestres
        WHERE id_semestre = p_id_semestre;

        IF v_cantidad = 0 THEN
            SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'El semestre seleccionado no existe';
        END IF;

        SET v_id_semestre = p_id_semestre;
    END IF;

    -- 7. Consultar las asistencias.
    SELECT
        a.id_asistencia,
        a.fecha,
        s.id_semestre,
        s.semestre,
        u.codigo_usuario AS numero_empleado,
        CONCAT_WS(' ', u.nombres, u.apellidos) AS nombre_completo,
        d.departamento,
        a.entrada,
        a.salida,
        CASE
            WHEN a.salida IS NOT NULL
            THEN TIMEDIFF(a.salida, a.entrada)
            ELSE NULL
        END AS horas_trabajadas,
        a.estatus_entrada,
        a.estatus_salida
    FROM asistencia AS a
    INNER JOIN usuarios AS u
        ON a.fk_usuario = u.id_usuario
    INNER JOIN semestres AS s
        ON a.fk_semestre = s.id_semestre
    LEFT JOIN departamentos AS d
        ON u.fk_departamento = d.id_departamento
    WHERE
        -- PERSONAL: solo registros propios.
        -- GENERAL: registros de todos los empleados.
        (
            (p_alcance = 'PERSONAL'
                AND a.fk_usuario = p_id_consultante)
            OR
            (p_alcance = 'GENERAL'
                AND v_rol = 'Administrador')
        )

        AND a.fk_semestre = v_id_semestre

        AND (
            p_fecha_desde IS NULL
            OR a.fecha >= p_fecha_desde
        )
        AND (
            p_fecha_hasta IS NULL
            OR a.fecha <= p_fecha_hasta
        )

        -- Los filtros de empleado y departamento
        -- solo aplican al alcance GENERAL.
        AND (
            p_alcance <> 'GENERAL'
            OR p_empleado IS NULL
            OR p_empleado = ''
            OR u.codigo_usuario LIKE CONCAT('%', p_empleado, '%')
            OR CONCAT_WS(' ', u.nombres, u.apellidos)
                LIKE CONCAT('%', p_empleado, '%')
        )

        AND (
            p_alcance <> 'GENERAL'
            OR p_id_departamento IS NULL
            OR u.fk_departamento = p_id_departamento
        )

        AND (
            p_estatus_entrada IS NULL
            OR a.estatus_entrada = p_estatus_entrada
        )

        AND (
            p_estatus_salida IS NULL
            OR a.estatus_salida = p_estatus_salida
        )

    ORDER BY a.fecha DESC, a.entrada DESC;

END $$

DELIMITER ;

-- OBTENER EL HISTORIAL

DROP PROCEDURE IF EXISTS historial_asistencia;
DELIMITER $$

CREATE PROCEDURE historial_asistencia(
    IN p_id_consultante INT,
    IN p_id_semestre INT,
    IN p_alcance VARCHAR(10)
)
BEGIN
    CALL filtrar_asistencia(
        p_id_consultante,
        p_id_semestre,
        NULL,       -- Fecha inicial
        NULL,       -- Fecha final
        NULL,       -- Empleado
        NULL,       -- Departamento
        NULL,       -- Estatus de entrada
        NULL,       -- Estatus de salida
        p_alcance
    );
END $$

DELIMITER ;

