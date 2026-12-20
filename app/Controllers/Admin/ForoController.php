<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use Config\Database;

class ForoController extends BaseController
{
    public function eliminarDuda()
    {
        $idDuda  = (int) $this->request->getPost('id_duda');
        $idAdmin = (int) session()->get('id_usuario');
        $db      = Database::connect();

        $duda = $db->table('foro_dudas')->where('id_duda', $idDuda)->get()->getRowArray();
        if (!$duda || !empty($duda['eliminado_en'])) {
            return redirect()->back()->with('error', 'Consulta no encontrada o ya eliminada.');
        }

        $db->table('foro_dudas')
            ->where('id_duda', $idDuda)
            ->update([
                'eliminado_en'  => date('Y-m-d H:i:s'),
                'eliminado_por' => $idAdmin,
            ]);

        return redirect()->back()->with('mensaje', 'Consulta eliminada del foro.');
    }

    public function eliminarRespuesta()
    {
        $idRespuesta = (int) $this->request->getPost('id_respuesta');
        $idAdmin     = (int) session()->get('id_usuario');
        $db          = Database::connect();

        $resp = $db->table('foro_respuestas')->where('id_respuesta', $idRespuesta)->get()->getRowArray();
        if (!$resp || !empty($resp['eliminado_en'])) {
            return redirect()->back()->with('error', 'Comentario no encontrado o ya eliminado.');
        }

        $db->table('foro_respuestas')
            ->where('id_respuesta', $idRespuesta)
            ->update([
                'eliminado_en'  => date('Y-m-d H:i:s'),
                'eliminado_por' => $idAdmin,
            ]);

        return redirect()->back()->with('mensaje', 'Comentario eliminado.');
    }
}
