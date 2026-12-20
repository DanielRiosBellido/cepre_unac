<?php

namespace App\Controllers\Estudiante;

use App\Controllers\BaseController;
use App\Libraries\EstudianteCicloService;
use App\Libraries\SumativoMeritoService;
use Config\Database;

class DashboardController extends BaseController
{
    public function index()
    {
        $db           = Database::connect();
        $idEstudiante = (int) session()->get('id_usuario');
        $cicloService = new EstudianteCicloService();

        // 1. Resolver matrícula seleccionada (ciclo activo más reciente, o último finalizado en solo lectura)
        $ctx        = $cicloService->resolverContexto($idEstudiante, $db);
        $matricula  = $ctx['matricula'];
        $matriculas = $ctx['matriculas'];
        $soloLectura = $ctx['solo_lectura'];

        if (!$matricula) {
            return view('estudiante/sin_matricula');
        }

        $idCiclo         = (int) $matricula['id_ciclo'];
        $modalidadEsc    = $db->escape($matricula['modalidad'] ?? 'Presencial');
        $semanaActual    = max(1, (int) ($matricula['semana_actual'] ?? 1));
        $duracionSemanas = max(1, (int) ($matricula['duracion_semanas'] ?? 16));

        // 2. Calcular día actual en español (Domingo -> Lunes como próximo día)
        $diasMapa = [
            1 => 'Lunes',
            2 => 'Martes',
            3 => 'Miércoles',
            4 => 'Jueves',
            5 => 'Viernes',
            6 => 'Sábado',
        ];
        $numDia    = (int) date('N');
        $esDomingo = ($numDia === 7);
        $diaHoy    = $esDomingo ? 'Lunes' : ($diasMapa[$numDia] ?? 'Lunes');

        // 3. Clases de hoy ordenadas por hora_inicio + disponibilidad de material en curso_semanas
        $clasesHoy = $db->table('horarios h')
            ->select('
                h.dia_semana,
                h.hora_inicio,
                h.hora_fin,
                a.id_asignacion,
                c.nombre AS curso_nombre,
                c.color_hex,
                c.icono_css,
                CONCAT(u.nombres, " ", u.apellidos) AS docente_nombre,
                cs.id_curso_semana AS id_contenido,
                cs.titulo AS titulo_tema
            ')
            ->join('asignaciones a', 'a.id_asignacion = h.id_asignacion')
            ->join('cursos c', 'c.id_curso = a.id_curso')
            ->join('usuarios u', 'u.id_usuario = a.id_docente', 'left')
            ->join(
                'curso_semanas cs',
                "cs.id_ciclo = {$idCiclo} AND cs.id_curso = a.id_curso AND cs.modalidad = {$modalidadEsc} AND cs.numero_semana = {$semanaActual} AND cs.publicado = 1",
                'left'
            )
            ->where('a.id_aula', $matricula['id_aula'])
            ->where('h.dia_semana', $diaHoy)
            ->orderBy('h.hora_inicio', 'ASC')
            ->get()->getResultArray();

        // 4. Obtener los 14 cursos del aula con conteo de semanas desbloqueadas/publicadas y vistas
        $cursos = $db->table('asignaciones')
            ->select('
                asignaciones.id_asignacion,
                cursos.id_curso,
                cursos.nombre AS curso_nombre,
                cursos.icono_css,
                cursos.color_hex,
                areas_curriculares.id_area,
                areas_curriculares.nombre AS area_nombre,
                CONCAT(usuarios.nombres, " ", usuarios.apellidos) AS docente_nombre,
                (SELECT COUNT(*) FROM curso_semanas cs
                 WHERE cs.id_ciclo = ' . $idCiclo . '
                   AND cs.id_curso = asignaciones.id_curso
                   AND cs.modalidad = ' . $modalidadEsc . '
                   AND cs.publicado = 1
                   AND cs.numero_semana <= ' . $semanaActual . ') AS total_semanas,
                (SELECT COUNT(DISTINCT pm.id_curso_semana) FROM progreso_materiales pm
                 INNER JOIN curso_semanas cs2 ON cs2.id_curso_semana = pm.id_curso_semana
                 WHERE cs2.id_ciclo = ' . $idCiclo . '
                   AND cs2.id_curso = asignaciones.id_curso
                   AND cs2.modalidad = ' . $modalidadEsc . '
                   AND cs2.publicado = 1
                   AND cs2.numero_semana <= ' . $semanaActual . '
                   AND pm.id_estudiante = ' . $idEstudiante . ') AS semanas_vistas
            ')
            ->join('cursos', 'cursos.id_curso = asignaciones.id_curso')
            ->join('areas_curriculares', 'areas_curriculares.id_area = cursos.id_area')
            ->join('usuarios', 'usuarios.id_usuario = asignaciones.id_docente', 'left')
            ->where('asignaciones.id_aula', $matricula['id_aula'])
            ->orderBy('areas_curriculares.id_area', 'ASC')
            ->orderBy('cursos.id_curso', 'ASC')
            ->get()->getResultArray();

        $cursosPorArea = [];
        foreach ($cursos as $curso) {
            $idArea = (int) $curso['id_area'];
            if (!isset($cursosPorArea[$idArea])) {
                $cursosPorArea[$idArea] = [
                    'area_nombre' => $curso['area_nombre'],
                    'cursos'      => [],
                ];
            }
            $cursosPorArea[$idArea]['cursos'][] = $curso;
        }

        // 5. Comunicados globales activos
        $comunicados = $db->table('comunicados_globales')
            ->where('activo', 1)
            ->orderBy('creado_en', 'DESC')
            ->limit(3)
            ->get()->getResultArray();

        // 6. Horario semanal completo del aula
        $horarios = $db->table('horarios h')
            ->select('h.dia_semana, h.hora_inicio, h.hora_fin, c.nombre AS curso_nombre, c.color_hex, CONCAT(u.nombres, " ", u.apellidos) AS docente_nombre')
            ->join('asignaciones a', 'a.id_asignacion = h.id_asignacion')
            ->join('cursos c', 'c.id_curso = a.id_curso')
            ->join('usuarios u', 'u.id_usuario = a.id_docente', 'left')
            ->where('a.id_aula', $matricula['id_aula'])
            ->orderBy("FIELD(h.dia_semana, 'Lunes','Martes','Miércoles','Jueves','Viernes','Sábado')", '', false)
            ->orderBy('h.hora_inicio', 'ASC')
            ->get()->getResultArray();

        // 7. Última nota sumativa publicada (acceso rápido en 1 clic desde el inicio)
        $ultimaNota = null;
        if ((int) ($matricula['ingreso_directo'] ?? 0) === 1) {
            $evalUlt = $db->table('evaluaciones_sumativas es')
                ->select('
                    es.numero_examen, es.nombre, es.fecha_examen,
                    ns.puntaje_matematica, ns.puntaje_ciencias, ns.puntaje_letras, ns.puntaje_aptitud,
                    ns.puntaje_total, ns.asistio,
                    ns.mat_buenas, ns.mat_malas, ns.cie_buenas, ns.cie_malas,
                    ns.let_buenas, ns.let_malas, ns.apt_buenas, ns.apt_malas
                ')
                ->join('notas_sumativas ns', "ns.id_sumativo = es.id_sumativo AND ns.id_estudiante = {$idEstudiante}", 'inner')
                ->where(['es.id_ciclo' => $idCiclo, 'es.publicado' => 1])
                ->groupStart()
                    ->where('es.id_grupo IS NULL', null, false)
                    ->orWhere('es.id_grupo', (int) ($matricula['id_grupo'] ?? 0))
                ->groupEnd()
                ->orderBy('es.numero_examen', 'DESC')
                ->limit(1)
                ->get()->getRowArray();

            if ($evalUlt) {
                $meritoSvc    = new SumativoMeritoService();
                $idBloqueMeta = (int) ($matricula['carrera_id_bloque'] ?? $matricula['aula_id_bloque'] ?? 1);
                $calc         = $meritoSvc->calcularPuntajesBloques($evalUlt);
                $puntajeFinal = $calc['por_bloque'][$idBloqueMeta] ?? $calc['por_bloque'][1] ?? (float) ($evalUlt['puntaje_total'] ?? 0);
                $ultimaNota   = [
                    'numero'  => (int) $evalUlt['numero_examen'],
                    'nombre'  => (string) $evalUlt['nombre'],
                    'puntaje' => (float) $puntajeFinal,
                    'asistio' => (int) ($evalUlt['asistio'] ?? 1),
                ];
            }
        }

        return view('estudiante/dashboard', [
            'matricula'        => $matricula,
            'matriculas'       => $matriculas,
            'solo_lectura'     => $soloLectura,
            'semana_actual'    => $semanaActual,
            'duracion_semanas' => $duracionSemanas,
            'dia_hoy'          => $diaHoy,
            'es_domingo'       => $esDomingo,
            'clases_hoy'       => $clasesHoy,
            'cursos'           => $cursos,
            'cursos_por_area'  => $cursosPorArea,
            'comunicados'      => $comunicados,
            'horarios'         => $horarios,
            'ultima_nota'      => $ultimaNota,
        ]);
    }

    /**
     * Cambia el ciclo/matrícula visualizado por el estudiante (validando estricta pertenencia).
     */
    public function cambiarCiclo(int $idMatricula)
    {
        $idEstudiante = (int) session()->get('id_usuario');
        $cicloService = new EstudianteCicloService();
        $elegida      = $cicloService->seleccionarMatricula($idEstudiante, $idMatricula);

        if (!$elegida) {
            return redirect()->to('/estudiante/dashboard')
                ->with('error', 'No tienes permiso para acceder a ese ciclo.');
        }

        $estadoTxt = !empty($elegida['solo_lectura']) ? ' (modo solo lectura)' : '';
        return redirect()->to('/estudiante/dashboard')
            ->with('mensaje', 'Cambiaste a ' . $elegida['ciclo_nombre'] . $estadoTxt . '.');
    }
}
