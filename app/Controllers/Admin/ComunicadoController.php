<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use Config\Database;

class ComunicadoController extends BaseController
{
    public function index()
    {
        $db = Database::connect();

        $comunicados = $db->table('comunicados_globales')
            ->orderBy('activo', 'DESC')
            ->orderBy('creado_en', 'DESC')
            ->orderBy('id_comunicado', 'DESC')
            ->get()->getResultArray();

        return view('admin/gestion_comunicados', [
            'comunicados' => $comunicados,
        ]);
    }

    public function crear()
    {
        $reglas = [
            'titulo'  => 'required|min_length[3]|max_length[150]',
            'mensaje' => 'required|min_length[5]',
            'tipo'    => 'permit_empty|in_list[informativo,urgente,examen]',
        ];

        if (!$this->validate($reglas)) {
            return redirect()->back()->withInput()->with('error', 'Completa el título y mensaje del comunicado.');
        }

        $db = Database::connect();
        $db->table('comunicados_globales')->insert([
            'titulo'  => trim($this->request->getPost('titulo')),
            'mensaje' => trim($this->request->getPost('mensaje')),
            'tipo'    => $this->request->getPost('tipo') ?: 'informativo',
            'activo'  => 1,
        ]);

        return redirect()->to('/admin/comunicados')->with('mensaje', 'Comunicado global publicado correctamente.');
    }

    public function cambiarEstado(int $idComunicado)
    {
        $db         = Database::connect();
        $comunicado = $db->table('comunicados_globales')->where('id_comunicado', $idComunicado)->get()->getRowArray();

        if (!$comunicado) {
            return redirect()->to('/admin/comunicados')->with('error', 'Comunicado no encontrado.');
        }

        $nuevoEstado = ((int) $comunicado['activo'] === 1) ? 0 : 1;
        $db->table('comunicados_globales')
            ->where('id_comunicado', $idComunicado)
            ->update(['activo' => $nuevoEstado]);

        $msg = $nuevoEstado === 1 ? 'Comunicado activado.' : 'Comunicado desactivado.';
        return redirect()->to('/admin/comunicados')->with('mensaje', $msg);
    }
}
