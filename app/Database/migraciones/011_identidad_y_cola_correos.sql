-- ============================================================================
-- Migración 011: Identidad permanente (codigo_usuario), cambio obligatorio de
--                contraseña, recuperación (password_resets) y cola persistente
--                de correos (cola_correos) — Paso 4
-- Compatible con MariaDB 10.4 (XAMPP) y MariaDB 11.8 (Alwaysdata).
-- Idempotente, utf8mb4_unicode_ci, sin DEFINER, sin DROP ni TRUNCATE.
-- ============================================================================

SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;

-- 1. Agregar usuarios.codigo_usuario VARCHAR(24) NULL
SET @sql_col_codigo = IF(
    (SELECT COUNT(*)
     FROM INFORMATION_SCHEMA.COLUMNS
     WHERE TABLE_SCHEMA = DATABASE()
       AND TABLE_NAME = 'usuarios'
       AND COLUMN_NAME = 'codigo_usuario') = 0,
    'ALTER TABLE `usuarios` ADD COLUMN `codigo_usuario` VARCHAR(24) NULL AFTER `dni`',
    'SELECT 1'
);
PREPARE stmt_col_codigo FROM @sql_col_codigo;
EXECUTE stmt_col_codigo;
DEALLOCATE PREPARE stmt_col_codigo;

-- 2. Agregar UNIQUE KEY uk_usuarios_codigo sobre usuarios(codigo_usuario)
SET @sql_idx_codigo = IF(
    (SELECT COUNT(*)
     FROM INFORMATION_SCHEMA.STATISTICS
     WHERE TABLE_SCHEMA = DATABASE()
       AND TABLE_NAME = 'usuarios'
       AND INDEX_NAME = 'uk_usuarios_codigo') = 0,
    'ALTER TABLE `usuarios` ADD UNIQUE KEY `uk_usuarios_codigo` (`codigo_usuario`)',
    'SELECT 1'
);
PREPARE stmt_idx_codigo FROM @sql_idx_codigo;
EXECUTE stmt_idx_codigo;
DEALLOCATE PREPARE stmt_idx_codigo;

-- 3. Agregar usuarios.debe_cambiar_password TINYINT(1) NOT NULL DEFAULT 0
SET @sql_col_cambio = IF(
    (SELECT COUNT(*)
     FROM INFORMATION_SCHEMA.COLUMNS
     WHERE TABLE_SCHEMA = DATABASE()
       AND TABLE_NAME = 'usuarios'
       AND COLUMN_NAME = 'debe_cambiar_password') = 0,
    'ALTER TABLE `usuarios` ADD COLUMN `debe_cambiar_password` TINYINT(1) NOT NULL DEFAULT 0 AFTER `password_hash`',
    'SELECT 1'
);
PREPARE stmt_col_cambio FROM @sql_col_cambio;
EXECUTE stmt_col_cambio;
DEALLOCATE PREPARE stmt_col_cambio;

-- 4. Backfill determinístico de codigo_usuario donde sea NULL
-- 4a. Administradores (id_rol = 1): A + correlativo 4 dígitos (ej. A0001)
UPDATE `usuarios` u
INNER JOIN (
    SELECT
        t.`id_usuario`,
        CONCAT(
            'A',
            LPAD(
                COALESCE(mx.`max_corr`, 0) + ROW_NUMBER() OVER (ORDER BY t.`id_usuario` ASC),
                4,
                '0'
            )
        ) AS `nuevo_codigo`
    FROM `usuarios` t
    CROSS JOIN (
        SELECT MAX(CAST(SUBSTRING(`codigo_usuario`, 2) AS UNSIGNED)) AS `max_corr`
        FROM `usuarios`
        WHERE `codigo_usuario` REGEXP '^A[0-9]{4,}$'
    ) mx
    WHERE t.`id_rol` = 1
      AND t.`codigo_usuario` IS NULL
) gen ON gen.`id_usuario` = u.`id_usuario`
SET u.`codigo_usuario` = gen.`nuevo_codigo`
WHERE u.`codigo_usuario` IS NULL;

-- 4b. Docentes (id_rol = 2): D + 2 últimos dígitos del año + correlativo 3 dígitos (ej. D26001)
UPDATE `usuarios` u
INNER JOIN (
    SELECT
        base.`id_usuario`,
        CONCAT(
            base.`prefijo`,
            LPAD(
                COALESCE(mx.`max_corr`, 0) + ROW_NUMBER() OVER (PARTITION BY base.`prefijo` ORDER BY base.`id_usuario` ASC),
                3,
                '0'
            )
        ) AS `nuevo_codigo`
    FROM (
        SELECT
            t.`id_usuario`,
            CONCAT('D', RIGHT(CAST(YEAR(COALESCE(t.`created_at`, NOW())) AS CHAR), 2)) AS `prefijo`
        FROM `usuarios` t
        WHERE t.`id_rol` = 2
          AND t.`codigo_usuario` IS NULL
    ) base
    LEFT JOIN (
        SELECT
            LEFT(`codigo_usuario`, 3) AS `prefijo`,
            MAX(CAST(SUBSTRING(`codigo_usuario`, 4) AS UNSIGNED)) AS `max_corr`
        FROM `usuarios`
        WHERE `codigo_usuario` REGEXP '^D[0-9]{5,}$'
        GROUP BY LEFT(`codigo_usuario`, 3)
    ) mx ON mx.`prefijo` COLLATE utf8mb4_unicode_ci = base.`prefijo` COLLATE utf8mb4_unicode_ci
) gen ON gen.`id_usuario` = u.`id_usuario`
SET u.`codigo_usuario` = gen.`nuevo_codigo`
WHERE u.`codigo_usuario` IS NULL;

