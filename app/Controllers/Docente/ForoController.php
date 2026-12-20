<?php

namespace App\Controllers\Docente;

use App\Controllers\BaseController;
use Config\Database;
use Config\Services;

class ForoController extends BaseController
{
    public function responder()
    {
        $reglas = [
            'id_duda'         => 'required|is_natural_no_zero',
            'respuesta'       => 'required|min_length[3]|max_length[2000]',
            'imagen_solucion' => 'permit_empty|uploaded[imagen_solucion]|is_image[imagen_solucion]|mime_in[imagen_solucion,image/jpg,image/jpeg,image/png,image/webp]|max_size[imagen_solucion,3072]',
        ];

        if (!$this->validate($reglas)) {
            return redirect()->back()->with('error', 'Verifica el texto o formato de imagen de tu respuesta.');
        }

        $idDuda    = (int) $this->request->getPost('id_duda');
        $idDocente = (int) session()->get('id_usuario');
        $db        = Database::connect();

        $duda = $db->table('foro_dudas')->where('id_duda', $idDuda)->get()->getRowArray();
        if (!$duda || !empty($duda['eliminado_en']) || !$this->docenteAutorizadoEnDuda($db, $duda, $idDocente)) {
            return redirect()->back()->with('error', 'No tienes autorización para responder esta consulta.');
        }

        $rutaImagen = null;
        $imagen     = $this->request->getFile('imagen_solucion');

        if ($imagen && $imagen->isValid() && !$imagen->hasMoved()) {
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

            $rutaImagen = 'uploads/foro/' . $nombreArchivo;
        }

        $db->transStart();

        $db->table('foro_respuestas')->insert([
            'id_duda'             => $idDuda,
            'id_usuario'          => $idDocente,
            'respuesta'           => trim((string) $this->request->getPost('respuesta')),
            'imagen_solucion'     => $rutaImagen,
            'es_solucion_oficial' => 1,
        ]);

        // Marcar la duda como resuelta
        $db->table('foro_dudas')
           ->where('id_duda', $idDuda)
           ->update(['resuelto' => 1]);

        $db->transComplete();

        return redirect()->back()->with('mensaje', 'Respuesta oficial publicada correctamente.');
    }

    public function cambiarEstadoDuda()
    {
        $idDuda    = (int) $this->request->getPost('id_duda');
        $idDocente = (int) session()->get('id_usuario');
        $db        = Database::connect();

        $duda = $db->table('foro_dudas')->where('id_duda', $idDuda)->get()->getRowArray();
        if (!$duda || !empty($duda['eliminado_en']) || !$this->docenteAutorizadoEnDuda($db, $duda, $idDocente)) {
            return redirect()->back()->with('error', 'No tienes permisos para cambiar el estado de esta consulta.');
        }

        $nuevoEstado = ((int) $duda['resuelto'] === 1) ? 0 : 1;
        $db->table('foro_dudas')
            ->where('id_duda', $idDuda)
            ->update(['resuelto' => $nuevoEstado]);

        $txt = $nuevoEstado === 1 ? 'marcada como resuelta' : 'reabierta como pendiente';
        return redirect()->back()->with('mensaje', "Consulta {$txt}.");
    }

    public function editarRespuesta()
    {
        $reglas = [
            'id_respuesta' => 'required|is_natural_no_zero',
            'respuesta'    => 'required|min_length[3]|max_length[2000]',
        ];

        if (!$this->validate($reglas)) {
            return redirect()->back()->with('error', 'La respuesta debe tener entre 3 y 2000 caracteres.');
        }

        $idRespuesta = (int) $this->request->getPost('id_respuesta');
        $idDocente   = (int) session()->get('id_usuario');
        $db          = Database::connect();

        $resp = $db->table('foro_respuestas')->where('id_respuesta', $idRespuesta)->get()->getRowArray();
        if (!$resp || !empty($resp['eliminado_en']) || (int) $resp['id_usuario'] !== $idDocente) {
            return redirect()->back()->with('error', 'Solo puedes editar tus propias respuestas activas.');
        }

        $db->table('foro_respuestas')
            ->where('id_respuesta', $idRespuesta)
            ->update([
                'respuesta'  => trim((string) $this->request->getPost('respuesta')),
                'editado_en' => date('Y-m-d H:i:s'),
            ]);

        return redirect()->back()->with('mensaje', 'Tu respuesta ha sido actualizada.');
    }

    public function eliminarDuda()
    {
        $idDuda    = (int) $this->request->getPost('id_duda');
        $idDocente = (int) session()->get('id_usuario');
        $db        = Database::connect();

        $duda = $db->table('foro_dudas')->where('id_duda', $idDuda)->get()->getRowArray();
        if (!$duda || !empty($duda['eliminado_en']) || !$this->docenteAutorizadoEnDuda($db, $duda, $idDocente)) {
            return redirect()->back()->with('error', 'No tienes permisos para eliminar esta consulta.');
        }

        $db->table('foro_dudas')
            ->where('id_duda', $idDuda)
            ->update([
                'eliminado_en'  => date('Y-m-d H:i:s'),
                'eliminado_por' => $idDocente,
            ]);

        return redirect()->back()->with('mensaje', 'Consulta eliminada del foro.');
    }

    public function eliminarRespuesta()
    {
        $idRespuesta = (int) $this->request->getPost('id_respuesta');
        $idDocente   = (int) session()->get('id_usuario');
        $db          = Database::connect();

        $resp = $db->table('foro_respuestas')->where('id_respuesta', $idRespuesta)->get()->getRowArray();
        if (!$resp || !empty($resp['eliminado_en'])) {
            return redirect()->back()->with('error', 'Comentario no encontrado o ya eliminado.');
        }

        $duda = $db->table('foro_dudas')->where('id_duda', (int) $resp['id_duda'])->get()->getRowArray();
        if (!$duda || !$this->docenteAutorizadoEnDuda($db, $duda, $idDocente)) {
            return redirect()->back()->with('error', 'No tienes permisos para eliminar este comentario.');
        }

        $db->table('foro_respuestas')
            ->where('id_respuesta', $idRespuesta)
            ->update([
                'eliminado_en'  => date('Y-m-d H:i:s'),
                'eliminado_por' => $idDocente,
            ]);

        return redirect()->back()->with('mensaje', 'Comentario eliminado.');
    }

    private function docenteAutorizadoEnDuda($db, array $duda, int $idDocente): bool
    {
        if (!empty($duda['id_ciclo']) && !empty($duda['id_curso'])) {
            $builder = $db->table('asignaciones a')
                ->join('aulas au', 'au.id_aula = a.id_aula')
                ->where([
                    'a.id_docente' => $idDocente,
                    'a.id_curso'   => (int) $duda['id_curso'],
                    'au.id_ciclo'  => (int) $duda['id_ciclo'],
                ]);
            if ($duda['id_grupo'] !== null) {
                $builder->where('au.id_grupo', (int) $duda['id_grupo']);
            }
            if ($builder->countAllResults() > 0) {
                return true;
            }
        }

        if (!empty($duda['id_contenido'])) {
            return $db->table('semanas_contenido sc')
                ->join('asignaciones a', 'a.id_asignacion = sc.id_asignacion')
                ->where(['sc.id_contenido' => (int) $duda['id_contenido'], 'a.id_docente' => $idDocente])
                ->countAllResults() > 0;
        }

        return false;
    }
}
