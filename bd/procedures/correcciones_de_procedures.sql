DROP PROCEDURE IF EXISTS actualizar_empleado;
DELIMITER $$
CREATE PROCEDURE actualizar_empleado(
    IN e_id INT,
    IN e_codigo VARCHAR(10),
    IN e_nombre VARCHAR(80),
    IN e_apellido VARCHAR(80),
    IN e_puesto VARCHAR(30),
    IN e_departamento INT,
    IN e_correo VARCHAR(100)
)
BEGIN
    UPDATE usuarios
    SET
        codigo_usuario = e_codigo,
        nombres = e_nombre,
        apellidos = e_apellido,
        puesto = e_puesto,
        fk_departamento = e_departamento,
        correo_verificado = IF(NOT (correo_electronico <=> e_correo), 0, correo_verificado),
        token_verificacion_hash = IF(NOT (correo_electronico <=> e_correo), NULL, token_verificacion_hash),
        token_verificacion_expira = IF(NOT (correo_electronico <=> e_correo), NULL, token_verificacion_expira),
        correo_electronico = e_correo
    WHERE id_usuario = e_id;
END $$
DELIMITER ;

DROP PROCEDURE IF EXISTS actualizar_admin;
DELIMITER $$
CREATE PROCEDURE actualizar_admin(
    IN a_id INT,
    IN a_codigo VARCHAR(10),
    IN a_nombre VARCHAR(80),
    IN a_apellido VARCHAR(80),
    IN a_puesto VARCHAR(30),
    IN a_correo VARCHAR(100)
)
BEGIN
    UPDATE usuarios
    SET
        codigo_usuario = a_codigo,
        nombres = a_nombre,
        apellidos = a_apellido,
        puesto = a_puesto,
        correo_verificado = IF(NOT (correo_electronico <=> a_correo), 0, correo_verificado),
        token_verificacion_hash = IF(NOT (correo_electronico <=> a_correo), NULL, token_verificacion_hash),
        token_verificacion_expira = IF(NOT (correo_electronico <=> a_correo), NULL, token_verificacion_expira),
        correo_electronico = a_correo
    WHERE id_usuario = a_id;
END $$
DELIMITER ;

DROP PROCEDURE IF EXISTS obtener_por_id;
DELIMITER $$
CREATE PROCEDURE obtener_por_id(
    IN u_id INT
)
BEGIN
    SELECT
        u.codigo_usuario,
        u.nombres,
        u.apellidos,
        u.rol,
        d.departamento,
        u.fk_departamento,
        u.puesto,
        u.correo_electronico,
        u.estatus,
        u.correo_verificado
    FROM usuarios u
    LEFT JOIN departamentos d
        ON u.fk_departamento = d.id_departamento
    WHERE u.id_usuario = u_id
    LIMIT 1;
END $$
DELIMITER ;
