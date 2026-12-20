<?php

namespace App\Controllers\Estudiante;

use App\Controllers\BaseController;
use Config\Database;

class MaterialController extends BaseController
{
    public function descargar(int $idContenido)
    {
        $db           = Database::connect();
        $idEstudiante = (int) session()->get('id_usuario');

        $material = $db->table('semanas_contenido sc')
            ->select('
                sc.id_contenido,
                sc.archivo_ruta,
                sc.archivo_nombre_original,
                cs.id_curso_semana,
                COALESCE(g.semana_actual, 1) AS semana_actual,
                sc.numero_semana
            ')
            ->join('asignaciones a', 'a.id_asignacion = sc.id_asignacion')
            ->join('aulas au', 'au.id_aula = a.id_aula')
            ->join('grupos_ciclo g', 'g.id_grupo = au.id_grupo', 'left')
            ->join('matriculas m', 'm.id_aula = a.id_aula')
            ->join(
                'curso_semanas cs',
                'cs.id_ciclo = au.id_ciclo AND cs.id_curso = a.id_curso AND cs.modalidad = au.modalidad AND cs.numero_semana = sc.numero_semana',
                'left'
            )
            ->where(['sc.id_contenido' => $idContenido, 'm.id_estudiante' => $idEstudiante])
            ->get()->getRowArray();

        if (!$material || empty($material['archivo_ruta']) || (int) $material['numero_semana'] > (int) $material['semana_actual']) {
            return redirect()->back()->with('error', 'No tienes acceso a este archivo o aún no está disponible.');
        }

        return $this->servirArchivo(
            $db,
            $idContenido,
            !empty($material['id_curso_semana']) ? (int) $material['id_curso_semana'] : null,
            $idEstudiante,
            $material['archivo_ruta'],
            $material['archivo_nombre_original']
        );
    }

    public function descargarArchivo(int $idArchivo)
    {
        $db           = Database::connect();
        $idEstudiante = (int) session()->get('id_usuario');

        // 1. Ruta principal: validar mediante curso_semanas (id_ciclo, modalidad, publicado=1, numero_semana <= semana_actual)
        $archivo = $db->table('semanas_archivos sa')
            ->select('sa.id_contenido, sa.id_curso_semana, sa.ruta, sa.nombre_original')
            ->join('curso_semanas cs', 'cs.id_curso_semana = sa.id_curso_semana')
            ->join('aulas au', 'au.id_ciclo = cs.id_ciclo AND au.modalidad = cs.modalidad')
            ->join('grupos_ciclo g', 'g.id_grupo = au.id_grupo', 'left')
            ->join('matriculas m', 'm.id_aula = au.id_aula')
            ->where([
                'sa.id_archivo'   => $idArchivo,
                'm.id_estudiante' => $idEstudiante,
                'cs.publicado'    => 1,
            ])
            ->where('cs.numero_semana <= COALESCE(g.semana_actual, 1)', null, false)
            ->get()->getRowArray();

        // 2. Fallback legacy si aún existiera un archivo sin id_curso_semana
        if (!$archivo) {
            $archivo = $db->table('semanas_archivos sa')
                ->select('sa.id_contenido, sa.id_curso_semana, sa.ruta, sa.nombre_original')
                ->join('semanas_contenido sc', 'sc.id_contenido = sa.id_contenido')
                ->join('asignaciones a', 'a.id_asignacion = sc.id_asignacion')
                ->join('aulas au', 'au.id_aula = a.id_aula')
                ->join('grupos_ciclo g', 'g.id_grupo = au.id_grupo', 'left')
                ->join('matriculas m', 'm.id_aula = a.id_aula')
                ->where(['sa.id_archivo' => $idArchivo, 'm.id_estudiante' => $idEstudiante])
                ->where('sc.numero_semana <= COALESCE(g.semana_actual, 1)', null, false)
                ->get()->getRowArray();
        }

        if (!$archivo) {
            return redirect()->back()->with('error', 'No tienes acceso a este archivo o aún no está disponible.');
        }

        return $this->servirArchivo(
            $db,
            !empty($archivo['id_contenido']) ? (int) $archivo['id_contenido'] : null,
            !empty($archivo['id_curso_semana']) ? (int) $archivo['id_curso_semana'] : null,
            $idEstudiante,
            $archivo['ruta'],
            $archivo['nombre_original']
        );
    }

    private function servirArchivo(
        $db,
        ?int $idContenido,
        ?int $idCursoSemana,
        int $idEstudiante,
        string $rutaRelativa,
        string $nombreOriginal
    ) {
        $rutaCompleta = WRITEPATH . $rutaRelativa;
        if (!is_file($rutaCompleta)) {
            return redirect()->back()->with('error', 'El archivo físico no se encuentra en el servidor.');
        }

        // Registrar progreso evitando duplicados por (id_estudiante, id_curso_semana) o legacy (id_contenido, id_estudiante)
        if ($idCursoSemana !== null) {
            $existe = $db->table('progreso_materiales')
                ->where(['id_curso_semana' => $idCursoSemana, 'id_estudiante' => $idEstudiante])
                ->countAllResults();

            if ($existe === 0) {
                $db->table('progreso_materiales')->insert([
                    'id_contenido'    => $idContenido,
                    'id_curso_semana' => $idCursoSemana,
                    'id_estudiante'   => $idEstudiante,
                ]);
            }
        } elseif ($idContenido !== null) {
            $existe = $db->table('progreso_materiales')
                ->where(['id_contenido' => $idContenido, 'id_estudiante' => $idEstudiante])
                ->countAllResults();

            if ($existe === 0) {
                $db->table('progreso_materiales')->insert([
                    'id_contenido'  => $idContenido,
                    'id_estudiante' => $idEstudiante,
                ]);
            }
        }

        return $this->response->download($rutaCompleta, null)
                              ->setFileName($nombreOriginal);
    }
}
