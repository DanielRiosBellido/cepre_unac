<?php

namespace App\Libraries;

use CodeIgniter\Database\BaseConnection;
use Config\Database;

/**
 * Centraliza la resolución de la matrícula/ciclo seleccionado del estudiante,
 * soportando múltiples ciclos históricos y modo solo lectura para ciclos finalizados (activo = 0).
 */
class EstudianteCicloService
{
    public const SESSION_KEY = 'estudiante_id_matricula';

    /**
     * Lista todas las matrículas del estudiante ordenadas:
     * 1) Ciclos activos primero (activo DESC)
     * 2) Más reciente primero (fecha_inicio DESC, id_matricula DESC)
     *
     * @return list<array<string,mixed>>
     */
    public function obtenerMatriculas(int $idEstudiante, ?BaseConnection $db = null): array
    {
        $db = $db ?? Database::connect();

        $filas = $db->table('matriculas m')
            ->select('
                m.*,
                a.id_ciclo,
                a.id_grupo,
                a.id_bloque AS aula_id_bloque,
                a.nombre AS aula_nombre,
                a.turno,
                a.modalidad,
                a.url_meet,
                af.codigo AS codigo_fisico,
                af.piso,
                c.nombre AS ciclo_nombre,
                c.tipo AS tipo_ciclo,
                c.duracion_semanas,
                c.ingreso_directo,
                c.activo AS ciclo_activo,
                c.fecha_inicio AS ciclo_fecha_inicio,
                c.fecha_fin AS ciclo_fecha_fin,
                COALESCE(g.semana_actual, 1) AS semana_actual,
                g.nombre AS grupo_nombre,
                COALESCE(s.nombre, "Sede Central Bellavista") AS sede_nombre,
                COALESCE(cr.id_bloque, a.id_bloque, 1) AS id_bloque,
                COALESCE(bc.nombre, ba.nombre, "Bloque I: Ciencias e Ingeniería") AS bloque_nombre,
                cr.nombre AS carrera_nombre
            ')
            ->join('aulas a', 'a.id_aula = m.id_aula')
            ->join('ciclos c', 'c.id_ciclo = a.id_ciclo')
            ->join('grupos_ciclo g', 'g.id_grupo = a.id_grupo', 'left')
            ->join('sedes s', 's.id_sede = a.id_sede', 'left')
            ->join('aulas_fisicas af', 'af.id_aula_fisica = a.id_aula_fisica', 'left')
            ->join('carreras_referenciales cr', 'cr.id_carrera = m.id_carrera_objetivo', 'left')
            ->join('bloques_academicos bc', 'bc.id_bloque = cr.id_bloque', 'left')
            ->join('bloques_academicos ba', 'ba.id_bloque = a.id_bloque', 'left')
            ->where('m.id_estudiante', $idEstudiante)
            ->orderBy('c.activo', 'DESC')
            ->orderBy('c.fecha_inicio', 'DESC')
            ->orderBy('m.id_matricula', 'DESC')
            ->get()->getResultArray();

        foreach ($filas as &$fila) {
            $fila['ciclo_activo'] = (int) ($fila['ciclo_activo'] ?? 0);
            $fila['solo_lectura'] = ($fila['ciclo_activo'] !== 1);
        }
        unset($fila);

        return $filas;
    }

    /**
     * Resuelve la matrícula seleccionada en sesión (validando pertenencia).
     * Por defecto elige el ciclo activo más reciente; si no hay activos, abre el último finalizado en solo lectura.
     *
     * @return array{matricula:?array<string,mixed>, matriculas:list<array<string,mixed>>, solo_lectura:bool}
     */
    public function resolverContexto(int $idEstudiante, ?BaseConnection $db = null): array
    {
        $matriculas = $this->obtenerMatriculas($idEstudiante, $db);
        if (empty($matriculas)) {
            session()->remove(self::SESSION_KEY);
            return [
                'matricula'    => null,
                'matriculas'   => [],
                'solo_lectura' => false,
            ];
        }

        $idSeleccionada = (int) (session()->get(self::SESSION_KEY) ?? 0);
        $seleccionada   = null;

        if ($idSeleccionada > 0) {
            foreach ($matriculas as $mat) {
                if ((int) $mat['id_matricula'] === $idSeleccionada) {
                    $seleccionada = $mat;
                    break;
                }
            }
        }

        if ($seleccionada === null) {
            $seleccionada = $matriculas[0];
            session()->set(self::SESSION_KEY, (int) $seleccionada['id_matricula']);
        }

        return [
            'matricula'    => $seleccionada,
            'matriculas'   => $matriculas,
            'solo_lectura' => (bool) $seleccionada['solo_lectura'],
        ];
    }

    /**
     * Cambia la matrícula activa en sesión validando estrictamente pertenencia al estudiante.
     *
     * @return array<string,mixed>|null
     */
    public function seleccionarMatricula(int $idEstudiante, int $idMatricula, ?BaseConnection $db = null): ?array
    {
        $matriculas = $this->obtenerMatriculas($idEstudiante, $db);
        foreach ($matriculas as $mat) {
            if ((int) $mat['id_matricula'] === $idMatricula) {
                session()->set(self::SESSION_KEY, $idMatricula);
                return $mat;
            }
        }

        return null;
    }

    /**
     * Verifica si un ciclo está activo (permite operaciones de escritura).
     */
    public function esCicloActivo(int $idCiclo, ?BaseConnection $db = null): bool
    {
        if ($idCiclo <= 0) {
            return false;
        }
        $db  = $db ?? Database::connect();
        $row = $db->table('ciclos')->select('activo')->where('id_ciclo', $idCiclo)->get()->getRowArray();
        return $row !== null && (int) $row['activo'] === 1;
    }
}
