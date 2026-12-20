<?php

namespace App\Controllers\Estudiante;

use App\Controllers\BaseController;
use App\Libraries\EstudianteCicloService;
use App\Libraries\SumativoMeritoService;
use Config\Database;

class NotasController extends BaseController
{
    public function index()
    {
        $db           = Database::connect();
        $idEstudiante = (int) session()->get('id_usuario');
        $cicloService = new EstudianteCicloService();
        $ctx          = $cicloService->resolverContexto($idEstudiante, $db);

        // 0. Progreso de Ingreso Directo (Exámenes Sumativos) del ciclo seleccionado (activo o finalizado)
        $progresoSumativo = null;
        $matricula        = $ctx['matricula'];

        if ($matricula && (int) $matricula['ingreso_directo'] === 1) {
            $idCiclo = (int) $matricula['id_ciclo'];
            $service = new SumativoMeritoService();
            $merito  = $service->calcularPorCiclo($idCiclo, true);

            $filaEst = null;
            foreach ($merito['filas'] as $f) {
                if ((int) $f['id_estudiante'] === $idEstudiante) {
                    $filaEst = $f;
                    break;
                }
            }

            if ($filaEst !== null) {
                $idBloqueMeta = (int) ($filaEst['id_bloque'] ?? $matricula['carrera_id_bloque'] ?? $matricula['aula_id_bloque'] ?? 1);

                $evals = $db->table('evaluaciones_sumativas es')
                    ->select('
                        es.*,
                        ns.puntaje_matematica,
                        ns.puntaje_ciencias,
                        ns.puntaje_letras,
                        ns.puntaje_aptitud,
                        ns.puntaje_total,
                        ns.asistio,
                        ns.mat_buenas,
                        ns.mat_malas,
                        ns.cie_buenas,
                        ns.cie_malas,
                        ns.let_buenas,
                        ns.let_malas,
                        ns.apt_buenas,
                        ns.apt_malas
                    ')
                    ->join('notas_sumativas ns', "ns.id_sumativo = es.id_sumativo AND ns.id_estudiante = {$idEstudiante}", 'left')
                    ->where(['es.id_ciclo' => $idCiclo, 'es.publicado' => 1])
                    ->groupStart()
                        ->where('es.id_grupo IS NULL', null, false)
                        ->orWhere('es.id_grupo', (int) ($matricula['id_grupo'] ?? 0))
                    ->groupEnd()
                    ->orderBy('es.numero_examen', 'ASC')
                    ->orderBy('es.id_grupo', 'DESC')
                    ->get()->getResultArray();

                $pesosBase = [
                    1 => ['peso' => 10, 'entidad' => 'CEPRE',    'titulo' => '1er Examen Sumativo'],
                    2 => ['peso' => 20, 'entidad' => 'CEPRE',    'titulo' => '2do Examen Sumativo'],
                    3 => ['peso' => 30, 'entidad' => 'CEPRE',    'titulo' => '3er Examen Sumativo'],
                    4 => ['peso' => 40, 'entidad' => 'ADMISION', 'titulo' => '4to Examen Final'],
                ];

                $slots        = [];
                $pesoEvaluado = 0;
                foreach ($pesosBase as $num => $def) {
                    $slots[$num] = [
                        'numero'    => $num,
                        'peso'      => $def['peso'],
                        'entidad'   => $def['entidad'],
                        'nombre'    => $def['titulo'],
                        'fecha'     => null,
                        'publicado' => false,
                        'asistio'   => null,
                        'puntaje'   => null,
                        'bloques'   => null,
                        'dinamico'  => false,
                        'areas'     => null,
                        'preguntas' => null,
                    ];
                }

                foreach ($evals as $ev) {
                    $num = (int) $ev['numero_examen'];
                    if (!isset($slots[$num]) || $slots[$num]['publicado']) {
                        continue;
                    }
                    $tieneNota = ($ev['puntaje_total'] !== null || $service->tieneDetallePreguntas($ev));
                    $asistio   = $tieneNota ? (int) $ev['asistio'] : null;
                    $calc      = $tieneNota ? $service->calcularPuntajesBloques($ev) : null;
                    $puntaje   = $calc ? ($calc['por_bloque'][$idBloqueMeta] ?? $calc['por_bloque'][1]) : null;

                    $slots[$num] = [
                        'numero'    => $num,
                        'peso'      => (int) round((float) $ev['peso_porcentaje']),
                        'entidad'   => $ev['entidad_responsable'],
                        'nombre'    => $ev['nombre'],
                        'fecha'     => $ev['fecha_examen'],
                        'publicado' => true,
                        'asistio'   => $asistio,
                        'puntaje'   => $puntaje,
                        'bloques'   => $calc ? $calc['por_bloque'] : null,
                        'dinamico'  => $calc ? $calc['dinamico'] : false,
                        'areas'     => $calc ? ($calc['areas_por_bloque'][$idBloqueMeta] ?? $calc['areas_por_bloque'][1]) : null,
                        'preguntas' => $calc ? $calc['preguntas'] : null,
                    ];
                    $pesoEvaluado += (int) round((float) $ev['peso_porcentaje']);
                }

                $c1 = $filaEst['id_carrera_1'];
                $c2 = $filaEst['id_carrera_2'];

                $progresoSumativo = [
                    'ciclo_nombre'         => $matricula['ciclo_nombre'],
                    'id_bloque_meta'       => $idBloqueMeta,
                    'bloque_meta_nombre'   => $filaEst['bloque_nombre'],
                    'slots'                => $slots,
                    'peso_evaluado'        => $pesoEvaluado,
                    'nf'                   => $filaEst['nf'],
                    'nf_por_bloque'        => $filaEst['nf_por_bloque'] ?? [1 => $filaEst['nf'], 2 => $filaEst['nf'], 3 => $filaEst['nf']],
                    'puesto_general'       => $filaEst['puesto_general'],
                    'total_ciclo'          => count($merito['filas']),
                    'carrera_1_nombre'     => $filaEst['carrera_1_nombre'],
                    'puesto_carrera_1'     => $filaEst['puesto_carrera_1'],
                    'total_postulantes_c1' => $filaEst['total_postulantes_c1'],
                    'vacantes_c1'          => $c1 ? ($merito['vacantes_inicial'][$c1] ?? 30) : null,
                    'carrera_2_nombre'     => $filaEst['carrera_2_nombre'],
                    'puesto_carrera_2'     => $filaEst['puesto_carrera_2'],
                    'total_postulantes_c2' => $filaEst['total_postulantes_c2'],
                    'vacantes_c2'          => ($c2 && $filaEst['carrera_2_bloque'] === $filaEst['id_bloque']) ? ($merito['vacantes_inicial'][$c2] ?? 30) : null,
                    'estado_ingreso'       => $filaEst['estado_ingreso'],
                    'carrera_ingreso'      => $filaEst['carrera_ingreso_nombre'],
                ];
            }
        }

        // 1. Obtener historial cronológico de exámenes rendidos en el ciclo/aula seleccionada
        $resultadosBuilder = $db->table('resultados_examenes re')
            ->select('
                re.*,
                e.titulo AS examen_titulo,
                e.numero_semana,
                c.nombre AS curso_nombre,
                ar.nombre AS area_nombre
            ')
            ->join('examenes e', 'e.id_examen = re.id_examen')
            ->join('asignaciones a', 'a.id_asignacion = e.id_asignacion')
            ->join('cursos c', 'c.id_curso = a.id_curso')
            ->join('areas_curriculares ar', 'ar.id_area = c.id_area')
            ->where('re.id_estudiante', $idEstudiante);

        if ($matricula) {
            $resultadosBuilder->where('a.id_aula', (int) $matricula['id_aula']);
        }

        $resultados = $resultadosBuilder
            ->orderBy('re.fecha_intento', 'DESC')
            ->get()->getResultArray();

        // 2. Calcular promedios por curso (para el gráfico de barras)
        $promediosBuilder = $db->table('resultados_examenes re')
            ->select('c.nombre AS curso_nombre, ROUND(AVG(re.puntaje_obtenido), 2) AS promedio')
            ->join('examenes e', 'e.id_examen = re.id_examen')
            ->join('asignaciones a', 'a.id_asignacion = e.id_asignacion')
            ->join('cursos c', 'c.id_curso = a.id_curso')
            ->where('re.id_estudiante', $idEstudiante);

        if ($matricula) {
            $promediosBuilder->where('a.id_aula', (int) $matricula['id_aula']);
        }

        $promediosCurso = $promediosBuilder
            ->groupBy('c.id_curso')
            ->orderBy('promedio', 'DESC')
            ->get()->getResultArray();

        return view('estudiante/mis_notas', [
            'matricula'         => $matricula,
            'matriculas'        => $ctx['matriculas'],
            'solo_lectura'      => $ctx['solo_lectura'],
            'progreso_sumativo' => $progresoSumativo,
            'resultados'        => $resultados,
            'promediosCurso'    => $promediosCurso,
        ]);
    }
}
