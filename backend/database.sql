-- =====================================================================
--  Agenda de Contactos — Script de base de datos
--  Motor: MySQL 5.7+ / MariaDB 10.2+   ·   Charset: utf8mb4
-- ---------------------------------------------------------------------
--  HOSTING REMOTO (AlwaysData, AwardSpace, Railway, Render, etc.):
--  En muchos hostings compartidos no se permite CREATE DATABASE desde SQL.
--  Crea la base desde el panel del hosting, selecciónala en phpMyAdmin
--  y BORRA o COMENTA las dos líneas marcadas con [LOCAL] antes de importar.
-- =====================================================================

SET NAMES utf8mb4;
SET time_zone = '+00:00';

CREATE DATABASE IF NOT EXISTS agenda_contactos            -- [LOCAL]
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE agenda_contactos;                                      -- [LOCAL]

-- Se eliminan primero los contactos por la clave foránea
DROP TABLE IF EXISTS contactos;
DROP TABLE IF EXISTS usuarios;

-- ---------------------------------------------------------------------
--  Tabla: usuarios
-- ---------------------------------------------------------------------
CREATE TABLE usuarios (
  id                INT          NOT NULL AUTO_INCREMENT,
  nombre_de_usuario VARCHAR(50)  NOT NULL,
  password          VARCHAR(255) NOT NULL,             -- hash de password_hash()
  foto              VARCHAR(255) NULL DEFAULT NULL,    -- ruta relativa: uploads/usuarios/xxx.jpg
  token             VARCHAR(255) NULL DEFAULT NULL,    -- token propietario: bin2hex(random_bytes(32))
  token_expiracion  DATETIME     NULL DEFAULT NULL,
  fecha_registro    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_usuarios_nombre_de_usuario (nombre_de_usuario),
  KEY idx_usuarios_token (token(64))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
--  Tabla: contactos
-- ---------------------------------------------------------------------
CREATE TABLE contactos (
  id             INT          NOT NULL AUTO_INCREMENT,
  usuario_id     INT          NOT NULL,
  nombre         VARCHAR(100) NOT NULL,
  apellido       VARCHAR(100) NULL DEFAULT NULL,
  telefono       VARCHAR(20)  NOT NULL,
  email          VARCHAR(120) NULL DEFAULT NULL,
  direccion      VARCHAR(255) NULL DEFAULT NULL,
  notas          TEXT         NULL,
  foto           VARCHAR(255) NOT NULL,               -- ruta relativa: uploads/contactos/xxx.jpg
  fecha_creacion TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_contactos_usuario (usuario_id),
  KEY idx_contactos_usuario_nombre (usuario_id, nombre),
  CONSTRAINT fk_contactos_usuario
    FOREIGN KEY (usuario_id) REFERENCES usuarios (id)
    ON DELETE CASCADE
    ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
--  Usuario de prueba (opcional)
--  Usuario: admin   ·   Contraseña: 123456
--  Elimínalo en producción si no lo necesitas.
-- ---------------------------------------------------------------------
INSERT INTO usuarios (nombre_de_usuario, password)
VALUES ('admin', '$2y$10$ACT4euZzlR1wjl3QjX/V7.dU8t6R4xi7esUhYPm5Ees1wphDFj6Oa');
