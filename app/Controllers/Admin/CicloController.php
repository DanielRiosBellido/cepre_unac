<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use Config\Database;

class CicloController extends BaseController
{
    public function index()
    {
        $db = Database::connect();

        $ciclos = $db->table('ciclos c')
            ->select('c.*, (SELECT COUNT(*) FROM aulas a WHERE a.id_ciclo = c.id_ciclo) AS total_aulas, (SELECT COUNT(*) FROM matriculas m JOIN aulas a2 ON a2.id_aula = m.id_aula WHERE a2.id_ciclo = c.id_ciclo) AS total_alumnos')
            ->orderBy('c.activo', 'DESC')
            ->orderBy('c.id_ciclo', 'DESC')
            ->get()->getResultArray();

        $editarId    = (int) $this->request->getGet('editar');
        $cicloEditar = null;
        if ($editarId > 0) {
            $cicloEditar = $db->table('ciclos')->where('id_ciclo', $editarId)->get()->getRowArray();
        }

        $grupos = $db->table('grupos_ciclo g')
            ->select('g.*, c.nombre AS ciclo_nombre, c.duracion_semanas, c.activo AS ciclo_activo, (SELECT COUNT(*) FROM aulas a WHERE a.id_grupo = g.id_grupo) AS total_aulas')
            ->join('ciclos c', 'c.id_ciclo = g.id_ciclo')
            ->orderBy('c.activo', 'DESC')
            ->orderBy('g.id_ciclo', 'DESC')
            ->orderBy('g.id_grupo', 'ASC')
            ->get()->getResultArray();

        return view('admin/gestion_ciclos', [
            'ciclos'       => $ciclos,
            'ciclo_editar' => $cicloEditar,
            'grupos'       => $grupos,
        ]);
    }

    public function guardar()
    {
        $reglas = [
            'nombre'           => 'required|min_length[3]|max_length[50]',
            'tipo'             => 'required|in_list[Regular,Reforzamiento,Intensivo]',
            'duracion_semanas' => 'required|integer|greater_than_equal_to[1]|less_than_equal_to[24]',
            'fecha_inicio'     => 'required|valid_date',
            'fecha_fin'        => 'required|valid_date',
        ];

        if (!$this->validate($reglas)) {
            return redirect()->back()->withInput()->with('error', 'Verifica los datos del ciclo académico.');
        }

        $fechaInicio = (string) $this->request->getPost('fecha_inicio');
        $fechaFin    = (string) $this->request->getPost('fecha_fin');
        if ($fechaFin < $fechaInicio) {
            return redirect()->back()->withInput()->with('error', 'La fecha de fin debe ser mayor o igual a la fecha de inicio.');
        }

        $idCiclo = (int) $this->request->getPost('id_ciclo');
        $datos   = [
            'nombre'           => trim($this->request->getPost('nombre')),
            'tipo'             => $this->request->getPost('tipo'),
            'duracion_semanas' => (int) $this->request->getPost('duracion_semanas'),
            'ingreso_directo'  => $this->request->getPost('ingreso_directo') ? 1 : 0,
            'fecha_inicio'     => $fechaInicio,
            'fecha_fin'        => $fechaFin,
            'activo'           => $this->request->getPost('activo') ? 1 : 0,
        ];

        $db = Database::connect();
        if ($idCiclo > 0) {
            $db->table('ciclos')->where('id_ciclo', $idCiclo)->update($datos);
            // Ajustar cualquier grupo del ciclo cuya semana_actual supere la nueva duración
            $db->table('grupos_ciclo')
                ->where('id_ciclo', $idCiclo)
                ->where('semana_actual >', $datos['duracion_semanas'])
                ->update(['semana_actual' => $datos['duracion_semanas']]);
            $msg = 'Ciclo académico actualizado correctamente.';
        } else {
            $db->table('ciclos')->insert($datos);
            $msg = 'Ciclo académico creado correctamente.';
        }

        return redirect()->to('/admin/ciclos')->with('mensaje', $msg);
    }

    public function cambiarEstado(int $idCiclo)
    {
        $db    = Database::connect();
        $ciclo = $db->table('ciclos')->where('id_ciclo', $idCiclo)->get()->getRowArray();

        if ($ciclo) {
            $nuevoEstado = ((int) $ciclo['activo'] === 1) ? 0 : 1;
            $db->table('ciclos')->where('id_ciclo', $idCiclo)->update(['activo' => $nuevoEstado]);
        }

        return redirect()->to('/admin/ciclos')->with('mensaje', 'Estado del ciclo actualizado.');
    }

