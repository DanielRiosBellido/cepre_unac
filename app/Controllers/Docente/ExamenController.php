<?php

namespace App\Controllers\Docente;

use App\Controllers\BaseController;
use Config\Database;

class ExamenController extends BaseController
{
    public function crear()
    {
        $reglas = [
            'id_asignacion'       => 'required|is_natural_no_zero',
            'numero_semana'       => 'required|integer|greater_than_equal_to[1]|less_than_equal_to[16]',
            'titulo'              => 'required|min_length[3]|max_length[150]',
            'duracion_minutos'    => 'permit_empty|integer|greater_than_equal_to[5]|less_than_equal_to[240]',
            'puntos_por_pregunta' => 'permit_empty|decimal',
            'puntos_en_contra'    => 'permit_empty|decimal',
            'url_externa'         => 'permit_empty|valid_url_strict|max_length[255]',
        ];

        if (!$this->validate($reglas)) {
            return redirect()->back()->withInput()->with('error', 'Verifica los datos del examen.');
        }

        $idAsignacion = (int) $this->request->getPost('id_asignacion');
        $idDocente    = (int) session()->get('id_usuario');
        $db           = Database::connect();

        $asig = $db->table('asignaciones')
            ->where(['id_asignacion' => $idAsignacion, 'id_docente' => $idDocente])
            ->get()->getRowArray();

        if (!$asig) {
            return redirect()->to('/docente/dashboard')->with('error', 'Curso no autorizado.');
        }

        $urlExterna = trim((string) $this->request->getPost('url_externa')) ?: null;

        $db->table('examenes')->insert([
            'id_asignacion'       => $idAsignacion,
            'numero_semana'       => (int) $this->request->getPost('numero_semana'),
            'titulo'              => trim($this->request->getPost('titulo')),
            'descripcion'         => trim((string) $this->request->getPost('descripcion')) ?: null,
            'duracion_minutos'    => (int) ($this->request->getPost('duracion_minutos') ?: 30),
            'puntos_por_pregunta' => (float) ($this->request->getPost('puntos_por_pregunta') ?: 2.00),
            'puntos_en_contra'    => (float) ($this->request->getPost('puntos_en_contra') ?: 0.00),
            'es_externo'          => $urlExterna ? 1 : 0,
            'url_externa'         => $urlExterna,
            'activo'              => 1,
        ]);

        return redirect()->to('/docente/curso/' . $idAsignacion)
                         ->with('mensaje', 'Evaluación registrada correctamente.');
    }
}
