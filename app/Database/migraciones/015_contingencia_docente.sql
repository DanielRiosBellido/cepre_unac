-- ============================================================================
-- Migración 015: Contingencia docente (estado operativo + trazabilidad de
--                suplencias y reasignaciones)
-- Compatible con MariaDB 10.4 (XAMPP) y MariaDB 11.8 (Alwaysdata).
-- Idempotente, utf8mb4_unicode_ci, sin DEFINER y sin sentencias destructivas.
-- ============================================================================

SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 1. Estado operativo del docente en `usuarios` (activo, licencia, inactivo)
-- ----------------------------------------------------------------------------
SET @sql = IF(
    (SELECT COUNT(*)
     FROM INFORMATION_SCHEMA.COLUMNS
     WHERE TABLE_SCHEMA = DATABASE()
       AND TABLE_NAME = 'usuarios'
       AND COLUMN_NAME = 'estado_operativo') = 0,
    'ALTER TABLE `usuarios` ADD COLUMN `estado_operativo` ENUM(\'activo\',\'licencia\',\'inactivo\') NOT NULL DEFAULT \'activo\' AFTER `estado`',
    'SELECT 1'
);
PREPARE st FROM @sql; EXECUTE st; DEALLOCATE PREPARE st;

-- Sincronizar docentes desactivados existentes con estado_operativo = 'inactivo'
UPDATE `usuarios`
SET `estado_operativo` = 'inactivo'
WHERE `id_rol` = 2
  AND `estado` = 0
  AND `estado_operativo` = 'activo';

-- Índice para consultas de docentes activos / en licencia / inactivos
SET @sql = IF(
    (SELECT COUNT(*)
     FROM INFORMATION_SCHEMA.STATISTICS
     WHERE TABLE_SCHEMA = DATABASE()
       AND TABLE_NAME = 'usuarios'
       AND INDEX_NAME = 'idx_usuarios_rol_operativo') = 0,
    'ALTER TABLE `usuarios` ADD KEY `idx_usuarios_rol_operativo` (`id_rol`, `estado_operativo`)',
    'SELECT 1'
);
PREPARE st FROM @sql; EXECUTE st; DEALLOCATE PREPARE st;

-- ----------------------------------------------------------------------------
-- 2. Tabla de trazabilidad `docente_reasignaciones`
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `docente_reasignaciones` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `id_ciclo` INT NOT NULL,
    `id_docente_origen` INT NOT NULL,
    `id_docente_destino` INT NOT NULL,
    `tipo` ENUM('suplencia','reasignacion') NOT NULL DEFAULT 'reasignacion',
    `motivo` VARCHAR(255) NOT NULL,
    `id_curso` INT NULL,
    `id_aula` INT NULL,
    `bloques_afectados` INT NOT NULL DEFAULT 0,
    `fecha_inicio` DATE NULL,
    `fecha_fin` DATE NULL,
    `creado_por` INT NOT NULL,
    `creado_en` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY `idx_doc_reasig_ciclo_fecha` (`id_ciclo`, `creado_en`),
    KEY `idx_doc_reasig_origen` (`id_docente_origen`),
    KEY `idx_doc_reasig_destino` (`id_docente_destino`),
    KEY `idx_doc_reasig_curso` (`id_curso`),
    KEY `idx_doc_reasig_aula` (`id_aula`),
    KEY `idx_doc_reasig_creador` (`creado_por`),
    CONSTRAINT `fk_doc_reasig_ciclo`
        FOREIGN KEY (`id_ciclo`) REFERENCES `ciclos` (`id_ciclo`)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_doc_reasig_origen`
        FOREIGN KEY (`id_docente_origen`) REFERENCES `usuarios` (`id_usuario`)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `fk_doc_reasig_destino`
        FOREIGN KEY (`id_docente_destino`) REFERENCES `usuarios` (`id_usuario`)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `fk_doc_reasig_curso`
        FOREIGN KEY (`id_curso`) REFERENCES `cursos` (`id_curso`)
        ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT `fk_doc_reasig_aula`
        FOREIGN KEY (`id_aula`) REFERENCES `aulas` (`id_aula`)
        ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT `fk_doc_reasig_creador`
        FOREIGN KEY (`creado_por`) REFERENCES `usuarios` (`id_usuario`)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
