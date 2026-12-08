-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Servidor: 127.0.0.1
-- Tiempo de generación: 08-12-2026 a las 02:50:54
-- Versión del servidor: 10.11.16-MariaDB
-- Versión de PHP: 8.4.27

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de datos: `sistema_asistencia`
--

DELIMITER $$
--
-- Procedimientos
--
CREATE DEFINER=`root`@`localhost` PROCEDURE `actualizar_admin` (IN `a_id` INT, IN `a_codigo` VARCHAR(10), IN `a_nombre` VARCHAR(80), IN `a_apellido` VARCHAR(80), IN `a_puesto` VARCHAR(30), IN `a_correo` VARCHAR(100))   BEGIN
    UPDATE usuarios SET 
    codigo_usuario = a_codigo, 
    nombres = a_nombre, 
    apellidos = a_apellido, 
    puesto = a_puesto,
    correo_electronico = a_correo 
    WHERE id_usuario = a_id;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `actualizar_correo` (IN `p_id_usuario` INT, IN `p_correo_nuevo` VARCHAR(100))   BEGIN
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
        SET correo_electronico = p_correo_nuevo
        WHERE id_usuario = p_id_usuario;

        SELECT ROW_COUNT() AS filas_actualizadas;

    ELSE

        SELECT 0 AS filas_actualizadas;

    END IF;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `actualizar_empleado` (IN `e_id` INT, IN `e_codigo` VARCHAR(10), IN `e_nombre` VARCHAR(80), IN `e_apellido` VARCHAR(80), IN `e_puesto` VARCHAR(30), IN `e_departamento` INT, IN `e_correo` VARCHAR(100))   BEGIN
    UPDATE usuarios SET codigo_usuario = e_codigo, nombres = e_nombre, apellidos = e_apellido, puesto = e_puesto, fk_departamento = e_departamento, correo_electronico = e_correo
    WHERE id_usuario = e_id;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `actualizar_horario` (IN `p_hora_entrada` TIME, IN `p_hora_salida` TIME)   BEGIN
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

    -- 4. Verificar si ya existe un horario 'Actual' para el semestre.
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

    -- 5. Insertar el nuevo horario como 'Actual'.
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

