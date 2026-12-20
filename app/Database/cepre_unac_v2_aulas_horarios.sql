-- ============================================================================
-- CEPRE-UNAC v2: Mapeo de 40 Aulas Físicas (5 Pisos x 8 Aulas),
-- Modalidad Presencial/Virtual, Tipos de Ciclo y Gestión de Horarios
-- ============================================================================

CREATE TABLE IF NOT EXISTS `aulas_fisicas` (
    `id_aula_fisica` INT(11) NOT NULL AUTO_INCREMENT,
    `piso` TINYINT(4) NOT NULL,
    `numero_aula` TINYINT(4) NOT NULL,
    `codigo` VARCHAR(10) NOT NULL,
    `capacidad_estandar` INT(11) NOT NULL DEFAULT 40,
    `activo` TINYINT(1) NOT NULL DEFAULT 1,
    PRIMARY KEY (`id_aula_fisica`),
    UNIQUE KEY `uq_codigo_aula_fisica` (`codigo`),
    UNIQUE KEY `uq_piso_numero` (`piso`, `numero_aula`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Poblar las 40 aulas físicas: 5 pisos x 8 aulas (101-108 ... 501-508)
INSERT IGNORE INTO `aulas_fisicas` (`piso`, `numero_aula`, `codigo`, `capacidad_estandar`, `activo`) VALUES
(1, 1, '101', 40, 1), (1, 2, '102', 40, 1), (1, 3, '103', 40, 1), (1, 4, '104', 40, 1),
(1, 5, '105', 40, 1), (1, 6, '106', 40, 1), (1, 7, '107', 40, 1), (1, 8, '108', 40, 1),
(2, 1, '201', 40, 1), (2, 2, '202', 40, 1), (2, 3, '203', 40, 1), (2, 4, '204', 40, 1),
(2, 5, '205', 40, 1), (2, 6, '206', 40, 1), (2, 7, '207', 40, 1), (2, 8, '208', 40, 1),
(3, 1, '301', 40, 1), (3, 2, '302', 40, 1), (3, 3, '303', 40, 1), (3, 4, '304', 40, 1),
(3, 5, '305', 40, 1), (3, 6, '306', 40, 1), (3, 7, '307', 40, 1), (3, 8, '308', 40, 1),
(4, 1, '401', 40, 1), (4, 2, '402', 40, 1), (4, 3, '403', 40, 1), (4, 4, '404', 40, 1),
(4, 5, '405', 40, 1), (4, 6, '406', 40, 1), (4, 7, '407', 40, 1), (4, 8, '408', 40, 1),
(5, 1, '501', 40, 1), (5, 2, '502', 40, 1), (5, 3, '503', 40, 1), (5, 4, '504', 40, 1),
(5, 5, '505', 40, 1), (5, 6, '506', 40, 1), (5, 7, '507', 40, 1), (5, 8, '508', 40, 1);

-- Actualizar tabla ciclos para distinguir Regular (16 sem) vs Reforzamiento (4-8 sem)
ALTER TABLE `ciclos`
    ADD COLUMN IF NOT EXISTS `tipo` ENUM('Regular', 'Reforzamiento', 'Intensivo') NOT NULL DEFAULT 'Regular' AFTER `nombre`,
    ADD COLUMN IF NOT EXISTS `duracion_semanas` TINYINT(4) NOT NULL DEFAULT 16 AFTER `tipo`,
    ADD COLUMN IF NOT EXISTS `ingreso_directo` TINYINT(1) NOT NULL DEFAULT 1 AFTER `duracion_semanas`;

-- Actualizar tabla aulas (secciones) con referencia a aula física y modalidad
ALTER TABLE `aulas`
    ADD COLUMN IF NOT EXISTS `id_aula_fisica` INT(11) NULL AFTER `id_bloque`,
    ADD COLUMN IF NOT EXISTS `modalidad` ENUM('Presencial', 'Virtual') NOT NULL DEFAULT 'Presencial' AFTER `turno`,
    ADD COLUMN IF NOT EXISTS `url_meet` VARCHAR(255) NULL AFTER `capacidad`;

-- Vincular aulas existentes si coinciden con 101 / 102
UPDATE `aulas` a
JOIN `aulas_fisicas` af ON af.codigo = '101'
SET a.id_aula_fisica = af.id_aula_fisica
WHERE a.id_aula_fisica IS NULL AND a.nombre LIKE '%101%';

UPDATE `aulas` a
JOIN `aulas_fisicas` af ON af.codigo = '102'
SET a.id_aula_fisica = af.id_aula_fisica
WHERE a.id_aula_fisica IS NULL AND a.nombre LIKE '%102%';

-- Agregar FK e índice único (ciclo + aula_fisica + turno)
ALTER TABLE `aulas`
    ADD CONSTRAINT `fk_aulas_aula_fisica`
    FOREIGN KEY (`id_aula_fisica`) REFERENCES `aulas_fisicas` (`id_aula_fisica`)
    ON DELETE SET NULL ON UPDATE CASCADE;

ALTER TABLE `aulas`
    ADD UNIQUE KEY `uq_ciclo_fisica_turno` (`id_ciclo`, `id_aula_fisica`, `turno`);

-- Tabla de horarios por asignación (curso + aula + docente)
CREATE TABLE IF NOT EXISTS `horarios` (
    `id_horario` INT(11) NOT NULL AUTO_INCREMENT,
    `id_asignacion` INT(11) NOT NULL,
    `dia_semana` ENUM('Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado') NOT NULL,
    `hora_inicio` TIME NOT NULL,
    `hora_fin` TIME NOT NULL,
    PRIMARY KEY (`id_horario`),
    KEY `idx_horario_asignacion` (`id_asignacion`),
    CONSTRAINT `fk_horarios_asignacion`
        FOREIGN KEY (`id_asignacion`) REFERENCES `asignaciones` (`id_asignacion`)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Poblar ponderaciones base por bloque (100 preguntas) si está vacía
INSERT INTO `ponderaciones_bloque` (`id_bloque`, `id_area`, `cantidad_preguntas`, `puntos_correcta`, `puntos_incorrecta`)
SELECT b.id_bloque, a.id_area, a.preguntas, a.correcta, a.incorrecta
FROM (
    SELECT 1 AS id_bloque, 1 AS id_area, 30 AS preguntas, 1.000 AS correcta, 0.250 AS incorrecta UNION ALL
    SELECT 1, 2, 30, 1.000, 0.250 UNION ALL
    SELECT 1, 3, 25, 1.000, 0.250 UNION ALL
    SELECT 1, 4, 15, 1.000, 0.250 UNION ALL
    SELECT 2, 1, 30, 1.000, 0.250 UNION ALL
    SELECT 2, 2, 20, 1.000, 0.250 UNION ALL
    SELECT 2, 3, 15, 1.000, 0.250 UNION ALL
    SELECT 2, 4, 35, 1.000, 0.250 UNION ALL
    SELECT 3, 1, 30, 1.000, 0.250 UNION ALL
    SELECT 3, 2, 15, 1.000, 0.250 UNION ALL
    SELECT 3, 3, 35, 1.000, 0.250 UNION ALL
    SELECT 3, 4, 20, 1.000, 0.250
) a
JOIN `bloques_academicos` b ON b.id_bloque = a.id_bloque
WHERE NOT EXISTS (SELECT 1 FROM `ponderaciones_bloque` LIMIT 1);
