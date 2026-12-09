
-- =====================================================
-- 1. REGISTRAR EMPLEADO
-- =====================================================

DROP PROCEDURE IF EXISTS registrar_empleado;

DELIMITER $$

CREATE PROCEDURE registrar_empleado (
    IN e_codigo VARCHAR(10),
    IN e_nombre VARCHAR(80),
    IN e_apellido VARCHAR(80),
    IN e_puesto VARCHAR(30),
    IN e_departamento INT,
    IN e_correo VARCHAR(100),
    IN e_pass TEXT,
    IN e_token VARCHAR(255),
    IN e_id_google VARCHAR(255),
    IN e_correo_verificado TINYINT(1)
)
BEGIN

    INSERT INTO usuarios (
        codigo_usuario,
        nombres,
        apellidos,
        puesto,
        fk_departamento,
        correo_electronico,
        password,
        token_usuario,
        rol,
        id_google,
        correo_verificado
    )
    VALUES (
        e_codigo,
        e_nombre,
        e_apellido,
        e_puesto,
        e_departamento,
        e_correo,
        e_pass,
        e_token,
        'Empleado',
        NULL,
        0
    );

END $$

DELIMITER ;


-- =====================================================
-- 2. REGISTRAR ADMINISTRADOR
-- =====================================================

DROP PROCEDURE IF EXISTS registrar_admin;

DELIMITER $$

CREATE PROCEDURE registrar_admin (
    IN a_codigo VARCHAR(10),
    IN a_nombre VARCHAR(80),
    IN a_apellido VARCHAR(80),
    IN a_puesto VARCHAR(30),
    IN a_correo VARCHAR(100),
    IN a_pass TEXT,
    IN a_token VARCHAR(255),
    IN a_id_google VARCHAR(255),
    IN a_correo_verificado TINYINT(1)
)
BEGIN

    INSERT INTO usuarios (
        codigo_usuario,
        nombres,
        apellidos,
        puesto,
        fk_departamento,
        correo_electronico,
        password,
        token_usuario,
        rol,
        id_google,
        correo_verificado
    )
    VALUES (
        a_codigo,
        a_nombre,
        a_apellido,
        a_puesto,
        1,
        a_correo,
        a_pass,
        a_token,
        'Administrador',
        NULL,
        0
    );

END $$

DELIMITER ;


-- =====================================================
-- 3. CREAR VERIFICACION DE CORREO
-- =====================================================

DROP PROCEDURE IF EXISTS crear_verificacion_correo;

DELIMITER $$

CREATE PROCEDURE crear_verificacion_correo(
    IN p_correo VARCHAR(100),
    IN p_token_hash CHAR(64)
)
BEGIN

    UPDATE usuarios
    SET
        token_verificacion_hash = p_token_hash,
        token_verificacion_expira =
            DATE_ADD(CURRENT_TIMESTAMP, INTERVAL 24 HOUR)

    WHERE correo_electronico = p_correo
      AND rol IN ('Empleado', 'Administrador')
      AND estatus = 'Activo'
      AND correo_verificado = 0;

    SELECT ROW_COUNT() AS actualizado;

END $$

DELIMITER ;


-- =====================================================
-- 4. COMPLETAR VERIFICACION DE CORREO
-- =====================================================

DROP PROCEDURE IF EXISTS completar_verificacion_correo;

DELIMITER $$

CREATE PROCEDURE completar_verificacion_correo(
    IN p_token_hash CHAR(64)
)
BEGIN

    UPDATE usuarios
    SET
        correo_verificado = 1,
        token_verificacion_hash = NULL,
        token_verificacion_expira = NULL

    WHERE token_verificacion_hash = p_token_hash
      AND token_verificacion_expira > CURRENT_TIMESTAMP
      AND correo_verificado = 0
      AND estatus = 'Activo'
      AND rol IN ('Empleado', 'Administrador');

    SELECT ROW_COUNT() AS verificado;

END $$

DELIMITER ;


-- =====================================================
-- 5. ACTUALIZAR CORREO
-- =====================================================

DROP PROCEDURE IF EXISTS actualizar_correo;

DELIMITER $$

