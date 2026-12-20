-- ============================================================================
-- CEPRE-UNAC v6 (Capa 4A): Saneamiento de aulas_fisicas.dependencia
-- Pasa las aulas 101 y 102 (con secciones activas) a 'CEPRE' (aforo 50)
-- y marca 107 y 108 (sin secciones activas) como 'ADMINISTRATIVO'.
-- ============================================================================
SET NAMES utf8mb4;

UPDATE `aulas_fisicas`
SET `dependencia` = 'CEPRE',
    `capacidad_estandar` = 50
WHERE `codigo` IN ('101', '102');

UPDATE `aulas_fisicas` af
SET af.`dependencia` = 'ADMINISTRATIVO'
WHERE af.`codigo` IN ('107', '108')
  AND NOT EXISTS (
      SELECT 1 FROM `aulas` a WHERE a.`id_aula_fisica` = af.`id_aula_fisica`
  );
