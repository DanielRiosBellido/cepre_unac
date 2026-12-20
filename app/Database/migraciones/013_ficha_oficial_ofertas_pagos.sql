-- ============================================================================
-- Migración 013: Ficha oficial ampliada, ofertas de matrícula cerradas por
--                ciclo/sede/grupo, cuotas configurables y catálogos CEPRE
-- Compatible con MariaDB 10.4 (XAMPP) y MariaDB 11.8 (Alwaysdata).
-- Idempotente, utf8mb4_unicode_ci, sin DEFINER y sin sentencias destructivas.
-- ============================================================================

SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 1. Asegurar columna activo en sedes y activo_cepre en carreras_referenciales
--    (conservando intactas las 19 escuelas para el Simulador e históricos)
-- ----------------------------------------------------------------------------
SET @sql_sedes_activo = IF(
    (SELECT COUNT(*)
     FROM INFORMATION_SCHEMA.COLUMNS
     WHERE TABLE_SCHEMA = DATABASE()
       AND TABLE_NAME = 'sedes'
       AND COLUMN_NAME = 'activo') = 0,
    'ALTER TABLE `sedes` ADD COLUMN `activo` TINYINT(1) NOT NULL DEFAULT 1',
    'SELECT 1'
);
PREPARE stmt_sedes_activo FROM @sql_sedes_activo;
EXECUTE stmt_sedes_activo;
DEALLOCATE PREPARE stmt_sedes_activo;

SET @sql_carreras_activo_cepre = IF(
    (SELECT COUNT(*)
     FROM INFORMATION_SCHEMA.COLUMNS
     WHERE TABLE_SCHEMA = DATABASE()
       AND TABLE_NAME = 'carreras_referenciales'
       AND COLUMN_NAME = 'activo_cepre') = 0,
    'ALTER TABLE `carreras_referenciales` ADD COLUMN `activo_cepre` TINYINT(1) NOT NULL DEFAULT 1',
    'SELECT 1'
);
PREPARE stmt_carreras_activo_cepre FROM @sql_carreras_activo_cepre;
EXECUTE stmt_carreras_activo_cepre;
DEALLOCATE PREPARE stmt_carreras_activo_cepre;

-- Ampliar usuarios.dni a VARCHAR(15) para permitir aprobación de CE/Pasaporte sin truncar
SET @sql_usr_dni = IF(
    (SELECT COALESCE(CHARACTER_MAXIMUM_LENGTH, 0)
     FROM INFORMATION_SCHEMA.COLUMNS
     WHERE TABLE_SCHEMA = DATABASE()
       AND TABLE_NAME = 'usuarios'
       AND COLUMN_NAME = 'dni') < 15,
    'ALTER TABLE `usuarios` MODIFY COLUMN `dni` VARCHAR(15) NOT NULL',
    'SELECT 1'
);
PREPARE stmt_usr_dni FROM @sql_usr_dni;
EXECUTE stmt_usr_dni;
DEALLOCATE PREPARE stmt_usr_dni;

