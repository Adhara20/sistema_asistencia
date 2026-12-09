-- OBTENER DEPARTAMENTOS

DROP PROCEDURE IF EXISTS obtener_departamentos;
DELIMITER $$

CREATE PROCEDURE obtener_departamentos()
BEGIN
    SELECT
        id_departamento,
        departamento
    FROM departamentos
    ORDER BY departamento ASC;
END $$

DELIMITER ;

-- OBTENER DEPARTAMENTO POR ID

DROP PROCEDURE IF EXISTS obtener_departamento_por_id;
DELIMITER $$

CREATE PROCEDURE obtener_departamento_por_id(
    IN p_id_departamento INT
)
BEGIN
    SELECT
        id_departamento,
        departamento
    FROM departamentos
    WHERE id_departamento = p_id_departamento
    LIMIT 1;
END $$

DELIMITER ;

-- VERIFICAR EXISTENCIA DE DEPARTAMENTO

DROP PROCEDURE IF EXISTS existe_departamento;
DELIMITER $$

CREATE PROCEDURE existe_departamento(
    IN p_id_departamento INT
)
BEGIN
    SELECT EXISTS(
        SELECT 1
        FROM departamentos
        WHERE id_departamento = p_id_departamento
    ) AS existe;
END $$

DELIMITER ;