END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `actualizar_pass` (IN `u_id` INT, IN `new_pass` VARCHAR(255))   BEGIN
    UPDATE usuarios
    SET password = new_pass
    WHERE id_usuario = u_id;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `actualizar_registradora` (IN `r_id` INT, IN `r_ubicacion` VARCHAR(80))   BEGIN
    UPDATE usuarios SET 
    nombres = r_ubicacion
    WHERE id_usuario = r_id;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `buscar_usuario_correo` (IN `correo` VARCHAR(100))   BEGIN
    SELECT id_usuario
    FROM usuarios
    WHERE correo_electronico = correo
    LIMIT 1;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `completar_recuperacion_pass` (IN `p_token_hash` CHAR(64), IN `p_nuevo_hash` TEXT)   BEGIN
    DECLARE v_id_recuperacion INT DEFAULT NULL;
    DECLARE v_id_usuario INT DEFAULT NULL;

    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    DECLARE CONTINUE HANDLER FOR NOT FOUND
    BEGIN
        SET v_id_recuperacion = NULL;
        SET v_id_usuario = NULL;
    END;

    START TRANSACTION;

    SELECT r.id_recuperacion, r.fk_usuario
    INTO v_id_recuperacion, v_id_usuario
    FROM recuperaciones_contrasena r
    INNER JOIN usuarios u
        ON u.id_usuario = r.fk_usuario
    WHERE r.token_hash = p_token_hash
      AND r.utilizado_en IS NULL
      AND r.expira_en > CURRENT_TIMESTAMP
      AND u.estatus = 'Activo'
      AND u.rol IN ('Empleado', 'Administrador')
    LIMIT 1
    FOR UPDATE;

    IF v_id_recuperacion IS NOT NULL THEN

        UPDATE usuarios
        SET password = p_nuevo_hash
        WHERE id_usuario = v_id_usuario;

        UPDATE recuperaciones_contrasena
        SET utilizado_en = CURRENT_TIMESTAMP
        WHERE fk_usuario = v_id_usuario
          AND utilizado_en IS NULL;

        COMMIT;

        SELECT 1 AS actualizado;

    ELSE

        ROLLBACK;

        SELECT 0 AS actualizado;

    END IF;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `crear_recuperacion_contrasena` (IN `p_codigo` VARCHAR(10), IN `p_correo` VARCHAR(100), IN `p_token_hash` CHAR(64), IN `p_expira_en` DATETIME)   BEGIN
    DECLARE v_id_usuario INT DEFAULT NULL;

    SELECT id_usuario
    INTO v_id_usuario
    FROM usuarios
    WHERE codigo_usuario = p_codigo
      AND correo_electronico = p_correo
      AND estatus = 'Activo'
      AND rol IN ('Empleado', 'Administrador')
    LIMIT 1;

    IF v_id_usuario IS NOT NULL THEN

        UPDATE recuperaciones_contrasena
        SET utilizado_en = CURRENT_TIMESTAMP
        WHERE fk_usuario = v_id_usuario
          AND utilizado_en IS NULL;

        INSERT INTO recuperaciones_contrasena(
            fk_usuario,
            token_hash,
            expira_en
        )
        VALUES (
            v_id_usuario,
            p_token_hash,
            p_expira_en
        );

    END IF;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `dar_baja` (IN `u_id` INT)   BEGIN
    UPDATE usuarios SET estatus = "Baja"
    WHERE id_usuario = u_id;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `existe_departamento` (IN `p_id_departamento` INT)   BEGIN
    SELECT EXISTS(
        SELECT 1
        FROM departamentos
        WHERE id_departamento = p_id_departamento
    ) AS existe;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `filtrar_administradores` (IN `p_busqueda` VARCHAR(100), IN `p_estatus` VARCHAR(20))   BEGIN
    SELECT
        codigo_usuario,
        CONCAT_WS(' ', nombres, apellidos)
            AS nombre_completo,
        correo_electronico,
        puesto,
        estatus
    FROM usuarios
    WHERE rol = 'Administrador'
      AND (
          p_busqueda IS NULL
          OR codigo_usuario LIKE CONCAT('%', p_busqueda, '%')
          OR CONCAT_WS(' ', nombres, apellidos)
                LIKE CONCAT('%', p_busqueda, '%')
      )
      AND (
          (p_estatus IS NULL AND estatus = 'Activo')
          OR (p_estatus IS NOT NULL AND estatus = p_estatus)
      );
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `filtrar_empleados` (IN `p_busqueda` VARCHAR(100), IN `p_estatus` VARCHAR(20), IN `p_departamento` INT)   BEGIN
    SELECT
        u.codigo_usuario,
        CONCAT_WS(' ', u.nombres, u.apellidos)
            AS nombre_completo,
        d.departamento,
        u.puesto,
        u.estatus
    FROM usuarios u INNER JOIN departamentos d ON u.fk_departamento = d.id_departamento
    WHERE rol = 'Empleado'
      AND (
          p_busqueda IS NULL
          OR u.codigo_usuario LIKE CONCAT('%', p_busqueda, '%')
          OR CONCAT_WS(' ', u.nombres, u.apellidos)
                LIKE CONCAT('%', p_busqueda, '%')
      )
      AND (
          p_estatus IS NULL AND u.estatus = 'Activo'
          OR p_estatus IS NOT NULL AND u.estatus = p_estatus
      )
      AND (
          p_departamento IS NULL
          OR u.fk_departamento = p_departamento
      );
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `filtrar_registradoras` (IN `p_busqueda` VARCHAR(100), IN `p_estatus` VARCHAR(20))   BEGIN
    SELECT
        codigo_usuario,
        nombres,
        estatus
    FROM usuarios
    WHERE rol = 'Registradora'
        AND (
            p_busqueda IS NULL
            OR codigo_usuario LIKE CONCAT('%', p_busqueda, '%')
            OR nombres LIKE CONCAT('%', p_busqueda, '%')
        )
      AND (
          (p_estatus IS NULL AND estatus = 'Activo')
          OR (p_estatus IS NOT NULL AND estatus = p_estatus)
      );
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `filtrar_semestres` (IN `p_estatus` VARCHAR(15), IN `p_semestre` VARCHAR(10))   BEGIN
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
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `finalizar_semestre` (IN `p_id_administrador` INT, IN `p_iniciar_nuevo` BOOLEAN)   BEGIN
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

