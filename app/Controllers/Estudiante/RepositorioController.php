<?php

namespace App\Controllers\Estudiante;

use App\Controllers\BaseController;
use Config\Database;

class RepositorioController extends BaseController
{
    public function index()
    {
        $db        = Database::connect();
        $idBloque  = (int) $this->request->getGet('bloque');
        $anio      = (int) $this->request->getGet('anio');

        $builder = $db->table('repositorio_examenes re')
            ->select('re.*, b.nombre AS bloque_nombre')
            ->join('bloques_academicos b', 'b.id_bloque = re.id_bloque', 'left')
            ->orderBy('re.anio', 'DESC')
            ->orderBy('re.subido_en', 'DESC');

        if ($idBloque > 0) {
            $builder->groupStart()
                    ->where('re.id_bloque', $idBloque)
                    ->orWhere('re.id_bloque IS NULL')
                    ->groupEnd();
        }

        if ($anio > 0) {
            $builder->where('re.anio', $anio);
        }

        $examenes = $builder->get()->getResultArray();
        $bloques  = $db->table('bloques_academicos')->get()->getResultArray();

        // Obtener años disponibles para el filtro
        $aniosRaw = $db->table('repositorio_examenes')
            ->select('DISTINCT(anio) AS anio')
            ->orderBy('anio', 'DESC')
            ->get()->getResultArray();

        return view('estudiante/repositorio', [
            'examenes'      => $examenes,
            'bloques'       => $bloques,
            'anios'         => array_column($aniosRaw, 'anio'),
            'bloque_actual' => $idBloque,
            'anio_actual'   => $anio,
        ]);
    }

    public function descargar(int $idRepo)
    {
        $db   = Database::connect();
        $repo = $db->table('repositorio_examenes')->where('id_repo', $idRepo)->get()->getRowArray();

        if (!$repo || empty($repo['archivo_pdf'])) {
            return redirect()->back()->with('error', 'El archivo solicitado no existe.');
        }

        $rutaCompleta = WRITEPATH . $repo['archivo_pdf'];
        if (!is_file($rutaCompleta)) {
            return redirect()->back()->with('error', 'No se encontró el PDF en el servidor.');
        }

        $nombreDescarga = preg_replace('/[^a-zA-Z0-9_-]/', '_', $repo['titulo']) . '.pdf';

        return $this->response->download($rutaCompleta, null)
                              ->setFileName($nombreDescarga);
    }
}