-- ============================================================================
-- CEPRE-UNAC v7 (Capa 4B): Exámenes Sumativos Mensuales y Cuadro de Mérito
-- ============================================================================
SET NAMES utf8mb4;

-- (a) Tabla de vacantes por ciclo y carrera profesional
CREATE TABLE IF NOT EXISTS `vacantes_ciclo` (
    `id_vacante` INT(11) NOT NULL AUTO_INCREMENT,
    `id_ciclo` INT(11) NOT NULL,
    `id_carrera` INT(11) NOT NULL,
    `cantidad_vacantes` INT(11) NOT NULL DEFAULT 30,
    PRIMARY KEY (`id_vacante`),
    UNIQUE KEY `uq_vacante_ciclo_carrera` (`id_ciclo`, `id_carrera`),
    KEY `idx_vacantes_carrera` (`id_carrera`),
    CONSTRAINT `fk_vacantes_ciclo` FOREIGN KEY (`id_ciclo`) REFERENCES `ciclos`(`id_ciclo`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_vacantes_carrera` FOREIGN KEY (`id_carrera`) REFERENCES `carreras_referenciales`(`id_carrera`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Poblar 30 vacantes por defecto para cada carrera en los ciclos Regular activos con ingreso directo
INSERT IGNORE INTO `vacantes_ciclo` (`id_ciclo`, `id_carrera`, `cantidad_vacantes`)
SELECT c.`id_ciclo`, cr.`id_carrera`, 30
FROM `ciclos` c
CROSS JOIN `carreras_referenciales` cr
WHERE c.`tipo` = 'Regular'
  AND c.`activo` = 1
  AND c.`ingreso_directo` = 1;

-- (b) Tabla de evaluaciones sumativas (4 exámenes: 10%, 20%, 30%, 40%)
CREATE TABLE IF NOT EXISTS `evaluaciones_sumativas` (
    `id_sumativo` INT(11) NOT NULL AUTO_INCREMENT,
    `id_ciclo` INT(11) NOT NULL,
    `id_grupo` INT(11) NULL,
    `numero_examen` TINYINT(4) NOT NULL,
    `nombre` VARCHAR(100) NOT NULL,
    `peso_porcentaje` DECIMAL(5,2) NOT NULL,
    `fecha_examen` DATE NOT NULL,
    `entidad_responsable` ENUM('CEPRE','ADMISION') NOT NULL DEFAULT 'CEPRE',
    `publicado` TINYINT(1) NOT NULL DEFAULT 0,
    `creado_en` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id_sumativo`),
    KEY `idx_sumativo_ciclo` (`id_ciclo`),
    KEY `idx_sumativo_grupo` (`id_grupo`),
    CONSTRAINT `fk_sumativos_ciclo` FOREIGN KEY (`id_ciclo`) REFERENCES `ciclos`(`id_ciclo`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_sumativos_grupo` FOREIGN KEY (`id_grupo`) REFERENCES `grupos_ciclo`(`id_grupo`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- (c) Tabla de notas sumativas por estudiante y examen
CREATE TABLE IF NOT EXISTS `notas_sumativas` (
    `id_nota_sumativa` INT(11) NOT NULL AUTO_INCREMENT,
    `id_sumativo` INT(11) NOT NULL,
    `id_estudiante` INT(11) NOT NULL,
    `puntaje_matematica` DECIMAL(6,2) NOT NULL DEFAULT 0.00,
    `puntaje_ciencias` DECIMAL(6,2) NOT NULL DEFAULT 0.00,
    `puntaje_letras` DECIMAL(6,2) NOT NULL DEFAULT 0.00,
    `puntaje_aptitud` DECIMAL(6,2) NOT NULL DEFAULT 0.00,
    `puntaje_total` DECIMAL(6,2) NOT NULL DEFAULT 0.00,
    `asistio` TINYINT(1) NOT NULL DEFAULT 1,
    PRIMARY KEY (`id_nota_sumativa`),
    UNIQUE KEY `uq_nota_sumativo_est` (`id_sumativo`, `id_estudiante`),
    KEY `idx_nota_sum_est` (`id_estudiante`),
    CONSTRAINT `fk_notas_sum_eval` FOREIGN KEY (`id_sumativo`) REFERENCES `evaluaciones_sumativas`(`id_sumativo`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_notas_sum_est` FOREIGN KEY (`id_estudiante`) REFERENCES `usuarios`(`id_usuario`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