END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `index_administradores` ()   BEGIN
    SELECT
        id_usuario,
        codigo_usuario,
        CONCAT_WS(' ', nombres, apellidos) AS nombre_completo,
        correo_electronico,
        puesto,
        estatus
    FROM usuarios
    WHERE rol = 'Administrador'
      AND estatus = 'Activo';
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `index_empleados` ()   BEGIN
    SELECT
        u.codigo_usuario,
        CONCAT_WS(' ', u.nombres, u.apellidos)
            AS nombre_completo,
        d.departamento,
        u.puesto,
        u.estatus
    FROM usuarios u INNER JOIN departamentos d ON u.fk_departamento=d.id_departamento
    WHERE u.rol = 'Empleado' AND u.estatus = 'Activo';
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `index_registradoras` ()   BEGIN
    SELECT
        codigo_usuario,
        nombres,
        estatus
    FROM usuarios
    WHERE rol = 'Registradora' AND estatus = 'Activo';
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `index_semestres` ()   BEGIN
    SELECT
        id_semestre,
        semestre,
        inicio,
        cierre,
        estatus,
        cerrado_por
    FROM semestres
    ORDER BY id_semestre DESC;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `inicializar_semestre` (IN `p_id_semestre` INT, IN `p_id_administrador` INT)   BEGIN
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

    -- 1. Validar existencia y obtener estatus actual
    SELECT estatus, semestre
      INTO v_estatus, v_semestre
      FROM semestres
     WHERE id_semestre = p_id_semestre
     FOR UPDATE;

    IF v_estatus IS NULL THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'El semestre especificado no existe.';
    END IF;

    -- 2. Validar estado del semestre
    IF v_estatus = 'En curso' THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'El semestre ya se encuentra en curso.';
    END IF;

    IF v_estatus = 'Cerrado' THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'No se puede inicializar un semestre ya cerrado.';
    END IF;

    -- 3. Evitar que haya otro semestre ya en curso
    SELECT COUNT(*)
      INTO v_activos
      FROM semestres
     WHERE estatus = 'En curso';

    IF v_activos > 0 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Ya existe un semestre en curso. Ciérralo antes de iniciar otro.';
    END IF;

    -- 4. Calcular fechas y activar el semestre
    SET v_fecha_inicio = CURDATE();
    SET v_fecha_cierre = DATE_ADD(v_fecha_inicio, INTERVAL 6 MONTH);

    UPDATE semestres
       SET estatus = 'En curso',
           inicio = v_fecha_inicio,
           cierre = v_fecha_cierre
     WHERE id_semestre = p_id_semestre;

    COMMIT;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `listar_advertencias` ()   BEGIN
    SELECT
        n.id_notificacion,
        u.codigo_usuario AS numero_empleado,
        CONCAT_WS(' ', u.nombres, u.apellidos) AS nombre_completo,
        d.departamento,
        n.mensaje,
        n.estatus,
        n.fk_empleado,
        n.atendido_por
    FROM notificaciones n
    INNER JOIN usuarios u
        ON n.fk_empleado = u.id_usuario
    LEFT JOIN departamentos d
        ON u.fk_departamento = d.id_departamento
    WHERE n.tipo = 'Advertencia'
    ORDER BY n.id_notificacion DESC;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `listar_avisos_despido` ()   BEGIN
    SELECT
        n.id_notificacion,
        u.codigo_usuario AS numero_empleado,
        CONCAT_WS(' ', u.nombres, u.apellidos) AS nombre_completo,
        d.departamento,
        n.mensaje,
        n.estatus,
        n.fk_empleado,
        n.atendido_por
    FROM notificaciones n
    INNER JOIN usuarios u
        ON n.fk_empleado = u.id_usuario
    LEFT JOIN departamentos d
        ON u.fk_departamento = d.id_departamento
    WHERE n.tipo = 'Aviso Despido'
    ORDER BY n.id_notificacion DESC;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `login_credenciales` (IN `p_codigo_usuario` VARCHAR(50))   BEGIN
    SELECT
        id_usuario,
        codigo_usuario,
        password,
        rol,
        estatus
    FROM usuarios
    WHERE codigo_usuario = p_codigo_usuario
    LIMIT 1;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `login_google` (IN `p_correo` VARCHAR(255))   BEGIN
    SELECT
        id_usuario,
        correo_electronico,
        rol,
        estatus
    FROM usuarios
    WHERE correo_electronico = p_correo
      AND rol = 'Administrador'
      AND estatus = 'Activo'
    LIMIT 1;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `obtener_departamentos` ()   BEGIN
    SELECT
        id_departamento,
        departamento
    FROM departamentos
    ORDER BY departamento ASC;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `obtener_departamento_por_id` (IN `p_id_departamento` INT)   BEGIN
    SELECT
        id_departamento,
        departamento
    FROM departamentos
    WHERE id_departamento = p_id_departamento
    LIMIT 1;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `obtener_hora_entrada_salida` (IN `h_id_semestre` INT, OUT `h_hora_entrada` TIME, OUT `h_hora_salida_programada` TIME)   BEGIN
    SET h_hora_entrada = NULL;
    SET h_hora_salida_programada = NULL;

    SELECT hora_entrada, hora_salida
    INTO h_hora_entrada, h_hora_salida_programada
    FROM horario
    WHERE fk_semestre = h_id_semestre
      AND estatus = 'Actual'
    LIMIT 1;

    IF h_hora_entrada IS NULL
       OR h_hora_salida_programada IS NULL THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT =
            'No se encontró un horario actual para el semestre';
    END IF;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `obtener_id_horario_actual` (IN `p_id_semestre` INT, OUT `p_id_horario` INT)   BEGIN
    DECLARE v_cantidad INT DEFAULT 0;

    SET p_id_horario = NULL;

    -- Verificar cuántos horarios actuales existen.
    SELECT COUNT(*)
    INTO v_cantidad
    FROM horario
    WHERE fk_semestre = p_id_semestre
      AND estatus = 'Actual';

    IF v_cantidad = 0 THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT =
            'No se encontró un horario actual para el semestre';

    ELSEIF v_cantidad > 1 THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT =
            'Hay varios horarios actuales para este semestre';
    END IF;

    -- Obtener el ID del único horario actual.
    SELECT id_horario
    INTO p_id_horario
    FROM horario
    WHERE fk_semestre = p_id_semestre
      AND estatus = 'Actual'
    LIMIT 1;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `obtener_id_por_codigo_usuario` (IN `u_codigo` VARCHAR(10), OUT `u_id_usuario` INT)   BEGIN
    SELECT id_usuario
    INTO u_id_usuario
    FROM usuarios
    WHERE codigo_usuario = u_codigo
    LIMIT 1;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `obtener_por_id` (IN `u_id` INT)   BEGIN
    SELECT u.codigo_usuario, u.nombres, u.apellidos, u.rol, d.departamento, u.fk_departamento, u.puesto, u.correo_electronico
    FROM usuarios u LEFT JOIN departamentos d ON u.fk_departamento = d.id_departamento
    WHERE u.id_usuario = u_id
    LIMIT 1;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `obtener_semestre_vigente` (OUT `s_id_semestre` INT)   BEGIN
    DECLARE v_cantidad INT DEFAULT 0;

    SET s_id_semestre = NULL;

    SELECT COUNT(*), MAX(id_semestre)
    INTO v_cantidad, s_id_semestre
    FROM semestres
    WHERE estatus = 'En curso'
      AND CURDATE() BETWEEN inicio AND cierre;

    IF v_cantidad = 0 THEN

        SET s_id_semestre = NULL;

        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'No existe un semestre vigente';

    ELSEIF v_cantidad > 1 THEN

        SET s_id_semestre = NULL;

        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Existe más de un semestre vigente';

    END IF;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `registrar_admin` (IN `a_codigo` VARCHAR(10), IN `a_nombre` VARCHAR(80), IN `a_apellido` VARCHAR(80), IN `a_puesto` VARCHAR(30), IN `a_correo` VARCHAR(100), IN `a_pass` TEXT, IN `a_token` VARCHAR(255))   BEGIN
    INSERT INTO usuarios(codigo_usuario, nombres, apellidos, puesto, fk_departamento, correo_electronico, password, token_usuario, rol) 
    VALUES(a_codigo, a_nombre, a_apellido, a_puesto, 1, a_correo, a_pass, a_token, "Administrador");
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `registrar_advertencia` (IN `n_id_usuario` INT)   BEGIN
INSERT INTO notificaciones (
    tipo,
    mensaje,
    estatus,
    fk_empleado
)
VALUES (
    'Advertencia',
    'El empleado ha acumulado cinco retardos durante el semestre.',
    'Pendiente',
    n_id_usuario
);
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `registrar_aviso_despido` (IN `n_id_usuario` INT)   BEGIN
INSERT INTO notificaciones (
    tipo,
    mensaje,
    estatus,
    fk_empleado
)
VALUES (
    'Aviso Despido',
    'El empleado ha superado cinco retardos durante el semestre. Se requiere revisar su situación.',
    'Pendiente',
    n_id_usuario
);
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `registrar_empleado` (IN `e_codigo` VARCHAR(10), IN `e_nombre` VARCHAR(80), IN `e_apellido` VARCHAR(80), IN `e_puesto` VARCHAR(30), IN `e_departamento` INT, IN `e_correo` VARCHAR(100), IN `e_pass` TEXT, IN `e_token` VARCHAR(255))   BEGIN
    INSERT INTO usuarios(codigo_usuario, nombres, apellidos, puesto, fk_departamento, correo_electronico, password, token_usuario, rol) 
    VALUES(e_codigo, e_nombre, e_apellido, e_puesto, e_departamento, e_correo, e_pass, e_token, "Empleado");
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `registrar_registradora` (IN `r_ubicacion` VARCHAR(80), IN `r_pass` TEXT, IN `r_token` VARCHAR(255))   BEGIN
    DECLARE v_consecutivo INT DEFAULT 0;
    DECLARE v_codigo VARCHAR(10);

    -- Obtener el último consecutivo de las registradoras
    SELECT COALESCE(
        MAX(CAST(SUBSTRING(codigo_usuario, 5) AS UNSIGNED)),
        0
    ) + 1
    INTO v_consecutivo
    FROM usuarios
    WHERE codigo_usuario REGEXP '^REG-[0-9]+$';

    -- Generar el código con el formato REG-001
    SET v_codigo = CONCAT('REG-', LPAD(v_consecutivo, 3, '0'));

    -- Registrar la registradora
    INSERT INTO usuarios (
        codigo_usuario,
        nombres,
        password,
        token_usuario,
        rol
    )
    VALUES (
        v_codigo,
        r_ubicacion,
        r_pass,
        r_token,
        'Registradora'
    );
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `validar_pass` (IN `u_id` INT)   BEGIN
    SELECT password
    FROM usuarios
    WHERE id_usuario = u_id
    LIMIT 1;
