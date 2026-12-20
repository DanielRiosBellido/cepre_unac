<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Libraries\DocenteContingenciaService;
use Config\Database;

class AulaController extends BaseController
{
    public function index()
    {
        $db        = Database::connect();
        $categoria = (string) ($this->request->getGet('categoria') ?: 'todos');

        $idAulaSeleccionada = (int) $this->request->getGet('aula');
        $tabParam           = (string) ($this->request->getGet('tab') ?: '');
        if (in_array($tabParam, ['secciones', 'horarios', 'mapa'], true)) {
            $tabActiva = $tabParam;
        } elseif ($idAulaSeleccionada > 0) {
            $tabActiva = 'horarios';
        } else {
            $tabActiva = 'secciones';
        }

        // Ciclos activos, grupos y sedes
        $ciclos = $db->table('ciclos')
            ->where('activo', 1)
            ->orderBy("FIELD(tipo, 'Regular', 'Reforzamiento', 'Intensivo')", '', false)
            ->orderBy('id_ciclo', 'ASC')
            ->get()->getResultArray();

        $grupos = $db->table('grupos_ciclo g')
            ->select('g.*')
            ->join('ciclos ci', 'ci.id_ciclo = g.id_ciclo')
            ->where(['ci.activo' => 1, 'g.activo' => 1])
            ->orderBy('g.id_ciclo', 'ASC')
            ->orderBy('g.id_grupo', 'ASC')
            ->get()->getResultArray();

        $sedes = $db->table('sedes')
            ->where('activo', 1)
            ->orderBy('id_sede', 'ASC')
            ->get()->getResultArray();

        // Todas las aulas físicas activas (ordenadas por sede, piso y número)
        $aulasFisicas = $db->table('aulas_fisicas')
            ->where('activo', 1)
            ->orderBy('id_sede', 'ASC')
            ->orderBy('piso', 'ASC')
            ->orderBy('numero_aula', 'ASC')
            ->get()->getResultArray();

        // Secciones activas (incluye capacidad_fisica para mostrar nota discreta si capacidad < capacidad_fisica)
        $builder = $db->table('aulas')
            ->select('
                aulas.*,
                ciclos.nombre AS ciclo,
                ciclos.tipo AS tipo_ciclo,
                COALESCE(grupos_ciclo.nombre, "Sin grupo") AS grupo_nombre,
                COALESCE(sedes.nombre, "Sede Central") AS sede_nombre,
                aulas_fisicas.codigo AS codigo_fisico,
                aulas_fisicas.piso,
                aulas_fisicas.capacidad_estandar AS capacidad_fisica,
                (SELECT COUNT(*) FROM matriculas m WHERE m.id_aula = aulas.id_aula) AS matriculados,
                (SELECT COUNT(*) FROM asignaciones asig WHERE asig.id_aula = aulas.id_aula AND asig.id_docente IS NULL) AS cursos_sin_docente,
                (SELECT COUNT(*) FROM horarios h INNER JOIN asignaciones asig2 ON asig2.id_asignacion = h.id_asignacion WHERE asig2.id_aula = aulas.id_aula) AS total_bloques_horario
            ')
            ->join('ciclos', 'ciclos.id_ciclo = aulas.id_ciclo')
            ->join('grupos_ciclo', 'grupos_ciclo.id_grupo = aulas.id_grupo', 'left')
            ->join('sedes', 'sedes.id_sede = aulas.id_sede', 'left')
            ->join('aulas_fisicas', 'aulas_fisicas.id_aula_fisica = aulas.id_aula_fisica', 'left')
            ->where('ciclos.activo', 1);

        if ($categoria === 'regular') {
            $builder->where('ciclos.tipo', 'Regular')->where('aulas.modalidad', 'Presencial');
        } elseif ($categoria === 'repaso') {
            $builder->where('ciclos.tipo', 'Reforzamiento');
        } elseif ($categoria === 'virtual') {
            $builder->where('aulas.modalidad', 'Virtual');
        }

        $seccionesActivas = $builder
            ->orderBy('ciclos.id_ciclo', 'ASC')
            ->orderBy('grupos_ciclo.id_grupo', 'ASC')
            ->orderBy('aulas.nombre', 'ASC')
            ->get()->getResultArray();

        // Mapa global de ocupaciones físicas por (id_ciclo, turno, id_aula_fisica) para deshabilitar ocupados en modales
        $ocupacionesModal = [];
        $ocupRaw = $db->table('aulas a')
            ->select('a.id_aula, a.id_ciclo, a.turno, a.id_aula_fisica, a.nombre, COALESCE(g.nombre, "Sin grupo") AS grupo_nombre')
            ->join('ciclos c', 'c.id_ciclo = a.id_ciclo')
            ->join('grupos_ciclo g', 'g.id_grupo = a.id_grupo', 'left')
            ->where('c.activo', 1)
            ->where('a.id_aula_fisica IS NOT NULL', null, false)
            ->get()->getResultArray();
        foreach ($ocupRaw as $oc) {
            $key = (int) $oc['id_ciclo'] . '|' . $oc['turno'] . '|' . (int) $oc['id_aula_fisica'];
            $ocupacionesModal[$key] = [
                'id_aula' => (int) $oc['id_aula'],
                'grupo'   => (string) $oc['grupo_nombre'],
                'nombre'  => (string) $oc['nombre'],
            ];
        }

        // Filtros del Mapa de Aforo en vivo
        $mapaCiclo = (int) ($this->request->getGet('mapa_ciclo') ?: 0);
        $mapaSede  = (int) ($this->request->getGet('mapa_sede') ?: (!empty($sedes) ? (int) $sedes[0]['id_sede'] : 1));
        $mapaTurno = (string) ($this->request->getGet('mapa_turno') ?: 'todos');
        if (!in_array($mapaTurno, ['todos', 'Mañana', 'Tarde'], true)) {
            $mapaTurno = 'todos';
        }

        $mapaSedeNombre = 'Sede Seleccionada';
        foreach ($sedes as $sd) {
            if ((int) $sd['id_sede'] === $mapaSede) {
                $mapaSedeNombre = (string) $sd['nombre'];
                break;
            }
        }

        $mapaBuilder = $db->table('aulas a')
            ->select('
                a.id_aula, a.id_ciclo, a.id_sede, a.id_grupo, a.id_aula_fisica,
                a.nombre, a.turno, a.modalidad, a.capacidad,
                ci.nombre AS ciclo_nombre, ci.tipo AS tipo_ciclo,
                COALESCE(g.nombre, "Sin grupo") AS grupo_nombre,
                (SELECT COUNT(*) FROM matriculas m WHERE m.id_aula = a.id_aula) AS matriculados
            ')
            ->join('ciclos ci', 'ci.id_ciclo = a.id_ciclo')
            ->join('grupos_ciclo g', 'g.id_grupo = a.id_grupo', 'left')
            ->where('ci.activo', 1)
            ->where('a.id_aula_fisica IS NOT NULL', null, false);

        if ($mapaCiclo > 0) {
            $mapaBuilder->where('a.id_ciclo', $mapaCiclo);
        }
        if ($mapaSede > 0) {
            $mapaBuilder->where('a.id_sede', $mapaSede);
        }
        if ($mapaTurno !== 'todos') {
            $mapaBuilder->where('a.turno', $mapaTurno);
        }

        $ocupacionPorFisica = [];
        foreach ($mapaBuilder->get()->getResultArray() as $aulaMapa) {
            $ocupacionPorFisica[(int) $aulaMapa['id_aula_fisica']][$aulaMapa['turno']] = $aulaMapa;
        }

        $pisosMapa   = [];
        $resumenMapa = ['cepre_libres' => 0, 'cepre_ocupadas' => 0, 'no_cepre' => 0];
        foreach ($aulasFisicas as $af) {
            if ($mapaSede > 0 && (int) $af['id_sede'] !== $mapaSede) {
                continue;
            }
            $af['ocupacion'] = $ocupacionPorFisica[(int) $af['id_aula_fisica']] ?? [];
            $pisosMapa[(int) $af['piso']][] = $af;

            $dep = $af['dependencia'] ?? 'CEPRE';
            if (in_array($dep, ['CIUNAC', 'ADMINISTRATIVO'], true)) {
                $resumenMapa['no_cepre']++;
            } else {
                $tieneOcup = ($mapaTurno === 'todos')
                    ? (!empty($af['ocupacion']['Mañana']) || !empty($af['ocupacion']['Tarde']))
                    : !empty($af['ocupacion'][$mapaTurno]);
                if ($tieneOcup) {
                    $resumenMapa['cepre_ocupadas']++;
                } else {
                    $resumenMapa['cepre_libres']++;
                }
            }
        }

        // Docentes (todos los registrados para contingencia + activos operativos para asignación)
        $docentesTodos = $db->table('usuarios')
            ->select('id_usuario, codigo_usuario, dni, nombres, apellidos, estado, estado_operativo')
            ->where('id_rol', 2)
            ->orderBy('apellidos', 'ASC')
            ->get()->getResultArray();

        $docentes = array_values(array_filter(
            $docentesTodos,
            static fn($d) => (int) ($d['estado'] ?? 0) === 1 && ($d['estado_operativo'] ?? 'activo') === 'activo'
        ));

        $cursosCatalogo = $db->table('cursos')
            ->select('id_curso, nombre')
            ->orderBy('nombre', 'ASC')
            ->get()->getResultArray();

        $contingenciaSvc = new DocenteContingenciaService();

        // Detalle de sección seleccionada (?aula=X)
        $aulaActual              = null;
        $asignaciones            = [];
        $horarios                = [];
        $historialReasignaciones = [];

        if ($idAulaSeleccionada > 0) {
            $aulaActual = $db->table('aulas')
                ->select('
                    aulas.*,
                    ciclos.nombre AS ciclo,
                    ciclos.tipo AS tipo_ciclo,
                    COALESCE(grupos_ciclo.nombre, "Sin grupo") AS grupo_nombre,
                    COALESCE(sedes.nombre, "Sede Central") AS sede_nombre,
                    aulas_fisicas.codigo AS codigo_fisico,
                    aulas_fisicas.capacidad_estandar AS capacidad_fisica
                ')
                ->join('ciclos', 'ciclos.id_ciclo = aulas.id_ciclo')
                ->join('grupos_ciclo', 'grupos_ciclo.id_grupo = aulas.id_grupo', 'left')
                ->join('sedes', 'sedes.id_sede = aulas.id_sede', 'left')
                ->join('aulas_fisicas', 'aulas_fisicas.id_aula_fisica = aulas.id_aula_fisica', 'left')
                ->where('aulas.id_aula', $idAulaSeleccionada)
                ->get()->getRowArray();

            if ($aulaActual) {
                $asignaciones = $db->table('asignaciones')
                    ->select('
                        asignaciones.id_asignacion,
                        asignaciones.id_curso,
                        asignaciones.id_docente,
                        cursos.nombre AS curso,
                        areas_curriculares.nombre AS area,
                        u.codigo_usuario AS doc_codigo,
                        u.estado AS doc_estado,
                        u.estado_operativo AS doc_estado_operativo,
                        CONCAT(u.apellidos, ", ", u.nombres) AS doc_nombre
                    ')
                    ->join('cursos', 'cursos.id_curso = asignaciones.id_curso')
                    ->join('areas_curriculares', 'areas_curriculares.id_area = cursos.id_area')
                    ->join('usuarios u', 'u.id_usuario = asignaciones.id_docente', 'left')
                    ->where('asignaciones.id_aula', $idAulaSeleccionada)
                    ->orderBy('areas_curriculares.id_area', 'ASC')
                    ->orderBy('cursos.id_curso', 'ASC')
                    ->get()->getResultArray();

                $horarios = $db->table('horarios h')
                    ->select('h.*, c.nombre AS curso, c.color_hex, u.nombres AS doc_nombres, u.apellidos AS doc_apellidos')
                    ->join('asignaciones a', 'a.id_asignacion = h.id_asignacion')
                    ->join('cursos c', 'c.id_curso = a.id_curso')
                    ->join('usuarios u', 'u.id_usuario = a.id_docente', 'left')
                    ->where('a.id_aula', $idAulaSeleccionada)
                    ->orderBy("FIELD(h.dia_semana, 'Lunes','Martes','Miércoles','Jueves','Viernes','Sábado')", '', false)
                    ->orderBy('h.hora_inicio', 'ASC')
                    ->get()->getResultArray();

                $historialReasignaciones = $contingenciaSvc->obtenerHistorialReciente($db, 8, $idAulaSeleccionada);
            }
        }

        return view('admin/gestion_aulas', [
            'tab_activa'               => $tabActiva,
            'categoria'                => $categoria,
            'ciclos'                   => $ciclos,
            'grupos'                   => $grupos,
            'sedes'                    => $sedes,
            'aulas_fisicas'            => $aulasFisicas,
            'ocupaciones_modal'        => $ocupacionesModal,
            'pisos'                    => $pisosMapa,
            'resumen_mapa'             => $resumenMapa,
            'mapa_ciclo'               => $mapaCiclo,
            'mapa_sede'                => $mapaSede,
            'mapa_sede_nombre'         => $mapaSedeNombre,
            'mapa_turno'               => $mapaTurno,
            'aulas'                    => $seccionesActivas,
            'docentes'                 => $docentes,
            'docentes_todos'           => $docentesTodos,
            'cursos_catalogo'          => $cursosCatalogo,
            'id_aula_actual'           => $idAulaSeleccionada,
            'aula_actual'              => $aulaActual,
            'asignaciones'             => $asignaciones,
            'horarios'                 => $horarios,
            'historial_reasignaciones' => $historialReasignaciones,
            'conflictos_reasignacion'  => session()->getFlashdata('conflictos_reasignacion') ?: [],
        ]);
    }

    public function crear()
    {
        $modalidad = (string) ($this->request->getPost('modalidad') ?: 'Presencial');

        $reglas = [
            'id_ciclo'       => 'required|is_natural_no_zero',
            'id_grupo'       => 'required|is_natural_no_zero',
            'id_sede'        => 'required|is_natural_no_zero',
            'modalidad'      => 'required|in_list[Presencial,Virtual]',
            'id_aula_fisica' => $modalidad === 'Presencial' ? 'required|is_natural_no_zero' : 'permit_empty|is_natural_no_zero',
            'nombre'         => 'permit_empty|min_length[3]|max_length[50]',
            'turno'          => 'required|in_list[Mañana,Tarde]',
            'capacidad'      => 'required|integer|greater_than_equal_to[10]|less_than_equal_to[150]',
            'url_meet'       => 'permit_empty|valid_url_strict|max_length[255]',
        ];

        if (!$this->validate($reglas)) {
            return redirect()->back()->withInput()->with('error', 'Completa correctamente todos los datos de la sección (Ciclo, Grupo, Sede, Modalidad, Turno y Aforo).');
        }

        $db           = Database::connect();
        $nombre       = trim((string) $this->request->getPost('nombre'));
        $turno        = (string) $this->request->getPost('turno');
        $ciclo        = (int) $this->request->getPost('id_ciclo');
        $idGrupo      = (int) $this->request->getPost('id_grupo');
        $idSede       = (int) $this->request->getPost('id_sede');
        $capacidad    = (int) $this->request->getPost('capacidad');
        $idAulaFisica = $modalidad === 'Presencial' ? (int) $this->request->getPost('id_aula_fisica') : null;
        $urlMeet      = $modalidad === 'Virtual' ? (trim((string) $this->request->getPost('url_meet')) ?: null) : null;

        $grupoValido = $db->table('grupos_ciclo')
            ->where(['id_grupo' => $idGrupo, 'id_ciclo' => $ciclo, 'activo' => 1])
            ->countAllResults();
        if ($grupoValido === 0) {
            return redirect()->back()->withInput()->with('error', 'El grupo seleccionado no pertenece al ciclo elegido.');
        }

        $sedeValida = $db->table('sedes')
            ->where(['id_sede' => $idSede, 'activo' => 1])
            ->countAllResults();
        if ($sedeValida === 0) {
            return redirect()->back()->withInput()->with('error', 'La sede seleccionada no es válida.');
        }

        if ($idAulaFisica !== null) {
            $aulaFisica = $db->table('aulas_fisicas')
                ->where(['id_aula_fisica' => $idAulaFisica, 'activo' => 1])
                ->get()->getRowArray();
            if (!$aulaFisica) {
                return redirect()->back()->withInput()->with('error', 'El salón físico seleccionado no existe o está inactivo.');
            }
            if ((int) ($aulaFisica['id_sede'] ?? 0) !== $idSede) {
                return redirect()->back()->withInput()->with('error', 'El salón físico elegido no pertenece a la sede seleccionada.');
            }
            if (in_array($aulaFisica['dependencia'] ?? 'CEPRE', ['CIUNAC', 'ADMINISTRATIVO'], true)) {
                return redirect()->back()->withInput()->with('error', "El salón {$aulaFisica['codigo']} pertenece a {$aulaFisica['dependencia']} y no puede asignarse a secciones CEPRE.");
            }

            $capFisica = (int) ($aulaFisica['capacidad_estandar'] ?? 50);
            if ($capacidad > $capFisica) {
                return redirect()->back()->withInput()->with('error', "El aforo ({$capacidad}) no puede superar la capacidad física del Salón {$aulaFisica['codigo']} ({$capFisica} alumnos).");
            }

            $ocupada = $db->table('aulas')
                ->where(['id_ciclo' => $ciclo, 'id_aula_fisica' => $idAulaFisica, 'turno' => $turno])
                ->countAllResults();
            if ($ocupada > 0) {
                return redirect()->back()->withInput()->with('error', "El salón físico {$aulaFisica['codigo']} ya está ocupado en el turno {$turno} para este ciclo.");
            }

            if ($nombre === '') {
                $nombre = 'Aula ' . trim((string) $aulaFisica['codigo']);
            }
        } elseif ($nombre === '') {
            // Autogenerar siguiente correlativo libre "Sala Virtual 01", "02", ...
            $virtuales = $db->table('aulas')
                ->select('nombre')
                ->where(['id_ciclo' => $ciclo, 'modalidad' => 'Virtual'])
                ->get()->getResultArray();
            $usados = [];
            $maxNum = 0;
            foreach ($virtuales as $v) {
                $n = trim((string) $v['nombre']);
                $usados[mb_strtolower($n, 'UTF-8')] = true;
                if (preg_match('/^sala\s+virtual\s+(\d+)$/i', $n, $m)) {
                    $maxNum = max($maxNum, (int) $m[1]);
                }
            }
            $sig = $maxNum + 1;
            do {
                $nombre = 'Sala Virtual ' . str_pad((string) $sig, 2, '0', STR_PAD_LEFT);
                $sig++;
            } while (isset($usados[mb_strtolower($nombre, 'UTF-8')]));
        }

        if ($db->table('aulas')->where(['id_ciclo' => $ciclo, 'nombre' => $nombre, 'turno' => $turno])->countAllResults() > 0) {
            return redirect()->back()->withInput()->with('error', "Ya existe '{$nombre}' en el turno {$turno} para este ciclo.");
        }

        $db->table('aulas')->insert([
            'id_ciclo'       => $ciclo,
            'id_sede'        => $idSede,
            'id_grupo'       => $idGrupo,
            'id_bloque'      => null,
            'id_aula_fisica' => $idAulaFisica,
            'nombre'         => $nombre,
            'turno'          => $turno,
            'modalidad'      => $modalidad,
            'capacidad'      => $capacidad,
            'url_meet'       => $urlMeet,
            'token_qr'       => bin2hex(random_bytes(12)),
        ]);

        $nuevoIdAula = (int) $db->insertID();

        return redirect()->to('/admin/aulas?tab=horarios&aula=' . $nuevoIdAula)
                         ->with('mensaje', "Sección '{$nombre}' creada con sus 14 cursos oficiales.");
    }

    public function actualizar(int $idAula)
    {
        $reglas = [
            'nombre'    => 'required|min_length[3]|max_length[50]',
            'capacidad' => 'required|integer|greater_than_equal_to[10]|less_than_equal_to[150]',
            'url_meet'  => 'permit_empty|valid_url_strict|max_length[255]',
        ];

        if (!$this->validate($reglas)) {
            return redirect()->back()->with('error', 'Verifica los datos al actualizar la sección.');
        }

        $db      = Database::connect();
        $seccion = $db->table('aulas a')
            ->select('a.*, af.codigo AS codigo_fisico, af.capacidad_estandar AS capacidad_fisica')
            ->join('aulas_fisicas af', 'af.id_aula_fisica = a.id_aula_fisica', 'left')
            ->where('a.id_aula', $idAula)
            ->get()->getRowArray();

        if (!$seccion) {
            return redirect()->to('/admin/aulas?tab=secciones')->with('error', 'Sección no encontrada.');
        }

        $capacidad = (int) $this->request->getPost('capacidad');
        if (($seccion['modalidad'] ?? 'Presencial') === 'Presencial' && !empty($seccion['capacidad_fisica'])) {
            $capFisica = (int) $seccion['capacidad_fisica'];
            if ($capacidad > $capFisica) {
                return redirect()->back()->with('error', "El aforo ({$capacidad}) no puede superar la capacidad física del Salón {$seccion['codigo_fisico']} ({$capFisica} alumnos).");
            }
        }

        $db->table('aulas')->where('id_aula', $idAula)->update([
            'nombre'    => trim((string) $this->request->getPost('nombre')),
            'capacidad' => $capacidad,
            'url_meet'  => trim((string) $this->request->getPost('url_meet')) ?: null,
        ]);

        return redirect()->to('/admin/aulas?tab=horarios&aula=' . $idAula)
                         ->with('mensaje', 'Datos de la sección actualizados.');
    }

    /**
     * Reasigna el salón físico de una sección presencial validando sede, dependencia
     * CEPRE/COMPARTIDA, disponibilidad en (id_ciclo, turno) y capacidad física.
     */
    public function reasignarSalon(int $idAula)
    {
        $idAulaFisicaNueva = (int) $this->request->getPost('id_aula_fisica');
        $actualizarNombre  = ($this->request->getPost('actualizar_nombre') === '1');

        if ($idAulaFisicaNueva <= 0) {
            return redirect()->back()->with('error', 'Selecciona un salón físico válido de destino.');
        }

        $db      = Database::connect();
        $seccion = $db->table('aulas')->where('id_aula', $idAula)->get()->getRowArray();
        if (!$seccion) {
            return redirect()->to('/admin/aulas?tab=secciones')->with('error', 'Sección no encontrada.');
        }

        if (($seccion['modalidad'] ?? 'Presencial') !== 'Presencial') {
            return redirect()->back()->with('error', 'Solo las secciones presenciales utilizan salones físicos.');
        }

        $destino = $db->table('aulas_fisicas')
            ->where(['id_aula_fisica' => $idAulaFisicaNueva, 'activo' => 1])
            ->get()->getRowArray();

        if (!$destino) {
            return redirect()->back()->with('error', 'El salón físico seleccionado no existe o está inactivo.');
        }

        if (in_array($destino['dependencia'] ?? 'CEPRE', ['CIUNAC', 'ADMINISTRATIVO'], true)) {
            return redirect()->back()->with('error', "El salón {$destino['codigo']} pertenece a {$destino['dependencia']} y no está disponible para CEPRE.");
        }

        $capDestino = (int) ($destino['capacidad_estandar'] ?? 50);
        if ((int) $seccion['capacidad'] > $capDestino) {
            return redirect()->back()->with(
                'error',
                "El aforo actual de la sección ({$seccion['capacidad']}) supera la capacidad física del Salón {$destino['codigo']} ({$capDestino}). Reduce primero el aforo de la sección."
            );
        }

        $matriculados = $db->table('matriculas')->where('id_aula', $idAula)->countAllResults();
        if ($matriculados > $capDestino) {
            return redirect()->back()->with(
                'error',
                "La sección tiene {$matriculados} alumnos matriculados y supera la capacidad física del Salón {$destino['codigo']} ({$capDestino})."
            );
        }

        // Verificar que esté libre en el mismo (id_ciclo, turno) excluyendo esta misma sección
        $ocupado = $db->table('aulas')
            ->where([
                'id_ciclo'       => (int) $seccion['id_ciclo'],
                'turno'          => $seccion['turno'],
                'id_aula_fisica' => $idAulaFisicaNueva,
            ])
            ->where('id_aula !=', $idAula)
            ->countAllResults();

        if ($ocupado > 0) {
            return redirect()->back()->with('error', "El salón físico {$destino['codigo']} ya está ocupado en el turno {$seccion['turno']} de este ciclo.");
        }

        $update = [
            'id_aula_fisica' => $idAulaFisicaNueva,
            'id_sede'        => !empty($destino['id_sede']) ? (int) $destino['id_sede'] : (int) $seccion['id_sede'],
        ];

        if ($actualizarNombre) {
            $nuevoNombre = 'Aula ' . trim((string) $destino['codigo']);
            $dupNombre   = $db->table('aulas')
                ->where([
                    'id_ciclo' => (int) $seccion['id_ciclo'],
                    'turno'    => $seccion['turno'],
                    'nombre'   => $nuevoNombre,
                ])
                ->where('id_aula !=', $idAula)
                ->countAllResults();
            if ($dupNombre === 0) {
                $update['nombre'] = $nuevoNombre;
            }
        }

        $db->table('aulas')->where('id_aula', $idAula)->update($update);

        return redirect()->back()->with('mensaje', "Salón físico reasignado a Aula {$destino['codigo']} correctamente.");
    }

    public function asignarDocente()
    {
        $asignacionesPost = $this->request->getPost('docentes');
        if (empty($asignacionesPost) || !is_array($asignacionesPost)) {
            return redirect()->back()->with('error', 'No se recibieron datos de asignación.');
        }

        $db  = Database::connect();
        $ids = array_values(array_filter(array_map('intval', array_keys($asignacionesPost)), static fn($v) => $v > 0));
        if (empty($ids)) {
            return redirect()->back()->with('error', 'No se recibieron asignaciones válidas.');
        }

        // Cargar contexto actual de las asignaciones involucradas
        $actuales = $db->table('asignaciones a')
            ->select('a.id_asignacion, a.id_docente, a.id_aula, au.id_ciclo, au.nombre AS aula_nombre, au.modalidad, af.codigo AS codigo_fisico, c.nombre AS curso_nombre')
            ->join('aulas au', 'au.id_aula = a.id_aula')
            ->join('cursos c', 'c.id_curso = a.id_curso')
            ->join('aulas_fisicas af', 'af.id_aula_fisica = au.id_aula_fisica', 'left')
            ->whereIn('a.id_asignacion', $ids)
            ->get()->getResultArray();

        $mapaActual = [];
        foreach ($actuales as $row) {
            $mapaActual[(int) $row['id_asignacion']] = $row;
        }

        // Agrupar nuevas asignaciones por docente destino para validar solo cruces reales de día/hora en el mismo ciclo activo
        $porDocenteCiclo = [];
        foreach ($asignacionesPost as $idAsigRaw => $idDocRaw) {
            $idAsig = (int) $idAsigRaw;
            $idDoc  = !empty($idDocRaw) ? (int) $idDocRaw : null;
            if (!isset($mapaActual[$idAsig])) {
                continue;
            }
            $origDoc = !empty($mapaActual[$idAsig]['id_docente']) ? (int) $mapaActual[$idAsig]['id_docente'] : null;

            if ($idDoc !== null && $idDoc !== $origDoc) {
                $docRow = $db->table('usuarios')
                    ->select('id_usuario, apellidos, nombres, estado, estado_operativo')
                    ->where(['id_usuario' => $idDoc, 'id_rol' => 2])
                    ->get()->getRowArray();

                if (!$docRow || (int) $docRow['estado'] !== 1 || ($docRow['estado_operativo'] ?? 'activo') !== 'activo') {
                    return redirect()->back()->with('error', 'Solo puedes asignar docentes en estado operativo Activo.');
                }
            }

            if ($idDoc !== null) {
                $idCiclo = (int) $mapaActual[$idAsig]['id_ciclo'];
                $porDocenteCiclo[$idDoc . '|' . $idCiclo][] = $idAsig;
            }
        }

        // Verificar cruces reales de horario (permitiendo múltiples cursos/secciones si no hay traslape día/hora)
        $contingenciaSvc = new DocenteContingenciaService();
        foreach ($porDocenteCiclo as $clave => $listaIdsAsig) {
            [$idDocStr, $idCicloStr] = explode('|', $clave);
            $idDoc   = (int) $idDocStr;
            $idCiclo = (int) $idCicloStr;

            $bloques = $db->table('horarios h')
                ->select('h.id_horario, h.id_asignacion, h.dia_semana, h.hora_inicio, h.hora_fin, c.nombre AS curso_nombre, au.nombre AS aula_nombre, au.modalidad, af.codigo AS codigo_fisico')
                ->join('asignaciones a', 'a.id_asignacion = h.id_asignacion')
                ->join('cursos c', 'c.id_curso = a.id_curso')
                ->join('aulas au', 'au.id_aula = a.id_aula')
                ->join('aulas_fisicas af', 'af.id_aula_fisica = au.id_aula_fisica', 'left')
                ->whereIn('h.id_asignacion', $listaIdsAsig)
                ->get()->getResultArray();

            if (!empty($bloques)) {
                $conflictos = $contingenciaSvc->detectarCrucesDocente($db, $idDoc, $idCiclo, $bloques, $ids);
                if (!empty($conflictos)) {
                    return redirect()->back()
                        ->with('error', 'Cruce de horario detectado: ' . $conflictos[0]['texto'])
                        ->with('conflictos_reasignacion', $conflictos);
                }
            }
        }

        $db->transStart();
        foreach ($asignacionesPost as $idAsignacion => $idDocente) {
            $db->table('asignaciones')
               ->where('id_asignacion', (int) $idAsignacion)
               ->update(['id_docente' => !empty($idDocente) ? (int) $idDocente : null]);
        }
        $db->transComplete();

        return redirect()->back()->with('mensaje', 'Plana docente actualizada para los 14 cursos de la sección.');
    }

    public function guardarHorario()
    {
        $reglas = [
            'id_asignacion' => 'required|is_natural_no_zero',
            'dia_semana'    => 'required|in_list[Lunes,Martes,Miércoles,Jueves,Viernes,Sábado]',
            'hora_inicio'   => 'required',
            'hora_fin'      => 'required',
        ];

        if (!$this->validate($reglas)) {
            return redirect()->back()->with('error', 'Datos de horario inválidos.');
        }

        $idAsignacion = (int) $this->request->getPost('id_asignacion');
        $dia          = (string) $this->request->getPost('dia_semana');
        $horaInicio   = (string) $this->request->getPost('hora_inicio');
        $horaFin      = (string) $this->request->getPost('hora_fin');

        if ($horaFin <= $horaInicio) {
            return redirect()->back()->with('error', 'La hora de fin debe ser mayor a la hora de inicio.');
        }

        $db   = Database::connect();
        $asig = $db->table('asignaciones a')
            ->select('a.id_asignacion, a.id_aula, a.id_docente, au.id_ciclo')
            ->join('aulas au', 'au.id_aula = a.id_aula')
            ->where('a.id_asignacion', $idAsignacion)
            ->get()->getRowArray();

        if (!$asig) {
            return redirect()->back()->with('error', 'Asignación de curso no encontrada.');
        }

        if ($this->tieneCruceAula($db, (int) $asig['id_aula'], $dia, $horaInicio, $horaFin)) {
            return redirect()->back()->with('error', "Cruce de horario: la sección ya tiene otro curso el {$dia} en ese rango.");
        }

        if (!empty($asig['id_docente']) && $this->tieneCruceDocente($db, (int) $asig['id_docente'], $dia, $horaInicio, $horaFin, (int) $asig['id_ciclo'])) {
            return redirect()->back()->with('error', "Cruce de docente: el docente ya dicta en otra sección del mismo ciclo activo el {$dia} en ese rango.");
        }

        $db->table('horarios')->insert([
            'id_asignacion' => $idAsignacion,
            'dia_semana'    => $dia,
            'hora_inicio'   => $horaInicio,
            'hora_fin'      => $horaFin,
        ]);

        return redirect()->to('/admin/aulas?tab=horarios&aula=' . $asig['id_aula'])
                         ->with('mensaje', 'Bloque horario registrado sin cruces.');
    }

    public function autogenerarHorario(int $idAula)
    {
        $db   = Database::connect();
        $aula = $db->table('aulas')->where('id_aula', $idAula)->get()->getRowArray();
        if (!$aula) {
            return redirect()->back()->with('error', 'Sección no encontrada.');
        }

        $db->query('DELETE h FROM horarios h JOIN asignaciones a ON a.id_asignacion = h.id_asignacion WHERE a.id_aula = ?', [$idAula]);

        $bloques = $aula['turno'] === 'Mañana'
            ? [['08:00:00', '09:30:00'], ['09:30:00', '11:00:00'], ['11:30:00', '13:00:00'], ['13:00:00', '14:30:00']]
            : [['15:00:00', '16:30:00'], ['16:30:00', '18:00:00'], ['18:30:00', '20:00:00']];

        $dias  = ['Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado'];
        $asigs = $db->table('asignaciones')->where('id_aula', $idAula)->orderBy('id_curso', 'ASC')->get()->getResultArray();

        $creados = 0;
        $idx     = 0;
        foreach ($dias as $dia) {
            foreach ($bloques as $blq) {
                $asignado = false;
                for ($intento = 0; $intento < count($asigs); $intento++) {
                    $pick = $asigs[($idx + $intento) % count($asigs)];
                    if (empty($pick['id_docente']) || !$this->tieneCruceDocente($db, (int) $pick['id_docente'], $dia, $blq[0], $blq[1], (int) $aula['id_ciclo'])) {
                        $db->table('horarios')->insert([
                            'id_asignacion' => $pick['id_asignacion'],
                            'dia_semana'    => $dia,
                            'hora_inicio'   => $blq[0],
                            'hora_fin'      => $blq[1],
                        ]);
                        $creados++;
                        $asignado = true;
                        break;
                    }
                }
                if ($asignado) {
                    $idx++;
                }
            }
        }

        return redirect()->to('/admin/aulas?tab=horarios&aula=' . $idAula)
                         ->with('mensaje', "Se generaron {$creados} bloques de 90 minutos (respetando el recreo y sin cruces de docente).");
    }

    public function descargarPlantillaHorarios()
    {
        $lineas = [
            ['ID_AULA', 'CURSO', 'DIA_SEMANA', 'HORA_INICIO', 'HORA_FIN'],
            ['1', 'Aritmética', 'Lunes', '08:00', '09:30'],
            ['1', 'Álgebra', 'Lunes', '09:30', '11:00'],
            ['1', 'Física', 'Lunes', '11:30', '13:00'],
            ['1', 'Química', 'Lunes', '13:00', '14:30'],
        ];

        $csv = "\xEF\xBB\xBF";
        foreach ($lineas as $fila) {
            $csv .= implode(';', $fila) . "\r\n";
        }

        return $this->response
            ->setHeader('Content-Type', 'text/csv; charset=UTF-8')
            ->setHeader('Content-Disposition', 'attachment; filename="plantilla_horarios_cepre_unac.csv"')
            ->setBody($csv);
    }

    public function procesarCsvHorarios()
    {
        $reglas = [
            'archivo_csv' => 'uploaded[archivo_csv]|ext_in[archivo_csv,csv]|max_size[archivo_csv,2048]',
        ];

        if (!$this->validate($reglas)) {
            return redirect()->back()->with('error', 'Selecciona un archivo .CSV válido (máx. 2MB).');
        }

        $archivo = $this->request->getFile('archivo_csv');
        $db      = Database::connect();
        $handle  = fopen($archivo->getTempName(), 'r');

        $diasValidos = ['Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado'];
        $diasMapa    = [];
        foreach ($diasValidos as $dv) {
            $diasMapa[$this->normalizarTexto($dv)] = $dv;
        }

        $cursosMapa = [];
        foreach ($db->table('cursos')->select('id_curso, nombre')->get()->getResultArray() as $cur) {
            $cursosMapa[$this->normalizarTexto($cur['nombre'])] = (int) $cur['id_curso'];
        }

        $fila       = 0;
        $importados = 0;
        $omitidos   = 0;

        while (($datos = fgetcsv($handle, 1000, ';')) !== false) {
            $fila++;
            if ($fila === 1) {
                continue;
            }

            $idAula     = (int) preg_replace('/^\xEF\xBB\xBF/', '', trim($datos[0] ?? ''));
            $cursoNom   = trim($datos[1] ?? '');
            $diaRaw     = trim($datos[2] ?? '');
            $horaInicio = trim($datos[3] ?? '');
            $horaFin    = trim($datos[4] ?? '');

            $dia = $diasMapa[$this->normalizarTexto($diaRaw)] ?? null;
            if (
                $idAula <= 0
                || $cursoNom === ''
                || $dia === null
                || !$this->esHoraValida($horaInicio)
                || !$this->esHoraValida($horaFin)
            ) {
                $omitidos++;
                continue;
            }

            $horaInicioNorm = strlen($horaInicio) === 5 ? $horaInicio . ':00' : $horaInicio;
            $horaFinNorm    = strlen($horaFin) === 5 ? $horaFin . ':00' : $horaFin;
            if ($horaFinNorm <= $horaInicioNorm) {
                $omitidos++;
                continue;
            }

            $idCurso = $cursosMapa[$this->normalizarTexto($cursoNom)] ?? null;
            if ($idCurso === null) {
                $omitidos++;
                continue;
            }

            $asig = $db->table('asignaciones a')
                ->select('a.id_asignacion, a.id_aula, a.id_docente, au.id_ciclo')
                ->join('aulas au', 'au.id_aula = a.id_aula')
                ->where(['a.id_aula' => $idAula, 'a.id_curso' => $idCurso])
                ->get()->getRowArray();

            if (!$asig) {
                $omitidos++;
                continue;
            }

            if ($this->tieneCruceAula($db, $idAula, $dia, $horaInicioNorm, $horaFinNorm)) {
                $omitidos++;
                continue;
            }

            if (!empty($asig['id_docente']) && $this->tieneCruceDocente($db, (int) $asig['id_docente'], $dia, $horaInicioNorm, $horaFinNorm, (int) $asig['id_ciclo'])) {
                $omitidos++;
                continue;
            }

            $db->table('horarios')->insert([
                'id_asignacion' => $asig['id_asignacion'],
                'dia_semana'    => $dia,
                'hora_inicio'   => $horaInicioNorm,
                'hora_fin'      => $horaFinNorm,
            ]);
            $importados++;
        }

        fclose($handle);

        return redirect()->to('/admin/aulas?tab=horarios')->with(
            'mensaje',
            "Importación de horarios finalizada: {$importados} bloques registrados ({$omitidos} omitidos por error o cruce)."
        );
    }

    public function eliminarHorario(int $idHorario)
    {
        $db = Database::connect();
        $db->table('horarios')->where('id_horario', $idHorario)->delete();

        return redirect()->back()->with('mensaje', 'Bloque horario eliminado.');
    }

    public function qrImprimible(int $idAula)
    {
        $db   = Database::connect();
        $aula = $db->table('aulas a')
            ->select('a.*, c.nombre AS ciclo, g.nombre AS grupo, b.nombre AS bloque, af.codigo AS codigo_fisico, af.piso')
            ->join('ciclos c', 'c.id_ciclo = a.id_ciclo')
            ->join('bloques_academicos b', 'b.id_bloque = a.id_bloque', 'left')
            ->join('grupos_ciclo g', 'g.id_grupo = a.id_grupo', 'left')
            ->join('aulas_fisicas af', 'af.id_aula_fisica = a.id_aula_fisica', 'left')
            ->where('a.id_aula', $idAula)
            ->get()->getRowArray();

        if (!$aula) {
            return redirect()->to('/admin/aulas?tab=secciones')->with('error', 'Sección no encontrada.');
        }

        if (empty($aula['token_qr'])) {
            $token = bin2hex(random_bytes(12));
            $db->table('aulas')->where('id_aula', $idAula)->update(['token_qr' => $token]);
            $aula['token_qr'] = $token;
        }

        return view('admin/qr_imprimible', ['aula' => $aula]);
    }

    private function tieneCruceAula($db, int $idAula, string $dia, string $inicio, string $fin): bool
    {
        return $db->table('horarios h')
            ->join('asignaciones a', 'a.id_asignacion = h.id_asignacion')
            ->where('a.id_aula', $idAula)
            ->where('h.dia_semana', $dia)
            ->where('h.hora_inicio <', $fin)
            ->where('h.hora_fin >', $inicio)
            ->countAllResults() > 0;
    }

    private function tieneCruceDocente($db, int $idDocente, string $dia, string $inicio, string $fin, ?int $idCiclo = null): bool
    {
        $builder = $db->table('horarios h')
            ->join('asignaciones a', 'a.id_asignacion = h.id_asignacion')
            ->join('aulas au', 'au.id_aula = a.id_aula')
            ->join('ciclos ci', 'ci.id_ciclo = au.id_ciclo')
            ->where('a.id_docente', $idDocente)
            ->where('ci.activo', 1)
            ->where('h.dia_semana', $dia)
            ->where('h.hora_inicio <', $fin)
            ->where('h.hora_fin >', $inicio);

        if ($idCiclo !== null && $idCiclo > 0) {
            $builder->where('au.id_ciclo', $idCiclo);
        }

        return $builder->countAllResults() > 0;
    }

    private function normalizarTexto(string $texto): string
    {
        $texto = mb_strtolower(trim($texto), 'UTF-8');
        $texto = strtr($texto, [
            'á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ü' => 'u', 'ñ' => 'n',
            'Á' => 'a', 'É' => 'e', 'Í' => 'i', 'Ó' => 'o', 'Ú' => 'u', 'Ü' => 'u', 'Ñ' => 'n',
        ]);
        return (string) preg_replace('/\s+/', ' ', $texto);
    }

    private function esHoraValida(string $hora): bool
    {
        return (bool) preg_match('/^([01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/', $hora);
    }
}
