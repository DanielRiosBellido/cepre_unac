<?php

namespace App\Libraries;

use CodeIgniter\Database\BaseConnection;
use Config\Database;
use RuntimeException;

/**
 * Servicio transaccional de llenado automático de secciones por orden de llegada.
 *
 * - Busca la primera sección activa con cupo (matriculados < capacidad) para
 *   (id_ciclo, id_grupo, id_sede, modalidad, turno) usando bloqueos FOR UPDATE.
 * - Si todas están llenas o no existe ninguna:
 *   * Presencial: toma el siguiente salón físico libre de la sede con
 *     dependencia IN ('CEPRE', 'COMPARTIDA') que no esté ocupado en ese mismo
 *     (id_ciclo, turno) y crea la sección 'Aula <codigo>' con id_bloque = NULL.
 *   * Virtual: crea 'Sala Virtual 01', 'Sala Virtual 02', ... con
 *     capacidad = $cupoVirtualDefault (60), id_aula_fisica = NULL e id_bloque = NULL.
 */
class AsignacionSeccionService
{
    /**
     * Resuelve el grupo con matrícula abierta más reciente dentro de un ciclo
     * (matricula_abierta = 1, menor semana_actual, desempate por fecha_inicio DESC).
     *
     * @return array<string,mixed>
     */
    public function resolverGrupoAbiertoMasReciente(int $idCiclo, ?BaseConnection $dbExterna = null): array
    {
        $db    = $dbExterna ?? Database::connect();
        $grupo = $db->query(
            'SELECT g.id_grupo, g.id_ciclo, g.nombre, g.semana_actual, g.fecha_inicio
             FROM grupos_ciclo g
             INNER JOIN ciclos c ON c.id_ciclo = g.id_ciclo
             WHERE g.id_ciclo = ?
               AND g.activo = 1
               AND g.matricula_abierta = 1
               AND c.activo = 1
             ORDER BY g.semana_actual ASC, g.fecha_inicio DESC, g.id_grupo DESC
             LIMIT 1
             FOR UPDATE',
            [$idCiclo]
        )->getRowArray();

        if (!$grupo) {
            throw new RuntimeException('El ciclo seleccionado no tiene ningún grupo con matrícula abierta. Habilita uno en Ciclos y Grupos o elige un grupo específico.');
        }

        return $grupo;
    }

