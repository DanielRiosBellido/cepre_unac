<?php

namespace App\Controllers\Estudiante;

use App\Controllers\BaseController;
use Config\Database;
use Config\Services;

class ForoController extends BaseController
{
    public function publicarDuda()
    {
        $reglas = [
            'id_asignacion'   => 'required|is_natural_no_zero',
            'numero_semana'   => 'required|integer|greater_than_equal_to[1]|less_than_equal_to[16]',
            'consulta'        => 'required|min_length[5]|max_length[1500]',
            'imagen_problema' => 'permit_empty|uploaded[imagen_problema]|is_image[imagen_problema]|mime_in[imagen_problema,image/jpg,image/jpeg,image/png,image/webp]|max_size[imagen_problema,3072]',
        ];

        if (!$this->validate($reglas)) {
            return redirect()->back()->with('error', 'Revisa el texto de tu consulta (mínimo 5 caracteres; imagen opcional JPG/PNG/WEBP máx. 3MB).');
        }

        $idAsignacion = (int) $this->request->getPost('id_asignacion');
        $numSemana    = (int) $this->request->getPost('numero_semana');
        $idEstudiante = (int) session()->get('id_usuario');
        $db           = Database::connect();

        // Validar matrícula en el aula de la asignación, ciclo activo y semana desbloqueada
        $ctx = $db->table('asignaciones a')
            ->select('a.id_asignacion, a.id_curso, au.id_aula, au.id_ciclo, au.id_grupo, ci.activo AS ciclo_activo, COALESCE(g.semana_actual, 1) AS semana_actual')
            ->join('aulas au', 'au.id_aula = a.id_aula')
            ->join('ciclos ci', 'ci.id_ciclo = au.id_ciclo')
            ->join('grupos_ciclo g', 'g.id_grupo = au.id_grupo', 'left')
            ->join('matriculas m', 'm.id_aula = a.id_aula')
            ->where(['a.id_asignacion' => $idAsignacion, 'm.id_estudiante' => $idEstudiante])
            ->get()->getRowArray();

        if (!$ctx) {
            return redirect()->back()->with('error', 'No tienes permisos para comentar en este curso.');
        }

        if ((int) $ctx['ciclo_activo'] !== 1) {
            return $this->rechazarSoloLectura();
        }

        if ($numSemana > (int) $ctx['semana_actual']) {
            return redirect()->back()->with('error', 'Esta semana aún no está disponible para publicar consultas.');
        }

        // Mantener enlace legacy id_contenido si ya existe fila en semanas_contenido para esta asignación/semana
        $legacyCont = $db->table('semanas_contenido')
            ->select('id_contenido')
            ->where(['id_asignacion' => $idAsignacion, 'numero_semana' => $numSemana])
            ->get()->getRowArray();

        $rutaImagen = $this->procesarImagenForo('imagen_problema');

        $db->table('foro_dudas')->insert([
            'id_contenido'    => $legacyCont ? (int) $legacyCont['id_contenido'] : null,
            'id_ciclo'        => (int) $ctx['id_ciclo'],
            'id_grupo'        => $ctx['id_grupo'] !== null ? (int) $ctx['id_grupo'] : null,
            'id_curso'        => (int) $ctx['id_curso'],
            'numero_semana'   => $numSemana,
            'id_aula'         => (int) $ctx['id_aula'],
            'id_usuario'      => $idEstudiante,
            'consulta'        => trim((string) $this->request->getPost('consulta')),
            'imagen_problema' => $rutaImagen,
        ]);

        return redirect()->back()->with('mensaje', 'Tu consulta ha sido publicada en el foro de la semana.');
    }

