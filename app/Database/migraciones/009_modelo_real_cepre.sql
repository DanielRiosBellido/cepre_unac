-- ============================================================================
-- Migración 009: Modelo Real CEPRE-UNAC (Paso 1)
-- Compatible con MariaDB 10.4 (XAMPP) y MariaDB 11.8 (Alwaysdata)
-- Idempotente, sin DEFINER, sin DROP ni TRUNCATE destructivos.
-- ============================================================================

SET NAMES utf8mb4;

-- ----------------------------------------------------------------------------
-- (a) aulas.id_bloque acepta NULL manteniendo su FK fk_aulas_bloque existente
-- ----------------------------------------------------------------------------
ALTER TABLE `aulas`
    MODIFY COLUMN `id_bloque` INT(11) NULL DEFAULT NULL;

-- ----------------------------------------------------------------------------
-- (b) Tabla curso_semanas (contenido unificado por ciclo + curso + modalidad + semana)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `curso_semanas` (
    `id_curso_semana` INT(11) NOT NULL AUTO_INCREMENT,
    `id_ciclo` INT(11) NOT NULL,
    `id_curso` INT(11) NOT NULL,
    `modalidad` ENUM('Presencial','Virtual') NOT NULL DEFAULT 'Presencial',
    `numero_semana` TINYINT UNSIGNED NOT NULL,
    `titulo` VARCHAR(255) NULL DEFAULT NULL,
    `descripcion` TEXT NULL DEFAULT NULL,
    `enlace_video` VARCHAR(500) NULL DEFAULT NULL,
    `publicado` TINYINT(1) NOT NULL DEFAULT 1,
    `actualizado_por` INT(11) NULL DEFAULT NULL,
    `actualizado_en` DATETIME NULL DEFAULT NULL,
    `creado_en` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id_curso_semana`),
    UNIQUE KEY `uk_curso_semana` (`id_ciclo`, `id_curso`, `modalidad`, `numero_semana`),
    KEY `idx_cs_ciclo_curso` (`id_ciclo`, `id_curso`),
    KEY `idx_cs_curso` (`id_curso`),
    KEY `idx_cs_actualizado_por` (`actualizado_por`),
    CONSTRAINT `fk_cs_ciclo` FOREIGN KEY (`id_ciclo`) REFERENCES `ciclos` (`id_ciclo`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_cs_curso` FOREIGN KEY (`id_curso`) REFERENCES `cursos` (`id_curso`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_cs_actualizado_por` FOREIGN KEY (`actualizado_por`) REFERENCES `usuarios` (`id_usuario`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Backfill desde semanas_contenido -> asignaciones -> aulas priorizando la fila más completa
INSERT IGNORE INTO `curso_semanas` (
    `id_ciclo`, `id_curso`, `modalidad`, `numero_semana`,
    `titulo`, `descripcion`, `enlace_video`, `publicado`,
    `actualizado_por`, `actualizado_en`, `creado_en`
)
SELECT
    ranked.`id_ciclo`,
    ranked.`id_curso`,
    ranked.`modalidad`,
    ranked.`numero_semana`,
    ranked.`titulo_tema`,
    ranked.`mensaje_docente`,
    ranked.`enlace_video`,
    1,
    ranked.`id_docente`,
    ranked.`fecha_publicacion`,
    COALESCE(ranked.`fecha_publicacion`, CURRENT_TIMESTAMP)
FROM (
    SELECT
        au.`id_ciclo`,
        a.`id_curso`,
        au.`modalidad`,
        sc.`numero_semana`,
        sc.`titulo_tema`,
        sc.`mensaje_docente`,
        sc.`enlace_video`,
        a.`id_docente`,
        sc.`fecha_publicacion`,
        ROW_NUMBER() OVER (
            PARTITION BY au.`id_ciclo`, a.`id_curso`, au.`modalidad`, sc.`numero_semana`
            ORDER BY (
                (CASE WHEN sc.`titulo_tema` IS NOT NULL AND TRIM(sc.`titulo_tema`) <> '' THEN 1 ELSE 0 END) +
                (CASE WHEN sc.`mensaje_docente` IS NOT NULL AND TRIM(sc.`mensaje_docente`) <> '' THEN 2 ELSE 0 END) +
                (CASE WHEN sc.`enlace_video` IS NOT NULL AND TRIM(sc.`enlace_video`) <> '' THEN 2 ELSE 0 END) +
                (CASE WHEN sc.`archivo_ruta` IS NOT NULL AND TRIM(sc.`archivo_ruta`) <> '' THEN 2 ELSE 0 END) +
                COALESCE((SELECT COUNT(*) FROM `semanas_archivos` sa WHERE sa.`id_contenido` = sc.`id_contenido`), 0) * 3
            ) DESC,
            sc.`fecha_publicacion` DESC,
            sc.`id_contenido` DESC
        ) AS rn
    FROM `semanas_contenido` sc
    INNER JOIN `asignaciones` a ON a.`id_asignacion` = sc.`id_asignacion`
    INNER JOIN `aulas` au ON au.`id_aula` = a.`id_aula`
) ranked
WHERE ranked.rn = 1;

-- ----------------------------------------------------------------------------
-- (c) semanas_archivos y progreso_materiales: columna nullable id_curso_semana + FK + backfill
-- ----------------------------------------------------------------------------
ALTER TABLE `semanas_archivos`
    MODIFY COLUMN `id_contenido` INT(11) NULL DEFAULT NULL,
    ADD COLUMN IF NOT EXISTS `id_curso_semana` INT(11) NULL DEFAULT NULL AFTER `id_contenido`,
    ADD INDEX IF NOT EXISTS `idx_sa_curso_semana` (`id_curso_semana`);

SET @sql_fk_sa := IF(
    (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS
     WHERE CONSTRAINT_SCHEMA = DATABASE()
       AND TABLE_NAME = 'semanas_archivos'
       AND CONSTRAINT_NAME = 'fk_sa_curso_semana') = 0,
    'ALTER TABLE `semanas_archivos` ADD CONSTRAINT `fk_sa_curso_semana` FOREIGN KEY (`id_curso_semana`) REFERENCES `curso_semanas` (`id_curso_semana`) ON DELETE CASCADE ON UPDATE CASCADE',
    'SELECT 1'
);
PREPARE stmt_fk_sa FROM @sql_fk_sa;
EXECUTE stmt_fk_sa;
DEALLOCATE PREPARE stmt_fk_sa;

UPDATE `semanas_archivos` sa
INNER JOIN `semanas_contenido` sc ON sc.`id_contenido` = sa.`id_contenido`
INNER JOIN `asignaciones` a ON a.`id_asignacion` = sc.`id_asignacion`
INNER JOIN `aulas` au ON au.`id_aula` = a.`id_aula`
INNER JOIN `curso_semanas` cs
    ON cs.`id_ciclo` = au.`id_ciclo`
   AND cs.`id_curso` = a.`id_curso`
   AND cs.`modalidad` = au.`modalidad`
   AND cs.`numero_semana` = sc.`numero_semana`
SET sa.`id_curso_semana` = cs.`id_curso_semana`
WHERE sa.`id_curso_semana` IS NULL;

-- Asegurar que archivos legacy en semanas_contenido.archivo_ruta existan en semanas_archivos
INSERT INTO `semanas_archivos` (`id_contenido`, `id_curso_semana`, `nombre_original`, `ruta`, `creado_en`)
SELECT
    sc.`id_contenido`,
    cs.`id_curso_semana`,
    COALESCE(NULLIF(TRIM(sc.`archivo_nombre_original`), ''), SUBSTRING_INDEX(sc.`archivo_ruta`, '/', -1)),
    sc.`archivo_ruta`,
    COALESCE(sc.`fecha_publicacion`, CURRENT_TIMESTAMP)
FROM `semanas_contenido` sc
INNER JOIN `asignaciones` a ON a.`id_asignacion` = sc.`id_asignacion`
INNER JOIN `aulas` au ON au.`id_aula` = a.`id_aula`
INNER JOIN `curso_semanas` cs
    ON cs.`id_ciclo` = au.`id_ciclo`
   AND cs.`id_curso` = a.`id_curso`
   AND cs.`modalidad` = au.`modalidad`
   AND cs.`numero_semana` = sc.`numero_semana`
WHERE sc.`archivo_ruta` IS NOT NULL
  AND TRIM(sc.`archivo_ruta`) <> ''
  AND NOT EXISTS (
      SELECT 1 FROM `semanas_archivos` sa
      WHERE sa.`id_curso_semana` = cs.`id_curso_semana`
        AND sa.`ruta` = sc.`archivo_ruta`
  );

-- progreso_materiales
ALTER TABLE `progreso_materiales`
    MODIFY COLUMN `id_contenido` INT(11) NULL DEFAULT NULL,
    ADD COLUMN IF NOT EXISTS `id_curso_semana` INT(11) NULL DEFAULT NULL AFTER `id_contenido`,
    ADD INDEX IF NOT EXISTS `idx_pm_curso_semana` (`id_curso_semana`),
    ADD UNIQUE KEY IF NOT EXISTS `uk_progreso_est_cs` (`id_estudiante`, `id_curso_semana`);

SET @sql_fk_pm := IF(
    (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS
     WHERE CONSTRAINT_SCHEMA = DATABASE()
       AND TABLE_NAME = 'progreso_materiales'
       AND CONSTRAINT_NAME = 'fk_pm_curso_semana') = 0,
    'ALTER TABLE `progreso_materiales` ADD CONSTRAINT `fk_pm_curso_semana` FOREIGN KEY (`id_curso_semana`) REFERENCES `curso_semanas` (`id_curso_semana`) ON DELETE CASCADE ON UPDATE CASCADE',
    'SELECT 1'
);
PREPARE stmt_fk_pm FROM @sql_fk_pm;
EXECUTE stmt_fk_pm;
DEALLOCATE PREPARE stmt_fk_pm;

-- Backfill en progreso_materiales evitando duplicados (id_estudiante, id_curso_semana)
UPDATE `progreso_materiales` pm
INNER JOIN (
    SELECT
        MIN(pm2.`id_progreso`) AS id_progreso,
        pm2.`id_estudiante`,
        cs.`id_curso_semana`
    FROM `progreso_materiales` pm2
    INNER JOIN `semanas_contenido` sc ON sc.`id_contenido` = pm2.`id_contenido`
    INNER JOIN `asignaciones` a ON a.`id_asignacion` = sc.`id_asignacion`
    INNER JOIN `aulas` au ON au.`id_aula` = a.`id_aula`
    INNER JOIN `curso_semanas` cs
        ON cs.`id_ciclo` = au.`id_ciclo`
       AND cs.`id_curso` = a.`id_curso`
       AND cs.`modalidad` = au.`modalidad`
       AND cs.`numero_semana` = sc.`numero_semana`
    WHERE pm2.`id_curso_semana` IS NULL
      AND NOT EXISTS (
          SELECT 1 FROM `progreso_materiales` pm_ex
          WHERE pm_ex.`id_estudiante` = pm2.`id_estudiante`
            AND pm_ex.`id_curso_semana` = cs.`id_curso_semana`
      )
    GROUP BY pm2.`id_estudiante`, cs.`id_curso_semana`
) mapa ON mapa.`id_progreso` = pm.`id_progreso`
SET pm.`id_curso_semana` = mapa.`id_curso_semana`;

-- ----------------------------------------------------------------------------
-- (d) foro_dudas: contexto por (id_ciclo, id_grupo, id_curso, numero_semana) + soft delete/edición
-- ----------------------------------------------------------------------------
ALTER TABLE `foro_dudas`
    MODIFY COLUMN `id_contenido` INT(11) NULL DEFAULT NULL,
    ADD COLUMN IF NOT EXISTS `id_ciclo` INT(11) NULL DEFAULT NULL AFTER `id_contenido`,
    ADD COLUMN IF NOT EXISTS `id_grupo` INT(11) NULL DEFAULT NULL AFTER `id_ciclo`,
    ADD COLUMN IF NOT EXISTS `id_curso` INT(11) NULL DEFAULT NULL AFTER `id_grupo`,
    ADD COLUMN IF NOT EXISTS `numero_semana` TINYINT UNSIGNED NULL DEFAULT NULL AFTER `id_curso`,
    ADD COLUMN IF NOT EXISTS `id_aula` INT(11) NULL DEFAULT NULL AFTER `numero_semana`,
    ADD COLUMN IF NOT EXISTS `editado_en` DATETIME NULL DEFAULT NULL AFTER `creado_en`,
    ADD COLUMN IF NOT EXISTS `eliminado_en` DATETIME NULL DEFAULT NULL AFTER `editado_en`,
    ADD COLUMN IF NOT EXISTS `eliminado_por` INT(11) NULL DEFAULT NULL AFTER `eliminado_en`,
    ADD INDEX IF NOT EXISTS `idx_foro_dudas_ctx` (`id_ciclo`, `id_grupo`, `id_curso`, `numero_semana`),
    ADD INDEX IF NOT EXISTS `idx_foro_dudas_aula` (`id_aula`);

UPDATE `foro_dudas` fd
INNER JOIN `semanas_contenido` sc ON sc.`id_contenido` = fd.`id_contenido`
INNER JOIN `asignaciones` a ON a.`id_asignacion` = sc.`id_asignacion`
INNER JOIN `aulas` au ON au.`id_aula` = a.`id_aula`
SET
    fd.`id_ciclo`      = au.`id_ciclo`,
    fd.`id_grupo`      = au.`id_grupo`,
    fd.`id_curso`      = a.`id_curso`,
    fd.`numero_semana` = sc.`numero_semana`,
    fd.`id_aula`       = au.`id_aula`
WHERE fd.`id_contenido` IS NOT NULL
  AND fd.`id_ciclo` IS NULL;

-- ----------------------------------------------------------------------------
-- (e) foro_respuestas: edición y eliminación lógica
-- ----------------------------------------------------------------------------
ALTER TABLE `foro_respuestas`
    ADD COLUMN IF NOT EXISTS `editado_en` DATETIME NULL DEFAULT NULL AFTER `creado_en`,
    ADD COLUMN IF NOT EXISTS `eliminado_en` DATETIME NULL DEFAULT NULL AFTER `editado_en`,
    ADD COLUMN IF NOT EXISTS `eliminado_por` INT(11) NULL DEFAULT NULL AFTER `eliminado_en`;

-- ----------------------------------------------------------------------------
-- (f) notas_sumativas: 8 columnas de buenas/malas por área + backfill coherente
--     Topes oficiales: Matemática 30, Ciencias 20, Letras 20, Aptitud 30
-- ----------------------------------------------------------------------------
ALTER TABLE `notas_sumativas`
    ADD COLUMN IF NOT EXISTS `mat_buenas` TINYINT UNSIGNED NULL DEFAULT NULL AFTER `asistio`,
    ADD COLUMN IF NOT EXISTS `mat_malas`  TINYINT UNSIGNED NULL DEFAULT NULL AFTER `mat_buenas`,
    ADD COLUMN IF NOT EXISTS `cie_buenas` TINYINT UNSIGNED NULL DEFAULT NULL AFTER `mat_malas`,
    ADD COLUMN IF NOT EXISTS `cie_malas`  TINYINT UNSIGNED NULL DEFAULT NULL AFTER `cie_buenas`,
    ADD COLUMN IF NOT EXISTS `let_buenas` TINYINT UNSIGNED NULL DEFAULT NULL AFTER `cie_malas`,
    ADD COLUMN IF NOT EXISTS `let_malas`  TINYINT UNSIGNED NULL DEFAULT NULL AFTER `let_buenas`,
    ADD COLUMN IF NOT EXISTS `apt_buenas` TINYINT UNSIGNED NULL DEFAULT NULL AFTER `let_malas`,
    ADD COLUMN IF NOT EXISTS `apt_malas`  TINYINT UNSIGNED NULL DEFAULT NULL AFTER `apt_buenas`;

-- Backfill paso 1: buenas y malas coherentes solo en filas sembradas con asistio = 1 y NULL
UPDATE `notas_sumativas` ns
INNER JOIN (
    SELECT
        ns2.`id_nota_sumativa`,
        LEAST(30, GREATEST(4, ROUND(30 * LEAST(0.94, GREATEST(0.25, ns2.`puntaje_total` / 100.0))))) AS mb,
        LEAST(20, GREATEST(3, ROUND(20 * LEAST(0.94, GREATEST(0.22, (ns2.`puntaje_total` / 100.0) + ((MOD(ns2.`id_estudiante`, 3) - 1) * 0.06)))))) AS cb,
        LEAST(20, GREATEST(3, ROUND(20 * LEAST(0.94, GREATEST(0.22, (ns2.`puntaje_total` / 100.0) - ((MOD(ns2.`id_estudiante`, 3) - 1) * 0.06)))))) AS lb,
        LEAST(30, GREATEST(4, ROUND(30 * LEAST(0.94, GREATEST(0.25, (ns2.`puntaje_total` / 100.0) + 0.03))))) AS ab
    FROM `notas_sumativas` ns2
    WHERE ns2.`asistio` = 1
      AND ns2.`mat_buenas` IS NULL
      AND ns2.`mat_malas`  IS NULL
      AND ns2.`cie_buenas` IS NULL
      AND ns2.`cie_malas`  IS NULL
      AND ns2.`let_buenas` IS NULL
      AND ns2.`let_malas`  IS NULL
      AND ns2.`apt_buenas` IS NULL
      AND ns2.`apt_malas`  IS NULL
) calc ON calc.`id_nota_sumativa` = ns.`id_nota_sumativa`
SET
    ns.`mat_buenas` = calc.mb,
    ns.`mat_malas`  = LEAST(30 - calc.mb, GREATEST(0, ROUND((30 - calc.mb) * 0.35))),
    ns.`cie_buenas` = calc.cb,
    ns.`cie_malas`  = LEAST(20 - calc.cb, GREATEST(0, ROUND((20 - calc.cb) * 0.30))),
    ns.`let_buenas` = calc.lb,
    ns.`let_malas`  = LEAST(20 - calc.lb, GREATEST(0, ROUND((20 - calc.lb) * 0.30))),
    ns.`apt_buenas` = calc.ab,
    ns.`apt_malas`  = LEAST(30 - calc.ab, GREATEST(0, ROUND((30 - calc.ab) * 0.25)));

-- Backfill paso 2: sincronizar puntaje_* según el bloque de la 1ra opción de carrera del estudiante
UPDATE `notas_sumativas` ns
INNER JOIN `evaluaciones_sumativas` es ON es.`id_sumativo` = ns.`id_sumativo`
LEFT JOIN (
    SELECT
        m.`id_estudiante`,
        au.`id_ciclo`,
        COALESCE(cr.`id_bloque`, au.`id_bloque`, 1) AS id_bloque_meta
    FROM `matriculas` m
    INNER JOIN `aulas` au ON au.`id_aula` = m.`id_aula`
    LEFT JOIN `carreras_referenciales` cr ON cr.`id_carrera` = m.`id_carrera_objetivo`
    GROUP BY m.`id_estudiante`, au.`id_ciclo`
) blk ON blk.`id_estudiante` = ns.`id_estudiante` AND blk.`id_ciclo` = es.`id_ciclo`
SET
    ns.`puntaje_matematica` = ROUND(
        (CASE COALESCE(blk.`id_bloque_meta`, 1) WHEN 1 THEN 40.0 ELSE 20.0 END)
        * (ns.`mat_buenas` - 0.25 * ns.`mat_malas`) / 30.0,
        2
    ),
    ns.`puntaje_ciencias` = ROUND(
        (CASE COALESCE(blk.`id_bloque_meta`, 1) WHEN 3 THEN 30.0 ELSE 20.0 END)
        * (ns.`cie_buenas` - 0.25 * ns.`cie_malas`) / 20.0,
        2
    ),
    ns.`puntaje_letras` = ROUND(
        (CASE COALESCE(blk.`id_bloque_meta`, 1) WHEN 2 THEN 40.0 WHEN 3 THEN 30.0 ELSE 20.0 END)
        * (ns.`let_buenas` - 0.25 * ns.`let_malas`) / 20.0,
        2
    ),
    ns.`puntaje_aptitud` = ROUND(
        20.0 * (ns.`apt_buenas` - 0.25 * ns.`apt_malas`) / 30.0,
        2
    ),
    ns.`puntaje_total` = ROUND(
        GREATEST(-25.00, LEAST(100.00,
            (CASE COALESCE(blk.`id_bloque_meta`, 1) WHEN 1 THEN 40.0 ELSE 20.0 END) * (ns.`mat_buenas` - 0.25 * ns.`mat_malas`) / 30.0
            + (CASE COALESCE(blk.`id_bloque_meta`, 1) WHEN 3 THEN 30.0 ELSE 20.0 END) * (ns.`cie_buenas` - 0.25 * ns.`cie_malas`) / 20.0
            + (CASE COALESCE(blk.`id_bloque_meta`, 1) WHEN 2 THEN 40.0 WHEN 3 THEN 30.0 ELSE 20.0 END) * (ns.`let_buenas` - 0.25 * ns.`let_malas`) / 20.0
            + 20.0 * (ns.`apt_buenas` - 0.25 * ns.`apt_malas`) / 30.0
        )),
        2
    )
WHERE ns.`asistio` = 1
  AND ns.`mat_buenas` IS NOT NULL
  AND ns.`mat_malas`  IS NOT NULL
  AND ns.`cie_buenas` IS NOT NULL
  AND ns.`cie_malas`  IS NOT NULL
  AND ns.`let_buenas` IS NOT NULL
  AND ns.`let_malas`  IS NOT NULL
  AND ns.`apt_buenas` IS NOT NULL
  AND ns.`apt_malas`  IS NOT NULL;
