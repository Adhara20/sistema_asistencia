ALTER TABLE usuarios
ADD COLUMN token_verificacion_hash CHAR(64) NULL,
ADD COLUMN token_verificacion_expira DATETIME NULL;