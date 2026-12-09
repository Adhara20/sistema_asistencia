DROP PROCEDURE IF EXISTS actualizar_horario;
DELIMITER $$

CREATE PROCEDURE actualizar_horario(
    IN p_hora_entrada TIME,
    IN p_hora_salida TIME
)
BEGIN
    DECLARE v_id_semestre INT DEFAULT NULL;
    DECLARE v_id_semestre_bloqueado INT DEFAULT NULL;
    DECLARE v_hora_entrada_actual TIME DEFAULT NULL;
    DECLARE v_hora_salida_actual TIME DEFAULT NULL;
    DECLARE v_id_horario INT DEFAULT NULL;
    DECLARE v_total_actuales INT DEFAULT 0;

    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    START TRANSACTION;

    -- 1. Obtener el semestre vigente.
    CALL obtener_semestre_vigente(v_id_semestre);

    -- 2. Bloquear el semestre para coordinar actualizaciones simultáneas.
    SELECT id_semestre
    INTO v_id_semestre_bloqueado
    FROM semestres
    WHERE id_semestre = v_id_semestre
    FOR UPDATE;

    -- 3. Validar las horas recibidas.
    IF p_hora_entrada IS NULL
       OR p_hora_salida IS NULL
       OR p_hora_salida <= p_hora_entrada THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT =
            'La hora de salida debe ser posterior a la hora de entrada';
    END IF;

    -- 4. Verificar si ya existe un horario actual para el semestre.
    SELECT COUNT(*)
    INTO v_total_actuales
    FROM horario
    WHERE fk_semestre = v_id_semestre
      AND estatus = 'Actual';

    IF v_total_actuales > 1 THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT =
            'Hay varios horarios actuales para este semestre';
    END IF;

    IF v_total_actuales = 1 THEN

        -- Obtener las horas del horario actual.
        CALL obtener_hora_entrada_salida(
            v_id_semestre,
            v_hora_entrada_actual,
            v_hora_salida_actual
        );

        -- Obtener el ID del horario actual.
        CALL obtener_id_horario_actual(
            v_id_semestre,
            v_id_horario
        );

        -- Marcar el horario anterior.
        UPDATE horario
        SET estatus = 'Anterior'
        WHERE id_horario = v_id_horario
          AND estatus = 'Actual';

    END IF;

    -- 5. Insertar el nuevo horario como actual.
    INSERT INTO horario (
        hora_entrada,
        hora_salida,
        fk_semestre,
        estatus
    )
    VALUES (
        p_hora_entrada,
        p_hora_salida,
        v_id_semestre,
        'Actual'
    );

    COMMIT;

    -- 6. Devolver el resultado.
    SELECT
        'Horario actualizado correctamente' AS mensaje,
        v_id_semestre AS id_semestre,
        v_id_horario AS id_horario_anterior,
        v_hora_entrada_actual AS horario_entrada_anterior,
        v_hora_salida_actual AS horario_salida_anterior,
        p_hora_entrada AS nueva_hora_entrada,
        p_hora_salida AS nueva_hora_salida;

END $$

DELIMITER ;