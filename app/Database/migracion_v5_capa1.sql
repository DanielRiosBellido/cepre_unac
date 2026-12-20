-- ============================================================================
-- CEPRE-UNAC v5 (Capa 1): Saneamiento UTF-8/Collation, Sedes, Dependencia
-- de Aulas Físicas, 19 Escuelas Profesionales UNAC y Segunda Opción
-- ============================================================================
SET NAMES utf8mb4;

-- (a) Corregir ENUMs corruptos sin perder filas
ALTER TABLE `aulas`
    MODIFY COLUMN `turno` VARCHAR(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `aulas` SET `turno` = 'Mañana' WHERE `turno` LIKE 'Ma%';
UPDATE `aulas` SET `turno` = 'Tarde'  WHERE `turno` LIKE 'Ta%';

ALTER TABLE `aulas`
    MODIFY COLUMN `turno` ENUM('Mañana', 'Tarde') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

ALTER TABLE `horarios`
    MODIFY COLUMN `dia_semana` VARCHAR(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

-- Recuperar valores dañados/vacíos en horarios.dia_semana según el día previo válido
UPDATE `horarios` h
SET h.`dia_semana` = CASE
    WHEN (
        SELECT p.`dia_semana`
        FROM (SELECT id_horario, dia_semana FROM `horarios`) p
        WHERE p.id_horario < h.id_horario
          AND p.dia_semana IN ('Martes', 'Viernes')
        ORDER BY p.id_horario DESC
        LIMIT 1
    ) = 'Martes' THEN 'Miércoles'
    ELSE 'Sábado'
END
WHERE h.`dia_semana` = '' OR h.`dia_semana` LIKE 'Mi%rcoles' OR h.`dia_semana` LIKE 'S%bado' OR h.`dia_semana` NOT IN ('Lunes','Martes','Miércoles','Jueves','Viernes','Sábado');

ALTER TABLE `horarios`
    MODIFY COLUMN `dia_semana` ENUM('Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado')
    CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

-- (b) Unificar collation a utf8mb4_unicode_ci
ALTER TABLE `asistencias_aula` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE `aulas_fisicas`    CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE `grupos_ciclo`     CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE `horarios`         CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- (c) Crear tabla sedes e insertar las 2 sedes oficiales
CREATE TABLE IF NOT EXISTS `sedes` (
    `id_sede` INT(11) NOT NULL AUTO_INCREMENT,
    `nombre` VARCHAR(100) NOT NULL,
    `direccion` VARCHAR(200) NULL,
    `latitud` DECIMAL(10,7) NULL,
    `longitud` DECIMAL(10,7) NULL,
    `radio_metros` INT(11) NOT NULL DEFAULT 300,
    `tarifa_regular` DECIMAL(8,2) NOT NULL DEFAULT 1200.00,
    `activo` TINYINT(1) NOT NULL DEFAULT 1,
    PRIMARY KEY (`id_sede`),
    UNIQUE KEY `uq_sede_nombre` (`nombre`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `sedes` (`id_sede`, `nombre`, `direccion`, `latitud`, `longitud`, `radio_metros`, `tarifa_regular`, `activo`)
VALUES
    (1, 'Sede Central Bellavista', 'Av. Juan Pablo II N° 310, Bellavista, Callao', -12.0616000, -77.1180000, 300, 1200.00, 1),
    (2, 'Sede San Mateo', 'Convenio Municipalidad / Sede San Mateo', NULL, NULL, 300, 900.00, 1)
ON DUPLICATE KEY UPDATE
    `direccion` = VALUES(`direccion`),
    `tarifa_regular` = VALUES(`tarifa_regular`);

-- (d) Agregar id_sede y dependencia en aulas_fisicas + id_sede en aulas
ALTER TABLE `aulas_fisicas`
    ADD COLUMN IF NOT EXISTS `id_sede` INT(11) NOT NULL DEFAULT 1 AFTER `id_aula_fisica`,
    ADD COLUMN IF NOT EXISTS `dependencia` ENUM('CEPRE', 'CIUNAC', 'COMPARTIDA', 'ADMINISTRATIVO') NOT NULL DEFAULT 'CEPRE' AFTER `capacidad_estandar`;

SET @fk_af_sede := (
    SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLE_CONSTRAINTS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'aulas_fisicas' AND CONSTRAINT_NAME = 'fk_aulas_fisicas_sede'
);
SET @sql_af_sede := IF(@fk_af_sede = 0,
    'ALTER TABLE `aulas_fisicas` ADD CONSTRAINT `fk_aulas_fisicas_sede` FOREIGN KEY (`id_sede`) REFERENCES `sedes`(`id_sede`) ON UPDATE CASCADE',
    'SELECT 1');
PREPARE stmt_af FROM @sql_af_sede;
EXECUTE stmt_af;
DEALLOCATE PREPARE stmt_af;

-- Clasificar pisos y aulas según infraestructura real (sin desasignar aulas ya usadas en tabla aulas)
UPDATE `aulas_fisicas` SET `dependencia` = 'ADMINISTRATIVO' WHERE `codigo` IN ('101', '102');
UPDATE `aulas_fisicas` SET `dependencia` = 'CEPRE', `capacidad_estandar` = 50 WHERE `piso` IN (1, 2, 3) AND `codigo` NOT IN ('101', '102');
UPDATE `aulas_fisicas` SET `dependencia` = 'COMPARTIDA' WHERE `piso` = 4;
UPDATE `aulas_fisicas` SET `dependencia` = 'CIUNAC'     WHERE `piso` = 5;

ALTER TABLE `aulas`
    ADD COLUMN IF NOT EXISTS `id_sede` INT(11) NOT NULL DEFAULT 1 AFTER `id_ciclo`;

SET @fk_au_sede := (
    SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLE_CONSTRAINTS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'aulas' AND CONSTRAINT_NAME = 'fk_aulas_sede'
);
SET @sql_au_sede := IF(@fk_au_sede = 0,
    'ALTER TABLE `aulas` ADD CONSTRAINT `fk_aulas_sede` FOREIGN KEY (`id_sede`) REFERENCES `sedes`(`id_sede`) ON UPDATE CASCADE',
    'SELECT 1');
PREPARE stmt_au FROM @sql_au_sede;
EXECUTE stmt_au;
DEALLOCATE PREPARE stmt_au;

-- (e) Actualizar BLOQUE_III y completar las 19 escuelas profesionales oficiales de la UNAC
UPDATE `bloques_academicos`
SET `nombre` = 'Bloque III: Ciencias de la Salud y Educación',
    `descripcion` = 'Enfermería, Educación Física, Psicología, Educación Inicial'
WHERE `codigo` = 'BLOQUE_III';

INSERT INTO `carreras_referenciales` (`id_bloque`, `nombre`, `puntaje_minimo_historico`)
SELECT tmp.id_bloque, tmp.nombre, tmp.puntaje
FROM (
    SELECT 1 AS id_bloque, 'Física' AS nombre, 50.00 AS puntaje UNION ALL
    SELECT 1, 'Matemática', 50.00 UNION ALL
    SELECT 1, 'Ingeniería de Alimentos', 51.00 UNION ALL
    SELECT 1, 'Ingeniería Pesquera', 49.00 UNION ALL
    SELECT 1, 'Ingeniería en Energía', 52.00 UNION ALL
    SELECT 1, 'Ingeniería Mecánica', 54.00 UNION ALL
    SELECT 1, 'Ingeniería Industrial', 56.00 UNION ALL
    SELECT 1, 'Ingeniería de Sistemas', 58.50 UNION ALL
    SELECT 1, 'Ingeniería Eléctrica', 53.00 UNION ALL
    SELECT 1, 'Ingeniería Electrónica', 54.20 UNION ALL
    SELECT 1, 'Ingeniería Química', 53.50 UNION ALL
    SELECT 1, 'Ingeniería Ambiental y de Recursos Naturales', 52.50 UNION ALL
    SELECT 2, 'Administración', 53.50 UNION ALL
    SELECT 2, 'Contabilidad', 52.00 UNION ALL
    SELECT 2, 'Economía', 54.00 UNION ALL
    SELECT 3, 'Enfermería', 57.00 UNION ALL
    SELECT 3, 'Educación Física', 48.00 UNION ALL
    SELECT 3, 'Psicología', 56.00 UNION ALL
    SELECT 3, 'Educación Inicial', 49.00
) tmp
WHERE NOT EXISTS (
    SELECT 1 FROM `carreras_referenciales` cr WHERE cr.nombre = tmp.nombre
);

-- (f) Agregar id_carrera_segunda_opcion en matriculas
ALTER TABLE `matriculas`
    ADD COLUMN IF NOT EXISTS `id_carrera_segunda_opcion` INT(11) NULL AFTER `id_carrera_objetivo`;

SET @fk_mat_seg := (
    SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLE_CONSTRAINTS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'matriculas' AND CONSTRAINT_NAME = 'fk_matriculas_segunda_opcion'
);
SET @sql_mat_seg := IF(@fk_mat_seg = 0,
    'ALTER TABLE `matriculas` ADD CONSTRAINT `fk_matriculas_segunda_opcion` FOREIGN KEY (`id_carrera_segunda_opcion`) REFERENCES `carreras_referenciales`(`id_carrera`) ON DELETE SET NULL ON UPDATE CASCADE',
    'SELECT 1');
PREPARE stmt_mat FROM @sql_mat_seg;
EXECUTE stmt_mat;
DEALLOCATE PREPARE stmt_mat;
