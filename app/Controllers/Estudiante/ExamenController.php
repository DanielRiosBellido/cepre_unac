<?php

namespace App\Controllers\Estudiante;

use App\Controllers\BaseController;
use Config\Database;

class ExamenController extends BaseController
{
    public function rendir(int $idExamen)
    {
        $db           = Database::connect();
        $idEstudiante = (int) session()->get('id_usuario');

        // Validar que el examen pertenezca al aula del estudiante y a un ciclo activo
        $examen = $db->table('examenes e')
            ->select('e.*, c.nombre AS curso_nombre, ci.activo AS ciclo_activo')
            ->join('asignaciones a', 'a.id_asignacion = e.id_asignacion')
            ->join('aulas au', 'au.id_aula = a.id_aula')
            ->join('ciclos ci', 'ci.id_ciclo = au.id_ciclo')
            ->join('cursos c', 'c.id_curso = a.id_curso')
            ->join('matriculas m', 'm.id_aula = a.id_aula')
            ->where(['e.id_examen' => $idExamen, 'm.id_estudiante' => $idEstudiante, 'e.activo' => 1])
            ->get()->getRowArray();

        if (!$examen) {
            return redirect()->to('/estudiante/dashboard')->with('error', 'Evaluación no disponible.');
        }

        if ((int) ($examen['ciclo_activo'] ?? 0) !== 1) {
            return redirect()->to('/estudiante/dashboard')->with('error', 'Ciclo finalizado: modo solo lectura. No es posible rendir evaluaciones.');
        }

        // Si es un enlace externo (Google Forms / MS Forms), redirigir directamente
        if ((int) $examen['es_externo'] === 1 && !empty($examen['url_externa'])) {
            return redirect()->to($examen['url_externa']);
        }

        // Cargar preguntas y alternativas
        $preguntas = $db->table('examen_preguntas')
            ->where('id_examen', $idExamen)
            ->orderBy('orden', 'ASC')
            ->get()->getResultArray();

        foreach ($preguntas as &$preg) {
            $preg['alternativas'] = $db->table('examen_alternativas')
                ->select('id_alternativa, letra, texto')
                ->where('id_pregunta', $preg['id_pregunta'])
                ->orderBy('letra', 'ASC')
                ->get()->getResultArray();
        }

        return view('estudiante/rendir_examen', [
            'examen'    => $examen,
            'preguntas' => $preguntas,
        ]);
    }

    public function enviar()
    {
        $db           = Database::connect();
        $idEstudiante = (int) session()->get('id_usuario');
        $idExamen     = (int) $this->request->getPost('id_examen');
        $respuestas   = $this->request->getPost('respuestas') ?? []; // [id_pregunta => id_alternativa]

        $examen = $db->table('examenes e')
            ->select('e.*, ci.activo AS ciclo_activo')
            ->join('asignaciones a', 'a.id_asignacion = e.id_asignacion')
            ->join('aulas au', 'au.id_aula = a.id_aula')
            ->join('ciclos ci', 'ci.id_ciclo = au.id_ciclo')
            ->join('matriculas m', 'm.id_aula = a.id_aula')
            ->where(['e.id_examen' => $idExamen, 'm.id_estudiante' => $idEstudiante])
            ->get()->getRowArray();

        if (!$examen) {
            return redirect()->to('/estudiante/dashboard');
        }

        if ((int) ($examen['ciclo_activo'] ?? 0) !== 1) {
            return $this->response->setStatusCode(403)->setJSON([
                'ok'    => false,
                'error' => 'Ciclo finalizado: modo solo lectura. No se permite enviar evaluaciones.',
            ]);
        }

        $preguntas = $db->table('examen_preguntas')
            ->where('id_examen', $idExamen)
            ->get()->getResultArray();

        $correctas   = 0;
        $incorrectas = 0;
        $blanco      = 0;

        foreach ($preguntas as $preg) {
            $idPreg = (int) $preg['id_pregunta'];
            $idAltMarcada = isset($respuestas[$idPreg]) ? (int) $respuestas[$idPreg] : 0;

            if ($idAltMarcada === 0) {
                $blanco++;
                continue;
            }

            $esCorrecta = $db->table('examen_alternativas')
                ->where([
                    'id_alternativa' => $idAltMarcada,
                    'id_pregunta'    => $idPreg,
                    'es_correcta'    => 1
                ])->countAllResults();

            if ($esCorrecta > 0) {
                $correctas++;
            } else {
                $incorrectas++;
            }
        }

        $puntaje = ($correctas * (float) $examen['puntos_por_pregunta']) 
                 - ($incorrectas * (float) $examen['puntos_en_contra']);

        $db->table('resultados_examenes')->insert([
            'id_examen'         => $idExamen,
            'id_estudiante'     => $idEstudiante,
            'puntaje_obtenido'  => round($puntaje, 2),
            'total_correctas'   => $correctas,
            'total_incorrectas' => $incorrectas,
            'total_blanco'      => $blanco,
        ]);

        return redirect()->to('/estudiante/mis-notas')
                         ->with('mensaje', "Examen finalizado. Puntaje obtenido: " . number_format($puntaje, 2) . " pts.");
    }
}