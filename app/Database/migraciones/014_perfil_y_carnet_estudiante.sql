-- ============================================================================
-- Migración 014: Perfil ampliado del estudiante, verificación de foto/carné
--                y verificación OTP para cambio de correo
-- Compatible con MariaDB 10.4 (XAMPP) y MariaDB 11.8 (Alwaysdata).
-- Idempotente, utf8mb4_unicode_ci, sin DEFINER y sin sentencias destructivas.
-- ============================================================================

SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 1. Ampliar usuarios.email y usuarios.telefono si tienen longitud menor
-- ----------------------------------------------------------------------------
SET @sql = IF(
    (SELECT COALESCE(CHARACTER_MAXIMUM_LENGTH, 0)
     FROM INFORMATION_SCHEMA.COLUMNS
     WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'usuarios' AND COLUMN_NAME = 'email') < 190,
    'ALTER TABLE `usuarios` MODIFY COLUMN `email` VARCHAR(190) NULL',
    'SELECT 1'
);
PREPARE st FROM @sql; EXECUTE st; DEALLOCATE PREPARE st;

SET @sql = IF(
    (SELECT COALESCE(CHARACTER_MAXIMUM_LENGTH, 0)
     FROM INFORMATION_SCHEMA.COLUMNS
     WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'usuarios' AND COLUMN_NAME = 'telefono') < 30,
    'ALTER TABLE `usuarios` MODIFY COLUMN `telefono` VARCHAR(30) NULL',
    'SELECT 1'
);
PREPARE st FROM @sql; EXECUTE st; DEALLOCATE PREPARE st;

-- ----------------------------------------------------------------------------
-- 2. Agregar columnas de perfil ampliado del estudiante en `usuarios`
-- ----------------------------------------------------------------------------
SET @sql = IF((SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'usuarios' AND COLUMN_NAME = 'tipo_documento') = 0,
    'ALTER TABLE `usuarios` ADD COLUMN `tipo_documento` ENUM(\'DNI\',\'CE\',\'PASAPORTE\') NOT NULL DEFAULT \'DNI\' AFTER `id_usuario`', 'SELECT 1');
PREPARE st FROM @sql; EXECUTE st; DEALLOCATE PREPARE st;

SET @sql = IF((SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'usuarios' AND COLUMN_NAME = 'sexo') = 0,
    'ALTER TABLE `usuarios` ADD COLUMN `sexo` ENUM(\'M\',\'F\') NULL AFTER `apellidos`', 'SELECT 1');
PREPARE st FROM @sql; EXECUTE st; DEALLOCATE PREPARE st;

SET @sql = IF((SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'usuarios' AND COLUMN_NAME = 'fecha_nacimiento') = 0,
    'ALTER TABLE `usuarios` ADD COLUMN `fecha_nacimiento` DATE NULL AFTER `sexo`', 'SELECT 1');
PREPARE st FROM @sql; EXECUTE st; DEALLOCATE PREPARE st;

SET @sql = IF((SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'usuarios' AND COLUMN_NAME = 'nacionalidad') = 0,
    'ALTER TABLE `usuarios` ADD COLUMN `nacionalidad` VARCHAR(60) NOT NULL DEFAULT \'Peruana\' AFTER `fecha_nacimiento`', 'SELECT 1');
PREPARE st FROM @sql; EXECUTE st; DEALLOCATE PREPARE st;

SET @sql = IF((SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'usuarios' AND COLUMN_NAME = 'lugar_nacimiento') = 0,
    'ALTER TABLE `usuarios` ADD COLUMN `lugar_nacimiento` VARCHAR(120) NULL AFTER `nacionalidad`', 'SELECT 1');
PREPARE st FROM @sql; EXECUTE st; DEALLOCATE PREPARE st;

SET @sql = IF((SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'usuarios' AND COLUMN_NAME = 'domicilio') = 0,
    'ALTER TABLE `usuarios` ADD COLUMN `domicilio` VARCHAR(255) NULL AFTER `telefono`', 'SELECT 1');
PREPARE st FROM @sql; EXECUTE st; DEALLOCATE PREPARE st;