    public function responderDuda()
    {
        $reglas = [
            'id_duda'         => 'required|is_natural_no_zero',
            'respuesta'       => 'required|min_length[3]|max_length[2000]',
            'imagen_solucion' => 'permit_empty|uploaded[imagen_solucion]|is_image[imagen_solucion]|mime_in[imagen_solucion,image/jpg,image/jpeg,image/png,image/webp]|max_size[imagen_solucion,3072]',
        ];

        if (!$this->validate($reglas)) {
            return redirect()->back()->with('error', 'Revisa el texto de tu respuesta (mínimo 3 caracteres; imagen opcional máx. 3MB).');
        }

        $idDuda       = (int) $this->request->getPost('id_duda');
        $idEstudiante = (int) session()->get('id_usuario');
        $db           = Database::connect();

        $duda = $db->table('foro_dudas fd')
            ->select('fd.*, ci.activo AS ciclo_activo')
            ->join('ciclos ci', 'ci.id_ciclo = fd.id_ciclo', 'left')
            ->where('fd.id_duda', $idDuda)
            ->get()->getRowArray();

        if (!$duda || !empty($duda['eliminado_en'])) {
            return redirect()->back()->with('error', 'Esta consulta no existe o fue eliminada.');
        }

        if ((int) ($duda['ciclo_activo'] ?? 0) !== 1) {
            return $this->rechazarSoloLectura();
        }

        // Validar que el estudiante pertenezca al mismo ciclo y grupo de la duda
        $pertenece = $db->table('matriculas m')
            ->join('aulas au', 'au.id_aula = m.id_aula')
            ->where([
                'm.id_estudiante' => $idEstudiante,
                'au.id_ciclo'     => (int) $duda['id_ciclo'],
            ]);

        if ($duda['id_grupo'] !== null) {
            $pertenece->where('au.id_grupo', (int) $duda['id_grupo']);
        } else {
            $pertenece->where('au.id_grupo IS NULL', null, false);
        }

        if ($pertenece->countAllResults() === 0) {
            return redirect()->back()->with('error', 'No tienes permisos para responder en este hilo.');
        }

        $rutaImagen = $this->procesarImagenForo('imagen_solucion');

        $db->table('foro_respuestas')->insert([
            'id_duda'             => $idDuda,
            'id_usuario'          => $idEstudiante,
            'respuesta'           => trim((string) $this->request->getPost('respuesta')),
            'imagen_solucion'     => $rutaImagen,
            'es_solucion_oficial' => 0,
        ]);

        return redirect()->back()->with('mensaje', 'Tu respuesta fue publicada en el hilo.');
    }

    public function editarDuda()
    {
        $reglas = [
            'id_duda'  => 'required|is_natural_no_zero',
            'consulta' => 'required|min_length[5]|max_length[1500]',
        ];

        if (!$this->validate($reglas)) {
            return redirect()->back()->with('error', 'El texto de la consulta debe tener entre 5 y 1500 caracteres.');
        }

        $idDuda       = (int) $this->request->getPost('id_duda');
        $idEstudiante = (int) session()->get('id_usuario');
        $db           = Database::connect();

        $duda = $db->table('foro_dudas fd')
            ->select('fd.*, ci.activo AS ciclo_activo')
            ->join('ciclos ci', 'ci.id_ciclo = fd.id_ciclo', 'left')
            ->where('fd.id_duda', $idDuda)
            ->get()->getRowArray();

        if (!$duda || !empty($duda['eliminado_en']) || (int) $duda['id_usuario'] !== $idEstudiante) {
            return redirect()->back()->with('error', 'No puedes editar esta consulta.');
        }

        if ((int) ($duda['ciclo_activo'] ?? 0) !== 1) {
            return $this->rechazarSoloLectura();
        }

        $db->table('foro_dudas')
            ->where('id_duda', $idDuda)
            ->update([
                'consulta'   => trim((string) $this->request->getPost('consulta')),
                'editado_en' => date('Y-m-d H:i:s'),
            ]);

        return redirect()->back()->with('mensaje', 'Consulta actualizada.');
    }

    public function eliminarDuda()
    {
        $idDuda       = (int) $this->request->getPost('id_duda');
        $idEstudiante = (int) session()->get('id_usuario');
        $db           = Database::connect();

        $duda = $db->table('foro_dudas fd')
            ->select('fd.*, ci.activo AS ciclo_activo')
            ->join('ciclos ci', 'ci.id_ciclo = fd.id_ciclo', 'left')
            ->where('fd.id_duda', $idDuda)
            ->get()->getRowArray();

        if (!$duda || !empty($duda['eliminado_en']) || (int) $duda['id_usuario'] !== $idEstudiante) {
            return redirect()->back()->with('error', 'No puedes eliminar esta consulta.');
        }

        if ((int) ($duda['ciclo_activo'] ?? 0) !== 1) {
            return $this->rechazarSoloLectura();
        }

        $db->table('foro_dudas')
            ->where('id_duda', $idDuda)
            ->update([
                'eliminado_en'  => date('Y-m-d H:i:s'),
                'eliminado_por' => $idEstudiante,
            ]);

        return redirect()->back()->with('mensaje', 'Consulta eliminada.');
    }