-- 4c. Estudiantes (id_rol = 3): AA + periodo (1/2) + grupo (1/2/3 Regular, 0 otros) + correlativo 4 dígitos
UPDATE `usuarios` u
INNER JOIN (
    SELECT
        base.`id_usuario`,
        CONCAT(
            base.`prefijo`,
            LPAD(
                COALESCE(mx.`max_corr`, 0) + ROW_NUMBER() OVER (PARTITION BY base.`prefijo` ORDER BY base.`id_usuario` ASC),
                4,
                '0'
            )
        ) AS `nuevo_codigo`
    FROM (
        SELECT
            t.`id_usuario`,
            CONCAT(
                RIGHT(CAST(YEAR(COALESCE(c.`fecha_inicio`, m.`fecha_matricula`, t.`created_at`, NOW())) AS CHAR), 2),
                CASE
                    WHEN UPPER(COALESCE(c.`nombre`, '')) LIKE '%-II%' THEN '2'
                    WHEN UPPER(COALESCE(c.`nombre`, '')) LIKE '%-I%'  THEN '1'
                    ELSE '1'
                END,
                CASE
                    WHEN c.`tipo` IS NULL OR c.`tipo` <> 'Regular' THEN '0'
                    WHEN UPPER(COALESCE(g.`nombre`, '')) LIKE '%III%' OR COALESCE(g.`nombre`, '') LIKE '%3%' THEN '3'
                    WHEN UPPER(COALESCE(g.`nombre`, '')) LIKE '%II%'  OR COALESCE(g.`nombre`, '') LIKE '%2%' THEN '2'
                    ELSE '1'
                END
            ) AS `prefijo`
        FROM `usuarios` t
        LEFT JOIN (
            SELECT `id_estudiante`, MIN(`id_matricula`) AS `primera_matricula`
            FROM `matriculas`
            GROUP BY `id_estudiante`
        ) pm ON pm.`id_estudiante` = t.`id_usuario`
        LEFT JOIN `matriculas` m ON m.`id_matricula` = pm.`primera_matricula`
        LEFT JOIN `aulas` au ON au.`id_aula` = m.`id_aula`
        LEFT JOIN `ciclos` c ON c.`id_ciclo` = au.`id_ciclo`
        LEFT JOIN `grupos_ciclo` g ON g.`id_grupo` = au.`id_grupo`
        WHERE t.`id_rol` = 3
          AND t.`codigo_usuario` IS NULL
    ) base
    LEFT JOIN (
        SELECT
            LEFT(`codigo_usuario`, 4) AS `prefijo`,
            MAX(CAST(SUBSTRING(`codigo_usuario`, 5) AS UNSIGNED)) AS `max_corr`
        FROM `usuarios`
        WHERE `codigo_usuario` REGEXP '^[0-9]{8,}$'
        GROUP BY LEFT(`codigo_usuario`, 4)
    ) mx ON mx.`prefijo` COLLATE utf8mb4_unicode_ci = base.`prefijo` COLLATE utf8mb4_unicode_ci
) gen ON gen.`id_usuario` = u.`id_usuario`
SET u.`codigo_usuario` = gen.`nuevo_codigo`
WHERE u.`codigo_usuario` IS NULL;

-- 5. Tabla password_resets (recuperación de contraseña por token SHA-256 de un solo uso)
CREATE TABLE IF NOT EXISTS `password_resets` (
    `id_reset` INT AUTO_INCREMENT PRIMARY KEY,
    `id_usuario` INT NOT NULL,
    `token_hash` CHAR(64) NOT NULL,
    `expira_en` DATETIME NOT NULL,
    `usado_en` DATETIME NULL,
    `creado_en` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY `uk_password_resets_token` (`token_hash`),
    KEY `idx_password_resets_usuario` (`id_usuario`, `usado_en`, `expira_en`),
    CONSTRAINT `fk_password_resets_usuario`
        FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id_usuario`)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. Tabla cola_correos (cola persistente con reintentos progresivos y worker CLI)
CREATE TABLE IF NOT EXISTS `cola_correos` (
    `id_correo` INT AUTO_INCREMENT PRIMARY KEY,
    `destinatario` VARCHAR(190) NOT NULL,
    `nombre_destinatario` VARCHAR(190) NULL,
    `asunto` VARCHAR(255) NOT NULL,
    `cuerpo_html` MEDIUMTEXT NOT NULL,
    `cuerpo_texto` TEXT NULL,
    `tipo` VARCHAR(50) NOT NULL DEFAULT 'general',
    `estado` ENUM('pendiente','enviando','enviado','fallido') NOT NULL DEFAULT 'pendiente',
    `intentos` TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `max_intentos` TINYINT UNSIGNED NOT NULL DEFAULT 5,
    `proximo_intento_en` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `enviado_en` DATETIME NULL,
    `ultimo_error` TEXT NULL,
    `creado_en` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY `idx_cola_despacho` (`estado`, `proximo_intento_en`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