END$$

DELIMITER ;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `asistencia`
--

CREATE TABLE `asistencia` (
  `id_asistencia` int(11) NOT NULL,
  `fecha` date NOT NULL,
  `fk_semestre` int(11) NOT NULL,
  `fk_usuario` int(11) NOT NULL,
  `entrada` time NOT NULL,
  `salida` time DEFAULT NULL,
  `estatus_entrada` enum('A tiempo','Retraso') NOT NULL,
  `estatus_salida` enum('Horas Completas','Horas Incompletas','Tiempo Extra') DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `departamentos`
--

CREATE TABLE `departamentos` (
  `id_departamento` int(11) NOT NULL,
  `departamento` varchar(45) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `departamentos`
--

INSERT INTO `departamentos` (`id_departamento`, `departamento`) VALUES
(1, 'Recursos Humanos'),
(2, 'Administración'),
(3, 'Finanzas'),
(4, 'Contabilidad'),
(5, 'Ventas'),
(6, 'Marketing'),
(7, 'Sistemas'),
(8, 'Producción'),
(9, 'Logística'),
(10, 'Compras'),
(11, 'Atención al Cliente'),
(12, 'Mantenimiento'),
(13, 'Calidad'),
(14, 'Seguridad e Higiene'),
(15, 'Almacén');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `horario`
--

CREATE TABLE `horario` (
  `id_horario` int(11) NOT NULL,
  `hora_entrada` time NOT NULL,
  `hora_salida` time NOT NULL,
  `fk_semestre` int(11) NOT NULL,
  `estatus` enum('Actual','Anterior') NOT NULL DEFAULT 'Actual'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='Por si ajustan el horario más de una vez en un mismo Semestre, el estatus evitará que otros registros de asistencia sean afectados.';

--
-- Volcado de datos para la tabla `horario`
--

INSERT INTO `horario` (`id_horario`, `hora_entrada`, `hora_salida`, `fk_semestre`, `estatus`) VALUES
(10, '07:30:00', '16:30:00', 35, 'Anterior'),
(11, '07:00:00', '16:30:00', 35, 'Actual');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `logs`
--

CREATE TABLE `logs` (
  `id_log` int(11) NOT NULL,
  `mensaje` text NOT NULL,
  `fk_usuario` int(11) NOT NULL,
  `fecha` date NOT NULL,
  `hora` time NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `notificaciones`
--

CREATE TABLE `notificaciones` (
  `id_notificacion` int(11) NOT NULL,
  `tipo` enum('Advertencia','Aviso Despido') NOT NULL,
  `mensaje` text NOT NULL,
  `estatus` enum('Pendiente','Resuelto') DEFAULT NULL,
  `fk_empleado` int(11) NOT NULL,
  `atendido_por` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `recuperaciones_contrasena`
--

CREATE TABLE `recuperaciones_contrasena` (
  `id_recuperacion` int(11) NOT NULL,
  `fk_usuario` int(11) NOT NULL,
  `token_hash` char(64) NOT NULL,
  `expira_en` datetime NOT NULL,
  `utilizado_en` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `semestres`
--

CREATE TABLE `semestres` (
  `id_semestre` int(11) NOT NULL,
  `semestre` varchar(20) NOT NULL,
  `cierre` date DEFAULT NULL,
  `inicio` date DEFAULT NULL,
  `cerrado_por` int(11) DEFAULT NULL,
  `estatus` enum('Programado','En curso','Cerrado') NOT NULL DEFAULT 'Programado'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `semestres`
--

INSERT INTO `semestres` (`id_semestre`, `semestre`, `cierre`, `inicio`, `cerrado_por`, `estatus`) VALUES
(35, 'SEM 2026-12-07', '2027-06-07', '2026-12-07', 1, 'Cerrado'),
(36, 'SEM 2026-12-07', '2027-06-07', '2026-12-07', 1, 'Cerrado'),
(37, 'SEM 2026-12-07', '2027-06-07', '2026-12-07', 1, 'Cerrado'),
(38, 'SEM 2026-12-07', '2027-06-07', '2026-12-07', 1, 'Cerrado'),
(39, 'SEM 2026-12-07', '2027-06-07', '2026-12-07', 1, 'En curso');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `usuarios`
--

CREATE TABLE `usuarios` (
  `id_usuario` int(11) NOT NULL,
  `codigo_usuario` varchar(10) NOT NULL,
  `nombres` varchar(80) NOT NULL,
  `apellidos` varchar(80) DEFAULT NULL,
  `puesto` varchar(30) DEFAULT NULL,
  `fk_departamento` int(11) DEFAULT NULL,
  `correo_electronico` varchar(100) DEFAULT NULL,
  `password` text NOT NULL,
  `rol` enum('Empleado','Administrador','Registradora') NOT NULL,
  `estatus` enum('Activo','Baja') NOT NULL DEFAULT 'Activo',
  `token_usuario` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='Como también se usará para los usuarios de Registradoras, se dejarón varios campos nulleables: apellidos, puesto, departamento y correo_electronico.';

--
-- Volcado de datos para la tabla `usuarios`
--

INSERT INTO `usuarios` (`id_usuario`, `codigo_usuario`, `nombres`, `apellidos`, `puesto`, `fk_departamento`, `correo_electronico`, `password`, `rol`, `estatus`, `token_usuario`) VALUES
(1, '00010', 'Cris', 'Castro', 'admin', 1, 'crisss@gmail.com', '$2y$12$WY9EB6ctRD5EtwZ7mGCO7eb9caUPFEpU.uMTpFv9C.8FOaXYYYQaa', 'Administrador', 'Activo', 'ec9b5e0c344d5a82c476beb89c5fd1a08667a3fbc60b8b18fbe14f27c04e2787'),
(2, '00011', 'Job', 'Maldonado', 'Empleado', 7, 'job@gmail.com', '$2y$12$R.YX/z/eCHksnx2E9sRAku7fZpfaBnmUS0xgsSfHnOhuFOm1PqPgS', 'Empleado', 'Activo', '2675702389f73f14c7e126f93e7d0a150ac770f95cbd0f44cf58ce06627a8e5b');

--
-- Índices para tablas volcadas
--

--
-- Indices de la tabla `asistencia`
--
ALTER TABLE `asistencia`
  ADD PRIMARY KEY (`id_asistencia`),
  ADD KEY `fk_usuario` (`fk_usuario`),
  ADD KEY `fk_semestre` (`fk_semestre`);

--
-- Indices de la tabla `departamentos`
--
ALTER TABLE `departamentos`
  ADD PRIMARY KEY (`id_departamento`);

--
-- Indices de la tabla `horario`
--
ALTER TABLE `horario`
  ADD PRIMARY KEY (`id_horario`),
  ADD KEY `fk_semestre` (`fk_semestre`);

--
-- Indices de la tabla `logs`
--
ALTER TABLE `logs`
  ADD PRIMARY KEY (`id_log`),
  ADD KEY `fk_usuario` (`fk_usuario`);

--
-- Indices de la tabla `notificaciones`
--
ALTER TABLE `notificaciones`
  ADD PRIMARY KEY (`id_notificacion`),
  ADD KEY `fk_empleado` (`fk_empleado`),
  ADD KEY `atendido_por` (`atendido_por`);

--
-- Indices de la tabla `recuperaciones_contrasena`
--
ALTER TABLE `recuperaciones_contrasena`
  ADD PRIMARY KEY (`id_recuperacion`),
  ADD UNIQUE KEY `uq_token_hash` (`token_hash`),
  ADD KEY `fk_usuario` (`fk_usuario`);

--
-- Indices de la tabla `semestres`
--
ALTER TABLE `semestres`
  ADD PRIMARY KEY (`id_semestre`),
  ADD KEY `cerrado_por` (`cerrado_por`);

--
-- Indices de la tabla `usuarios`
--
ALTER TABLE `usuarios`
  ADD PRIMARY KEY (`id_usuario`),
  ADD UNIQUE KEY `codigo_usuario` (`codigo_usuario`),
  ADD UNIQUE KEY `correo_electronico` (`correo_electronico`),
  ADD UNIQUE KEY `token_usuario` (`token_usuario`),
  ADD KEY `fk_departamento` (`fk_departamento`);

--
-- AUTO_INCREMENT de las tablas volcadas
--

--
-- AUTO_INCREMENT de la tabla `asistencia`
--
ALTER TABLE `asistencia`
  MODIFY `id_asistencia` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `departamentos`
--
ALTER TABLE `departamentos`
  MODIFY `id_departamento` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT de la tabla `horario`
--
ALTER TABLE `horario`
  MODIFY `id_horario` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT de la tabla `logs`
--
ALTER TABLE `logs`
  MODIFY `id_log` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `notificaciones`
--
ALTER TABLE `notificaciones`
  MODIFY `id_notificacion` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `recuperaciones_contrasena`
--
ALTER TABLE `recuperaciones_contrasena`
  MODIFY `id_recuperacion` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `semestres`
--
ALTER TABLE `semestres`
  MODIFY `id_semestre` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=40;

--
-- AUTO_INCREMENT de la tabla `usuarios`
--
ALTER TABLE `usuarios`
  MODIFY `id_usuario` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- Restricciones para tablas volcadas
--

--
-- Filtros para la tabla `asistencia`
--
ALTER TABLE `asistencia`
  ADD CONSTRAINT `asistencia_ibfk_1` FOREIGN KEY (`fk_usuario`) REFERENCES `usuarios` (`id_usuario`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `asistencia_ibfk_2` FOREIGN KEY (`fk_semestre`) REFERENCES `semestres` (`id_semestre`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Filtros para la tabla `horario`
--
ALTER TABLE `horario`
  ADD CONSTRAINT `horario_ibfk_1` FOREIGN KEY (`fk_semestre`) REFERENCES `semestres` (`id_semestre`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Filtros para la tabla `logs`
--
ALTER TABLE `logs`
  ADD CONSTRAINT `logs_ibfk_1` FOREIGN KEY (`fk_usuario`) REFERENCES `usuarios` (`id_usuario`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Filtros para la tabla `notificaciones`
--
ALTER TABLE `notificaciones`
  ADD CONSTRAINT `notificaciones_ibfk_1` FOREIGN KEY (`fk_empleado`) REFERENCES `usuarios` (`id_usuario`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `notificaciones_ibfk_2` FOREIGN KEY (`atendido_por`) REFERENCES `usuarios` (`id_usuario`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Filtros para la tabla `recuperaciones_contrasena`
--
ALTER TABLE `recuperaciones_contrasena`
  ADD CONSTRAINT `recuperaciones_contrasena_ibfk_1` FOREIGN KEY (`fk_usuario`) REFERENCES `usuarios` (`id_usuario`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Filtros para la tabla `semestres`
--
ALTER TABLE `semestres`
  ADD CONSTRAINT `semestres_ibfk_1` FOREIGN KEY (`cerrado_por`) REFERENCES `usuarios` (`id_usuario`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Filtros para la tabla `usuarios`
--
ALTER TABLE `usuarios`
  ADD CONSTRAINT `usuarios_ibfk_1` FOREIGN KEY (`fk_departamento`) REFERENCES `departamentos` (`id_departamento`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
