<?php

namespace App\Libraries;

use CodeIgniter\Database\BaseConnection;

/**
 * Servicio de contingencia docente:
 * - Validación de cruces reales de día/hora en el mismo ciclo activo (permitiendo multiclase).
 * - Previsualización y ejecución transaccional de suplencias y reasignaciones
 *   sin borrar ni alterar asistencias ni materiales previos.
 * - Historial de trazabilidad y alertas operativas para Dashboard Admin.
 */
class DocenteContingenciaService
{
    /**
     * Detecta cruces reales de día/hora en el mismo ciclo activo para un docente destino.
     *
     * @param list<array<string, mixed>> $bloquesEvaluar
     * @param list<int>                  $excluirAsignacionIds
     * @return list<array<string, mixed>>
     */
    public function detectarCrucesDocente(
        BaseConnection $db,
        int $idDocenteDestino,
        int $idCiclo,
        array $bloquesEvaluar,
        array $excluirAsignacionIds = []
    ): array {
        if (empty($bloquesEvaluar)) {
            return [];
        }

        $builder = $db->table('horarios h')
            ->select('
                h.id_horario,
                h.id_asignacion,
                h.dia_semana,
                h.hora_inicio,
                h.hora_fin,
                c.nombre AS curso_nombre,
                au.id_aula,
                au.nombre AS aula_nombre,
                au.modalidad,
                af.codigo AS codigo_fisico,
                COALESCE(g.nombre, "Sin grupo") AS grupo_nombre
            ')
            ->join('asignaciones a', 'a.id_asignacion = h.id_asignacion')
            ->join('cursos c', 'c.id_curso = a.id_curso')
            ->join('aulas au', 'au.id_aula = a.id_aula')
            ->join('ciclos ci', 'ci.id_ciclo = au.id_ciclo')
            ->join('aulas_fisicas af', 'af.id_aula_fisica = au.id_aula_fisica', 'left')
            ->join('grupos_ciclo g', 'g.id_grupo = au.id_grupo', 'left')
            ->where('a.id_docente', $idDocenteDestino)
            ->where('au.id_ciclo', $idCiclo)
            ->where('ci.activo', 1);

        if (!empty($excluirAsignacionIds)) {
            $builder->whereNotIn('h.id_asignacion', array_map('intval', $excluirAsignacionIds));
        }

        $existentes = $builder
            ->orderBy("FIELD(h.dia_semana, 'Lunes','Martes','Miércoles','Jueves','Viernes','Sábado')", '', false)
            ->orderBy('h.hora_inicio', 'ASC')
            ->get()->getResultArray();

        $conflictos = [];
        $vistos     = [];

        foreach ($bloquesEvaluar as $blq) {
            $dia    = (string) ($blq['dia_semana'] ?? '');
            $inicio = (string) ($blq['hora_inicio'] ?? '');
            $fin    = (string) ($blq['hora_fin'] ?? '');
            if ($dia === '' || $inicio === '' || $fin === '') {
                continue;
            }

            $origenSalon = formatear_salon(
                (string) ($blq['aula_nombre'] ?? ''),
                $blq['codigo_fisico'] ?? null,
                (($blq['modalidad'] ?? '') === 'Virtual')
            );
            $origenCurso = (string) ($blq['curso_nombre'] ?? 'Curso');

            foreach ($existentes as $ex) {
                if ((string) $ex['dia_semana'] !== $dia) {
                    continue;
                }
                if ((string) $ex['hora_inicio'] < $fin && (string) $ex['hora_fin'] > $inicio) {
                    $destSalon = formatear_salon(
                        (string) ($ex['aula_nombre'] ?? ''),
                        $ex['codigo_fisico'] ?? null,
                        (($ex['modalidad'] ?? '') === 'Virtual')
                    );
                    $clave = $dia . '|' . $inicio . '|' . $fin . '|' . (int) ($blq['id_asignacion'] ?? 0) . '|' . (int) $ex['id_horario'];
                    if (isset($vistos[$clave])) {
                        continue;
                    }
                    $vistos[$clave] = true;

                    $hi1 = substr($inicio, 0, 5);
                    $hf1 = substr($fin, 0, 5);
                    $hi2 = substr((string) $ex['hora_inicio'], 0, 5);
                    $hf2 = substr((string) $ex['hora_fin'], 0, 5);

                    $conflictos[] = [
                        'dia_semana'          => $dia,
                        'hora_inicio'         => $hi1,
                        'hora_fin'            => $hf1,
                        'origen_curso'        => $origenCurso,
                        'origen_aula'         => $origenSalon,
                        'destino_curso'       => (string) $ex['curso_nombre'],
                        'destino_aula'        => $destSalon,
                        'destino_hora_inicio' => $hi2,
                        'destino_hora_fin'    => $hf2,
                        'texto'               => "{$dia} {$hi1}-{$hf1} ({$origenCurso} · {$origenSalon}) se cruza con {$ex['curso_nombre']} · {$destSalon} ({$hi2}-{$hf2})",
                    ];
                }
            }
        }

        // Verificar también si los propios bloques a transferir se cruzan entre sí (inconsistencia previa)
        $totalEval = count($bloquesEvaluar);
        for ($i = 0; $i < $totalEval; $i++) {
            for ($j = $i + 1; $j < $totalEval; $j++) {
                $a = $bloquesEvaluar[$i];
                $b = $bloquesEvaluar[$j];
                if ((string) $a['dia_semana'] === (string) $b['dia_semana']
                    && (string) $a['hora_inicio'] < (string) $b['hora_fin']
                    && (string) $a['hora_fin'] > (string) $b['hora_inicio']
                ) {
                    $hi1 = substr((string) $a['hora_inicio'], 0, 5);
                    $hf1 = substr((string) $a['hora_fin'], 0, 5);
                    $hi2 = substr((string) $b['hora_inicio'], 0, 5);
                    $hf2 = substr((string) $b['hora_fin'], 0, 5);
                    $s1  = formatear_salon((string) ($a['aula_nombre'] ?? ''), $a['codigo_fisico'] ?? null, (($a['modalidad'] ?? '') === 'Virtual'));
                    $s2  = formatear_salon((string) ($b['aula_nombre'] ?? ''), $b['codigo_fisico'] ?? null, (($b['modalidad'] ?? '') === 'Virtual'));
                    $conflictos[] = [
                        'dia_semana'          => (string) $a['dia_semana'],
                        'hora_inicio'         => $hi1,
                        'hora_fin'            => $hf1,
                        'origen_curso'        => (string) ($a['curso_nombre'] ?? 'Curso'),
                        'origen_aula'         => $s1,
                        'destino_curso'       => (string) ($b['curso_nombre'] ?? 'Curso'),
                        'destino_aula'        => $s2,
                        'destino_hora_inicio' => $hi2,
                        'destino_hora_fin'    => $hf2,
                        'texto'               => "{$a['dia_semana']} {$hi1}-{$hf1} ({$a['curso_nombre']} · {$s1}) se cruza internamente con {$b['curso_nombre']} · {$s2} ({$hi2}-{$hf2})",
                    ];
                }
            }
        }

        return $conflictos;
    }

    /**
     * Prevalida una transferencia de bloques/asignaciones de un docente a otro en un ciclo activo.
     *
     * @return array<string, mixed>
     */
    public function previsualizarReasignacion(
        BaseConnection $db,
        int $idCiclo,
        int $idDocenteOrigen,
        int $idDocenteDestino,
        ?int $idCurso = null,
        ?int $idAula = null
    ): array {
        if ($idCiclo <= 0 || $idDocenteOrigen <= 0 || $idDocenteDestino <= 0) {
            return ['ok' => false, 'error' => 'Selecciona ciclo, docente saliente y docente reemplazo.', 'conflictos' => []];
        }

        if ($idDocenteOrigen === $idDocenteDestino) {
            return ['ok' => false, 'error' => 'El docente reemplazo debe ser distinto al docente saliente.', 'conflictos' => []];
        }

        $ciclo = $db->table('ciclos')->where(['id_ciclo' => $idCiclo, 'activo' => 1])->get()->getRowArray();
        if (!$ciclo) {
            return ['ok' => false, 'error' => 'El ciclo seleccionado no existe o no está activo.', 'conflictos' => []];
        }

        $origen = $db->table('usuarios')
            ->select('id_usuario, codigo_usuario, nombres, apellidos, estado, estado_operativo')
            ->where(['id_usuario' => $idDocenteOrigen, 'id_rol' => 2])
            ->get()->getRowArray();
        if (!$origen) {
            return ['ok' => false, 'error' => 'Docente saliente no encontrado.', 'conflictos' => []];
        }

        $destino = $db->table('usuarios')
            ->select('id_usuario, codigo_usuario, nombres, apellidos, estado, estado_operativo')
            ->where(['id_usuario' => $idDocenteDestino, 'id_rol' => 2])
            ->get()->getRowArray();
        if (!$destino || (int) $destino['estado'] !== 1 || ($destino['estado_operativo'] ?? 'activo') !== 'activo') {
            return ['ok' => false, 'error' => 'El docente destino debe estar en estado operativo Activo.', 'conflictos' => []];
        }

        $asigBuilder = $db->table('asignaciones a')
            ->select('
                a.id_asignacion,
                a.id_aula,
                a.id_curso,
                c.nombre AS curso_nombre,
                au.nombre AS aula_nombre,
                au.modalidad,
                au.turno,
                af.codigo AS codigo_fisico,
                COALESCE(g.nombre, "Sin grupo") AS grupo_nombre
            ')
            ->join('cursos c', 'c.id_curso = a.id_curso')
            ->join('aulas au', 'au.id_aula = a.id_aula')
            ->join('aulas_fisicas af', 'af.id_aula_fisica = au.id_aula_fisica', 'left')
            ->join('grupos_ciclo g', 'g.id_grupo = au.id_grupo', 'left')
            ->where('a.id_docente', $idDocenteOrigen)
            ->where('au.id_ciclo', $idCiclo);

        if ($idCurso !== null && $idCurso > 0) {
            $asigBuilder->where('a.id_curso', $idCurso);
        }
        if ($idAula !== null && $idAula > 0) {
            $asigBuilder->where('a.id_aula', $idAula);
        }

        $asignaciones = $asigBuilder
            ->orderBy('au.nombre', 'ASC')
            ->orderBy('c.nombre', 'ASC')
            ->get()->getResultArray();

        if (empty($asignaciones)) {
            return [
                'ok'                 => false,
                'error'              => 'El docente saliente no tiene asignaciones que coincidan con el filtro seleccionado en este ciclo.',
                'asignaciones'       => [],
                'total_asignaciones' => 0,
                'total_bloques'      => 0,
                'conflictos'         => [],
            ];
        }

        $idsAsig = array_map('intval', array_column($asignaciones, 'id_asignacion'));

        $bloques = $db->table('horarios h')
            ->select('
                h.id_horario,
                h.id_asignacion,
                h.dia_semana,
                h.hora_inicio,
                h.hora_fin,
                c.nombre AS curso_nombre,
                au.id_aula,
                au.nombre AS aula_nombre,
                au.modalidad,
                af.codigo AS codigo_fisico
            ')
            ->join('asignaciones a', 'a.id_asignacion = h.id_asignacion')
            ->join('cursos c', 'c.id_curso = a.id_curso')
            ->join('aulas au', 'au.id_aula = a.id_aula')
            ->join('aulas_fisicas af', 'af.id_aula_fisica = au.id_aula_fisica', 'left')
            ->whereIn('h.id_asignacion', $idsAsig)
            ->orderBy("FIELD(h.dia_semana, 'Lunes','Martes','Miércoles','Jueves','Viernes','Sábado')", '', false)
            ->orderBy('h.hora_inicio', 'ASC')
            ->get()->getResultArray();

        $conflictos = $this->detectarCrucesDocente($db, $idDocenteDestino, $idCiclo, $bloques, $idsAsig);

        $resumenAsig = [];
        foreach ($asignaciones as $as) {
            $resumenAsig[] = [
                'id_asignacion' => (int) $as['id_asignacion'],
                'id_aula'       => (int) $as['id_aula'],
                'id_curso'      => (int) $as['id_curso'],
                'curso'         => (string) $as['curso_nombre'],
                'salon'         => formatear_salon((string) $as['aula_nombre'], $as['codigo_fisico'] ?? null, (($as['modalidad'] ?? '') === 'Virtual')),
                'grupo'         => (string) $as['grupo_nombre'],
                'turno'         => (string) $as['turno'],
            ];
        }

        return [
            'ok'                 => empty($conflictos),
            'error'              => empty($conflictos) ? null : 'El docente destino presenta ' . count($conflictos) . ' cruce(s) de horario en este ciclo.',
            'origen'             => $origen,
            'destino'            => $destino,
            'ciclo'              => $ciclo,
            'ids_asignaciones'   => $idsAsig,
            'asignaciones'       => $resumenAsig,
            'total_asignaciones' => count($asignaciones),
            'total_bloques'      => count($bloques),
            'conflictos'         => $conflictos,
        ];
    }

    /**
     * Ejecuta la reasignación / suplencia en transacción preservando horarios, asistencias y materiales.
     *
     * @param array<string, mixed> $params
     * @return array<string, mixed>
     */
    public function ejecutarReasignacion(BaseConnection $db, array $params, int $idAdmin): array
    {
        $idCiclo          = (int) ($params['id_ciclo'] ?? 0);
        $idDocenteOrigen  = (int) ($params['id_docente_origen'] ?? 0);
        $idDocenteDestino = (int) ($params['id_docente_destino'] ?? 0);
        $idCurso          = !empty($params['id_curso']) ? (int) $params['id_curso'] : null;
        $idAula           = !empty($params['id_aula']) ? (int) $params['id_aula'] : null;
        $tipo             = in_array(($params['tipo'] ?? ''), ['suplencia', 'reasignacion'], true) ? (string) $params['tipo'] : 'reasignacion';
        $motivo           = trim((string) ($params['motivo'] ?? ''));
        $fechaInicio      = trim((string) ($params['fecha_inicio'] ?? '')) ?: null;
        $fechaFin         = trim((string) ($params['fecha_fin'] ?? '')) ?: null;
        $estadoSaliente   = (string) ($params['estado_saliente'] ?? 'mantener');

        if ($motivo === '' || mb_strlen($motivo, 'UTF-8') < 3) {
            return ['ok' => false, 'error' => 'Indica un motivo válido (mínimo 3 caracteres).', 'conflictos' => []];
        }
        if (mb_strlen($motivo, 'UTF-8') > 255) {
            $motivo = mb_substr($motivo, 0, 255, 'UTF-8');
        }
        if ($fechaInicio !== null && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaInicio)) {
            return ['ok' => false, 'error' => 'La fecha de inicio no es válida.', 'conflictos' => []];
        }
        if ($fechaFin !== null && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaFin)) {
            return ['ok' => false, 'error' => 'La fecha de fin no es válida.', 'conflictos' => []];
        }
        if ($fechaInicio !== null && $fechaFin !== null && $fechaFin < $fechaInicio) {
            return ['ok' => false, 'error' => 'La fecha de fin debe ser igual o posterior a la fecha de inicio.', 'conflictos' => []];
        }

        $prev = $this->previsualizarReasignacion($db, $idCiclo, $idDocenteOrigen, $idDocenteDestino, $idCurso, $idAula);
        if (empty($prev['ok'])) {
            return $prev;
        }

        $idsAsig       = $prev['ids_asignaciones'];
        $totalBloques  = (int) $prev['total_bloques'];
        $totalAsigs    = (int) $prev['total_asignaciones'];
        $ahora         = date('Y-m-d H:i:s');

        $db->transBegin();
        try {
            // 1. Transferir asignaciones preservando id_asignacion (asistencias_aula, horarios, materiales y foro intactos)
            $db->table('asignaciones')
                ->whereIn('id_asignacion', $idsAsig)
                ->update(['id_docente' => $idDocenteDestino]);

            // 2. Registrar trazabilidad
            $db->table('docente_reasignaciones')->insert([
                'id_ciclo'           => $idCiclo,
                'id_docente_origen'  => $idDocenteOrigen,
                'id_docente_destino' => $idDocenteDestino,
                'tipo'               => $tipo,
                'motivo'             => $motivo,
                'id_curso'           => $idCurso,
                'id_aula'            => $idAula,
                'bloques_afectados'  => $totalBloques,
                'fecha_inicio'       => $fechaInicio,
                'fecha_fin'          => $fechaFin,
                'creado_por'         => $idAdmin,
                'creado_en'          => $ahora,
            ]);
            $idRegistro = (int) $db->insertID();

            // 3. Opcionalmente marcar al docente saliente en licencia o inactivo
            if ($estadoSaliente === 'licencia') {
                $db->table('usuarios')
                    ->where(['id_usuario' => $idDocenteOrigen, 'id_rol' => 2])
                    ->update(['estado_operativo' => 'licencia', 'estado' => 1]);
            } elseif ($estadoSaliente === 'inactivo') {
                $db->table('usuarios')
                    ->where(['id_usuario' => $idDocenteOrigen, 'id_rol' => 2])
                    ->update(['estado_operativo' => 'inactivo', 'estado' => 0, 'session_token' => null]);
            }

            if ($db->transStatus() === false) {
                $db->transRollback();
                return ['ok' => false, 'error' => 'Error al confirmar la transacción de reasignación.', 'conflictos' => []];
            }

            $db->transCommit();
        } catch (\Throwable $e) {
            if ($db->transDepth > 0) {
                $db->transRollback();
            }
            return ['ok' => false, 'error' => 'No se pudo completar la reasignación: ' . $e->getMessage(), 'conflictos' => []];
        }

        return [
            'ok'                 => true,
            'id_reasignacion'    => $idRegistro,
            'total_asignaciones' => $totalAsigs,
            'total_bloques'      => $totalBloques,
            'origen'             => $prev['origen'],
            'destino'            => $prev['destino'],
            'tipo'               => $tipo,
        ];
    }

    /**
     * Historial reciente de suplencias y reasignaciones.
     *
     * @return list<array<string, mixed>>
     */
    public function obtenerHistorialReciente(BaseConnection $db, int $limite = 15, ?int $idAula = null): array
    {
        $builder = $db->table('docente_reasignaciones dr')
            ->select('
                dr.*,
                ci.nombre AS ciclo_nombre,
                uo.codigo_usuario AS origen_codigo,
                CONCAT(uo.apellidos, ", ", uo.nombres) AS origen_nombre,
                ud.codigo_usuario AS destino_codigo,
                CONCAT(ud.apellidos, ", ", ud.nombres) AS destino_nombre,
                uc.codigo_usuario AS creador_codigo,
                CONCAT(uc.apellidos, ", ", uc.nombres) AS creador_nombre,
                cu.nombre AS curso_nombre,
                au.nombre AS aula_nombre,
                au.modalidad AS aula_modalidad,
                af.codigo AS codigo_fisico
            ')
            ->join('ciclos ci', 'ci.id_ciclo = dr.id_ciclo')
            ->join('usuarios uo', 'uo.id_usuario = dr.id_docente_origen')
            ->join('usuarios ud', 'ud.id_usuario = dr.id_docente_destino')
            ->join('usuarios uc', 'uc.id_usuario = dr.creado_por', 'left')
            ->join('cursos cu', 'cu.id_curso = dr.id_curso', 'left')
            ->join('aulas au', 'au.id_aula = dr.id_aula', 'left')
            ->join('aulas_fisicas af', 'af.id_aula_fisica = au.id_aula_fisica', 'left');

        if ($idAula !== null && $idAula > 0) {
            $builder->groupStart()
                ->where('dr.id_aula', $idAula)
                ->orWhere('dr.id_aula IS NULL', null, false)
            ->groupEnd();
        }

        return $builder
            ->orderBy('dr.creado_en', 'DESC')
            ->orderBy('dr.id', 'DESC')
            ->limit($limite)
            ->get()->getResultArray();
    }

    /**
     * Docentes en licencia o inactivos que aún tienen asignaciones o bloques activos por cubrir.
     *
     * @return list<array<string, mixed>>
     */
    public function obtenerDocentesConAlertaContingencia(BaseConnection $db): array
    {
        return $db->table('usuarios u')
            ->select('
                u.id_usuario,
                u.codigo_usuario,
                u.nombres,
                u.apellidos,
                u.estado,
                u.estado_operativo,
                MIN(au.id_ciclo) AS id_ciclo_principal,
                COUNT(DISTINCT a.id_asignacion) AS total_asignaciones,
                COUNT(DISTINCT a.id_aula) AS total_secciones,
                COUNT(h.id_horario) AS total_bloques
            ')
            ->join('asignaciones a', 'a.id_docente = u.id_usuario')
            ->join('aulas au', 'au.id_aula = a.id_aula')
            ->join('ciclos ci', 'ci.id_ciclo = au.id_ciclo')
            ->join('horarios h', 'h.id_asignacion = a.id_asignacion', 'left')
            ->where('u.id_rol', 2)
            ->where('ci.activo', 1)
            ->groupStart()
                ->whereIn('u.estado_operativo', ['licencia', 'inactivo'])
                ->orWhere('u.estado', 0)
            ->groupEnd()
            ->groupBy(['u.id_usuario', 'u.codigo_usuario', 'u.nombres', 'u.apellidos', 'u.estado', 'u.estado_operativo'])
            ->having('COUNT(DISTINCT a.id_asignacion) >', 0)
            ->orderBy('total_bloques', 'DESC')
            ->orderBy('u.apellidos', 'ASC')
            ->get()->getResultArray();
    }
}
