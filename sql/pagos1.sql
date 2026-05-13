CREATE DATABASE IF NOT EXISTS `pagos` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE `pagos`;

SET FOREIGN_KEY_CHECKS = 0;

CREATE TABLE IF NOT EXISTS `Rol` (
  `idRol`       INT          NOT NULL AUTO_INCREMENT,
  `nombre`      VARCHAR(100) NOT NULL,
  `descripcion` VARCHAR(255) DEFAULT NULL,
  PRIMARY KEY (`idRol`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `Usuario` (
  `idUsuario` INT          NOT NULL AUTO_INCREMENT,
  `nombre`    VARCHAR(100) NOT NULL,
  `apellido`  VARCHAR(100) DEFAULT '',
  `email`     VARCHAR(150) NOT NULL,
  `password`  VARCHAR(255) NOT NULL,
  `telefono`  VARCHAR(20)  DEFAULT '',
  `estado`    VARCHAR(50)  NOT NULL DEFAULT 'activo',
  `idRol`     INT          NOT NULL,
  PRIMARY KEY (`idUsuario`),
  UNIQUE KEY `uq_email` (`email`),
  CONSTRAINT `fk_usuario_rol` FOREIGN KEY (`idRol`) REFERENCES `Rol` (`idRol`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `Cargo` (
  `idCargo`     INT          NOT NULL AUTO_INCREMENT,
  `nombre`      VARCHAR(100) NOT NULL,
  `descripcion` VARCHAR(255) DEFAULT NULL,
  PRIMARY KEY (`idCargo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `Trabajador` (
  `idTrabajador` INT          NOT NULL AUTO_INCREMENT,
  `nombre`       VARCHAR(100) NOT NULL,
  `apellido`     VARCHAR(100) DEFAULT '',
  `documento`    VARCHAR(50)  NOT NULL,
  `correo`       VARCHAR(150) DEFAULT '',
  `telefono`     VARCHAR(20)  DEFAULT '',
  `estado`       VARCHAR(50)  NOT NULL DEFAULT 'activo',
  `huella`       VARCHAR(255) DEFAULT NULL,
  `idCargo`      INT          NOT NULL,
  PRIMARY KEY (`idTrabajador`),
  UNIQUE KEY `uq_documento` (`documento`),
  CONSTRAINT `fk_trabajador_cargo` FOREIGN KEY (`idCargo`) REFERENCES `Cargo` (`idCargo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `Tipo_Actividad` (
  `idTipoActividad` INT          NOT NULL AUTO_INCREMENT,
  `nombre`          VARCHAR(100) NOT NULL,
  `descripcion`     VARCHAR(255) DEFAULT NULL,
  `unidadMedida`    VARCHAR(50)  NOT NULL,
  PRIMARY KEY (`idTipoActividad`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `ValorActividad` (
  `idValorActividad` INT           NOT NULL AUTO_INCREMENT,
  `idTipoActividad`  INT           NOT NULL,
  `valorUnitario`    DECIMAL(10,2) NOT NULL,
  `fechaInicio`      DATE          NOT NULL,
  `fechaFin`         DATE          DEFAULT NULL,
  `estado`           VARCHAR(50)   NOT NULL DEFAULT 'activo',
  PRIMARY KEY (`idValorActividad`),
  CONSTRAINT `fk_valor_tipo` FOREIGN KEY (`idTipoActividad`) REFERENCES `Tipo_Actividad` (`idTipoActividad`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `Lote` (
  `idLote`          INT           NOT NULL AUTO_INCREMENT,
  `nombre`          VARCHAR(100)  NOT NULL,
  `ubicacion`       VARCHAR(255)  DEFAULT '',
  `referencia`      VARCHAR(100)  NOT NULL,
  `tamanoHectareas` DECIMAL(10,2) NOT NULL DEFAULT 0,
  PRIMARY KEY (`idLote`),
  UNIQUE KEY `uq_referencia` (`referencia`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `Actividad_Laboral` (
  `idActividadLaboral` INT          NOT NULL AUTO_INCREMENT,
  `idValorActividad`   INT          NOT NULL,
  `idLote`             INT          NOT NULL,
  `idTrabajador`       INT          NOT NULL,
  `idUsuario`          INT          NOT NULL,
  `fecha`              DATE         NOT NULL,
  `cantidad`           INT          NOT NULL DEFAULT 1,
  `numeroPasada`       INT          DEFAULT 1,
  `observacion`        TEXT         DEFAULT NULL,
  `estadoConfirmacion` VARCHAR(50)  NOT NULL DEFAULT 'pendiente',
  PRIMARY KEY (`idActividadLaboral`),
  CONSTRAINT `fk_act_valor`      FOREIGN KEY (`idValorActividad`) REFERENCES `ValorActividad` (`idValorActividad`),
  CONSTRAINT `fk_act_lote`       FOREIGN KEY (`idLote`)           REFERENCES `Lote` (`idLote`),
  CONSTRAINT `fk_act_trabajador` FOREIGN KEY (`idTrabajador`)     REFERENCES `Trabajador` (`idTrabajador`),
  CONSTRAINT `fk_act_usuario`    FOREIGN KEY (`idUsuario`)        REFERENCES `Usuario` (`idUsuario`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `Pago` (
  `idPago`          INT           NOT NULL AUTO_INCREMENT,
  `fechaGeneracion` DATE          NOT NULL,
  `periodoInicio`   DATE          NOT NULL,
  `periodoFin`      DATE          NOT NULL,
  `totalPago`       DECIMAL(12,2) NOT NULL DEFAULT 0,
  `estado`          VARCHAR(50)   NOT NULL DEFAULT 'pendiente',
  PRIMARY KEY (`idPago`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `Detalle_Pago` (
  `idDetallePago`      INT           NOT NULL AUTO_INCREMENT,
  `idPago`             INT           NOT NULL,
  `idActividadLaboral` INT           NOT NULL,
  `cantidad`           INT           NOT NULL,
  `valorUnitario`      DECIMAL(10,2) NOT NULL,
  `subtotal`           DECIMAL(12,2) NOT NULL,
  PRIMARY KEY (`idDetallePago`),
  CONSTRAINT `fk_detalle_pago` FOREIGN KEY (`idPago`) REFERENCES `Pago` (`idPago`),
  CONSTRAINT `fk_detalle_act`  FOREIGN KEY (`idActividadLaboral`) REFERENCES `Actividad_Laboral` (`idActividadLaboral`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `Factura` (
  `idFactura`     INT          NOT NULL AUTO_INCREMENT,
  `idPago`        INT          NOT NULL,
  `fechaEmision`  DATE         NOT NULL,
  `numeroFactura` VARCHAR(100) NOT NULL,
  PRIMARY KEY (`idFactura`),
  UNIQUE KEY `uq_factura` (`numeroFactura`),
  CONSTRAINT `fk_factura_pago` FOREIGN KEY (`idPago`) REFERENCES `Pago` (`idPago`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

SET FOREIGN_KEY_CHECKS = 1;

-- Roles
INSERT IGNORE INTO `Rol` (nombre, descripcion) VALUES
  ('administrador', 'Acceso total al sistema'),
  ('secretaria',    'Acceso limitado al sistema');

-- Cargos
INSERT IGNORE INTO `Cargo` (nombre, descripcion) VALUES
  ('Tractorista', 'Operador de maquinaria agricola'),
  ('Abonador',    'Aplicacion de abonos y fertilizantes'),
  ('Fumigador',   'Aplicacion de pesticidas'),
  ('Regador',     'Gestion de sistemas de riego');

-- Admin inicial  contrasena: Admin2026*
INSERT IGNORE INTO `Usuario` (nombre, apellido, email, password, telefono, estado, idRol)
VALUES ('Administrador', '', 'admin@cuantitrabajo.com',
        '$2y$10$X0qNb03p6tmwEwaBVqowgeAO0d4.qo3AdMsnVeLRi5zTsb2svYqWC',
        '', 'activo', 1);
