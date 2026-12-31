-- ============================================================================
--  Aula Galeana · COBACH Plantel Acapulco
--  Esquema de base de datos MySQL 8 (InnoDB / utf8mb4)
--  Plataforma educativa de la Profra. Ma. Ada Galeana Bautista
-- ============================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE IF NOT EXISTS `usuarios` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `rol` ENUM('admin','alumno') NOT NULL DEFAULT 'alumno',
  `usuario` VARCHAR(60) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `nombres` VARCHAR(120) DEFAULT NULL,
  `apellido_paterno` VARCHAR(80) DEFAULT NULL,
  `apellido_materno` VARCHAR(80) DEFAULT NULL,
  `matricula` VARCHAR(30) DEFAULT NULL,
  `curp` CHAR(18) DEFAULT NULL,
  `activo` TINYINT(1) NOT NULL DEFAULT 1,
  `es_demo` TINYINT(1) NOT NULL DEFAULT 0,
  `ultimo_acceso` DATETIME DEFAULT NULL,
  `creado_en` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `actualizado_en` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_usuarios_usuario` (`usuario`),
  UNIQUE KEY `uq_usuarios_matricula` (`matricula`),
  UNIQUE KEY `uq_usuarios_curp` (`curp`),
  KEY `idx_usuarios_rol_activo` (`rol`, `activo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `materias` (
  `id` TINYINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `clave` VARCHAR(20) NOT NULL,
  `nombre` VARCHAR(120) NOT NULL,
  `semestre` VARCHAR(40) DEFAULT NULL,
  `descripcion` VARCHAR(400) DEFAULT NULL,
  `orden` TINYINT UNSIGNED NOT NULL DEFAULT 0,
  `activa` TINYINT(1) NOT NULL DEFAULT 1,
  `creado_en` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `actualizado_en` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_materias_clave` (`clave`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `metas` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `materia_id` TINYINT UNSIGNED NOT NULL,
  `titulo` VARCHAR(160) NOT NULL,
  `descripcion` VARCHAR(255) DEFAULT NULL,
  `orden` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  `activa` TINYINT(1) NOT NULL DEFAULT 1,
  `creado_en` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `actualizado_en` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_metas_materia_orden` (`materia_id`, `orden`),
  CONSTRAINT `fk_metas_materia` FOREIGN KEY (`materia_id`) REFERENCES `materias` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `inscripciones` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `alumno_id` INT UNSIGNED NOT NULL,
  `materia_id` TINYINT UNSIGNED NOT NULL,
  `grupo` VARCHAR(20) DEFAULT NULL,
  `creado_en` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_inscripciones_alumno_materia` (`alumno_id`, `materia_id`),
  KEY `idx_inscripciones_grupo` (`grupo`),
  KEY `idx_inscripciones_materia` (`materia_id`),
  CONSTRAINT `fk_inscripciones_alumno` FOREIGN KEY (`alumno_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_inscripciones_materia` FOREIGN KEY (`materia_id`) REFERENCES `materias` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `avances` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `alumno_id` INT UNSIGNED NOT NULL,
  `meta_id` INT UNSIGNED NOT NULL,
  `periodo` CHAR(7) NOT NULL COMMENT 'Formato YYYY-MM (corte mensual)',
  `fecha` DATE NOT NULL,
  `porcentaje` DECIMAL(5,2) NOT NULL DEFAULT 0.00,
  `estado` ENUM('no_iniciado','en_proceso','alcanzado') NOT NULL DEFAULT 'en_proceso',
  `observaciones` VARCHAR(255) DEFAULT NULL,
  `registrado_por` INT UNSIGNED DEFAULT NULL,
  `creado_en` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `actualizado_en` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_avances_alumno_meta_periodo` (`alumno_id`, `meta_id`, `periodo`),
  KEY `idx_avances_periodo` (`periodo`),
  KEY `idx_avances_meta_periodo` (`meta_id`, `periodo`),
  CONSTRAINT `fk_avances_alumno` FOREIGN KEY (`alumno_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_avances_meta` FOREIGN KEY (`meta_id`) REFERENCES `metas` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_avances_registrador` FOREIGN KEY (`registrado_por`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `configuracion` (
  `clave` VARCHAR(60) NOT NULL,
  `valor` VARCHAR(400) NOT NULL,
  `actualizado_en` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`clave`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
