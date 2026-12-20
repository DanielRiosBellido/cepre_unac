<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use Config\Database;

class RepositorioController extends BaseController
{
    public function index()
    {
        $db = Database::connect();

        $data['bloques'] = $db->table('bloques_academicos')->get()->getResultArray();
        $data['examenes'] = $db->table('repositorio_examenes re')
            ->select('re.*, b.nombre AS bloque_nombre')
            ->join('bloques_academicos b', 'b.id_bloque = re.id_bloque', 'left')
            ->orderBy('re.anio', 'DESC')
            ->orderBy('re.subido_en', 'DESC')
            ->get()->getResultArray();

        return view('admin/gestion_repositorio', $data);
    }

    public function subir()
    {
        $reglas = [
            'titulo'      => 'required|min_length[5]|max_length[150]',
            'anio'        => 'required|integer|greater_than_equal_to[2010]|less_than_equal_to[2030]',
            'proceso'     => 'required|max_length[60]',
            'archivo_pdf' => 'uploaded[archivo_pdf]|ext_in[archivo_pdf,pdf]|max_size[archivo_pdf,20480]',
        ];

        if (!$this->validate($reglas)) {
            return redirect()->back()->withInput()->with('error', 'Completa todos los campos y adjunta un archivo PDF válido (máx. 20MB).');
        }

        $archivo = $this->request->getFile('archivo_pdf');
        if (!$archivo->isValid() || $archivo->hasMoved()) {
            return redirect()->back()->with('error', 'Error al procesar el archivo PDF.');
        }

        $rutaDestino = WRITEPATH . 'uploads/repositorio';
        if (!is_dir($rutaDestino)) {
            mkdir($rutaDestino, 0755, true);
        }

        $nuevoNombre = $archivo->getRandomName();
        $archivo->move($rutaDestino, $nuevoNombre);

        $idBloque = $this->request->getPost('id_bloque');

        $db = Database::connect();
        $db->table('repositorio_examenes')->insert([
            'titulo'             => trim($this->request->getPost('titulo')),
            'anio'               => (int) $this->request->getPost('anio'),
            'proceso'            => trim($this->request->getPost('proceso')),
            'id_bloque'          => !empty($idBloque) ? (int) $idBloque : null,
            'archivo_pdf'        => 'uploads/repositorio/' . $nuevoNombre,
            'tiene_solucionario' => $this->request->getPost('tiene_solucionario') ? 1 : 0,
        ]);

        return redirect()->to('/admin/repositorio')->with('mensaje', 'Examen publicado correctamente en el repositorio.');
    }
}