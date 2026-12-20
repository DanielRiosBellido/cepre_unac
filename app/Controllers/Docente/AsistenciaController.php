<?php

namespace App\Controllers\Docente;

use App\Controllers\BaseController;
use Config\Database;

class AsistenciaController extends BaseController
{
    public function generarPin()
    {
        $idAsignacion = (int) $this->request->getPost('id_asignacion');
        $numSemana    = (int) $this->request->getPost('numero_semana');
        $idDocente    = (int) session()->get('id_usuario');

        $db = Database::connect();

        $asignacion = $db->table('asignaciones')
            ->where(['id_asignacion' => $idAsignacion, 'id_docente' => $idDocente])
            ->get()->getRowArray();

        if (!$asignacion) {
            return $this->response->setJSON(['ok' => false, 'mensaje' => 'Curso no autorizado.']);
        }

        do {
            $pin = (string) random_int(100000, 999999);
            $existeActivo = $db->table('sesiones_asistencia')
                ->where('codigo_pin', $pin)
                ->where('expira_en >', date('Y-m-d H:i:s'))
                ->countAllResults();
        } while ($existeActivo > 0);

        $expiraEn = date('Y-m-d H:i:s', strtotime('+5 minutes'));

        $db->table('sesiones_asistencia')->insert([
            'id_asignacion' => $idAsignacion,
            'numero_semana' => $numSemana,
            'codigo_pin'    => $pin,
            'expira_en'     => $expiraEn,
        ]);

        return $this->response->setJSON([
            'ok'        => true,
            'pin'       => $pin,
            'expira_en' => $expiraEn,
            'url_qr'    => base_url("estudiante/asistencia/marcar?pin={$pin}"),
        ]);
    }

    public function enVivo(int $idAsignacion)
    {
        $db        = Database::connect();
        $idDocente = (int) session()->get('id_usuario');
        $fechaHoy  = date('Y-m-d');

        $asignacion = $db->table('asignaciones a')
            ->select('a.*, c.nombre AS curso, au.id_aula, au.nombre AS aula_nombre, au.turno, au.token_qr')
            ->join('cursos c', 'c.id_curso = a.id_curso')
            ->join('aulas au', 'au.id_aula = a.id_aula')
            ->where(['a.id_asignacion' => $idAsignacion, 'a.id_docente' => $idDocente])
            ->get()->getRowArray();

        if (!$asignacion) {
            return redirect()->to('/docente/dashboard')->with('error', 'Curso no autorizado.');
        }

        $estudiantes = $db->table('matriculas m')
            ->select('u.id_usuario, u.codigo_usuario, u.nombres, u.apellidos, aa.id_asistencia, aa.hora_registro, aa.metodo')
            ->join('usuarios u', 'u.id_usuario = m.id_estudiante')
            ->join('asistencias_aula aa', "aa.id_estudiante = u.id_usuario AND aa.id_asignacion = {$idAsignacion} AND aa.fecha = '{$fechaHoy}'", 'left')
            ->where('m.id_aula', $asignacion['id_aula'])
            ->orderBy('u.apellidos', 'ASC')
            ->get()->getResultArray();

        return view('docente/asistencia_en_vivo', [
            'asignacion'  => $asignacion,
            'estudiantes' => $estudiantes,
            'fecha_hoy'   => $fechaHoy,
        ]);
    }

    public function marcarManual()
    {
        $idAsignacion = (int) $this->request->getPost('id_asignacion');
        $idEstudiante = (int) $this->request->getPost('id_estudiante');
        $idDocente    = (int) session()->get('id_usuario');
        $fechaHoy     = date('Y-m-d');
        $esAjax       = $this->request->isAJAX() || str_contains($this->request->getHeaderLine('Accept'), 'application/json');

        $db   = Database::connect();
        $asig = $db->table('asignaciones')
            ->where(['id_asignacion' => $idAsignacion, 'id_docente' => $idDocente])
            ->get()->getRowArray();

        if (!$asig) {
            if ($esAjax) {
                return $this->response->setStatusCode(403)->setJSON([
                    'ok'      => false,
                    'mensaje' => 'No autorizado.',
                ]);
            }
            return redirect()->back()->with('error', 'No autorizado.');
        }

        $existente = $db->table('asistencias_aula')
            ->where(['id_asignacion' => $idAsignacion, 'id_estudiante' => $idEstudiante, 'fecha' => $fechaHoy])
            ->get()->getRowArray();

        if ($existente) {
            $db->table('asistencias_aula')->where('id_asistencia', $existente['id_asistencia'])->delete();
            $presente = false;
            $estado   = 'Pendiente';
            $hora     = null;
            $metodo   = null;
            $msg      = 'Asistencia retirada.';
        } else {
            $horaCompleta = date('H:i:s');
            $metodo       = 'MANUAL';
            $db->table('asistencias_aula')->insert([
                'id_aula'       => $asig['id_aula'],
                'id_asignacion' => $idAsignacion,
                'id_estudiante' => $idEstudiante,
                'fecha'         => $fechaHoy,
                'hora_registro' => $horaCompleta,
                'metodo'        => $metodo,
            ]);
            $presente = true;
            $estado   = 'Presente';
            $hora     = substr($horaCompleta, 0, 5);
            $msg      = 'Asistencia marcada manualmente.';
        }

        if ($esAjax) {
            $totalEstudiantes = $db->table('matriculas')
                ->where('id_aula', $asig['id_aula'])
                ->countAllResults();

            $presentesCount = $db->table('asistencias_aula aa')
                ->join('matriculas m', 'm.id_estudiante = aa.id_estudiante AND m.id_aula = ' . (int) $asig['id_aula'])
                ->where(['aa.id_asignacion' => $idAsignacion, 'aa.fecha' => $fechaHoy])
                ->countAllResults();

            return $this->response->setJSON([
                'ok'        => true,
                'presente'  => $presente,
                'estado'    => $estado,
                'hora'      => $hora,
                'metodo'    => $metodo,
                'presentes' => $presentesCount,
                'total'     => $totalEstudiantes,
                'mensaje'   => $msg,
                'csrf_hash' => csrf_hash(),
            ]);
        }

        return redirect()->back()->with('mensaje', $msg);
    }
}