SET @sql = IF((SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'usuarios' AND COLUMN_NAME = 'colegio_procedencia') = 0,
    'ALTER TABLE `usuarios` ADD COLUMN `colegio_procedencia` VARCHAR(160) NULL AFTER `domicilio`', 'SELECT 1');
PREPARE st FROM @sql; EXECUTE st; DEALLOCATE PREPARE st;

SET @sql = IF((SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'usuarios' AND COLUMN_NAME = 'tipo_colegio') = 0,
    'ALTER TABLE `usuarios` ADD COLUMN `tipo_colegio` ENUM(\'Nacional\',\'Particular\') NULL AFTER `colegio_procedencia`', 'SELECT 1');
PREPARE st FROM @sql; EXECUTE st; DEALLOCATE PREPARE st;

SET @sql = IF((SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'usuarios' AND COLUMN_NAME = 'anio_egreso') = 0,
    'ALTER TABLE `usuarios` ADD COLUMN `anio_egreso` SMALLINT UNSIGNED NULL AFTER `tipo_colegio`', 'SELECT 1');
PREPARE st FROM @sql; EXECUTE st; DEALLOCATE PREPARE st;

SET @sql = IF((SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'usuarios' AND COLUMN_NAME = 'veces_preparacion') = 0,
    'ALTER TABLE `usuarios` ADD COLUMN `veces_preparacion` VARCHAR(40) NULL AFTER `anio_egreso`', 'SELECT 1');
PREPARE st FROM @sql; EXECUTE st; DEALLOCATE PREPARE st;

SET @sql = IF((SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'usuarios' AND COLUMN_NAME = 'apoderado_dni') = 0,
    'ALTER TABLE `usuarios` ADD COLUMN `apoderado_dni` VARCHAR(15) NULL AFTER `veces_preparacion`', 'SELECT 1');
PREPARE st FROM @sql; EXECUTE st; DEALLOCATE PREPARE st;

SET @sql = IF((SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'usuarios' AND COLUMN_NAME = 'apoderado_apellidos') = 0,
    'ALTER TABLE `usuarios` ADD COLUMN `apoderado_apellidos` VARCHAR(120) NULL AFTER `apoderado_dni`', 'SELECT 1');
PREPARE st FROM @sql; EXECUTE st; DEALLOCATE PREPARE st;

SET @sql = IF((SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'usuarios' AND COLUMN_NAME = 'apoderado_nombres') = 0,
    'ALTER TABLE `usuarios` ADD COLUMN `apoderado_nombres` VARCHAR(120) NULL AFTER `apoderado_apellidos`', 'SELECT 1');
PREPARE st FROM @sql; EXECUTE st; DEALLOCATE PREPARE st;

SET @sql = IF((SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'usuarios' AND COLUMN_NAME = 'apoderado_telefono') = 0,
    'ALTER TABLE `usuarios` ADD COLUMN `apoderado_telefono` VARCHAR(30) NULL AFTER `apoderado_nombres`', 'SELECT 1');
PREPARE st FROM @sql; EXECUTE st; DEALLOCATE PREPARE st;

SET @sql = IF((SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'usuarios' AND COLUMN_NAME = 'apoderado_correo') = 0,
    'ALTER TABLE `usuarios` ADD COLUMN `apoderado_correo` VARCHAR(190) NULL AFTER `apoderado_telefono`', 'SELECT 1');
PREPARE st FROM @sql; EXECUTE st; DEALLOCATE PREPARE st;

SET @sql = IF((SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'usuarios' AND COLUMN_NAME = 'tiene_discapacidad') = 0,
    'ALTER TABLE `usuarios` ADD COLUMN `tiene_discapacidad` TINYINT(1) NOT NULL DEFAULT 0 AFTER `apoderado_correo`', 'SELECT 1');
PREPARE st FROM @sql; EXECUTE st; DEALLOCATE PREPARE st;

SET @sql = IF((SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'usuarios' AND COLUMN_NAME = 'carnet_conadis_numero') = 0,
    'ALTER TABLE `usuarios` ADD COLUMN `carnet_conadis_numero` VARCHAR(40) NULL AFTER `tiene_discapacidad`', 'SELECT 1');
