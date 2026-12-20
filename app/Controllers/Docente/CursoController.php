<?php

namespace App\Controllers\Docente;

use App\Controllers\BaseController;
use Config\Database;

class CursoController extends BaseController
{
    /**
     * Resuelve el contexto maestro (id_ciclo, id_curso, modalidad) a partir de id_asignacion,
     * validando que el docente autenticado tenga al menos una asignación en esa tupla.
     * No agrupa ni filtra por bloques académicos.
     */
    private function obtenerContextoCurso(int $idAsignacion, int $idDocente): ?array
    {
        $db = Database::connect();

        $asignacion = $db->table('asignaciones a')
            ->select('
                a.id_asignacion,
                a.id_aula,
                a.id_curso,
                a.id_docente,
                c.nombre AS curso,
                c.color_hex,
                au.id_ciclo,
                au.id_grupo,
                au.nombre AS aula,
                au.turno,
                au.modalidad,
                COALESCE(g.nombre, "Grupo único") AS grupo_nombre,
                COALESCE(g.semana_actual, 1) AS semana_actual,
                ci.nombre AS ciclo_nombre
            ')
            ->join('cursos c', 'c.id_curso = a.id_curso')
            ->join('aulas au', 'au.id_aula = a.id_aula')
            ->join('ciclos ci', 'ci.id_ciclo = au.id_ciclo')
            ->join('grupos_ciclo g', 'g.id_grupo = au.id_grupo', 'left')
            ->where('a.id_asignacion', $idAsignacion)
            ->get()->getRowArray();

        if (!$asignacion) {
            return null;
        }

        $idCiclo   = (int) $asignacion['id_ciclo'];
        $idCurso   = (int) $asignacion['id_curso'];
        $modalidad = $asignacion['modalidad'] ?: 'Presencial';

        // Validar que el docente autenticado tenga al menos una asignación en (id_ciclo, id_curso, modalidad)
        $aulasDocente = $db->table('asignaciones a')
            ->select('
                a.id_asignacion,
                au.id_aula,
                au.id_grupo,
                au.nombre AS aula_nombre,
                au.turno,
                au.modalidad,
                af.codigo AS codigo_fisico,
                COALESCE(g.nombre, "Grupo único") AS grupo_nombre,
                COALESCE(g.semana_actual, 1) AS semana_actual
            ')
            ->join('aulas au', 'au.id_aula = a.id_aula')
            ->join('aulas_fisicas af', 'af.id_aula_fisica = au.id_aula_fisica', 'left')
            ->join('grupos_ciclo g', 'g.id_grupo = au.id_grupo', 'left')
            ->where([
                'a.id_docente' => $idDocente,
                'a.id_curso'   => $idCurso,
                'au.id_ciclo'  => $idCiclo,
                'au.modalidad' => $modalidad,
            ])
            ->orderBy('g.id_grupo', 'ASC')
            ->orderBy('au.nombre', 'ASC')
            ->get()->getResultArray();

        if (empty($aulasDocente)) {
            return null;
        }

        // Todos los grupos activos del ciclo que comparten este material maestro (id_ciclo + modalidad)
        $gruposComparten = $db->table('aulas au')
            ->select('
                COALESCE(au.id_grupo, 0) AS id_grupo,
                COALESCE(g.nombre, "Grupo único") AS grupo_nombre,
                COALESCE(g.semana_actual, 1) AS semana_actual,
                COUNT(DISTINCT au.id_aula) AS total_aulas
            ')
            ->join('grupos_ciclo g', 'g.id_grupo = au.id_grupo', 'left')
            ->where([
                'au.id_ciclo'  => $idCiclo,
                'au.modalidad' => $modalidad,
            ])
            ->groupBy(['au.id_grupo', 'g.nombre', 'g.semana_actual'])
            ->orderBy('au.id_grupo', 'ASC')
            ->get()->getResultArray();

        // Grupos únicos donde enseña ESTE docente en (id_ciclo, id_curso, modalidad)
        $gruposDocenteMap = [];
        foreach ($aulasDocente as $ad) {
            $gid = (int) ($ad['id_grupo'] ?? 0);
            if (!isset($gruposDocenteMap[$gid])) {
                $gruposDocenteMap[$gid] = [
                    'id_grupo'           => $gid,
                    'grupo_nombre'       => $ad['grupo_nombre'],
                    'semana_actual'      => (int) $ad['semana_actual'],
                    'id_asignacion_base' => (int) $ad['id_asignacion'],
                ];
            }
        }
        $gruposDocente = array_values($gruposDocenteMap);

        // Dudas pendientes activas (resuelto = 0 AND eliminado_en IS NULL) en los grupos del docente
        $gIdsDocente = array_column($gruposDocente, 'id_grupo');
        $pendBuilder = $db->table('foro_dudas')
            ->where([
                'id_ciclo' => $idCiclo,
                'id_curso' => $idCurso,
                'resuelto' => 0,
            ])
            ->where('eliminado_en IS NULL', null, false);

        if (!empty($gIdsDocente)) {
            $nonZero = array_values(array_filter($gIdsDocente, static fn($g) => $g > 0));
            $hasZero = in_array(0, $gIdsDocente, true);
            $pendBuilder->groupStart();
            if (!empty($nonZero)) {
                $pendBuilder->whereIn('id_grupo', $nonZero);
            }
            if ($hasZero) {
                $pendBuilder->orWhere('id_grupo IS NULL', null, false);
            }
            $pendBuilder->groupEnd();
        }
        $pendientesForo = $pendBuilder->countAllResults();

        return [
            'db'               => $db,
            'asignacion'       => $asignacion,
            'id_ciclo'         => $idCiclo,
            'id_curso'         => $idCurso,
            'modalidad'        => $modalidad,
            'aulas_docente'    => $aulasDocente,
            'ids_docente'      => array_map('intval', array_column($aulasDocente, 'id_asignacion')),
            'grupos_comparten' => $gruposComparten,
            'grupos_docente'   => $gruposDocente,
            'pendientes_foro'  => $pendientesForo,
        ];
    }

    public function ver(int $idAsignacion)
    {
        $ctx = $this->obtenerContextoCurso($idAsignacion, (int) session()->get('id_usuario'));
        if (!$ctx) {
            return redirect()->to('/docente/dashboard')->with('error', 'Curso no encontrado o sin permisos.');
        }

        $db = $ctx['db'];

        // Operar directamente sobre curso_semanas + semanas_archivos por id_curso_semana
        $semanasRaw = $db->table('curso_semanas cs')
            ->select('cs.*, CONCAT(u.nombres, " ", u.apellidos) AS actualizado_por_nombre')
            ->join('usuarios u', 'u.id_usuario = cs.actualizado_por', 'left')
            ->where([
                'cs.id_ciclo'  => $ctx['id_ciclo'],
                'cs.id_curso'  => $ctx['id_curso'],
                'cs.modalidad' => $ctx['modalidad'],
            ])
            ->orderBy('cs.numero_semana', 'ASC')
            ->get()->getResultArray();

        $semanas = [];
        foreach ($semanasRaw as $sem) {
            $idCs = (int) $sem['id_curso_semana'];
            $sem['archivos'] = $db->table('semanas_archivos')
                ->where('id_curso_semana', $idCs)
                ->orderBy('id_archivo', 'ASC')
                ->get()->getResultArray();
            $semanas[(int) $sem['numero_semana']] = $sem;
        }

        // Semana de referencia para destacar la tarjeta superior (semana actual del grupo de la asignación o la mayor activa)
        $semanaActual = max(1, min(16, (int) ($ctx['asignacion']['semana_actual'] ?? 1)));

        return view('docente/gestion_curso', [
            'asignacion'       => $ctx['asignacion'],
            'aulas_grupo'      => $ctx['aulas_docente'],
            'grupos_comparten' => $ctx['grupos_comparten'],
            'semanas'          => $semanas,
            'semana_actual'    => $semanaActual,
            'pendientes_foro'  => $ctx['pendientes_foro'],
            'tab_activa'       => 'contenido',
        ]);
    }

    public function foro(int $idAsignacion)
    {
        $idDocente = (int) session()->get('id_usuario');
        $ctx       = $this->obtenerContextoCurso($idAsignacion, $idDocente);
        if (!$ctx) {
            return redirect()->to('/docente/dashboard')->with('error', 'Curso no encontrado o sin permisos.');
        }

        $db            = $ctx['db'];
        $gruposDocente = $ctx['grupos_docente'];

        // Grupo seleccionado (por query ?grupo=X o por la asignación actual)
        $grupoDefault = (int) ($ctx['asignacion']['id_grupo'] ?? ($gruposDocente[0]['id_grupo'] ?? 0));
        $grupoParam   = $this->request->getGet('grupo');
        $grupoSelId   = ($grupoParam !== null && $grupoParam !== '') ? (int) $grupoParam : $grupoDefault;

        $grupoSel = null;
        foreach ($gruposDocente as $gd) {
            if ((int) $gd['id_grupo'] === $grupoSelId) {
                $grupoSel = $gd;
                break;
            }
        }
        if (!$grupoSel) {
            $grupoSel   = $gruposDocente[0];
            $grupoSelId = (int) $grupoSel['id_grupo'];
        }

        // Filtro opcional de semana (0 = todas)
        $semanaFiltro = (int) ($this->request->getGet('semana') ?? 0);
        if ($semanaFiltro < 0 || $semanaFiltro > 16) {
            $semanaFiltro = 0;
        }

        // Consultar dudas del grupo seleccionado (incluye eliminadas para preservar hilos con respuestas, sin filtrar texto/imagen)
        $dudasBuilder = $db->table('foro_dudas fd')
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
                COALESCE(cs.titulo, CONCAT("Semana ", LPAD(fd.numero_semana, 2, "0"))) AS titulo_tema,
                au.nombre AS aula_nombre,
                CONCAT(u.nombres, " ", u.apellidos) AS estudiante_nombre
            ')
            ->join('aulas au', 'au.id_aula = fd.id_aula', 'left')
            ->join(
                'curso_semanas cs',
                'cs.id_ciclo = fd.id_ciclo AND cs.id_curso = fd.id_curso AND cs.numero_semana = fd.numero_semana AND cs.modalidad = ' . $db->escape($ctx['modalidad']),
                'left'
            )
            ->join('usuarios u', 'u.id_usuario = fd.id_usuario')
            ->where([
                'fd.id_ciclo' => $ctx['id_ciclo'],
                'fd.id_curso' => $ctx['id_curso'],
            ]);

        if ($grupoSelId > 0) {
            $dudasBuilder->where('fd.id_grupo', $grupoSelId);
        } else {
            $dudasBuilder->where('fd.id_grupo IS NULL', null, false);
        }

        if ($semanaFiltro > 0) {
            $dudasBuilder->where('fd.numero_semana', $semanaFiltro);
        }

        $dudasRaw = $dudasBuilder
            ->orderBy('fd.resuelto', 'ASC')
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
                    'autor_rol'           => $resp['autor_rol'],
                    'es_solucion_oficial' => (int) $resp['es_solucion_oficial'],
                    'creado_en'           => $resp['creado_en'],
                    'editado'             => !$eliminada && !empty($resp['editado_en']),
                    'eliminado'           => $eliminada,
                    'puede_editar'        => !$eliminada && ((int) $resp['id_usuario'] === $idDocente),
                    'puede_eliminar'      => !$eliminada,
                    // Privacidad: nunca enviar texto ni ruta de imagen al HTML cuando está eliminada
                    'respuesta'           => $eliminada ? null : $resp['respuesta'],
                    'imagen_solucion'     => $eliminada ? null : $resp['imagen_solucion'],
                ];
            }
        }

        $dudas          = [];
        $pendientesGrupo = 0;
        foreach ($dudasRaw as $d) {
            $idDuda    = (int) $d['id_duda'];
            $eliminada = !empty($d['eliminado_en']);
            $resps     = $respuestasMap[$idDuda] ?? [];

            if (!$eliminada && (int) $d['resuelto'] === 0) {
                $pendientesGrupo++;
            }

            $dudas[] = [
                'id_duda'           => $idDuda,
                'id_usuario'        => (int) $d['id_usuario'],
                'numero_semana'     => (int) $d['numero_semana'],
                'titulo_tema'       => $d['titulo_tema'],
                'aula_nombre'       => $d['aula_nombre'],
                'estudiante_nombre' => $d['estudiante_nombre'],
                'resuelto'          => (int) $d['resuelto'],
                'creado_en'         => $d['creado_en'],
                'editado'           => !$eliminada && !empty($d['editado_en']),
                'eliminado'         => $eliminada,
                'puede_eliminar'    => !$eliminada,
                // Privacidad: nunca enviar texto ni ruta de imagen al HTML cuando está eliminada
                'consulta'          => $eliminada ? null : $d['consulta'],
                'imagen_problema'   => $eliminada ? null : $d['imagen_problema'],
                'respuestas'        => $resps,
            ];
        }

        return view('docente/gestion_foro', [
            'asignacion'       => $ctx['asignacion'],
            'aulas_grupo'      => $ctx['aulas_docente'],
            'grupos_docente'   => $gruposDocente,
            'grupo_sel'        => $grupoSel,
            'semana_filtro'    => $semanaFiltro,
            'dudas'            => $dudas,
            'pendientes_grupo' => $pendientesGrupo,
            'pendientes_foro'  => $ctx['pendientes_foro'],
            'tab_activa'       => 'foro',
        ]);
    }