    public function guardarGrupo()
    {
        $reglas = [
            'id_ciclo'               => 'required|is_natural_no_zero',
            'nombre'                 => 'required|min_length[2]|max_length[40]',
            'fecha_inicio'           => 'required|valid_date',
            'semana_actual'          => 'required|integer|greater_than_equal_to[1]|less_than_equal_to[24]',
            'fecha_inicio_matricula' => 'permit_empty|valid_date',
            'fecha_fin_matricula'    => 'permit_empty|valid_date',
        ];

        if (!$this->validate($reglas)) {
            return redirect()->back()->withInput()->with('error', 'Verifica los datos del grupo (nombre, ciclo, fechas y semana válida).');
        }

        $idCiclo       = (int) $this->request->getPost('id_ciclo');
        $nombre        = trim((string) $this->request->getPost('nombre'));
        $semanaActual  = (int) $this->request->getPost('semana_actual');
        $fechaIniMat   = trim((string) $this->request->getPost('fecha_inicio_matricula')) ?: null;
        $fechaFinMat   = trim((string) $this->request->getPost('fecha_fin_matricula')) ?: null;

        if ($fechaIniMat !== null && $fechaFinMat !== null && $fechaFinMat < $fechaIniMat) {
            return redirect()->back()->withInput()->with('error', 'La fecha fin de matrícula debe ser mayor o igual a la fecha inicio de matrícula.');
        }

        $db    = Database::connect();
        $ciclo = $db->table('ciclos')->where('id_ciclo', $idCiclo)->get()->getRowArray();
        if (!$ciclo) {
            return redirect()->back()->withInput()->with('error', 'El ciclo seleccionado no existe.');
        }

        if ($semanaActual > (int) $ciclo['duracion_semanas']) {
            return redirect()->back()->withInput()->with('error', "La semana actual no puede exceder la duración del ciclo ({$ciclo['duracion_semanas']} semanas).");
        }

        $duplicado = $db->table('grupos_ciclo')
            ->where(['id_ciclo' => $idCiclo, 'nombre' => $nombre])
            ->countAllResults();
        if ($duplicado > 0) {
            return redirect()->back()->withInput()->with('error', "Ya existe '{$nombre}' en el ciclo seleccionado.");
        }

        $db->table('grupos_ciclo')->insert([
            'id_ciclo'               => $idCiclo,
            'nombre'                 => $nombre,
            'fecha_inicio'           => $this->request->getPost('fecha_inicio'),
            'semana_actual'          => $semanaActual,
            'activo'                 => 1,
            'matricula_abierta'      => 1,
            'fecha_inicio_matricula' => $fechaIniMat,
            'fecha_fin_matricula'    => $fechaFinMat,
        ]);

        return redirect()->to('/admin/ciclos')->with('mensaje', "Grupo '{$nombre}' creado correctamente en {$ciclo['nombre']}.");
    }

    public function actualizarVentanaGrupo(int $idGrupo)
    {
        $reglas = [
            'fecha_inicio_matricula' => 'permit_empty|valid_date',
            'fecha_fin_matricula'    => 'permit_empty|valid_date',
        ];

        if (!$this->validate($reglas)) {
            return redirect()->to('/admin/ciclos')->with('error', 'Las fechas de ventana de matrícula no tienen un formato válido.');
        }

        $fechaIni = trim((string) $this->request->getPost('fecha_inicio_matricula')) ?: null;
        $fechaFin = trim((string) $this->request->getPost('fecha_fin_matricula')) ?: null;

        if ($fechaIni !== null && $fechaFin !== null && $fechaFin < $fechaIni) {
            return redirect()->to('/admin/ciclos')->with('error', 'La fecha fin de matrícula no puede ser anterior a la fecha inicio.');
        }

        $db    = Database::connect();
        $grupo = $db->table('grupos_ciclo')->where('id_grupo', $idGrupo)->get()->getRowArray();
        if (!$grupo) {
            return redirect()->to('/admin/ciclos')->with('error', 'Grupo no encontrado.');
        }

        $db->table('grupos_ciclo')
            ->where('id_grupo', $idGrupo)
            ->update([
                'fecha_inicio_matricula' => $fechaIni,
                'fecha_fin_matricula'    => $fechaFin,
            ]);

        return redirect()->to('/admin/ciclos')
            ->with('mensaje', "Ventana de matrícula pública de '{$grupo['nombre']}' actualizada correctamente.");
    }

    public function toggleMatriculaGrupo(int $idGrupo)
    {
        $db    = Database::connect();
        $grupo = $db->table('grupos_ciclo')->where('id_grupo', $idGrupo)->get()->getRowArray();

        if (!$grupo) {
            return redirect()->to('/admin/ciclos')->with('error', 'Grupo no encontrado.');
        }

        $nuevoEstado = ((int) ($grupo['matricula_abierta'] ?? 1) === 1) ? 0 : 1;
        $db->table('grupos_ciclo')
            ->where('id_grupo', $idGrupo)
            ->update(['matricula_abierta' => $nuevoEstado]);

        $estadoTxt = $nuevoEstado === 1 ? 'Abierta' : 'Cerrada';
        return redirect()->to('/admin/ciclos')
                         ->with('mensaje', "Matrícula de '{$grupo['nombre']}' cambiada a {$estadoTxt}.");
    }

    public function actualizarSemanaGrupo(int $idGrupo)
    {
        $semanaActual = (int) $this->request->getPost('semana_actual');
        $db           = Database::connect();

        $grupo = $db->table('grupos_ciclo g')
            ->select('g.*, c.duracion_semanas')
            ->join('ciclos c', 'c.id_ciclo = g.id_ciclo')
            ->where('g.id_grupo', $idGrupo)
            ->get()->getRowArray();

        if (!$grupo) {
            return redirect()->to('/admin/ciclos')->with('error', 'Grupo no encontrado.');
        }

        $maxSemanas = max(1, (int) $grupo['duracion_semanas']);
        if ($semanaActual < 1 || $semanaActual > $maxSemanas) {
            return redirect()->to('/admin/ciclos')->with('error', "La semana debe estar entre 1 y {$maxSemanas}.");
        }

        $db->table('grupos_ciclo')
            ->where('id_grupo', $idGrupo)
            ->update(['semana_actual' => $semanaActual]);

        return redirect()->to('/admin/ciclos')->with('mensaje', "Semana actual de '{$grupo['nombre']}' actualizada a Semana {$semanaActual}.");
    }
}
