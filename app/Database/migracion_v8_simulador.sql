-- ============================================================================
-- CEPRE-UNAC v8 (Capa 5): Simulador 2.0 e Histórico de Cortes Reales UNAC
-- ============================================================================
SET NAMES utf8mb4;

-- (a) Columnas de puntaje referencial y cortes de Examen General en carreras_referenciales
ALTER TABLE `carreras_referenciales`
    ADD COLUMN IF NOT EXISTS `puntaje_referencial` DECIMAL(6,2) NOT NULL DEFAULT 0.00 AFTER `puntaje_minimo_historico`,
    ADD COLUMN IF NOT EXISTS `puntaje_minimo_general` DECIMAL(6,2) NOT NULL DEFAULT 0.00 AFTER `puntaje_referencial`,
    ADD COLUMN IF NOT EXISTS `puntaje_referencial_general` DECIMAL(6,2) NOT NULL DEFAULT 0.00 AFTER `puntaje_minimo_general`;

-- (b) Tabla histórica de puntajes de corte por proceso y modalidad
CREATE TABLE IF NOT EXISTS `historico_puntajes_corte` (
    `id_corte` INT(11) NOT NULL AUTO_INCREMENT,
    `proceso` VARCHAR(30) NOT NULL,
    `modalidad` ENUM('CEPRE','GENERAL') NOT NULL,
    `id_carrera` INT(11) NOT NULL,
    `puntaje_minimo` DECIMAL(6,2) NOT NULL,
    `puntaje_referencial` DECIMAL(6,2) NOT NULL,
    `registrado_en` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id_corte`),
    UNIQUE KEY `uq_corte_proceso_mod_carrera` (`proceso`, `modalidad`, `id_carrera`),
    KEY `idx_corte_carrera` (`id_carrera`),
    CONSTRAINT `fk_corte_carrera` FOREIGN KEY (`id_carrera`) REFERENCES `carreras_referenciales`(`id_carrera`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- (c) Actualizar las 19 carreras con cortes reales CEPRE (min/ref) y GENERAL (min/ref)
UPDATE `carreras_referenciales` cr
JOIN (
    SELECT 'Administración' AS nombre, 31.52 AS c_min, 36.52 AS c_ref, 29.61 AS g_min, 34.61 AS g_ref UNION ALL
    SELECT 'Contabilidad', 30.89, 35.89, 29.04, 34.04 UNION ALL
    SELECT 'Economía', 31.38, 36.38, 30.80, 35.80 UNION ALL
    SELECT 'Educación Física', 19.01, 24.01, 22.87, 27.87 UNION ALL
    SELECT 'Educación Inicial', 26.38, 31.38, 32.01, 37.01 UNION ALL
    SELECT 'Enfermería', 26.38, 31.38, 32.01, 37.01 UNION ALL
    SELECT 'Psicología', 26.38, 31.38, 32.01, 37.01 UNION ALL
    SELECT 'Física', 2.87, 10.00, 19.77, 24.77 UNION ALL
    SELECT 'Matemática', 6.30, 10.00, 20.18, 25.18 UNION ALL
    SELECT 'Ingeniería Ambiental y de Recursos Naturales', 20.47, 25.47, 24.19, 29.19 UNION ALL
    SELECT 'Ingeniería de Alimentos', 16.83, 20.00, 22.11, 27.11 UNION ALL
    SELECT 'Ingeniería de Sistemas', 30.92, 35.92, 31.33, 36.33 UNION ALL
    SELECT 'Ingeniería Eléctrica', 21.03, 26.03, 22.43, 27.43 UNION ALL
    SELECT 'Ingeniería Electrónica', 21.37, 26.37, 25.02, 30.02 UNION ALL
    SELECT 'Ingeniería en Energía', 12.99, 20.00, 23.44, 28.44 UNION ALL
    SELECT 'Ingeniería Industrial', 30.51, 35.51, 28.47, 33.47 UNION ALL
    SELECT 'Ingeniería Mecánica', 22.68, 27.68, 26.94, 31.94 UNION ALL
    SELECT 'Ingeniería Pesquera', 14.11, 20.00, 24.19, 29.19 UNION ALL
    SELECT 'Ingeniería Química', 16.61, 20.00, 23.36, 28.36
) datos ON cr.`nombre` = datos.`nombre`
SET cr.`puntaje_minimo_historico`    = datos.`c_min`,
    cr.`puntaje_referencial`         = datos.`c_ref`,
    cr.`puntaje_minimo_general`      = datos.`g_min`,
    cr.`puntaje_referencial_general` = datos.`g_ref`;

-- Poblar histórico proceso base '2026-I' (modalidad CEPRE y GENERAL)
INSERT INTO `historico_puntajes_corte` (`proceso`, `modalidad`, `id_carrera`, `puntaje_minimo`, `puntaje_referencial`)
SELECT '2026-I', 'CEPRE', `id_carrera`, `puntaje_minimo_historico`, `puntaje_referencial`
FROM `carreras_referenciales`
ON DUPLICATE KEY UPDATE
    `puntaje_minimo`      = VALUES(`puntaje_minimo`),
    `puntaje_referencial` = VALUES(`puntaje_referencial`);

INSERT INTO `historico_puntajes_corte` (`proceso`, `modalidad`, `id_carrera`, `puntaje_minimo`, `puntaje_referencial`)
SELECT '2026-I', 'GENERAL', `id_carrera`, `puntaje_minimo_general`, `puntaje_referencial_general`
FROM `carreras_referenciales`
ON DUPLICATE KEY UPDATE
    `puntaje_minimo`      = VALUES(`puntaje_minimo`),
    `puntaje_referencial` = VALUES(`puntaje_referencial`);
