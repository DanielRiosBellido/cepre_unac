<?php

namespace App\Controllers\Estudiante;

use App\Controllers\BaseController;
use App\Libraries\EstudianteCicloService;
use Config\Database;

class CursoController extends BaseController
{
    public function ver(int $idAsignacion)
    {
        $db           = Database::connect();
        $idEstudiante = (int) session()->get('id_usuario');
        $cicloService = new EstudianteCicloService();

        // 1. Verificar matrícula y obtener datos del curso, docente, ciclo (y si está activo o finalizado), grupo, modalidad y semana actual
        $curso = $db->table('asignaciones a')
            ->select('
                a.id_asignacion,
                a.id_curso,
                c.nombre AS curso_nombre,
                c.color_hex,
                ar.nombre AS area_nombre,
                au.id_aula,
                au.id_ciclo,
                au.id_grupo,
                au.modalidad,
                au.nombre AS aula_nombre,
                au.turno,
                ci.nombre AS ciclo_nombre,
                ci.activo AS ciclo_activo,
                m.id_matricula,
                COALESCE(g.nombre, "Grupo único") AS grupo_nombre,
                COALESCE(g.semana_actual, 1) AS semana_actual,
                CONCAT(u.nombres, " ", u.apellidos) AS docente_nombre
            ')
            ->join('cursos c', 'c.id_curso = a.id_curso')
            ->join('areas_curriculares ar', 'ar.id_area = c.id_area')
            ->join('aulas au', 'au.id_aula = a.id_aula')
            ->join('ciclos ci', 'ci.id_ciclo = au.id_ciclo')
            ->join('grupos_ciclo g', 'g.id_grupo = au.id_grupo', 'left')
            ->join('usuarios u', 'u.id_usuario = a.id_docente', 'left')
            ->join('matriculas m', 'm.id_aula = a.id_aula')
            ->where(['a.id_asignacion' => $idAsignacion, 'm.id_estudiante' => $idEstudiante])
            ->get()->getRowArray();

        if (!$curso) {
            return redirect()->to('/estudiante/dashboard')->with('error', 'No tienes acceso a este curso.');
        }

        // Sincronizar contexto del ciclo visualizado y modo solo lectura
        session()->set(EstudianteCicloService::SESSION_KEY, (int) $curso['id_matricula']);
        $ctx          = $cicloService->resolverContexto($idEstudiante, $db);
        $soloLectura  = ((int) ($curso['ciclo_activo'] ?? 0) !== 1);

        $idCiclo      = (int) $curso['id_ciclo'];
        $idCurso      = (int) $curso['id_curso'];
        $idGrupo      = $curso['id_grupo'] !== null ? (int) $curso['id_grupo'] : null;
        $modalidad    = $curso['modalidad'] ?: 'Presencial';
        $semanaActual = max(1, min(16, (int) ($curso['semana_actual'] ?? 1)));

        // 2. Leer curso_semanas por (id_ciclo, id_curso, modalidad) desbloqueando solo <= semana_actual y publicado = 1
        $contenidosRaw = $db->table('curso_semanas cs')
            ->select('
                cs.*,
                (SELECT COUNT(*) FROM progreso_materiales pm
                 WHERE pm.id_curso_semana = cs.id_curso_semana
                   AND pm.id_estudiante = ' . $idEstudiante . ') AS visto
            ')
            ->where([
                'cs.id_ciclo'         => $idCiclo,
                'cs.id_curso'         => $idCurso,
                'cs.modalidad'        => $modalidad,
                'cs.publicado'        => 1,
                'cs.numero_semana <=' => $semanaActual,
            ])
            ->orderBy('cs.numero_semana', 'ASC')
            ->get()->getResultArray();

        $semanas = [];
        foreach ($contenidosRaw as $item) {
            $numSem        = (int) $item['numero_semana'];
            $idCursoSemana = (int) $item['id_curso_semana'];

            $item['archivos'] = $db->table('semanas_archivos')
                ->where('id_curso_semana', $idCursoSemana)
                ->orderBy('id_archivo', 'ASC')
                ->get()->getResultArray();

            $semanas[$numSem] = $item;
        }

        // 3. Cargar foro semanal por (id_ciclo, id_grupo, id_curso, numero_semana <= semana_actual)
        $foroBuilder = $db->table('foro_dudas fd')
            ->select('
                fd.id_duda,
                fd.id_usuario,
                fd.numero_semana,
                fd.id_aula,
                fd.consulta,
                fd.imagen_problema,
                fd.resuelto,
                fd.creado_en,
                fd.editado_en,
                fd.eliminado_en,
                CONCAT(u.nombres, " ", u.apellidos) AS autor_nombre,
                u.codigo_usuario AS autor_codigo,
                au.nombre AS aula_nombre
            ')
            ->join('usuarios u', 'u.id_usuario = fd.id_usuario')
            ->join('aulas au', 'au.id_aula = fd.id_aula', 'left')
            ->where([
                'fd.id_ciclo'         => $idCiclo,
                'fd.id_curso'         => $idCurso,
                'fd.numero_semana <=' => $semanaActual,
            ]);

        if ($idGrupo !== null) {
            $foroBuilder->where('fd.id_grupo', $idGrupo);
        } else {
            $foroBuilder->where('fd.id_grupo IS NULL', null, false);
        }

        $dudasRaw = $foroBuilder
            ->orderBy('fd.creado_en', 'DESC')
            ->get()->getResultArray();

        $dudasIds      = array_map('intval', array_column($dudasRaw, 'id_duda'));
        $respuestasMap = [];
        if (!empty($dudasIds)) {
            $respsRaw = $db->table('foro_respuestas fr')
                ->select('
                    fr.id_respuesta,
                    fr.id_duda,
                    fr.id_usuario,
                    fr.respuesta,
                    fr.imagen_solucion,
                    fr.es_solucion_oficial,
                    fr.creado_en,
                    fr.editado_en,
                    fr.eliminado_en,
                    CONCAT(u.nombres, " ", u.apellidos) AS autor_nombre,
                    u.codigo_usuario AS autor_codigo,
                    r.nombre AS autor_rol
                ')
                ->join('usuarios u', 'u.id_usuario = fr.id_usuario')
                ->join('roles r', 'r.id_rol = u.id_rol')
                ->whereIn('fr.id_duda', $dudasIds)
                ->orderBy('fr.creado_en', 'ASC')
                ->get()->getResultArray();

            foreach ($respsRaw as $resp) {
                $eliminada = !empty($resp['eliminado_en']);
                $respuestasMap[(int) $resp['id_duda']][] = [
                    'id_respuesta'        => (int) $resp['id_respuesta'],
                    'id_duda'             => (int) $resp['id_duda'],
                    'id_usuario'          => (int) $resp['id_usuario'],
                    'autor_nombre'        => $resp['autor_nombre'],
                    'autor_codigo'        => $resp['autor_codigo'],
                    'autor_rol'           => $resp['autor_rol'],
                    'es_solucion_oficial' => (int) $resp['es_solucion_oficial'],
                    'creado_en'           => $resp['creado_en'],
                    'editado'             => !$eliminada && !empty($resp['editado_en']),
                    'eliminado'           => $eliminada,
                    'puede_editar'        => !$soloLectura && !$eliminada && ((int) $resp['id_usuario'] === $idEstudiante),
                    'puede_eliminar'      => !$soloLectura && !$eliminada && ((int) $resp['id_usuario'] === $idEstudiante),
                    'respuesta'           => $eliminada ? null : $resp['respuesta'],
                    'imagen_solucion'     => $eliminada ? null : $resp['imagen_solucion'],
                ];
            }
        }

        $foroPorSemana = [];
        foreach ($dudasRaw as $duda) {
            $numSem    = (int) $duda['numero_semana'];
            $idDuda    = (int) $duda['id_duda'];
            $eliminada = !empty($duda['eliminado_en']);

            $foroPorSemana[$numSem][] = [
                'id_duda'         => $idDuda,
                'id_usuario'      => (int) $duda['id_usuario'],
                'autor_nombre'    => $duda['autor_nombre'],
                'autor_codigo'    => $duda['autor_codigo'],
                'aula_nombre'     => $duda['aula_nombre'],
                'resuelto'        => (int) $duda['resuelto'],
                'creado_en'       => $duda['creado_en'],
                'editado'         => !$eliminada && !empty($duda['editado_en']),
                'eliminado'       => $eliminada,
                'puede_editar'    => !$soloLectura && !$eliminada && ((int) $duda['id_usuario'] === $idEstudiante),
                'puede_eliminar'  => !$soloLectura && !$eliminada && ((int) $duda['id_usuario'] === $idEstudiante),
                'consulta'        => $eliminada ? null : $duda['consulta'],
                'imagen_problema' => $eliminada ? null : $duda['imagen_problema'],
                'respuestas'      => $respuestasMap[$idDuda] ?? [],
            ];
        }

        // 4. Obtener exámenes activos agrupados por semana (solo semanas desbloqueadas)
        $examenesRaw = $db->table('examenes')
            ->where([
                'id_asignacion'    => $idAsignacion,
                'activo'           => 1,
                'numero_semana <=' => $semanaActual,
            ])
            ->get()->getResultArray();

        $examenesPorSemana = [];
        foreach ($examenesRaw as $ex) {
            $examenesPorSemana[(int) $ex['numero_semana']][] = $ex;
        }

        return view('estudiante/ver_curso', [
            'curso'             => $curso,
            'matricula'         => $ctx['matricula'],
            'matriculas'        => $ctx['matriculas'],
            'solo_lectura'      => $soloLectura,
            'semanas'           => $semanas,
            'foroPorSemana'     => $foroPorSemana,
            'examenesPorSemana' => $examenesPorSemana,
            'semana_actual'     => $semanaActual,
            'id_usuario_actual' => $idEstudiante,
        ]);
    }
}