CREATE PROCEDURE actualizar_correo(
    IN p_id_usuario INT,
    IN p_correo_nuevo VARCHAR(100)
)
BEGIN

    IF EXISTS (
        SELECT 1
        FROM usuarios
        WHERE id_usuario = p_id_usuario
          AND rol IN ('Empleado', 'Administrador')
          AND estatus = 'Activo'
    )
    AND NOT EXISTS (
        SELECT 1
        FROM usuarios
        WHERE correo_electronico = p_correo_nuevo
          AND id_usuario <> p_id_usuario
    ) THEN

        UPDATE usuarios
        SET
            correo_verificado =
                IF(correo_electronico <> p_correo_nuevo,
                   0, correo_verificado),

            token_verificacion_hash =
                IF(correo_electronico <> p_correo_nuevo,
                   NULL, token_verificacion_hash),

            token_verificacion_expira =
                IF(correo_electronico <> p_correo_nuevo,
                   NULL, token_verificacion_expira),

            correo_electronico = p_correo_nuevo

        WHERE id_usuario = p_id_usuario;

        SELECT ROW_COUNT() AS filas_actualizadas;

    ELSE

        SELECT 0 AS filas_actualizadas;

    END IF;

END $$

DELIMITER ;


-- =====================================================
-- 6. LOGIN CON CREDENCIALES
-- =====================================================

DROP PROCEDURE IF EXISTS login_credenciales;

DELIMITER $$

CREATE PROCEDURE login_credenciales(
    IN p_codigo_usuario VARCHAR(50)
)
BEGIN

    SELECT
        id_usuario,
        codigo_usuario,
        password,
        rol,
        estatus,
        correo_verificado

    FROM usuarios

    WHERE codigo_usuario = p_codigo_usuario

    LIMIT 1;

END $$

DELIMITER ;


-- =====================================================
-- 7. LOGIN CON GOOGLE
-- =====================================================

DROP PROCEDURE IF EXISTS login_google;

DELIMITER $$

CREATE PROCEDURE login_google(
    IN p_correo VARCHAR(255)
)
BEGIN

    SELECT
        id_usuario,
        correo_electronico,
        rol,
        estatus,
        id_google,
        correo_verificado

    FROM usuarios

    WHERE correo_electronico = p_correo
      AND rol = 'Administrador'
      AND estatus = 'Activo'

    LIMIT 1;

END $$

DELIMITER ;


-- =====================================================
-- 8. VINCULAR GOOGLE CON ADMINISTRADOR
-- =====================================================

DROP PROCEDURE IF EXISTS vincular_google_admin;

DELIMITER $$

CREATE PROCEDURE vincular_google_admin(
    IN p_id_usuario INT,
    IN p_id_google VARCHAR(255)
)
BEGIN

    IF EXISTS (
        SELECT 1
        FROM usuarios u

        WHERE u.id_usuario = p_id_usuario
          AND u.rol = 'Administrador'
          AND u.estatus = 'Activo'
          AND u.correo_verificado = 1
          AND (
              u.id_google IS NULL
              OR u.id_google = p_id_google
          )

          AND NOT EXISTS (
              SELECT 1
              FROM usuarios otro
              WHERE otro.id_google = p_id_google
                AND otro.id_usuario <> p_id_usuario
          )
    ) THEN

        UPDATE usuarios
        SET id_google = p_id_google
        WHERE id_usuario = p_id_usuario;

        SELECT 1 AS vinculado;

    ELSE

        SELECT 0 AS vinculado;

    END IF;

END $$

DELIMITER ;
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

        correo_verificado =
            IF(NOT (correo_electronico <=> e_correo),
               0, correo_verificado),

        token_verificacion_hash =
            IF(NOT (correo_electronico <=> e_correo),
               NULL, token_verificacion_hash),

        token_verificacion_expira =
            IF(NOT (correo_electronico <=> e_correo),
               NULL, token_verificacion_expira),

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

        correo_verificado =
            IF(NOT (correo_electronico <=> a_correo),
               0, correo_verificado),

        token_verificacion_hash =
            IF(NOT (correo_electronico <=> a_correo),
               NULL, token_verificacion_hash),

        token_verificacion_expira =
            IF(NOT (correo_electronico <=> a_correo),
               NULL, token_verificacion_expira),

        correo_electronico = a_correo

    WHERE id_usuario = a_id;

END $$

DELIMITER ;