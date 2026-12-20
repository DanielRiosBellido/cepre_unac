<?php

namespace App\Controllers\Estudiante;

use App\Controllers\BaseController;
use App\Libraries\EstudianteCicloService;
use Config\Database;

class AsistenciaController extends BaseController
{
    // Coordenadas referenciales CEPRE-UNAC (Av. Juan Pablo II N° 310, Bellavista, Callao)
    private const CAMPUS_LAT = -12.061600;
    private const CAMPUS_LNG = -77.118000;
    private const RADIO_METROS = 300;

    public function marcar()
    {
        $pin          = trim((string) ($this->request->getPost('codigo_pin') ?? $this->request->getGet('pin')));
        $idEstudiante = (int) session()->get('id_usuario');
        $db           = Database::connect();

        // Bloquear si el ciclo seleccionado en sesión está finalizado (modo solo lectura)
        $ctx = (new EstudianteCicloService())->resolverContexto($idEstudiante, $db);
        if (!empty($ctx['solo_lectura'])) {
            if (strtolower($this->request->getMethod()) === 'post') {
                return $this->response->setStatusCode(403)->setJSON([
                    'ok'    => false,
                    'error' => 'Ciclo finalizado: modo solo lectura. No se permite marcar asistencia.',
                ]);
            }
            return redirect()->to('/estudiante/dashboard')->with('error', 'El ciclo seleccionado está finalizado (modo solo lectura).');
        }

        if (!preg_match('/^\d{6}$/', $pin)) {
            return redirect()->back()->with('error', 'El código PIN debe tener 6 dígitos numéricos.');
        }

        $sesion = $db->table('sesiones_asistencia sa')
            ->select('sa.id_sesion, sa.numero_semana, c.nombre AS curso_nombre, ci.activo AS ciclo_activo')
            ->join('asignaciones a', 'a.id_asignacion = sa.id_asignacion')
            ->join('aulas au', 'au.id_aula = a.id_aula')
            ->join('ciclos ci', 'ci.id_ciclo = au.id_ciclo')
            ->join('cursos c', 'c.id_curso = a.id_curso')
            ->join('matriculas m', 'm.id_aula = a.id_aula')
            ->where([
                'sa.codigo_pin'   => $pin,
                'm.id_estudiante' => $idEstudiante,
                'sa.expira_en >=' => date('Y-m-d H:i:s'),
            ])
            ->get()->getRowArray();

        if (!$sesion) {
            return redirect()->back()->with('error', 'PIN inválido, expirado o no corresponde a tu aula.');
        }

        if ((int) ($sesion['ciclo_activo'] ?? 0) !== 1) {
            return $this->response->setStatusCode(403)->setJSON([
                'ok'    => false,
                'error' => 'No se permite registrar asistencia en un ciclo finalizado.',
            ]);
        }

        $yaMarco = $db->table('registros_asistencia')
            ->where(['id_sesion' => $sesion['id_sesion'], 'id_estudiante' => $idEstudiante])
            ->countAllResults();

        if ($yaMarco > 0) {
            return redirect()->back()->with('mensaje', 'Tu asistencia ya fue registrada anteriormente.');
        }

        $db->table('registros_asistencia')->insert([
            'id_sesion'     => $sesion['id_sesion'],
            'id_estudiante' => $idEstudiante,
        ]);

        return redirect()->back()->with(
            'mensaje',
            "Asistencia registrada en {$sesion['curso_nombre']} (Semana {$sesion['numero_semana']})."
        );
    }

    public function vistaQr(string $token)
    {
        $db           = Database::connect();
        $idEstudiante = (int) session()->get('id_usuario');

        $aula = $db->table('aulas a')
            ->select('a.*, m.id_matricula, ci.activo AS ciclo_activo')
            ->join('ciclos ci', 'ci.id_ciclo = a.id_ciclo')
            ->join('matriculas m', 'm.id_aula = a.id_aula')
            ->where(['a.token_qr' => $token, 'm.id_estudiante' => $idEstudiante])
            ->get()->getRowArray();

        if (!$aula) {
            return redirect()->to('/estudiante/dashboard')->with('error', 'El QR no corresponde a tu aula matriculada.');
        }

        if ((int) ($aula['ciclo_activo'] ?? 0) !== 1) {
            return redirect()->to('/estudiante/dashboard')->with('error', 'Ciclo finalizado: no es posible marcar asistencia por QR.');
        }

        return view('estudiante/marcar_qr', [
            'aula'  => $aula,
            'token' => $token,
        ]);
    }

