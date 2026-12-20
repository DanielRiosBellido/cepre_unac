-- ============================================================================
-- Migración 010: Control de matrícula abierta en grupos_ciclo y saneamiento
--                de semana_actual respecto a ciclos.duracion_semanas (Paso 3B)
-- Compatible con MariaDB 10.4 (XAMPP) y MariaDB 11.8 (Alwaysdata).
-- Idempotente, utf8mb4_unicode_ci, sin DEFINER, sin DROP ni TRUNCATE.
-- ============================================================================

SET NAMES utf8mb4;

-- 1. Agregar columna matricula_abierta TINYINT(1) NOT NULL DEFAULT 1 a grupos_ciclo
SET @sql_col_mat_abierta = IF(
    (SELECT COUNT(*)
     FROM INFORMATION_SCHEMA.COLUMNS
     WHERE TABLE_SCHEMA = DATABASE()
       AND TABLE_NAME = 'grupos_ciclo'
       AND COLUMN_NAME = 'matricula_abierta') = 0,
    'ALTER TABLE `grupos_ciclo` ADD COLUMN `matricula_abierta` TINYINT(1) NOT NULL DEFAULT 1 AFTER `activo`',
    'SELECT 1'
);
PREPARE stmt_mat_abierta FROM @sql_col_mat_abierta;
EXECUTE stmt_mat_abierta;
DEALLOCATE PREPARE stmt_mat_abierta;

-- 2. Ajustar cualquier fila existente donde semana_actual > duracion_semanas
UPDATE `grupos_ciclo` g
INNER JOIN `ciclos` c ON c.`id_ciclo` = g.`id_ciclo`
SET g.`semana_actual` = c.`duracion_semanas`
WHERE g.`semana_actual` > c.`duracion_semanas`
  AND c.`duracion_semanas` >= 1;