PREPARE st FROM @sql; EXECUTE st; DEALLOCATE PREPARE st;

SET @sql = IF((SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'usuarios' AND COLUMN_NAME = 'conadis_path') = 0,
    'ALTER TABLE `usuarios` ADD COLUMN `conadis_path` VARCHAR(255) NULL AFTER `carnet_conadis_numero`', 'SELECT 1');
PREPARE st FROM @sql; EXECUTE st; DEALLOCATE PREPARE st;

SET @sql = IF((SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'usuarios' AND COLUMN_NAME = 'foto_path') = 0,
    'ALTER TABLE `usuarios` ADD COLUMN `foto_path` VARCHAR(255) NULL AFTER `conadis_path`', 'SELECT 1');
PREPARE st FROM @sql; EXECUTE st; DEALLOCATE PREPARE st;

SET @sql = IF((SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'usuarios' AND COLUMN_NAME = 'foto_verificada') = 0,
    'ALTER TABLE `usuarios` ADD COLUMN `foto_verificada` TINYINT(1) NOT NULL DEFAULT 0 AFTER `foto_path`', 'SELECT 1');
PREPARE st FROM @sql; EXECUTE st; DEALLOCATE PREPARE st;

SET @sql = IF((SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'usuarios' AND COLUMN_NAME = 'foto_verificada_por') = 0,
    'ALTER TABLE `usuarios` ADD COLUMN `foto_verificada_por` INT NULL AFTER `foto_verificada`', 'SELECT 1');
PREPARE st FROM @sql; EXECUTE st; DEALLOCATE PREPARE st;

SET @sql = IF((SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'usuarios' AND COLUMN_NAME = 'foto_verificada_en') = 0,
    'ALTER TABLE `usuarios` ADD COLUMN `foto_verificada_en` DATETIME NULL AFTER `foto_verificada_por`', 'SELECT 1');
PREPARE st FROM @sql; EXECUTE st; DEALLOCATE PREPARE st;

-- Índices y FK coherentes en usuarios
SET @sql = IF(
    (SELECT COUNT(*) FROM INFORMATION_SCHEMA.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'usuarios' AND INDEX_NAME = 'idx_usuarios_email') = 0,
    'ALTER TABLE `usuarios` ADD KEY `idx_usuarios_email` (`email`)',
    'SELECT 1'
);
PREPARE st FROM @sql; EXECUTE st; DEALLOCATE PREPARE st;

SET @sql = IF(
    (SELECT COUNT(*) FROM INFORMATION_SCHEMA.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'usuarios' AND INDEX_NAME = 'idx_usuarios_foto_verificada') = 0,
    'ALTER TABLE `usuarios` ADD KEY `idx_usuarios_foto_verificada` (`id_rol`, `foto_verificada`)',
    'SELECT 1'
);
PREPARE st FROM @sql; EXECUTE st; DEALLOCATE PREPARE st;

SET @sql = IF(
    (SELECT COUNT(*) FROM INFORMATION_SCHEMA.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'usuarios' AND INDEX_NAME = 'idx_usuarios_foto_verificador') = 0,
    'ALTER TABLE `usuarios` ADD KEY `idx_usuarios_foto_verificador` (`foto_verificada_por`)',
    'SELECT 1'
);
PREPARE st FROM @sql; EXECUTE st; DEALLOCATE PREPARE st;

SET @sql = IF(
    (SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'usuarios' AND CONSTRAINT_NAME = 'fk_usuarios_foto_verificador') = 0,
    'ALTER TABLE `usuarios` ADD CONSTRAINT `fk_usuarios_foto_verificador` FOREIGN KEY (`foto_verificada_por`) REFERENCES `usuarios` (`id_usuario`) ON DELETE SET NULL ON UPDATE CASCADE',
    'SELECT 1'
);
PREPARE st FROM @sql; EXECUTE st; DEALLOCATE PREPARE st;

