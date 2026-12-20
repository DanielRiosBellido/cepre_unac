<?php

namespace App\Libraries;

use Config\Database;

class SumativoMeritoService
{
    private const COLUMNAS_PREGUNTAS = [
        'mat_buenas', 'mat_malas',
        'cie_buenas', 'cie_malas',
        'let_buenas', 'let_malas',
        'apt_buenas', 'apt_malas',
    ];

    /**
     * Indica si una fila de notas_sumativas cuenta con el desglose completo de las 8 columnas.
     */
    public function tieneDetallePreguntas(array $nota): bool
    {
        foreach (self::COLUMNAS_PREGUNTAS as $col) {
            if (!array_key_exists($col, $nota) || $nota[$col] === null || $nota[$col] === '') {
                return false;
            }
        }
        return true;
    }

    /**
     * Calcula dinámicamente los puntajes para los 3 bloques UNAC a partir de las 8 columnas:
     *   neto = buenas - 0.25 * malas
     *   Bloque I:   40*nM/30 + 20*nC/20 + 20*nL/20 + 20*nA/30
     *   Bloque II:  20*nM/30 + 20*nC/20 + 40*nL/20 + 20*nA/30
     *   Bloque III: 20*nM/30 + 30*nC/20 + 30*nL/20 + 20*nA/30
     * Redondeo a 2 decimales, rango [-25.00, 100.00].
     * Si las 8 columnas son NULL usa fallback a puntaje_total legacy.
     */
    public function calcularPuntajesBloques(array $nota): array
    {
        $asistio = (int) ($nota['asistio'] ?? 1);
        if ($asistio !== 1) {
            return [
                'dinamico'   => false,
                'bloque_1'   => 0.00,
                'bloque_2'   => 0.00,
                'bloque_3'   => 0.00,
                'por_bloque' => [1 => 0.00, 2 => 0.00, 3 => 0.00],
                'areas_por_bloque' => [
                    1 => ['mat' => 0.00, 'cie' => 0.00, 'let' => 0.00, 'apt' => 0.00],
                    2 => ['mat' => 0.00, 'cie' => 0.00, 'let' => 0.00, 'apt' => 0.00],
                    3 => ['mat' => 0.00, 'cie' => 0.00, 'let' => 0.00, 'apt' => 0.00],
                ],
                'preguntas'  => null,
            ];
        }

        if ($this->tieneDetallePreguntas($nota)) {
            $mb = (int) $nota['mat_buenas'];
            $mm = (int) $nota['mat_malas'];
            $cb = (int) $nota['cie_buenas'];
            $cm = (int) $nota['cie_malas'];
            $lb = (int) $nota['let_buenas'];
            $lm = (int) $nota['let_malas'];
            $ab = (int) $nota['apt_buenas'];
            $am = (int) $nota['apt_malas'];

            $nM = $mb - 0.25 * $mm;
            $nC = $cb - 0.25 * $cm;
            $nL = $lb - 0.25 * $lm;
            $nA = $ab - 0.25 * $am;

            $clamp = static fn(float $v): float => max(-25.00, min(100.00, round($v, 2)));

            $b1 = $clamp(40.0 * $nM / 30.0 + 20.0 * $nC / 20.0 + 20.0 * $nL / 20.0 + 20.0 * $nA / 30.0);
            $b2 = $clamp(20.0 * $nM / 30.0 + 20.0 * $nC / 20.0 + 40.0 * $nL / 20.0 + 20.0 * $nA / 30.0);
            $b3 = $clamp(20.0 * $nM / 30.0 + 30.0 * $nC / 20.0 + 30.0 * $nL / 20.0 + 20.0 * $nA / 30.0);

            return [
                'dinamico'   => true,
                'bloque_1'   => $b1,
                'bloque_2'   => $b2,
                'bloque_3'   => $b3,
                'por_bloque' => [1 => $b1, 2 => $b2, 3 => $b3],
                'areas_por_bloque' => [
                    1 => [
                        'mat' => round(40.0 * $nM / 30.0, 2),
                        'cie' => round(20.0 * $nC / 20.0, 2),
                        'let' => round(20.0 * $nL / 20.0, 2),
                        'apt' => round(20.0 * $nA / 30.0, 2),
                    ],
                    2 => [
                        'mat' => round(20.0 * $nM / 30.0, 2),
                        'cie' => round(20.0 * $nC / 20.0, 2),
                        'let' => round(40.0 * $nL / 20.0, 2),
                        'apt' => round(20.0 * $nA / 30.0, 2),
                    ],
                    3 => [
                        'mat' => round(20.0 * $nM / 30.0, 2),
                        'cie' => round(30.0 * $nC / 20.0, 2),
                        'let' => round(30.0 * $nL / 20.0, 2),
                        'apt' => round(20.0 * $nA / 30.0, 2),
                    ],
                ],
                'preguntas' => [
                    'mat' => ['b' => $mb, 'm' => $mm, 'bl' => max(0, 30 - $mb - $mm)],
                    'cie' => ['b' => $cb, 'm' => $cm, 'bl' => max(0, 20 - $cb - $cm)],
                    'let' => ['b' => $lb, 'm' => $lm, 'bl' => max(0, 20 - $lb - $lm)],
                    'apt' => ['b' => $ab, 'm' => $am, 'bl' => max(0, 30 - $ab - $am)],
                ],
            ];
        }

        // Fallback legacy cuando las 8 columnas son NULL
        $legacy = max(-25.00, min(100.00, round((float) ($nota['puntaje_total'] ?? 0.00), 2)));
        $areasLegacy = [
            'mat' => round((float) ($nota['puntaje_matematica'] ?? 0.00), 2),
            'cie' => round((float) ($nota['puntaje_ciencias'] ?? 0.00), 2),
            'let' => round((float) ($nota['puntaje_letras'] ?? 0.00), 2),
            'apt' => round((float) ($nota['puntaje_aptitud'] ?? 0.00), 2),
        ];

        return [
            'dinamico'         => false,
            'bloque_1'         => $legacy,
            'bloque_2'         => $legacy,
            'bloque_3'         => $legacy,
            'por_bloque'       => [1 => $legacy, 2 => $legacy, 3 => $legacy],
            'areas_por_bloque' => [1 => $areasLegacy, 2 => $areasLegacy, 3 => $areasLegacy],
            'preguntas'        => null,
        ];
    }

