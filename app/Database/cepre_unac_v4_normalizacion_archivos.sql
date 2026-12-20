-- ============================================================================
-- CEPRE-UNAC v4: Normalización de nombres de aulas y soporte multi-archivo
-- ============================================================================

-- 1. Normalizar nombres de aulas presenciales usando el código físico real
UPDATE `aulas` a
JOIN `aulas_fisicas` af ON af.id_aula_fisica = a.id_aula_fisica
SET a.nombre = CONCAT('Aula ', af.codigo)
WHERE a.modalidad = 'Presencial';

-- Normalizar nombres de aulas virtuales sin redundar el bloque
UPDATE `aulas` SET `nombre` = 'Sala Virtual 01' WHERE `modalidad` = 'Virtual' AND `nombre` LIKE '%01%';
UPDATE `aulas` SET `nombre` = 'Sala Virtual 02' WHERE `modalidad` = 'Virtual' AND `nombre` LIKE '%02%';
UPDATE `aulas` SET `nombre` = 'Sala Virtual 03' WHERE `modalidad` = 'Virtual' AND `nombre` LIKE '%03%';

-- 2. Tabla semanas_archivos para múltiples materiales por semana
CREATE TABLE IF NOT EXISTS `semanas_archivos` (
    `id_archivo` INT(11) NOT NULL AUTO_INCREMENT,
    `id_contenido` INT(11) NOT NULL,
    `nombre_original` VARCHAR(255) NOT NULL,
    `ruta` VARCHAR(255) NOT NULL,
    `creado_en` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id_archivo`),
    KEY `idx_sa_contenido` (`id_contenido`),
    CONSTRAINT `fk_semanas_archivos_contenido`
        FOREIGN KEY (`id_contenido`) REFERENCES `semanas_contenido` (`id_contenido`)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Migrar archivos previos si existen
INSERT INTO `semanas_archivos` (`id_contenido`, `nombre_original`, `ruta`)
SELECT sc.id_contenido, sc.archivo_nombre_original, sc.archivo_ruta
FROM `semanas_contenido` sc
WHERE sc.archivo_ruta IS NOT NULL AND sc.archivo_ruta <> ''
  AND NOT EXISTS (SELECT 1 FROM `semanas_archivos` sa WHERE sa.id_contenido = sc.id_contenido AND sa.ruta = sc.archivo_ruta);
