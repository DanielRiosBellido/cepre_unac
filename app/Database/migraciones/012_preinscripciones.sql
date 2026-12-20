-- ============================================================================
-- Migración 012: Preinscripciones públicas con comprobante privado, ventana
--                de matrícula por grupo y control de número de operación activo
-- Compatible con MariaDB 10.4 (XAMPP) y MariaDB 11.8 (Alwaysdata).
-- Idempotente, utf8mb4_unicode_ci, sin DEFINER, sin DROP ni TRUNCATE.
-- ============================================================================

SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;

-- 1. Agregar ventana opcional de matrícula pública en grupos_ciclo
SET @sql_col_ini_mat = IF(
    (SELECT COUNT(*)
     FROM INFORMATION_SCHEMA.COLUMNS
     WHERE TABLE_SCHEMA = DATABASE()
       AND TABLE_NAME = 'grupos_ciclo'
       AND COLUMN_NAME = 'fecha_inicio_matricula') = 0,
    'ALTER TABLE `grupos_ciclo` ADD COLUMN `fecha_inicio_matricula` DATE NULL AFTER `matricula_abierta`',
    'SELECT 1'
);
PREPARE stmt_col_ini_mat FROM @sql_col_ini_mat;
EXECUTE stmt_col_ini_mat;
DEALLOCATE PREPARE stmt_col_ini_mat;

SET @sql_col_fin_mat = IF(
    (SELECT COUNT(*)
     FROM INFORMATION_SCHEMA.COLUMNS
     WHERE TABLE_SCHEMA = DATABASE()
       AND TABLE_NAME = 'grupos_ciclo'
       AND COLUMN_NAME = 'fecha_fin_matricula') = 0,
    'ALTER TABLE `grupos_ciclo` ADD COLUMN `fecha_fin_matricula` DATE NULL AFTER `fecha_inicio_matricula`',
    'SELECT 1'
);
PREPARE stmt_col_fin_mat FROM @sql_col_fin_mat;
EXECUTE stmt_col_fin_mat;
DEALLOCATE PREPARE stmt_col_fin_mat;

-- 2. Crear tabla preinscripciones (con columna generada STORED para unicidad de operación activa)
CREATE TABLE IF NOT EXISTS `preinscripciones` (
    `id_preinscripcion` INT AUTO_INCREMENT PRIMARY KEY,
    `codigo_seguimiento` VARCHAR(24) NOT NULL,
    `id_ciclo` INT NOT NULL,
    `id_grupo` INT NULL,
    `id_sede` INT NOT NULL,
    `modalidad` ENUM('Presencial','Virtual') NOT NULL DEFAULT 'Presencial',
    `turno` ENUM('Mañana','Tarde') NOT NULL DEFAULT 'Mañana',
    `id_carrera_objetivo` INT NOT NULL,
    `id_carrera_segunda_opcion` INT NULL,
    `dni` VARCHAR(15) NOT NULL,
    `nombres` VARCHAR(120) NOT NULL,
    `apellidos` VARCHAR(120) NOT NULL,
    `correo` VARCHAR(190) NOT NULL,
    `telefono` VARCHAR(30) NULL,
    `numero_operacion` VARCHAR(60) NOT NULL,
    `numero_operacion_activo` VARCHAR(60) GENERATED ALWAYS AS (
        CASE WHEN `estado` IN ('pendiente','observada','aprobada') THEN `numero_operacion` ELSE NULL END
    ) STORED,
    `fecha_pago` DATE NOT NULL,
    `monto_pagado` DECIMAL(10,2) NOT NULL,
    `voucher_ruta` VARCHAR(255) NOT NULL,
    `voucher_nombre_original` VARCHAR(255) NULL,
    `voucher_mime` VARCHAR(100) NULL,
    `estado` ENUM('pendiente','observada','rechazada','aprobada') NOT NULL DEFAULT 'pendiente',
    `observacion_admin` TEXT NULL,
    `id_usuario_vinculado` INT NULL,
    `id_matricula_generada` INT NULL,
    `revisado_por` INT NULL,
    `revisado_en` DATETIME NULL,
    `creado_en` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY `uk_pre_codigo` (`codigo_seguimiento`),
    UNIQUE KEY `uk_pre_operacion_activa` (`numero_operacion_activo`),
    KEY `idx_pre_estado_ciclo` (`estado`, `id_ciclo`),
    KEY `idx_pre_dni` (`dni`),
    CONSTRAINT `fk_pre_ciclo`
        FOREIGN KEY (`id_ciclo`) REFERENCES `ciclos` (`id_ciclo`)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `fk_pre_grupo`
        FOREIGN KEY (`id_grupo`) REFERENCES `grupos_ciclo` (`id_grupo`)
        ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT `fk_pre_sede`
        FOREIGN KEY (`id_sede`) REFERENCES `sedes` (`id_sede`)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `fk_pre_carrera_1`
        FOREIGN KEY (`id_carrera_objetivo`) REFERENCES `carreras_referenciales` (`id_carrera`)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `fk_pre_carrera_2`
        FOREIGN KEY (`id_carrera_segunda_opcion`) REFERENCES `carreras_referenciales` (`id_carrera`)
        ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT `fk_pre_usuario`
        FOREIGN KEY (`id_usuario_vinculado`) REFERENCES `usuarios` (`id_usuario`)
        ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT `fk_pre_matricula`
        FOREIGN KEY (`id_matricula_generada`) REFERENCES `matriculas` (`id_matricula`)
        ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT `fk_pre_revisor`
        FOREIGN KEY (`revisado_por`) REFERENCES `usuarios` (`id_usuario`)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
