<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Libraries\SumativoMeritoService;
use Config\Database;

class SumativoController extends BaseController
{
    private const PESOS_OFICIALES = [
        1 => 10.00,
        2 => 20.00,
        3 => 30.00,
        4 => 40.00,
    ];

    public function index()
    {
        $db = Database::connect();

        $ciclos = $db->table('ciclos')
            ->where(['activo' => 1, 'ingreso_directo' => 1])
            ->orderBy('id_ciclo', 'ASC')
            ->get()->getResultArray();

        $grupos = $db->table('grupos_ciclo g')
            ->select('g.*')
            ->join('ciclos c', 'c.id_ciclo = g.id_ciclo')
            ->where(['c.activo' => 1, 'c.ingreso_directo' => 1, 'g.activo' => 1])
            ->orderBy('g.id_ciclo', 'ASC')
            ->orderBy('g.id_grupo', 'ASC')
            ->get()->getResultArray();

        $sumativos = $db->table('evaluaciones_sumativas es')
            ->select('
                es.*,
                c.nombre AS ciclo_nombre,
                COALESCE(g.nombre, "Común (Todos los grupos)") AS grupo_nombre,
                (SELECT COUNT(*) FROM notas_sumativas ns WHERE ns.id_sumativo = es.id_sumativo) AS total_notas,
                (SELECT COUNT(*) FROM notas_sumativas ns WHERE ns.id_sumativo = es.id_sumativo AND ns.asistio = 1) AS total_asistentes
            ')
            ->join('ciclos c', 'c.id_ciclo = es.id_ciclo')
            ->join('grupos_ciclo g', 'g.id_grupo = es.id_grupo', 'left')
            ->orderBy('es.id_ciclo', 'ASC')
            ->orderBy('es.numero_examen', 'ASC')
            ->orderBy('es.id_grupo', 'ASC')
            ->get()->getResultArray();

        return view('admin/gestion_sumativos', [
            'ciclos'    => $ciclos,
            'grupos'    => $grupos,
            'sumativos' => $sumativos,
        ]);
    }

    public function crear()
    {
        $reglas = [
            'id_ciclo'            => 'required|is_natural_no_zero',
            'id_grupo'            => 'permit_empty|is_natural_no_zero',
            'numero_examen'       => 'required|integer|greater_than_equal_to[1]|less_than_equal_to[4]',
            'nombre'              => 'required|min_length[3]|max_length[100]',
            'fecha_examen'        => 'required|valid_date',
            'entidad_responsable' => 'required|in_list[CEPRE,ADMISION]',
        ];

        if (!$this->validate($reglas)) {
            return redirect()->back()->withInput()->with('error', 'Verifica los datos del examen sumativo.');
        }

        $idCiclo  = (int) $this->request->getPost('id_ciclo');
        $idGrupo  = $this->request->getPost('id_grupo') ? (int) $this->request->getPost('id_grupo') : null;
        $numEx    = (int) $this->request->getPost('numero_examen');
        $entidad  = (string) $this->request->getPost('entidad_responsable');
        $peso     = self::PESOS_OFICIALES[$numEx] ?? 10.00;

        $db    = Database::connect();
        $ciclo = $db->table('ciclos')->where(['id_ciclo' => $idCiclo, 'ingreso_directo' => 1])->get()->getRowArray();
        if (!$ciclo) {
            return redirect()->back()->withInput()->with('error', 'Solo los ciclos con ingreso directo pueden registrar exámenes sumativos.');
        }

        if ($idGrupo !== null) {
            $grpValido = $db->table('grupos_ciclo')->where(['id_grupo' => $idGrupo, 'id_ciclo' => $idCiclo])->countAllResults();
            if ($grpValido === 0) {
                return redirect()->back()->withInput()->with('error', 'El grupo seleccionado no pertenece al ciclo.');
            }
        }

        $dupBuilder = $db->table('evaluaciones_sumativas')
            ->where(['id_ciclo' => $idCiclo, 'numero_examen' => $numEx]);
        if ($idGrupo === null) {
            $dupBuilder->where('id_grupo IS NULL', null, false);
        } else {
            $dupBuilder->where('id_grupo', $idGrupo);
        }
        if ($dupBuilder->countAllResults() > 0) {
            return redirect()->back()->withInput()->with('error', "Ya existe el Examen #{$numEx} para ese ciclo/grupo.");
        }

        // Garantizar vacantes por defecto si el ciclo aún no las tiene
        $tieneVacantes = $db->table('vacantes_ciclo')->where('id_ciclo', $idCiclo)->countAllResults();
        if ($tieneVacantes === 0) {
            $db->query(
                'INSERT IGNORE INTO vacantes_ciclo (id_ciclo, id_carrera, cantidad_vacantes) SELECT ?, id_carrera, 30 FROM carreras_referenciales',
                [$idCiclo]
            );
        }

        $db->table('evaluaciones_sumativas')->insert([
            'id_ciclo'            => $idCiclo,
            'id_grupo'            => $idGrupo,
            'numero_examen'       => $numEx,
            'nombre'              => trim((string) $this->request->getPost('nombre')),
            'peso_porcentaje'     => $peso,
            'fecha_examen'        => (string) $this->request->getPost('fecha_examen'),
            'entidad_responsable' => $entidad,
            'publicado'           => 0,
        ]);

        return redirect()->to('/admin/sumativos')->with('mensaje', "Examen sumativo #{$numEx} ({$peso}%) creado correctamente.");
    }

    public function plantillaCsv()
    {
        $lineas = [
            ['DNI', 'ASISTIO', 'MAT_BUENAS', 'MAT_MALAS', 'CIE_BUENAS', 'CIE_MALAS', 'LET_BUENAS', 'LET_MALAS', 'APT_BUENAS', 'APT_MALAS'],
            ['33333333', '1', '24', '3', '15', '2', '14', '3', '23', '4'],
            ['30000001', '1', '20', '4', '13', '3', '16', '2', '21', '3'],
            ['30000002', '0', '0', '0', '0', '0', '0', '0', '0', '0'],
        ];

        $csv = "\xEF\xBB\xBF";
        foreach ($lineas as $fila) {
            $csv .= implode(';', $fila) . "\r\n";
        }

        return $this->response
            ->setHeader('Content-Type', 'text/csv; charset=UTF-8')
            ->setHeader('Content-Disposition', 'attachment; filename="plantilla_notas_sumativos_cepre.csv"')
            ->setBody($csv);
    }

    public function importarCsv()
    {
        $reglas = [
            'id_sumativo' => 'required|is_natural_no_zero',
            'archivo_csv' => 'uploaded[archivo_csv]|ext_in[archivo_csv,csv]|max_size[archivo_csv,2048]',
        ];

        if (!$this->validate($reglas)) {
            return redirect()->back()->with('error', 'Selecciona un examen sumativo y un archivo .CSV válido (máx. 2MB).');
        }

        $idSumativo = (int) $this->request->getPost('id_sumativo');
        $archivo    = $this->request->getFile('archivo_csv');
        $db         = Database::connect();
        $service    = new SumativoMeritoService();

        $sumativo = $db->table('evaluaciones_sumativas')->where('id_sumativo', $idSumativo)->get()->getRowArray();
        if (!$sumativo) {
            return redirect()->back()->with('error', 'Examen sumativo no encontrado.');
        }

        // Indexar estudiantes matriculados en el ciclo (y grupo si aplica) por DNI junto a su bloque por 1ra opción
        $estBuilder = $db->table('matriculas m')
            ->select('u.id_usuario, u.dni, cr.id_bloque AS bloque_carrera, a.id_bloque AS bloque_aula')
            ->join('usuarios u', 'u.id_usuario = m.id_estudiante')
            ->join('aulas a', 'a.id_aula = m.id_aula')
            ->join('carreras_referenciales cr', 'cr.id_carrera = m.id_carrera_objetivo', 'left')
            ->where(['a.id_ciclo' => (int) $sumativo['id_ciclo'], 'u.id_rol' => 3, 'u.estado' => 1]);

        if (!empty($sumativo['id_grupo'])) {
            $estBuilder->where('a.id_grupo', (int) $sumativo['id_grupo']);
        }

        $mapaDni = [];
        foreach ($estBuilder->get()->getResultArray() as $est) {
            $idBloque = !empty($est['bloque_carrera'])
                ? (int) $est['bloque_carrera']
                : (!empty($est['bloque_aula']) ? (int) $est['bloque_aula'] : 1);
            $mapaDni[$est['dni']] = [
                'id_usuario' => (int) $est['id_usuario'],
                'id_bloque'  => $idBloque,
            ];
        }

        $handle         = fopen($archivo->getTempName(), 'r');
        $fila           = 0;
        $importados     = 0;
        $omitidos       = 0;
        $esFormato8Cols = true;

        $db->transStart();
        while (($datos = fgetcsv($handle, 1000, ';')) !== false) {
            $fila++;
            if ($fila === 1) {
                $cabNorm = array_map(
                    static fn($v) => mb_strtolower(trim((string) preg_replace('/^\xEF\xBB\xBF/', '', (string) $v)), 'UTF-8'),
                    $datos
                );
                $esFormato8Cols = in_array('mat_buenas', $cabNorm, true) || count($cabNorm) >= 10;
                continue;
            }

            $dniCrudo = preg_replace('/^\xEF\xBB\xBF/', '', trim((string) ($datos[0] ?? '')));
            $dni      = $dniCrudo !== '' ? str_pad($dniCrudo, 8, '0', STR_PAD_LEFT) : '';
            if (!preg_match('/^\d{8}$/', $dni) || !isset($mapaDni[$dni])) {
                $omitidos++;
                continue;
            }

            $idEstudiante = $mapaDni[$dni]['id_usuario'];
            $idBloqueEst  = $mapaDni[$dni]['id_bloque'];
            $asistio      = ((int) trim((string) ($datos[1] ?? '1'))) === 0 ? 0 : 1;

            if ($esFormato8Cols) {
                if ($asistio === 0) {
                    $mb = $mm = $cb = $cm = $lb = $lm = $ab = $am = 0;
                    $mat = $cie = $let = $apt = $total = 0.00;
                } else {
                    $raws = [];
                    for ($idx = 2; $idx <= 9; $idx++) {
                        $valStr = trim((string) ($datos[$idx] ?? ''));
                        if ($valStr === '' || !preg_match('/^\d+$/', $valStr)) {
                            $raws = null;
                            break;
                        }
                        $raws[] = (int) $valStr;
                    }

                    if ($raws === null) {
                        $omitidos++;
                        continue;
                    }

                    [$mb, $mm, $cb, $cm, $lb, $lm, $ab, $am] = $raws;

                    // Validar topes oficiales UNAC: Mat <= 30, Cie <= 20, Let <= 20, Apt <= 30
                    if (($mb + $mm) > 30 || ($cb + $cm) > 20 || ($lb + $lm) > 20 || ($ab + $am) > 30) {
                        $omitidos++;
                        continue;
                    }

                    $calc = $service->calcularPuntajesBloques([
                        'asistio'    => 1,
                        'mat_buenas' => $mb, 'mat_malas' => $mm,
                        'cie_buenas' => $cb, 'cie_malas' => $cm,
                        'let_buenas' => $lb, 'let_malas' => $lm,
                        'apt_buenas' => $ab, 'apt_malas' => $am,
                    ]);

                    $areas = $calc['areas_por_bloque'][$idBloqueEst] ?? $calc['areas_por_bloque'][1];
                    $mat   = $areas['mat'];
                    $cie   = $areas['cie'];
                    $let   = $areas['let'];
                    $apt   = $areas['apt'];
                    $total = $calc['por_bloque'][$idBloqueEst] ?? $calc['por_bloque'][1];
                }

                $payload = [
                    'id_sumativo'        => $idSumativo,
                    'id_estudiante'      => $idEstudiante,
                    'mat_buenas'         => $mb,
                    'mat_malas'          => $mm,
                    'cie_buenas'         => $cb,
                    'cie_malas'          => $cm,
                    'let_buenas'         => $lb,
                    'let_malas'          => $lm,
                    'apt_buenas'         => $ab,
                    'apt_malas'          => $am,
                    'puntaje_matematica' => $mat,
                    'puntaje_ciencias'   => $cie,
                    'puntaje_letras'     => $let,
                    'puntaje_aptitud'    => $apt,
                    'puntaje_total'      => $total,
                    'asistio'            => $asistio,
                ];
            } else {
                // Compatibilidad con CSV legacy (DNI;ASISTIO;MATEMATICA;CIENCIAS;LETRAS;APTITUD;TOTAL)
                if ($asistio === 0) {
                    $mat = $cie = $let = $apt = $total = 0.00;
                } else {
                    $mat      = max(0.00, (float) str_replace(',', '.', trim((string) ($datos[2] ?? '0'))));
                    $cie      = max(0.00, (float) str_replace(',', '.', trim((string) ($datos[3] ?? '0'))));
                    $let      = max(0.00, (float) str_replace(',', '.', trim((string) ($datos[4] ?? '0'))));
                    $apt      = max(0.00, (float) str_replace(',', '.', trim((string) ($datos[5] ?? '0'))));
                    $totalRaw = trim((string) ($datos[6] ?? ''));
                    $total    = ($totalRaw !== '')
                        ? max(0.00, round((float) str_replace(',', '.', $totalRaw), 2))
                        : round($mat + $cie + $let + $apt, 2);
                }

                $payload = [
                    'id_sumativo'        => $idSumativo,
                    'id_estudiante'      => $idEstudiante,
                    'mat_buenas'         => null,
                    'mat_malas'          => null,
                    'cie_buenas'         => null,
                    'cie_malas'          => null,
                    'let_buenas'         => null,
                    'let_malas'          => null,
                    'apt_buenas'         => null,
                    'apt_malas'          => null,
                    'puntaje_matematica' => $mat,
                    'puntaje_ciencias'   => $cie,
                    'puntaje_letras'     => $let,
                    'puntaje_aptitud'    => $apt,
                    'puntaje_total'      => $total,
                    'asistio'            => $asistio,
                ];
            }

            $existente = $db->table('notas_sumativas')
                ->where(['id_sumativo' => $idSumativo, 'id_estudiante' => $idEstudiante])
                ->get()->getRowArray();

            if ($existente) {
                $db->table('notas_sumativas')->where('id_nota_sumativa', $existente['id_nota_sumativa'])->update($payload);
            } else {
                $db->table('notas_sumativas')->insert($payload);
            }
            $importados++;
        }
        fclose($handle);
        $db->transComplete();

        if ($db->transStatus() === false) {
            return redirect()->back()->with('error', 'Error de base de datos durante la importación de notas.');
        }

        return redirect()->to('/admin/sumativos')->with(
            'mensaje',
            "Importación completada en '{$sumativo['nombre']}': {$importados} nota(s) registradas/actualizadas ({$omitidos} omitidas)."
        );
    }

    public function publicar(int $idSumativo)
    {
        $db       = Database::connect();
        $sumativo = $db->table('evaluaciones_sumativas')->where('id_sumativo', $idSumativo)->get()->getRowArray();

        if (!$sumativo) {
            return redirect()->to('/admin/sumativos')->with('error', 'Examen sumativo no encontrado.');
        }

        $nuevoEstado = ((int) $sumativo['publicado'] === 1) ? 0 : 1;
        $db->table('evaluaciones_sumativas')->where('id_sumativo', $idSumativo)->update(['publicado' => $nuevoEstado]);

        $msg = $nuevoEstado === 1 ? 'Resultados publicados oficialmente.' : 'Resultados ocultados (borrador).';
        return redirect()->to('/admin/sumativos')->with('mensaje', $msg);
    }

    public function merito(int $idCiclo)
    {
        $service   = new SumativoMeritoService();
        $resultado = $service->calcularPorCiclo($idCiclo, true);

        if (!$resultado['valido']) {
            return redirect()->to('/admin/sumativos')->with('error', 'Ciclo no válido o sin ingreso directo habilitado.');
        }

        $db      = Database::connect();
        $bloques = $db->table('bloques_academicos')->orderBy('id_bloque', 'ASC')->get()->getResultArray();
        $bloquesMapa = [];
        foreach ($bloques as $bRow) {
            $bloquesMapa[(int) $bRow['id_bloque']] = $bRow['nombre'];
        }

        // Todos los exámenes sumativos registrados en este ciclo para el selector de vista
        $sumativosCiclo = $db->table('evaluaciones_sumativas')
            ->where('id_ciclo', $idCiclo)
            ->orderBy('numero_examen', 'ASC')
            ->orderBy('id_grupo', 'ASC')
            ->get()->getResultArray();

        $idBloque      = (int) ($this->request->getGet('bloque') ?: 0);
        $idCarrera     = (int) ($this->request->getGet('carrera') ?: 0);
        $idSumativoSel = (int) ($this->request->getGet('sumativo') ?: 0);

        $sumativoActual = null;
        if ($idSumativoSel > 0) {
            foreach ($sumativosCiclo as $sc) {
                if ((int) $sc['id_sumativo'] === $idSumativoSel) {
                    $sumativoActual = $sc;
                    break;
                }
            }
            if (!$sumativoActual) {
                $idSumativoSel = 0;
            }
        }

        // ====================================================================
        // MODO EXAMEN INDIVIDUAL (?sumativo=<id>)
        // ====================================================================
        if ($sumativoActual !== null) {
            $estBuilder = $db->table('matriculas m')
                ->select('
                    u.id_usuario,
                    u.dni,
                    u.nombres,
                    u.apellidos,
                    a.nombre AS aula_nombre,
                    a.modalidad,
                    a.id_bloque AS aula_id_bloque,
                    af.codigo AS codigo_fisico,
                    COALESCE(g.nombre, "Sin grupo") AS grupo_nombre,
                    m.id_carrera_objetivo,
                    cr.nombre AS carrera_1_nombre,
                    cr.id_bloque AS carrera_1_bloque,
                    ns.id_nota_sumativa,
                    ns.asistio,
                    ns.mat_buenas, ns.mat_malas,
                    ns.cie_buenas, ns.cie_malas,
                    ns.let_buenas, ns.let_malas,
                    ns.apt_buenas, ns.apt_malas,
                    ns.puntaje_matematica, ns.puntaje_ciencias,
                    ns.puntaje_letras, ns.puntaje_aptitud, ns.puntaje_total
                ')
                ->join('usuarios u', 'u.id_usuario = m.id_estudiante')
                ->join('aulas a', 'a.id_aula = m.id_aula')
                ->join('aulas_fisicas af', 'af.id_aula_fisica = a.id_aula_fisica', 'left')
                ->join('grupos_ciclo g', 'g.id_grupo = a.id_grupo', 'left')
                ->join('carreras_referenciales cr', 'cr.id_carrera = m.id_carrera_objetivo', 'left')
                ->join('notas_sumativas ns', 'ns.id_estudiante = u.id_usuario AND ns.id_sumativo = ' . $idSumativoSel, 'left')
                ->where(['a.id_ciclo' => $idCiclo, 'u.id_rol' => 3, 'u.estado' => 1])
                ->groupBy('u.id_usuario');

            if (!empty($sumativoActual['id_grupo'])) {
                $estBuilder->where('a.id_grupo', (int) $sumativoActual['id_grupo']);
            }

            $filasInd = [];
            foreach ($estBuilder->get()->getResultArray() as $row) {
                $idBloqueEst = !empty($row['carrera_1_bloque'])
                    ? (int) $row['carrera_1_bloque']
                    : (!empty($row['aula_id_bloque']) ? (int) $row['aula_id_bloque'] : 1);

                $idC1 = !empty($row['id_carrera_objetivo']) ? (int) $row['id_carrera_objetivo'] : null;

                if ($idBloque > 0 && $idBloqueEst !== $idBloque) {
                    continue;
                }
                if ($idCarrera > 0 && $idC1 !== $idCarrera) {
                    continue;
                }

                $tieneNota = !empty($row['id_nota_sumativa']);
                $asistio   = $tieneNota ? (int) $row['asistio'] : null;

                if ($tieneNota) {
                    $calc = $service->calcularPuntajesBloques($row);
                    $b1   = $calc['bloque_1'];
                    $b2   = $calc['bloque_2'];
                    $b3   = $calc['bloque_3'];
                    $preg = $calc['preguntas'];
                    $din  = $calc['dinamico'];
                } else {
                    $b1 = $b2 = $b3 = 0.00;
                    $preg = null;
                    $din  = false;
                }

                $bloqueOrden  = $idBloque > 0 ? $idBloque : $idBloqueEst;
                $puntajeOrden = match ($bloqueOrden) {
                    2       => $b2,
                    3       => $b3,
                    default => $b1,
                };

                $filasInd[] = [
                    'puesto'           => 0,
                    'dni'              => $row['dni'],
                    'apellidos'        => $row['apellidos'],
                    'nombre_completo'  => $row['apellidos'] . ', ' . $row['nombres'],
                    'grupo_nombre'     => $row['grupo_nombre'],
                    'aula_nombre'      => formatear_salon($row['aula_nombre'] ?? '', $row['codigo_fisico'] ?? null, ($row['modalidad'] ?? '') === 'Virtual'),
                    'id_bloque'        => $idBloqueEst,
                    'bloque_nombre'    => $bloquesMapa[$idBloqueEst] ?? 'Bloque ' . $idBloqueEst,
                    'carrera_1_nombre' => $row['carrera_1_nombre'] ?: 'Sin definir',
                    'tiene_nota'       => $tieneNota,
                    'asistio'          => $asistio,
                    'dinamico'         => $din,
                    'preguntas'        => $preg,
                    'bloque_1'         => $b1,
                    'bloque_2'         => $b2,
                    'bloque_3'         => $b3,
                    'puntaje_orden'    => $puntajeOrden,
                ];
            }

            // Ordenar según el bloque del filtro (o bloque propio del estudiante si no hay filtro)
            usort($filasInd, static function (array $a, array $b): int {
                $asistA = ($a['asistio'] === 1) ? 1 : 0;
                $asistB = ($b['asistio'] === 1) ? 1 : 0;
                if ($asistA !== $asistB) {
                    return $asistB <=> $asistA;
                }
                if ($a['puntaje_orden'] !== $b['puntaje_orden']) {
                    return $b['puntaje_orden'] <=> $a['puntaje_orden'];
                }
                return strcmp($a['apellidos'], $b['apellidos']);
            });

            foreach ($filasInd as $idx => &$fi) {
                $fi['puesto'] = $idx + 1;
            }
            unset($fi);

            // Exportación CSV del examen individual
            if ($this->request->getGet('export') === 'csv') {
                $csv = "\xEF\xBB\xBF";
                $csv .= implode(';', [
                    'PUESTO', 'DNI', 'APELLIDOS Y NOMBRES', 'GRUPO', 'SECCION', '1RA OPCION',
                    'ASISTIO', 'MAT (B/M)', 'CIE (B/M)', 'LET (B/M)', 'APT (B/M)',
                    'BLOQUE I', 'BLOQUE II', 'BLOQUE III',
                ]) . "\r\n";

                foreach ($filasInd as $fi) {
                    $asistTxt = $fi['asistio'] === 1 ? 'SI' : ($fi['asistio'] === 0 ? 'AUSENTE' : 'SIN NOTA');
                    $fmtArea  = static fn(?array $p, string $k): string => ($p && isset($p[$k]))
                        ? ($p[$k]['b'] . 'B / ' . $p[$k]['m'] . 'M')
                        : '—';

                    $csv .= implode(';', [
                        $fi['puesto'],
                        $fi['dni'],
                        $fi['nombre_completo'],
                        $fi['grupo_nombre'],
                        $fi['aula_nombre'],
                        $fi['carrera_1_nombre'],
                        $asistTxt,
                        $fmtArea($fi['preguntas'], 'mat'),
                        $fmtArea($fi['preguntas'], 'cie'),
                        $fmtArea($fi['preguntas'], 'let'),
                        $fmtArea($fi['preguntas'], 'apt'),
                        number_format($fi['bloque_1'], 2, '.', ''),
                        number_format($fi['bloque_2'], 2, '.', ''),
                        number_format($fi['bloque_3'], 2, '.', ''),
                    ]) . "\r\n";
                }

                $numEx = (int) $sumativoActual['numero_examen'];
                return $this->response
                    ->setHeader('Content-Type', 'text/csv; charset=UTF-8')
                    ->setHeader('Content-Disposition', 'attachment; filename="resultados_E' . $numEx . '_ciclo_' . $idCiclo . '.csv"')
                    ->setBody($csv);
            }

            $asistentes = array_filter($filasInd, static fn($f) => $f['asistio'] === 1);
            $cntAsist   = count($asistentes);
            $promOrden  = $cntAsist > 0
                ? round(array_sum(array_map(static fn($f) => $f['puntaje_orden'], $asistentes)) / $cntAsist, 2)
                : 0.00;

            return view('admin/cuadro_merito', [
                'ciclo'              => $resultado['ciclo'],
                'evaluaciones'       => $resultado['evaluaciones'],
                'sumativos_ciclo'    => $sumativosCiclo,
                'id_sumativo_sel'    => $idSumativoSel,
                'sumativo_actual'    => $sumativoActual,
                'vacantes_inicial'   => $resultado['vacantes_inicial'],
                'vacantes_restante'  => $resultado['vacantes_restante'],
                'carreras_info'      => $resultado['carreras_info'],
                'bloques'            => $bloques,
                'filas'              => [],
                'filas_individual'   => $filasInd,
                'id_bloque_sel'      => $idBloque,
                'id_carrera_sel'     => $idCarrera,
                'resumen'            => [
                    'total'      => count($filasInd),
                    'asistentes' => $cntAsist,
                    'ausentes'   => count($filasInd) - $cntAsist,
                    'promedio'   => $promOrden,
                ],
            ]);
        }

        // ====================================================================
        // MODO ACUMULADO DEL CICLO (E1–E4 + Adjudicación de Vacantes)
        // ====================================================================
        $filasFiltradas = array_values(array_filter($resultado['filas'], static function (array $f) use ($idBloque, $idCarrera): bool {
            if ($idBloque > 0 && $f['id_bloque'] !== $idBloque) {
                return false;
            }
            if ($idCarrera > 0 && $f['id_carrera_1'] !== $idCarrera && $f['carrera_ingreso_id'] !== $idCarrera) {
                return false;
            }
            return true;
        }));

        // Exportación CSV del Cuadro de Mérito acumulado
        if ($this->request->getGet('export') === 'csv') {
            $csv = "\xEF\xBB\xBF";
            $csv .= implode(';', [
                'PUESTO', 'DNI', 'APELLIDOS Y NOMBRES', 'BLOQUE', 'GRUPO', 'AULA',
                '1RA OPCION', '2DA OPCION', 'E1 (10%)', 'E2 (20%)', 'E3 (30%)', 'E4 (40%)',
                'NOTA FINAL', 'ESTADO', 'CARRERA ADJUDICADA',
            ]) . "\r\n";

            foreach ($filasFiltradas as $f) {
                $csv .= implode(';', [
                    $f['puesto_general'],
                    $f['dni'],
                    $f['nombre_completo'],
                    $f['bloque_nombre'],
                    $f['grupo_nombre'],
                    $f['aula_nombre'],
                    $f['carrera_1_nombre'],
                    $f['carrera_2_nombre'] ?? '—',
                    number_format($f['e1'], 2, '.', ''),
                    number_format($f['e2'], 2, '.', ''),
                    number_format($f['e3'], 2, '.', ''),
                    number_format($f['e4'], 2, '.', ''),
                    number_format($f['nf'], 2, '.', ''),
                    $f['estado_ingreso'],
                    $f['carrera_ingreso_nombre'] ?? '—',
                ]) . "\r\n";
            }

            return $this->response
                ->setHeader('Content-Type', 'text/csv; charset=UTF-8')
                ->setHeader('Content-Disposition', 'attachment; filename="cuadro_merito_ciclo_' . $idCiclo . '.csv"')
                ->setBody($csv);
        }

        $resumen = [
            'total'       => count($resultado['filas']),
            'opcion_1'    => count(array_filter($resultado['filas'], static fn($f) => $f['estado_ingreso'] === 'INGRESÓ (1ra Opción)')),
            'opcion_2'    => count(array_filter($resultado['filas'], static fn($f) => $f['estado_ingreso'] === 'INGRESÓ (2da Opción)')),
            'sin_vacante' => count(array_filter($resultado['filas'], static fn($f) => $f['estado_ingreso'] === 'NO ALCANZÓ VACANTE')),
        ];

        return view('admin/cuadro_merito', [
            'ciclo'             => $resultado['ciclo'],
            'evaluaciones'      => $resultado['evaluaciones'],
            'sumativos_ciclo'   => $sumativosCiclo,
            'id_sumativo_sel'   => 0,
            'sumativo_actual'   => null,
            'vacantes_inicial'  => $resultado['vacantes_inicial'],
            'vacantes_restante' => $resultado['vacantes_restante'],
            'carreras_info'     => $resultado['carreras_info'],
            'bloques'           => $bloques,
            'filas'             => $filasFiltradas,
            'filas_individual'  => [],
            'id_bloque_sel'     => $idBloque,
            'id_carrera_sel'    => $idCarrera,
            'resumen'           => $resumen,
        ]);
    }

    public function guardarCortes(int $idCiclo)
    {
        $service   = new SumativoMeritoService();
        $resultado = $service->calcularPorCiclo($idCiclo, true);

        if (!$resultado['valido']) {
            return redirect()->to('/admin/sumativos')->with('error', 'Ciclo no válido o sin ingreso directo habilitado.');
        }

        $minimosPorCarrera = [];
        foreach ($resultado['filas'] as $f) {
            $cId = $f['carrera_ingreso_id'];
            if ($cId === null) {
                continue;
            }
            $nf = (float) $f['nf'];
            if (!isset($minimosPorCarrera[$cId]) || $nf < $minimosPorCarrera[$cId]) {
                $minimosPorCarrera[$cId] = $nf;
            }
        }

        if (empty($minimosPorCarrera)) {
            return redirect()->to('/admin/sumativos/merito/' . $idCiclo)
                ->with('error', 'No hay ingresantes adjudicados para registrar puntajes de corte.');
        }

        $nombreCiclo = (string) ($resultado['ciclo']['nombre'] ?? '');
        $proceso     = preg_match('/20\d{2}-[IVX0-9]+/i', $nombreCiclo, $m)
            ? strtoupper($m[0])
            : mb_substr($nombreCiclo, 0, 30, 'UTF-8');

        $db = Database::connect();
        $db->transStart();

        foreach ($minimosPorCarrera as $idCarrera => $minReal) {
            $minReal = round($minReal, 2);
            $refReal = min(100.00, round($minReal + 5.00, 2));

            $existente = $db->table('historico_puntajes_corte')
                ->where(['proceso' => $proceso, 'modalidad' => 'CEPRE', 'id_carrera' => $idCarrera])
                ->get()->getRowArray();

            if ($existente) {
                $db->table('historico_puntajes_corte')
                    ->where('id_corte', $existente['id_corte'])
                    ->update([
                        'puntaje_minimo'      => $minReal,
                        'puntaje_referencial' => $refReal,
                        'registrado_en'       => date('Y-m-d H:i:s'),
                    ]);
            } else {
                $db->table('historico_puntajes_corte')->insert([
                    'proceso'             => $proceso,
                    'modalidad'           => 'CEPRE',
                    'id_carrera'          => $idCarrera,
                    'puntaje_minimo'      => $minReal,
                    'puntaje_referencial' => $refReal,
                ]);
            }

            $db->table('carreras_referenciales')
                ->where('id_carrera', $idCarrera)
                ->update([
                    'puntaje_minimo_historico' => $minReal,
                    'puntaje_referencial'      => $refReal,
                ]);
        }

        $db->transComplete();

        if ($db->transStatus() === false) {
            return redirect()->to('/admin/sumativos/merito/' . $idCiclo)
                ->with('error', 'Error de base de datos al guardar los cortes históricos.');
        }

        $totalCarr = count($minimosPorCarrera);
        return redirect()->to('/admin/sumativos/merito/' . $idCiclo)
            ->with('mensaje', "Cortes reales del proceso '{$proceso}' guardados en histórico y actualizados en {$totalCarr} carrera(s).");
    }
}