    /**
     * Obtiene la primera sección con cupo disponible o crea automáticamente la siguiente.
     * Si $idGrupo es null o <= 0, selecciona automáticamente el grupo abierto más reciente del ciclo.
     *
     * @return array{id_aula:int, id_grupo:int, grupo_nombre:string, nombre:string, creada:bool, aula:array<string,mixed>}
     */
    public function obtenerOCrearSeccion(
        int $idCiclo,
        ?int $idGrupo,
        int $idSede,
        string $modalidad,
        string $turno,
        int $cupoVirtualDefault = 60,
        ?BaseConnection $dbExterna = null
    ): array {
        if (!in_array($modalidad, ['Presencial', 'Virtual'], true)) {
            throw new RuntimeException('La modalidad debe ser Presencial o Virtual.');
        }
        if (!in_array($turno, ['Mañana', 'Tarde'], true)) {
            throw new RuntimeException('El turno debe ser Mañana o Tarde.');
        }

        $db                = $dbExterna ?? Database::connect();
        $manejaTransaccion = ($dbExterna === null);

        if ($manejaTransaccion) {
            $db->transBegin();
        }

        try {
            // 1. Resolver / validar y bloquear el grupo para serializar aperturas concurrentes
            if ($idGrupo === null || $idGrupo <= 0) {
                $grupo   = $this->resolverGrupoAbiertoMasReciente($idCiclo, $db);
                $idGrupo = (int) $grupo['id_grupo'];
            } else {
                $grupo = $db->query(
                    'SELECT g.id_grupo, g.id_ciclo, g.nombre, g.semana_actual, g.fecha_inicio
                     FROM grupos_ciclo g
                     INNER JOIN ciclos c ON c.id_ciclo = g.id_ciclo
                     WHERE g.id_grupo = ? AND g.id_ciclo = ? AND g.activo = 1 AND c.activo = 1
                     FOR UPDATE',
                    [$idGrupo, $idCiclo]
                )->getRowArray();

                if (!$grupo) {
                    throw new RuntimeException('El ciclo o grupo seleccionado no está activo o no corresponde.');
                }
            }

            $sede = $db->table('sedes')
                ->where(['id_sede' => $idSede, 'activo' => 1])
                ->get()->getRowArray();

            if (!$sede) {
                throw new RuntimeException('La sede seleccionada no es válida o está inactiva.');
            }

            // 2. Buscar primera sección existente con cupo (matriculados < capacidad)
            $secciones = $db->query(
                'SELECT a.id_aula, a.nombre, a.capacidad, a.id_aula_fisica, a.turno, a.modalidad, a.id_sede, a.id_grupo, a.id_ciclo
                 FROM aulas a
                 WHERE a.id_ciclo = ?
                   AND a.id_grupo = ?
                   AND a.id_sede = ?
                   AND a.modalidad = ?
                   AND a.turno = ?
                 ORDER BY a.nombre ASC, a.id_aula ASC
                 FOR UPDATE',
                [$idCiclo, $idGrupo, $idSede, $modalidad, $turno]
            )->getResultArray();

            foreach ($secciones as $sec) {
                $rowCnt = $db->query(
                    'SELECT COUNT(*) AS total FROM matriculas WHERE id_aula = ? FOR UPDATE',
                    [(int) $sec['id_aula']]
                )->getRowArray();
                $ocupados = (int) ($rowCnt['total'] ?? 0);

                if ($ocupados < (int) $sec['capacidad']) {
                    if ($manejaTransaccion) {
                        $db->transCommit();
                    }
                    return [
                        'id_aula'      => (int) $sec['id_aula'],
                        'id_grupo'     => $idGrupo,
                        'grupo_nombre' => (string) $grupo['nombre'],
                        'nombre'       => (string) $sec['nombre'],
                        'creada'       => false,
                        'aula'         => $sec,
                    ];
                }
            }

            // 3. No hay cupo en secciones existentes: abrir automáticamente la siguiente libre
            $tokenQr      = bin2hex(random_bytes(12));
            $idAulaFisica = null;

            if ($modalidad === 'Presencial') {
                $salonLibre = $db->query(
                    "SELECT af.id_aula_fisica, af.codigo, af.capacidad_estandar
                     FROM aulas_fisicas af
                     WHERE af.id_sede = ?
                       AND af.activo = 1
                       AND af.dependencia IN ('CEPRE', 'COMPARTIDA')
                       AND NOT EXISTS (
                           SELECT 1
                           FROM aulas au
                           WHERE au.id_ciclo = ?
                             AND au.turno = ?
                             AND au.id_aula_fisica = af.id_aula_fisica
                       )
                     ORDER BY af.piso ASC, af.numero_aula ASC, af.id_aula_fisica ASC
                     LIMIT 1
                     FOR UPDATE",
                    [$idSede, $idCiclo, $turno]
                )->getRowArray();

                if (!$salonLibre) {
                    throw new RuntimeException(
                        "No quedan salones físicos disponibles (CEPRE/COMPARTIDA) en {$sede['nombre']} para el turno {$turno} en este ciclo."
                    );
                }

                $idAulaFisica = (int) $salonLibre['id_aula_fisica'];
                $nombreNuevo  = 'Aula ' . trim((string) $salonLibre['codigo']);
                $capacidad    = max(10, (int) ($salonLibre['capacidad_estandar'] ?: 40));
            } else {
                $virtuales = $db->query(
                    "SELECT nombre FROM aulas WHERE id_ciclo = ? AND modalidad = 'Virtual' FOR UPDATE",
                    [$idCiclo]
                )->getResultArray();

                $nombresUsados = [];
                $maxNum        = 0;
                foreach ($virtuales as $v) {
                    $nom = trim((string) $v['nombre']);
                    $nombresUsados[mb_strtolower($nom, 'UTF-8')] = true;
                    if (preg_match('/^sala\s+virtual\s+(\d+)$/i', $nom, $m)) {
                        $maxNum = max($maxNum, (int) $m[1]);
                    }
                }

                $sig = $maxNum + 1;
                do {
                    $nombreNuevo = 'Sala Virtual ' . str_pad((string) $sig, 2, '0', STR_PAD_LEFT);
                    $sig++;
                } while (isset($nombresUsados[mb_strtolower($nombreNuevo, 'UTF-8')]));

                $capacidad = max(10, $cupoVirtualDefault);
            }

            $payload = [
                'id_ciclo'       => $idCiclo,
                'id_sede'        => $idSede,
                'id_grupo'       => $idGrupo,
                'id_bloque'      => null,
                'id_aula_fisica' => $idAulaFisica,
                'nombre'         => $nombreNuevo,
                'turno'          => $turno,
                'modalidad'      => $modalidad,
                'capacidad'      => $capacidad,
                'url_meet'       => null,
                'token_qr'       => $tokenQr,
            ];

            $db->table('aulas')->insert($payload);
            $nuevoIdAula = (int) $db->insertID();

            if ($nuevoIdAula <= 0) {
                throw new RuntimeException('No se pudo crear la nueva sección automáticamente.');
            }

            // Respaldo defensivo en caso el trigger trg_crear_asignaciones_aula no estuviera presente
            $asigCount = $db->table('asignaciones')->where('id_aula', $nuevoIdAula)->countAllResults();
            if ($asigCount === 0) {
                $db->query(
                    'INSERT INTO asignaciones (id_aula, id_curso, id_docente) SELECT ?, id_curso, NULL FROM cursos',
                    [$nuevoIdAula]
                );
            }

            $payload['id_aula'] = $nuevoIdAula;

            if ($manejaTransaccion) {
                $db->transCommit();
            }

            return [
                'id_aula'      => $nuevoIdAula,
                'id_grupo'     => $idGrupo,
                'grupo_nombre' => (string) $grupo['nombre'],
                'nombre'       => $nombreNuevo,
                'creada'       => true,
                'aula'         => $payload,
            ];
        } catch (\Throwable $e) {
            if ($manejaTransaccion && $db->transDepth > 0) {
                $db->transRollback();
            }
            throw $e;
        }
    }

    /**
     * Verifica si un estudiante ya tiene matrícula en cualquier sección de un ciclo dado.
     */
    public function estaMatriculadoEnCiclo(int $idEstudiante, int $idCiclo, ?BaseConnection $dbExterna = null): bool
    {
        $db = $dbExterna ?? Database::connect();
        return $db->table('matriculas m')
            ->join('aulas a', 'a.id_aula = m.id_aula')
            ->where(['m.id_estudiante' => $idEstudiante, 'a.id_ciclo' => $idCiclo])
            ->countAllResults() > 0;
    }
}