-- ----------------------------------------------------------------------------
-- 3. Backfill seguro desde preinscripciones aprobadas (sin sobrescribir datos)
-- ----------------------------------------------------------------------------
UPDATE `usuarios` u
INNER JOIN (
    SELECT p1.*
    FROM `preinscripciones` p1
    INNER JOIN (
        SELECT `id_usuario_vinculado`, MAX(`id_preinscripcion`) AS max_id
        FROM `preinscripciones`
        WHERE `estado` = 'aprobada' AND `id_usuario_vinculado` IS NOT NULL
        GROUP BY `id_usuario_vinculado`
    ) ult ON ult.max_id = p1.id_preinscripcion
) p ON p.id_usuario_vinculado = u.id_usuario
SET
    u.tipo_documento        = CASE WHEN p.tipo_documento IS NOT NULL AND p.tipo_documento <> '' THEN p.tipo_documento ELSE u.tipo_documento END,
    u.sexo                  = COALESCE(u.sexo, p.sexo),
    u.fecha_nacimiento      = COALESCE(u.fecha_nacimiento, p.fecha_nacimiento),
    u.nacionalidad          = COALESCE(NULLIF(TRIM(u.nacionalidad), ''), NULLIF(TRIM(p.nacionalidad), ''), 'Peruana'),
    u.telefono              = COALESCE(NULLIF(TRIM(u.telefono), ''), NULLIF(TRIM(p.telefono), '')),
    u.domicilio             = COALESCE(NULLIF(TRIM(u.domicilio), ''), NULLIF(TRIM(p.direccion_actual), '')),
    u.colegio_procedencia   = COALESCE(NULLIF(TRIM(u.colegio_procedencia), ''), NULLIF(TRIM(p.ie_procedencia), '')),
    u.tipo_colegio          = COALESCE(u.tipo_colegio, p.ie_tipo),
    u.anio_egreso           = COALESCE(u.anio_egreso, p.anio_egreso),
    u.veces_preparacion     = COALESCE(NULLIF(TRIM(u.veces_preparacion), ''), NULLIF(TRIM(p.veces_preparacion), '')),
    u.apoderado_dni         = COALESCE(NULLIF(TRIM(u.apoderado_dni), ''), NULLIF(TRIM(p.apoderado_dni), '')),
    u.apoderado_apellidos   = COALESCE(NULLIF(TRIM(u.apoderado_apellidos), ''), NULLIF(TRIM(p.apoderado_apellidos), '')),
    u.apoderado_nombres     = COALESCE(NULLIF(TRIM(u.apoderado_nombres), ''), NULLIF(TRIM(p.apoderado_nombres), '')),
    u.apoderado_telefono    = COALESCE(NULLIF(TRIM(u.apoderado_telefono), ''), NULLIF(TRIM(p.apoderado_telefono), '')),
    u.apoderado_correo      = COALESCE(NULLIF(TRIM(u.apoderado_correo), ''), NULLIF(TRIM(p.apoderado_correo), '')),
    u.tiene_discapacidad    = CASE WHEN u.tiene_discapacidad = 1 THEN 1 ELSE COALESCE(p.tiene_discapacidad, 0) END,
    u.carnet_conadis_numero = COALESCE(NULLIF(TRIM(u.carnet_conadis_numero), ''), NULLIF(TRIM(p.numero_conadis), '')),
    u.conadis_path          = COALESCE(NULLIF(TRIM(u.conadis_path), ''), NULLIF(TRIM(p.conadis_ruta), '')),
    u.foto_path             = COALESCE(NULLIF(TRIM(u.foto_path), ''), NULLIF(TRIM(p.foto_ruta), ''));

-- ----------------------------------------------------------------------------
-- 4. Crear tabla cambio_correo_codigos (verificación OTP de 6 dígitos)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `cambio_correo_codigos` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `id_usuario` INT NOT NULL,
    `correo_anterior` VARCHAR(190) NULL,
    `nuevo_correo` VARCHAR(190) NOT NULL,
    `codigo_hash` VARCHAR(255) NOT NULL,
    `expira_en` DATETIME NOT NULL,
    `intentos` TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `usado_en` DATETIME NULL,
    `creado_en` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY `idx_cambio_correo_usuario` (`id_usuario`, `creado_en`),
    KEY `idx_cambio_correo_expira` (`expira_en`),
    CONSTRAINT `fk_cambio_correo_usuario`
        FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id_usuario`)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