    public function asistencias(int $idAsignacion)
    {
        $idDocente = (int) session()->get('id_usuario');
        $ctx       = $this->obtenerContextoCurso($idAsignacion, $idDocente);
        if (!$ctx) {
            return redirect()->to('/docente/dashboard')->with('error', 'Curso no encontrado o sin permisos.');
        }

        $db          = $ctx['db'];
        $aulaSelAsig = (int) ($this->request->getGet('asig') ?: $idAsignacion);
        $ahoraLima   = new \DateTimeImmutable('now', new \DateTimeZone('America/Lima'));
        $fechaHoy    = $ahoraLima->format('Y-m-d');

        // Verificar que la asignación seleccionada pertenezca al docente dentro de este curso maestro
        if (!in_array($aulaSelAsig, $ctx['ids_docente'], true)) {
            $aulaSelAsig = $ctx['ids_docente'][0];
        }

        $aulaSel = $db->table('asignaciones a')
            ->select('a.id_asignacion, au.id_aula, au.nombre AS aula_nombre, au.turno, au.modalidad, af.codigo AS codigo_fisico, COALESCE(g.nombre, "Grupo único") AS grupo_nombre, COALESCE(g.semana_actual, 1) AS semana_actual')
            ->join('aulas au', 'au.id_aula = a.id_aula')
            ->join('aulas_fisicas af', 'af.id_aula_fisica = au.id_aula_fisica', 'left')
            ->join('grupos_ciclo g', 'g.id_grupo = au.id_grupo', 'left')
            ->where('a.id_asignacion', $aulaSelAsig)
            ->get()->getRowArray();

        $estudiantes = $db->table('matriculas m')
            ->select('u.id_usuario, u.codigo_usuario, u.nombres, u.apellidos, aa.id_asistencia, aa.hora_registro, aa.metodo')
            ->join('usuarios u', 'u.id_usuario = m.id_estudiante')
            ->join('asistencias_aula aa', "aa.id_estudiante = u.id_usuario AND aa.id_asignacion = {$aulaSelAsig} AND aa.fecha = '{$fechaHoy}'", 'left')
            ->where('m.id_aula', $aulaSel['id_aula'])
            ->orderBy('u.apellidos', 'ASC')
            ->get()->getResultArray();

        // Selector rápido superior: clases de hoy y todas las clases/secciones activas del docente
        $diasMapa = [1 => 'Lunes', 2 => 'Martes', 3 => 'Miércoles', 4 => 'Jueves', 5 => 'Viernes', 6 => 'Sábado'];
        $numDia   = (int) $ahoraLima->format('N');
        $diaHoy   = ($numDia === 7) ? 'Lunes' : ($diasMapa[$numDia] ?? 'Lunes');

        $clasesHoyDocente = $db->table('horarios h')
            ->select('
                h.dia_semana, h.hora_inicio, h.hora_fin,
                a.id_asignacion, c.nombre AS curso_nombre,
                au.nombre AS aula_nombre, au.turno, au.modalidad, af.codigo AS codigo_fisico,
                COALESCE(g.nombre, "Grupo único") AS grupo_nombre
            ')
            ->join('asignaciones a', 'a.id_asignacion = h.id_asignacion')
            ->join('cursos c', 'c.id_curso = a.id_curso')
            ->join('aulas au', 'au.id_aula = a.id_aula')
            ->join('ciclos ci', 'ci.id_ciclo = au.id_ciclo')
            ->join('aulas_fisicas af', 'af.id_aula_fisica = au.id_aula_fisica', 'left')
            ->join('grupos_ciclo g', 'g.id_grupo = au.id_grupo', 'left')
            ->where(['a.id_docente' => $idDocente, 'ci.activo' => 1, 'h.dia_semana' => $diaHoy])
            ->orderBy('h.hora_inicio', 'ASC')
            ->get()->getResultArray();

        $todasClasesSemana = $db->table('asignaciones a')
            ->select('
                a.id_asignacion,
                c.nombre AS curso_nombre,
                au.nombre AS aula_nombre,
                au.turno,
                au.modalidad,
                af.codigo AS codigo_fisico,
                ci.nombre AS ciclo_nombre,
                COALESCE(g.nombre, "Grupo único") AS grupo_nombre,
                (SELECT GROUP_CONCAT(CONCAT(LEFT(h2.dia_semana, 3), " ", DATE_FORMAT(h2.hora_inicio, "%H:%i")) ORDER BY FIELD(h2.dia_semana, "Lunes","Martes","Miércoles","Jueves","Viernes","Sábado"), h2.hora_inicio SEPARATOR ", ")
                 FROM horarios h2 WHERE h2.id_asignacion = a.id_asignacion) AS horario_resumen
            ', false)
            ->join('cursos c', 'c.id_curso = a.id_curso')
            ->join('aulas au', 'au.id_aula = a.id_aula')
            ->join('ciclos ci', 'ci.id_ciclo = au.id_ciclo')
            ->join('aulas_fisicas af', 'af.id_aula_fisica = au.id_aula_fisica', 'left')
            ->join('grupos_ciclo g', 'g.id_grupo = au.id_grupo', 'left')
            ->where(['a.id_docente' => $idDocente, 'ci.activo' => 1])
            ->orderBy('ci.id_ciclo', 'ASC')
            ->orderBy('c.nombre', 'ASC')
            ->orderBy('au.nombre', 'ASC')
            ->get()->getResultArray();

        return view('docente/gestion_asistencias', [
            'asignacion'          => $ctx['asignacion'],
            'aulas_grupo'         => $ctx['aulas_docente'],
            'aula_sel'            => $aulaSel,
            'estudiantes'         => $estudiantes,
            'fecha_hoy'           => $fechaHoy,
            'dia_hoy'             => $diaHoy,
            'clases_hoy_docente'  => $clasesHoyDocente,
            'todas_clases_semana' => $todasClasesSemana,
            'semana_actual'       => max(1, min(16, (int) ($aulaSel['semana_actual'] ?? 1))),
            'pendientes_foro'     => $ctx['pendientes_foro'],
            'tab_activa'          => 'asistencias',
        ]);
    }

    public function guardarSemana()
    {
        $idAsignacion = (int) $this->request->getPost('id_asignacion');
        $numSemana    = (int) $this->request->getPost('numero_semana');
        $idDocente    = (int) session()->get('id_usuario');

        $reglas = [
            'id_asignacion' => 'required|is_natural_no_zero',
            'numero_semana' => 'required|integer|greater_than_equal_to[1]|less_than_equal_to[16]',
            'titulo'        => 'required|min_length[3]|max_length[255]',
        ];

        if (!$this->validate($reglas)) {
            return redirect()->back()->with('error', 'Revisa los datos ingresados (el título debe tener al menos 3 caracteres).');
        }

        $ctx = $this->obtenerContextoCurso($idAsignacion, $idDocente);
        if (!$ctx) {
            return redirect()->to('/docente/dashboard')->with('error', 'Acceso denegado a este curso.');
        }

        $db          = $ctx['db'];
        $titulo      = trim((string) $this->request->getPost('titulo'));
        $descripcion = trim((string) $this->request->getPost('descripcion')) ?: null;
        $enlaceVideo = trim((string) $this->request->getPost('enlace_video')) ?: null;
        $publicado   = $this->request->getPost('publicado') === '1' ? 1 : 0;

        // Procesar archivos subidos directamente hacia curso_semanas
        $archivosSubidos = [];
        $files           = $this->request->getFileMultiple('archivos');
        $extPermitidas   = ['pdf', 'pptx', 'docx', 'xlsx', 'zip', 'png', 'jpg', 'jpeg'];

        if (!empty($files)) {
            $rutaDestino = WRITEPATH . 'uploads/materiales';
            if (!is_dir($rutaDestino)) {
                mkdir($rutaDestino, 0755, true);
            }

            foreach ($files as $archivo) {
                if ($archivo && $archivo->isValid() && !$archivo->hasMoved()) {
                    $ext = strtolower($archivo->getClientExtension());
                    if (!in_array($ext, $extPermitidas, true) || $archivo->getSizeByUnit('mb') > 15) {
                        continue;
                    }
                    $nuevoNombre = $archivo->getRandomName();
                    $archivo->move($rutaDestino, $nuevoNombre);
                    $archivosSubidos[] = [
                        'nombre_original' => $archivo->getClientName(),
                        'ruta'            => 'uploads/materiales/' . $nuevoNombre,
                    ];
                }
            }
        }

        $csExistente = $db->table('curso_semanas')
            ->where([
                'id_ciclo'      => $ctx['id_ciclo'],
                'id_curso'      => $ctx['id_curso'],
                'modalidad'     => $ctx['modalidad'],
                'numero_semana' => $numSemana,
            ])
            ->get()->getRowArray();

        $datosCs = [
            'titulo'          => $titulo,
            'descripcion'     => $descripcion,
            'enlace_video'    => $enlaceVideo,
            'publicado'       => $publicado,
            'actualizado_por' => $idDocente,
            'actualizado_en'  => date('Y-m-d H:i:s'),
        ];

        if ($csExistente) {
            $idCursoSemana = (int) $csExistente['id_curso_semana'];
            $db->table('curso_semanas')->where('id_curso_semana', $idCursoSemana)->update($datosCs);
        } else {
            $db->table('curso_semanas')->insert(array_merge($datosCs, [
                'id_ciclo'      => $ctx['id_ciclo'],
                'id_curso'      => $ctx['id_curso'],
                'modalidad'     => $ctx['modalidad'],
                'numero_semana' => $numSemana,
            ]));
            $idCursoSemana = (int) $db->insertID();
        }

        foreach ($archivosSubidos as $arch) {
            $db->table('semanas_archivos')->insert([
                'id_contenido'    => null,
                'id_curso_semana' => $idCursoSemana,
                'nombre_original' => $arch['nombre_original'],
                'ruta'            => $arch['ruta'],
            ]);
        }

        $estadoTxt = $publicado === 1 ? 'Publicado' : 'Borrador';
        $extraArch = count($archivosSubidos) > 0 ? ' · ' . count($archivosSubidos) . ' archivo(s) subido(s)' : '';
        return redirect()->to('/docente/curso/' . $idAsignacion)
                         ->with('mensaje', "Semana " . str_pad((string) $numSemana, 2, '0', STR_PAD_LEFT) . " guardada como {$estadoTxt}{$extraArch}.");
    }

    public function togglePublicado()
    {
        $idCursoSemana = (int) $this->request->getPost('id_curso_semana');
        $idAsignacion  = (int) $this->request->getPost('id_asignacion');
        $idDocente     = (int) session()->get('id_usuario');
        $db            = Database::connect();

        $cs = $db->table('curso_semanas')->where('id_curso_semana', $idCursoSemana)->get()->getRowArray();
        if (!$cs) {
            return redirect()->back()->with('error', 'Semana no encontrada.');
        }

        // Validar que el docente autenticado esté asignado a (id_ciclo, id_curso, modalidad)
        $autorizado = $db->table('asignaciones a')
            ->join('aulas au', 'au.id_aula = a.id_aula')
            ->where([
                'a.id_docente' => $idDocente,
                'a.id_curso'   => (int) $cs['id_curso'],
                'au.id_ciclo'  => (int) $cs['id_ciclo'],
                'au.modalidad' => $cs['modalidad'],
            ])
            ->countAllResults();

        if ($autorizado === 0) {
            return redirect()->to('/docente/dashboard')->with('error', 'No tienes permisos para modificar esta semana.');
        }

        $nuevoEstado = ((int) $cs['publicado'] === 1) ? 0 : 1;
        $db->table('curso_semanas')
            ->where('id_curso_semana', $idCursoSemana)
            ->update([
                'publicado'       => $nuevoEstado,
                'actualizado_por' => $idDocente,
                'actualizado_en'  => date('Y-m-d H:i:s'),
            ]);

        $estadoTxt = $nuevoEstado === 1 ? 'Publicado' : 'Borrador';
        $destino   = $idAsignacion > 0 ? '/docente/curso/' . $idAsignacion : '/docente/dashboard';
        return redirect()->to($destino)->with('mensaje', 'Semana ' . str_pad((string) $cs['numero_semana'], 2, '0', STR_PAD_LEFT) . " cambiada a {$estadoTxt}.");
    }

    public function eliminarArchivo(int $idArchivo)
    {
        $db           = Database::connect();
        $idDocente    = (int) session()->get('id_usuario');
        $idAsignacion = (int) $this->request->getPost('id_asignacion');

        // Validar directamente contra curso_semanas y pertenencia del docente a (id_ciclo, id_curso, modalidad)
        $archivo = $db->table('semanas_archivos sa')
            ->select('sa.*, cs.id_ciclo, cs.id_curso, cs.modalidad')
            ->join('curso_semanas cs', 'cs.id_curso_semana = sa.id_curso_semana')
            ->where('sa.id_archivo', $idArchivo)
            ->get()->getRowArray();

        if (!$archivo) {
            return redirect()->back()->with('error', 'Archivo no encontrado.');
        }

        $autorizado = $db->table('asignaciones a')
            ->join('aulas au', 'au.id_aula = a.id_aula')
            ->where([
                'a.id_docente' => $idDocente,
                'a.id_curso'   => (int) $archivo['id_curso'],
                'au.id_ciclo'  => (int) $archivo['id_ciclo'],
                'au.modalidad' => $archivo['modalidad'],
            ])
            ->countAllResults();

        if ($autorizado === 0) {
            return redirect()->to('/docente/dashboard')->with('error', 'No tienes permisos para eliminar este archivo.');
        }

        $db->table('semanas_archivos')->where('id_archivo', $idArchivo)->delete();

        // Actualizar auditoría de última edición en curso_semanas
        $db->table('curso_semanas')
            ->where('id_curso_semana', (int) $archivo['id_curso_semana'])
            ->update([
                'actualizado_por' => $idDocente,
                'actualizado_en'  => date('Y-m-d H:i:s'),
            ]);

        // Borrar archivo físico solo si ninguna otra fila lo referencia
        $usos = $db->table('semanas_archivos')->where('ruta', $archivo['ruta'])->countAllResults();
        if ($usos === 0 && is_file(WRITEPATH . $archivo['ruta'])) {
            unlink(WRITEPATH . $archivo['ruta']);
        }

        if ($idAsignacion > 0) {
            return redirect()->to('/docente/curso/' . $idAsignacion)->with('mensaje', 'Archivo eliminado correctamente.');
        }
        return redirect()->back()->with('mensaje', 'Archivo eliminado correctamente.');
    }
}