    public function registrarQr()
    {
        $token        = trim((string) $this->request->getPost('token_qr'));
        $lat          = $this->request->getPost('latitud');
        $lng          = $this->request->getPost('longitud');
        $idEstudiante = (int) session()->get('id_usuario');

        $db   = Database::connect();
        $aula = $db->table('aulas a')
            ->select('a.*, ci.activo AS ciclo_activo')
            ->join('ciclos ci', 'ci.id_ciclo = a.id_ciclo')
            ->join('matriculas m', 'm.id_aula = a.id_aula')
            ->where(['a.token_qr' => $token, 'm.id_estudiante' => $idEstudiante])
            ->get()->getRowArray();

        if (!$aula) {
            return redirect()->to('/estudiante/dashboard')->with('error', 'Aula no autorizada para este estudiante.');
        }

        if ((int) ($aula['ciclo_activo'] ?? 0) !== 1) {
            return $this->response->setStatusCode(403)->setJSON([
                'ok'    => false,
                'error' => 'Ciclo finalizado: modo solo lectura. No se permite marcar asistencia por QR.',
            ]);
        }

        // Validación GPS (en desarrollo localhost permite prueba si no hay GPS)
        $esLocal = ENVIRONMENT === 'development';
        if ($lat !== null && $lng !== null && $lat !== '' && $lng !== '') {
            $distancia = $this->calcularDistanciaMetros((float) $lat, (float) $lng, self::CAMPUS_LAT, self::CAMPUS_LNG);
            if ($distancia > self::RADIO_METROS && !$esLocal) {
                return redirect()->back()->with('error', 'Debes encontrarte dentro del campus CEPRE-UNAC para marcar asistencia.');
            }
        } elseif (!$esLocal) {
            return redirect()->back()->with('error', 'Debes permitir el acceso a tu ubicación GPS para validar tu presencia en el aula.');
        }

        // Detectar curso activo en este día y hora según la tabla horarios
        $diasMapa = [
            1 => 'Lunes', 2 => 'Martes', 3 => 'Miércoles',
            4 => 'Jueves', 5 => 'Viernes', 6 => 'Sábado', 7 => 'Domingo',
        ];
        $diaHoy    = $diasMapa[(int) date('N')] ?? 'Lunes';
        $horaActual = date('H:i:s');
        $horaTolIni = date('H:i:s', strtotime('+20 minutes'));
        $horaTolFin = date('H:i:s', strtotime('-20 minutes'));

        $cursoActivo = $db->table('horarios h')
            ->select('a.id_asignacion, c.nombre AS curso_nombre, h.hora_inicio, h.hora_fin')
            ->join('asignaciones a', 'a.id_asignacion = h.id_asignacion')
            ->join('cursos c', 'c.id_curso = a.id_curso')
            ->where('a.id_aula', $aula['id_aula'])
            ->where('h.dia_semana', $diaHoy)
            ->where('h.hora_inicio <=', $horaTolIni)
            ->where('h.hora_fin >=', $horaTolFin)
            ->get()->getRowArray();

        // En desarrollo, si se prueba fuera de horario de clase, tomar el primer curso del aula como demostración
        if (!$cursoActivo && $esLocal) {
            $cursoActivo = $db->table('asignaciones a')
                ->select('a.id_asignacion, c.nombre AS curso_nombre')
                ->join('cursos c', 'c.id_curso = a.id_curso')
                ->where('a.id_aula', $aula['id_aula'])
                ->orderBy('a.id_curso', 'ASC')
                ->get()->getRowArray();
        }

        if (!$cursoActivo) {
            return redirect()->to('/estudiante/dashboard')->with('error', "No hay ninguna clase programada en este horario ({$diaHoy} {$horaActual}).");
        }

        $fechaHoy = date('Y-m-d');
        $yaMarco  = $db->table('asistencias_aula')
            ->where([
                'id_asignacion' => $cursoActivo['id_asignacion'],
                'id_estudiante' => $idEstudiante,
                'fecha'         => $fechaHoy,
            ])->countAllResults();

        if ($yaMarco > 0) {
            return redirect()->to('/estudiante/dashboard')->with('mensaje', "Tu asistencia en {$cursoActivo['curso_nombre']} ya fue registrada hoy.");
        }

        $db->table('asistencias_aula')->insert([
            'id_aula'       => $aula['id_aula'],
            'id_asignacion' => $cursoActivo['id_asignacion'],
            'id_estudiante' => $idEstudiante,
            'fecha'         => $fechaHoy,
            'hora_registro' => $horaActual,
            'latitud'       => ($lat !== '' && $lat !== null) ? (float) $lat : null,
            'longitud'      => ($lng !== '' && $lng !== null) ? (float) $lng : null,
            'metodo'        => 'QR_GPS',
        ]);

        return redirect()->to('/estudiante/dashboard')->with(
            'mensaje',
            "Asistencia confirmada por QR en {$cursoActivo['curso_nombre']} ({$aula['nombre']})."
        );
    }

    private function calcularDistanciaMetros(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $radioTierra = 6371000;
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);
        $a = sin($dLat / 2) * sin($dLat / 2) +
             cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
             sin($dLon / 2) * sin($dLon / 2);
        return $radioTierra * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }
}