    /**
     * Devuelve el puntaje de un examen para el bloque indicado (1, 2 o 3).
     */
    public function obtenerPuntajePorBloque(array $nota, int $idBloque): float
    {
        $calc = $this->calcularPuntajesBloques($nota);
        return $calc['por_bloque'][$idBloque] ?? $calc['por_bloque'][1];
    }

    /**
     * Calcula la Nota Final ponderada (10% / 20% / 30% / 40%) redondeada a 2 decimales.
     */
    public function calcularNotaFinal(float $e1, float $e2, float $e3, float $e4): float
    {
        return round(0.10 * $e1 + 0.20 * $e2 + 0.30 * $e3 + 0.40 * $e4, 2);
    }

    /**
     * Calcula el Cuadro de Mérito Oficial de un ciclo Regular con ingreso_directo = 1.
     * Fórmula oficial: NF = ROUND(0.10*E1 + 0.20*E2 + 0.30*E3 + 0.40*E4, 2)
     * Adjudicación: 1) id_carrera_objetivo (1ra opción), 2) id_carrera_segunda_opcion del mismo bloque.
     */
    public function calcularPorCiclo(int $idCiclo, bool $soloPublicados = true): array
    {
        $db = Database::connect();

        $ciclo = $db->table('ciclos')->where('id_ciclo', $idCiclo)->get()->getRowArray();
        if (!$ciclo || (int) $ciclo['ingreso_directo'] !== 1) {
            return [
                'ciclo'        => $ciclo,
                'valido'       => false,
                'evaluaciones' => [],
                'vacantes'     => [],
                'filas'        => [],
            ];
        }

        // 1. Evaluaciones sumativas del ciclo
        $evalBuilder = $db->table('evaluaciones_sumativas')
            ->where('id_ciclo', $idCiclo)
            ->orderBy('numero_examen', 'ASC')
            ->orderBy('id_grupo', 'ASC');
        if ($soloPublicados) {
            $evalBuilder->where('publicado', 1);
        }
        $evaluaciones = $evalBuilder->get()->getResultArray();

        $idsSumativos = array_map('intval', array_column($evaluaciones, 'id_sumativo'));
        $notasMapa    = [];
        if (!empty($idsSumativos)) {
            $notasRaw = $db->table('notas_sumativas ns')
                ->select('ns.*, es.numero_examen, es.id_grupo AS eval_id_grupo')
                ->join('evaluaciones_sumativas es', 'es.id_sumativo = ns.id_sumativo')
                ->whereIn('ns.id_sumativo', $idsSumativos)
                ->get()->getResultArray();

            foreach ($notasRaw as $nr) {
                $idEst = (int) $nr['id_estudiante'];
                $numEx = (int) $nr['numero_examen'];
                $calc  = $this->calcularPuntajesBloques($nr);

                // Si ya existe nota, priorizar la evaluación específica del grupo frente a NULL
                if (!isset($notasMapa[$idEst][$numEx]) || !empty($nr['eval_id_grupo'])) {
                    $notasMapa[$idEst][$numEx] = [
                        'asistio'    => (int) $nr['asistio'],
                        'por_bloque' => $calc['por_bloque'],
                        'dinamico'   => $calc['dinamico'],
                        'raw'        => $nr,
                    ];
                }
            }
        }

        // 2. Vacantes por carrera en el ciclo (por defecto 30)
        $carreras = $db->table('carreras_referenciales cr')
            ->select('cr.*, b.nombre AS bloque_nombre')
            ->join('bloques_academicos b', 'b.id_bloque = cr.id_bloque')
            ->orderBy('cr.id_bloque', 'ASC')
            ->orderBy('cr.nombre', 'ASC')
            ->get()->getResultArray();

        $bloquesNombres = [];
        foreach ($db->table('bloques_academicos')->get()->getResultArray() as $bRow) {
            $bloquesNombres[(int) $bRow['id_bloque']] = $bRow['nombre'];
        }

        $vacantesRaw = $db->table('vacantes_ciclo')->where('id_ciclo', $idCiclo)->get()->getResultArray();
        $vacantesCfg = [];
        foreach ($vacantesRaw as $v) {
            $vacantesCfg[(int) $v['id_carrera']] = (int) $v['cantidad_vacantes'];
        }

        $carrerasInfo     = [];
        $vacantesInicial  = [];
        $vacantesRestante = [];
        foreach ($carreras as $car) {
            $idC                    = (int) $car['id_carrera'];
            $cant                   = $vacantesCfg[$idC] ?? 30;
            $carrerasInfo[$idC]     = $car;
            $vacantesInicial[$idC]  = $cant;
            $vacantesRestante[$idC] = $cant;
        }

        // 3. Estudiantes matriculados en el ciclo (aulas.id_bloque puede ser NULL -> se prioriza bloque de carrera 1ra opción)
        $estudiantes = $db->table('matriculas m')
            ->select('
                u.id_usuario,
                u.dni,
                u.nombres,
                u.apellidos,
                a.id_aula,
                a.nombre AS aula_nombre,
                a.id_bloque AS aula_id_bloque,
                COALESCE(g.nombre, "Sin grupo") AS grupo_nombre,
                m.id_carrera_objetivo,
                m.id_carrera_segunda_opcion
            ')
            ->join('usuarios u', 'u.id_usuario = m.id_estudiante')
            ->join('aulas a', 'a.id_aula = m.id_aula')
            ->join('grupos_ciclo g', 'g.id_grupo = a.id_grupo', 'left')
            ->where(['a.id_ciclo' => $idCiclo, 'u.id_rol' => 3, 'u.estado' => 1])
            ->groupBy('u.id_usuario')
            ->get()->getResultArray();

        $filas = [];
        foreach ($estudiantes as $est) {
            $idEst = (int) $est['id_usuario'];
            $idC1  = !empty($est['id_carrera_objetivo']) ? (int) $est['id_carrera_objetivo'] : null;
            $idC2  = !empty($est['id_carrera_segunda_opcion']) ? (int) $est['id_carrera_segunda_opcion'] : null;

            $idBloqueEst = ($idC1 && isset($carrerasInfo[$idC1]))
                ? (int) $carrerasInfo[$idC1]['id_bloque']
                : (!empty($est['aula_id_bloque']) ? (int) $est['aula_id_bloque'] : 1);

            $e1 = $notasMapa[$idEst][1]['por_bloque'][$idBloqueEst] ?? 0.00;
            $e2 = $notasMapa[$idEst][2]['por_bloque'][$idBloqueEst] ?? 0.00;
            $e3 = $notasMapa[$idEst][3]['por_bloque'][$idBloqueEst] ?? 0.00;
            $e4 = $notasMapa[$idEst][4]['por_bloque'][$idBloqueEst] ?? 0.00;
            $nf = $this->calcularNotaFinal($e1, $e2, $e3, $e4);

            $nfPorBloque = [];
            foreach ([1, 2, 3] as $bId) {
                $nfPorBloque[$bId] = $this->calcularNotaFinal(
                    $notasMapa[$idEst][1]['por_bloque'][$bId] ?? 0.00,
                    $notasMapa[$idEst][2]['por_bloque'][$bId] ?? 0.00,
                    $notasMapa[$idEst][3]['por_bloque'][$bId] ?? 0.00,
                    $notasMapa[$idEst][4]['por_bloque'][$bId] ?? 0.00
                );
            }

            $filas[] = [
                'id_estudiante'           => $idEst,
                'dni'                     => $est['dni'],
                'apellidos'               => $est['apellidos'],
                'nombres'                 => $est['nombres'],
                'nombre_completo'         => $est['apellidos'] . ', ' . $est['nombres'],
                'id_bloque'               => $idBloqueEst,
                'bloque_nombre'           => $bloquesNombres[$idBloqueEst] ?? 'Bloque ' . $idBloqueEst,
                'grupo_nombre'            => $est['grupo_nombre'],
                'aula_nombre'             => $est['aula_nombre'],
                'id_carrera_1'            => $idC1,
                'carrera_1_nombre'        => $idC1 && isset($carrerasInfo[$idC1]) ? $carrerasInfo[$idC1]['nombre'] : 'Sin definir',
                'id_carrera_2'            => $idC2,
                'carrera_2_nombre'        => $idC2 && isset($carrerasInfo[$idC2]) ? $carrerasInfo[$idC2]['nombre'] : null,
                'carrera_2_bloque'        => $idC2 && isset($carrerasInfo[$idC2]) ? (int) $carrerasInfo[$idC2]['id_bloque'] : null,
                'e1'                      => $e1,
                'e2'                      => $e2,
                'e3'                      => $e3,
                'e4'                      => $e4,
                'e1_asistio'              => $notasMapa[$idEst][1]['asistio'] ?? null,
                'e2_asistio'              => $notasMapa[$idEst][2]['asistio'] ?? null,
                'e3_asistio'              => $notasMapa[$idEst][3]['asistio'] ?? null,
                'e4_asistio'              => $notasMapa[$idEst][4]['asistio'] ?? null,
                'nf'                      => $nf,
                'nf_por_bloque'           => $nfPorBloque,
                'estado_ingreso'          => 'NO ALCANZÓ VACANTE',
                'carrera_ingreso_id'      => null,
                'carrera_ingreso_nombre'  => null,
                'puesto_general'          => 0,
                'puesto_carrera_1'        => null,
                'total_postulantes_c1'    => 0,
                'puesto_carrera_2'        => null,
                'total_postulantes_c2'    => 0,
            ];
        }

        // Ordenar por Nota Final descendente (desempate E4, E3, E2, E1, apellidos)
        usort($filas, static function (array $a, array $b): int {
            foreach (['nf', 'e4', 'e3', 'e2', 'e1'] as $campo) {
                if ($a[$campo] !== $b[$campo]) {
                    return $b[$campo] <=> $a[$campo];
                }
            }
            return strcmp($a['apellidos'], $b['apellidos']);
        });

        // Conteo y ranking por 1ra y 2da opción de carrera
        $conteoC1 = [];
        $conteoC2 = [];
        foreach ($filas as &$f) {
            if ($f['id_carrera_1']) {
                $c1 = $f['id_carrera_1'];
                $conteoC1[$c1] = ($conteoC1[$c1] ?? 0) + 1;
                $f['puesto_carrera_1'] = $conteoC1[$c1];
            }
            if ($f['id_carrera_2'] && $f['carrera_2_bloque'] === $f['id_bloque']) {
                $c2 = $f['id_carrera_2'];
                $conteoC2[$c2] = ($conteoC2[$c2] ?? 0) + 1;
                $f['puesto_carrera_2'] = $conteoC2[$c2];
            }
        }
        unset($f);

        foreach ($filas as $idx => &$f) {
            $f['puesto_general'] = $idx + 1;
            if ($f['id_carrera_1']) {
                $f['total_postulantes_c1'] = $conteoC1[$f['id_carrera_1']] ?? 0;
            }
            if ($f['id_carrera_2'] && $f['carrera_2_bloque'] === $f['id_bloque']) {
                $f['total_postulantes_c2'] = $conteoC2[$f['id_carrera_2']] ?? 0;
            }
        }
        unset($f);

        // Pasada 1: Adjudicación por 1ra opción (id_carrera_objetivo)
        foreach ($filas as &$f) {
            $c1 = $f['id_carrera_1'];
            if ($f['nf'] > 0 && $c1 !== null && ($vacantesRestante[$c1] ?? 0) > 0) {
                $vacantesRestante[$c1]--;
                $f['estado_ingreso']         = 'INGRESÓ (1ra Opción)';
                $f['carrera_ingreso_id']     = $c1;
                $f['carrera_ingreso_nombre'] = $f['carrera_1_nombre'];
            }
        }
        unset($f);

        // Pasada 2: Cupos sobrantes por 2da opción del mismo bloque
        foreach ($filas as &$f) {
            if ($f['carrera_ingreso_id'] !== null) {
                continue;
            }
            $c2 = $f['id_carrera_2'];
            if (
                $f['nf'] > 0
                && $c2 !== null
                && $f['carrera_2_bloque'] === $f['id_bloque']
                && ($vacantesRestante[$c2] ?? 0) > 0
            ) {
                $vacantesRestante[$c2]--;
                $f['estado_ingreso']         = 'INGRESÓ (2da Opción)';
                $f['carrera_ingreso_id']     = $c2;
                $f['carrera_ingreso_nombre'] = $f['carrera_2_nombre'];
            }
        }
        unset($f);

        return [
            'ciclo'             => $ciclo,
            'valido'            => true,
            'evaluaciones'      => $evaluaciones,
            'vacantes_inicial'  => $vacantesInicial,
            'vacantes_restante' => $vacantesRestante,
            'carreras_info'     => $carrerasInfo,
            'filas'             => $filas,
        ];
    }
}
