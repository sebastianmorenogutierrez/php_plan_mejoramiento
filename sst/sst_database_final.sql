-- ============================================================
-- SISTEMA SST — Base de datos completa
-- Seguridad y Salud en el Trabajo
-- Versión: 1.0 | Motor: MariaDB 10.4+ / MySQL 8+
-- ============================================================

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET FOREIGN_KEY_CHECKS = 0;
START TRANSACTION;
SET NAMES utf8mb4;

-- ── BASE DE DATOS ────────────────────────────────────────────
CREATE DATABASE IF NOT EXISTS `sst_db`
  DEFAULT CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `sst_db`;

-- ── TABLA: roles ─────────────────────────────────────────────
CREATE TABLE `roles` (
  `id`     int(11)     NOT NULL AUTO_INCREMENT,
  `nombre` varchar(50) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `nombre` (`nombre`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `roles` (`id`, `nombre`) VALUES
(1, 'admin'),
(2, 'supervisor'),
(3, 'operario');

-- ── TABLA: permisos ──────────────────────────────────────────
CREATE TABLE `permisos` (
  `id`     int(11)      NOT NULL AUTO_INCREMENT,
  `nombre` varchar(100) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `nombre` (`nombre`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `permisos` (`id`, `nombre`) VALUES
(1, 'crear_incidente'),
(2, 'editar_incidente'),
(3, 'eliminar_incidente'),
(4, 'ver_reportes'),
(5, 'gestionar_usuarios'),
(6, 'ver_auditoria');

-- ── TABLA: rol_permiso ───────────────────────────────────────
CREATE TABLE `rol_permiso` (
  `rol_id`     int(11) NOT NULL,
  `permiso_id` int(11) NOT NULL,
  PRIMARY KEY (`rol_id`, `permiso_id`),
  KEY `permiso_id` (`permiso_id`),
  CONSTRAINT `rol_permiso_ibfk_1` FOREIGN KEY (`rol_id`)     REFERENCES `roles`   (`id`) ON DELETE CASCADE,
  CONSTRAINT `rol_permiso_ibfk_2` FOREIGN KEY (`permiso_id`) REFERENCES `permisos` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Admin: todos los permisos (1-6)
-- Supervisor: crear, editar, ver_reportes (1,2,4)
-- Operario: solo crear (1)
INSERT INTO `rol_permiso` (`rol_id`, `permiso_id`) VALUES
(1, 1),(1, 2),(1, 3),(1, 4),(1, 5),(1, 6),
(2, 1),(2, 2),(2, 4),
(3, 1);

-- ── TABLA: usuarios ──────────────────────────────────────────
CREATE TABLE `usuarios` (
  `id`            int(11)      NOT NULL AUTO_INCREMENT,
  `nombre`        varchar(100) NOT NULL,
  `email`         varchar(150) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `activo`        tinyint(1)   DEFAULT 1,
  `created_at`    timestamp    NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Contraseñas:
--   Administrador → Admin1234
--   Supervisor    → Super2024
--   Operario1     → Oper2024
INSERT INTO `usuarios` (`id`, `nombre`, `email`, `password_hash`, `activo`) VALUES
(1, 'Administrador', 'admin@sst.com',      '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 1),
(2, 'Supervisor',    'supervisor@sst.com', '$2y$10$TKh8H1.PfQx37YgCzwiKb.KjNyWgaHb9cbcoQgdIVFlYg7B470igS', 1),
(3, 'Operario1',     'operario@sst.com',   '$2y$10$TKh8H1.PfQx37YgCzwiKb.KjNyWgaHb9cbcoQgdIVFlYg7B470igS', 1);

-- ── TABLA: usuario_rol ───────────────────────────────────────
CREATE TABLE `usuario_rol` (
  `usuario_id` int(11) NOT NULL,
  `rol_id`     int(11) NOT NULL,
  PRIMARY KEY (`usuario_id`, `rol_id`),
  KEY `rol_id` (`rol_id`),
  CONSTRAINT `usuario_rol_ibfk_1` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE,
  CONSTRAINT `usuario_rol_ibfk_2` FOREIGN KEY (`rol_id`)     REFERENCES `roles`    (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `usuario_rol` (`usuario_id`, `rol_id`) VALUES
(1, 1),  -- Administrador → admin
(2, 2),  -- Supervisor    → supervisor
(3, 3);  -- Operario1     → operario

-- ── TABLA: estados ───────────────────────────────────────────
CREATE TABLE `estados` (
  `id`     int(11)     NOT NULL AUTO_INCREMENT,
  `nombre` varchar(50) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `nombre` (`nombre`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `estados` (`id`, `nombre`) VALUES
(1, 'Abierto'),
(2, 'En proceso'),
(3, 'Cerrado');

-- ── TABLA: incidentes ────────────────────────────────────────
CREATE TABLE `incidentes` (
  `id`             int(11)   NOT NULL AUTO_INCREMENT,
  `fecha`          date      NOT NULL,
  `descripcion`    text      NOT NULL,
  `estado_id`      int(11)   NOT NULL,
  `responsable_id` int(11)   NOT NULL,
  `reportado_por`  int(11)   NOT NULL,
  `created_at`     timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `estado_id`      (`estado_id`),
  KEY `responsable_id` (`responsable_id`),
  KEY `reportado_por`  (`reportado_por`),
  CONSTRAINT `incidentes_ibfk_1` FOREIGN KEY (`estado_id`)      REFERENCES `estados`  (`id`),
  CONSTRAINT `incidentes_ibfk_2` FOREIGN KEY (`responsable_id`) REFERENCES `usuarios` (`id`),
  CONSTRAINT `incidentes_ibfk_3` FOREIGN KEY (`reportado_por`)  REFERENCES `usuarios` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── TABLA: acciones ──────────────────────────────────────────
CREATE TABLE `acciones` (
  `id`           int(11)   NOT NULL AUTO_INCREMENT,
  `incidente_id` int(11)   NOT NULL,
  `descripcion`  text      NOT NULL,
  `realizada_por` int(11)  NOT NULL,
  `fecha`        timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `incidente_id`  (`incidente_id`),
  KEY `realizada_por` (`realizada_por`),
  CONSTRAINT `acciones_ibfk_1` FOREIGN KEY (`incidente_id`)  REFERENCES `incidentes` (`id`) ON DELETE CASCADE,
  CONSTRAINT `acciones_ibfk_2` FOREIGN KEY (`realizada_por`) REFERENCES `usuarios`   (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── TABLA: testigos ──────────────────────────────────────────
CREATE TABLE `testigos` (
  `id`           int(11)      NOT NULL AUTO_INCREMENT,
  `incidente_id` int(11)      NOT NULL,
  `nombre`       varchar(100) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `incidente_id` (`incidente_id`),
  CONSTRAINT `testigos_ibfk_1` FOREIGN KEY (`incidente_id`) REFERENCES `incidentes` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── TABLA: evidencias ────────────────────────────────────────
CREATE TABLE `evidencias` (
  `id`              int(11)      NOT NULL AUTO_INCREMENT,
  `incidente_id`    int(11)      NOT NULL,
  `nombre_original` varchar(255) NOT NULL,
  `ruta`            varchar(500) NOT NULL,
  `tipo_mime`       varchar(100) NOT NULL,
  `subido_por`      int(11)      NOT NULL,
  `created_at`      timestamp    NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `incidente_id` (`incidente_id`),
  KEY `subido_por`   (`subido_por`),
  CONSTRAINT `evidencias_ibfk_1` FOREIGN KEY (`incidente_id`) REFERENCES `incidentes` (`id`) ON DELETE CASCADE,
  CONSTRAINT `evidencias_ibfk_2` FOREIGN KEY (`subido_por`)   REFERENCES `usuarios`   (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── TABLA: reportes ──────────────────────────────────────────
CREATE TABLE `reportes` (
  `id`          int(11)   NOT NULL AUTO_INCREMENT,
  `usuario_id`  int(11)   DEFAULT NULL,
  `filtros`     longtext  CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL
                CHECK (json_valid(`filtros`)),
  `generado_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `usuario_id` (`usuario_id`),
  CONSTRAINT `reportes_ibfk_1` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── TABLA: auditoria ─────────────────────────────────────────
CREATE TABLE `auditoria` (
  `id`             int(11)      NOT NULL AUTO_INCREMENT,
  `usuario_id`     int(11)      DEFAULT NULL,
  `accion`         varchar(100) NOT NULL,
  `tabla_afectada` varchar(50)  DEFAULT NULL,
  `registro_id`    int(11)      DEFAULT NULL,
  `detalle`        text         DEFAULT NULL,
  `ip`             varchar(45)  DEFAULT NULL,
  `created_at`     timestamp    NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `usuario_id` (`usuario_id`),
  CONSTRAINT `auditoria_ibfk_1` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── FIN ──────────────────────────────────────────────────────
SET FOREIGN_KEY_CHECKS = 1;
COMMIT;
