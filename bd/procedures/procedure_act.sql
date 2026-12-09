DROP PROCEDURE IF EXISTS existeCodigoUsuario;

DELIMITER $$

CREATE PROCEDURE existeCodigoUsuario(
    IN p_codigo VARCHAR(10),
    IN p_id_excluir INT
)
BEGIN
    SELECT EXISTS(
        SELECT 1
        FROM usuarios
        WHERE codigo_usuario = p_codigo
          AND (
              p_id_excluir IS NULL
              OR id_usuario <> p_id_excluir
          )
    ) AS existe;
END $$

DELIMITER ;