    public function editarRespuesta()
    {
        $reglas = [
            'id_respuesta' => 'required|is_natural_no_zero',
            'respuesta'    => 'required|min_length[3]|max_length[2000]',
        ];

        if (!$this->validate($reglas)) {
            return redirect()->back()->with('error', 'El texto de la respuesta debe tener entre 3 y 2000 caracteres.');
        }

        $idRespuesta  = (int) $this->request->getPost('id_respuesta');
        $idEstudiante = (int) session()->get('id_usuario');
        $db           = Database::connect();

        $resp = $db->table('foro_respuestas fr')
            ->select('fr.*, ci.activo AS ciclo_activo')
            ->join('foro_dudas fd', 'fd.id_duda = fr.id_duda')
            ->join('ciclos ci', 'ci.id_ciclo = fd.id_ciclo', 'left')
            ->where('fr.id_respuesta', $idRespuesta)
            ->get()->getRowArray();

        if (!$resp || !empty($resp['eliminado_en']) || (int) $resp['id_usuario'] !== $idEstudiante) {
            return redirect()->back()->with('error', 'No puedes editar este comentario.');
        }

        if ((int) ($resp['ciclo_activo'] ?? 0) !== 1) {
            return $this->rechazarSoloLectura();
        }

        $db->table('foro_respuestas')
            ->where('id_respuesta', $idRespuesta)
            ->update([
                'respuesta'  => trim((string) $this->request->getPost('respuesta')),
                'editado_en' => date('Y-m-d H:i:s'),
            ]);

        return redirect()->back()->with('mensaje', 'Comentario actualizado.');
    }

    public function eliminarRespuesta()
    {
        $idRespuesta  = (int) $this->request->getPost('id_respuesta');
        $idEstudiante = (int) session()->get('id_usuario');
        $db           = Database::connect();

        $resp = $db->table('foro_respuestas fr')
            ->select('fr.*, ci.activo AS ciclo_activo')
            ->join('foro_dudas fd', 'fd.id_duda = fr.id_duda')
            ->join('ciclos ci', 'ci.id_ciclo = fd.id_ciclo', 'left')
            ->where('fr.id_respuesta', $idRespuesta)
            ->get()->getRowArray();

        if (!$resp || !empty($resp['eliminado_en']) || (int) $resp['id_usuario'] !== $idEstudiante) {
            return redirect()->back()->with('error', 'No puedes eliminar este comentario.');
        }

        if ((int) ($resp['ciclo_activo'] ?? 0) !== 1) {
            return $this->rechazarSoloLectura();
        }

        $db->table('foro_respuestas')
            ->where('id_respuesta', $idRespuesta)
            ->update([
                'eliminado_en'  => date('Y-m-d H:i:s'),
                'eliminado_por' => $idEstudiante,
            ]);

        return redirect()->back()->with('mensaje', 'Comentario eliminado.');
    }

    private function rechazarSoloLectura()
    {
        return $this->response
            ->setStatusCode(403)
            ->setJSON([
                'ok'    => false,
                'error' => 'Ciclo finalizado: modo solo lectura. No se permiten cambios en el foro.',
            ]);
    }

    private function procesarImagenForo(string $campo): ?string
    {
        $imagen = $this->request->getFile($campo);
        if (!$imagen || !$imagen->isValid() || $imagen->hasMoved()) {
            return null;
        }

        $carpeta = FCPATH . 'uploads/foro';
        if (!is_dir($carpeta)) {
            mkdir($carpeta, 0755, true);
        }

        $nombreArchivo = $imagen->getRandomName();
        $imagen->move($carpeta, $nombreArchivo);

        Services::image()
            ->withFile($carpeta . '/' . $nombreArchivo)
            ->resize(1200, 1200, true, 'width')
            ->save($carpeta . '/' . $nombreArchivo, 85);

        return 'uploads/foro/' . $nombreArchivo;
    }
}
