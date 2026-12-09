-- OBTENER EL SEMESTRE VIGENTE
DROP PROCEDURE IF EXISTS obtener_semestre_vigente;

DELIMITER $$

CREATE PROCEDURE obtener_semestre_vigente(
    OUT s_id_semestre INT
)
BEGIN
    DECLARE v_cantidad INT DEFAULT 0;

    SET s_id_semestre = NULL;

    SELECT COUNT(*), MAX(id_semestre)
    INTO v_cantidad, s_id_semestre
    FROM semestres
    WHERE estatus = 'En curso'
      AND inicio IS NOT NULL
      AND inicio <= CURDATE()
      AND (cierre IS NULL OR CURDATE() <= cierre);

    IF v_cantidad = 0 THEN

        SET s_id_semestre = NULL;

        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'No existe un semestre vigente';

    ELSEIF v_cantidad > 1 THEN

        SET s_id_semestre = NULL;

        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Existe más de un semestre vigente';

    END IF;
END $$

DELIMITER ;


-- FINALIZAR SEMESTRE Y CREAR EL SIGUIENTE

DROP PROCEDURE IF EXISTS finalizar_semestre;
DELIMITER $$

CREATE PROCEDURE finalizar_semestre(
    IN p_id_administrador INT,
    IN p_iniciar_nuevo BOOLEAN
)
BEGIN
    DECLARE v_id_semestre INT DEFAULT NULL;
    DECLARE v_id_nuevo_semestre INT DEFAULT NULL;
    DECLARE v_cantidad INT DEFAULT 0;
    DECLARE v_fecha_inicio DATE DEFAULT NULL;
    DECLARE v_fecha_cierre DATE DEFAULT NULL;

    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    START TRANSACTION;

    -- 1. Validar al administrador: existe y está activo.
    SELECT COUNT(*)
    INTO v_cantidad
    FROM usuarios
    WHERE id_usuario = p_id_administrador
      AND rol = 'Administrador'
      AND estatus = 'Activo';

    IF v_cantidad = 0 THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT =
            'El administrador no existe o está inactivo';
    END IF;

    -- 2. Obtener y bloquear el semestre vigente.
    SET v_id_semestre = NULL;

    SELECT id_semestre
    INTO v_id_semestre
    FROM semestres
    WHERE estatus = 'En curso'
      AND CURDATE() BETWEEN inicio AND cierre
    LIMIT 1
    FOR UPDATE;

    IF v_id_semestre IS NULL THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT =
            'No existe un semestre vigente para finalizar';
    END IF;

    -- 3. Cerrar el semestre actual.
    UPDATE semestres
    SET estatus = 'Cerrado',
        cerrado_por = p_id_administrador
    WHERE id_semestre = v_id_semestre
      AND estatus = 'En curso';

    -- 4. Crear el siguiente semestre.
    -- Las fechas quedan NULL si se programa.
    INSERT INTO semestres (
        semestre,
        inicio,
        cierre,
        cerrado_por,
        estatus
    )
    VALUES (
        CONCAT('SEM ', DATE_FORMAT(CURDATE(), '%Y-%m-%d')),
        NULL,
        NULL,
        p_id_administrador,
        'Programado'
    );

    SET v_id_nuevo_semestre = LAST_INSERT_ID();

    -- 5. Si RH eligió iniciarlo, calcular sus fechas.
    IF p_iniciar_nuevo = TRUE THEN

        SET v_fecha_inicio = CURDATE();

        SET v_fecha_cierre = DATE_ADD(
            v_fecha_inicio,
            INTERVAL 6 MONTH
        );

        UPDATE semestres
        SET inicio = v_fecha_inicio,
            cierre = v_fecha_cierre,
            estatus = 'En curso'
        WHERE id_semestre = v_id_nuevo_semestre;

    END IF;

    COMMIT;

    -- 6. Devolver el resultado.
    SELECT
        'Semestre finalizado correctamente' AS mensaje,
        v_id_semestre AS id_semestre_finalizado,
        v_id_nuevo_semestre AS id_nuevo_semestre,
        v_fecha_inicio AS nuevo_inicio,
        v_fecha_cierre AS nuevo_cierre,
        IF(p_iniciar_nuevo, 'En curso', 'Programado')
            AS nuevo_estatus;

END $$

DELIMITER ;

-- LISTAR SEMESTRES: Index
DROP PROCEDURE IF EXISTS listar_semestres;
DELIMITER $$

CREATE PROCEDURE index_semestres()
BEGIN
    SELECT
        id_semestre,
        semestre,
        inicio,
        cierre,
        estatus,
        cerrado_por
    FROM semestres
    ORDER BY id_semestre DESC;
END $$
DELIMITER ;


-- FILTRAR SEMESTRES

DROP PROCEDURE IF EXISTS filtrar_semestres;
DELIMITER $$

CREATE PROCEDURE filtrar_semestres(
    IN p_estatus VARCHAR(15),
    IN p_semestre VARCHAR(10)
)
BEGIN
    SELECT
        id_semestre,
        semestre,
        inicio,
        cierre,
        estatus,
        cerrado_por
    FROM semestres
    WHERE
        (p_estatus IS NULL
         OR p_estatus = ''
         OR estatus = p_estatus)
        AND
        (p_semestre IS NULL
         OR p_semestre = ''
         OR semestre LIKE CONCAT('%', p_semestre, '%'))
    ORDER BY id_semestre DESC;
END $$
DELIMITER ;
