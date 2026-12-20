<?php

namespace App\Controllers\Docente;

use App\Controllers\BaseController;
use Config\Database;

class DashboardController extends BaseController
{
    public function index()
    {
        $db        = Database::connect();
        $idDocente = (int) session()->get('id_usuario');

        // 1. Día y hora actual en America/Lima (Domingo -> Lunes como próximo día)
        $ahoraLima = new \DateTimeImmutable('now', new \DateTimeZone('America/Lima'));
        $horaAhora = $ahoraLima->format('H:i:s');
        $diasMapa  = [
            1 => 'Lunes',
            2 => 'Martes',
            3 => 'Miércoles',
            4 => 'Jueves',
            5 => 'Viernes',
            6 => 'Sábado',
        ];
        $numDia    = (int) $ahoraLima->format('N');
        $esDomingo = ($numDia === 7);
        $diaHoy    = $esDomingo ? 'Lunes' : ($diasMapa[$numDia] ?? 'Lunes');

        // 2. Clases de hoy del docente ordenadas por hora_inicio + estado de material maestro en curso_semanas
        $clasesHoy = $db->table('horarios h')
            ->select('
                h.dia_semana,
                h.hora_inicio,
                h.hora_fin,
                a.id_asignacion,
                c.nombre AS curso_nombre,
                c.color_hex,
                au.nombre AS aula_nombre,
                au.turno,
                au.modalidad,
                au.url_meet,
                af.codigo AS codigo_fisico,
                COALESCE(g.nombre, "Grupo único") AS grupo_nombre,
                COALESCE(g.semana_actual, 1) AS semana_actual,
                cs.id_curso_semana,
                cs.titulo AS titulo_tema,
                cs.publicado AS material_publicado
            ')
            ->join('asignaciones a', 'a.id_asignacion = h.id_asignacion')
            ->join('cursos c', 'c.id_curso = a.id_curso')
            ->join('aulas au', 'au.id_aula = a.id_aula')
            ->join('ciclos ci', 'ci.id_ciclo = au.id_ciclo')
            ->join('grupos_ciclo g', 'g.id_grupo = au.id_grupo', 'left')
            ->join('aulas_fisicas af', 'af.id_aula_fisica = au.id_aula_fisica', 'left')
            ->join(
                'curso_semanas cs',
                'cs.id_ciclo = au.id_ciclo AND cs.id_curso = a.id_curso AND cs.modalidad = au.modalidad AND cs.numero_semana = COALESCE(g.semana_actual, 1)',
                'left'
            )
            ->where(['a.id_docente' => $idDocente, 'ci.activo' => 1, 'h.dia_semana' => $diaHoy])
            ->orderBy('h.hora_inicio', 'ASC')
            ->get()->getResultArray();

        // 3. Asignaciones activas del docente (sin agrupación ni etiquetas de bloques académicos)
        $asignacionesRaw = $db->table('asignaciones a')
            ->select('
                a.id_asignacion,
                a.id_curso,
                c.nombre AS curso_nombre,
                c.color_hex,
                c.icono_css,
                au.id_aula,
                au.id_ciclo,
                au.id_grupo,
                au.nombre AS aula_nombre,
                au.turno,
                au.modalidad,
                au.url_meet,
                af.codigo AS codigo_fisico,
                ci.nombre AS ciclo_nombre,
                ci.tipo AS tipo_ciclo,
                ci.duracion_semanas,
                COALESCE(g.nombre, "Grupo único") AS grupo_nombre,
                COALESCE(g.semana_actual, 1) AS semana_actual
            ')
            ->join('cursos c', 'c.id_curso = a.id_curso')
            ->join('aulas au', 'au.id_aula = a.id_aula')
            ->join('ciclos ci', 'ci.id_ciclo = au.id_ciclo')
            ->join('grupos_ciclo g', 'g.id_grupo = au.id_grupo', 'left')
            ->join('aulas_fisicas af', 'af.id_aula_fisica = au.id_aula_fisica', 'left')
            ->where(['a.id_docente' => $idDocente, 'ci.activo' => 1])
            ->orderBy('ci.nombre', 'ASC')
            ->orderBy('c.nombre', 'ASC')
            ->orderBy('au.modalidad', 'ASC')
            ->orderBy('g.id_grupo', 'ASC')
            ->orderBy('au.nombre', 'ASC')
            ->get()->getResultArray();

        // Precalcular semanas publicadas en curso_semanas por (id_ciclo, id_curso, modalidad)
        $semanasPubMapa = [];
        $idsCiclos      = array_values(array_unique(array_map('intval', array_column($asignacionesRaw, 'id_ciclo'))));
        $idsCursos      = array_values(array_unique(array_map('intval', array_column($asignacionesRaw, 'id_curso'))));
        if (!empty($idsCiclos) && !empty($idsCursos)) {
            $csCounts = $db->table('curso_semanas')
                ->select('id_ciclo, id_curso, modalidad, COUNT(*) AS total_pub')
                ->whereIn('id_ciclo', $idsCiclos)
                ->whereIn('id_curso', $idsCursos)
                ->where('publicado', 1)
                ->groupBy(['id_ciclo', 'id_curso', 'modalidad'])
                ->get()->getResultArray();

            foreach ($csCounts as $cc) {
                $k = (int) $cc['id_ciclo'] . '-' . (int) $cc['id_curso'] . '-' . $cc['modalidad'];
                $semanasPubMapa[$k] = (int) $cc['total_pub'];
            }
        }

        // Precalcular dudas pendientes activas (resuelto = 0 AND eliminado_en IS NULL) por (id_ciclo, id_grupo, id_curso)
        $dudasGrupoMapa = [];
        if (!empty($idsCiclos) && !empty($idsCursos)) {
            $dudasRaw = $db->table('foro_dudas')
                ->select('id_ciclo, COALESCE(id_grupo, 0) AS id_grupo_norm, id_curso, COUNT(*) AS pendientes')
                ->whereIn('id_ciclo', $idsCiclos)
                ->whereIn('id_curso', $idsCursos)
                ->where('resuelto', 0)
                ->where('eliminado_en IS NULL', null, false)
                ->groupBy(['id_ciclo', 'id_grupo_norm', 'id_curso'])
                ->get()->getResultArray();

            foreach ($dudasRaw as $dr) {
                $gk = (int) $dr['id_ciclo'] . '-' . (int) $dr['id_grupo_norm'] . '-' . (int) $dr['id_curso'];
                $dudasGrupoMapa[$gk] = (int) $dr['pendientes'];
            }
        }

        // Unificar tarjetas por tupla única (id_ciclo, id_curso, modalidad)
        $cursosMaestros       = [];
        $gruposContadosGlobal = [];
        $totalDudasPendientes = 0;

        foreach ($asignacionesRaw as $row) {
            $idCiclo   = (int) $row['id_ciclo'];
            $idCurso   = (int) $row['id_curso'];
            $modalidad = $row['modalidad'] ?: 'Presencial';
            $idGrupo   = (int) ($row['id_grupo'] ?? 0);

            $masterKey = $idCiclo . '-' . $idCurso . '-' . $modalidad;

            if (!isset($cursosMaestros[$masterKey])) {
                $cursosMaestros[$masterKey] = [
                    'id_asignacion_principal' => (int) $row['id_asignacion'],
                    'id_ciclo'                => $idCiclo,
                    'id_curso'                => $idCurso,
                    'modalidad'               => $modalidad,
                    'curso_nombre'            => $row['curso_nombre'],
                    'color_hex'               => $row['color_hex'],
                    'ciclo_nombre'            => $row['ciclo_nombre'],
                    'tipo_ciclo'              => $row['tipo_ciclo'],
                    'duracion_semanas'        => (int) ($row['duracion_semanas'] ?? 0),
                    'semanas_publicadas'      => $semanasPubMapa[$masterKey] ?? 0,
                    'dudas_pendientes_total'  => 0,
                    'grupos'                  => [],
                    'secciones'               => [],
                ];
            }

            // Foro agrupado por id_grupo sin repetir cuando dicta varias secciones del mismo grupo
            if (!isset($cursosMaestros[$masterKey]['grupos'][$idGrupo])) {
                $gk        = $idCiclo . '-' . $idGrupo . '-' . $idCurso;
                $pendGrupo = $dudasGrupoMapa[$gk] ?? 0;

                $cursosMaestros[$masterKey]['grupos'][$idGrupo] = [
                    'id_grupo'           => $idGrupo,
                    'grupo_nombre'       => $row['grupo_nombre'],
                    'semana_actual'      => (int) $row['semana_actual'],
                    'id_asignacion_foro' => (int) $row['id_asignacion'],
                    'dudas_pendientes'   => $pendGrupo,
                ];
                $cursosMaestros[$masterKey]['dudas_pendientes_total'] += $pendGrupo;

                if (!isset($gruposContadosGlobal[$gk])) {
                    $gruposContadosGlobal[$gk] = true;
                    $totalDudasPendientes += $pendGrupo;
                }
            }

            $cursosMaestros[$masterKey]['secciones'][] = [
                'id_asignacion' => (int) $row['id_asignacion'],
                'id_aula'       => (int) $row['id_aula'],
                'aula_nombre'   => $row['aula_nombre'],
                'codigo_fisico' => $row['codigo_fisico'],
                'turno'         => $row['turno'],
                'modalidad'     => $modalidad,
                'url_meet'      => $row['url_meet'],
                'grupo_nombre'  => $row['grupo_nombre'],
                'semana_actual' => (int) $row['semana_actual'],
            ];
        }

        // Reindexar grupos en cada tarjeta maestra
        foreach ($cursosMaestros as &$cm) {
            $cm['grupos'] = array_values($cm['grupos']);
        }
        unset($cm);

        // 4. Horario semanal completo del docente (incluye modalidad, grupo e id_asignacion para accesos rápidos)
        $horarios = $db->table('horarios h')
            ->select('
                h.dia_semana,
                h.hora_inicio,
                h.hora_fin,
                a.id_asignacion,
                c.nombre AS curso_nombre,
                c.color_hex,
                au.nombre AS aula_nombre,
                au.turno,
                au.modalidad,
                au.url_meet,
                COALESCE(g.nombre, "Grupo único") AS grupo_nombre,
                COALESCE(g.semana_actual, 1) AS semana_actual,
                af.codigo AS codigo_fisico
            ')
            ->join('asignaciones a', 'a.id_asignacion = h.id_asignacion')
            ->join('cursos c', 'c.id_curso = a.id_curso')
            ->join('aulas au', 'au.id_aula = a.id_aula')
            ->join('ciclos ci', 'ci.id_ciclo = au.id_ciclo')
            ->join('grupos_ciclo g', 'g.id_grupo = au.id_grupo', 'left')
            ->join('aulas_fisicas af', 'af.id_aula_fisica = au.id_aula_fisica', 'left')
            ->where(['a.id_docente' => $idDocente, 'ci.activo' => 1])
            ->orderBy("FIELD(h.dia_semana, 'Lunes','Martes','Miércoles','Jueves','Viernes','Sábado')", '', false)
            ->orderBy('h.hora_inicio', 'ASC')
            ->get()->getResultArray();

        // 5. Resolver tarjeta prioritaria: Clase en curso / Próxima clase de hoy (hora America/Lima)
        $clasePrioritaria = null;
        if (!$esDomingo && !empty($clasesHoy)) {
            foreach ($clasesHoy as $cl) {
                if ((string) $cl['hora_inicio'] <= $horaAhora && (string) $cl['hora_fin'] >= $horaAhora) {
                    $clasePrioritaria = array_merge($cl, [
                        'estado_prioritario' => 'en_curso',
                        'etiqueta_estado'    => 'Clase en curso ahora',
                    ]);
                    break;
                }
            }
            if ($clasePrioritaria === null) {
                foreach ($clasesHoy as $cl) {
                    if ((string) $cl['hora_inicio'] > $horaAhora) {
                        $clasePrioritaria = array_merge($cl, [
                            'estado_prioritario' => 'proxima',
                            'etiqueta_estado'    => 'Próxima clase de hoy',
                        ]);
                        break;
                    }
                }
            }
            if ($clasePrioritaria === null) {
                $ultimaHoy = $clasesHoy[count($clasesHoy) - 1];
                $clasePrioritaria = array_merge($ultimaHoy, [
                    'estado_prioritario' => 'finalizada_hoy',
                    'etiqueta_estado'    => 'Última clase de hoy',
                ]);
            }
        } elseif ($esDomingo && !empty($clasesHoy)) {
            $clasePrioritaria = array_merge($clasesHoy[0], [
                'estado_prioritario' => 'proximo_dia',
                'etiqueta_estado'    => 'Primera clase del Lunes',
            ]);
        } elseif (!empty($horarios)) {
            // Buscar próxima clase en los días siguientes de la semana
            $ordenDias = ['Lunes' => 1, 'Martes' => 2, 'Miércoles' => 3, 'Jueves' => 4, 'Viernes' => 5, 'Sábado' => 6];
            $pick = $horarios[0];
            foreach ($horarios as $hr) {
                $dNum = $ordenDias[$hr['dia_semana']] ?? 1;
                if ($dNum > $numDia) {
                    $pick = $hr;
                    break;
                }
            }
            $clasePrioritaria = array_merge($pick, [
                'estado_prioritario' => 'proxima_semana',
                'etiqueta_estado'    => 'Próxima clase (' . ($pick['dia_semana'] ?? '') . ')',
            ]);
        }

        return view('docente/dashboard', [
            'dia_hoy'                => $diaHoy,
            'hora_lima'              => substr($horaAhora, 0, 5),
            'es_domingo'             => $esDomingo,
            'clases_hoy'             => $clasesHoy,
            'clase_prioritaria'      => $clasePrioritaria,
            'cursos'                 => array_values($cursosMaestros),
            'total_dudas_pendientes' => $totalDudasPendientes,
            'horarios'               => $horarios,
        ]);
    }
}
