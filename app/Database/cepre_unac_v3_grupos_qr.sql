-- ============================================================================
-- CEPRE-UNAC v3: Grupos Escalonados (Grupo I, II, III), QR Impreso por Aula
-- y Asistencia Automática por Horario + GPS
-- ============================================================================

CREATE TABLE IF NOT EXISTS `grupos_ciclo` (
    `id_grupo` INT(11) NOT NULL AUTO_INCREMENT,
    `id_ciclo` INT(11) NOT NULL,
    `nombre` VARCHAR(40) NOT NULL,
    `fecha_inicio` DATE NOT NULL,
    `semana_actual` TINYINT(4) NOT NULL DEFAULT 1,
    `activo` TINYINT(1) NOT NULL DEFAULT 1,
    PRIMARY KEY (`id_grupo`),
    KEY `idx_grupo_ciclo` (`id_ciclo`),
    CONSTRAINT `fk_grupos_ciclo`
        FOREIGN KEY (`id_ciclo`) REFERENCES `ciclos` (`id_ciclo`)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Poblar Grupos escalonados para los ciclos existentes si está vacía
INSERT INTO `grupos_ciclo` (`id_ciclo`, `nombre`, `fecha_inicio`, `semana_actual`, `activo`)
SELECT id_ciclo, 'Grupo I', fecha_inicio, 8, 1
FROM `ciclos`
WHERE NOT EXISTS (SELECT 1 FROM `grupos_ciclo` LIMIT 1);

INSERT INTO `grupos_ciclo` (`id_ciclo`, `nombre`, `fecha_inicio`, `semana_actual`, `activo`)
SELECT id_ciclo, 'Grupo II', DATE_ADD(fecha_inicio, INTERVAL 3 WEEK), 5, 1
FROM `ciclos`
WHERE `tipo` = 'Regular' AND `nombre` LIKE '%Regular%'
  AND NOT EXISTS (SELECT 1 FROM `grupos_ciclo` WHERE `nombre` = 'Grupo II');

INSERT INTO `grupos_ciclo` (`id_ciclo`, `nombre`, `fecha_inicio`, `semana_actual`, `activo`)
SELECT id_ciclo, 'Grupo III', DATE_ADD(fecha_inicio, INTERVAL 6 WEEK), 2, 1
FROM `ciclos`
WHERE `tipo` = 'Regular' AND `nombre` LIKE '%Regular%'
  AND NOT EXISTS (SELECT 1 FROM `grupos_ciclo` WHERE `nombre` = 'Grupo III');

-- Agregar id_grupo y token_qr a aulas
ALTER TABLE `aulas`
    ADD COLUMN IF NOT EXISTS `id_grupo` INT(11) NULL AFTER `id_ciclo`,
    ADD COLUMN IF NOT EXISTS `token_qr` VARCHAR(64) NULL AFTER `url_meet`;

-- Generar token_qr único para todas las aulas que no tengan
UPDATE `aulas`
SET `token_qr` = LOWER(CONCAT(SUBSTRING(MD5(CONCAT(id_aula, '-', nombre, '-', RAND())), 1, 24)))
WHERE `token_qr` IS NULL OR `token_qr` = '';

-- Asignar Grupo I / II / III a las aulas existentes según ciclo
UPDATE `aulas` a
JOIN `grupos_ciclo` g ON g.id_ciclo = a.id_ciclo AND g.nombre = 'Grupo I'
SET a.id_grupo = g.id_grupo
WHERE a.id_grupo IS NULL;

-- Distribuir algunas aulas del Ciclo Regular en Grupo II y Grupo III para tener datos variados
UPDATE `aulas` a
JOIN `grupos_ciclo` g ON g.id_ciclo = a.id_ciclo AND g.nombre = 'Grupo II'
SET a.id_grupo = g.id_grupo
WHERE a.nombre LIKE '%201%' OR a.nombre LIKE '%202%' OR a.nombre LIKE '%203%';

UPDATE `aulas` a
JOIN `grupos_ciclo` g ON g.id_ciclo = a.id_ciclo AND g.nombre = 'Grupo III'
SET a.id_grupo = g.id_grupo
WHERE a.nombre LIKE '%301%';

ALTER TABLE `aulas`
    ADD CONSTRAINT `fk_aulas_grupo`
    FOREIGN KEY (`id_grupo`) REFERENCES `grupos_ciclo` (`id_grupo`)
    ON DELETE SET NULL ON UPDATE CASCADE;

ALTER TABLE `aulas`
    ADD UNIQUE KEY `uq_aulas_token_qr` (`token_qr`);

-- Tabla de asistencias automáticas por Aula (QR Impreso + GPS / PIN / Manual)
CREATE TABLE IF NOT EXISTS `asistencias_aula` (
    `id_asistencia` INT(11) NOT NULL AUTO_INCREMENT,
    `id_aula` INT(11) NOT NULL,
    `id_asignacion` INT(11) NOT NULL,
    `id_estudiante` INT(11) NOT NULL,
    `fecha` DATE NOT NULL,
    `hora_registro` TIME NOT NULL,
    `latitud` DECIMAL(10,7) NULL,
    `longitud` DECIMAL(10,7) NULL,
    `metodo` ENUM('QR_GPS', 'PIN', 'MANUAL') NOT NULL DEFAULT 'QR_GPS',
    PRIMARY KEY (`id_asistencia`),
    UNIQUE KEY `uq_asistencia_diaria` (`id_asignacion`, `id_estudiante`, `fecha`),
    KEY `idx_asist_aula_fecha` (`id_aula`, `fecha`),
    CONSTRAINT `fk_asist_aula` FOREIGN KEY (`id_aula`) REFERENCES `aulas` (`id_aula`) ON DELETE CASCADE,
    CONSTRAINT `fk_asist_asignacion` FOREIGN KEY (`id_asignacion`) REFERENCES `asignaciones` (`id_asignacion`) ON DELETE CASCADE,
    CONSTRAINT `fk_asist_estudiante` FOREIGN KEY (`id_estudiante`) REFERENCES `usuarios` (`id_usuario`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