-- ----------------------------------------------------------------------------
-- 2. Crear tabla oferta_matricula y realizar backfill inicial seguro
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `oferta_matricula` (
    `id_oferta` INT AUTO_INCREMENT PRIMARY KEY,
    `id_ciclo` INT NOT NULL,
    `id_grupo` INT NOT NULL,
    `id_sede` INT NOT NULL,
    `modalidad` ENUM('Presencial','Virtual') NOT NULL DEFAULT 'Presencial',
    `turno` ENUM('Mañana','Tarde') NOT NULL DEFAULT 'Mañana',
    `horario_texto` VARCHAR(60) NOT NULL DEFAULT '08:00 a 14:20',
    `cuota_1` DECIMAL(10,2) NOT NULL DEFAULT 700.00,
    `fecha_venc_1` DATE NULL,
    `cuota_2` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `fecha_venc_2` DATE NULL,
    `activo` TINYINT(1) NOT NULL DEFAULT 1,
    `creado_en` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY `uk_oferta_unica` (`id_ciclo`, `id_grupo`, `id_sede`, `modalidad`, `turno`),
    KEY `idx_oferta_activo_filtro` (`activo`, `id_ciclo`, `id_sede`, `id_grupo`),
    KEY `fk_oferta_grupo` (`id_grupo`),
    KEY `fk_oferta_sede` (`id_sede`),
    CONSTRAINT `fk_oferta_ciclo`
        FOREIGN KEY (`id_ciclo`) REFERENCES `ciclos` (`id_ciclo`)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `fk_oferta_grupo`
        FOREIGN KEY (`id_grupo`) REFERENCES `grupos_ciclo` (`id_grupo`)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `fk_oferta_sede`
        FOREIGN KEY (`id_sede`) REFERENCES `sedes` (`id_sede`)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Backfill 2A: Derivar ofertas desde combinaciones reales de aulas en ciclos/grupos activos
INSERT IGNORE INTO `oferta_matricula` (
    `id_ciclo`, `id_grupo`, `id_sede`, `modalidad`, `turno`,
    `horario_texto`, `cuota_1`, `fecha_venc_1`, `cuota_2`, `fecha_venc_2`, `activo`
)
SELECT DISTINCT
    a.id_ciclo,
    a.id_grupo,
    a.id_sede,
    a.modalidad,
    a.turno,
    CASE
        WHEN a.turno = 'Tarde' THEN '15:00 a 20:00'
        ELSE '08:00 a 14:20'
    END AS horario_texto,
    CASE
        WHEN c.tipo IN ('Reforzamiento', 'Intensivo') THEN 400.00
        ELSE 700.00
    END AS cuota_1,
    NULL AS fecha_venc_1,
    CASE
        WHEN c.tipo IN ('Reforzamiento', 'Intensivo') THEN 0.00
        ELSE 500.00
    END AS cuota_2,
    NULL AS fecha_venc_2,
    1 AS activo
FROM `aulas` a
INNER JOIN `ciclos` c ON c.id_ciclo = a.id_ciclo AND c.activo = 1
INNER JOIN `grupos_ciclo` g ON g.id_grupo = a.id_grupo AND g.activo = 1
INNER JOIN `sedes` s ON s.id_sede = a.id_sede AND s.activo = 1
WHERE a.id_grupo IS NOT NULL;

-- Backfill 2B: Respaldo para ciclos/grupos activos que aún no tengan aulas registradas
INSERT IGNORE INTO `oferta_matricula` (
    `id_ciclo`, `id_grupo`, `id_sede`, `modalidad`, `turno`,
    `horario_texto`, `cuota_1`, `fecha_venc_1`, `cuota_2`, `fecha_venc_2`, `activo`
)
SELECT
    g.id_ciclo,
    g.id_grupo,
    (SELECT MIN(s2.id_sede) FROM `sedes` s2 WHERE s2.activo = 1) AS id_sede,
    CASE
        WHEN LOWER(c.nombre) LIKE '%virtual%' THEN 'Virtual'
        ELSE 'Presencial'
    END AS modalidad,
    CASE
        WHEN c.tipo IN ('Reforzamiento', 'Intensivo') THEN 'Tarde'
        ELSE 'Mañana'
    END AS turno,
    CASE
        WHEN c.tipo IN ('Reforzamiento', 'Intensivo') THEN '15:00 a 20:00'
        ELSE '08:00 a 14:20'
    END AS horario_texto,
    CASE
        WHEN c.tipo IN ('Reforzamiento', 'Intensivo') THEN 400.00
        ELSE 700.00
    END AS cuota_1,
    NULL,
    CASE
        WHEN c.tipo IN ('Reforzamiento', 'Intensivo') THEN 0.00
        ELSE 500.00
    END AS cuota_2,
    NULL,
    1
FROM `grupos_ciclo` g
INNER JOIN `ciclos` c ON c.id_ciclo = g.id_ciclo AND c.activo = 1
WHERE g.activo = 1
  AND EXISTS (SELECT 1 FROM `sedes` s3 WHERE s3.activo = 1)
  AND NOT EXISTS (
      SELECT 1 FROM `oferta_matricula` om
      WHERE om.id_ciclo = g.id_ciclo AND om.id_grupo = g.id_grupo
  );

-- ----------------------------------------------------------------------------
-- 3. Ampliar preinscripciones (nullable de pago, nuevo estado por_pagar y ficha)
-- ----------------------------------------------------------------------------
ALTER TABLE `preinscripciones`
    MODIFY COLUMN `numero_operacion` VARCHAR(60) NULL,
    MODIFY COLUMN `fecha_pago` DATE NULL,
    MODIFY COLUMN `monto_pagado` DECIMAL(10,2) NULL,
    MODIFY COLUMN `voucher_ruta` VARCHAR(255) NULL,
    MODIFY COLUMN `estado` ENUM('por_pagar','pendiente','observada','rechazada','aprobada') NOT NULL DEFAULT 'por_pagar',
    MODIFY COLUMN `numero_operacion_activo` VARCHAR(60) GENERATED ALWAYS AS (
        CASE
            WHEN `estado` IN ('pendiente','observada','aprobada')
                 AND `numero_operacion` IS NOT NULL
                 AND `numero_operacion` <> ''
            THEN `numero_operacion`
            ELSE NULL
        END
    ) STORED;

-- Columnas adicionales idempotentes en preinscripciones
SET @sql = IF((SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'preinscripciones' AND COLUMN_NAME = 'id_oferta') = 0,
    'ALTER TABLE `preinscripciones` ADD COLUMN `id_oferta` INT NULL AFTER `id_sede`', 'SELECT 1');
PREPARE st FROM @sql; EXECUTE st; DEALLOCATE PREPARE st;

SET @sql = IF((SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'preinscripciones' AND COLUMN_NAME = 'tipo_documento') = 0,
    'ALTER TABLE `preinscripciones` ADD COLUMN `tipo_documento` ENUM(\'DNI\',\'CE\',\'PASAPORTE\') NOT NULL DEFAULT \'DNI\' AFTER `id_carrera_segunda_opcion`', 'SELECT 1');
PREPARE st FROM @sql; EXECUTE st; DEALLOCATE PREPARE st;

SET @sql = IF((SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'preinscripciones' AND COLUMN_NAME = 'apellido_paterno') = 0,
    'ALTER TABLE `preinscripciones` ADD COLUMN `apellido_paterno` VARCHAR(80) NULL AFTER `apellidos`', 'SELECT 1');
PREPARE st FROM @sql; EXECUTE st; DEALLOCATE PREPARE st;

SET @sql = IF((SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'preinscripciones' AND COLUMN_NAME = 'apellido_materno') = 0,
    'ALTER TABLE `preinscripciones` ADD COLUMN `apellido_materno` VARCHAR(80) NULL AFTER `apellido_paterno`', 'SELECT 1');
PREPARE st FROM @sql; EXECUTE st; DEALLOCATE PREPARE st;

SET @sql = IF((SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'preinscripciones' AND COLUMN_NAME = 'sexo') = 0,
    'ALTER TABLE `preinscripciones` ADD COLUMN `sexo` ENUM(\'M\',\'F\') NULL AFTER `apellido_materno`', 'SELECT 1');
PREPARE st FROM @sql; EXECUTE st; DEALLOCATE PREPARE st;

SET @sql = IF((SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'preinscripciones' AND COLUMN_NAME = 'fecha_nacimiento') = 0,
    'ALTER TABLE `preinscripciones` ADD COLUMN `fecha_nacimiento` DATE NULL AFTER `sexo`', 'SELECT 1');
PREPARE st FROM @sql; EXECUTE st; DEALLOCATE PREPARE st;

SET @sql = IF((SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'preinscripciones' AND COLUMN_NAME = 'nacionalidad') = 0,
    'ALTER TABLE `preinscripciones` ADD COLUMN `nacionalidad` VARCHAR(60) NOT NULL DEFAULT \'Peruana\' AFTER `fecha_nacimiento`', 'SELECT 1');
PREPARE st FROM @sql; EXECUTE st; DEALLOCATE PREPARE st;

SET @sql = IF((SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'preinscripciones' AND COLUMN_NAME = 'direccion_actual') = 0,
    'ALTER TABLE `preinscripciones` ADD COLUMN `direccion_actual` VARCHAR(255) NULL AFTER `telefono`', 'SELECT 1');
PREPARE st FROM @sql; EXECUTE st; DEALLOCATE PREPARE st;

SET @sql = IF((SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'preinscripciones' AND COLUMN_NAME = 'foto_ruta') = 0,
    'ALTER TABLE `preinscripciones` ADD COLUMN `foto_ruta` VARCHAR(255) NULL AFTER `direccion_actual`', 'SELECT 1');
PREPARE st FROM @sql; EXECUTE st; DEALLOCATE PREPARE st;

SET @sql = IF((SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'preinscripciones' AND COLUMN_NAME = 'foto_mime') = 0,
    'ALTER TABLE `preinscripciones` ADD COLUMN `foto_mime` VARCHAR(100) NULL AFTER `foto_ruta`', 'SELECT 1');
PREPARE st FROM @sql; EXECUTE st; DEALLOCATE PREPARE st;

SET @sql = IF((SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'preinscripciones' AND COLUMN_NAME = 'tiene_discapacidad') = 0,
    'ALTER TABLE `preinscripciones` ADD COLUMN `tiene_discapacidad` TINYINT(1) NOT NULL DEFAULT 0 AFTER `foto_mime`', 'SELECT 1');
PREPARE st FROM @sql; EXECUTE st; DEALLOCATE PREPARE st;

SET @sql = IF((SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'preinscripciones' AND COLUMN_NAME = 'tipo_discapacidad') = 0,
    'ALTER TABLE `preinscripciones` ADD COLUMN `tipo_discapacidad` VARCHAR(80) NULL AFTER `tiene_discapacidad`', 'SELECT 1');
PREPARE st FROM @sql; EXECUTE st; DEALLOCATE PREPARE st;

SET @sql = IF((SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'preinscripciones' AND COLUMN_NAME = 'numero_conadis') = 0,
    'ALTER TABLE `preinscripciones` ADD COLUMN `numero_conadis` VARCHAR(40) NULL AFTER `tipo_discapacidad`', 'SELECT 1');
PREPARE st FROM @sql; EXECUTE st; DEALLOCATE PREPARE st;

SET @sql = IF((SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'preinscripciones' AND COLUMN_NAME = 'conadis_ruta') = 0,
    'ALTER TABLE `preinscripciones` ADD COLUMN `conadis_ruta` VARCHAR(255) NULL AFTER `numero_conadis`', 'SELECT 1');
PREPARE st FROM @sql; EXECUTE st; DEALLOCATE PREPARE st;

SET @sql = IF((SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'preinscripciones' AND COLUMN_NAME = 'conadis_mime') = 0,
    'ALTER TABLE `preinscripciones` ADD COLUMN `conadis_mime` VARCHAR(100) NULL AFTER `conadis_ruta`', 'SELECT 1');
PREPARE st FROM @sql; EXECUTE st; DEALLOCATE PREPARE st;

SET @sql = IF((SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'preinscripciones' AND COLUMN_NAME = 'ie_procedencia') = 0,
    'ALTER TABLE `preinscripciones` ADD COLUMN `ie_procedencia` VARCHAR(160) NULL AFTER `conadis_mime`', 'SELECT 1');
PREPARE st FROM @sql; EXECUTE st; DEALLOCATE PREPARE st;

SET @sql = IF((SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'preinscripciones' AND COLUMN_NAME = 'ie_tipo') = 0,
    'ALTER TABLE `preinscripciones` ADD COLUMN `ie_tipo` ENUM(\'Nacional\',\'Particular\') NULL AFTER `ie_procedencia`', 'SELECT 1');
PREPARE st FROM @sql; EXECUTE st; DEALLOCATE PREPARE st;

SET @sql = IF((SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'preinscripciones' AND COLUMN_NAME = 'anio_egreso') = 0,
    'ALTER TABLE `preinscripciones` ADD COLUMN `anio_egreso` SMALLINT UNSIGNED NULL AFTER `ie_tipo`', 'SELECT 1');
PREPARE st FROM @sql; EXECUTE st; DEALLOCATE PREPARE st;

SET @sql = IF((SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'preinscripciones' AND COLUMN_NAME = 'veces_preparacion') = 0,
    'ALTER TABLE `preinscripciones` ADD COLUMN `veces_preparacion` VARCHAR(40) NULL AFTER `anio_egreso`', 'SELECT 1');
PREPARE st FROM @sql; EXECUTE st; DEALLOCATE PREPARE st;

SET @sql = IF((SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'preinscripciones' AND COLUMN_NAME = 'apoderado_dni') = 0,
    'ALTER TABLE `preinscripciones` ADD COLUMN `apoderado_dni` VARCHAR(15) NULL AFTER `veces_preparacion`', 'SELECT 1');
PREPARE st FROM @sql; EXECUTE st; DEALLOCATE PREPARE st;

SET @sql = IF((SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'preinscripciones' AND COLUMN_NAME = 'apoderado_apellidos') = 0,
    'ALTER TABLE `preinscripciones` ADD COLUMN `apoderado_apellidos` VARCHAR(120) NULL AFTER `apoderado_dni`', 'SELECT 1');
PREPARE st FROM @sql; EXECUTE st; DEALLOCATE PREPARE st;

SET @sql = IF((SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'preinscripciones' AND COLUMN_NAME = 'apoderado_nombres') = 0,
    'ALTER TABLE `preinscripciones` ADD COLUMN `apoderado_nombres` VARCHAR(120) NULL AFTER `apoderado_apellidos`', 'SELECT 1');
PREPARE st FROM @sql; EXECUTE st; DEALLOCATE PREPARE st;

SET @sql = IF((SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'preinscripciones' AND COLUMN_NAME = 'apoderado_telefono') = 0,
    'ALTER TABLE `preinscripciones` ADD COLUMN `apoderado_telefono` VARCHAR(30) NULL AFTER `apoderado_nombres`', 'SELECT 1');
PREPARE st FROM @sql; EXECUTE st; DEALLOCATE PREPARE st;

SET @sql = IF((SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'preinscripciones' AND COLUMN_NAME = 'apoderado_correo') = 0,
    'ALTER TABLE `preinscripciones` ADD COLUMN `apoderado_correo` VARCHAR(190) NULL AFTER `apoderado_telefono`', 'SELECT 1');
PREPARE st FROM @sql; EXECUTE st; DEALLOCATE PREPARE st;

-- Índice y FK idempotente de preinscripciones.id_oferta -> oferta_matricula.id_oferta
SET @sql = IF(
    (SELECT COUNT(*) FROM INFORMATION_SCHEMA.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'preinscripciones' AND INDEX_NAME = 'idx_pre_oferta') = 0,
    'ALTER TABLE `preinscripciones` ADD KEY `idx_pre_oferta` (`id_oferta`)',
    'SELECT 1'
);
PREPARE st FROM @sql; EXECUTE st; DEALLOCATE PREPARE st;

SET @sql = IF(
    (SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'preinscripciones' AND CONSTRAINT_NAME = 'fk_pre_oferta') = 0,
    'ALTER TABLE `preinscripciones` ADD CONSTRAINT `fk_pre_oferta` FOREIGN KEY (`id_oferta`) REFERENCES `oferta_matricula` (`id_oferta`) ON DELETE SET NULL ON UPDATE CASCADE',
    'SELECT 1'
);
PREPARE st FROM @sql; EXECUTE st; DEALLOCATE PREPARE st;

-- ----------------------------------------------------------------------------
-- 4. Crear tabla preinscripcion_pagos y backfill de cuota 1 para filas previas
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `preinscripcion_pagos` (
    `id_pago` INT AUTO_INCREMENT PRIMARY KEY,
    `id_preinscripcion` INT NOT NULL,
    `numero_cuota` TINYINT UNSIGNED NOT NULL,
    `concepto` VARCHAR(80) NOT NULL,
    `monto` DECIMAL(10,2) NOT NULL,
    `fecha_vencimiento` DATE NULL,
    `numero_operacion` VARCHAR(60) NULL,
    `fecha_pago` DATE NULL,
    `voucher_ruta` VARCHAR(255) NULL,
    `voucher_nombre_original` VARCHAR(255) NULL,
    `voucher_mime` VARCHAR(100) NULL,
    `estado` ENUM('por_pagar','en_revision','pagado','observado','rechazado') NOT NULL DEFAULT 'por_pagar',
    `observacion` TEXT NULL,
    `validado_por` INT NULL,
    `validado_en` DATETIME NULL,
    `creado_en` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY `uk_pre_cuota` (`id_preinscripcion`, `numero_cuota`),
    KEY `idx_pagos_operacion` (`numero_operacion`),
    KEY `idx_pagos_estado` (`estado`),
    CONSTRAINT `fk_pagos_preinscripcion`
        FOREIGN KEY (`id_preinscripcion`) REFERENCES `preinscripciones` (`id_preinscripcion`)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_pagos_validador`
        FOREIGN KEY (`validado_por`) REFERENCES `usuarios` (`id_usuario`)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Backfill seguro de 1ra cuota para cualquier preinscripción existente sin cuotas registradas
INSERT IGNORE INTO `preinscripcion_pagos` (
    `id_preinscripcion`, `numero_cuota`, `concepto`, `monto`, `fecha_vencimiento`,
    `numero_operacion`, `fecha_pago`, `voucher_ruta`, `voucher_nombre_original`, `voucher_mime`,
    `estado`, `observacion`, `validado_por`, `validado_en`, `creado_en`
)
SELECT
    p.id_preinscripcion,
    1 AS numero_cuota,
    '1.° Pago (Matrícula)' AS concepto,
    COALESCE(p.monto_pagado, 0.00) AS monto,
    NULL AS fecha_vencimiento,
    p.numero_operacion,
    p.fecha_pago,
    p.voucher_ruta,
    p.voucher_nombre_original,
    p.voucher_mime,
    CASE p.estado
        WHEN 'aprobada'  THEN 'pagado'
        WHEN 'pendiente' THEN 'en_revision'
        WHEN 'observada' THEN 'observado'
        WHEN 'rechazada' THEN 'rechazado'
        ELSE 'por_pagar'
    END AS estado,
    p.observacion_admin,
    p.revisado_por,
    p.revisado_en,
    p.creado_en
FROM `preinscripciones` p
WHERE NOT EXISTS (
    SELECT 1 FROM `preinscripcion_pagos` pp
    WHERE pp.id_preinscripcion = p.id_preinscripcion AND pp.numero_cuota = 1
);
