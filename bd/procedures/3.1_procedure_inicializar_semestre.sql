DROP PROCEDURE IF EXISTS inicializar_semestre;
DELIMITER $$

CREATE PROCEDURE inicializar_semestre(
    IN p_id_semestre INT,
    IN p_id_administrador INT
)
BEGIN
    DECLARE v_estatus VARCHAR(50) DEFAULT NULL;
    DECLARE v_semestre VARCHAR(50) DEFAULT NULL;
    DECLARE v_activos INT DEFAULT 0;
    DECLARE v_fecha_inicio DATE DEFAULT NULL;
    DECLARE v_fecha_cierre DATE DEFAULT NULL;

    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    START TRANSACTION;

    -- 1. Validar existencia y obtener estatus actual.
    SELECT estatus, semestre
    INTO v_estatus, v_semestre
    FROM semestres
    WHERE id_semestre = p_id_semestre
    FOR UPDATE;

    IF v_estatus IS NULL THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'El semestre especificado no existe.';
    END IF;

    -- 2. Validar estado del semestre.
    IF v_estatus = 'En curso' THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'El semestre ya se encuentra en curso.';
    END IF;

    IF v_estatus = 'Cerrado' THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'No se puede inicializar un semestre ya cerrado.';
    END IF;

    -- 3. Evitar que haya otro semestre en curso.
    SELECT COUNT(*)
    INTO v_activos
    FROM semestres
    WHERE estatus = 'En curso';

    IF v_activos > 0 THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT =
            'Ya existe un semestre en curso. Ciérralo antes de iniciar otro.';
    END IF;

    -- 4. Calcular fechas y activar el semestre.
    SET v_fecha_inicio = CURDATE();
    SET v_fecha_cierre = DATE_ADD(v_fecha_inicio, INTERVAL 6 MONTH);

    UPDATE semestres
    SET estatus = 'En curso',
        inicio = v_fecha_inicio,
        cierre = v_fecha_cierre
    WHERE id_semestre = p_id_semestre;

    COMMIT;

END $$

DELIMITER ;