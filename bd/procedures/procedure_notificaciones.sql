-- CREAR ADVERTENCIA
DROP PROCEDURE IF EXISTS registrar_advertencia;
DELIMITER $$
CREATE PROCEDURE registrar_advertencia(
    IN n_id_usuario INT
)
BEGIN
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
END $$
DELIMITER;

-- CREAR AVISO DESPIDO
DELIMITER $$
CREATE PROCEDURE registrar_aviso_despido(
    IN n_id_usuario INT
)
BEGIN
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
END $$
DELIMITER;

-- LISTAR ADVERTENCIAS
DROP PROCEDURE IF EXISTS listar_advertencias;
DELIMITER $$

CREATE PROCEDURE listar_advertencias()
BEGIN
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
END $$

DELIMITER ;

-- LISTAR AVISOS DE DESPIDO
DROP PROCEDURE IF EXISTS listar_avisos_despido;
DELIMITER $$

CREATE PROCEDURE listar_avisos_despido()
BEGIN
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
END $$

DELIMITER ;