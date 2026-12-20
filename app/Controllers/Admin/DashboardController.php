<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Libraries\DocenteContingenciaService;
use Config\Database;

class DashboardController extends BaseController
{
    public function index()
    {
        $db = Database::connect();

        // 1. KPIs sintéticos
        $totalEstudiantesActivos = $db->table('matriculas m')
            ->join('aulas a', 'a.id_aula = m.id_aula')
            ->join('ciclos c', 'c.id_ciclo = a.id_ciclo')
            ->join('usuarios u', 'u.id_usuario = m.id_estudiante')
            ->where(['c.activo' => 1, 'u.id_rol' => 3, 'u.estado' => 1])
            ->countAllResults();

        $totalDocentes = $db->table('usuarios')
            ->where(['id_rol' => 2, 'estado' => 1])
            ->countAllResults();

        $seccionesActivas = $db->table('aulas a')
            ->select('
                a.id_aula,
                a.nombre,
                a.turno,
                a.modalidad,
                a.capacidad,
                c.nombre AS ciclo_nombre,
                c.tipo AS ciclo_tipo,
                COALESCE(g.nombre, "Sin grupo") AS grupo_nombre,
                af.codigo AS codigo_fisico,
                (SELECT COUNT(*) FROM matriculas m WHERE m.id_aula = a.id_aula) AS matriculados,
                (SELECT COUNT(*) FROM asignaciones asig WHERE asig.id_aula = a.id_aula AND asig.id_docente IS NULL) AS cursos_sin_docente,
                (SELECT COUNT(*) FROM horarios h INNER JOIN asignaciones asig2 ON asig2.id_asignacion = h.id_asignacion WHERE asig2.id_aula = a.id_aula) AS total_bloques_horario
            ')
            ->join('ciclos c', 'c.id_ciclo = a.id_ciclo')
            ->join('grupos_ciclo g', 'g.id_grupo = a.id_grupo', 'left')
            ->join('aulas_fisicas af', 'af.id_aula_fisica = a.id_aula_fisica', 'left')
            ->where('c.activo', 1)
            ->orderBy('c.id_ciclo', 'ASC')
            ->orderBy('g.id_grupo', 'ASC')
            ->orderBy('a.nombre', 'ASC')
            ->get()->getResultArray();

        $totalSecciones    = count($seccionesActivas);
        $totalPresenciales = 0;
        $totalVirtuales    = 0;

        // 2. Alertas operativas reales del ciclo activo
        $alertasSinDocente = [];
        $alertasSinHorario = [];
        $alertasAforoAlto  = [];

        foreach ($seccionesActivas as $sec) {
            if (($sec['modalidad'] ?? 'Presencial') === 'Virtual') {
                $totalVirtuales++;
            } else {
                $totalPresenciales++;
            }

            $sec['salon_label'] = formatear_salon(
                $sec['nombre'] ?? '',
                $sec['codigo_fisico'] ?? null,
                ($sec['modalidad'] ?? '') === 'Virtual'
            );

            if ((int) $sec['cursos_sin_docente'] > 0) {
                $alertasSinDocente[] = $sec;
            }
            if ((int) $sec['total_bloques_horario'] === 0) {
                $alertasSinHorario[] = $sec;
            }

            $cap  = max(1, (int) $sec['capacidad']);
            $mat  = (int) $sec['matriculados'];
            $pct  = round(($mat / $cap) * 100, 1);
            if ($pct >= 90.0) {
                $sec['porcentaje_aforo'] = $pct;
                $alertasAforoAlto[]      = $sec;
            }
        }

        // 3. Dudas activas pendientes globales en ciclos activos (resuelto = 0 AND eliminado_en IS NULL)
        $dudasPendientes = $db->table('foro_dudas fd')
            ->join('ciclos c', 'c.id_ciclo = fd.id_ciclo', 'left')
            ->where('fd.resuelto', 0)
            ->where('fd.eliminado_en IS NULL', null, false)
            ->groupStart()
                ->where('c.activo', 1)
                ->orWhere('fd.id_ciclo IS NULL', null, false)
            ->groupEnd()
            ->countAllResults();

        // 4. Resumen de grupos activos con semana_actual y secciones/alumnos
        $gruposActivos = $db->table('grupos_ciclo g')
            ->select('
                g.id_grupo,
                g.nombre AS grupo_nombre,
                g.semana_actual,
                g.fecha_inicio,
                c.id_ciclo,
                c.nombre AS ciclo_nombre,
                c.tipo AS ciclo_tipo,
                c.duracion_semanas,
                (SELECT COUNT(*) FROM aulas a WHERE a.id_grupo = g.id_grupo) AS total_secciones,
                (SELECT COUNT(*) FROM matriculas m INNER JOIN aulas a2 ON a2.id_aula = m.id_aula WHERE a2.id_grupo = g.id_grupo) AS total_matriculados
            ')
            ->join('ciclos c', 'c.id_ciclo = g.id_ciclo')
            ->where(['c.activo' => 1, 'g.activo' => 1])
            ->orderBy('c.id_ciclo', 'ASC')
            ->orderBy('g.id_grupo', 'ASC')
            ->get()->getResultArray();

        $totalBloquesHorario = array_sum(array_map(static fn($s) => (int) $s['total_bloques_horario'], $seccionesActivas));

        // 5. Preinscripciones públicas pendientes de revisión
        $preinscripcionesPendientes = (int) $db->table('preinscripciones')
            ->where('estado', 'pendiente')
            ->countAllResults();

        // 6. Alertas de contingencia docente (en licencia/inactivo con bloques asignados en ciclo activo)
        $contingenciaSvc            = new DocenteContingenciaService();
        $alertasContingenciaDocente = $contingenciaSvc->obtenerDocentesConAlertaContingencia($db);

        return view('admin/dashboard', [
            'total_estudiantes'            => $totalEstudiantesActivos,
            'total_docentes'               => $totalDocentes,
            'total_secciones'              => $totalSecciones,
            'total_presenciales'           => $totalPresenciales,
            'total_virtuales'              => $totalVirtuales,
            'total_horarios'               => $totalBloquesHorario,
            'dudas_pendientes'             => $dudasPendientes,
            'preinscripciones_pendientes'  => $preinscripcionesPendientes,
            'alertas_contingencia_docente' => $alertasContingenciaDocente,
            'alertas_sin_docente'          => $alertasSinDocente,
            'alertas_sin_horario'          => $alertasSinHorario,
            'alertas_aforo_alto'           => $alertasAforoAlto,
            'grupos_activos'               => $gruposActivos,
        ]);
    }

    /**
     * Endpoint JSON protegido (role:admin) para búsqueda en vivo desde la paleta Ctrl+K.
     * Busca estudiantes por código, DNI o apellidos/nombres (y docentes para contingencia rápida).
     */
    public function busquedaRapida()
    {
        $q = trim((string) $this->request->getGet('q'));
        if (mb_strlen($q, 'UTF-8') < 2) {
            return $this->response->setJSON([
                'ok'          => true,
                'estudiantes' => [],
                'docentes'    => [],
            ]);
        }

        $db = Database::connect();

        $estudiantesRaw = $db->table('usuarios u')
            ->select('
                u.id_usuario,
                u.codigo_usuario,
                u.dni,
                u.nombres,
                u.apellidos,
                u.estado,
                (SELECT au.nombre
                 FROM matriculas m
                 INNER JOIN aulas au ON au.id_aula = m.id_aula
                 WHERE m.id_estudiante = u.id_usuario
                 ORDER BY m.id_matricula DESC
                 LIMIT 1) AS aula_nombre,
                (SELECT c.nombre
                 FROM matriculas m2
                 INNER JOIN aulas au2 ON au2.id_aula = m2.id_aula
                 INNER JOIN ciclos c ON c.id_ciclo = au2.id_ciclo
                 WHERE m2.id_estudiante = u.id_usuario
                 ORDER BY m2.id_matricula DESC
                 LIMIT 1) AS ciclo_nombre
            ')
            ->where('u.id_rol', 3)
            ->groupStart()
                ->like('u.codigo_usuario', $q)
                ->orLike('u.dni', $q)
                ->orLike('u.apellidos', $q)
                ->orLike('u.nombres', $q)
            ->groupEnd()
            ->orderBy('u.apellidos', 'ASC')
            ->limit(8)
            ->get()->getResultArray();

        $estudiantes = [];
        foreach ($estudiantesRaw as $est) {
            $estudiantes[] = [
                'id_usuario'      => (int) $est['id_usuario'],
                'codigo_usuario'  => (string) ($est['codigo_usuario'] ?? ''),
                'dni'             => (string) ($est['dni'] ?? ''),
                'nombre_completo' => trim((string) $est['apellidos'] . ', ' . (string) $est['nombres']),
                'aula_nombre'     => (string) ($est['aula_nombre'] ?? 'Sin matrícula'),
                'ciclo_nombre'    => (string) ($est['ciclo_nombre'] ?? ''),
                'estado'          => (int) ($est['estado'] ?? 0),
                'url_editar'      => base_url('admin/estudiantes/editar/' . (int) $est['id_usuario']),
                'url_carnet'      => base_url('admin/estudiantes/carnet/' . (int) $est['id_usuario']),
            ];
        }

        $docentesRaw = $db->table('usuarios u')
            ->select('u.id_usuario, u.codigo_usuario, u.dni, u.nombres, u.apellidos, u.estado_operativo')
            ->where('u.id_rol', 2)
            ->groupStart()
                ->like('u.codigo_usuario', $q)
                ->orLike('u.dni', $q)
                ->orLike('u.apellidos', $q)
                ->orLike('u.nombres', $q)
            ->groupEnd()
            ->orderBy('u.apellidos', 'ASC')
            ->limit(4)
            ->get()->getResultArray();

        $docentes = [];
        foreach ($docentesRaw as $doc) {
            $docentes[] = [
                'id_usuario'       => (int) $doc['id_usuario'],
                'codigo_usuario'   => (string) ($doc['codigo_usuario'] ?? ''),
                'dni'              => (string) ($doc['dni'] ?? ''),
                'nombre_completo'  => trim((string) $doc['apellidos'] . ', ' . (string) $doc['nombres']),
                'estado_operativo' => (string) ($doc['estado_operativo'] ?? 'activo'),
                'url_reasignar'    => base_url('admin/docentes?reasignar=' . (int) $doc['id_usuario']),
            ];
        }

        return $this->response->setJSON([
            'ok'          => true,
            'estudiantes' => $estudiantes,
            'docentes'    => $docentes,
        ]);
    }
}
