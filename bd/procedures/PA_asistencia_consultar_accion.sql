
-- CONSULTAR LA ASISTENCIA PARA DETERMINAR SI ES SALIDA O ENTRADA
DROP PROCEDURE IF EXISTS consultar_accion_asistencia;
DELIMITER $$

CREATE PROCEDURE consultar_accion_asistencia(
    IN p_codigo VARCHAR(10)
)
BEGIN
    -- Variables del usuario y del semestre.
    DECLARE v_id_usuario INT DEFAULT NULL;
    DECLARE v_id_semestre INT DEFAULT NULL;

    -- Validaciones.
    DECLARE v_registros INT DEFAULT 0;
    DECLARE v_asistencias_abiertas INT DEFAULT 0;
    DECLARE v_asistencias_hoy INT DEFAULT 0;

    -- 1. Buscar al usuario activo que puede registrar asistencia.
    BEGIN
        DECLARE CONTINUE HANDLER FOR NOT FOUND
            SET v_id_usuario = NULL;

        SELECT id_usuario
        INTO v_id_usuario
        FROM usuarios
        WHERE codigo_usuario = p_codigo
          AND estatus = 'Activo'
          AND rol <> 'Registradora';
    END;

    IF v_id_usuario IS NULL THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT =
            'El usuario no existe, está inactivo o no puede registrar asistencia';
    END IF;

    -- 2. Validar que exista un semestre vigente.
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

    -- 4. Comprobar si existe una entrada abierta hoy.
    SELECT COUNT(*)
    INTO v_asistencias_abiertas
    FROM asistencia
    WHERE fk_usuario = v_id_usuario
      AND fecha = CURDATE()
      AND salida IS NULL;

    IF v_asistencias_abiertas > 1 THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT =
            'Existen varias asistencias abiertas hoy. Contacte a RH';

    ELSEIF v_asistencias_abiertas = 1 THEN

        -- Corresponde registrar la salida.
        SELECT
            'salida' AS accion,
            '¿Confirmas registrar tu salida?' AS mensaje;

    ELSE

        -- 5. Comprobar si ya completó su asistencia de hoy.
        SELECT COUNT(*)
        INTO v_asistencias_hoy
        FROM asistencia
        WHERE fk_usuario = v_id_usuario
          AND fecha = CURDATE();

        IF v_asistencias_hoy > 0 THEN

            SELECT
                'no_disponible' AS accion,
                'Hoy ya registraste tu entrada y salida' AS mensaje;

        ELSE

            -- Corresponde registrar la entrada.
            SELECT
                'entrada' AS accion,
                '¿Confirmas registrar tu entrada?' AS mensaje;

        END IF;
    END IF;

END $$

DELIMITER ;
