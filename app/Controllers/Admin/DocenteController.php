<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Libraries\ColaCorreoService;
use App\Libraries\CredencialService;
use App\Libraries\DocenteContingenciaService;
use Config\Database;

class DocenteController extends BaseController
{
    public function index()
    {
        $db = Database::connect();

        $docentes = $db->table('usuarios u')
            ->select('
                u.id_usuario, u.dni, u.codigo_usuario, u.nombres, u.apellidos, u.email, u.telefono, u.estado, u.estado_operativo, u.created_at,
                (SELECT COUNT(DISTINCT a.id_aula)
                 FROM asignaciones a
                 INNER JOIN aulas au ON au.id_aula = a.id_aula
                 INNER JOIN ciclos c ON c.id_ciclo = au.id_ciclo
                 WHERE a.id_docente = u.id_usuario AND c.activo = 1) AS secciones_activas,
                (SELECT COUNT(DISTINCT a2.id_curso)
                 FROM asignaciones a2
                 INNER JOIN aulas au2 ON au2.id_aula = a2.id_aula
                 INNER JOIN ciclos c2 ON c2.id_ciclo = au2.id_ciclo
                 WHERE a2.id_docente = u.id_usuario AND c2.activo = 1) AS cursos_activos,
                (SELECT COUNT(h.id_horario)
                 FROM horarios h
                 INNER JOIN asignaciones a3 ON a3.id_asignacion = h.id_asignacion
                 INNER JOIN aulas au3 ON au3.id_aula = a3.id_aula
                 INNER JOIN ciclos c3 ON c3.id_ciclo = au3.id_ciclo
                 WHERE a3.id_docente = u.id_usuario AND c3.activo = 1) AS bloques_activos
            ')
            ->where('u.id_rol', 2) // Rol Docente
            ->orderBy('u.apellidos', 'ASC')
            ->get()->getResultArray();

        $ciclosActivos = $db->table('ciclos')
            ->where('activo', 1)
            ->orderBy("FIELD(tipo, 'Regular', 'Reforzamiento', 'Intensivo')", '', false)
            ->orderBy('id_ciclo', 'ASC')
            ->get()->getResultArray();

        $cursosCatalogo = $db->table('cursos')
            ->select('id_curso, nombre')
            ->orderBy('nombre', 'ASC')
            ->get()->getResultArray();

        $aulasActivas = $db->table('aulas a')
            ->select('a.id_aula, a.id_ciclo, a.nombre, a.modalidad, a.turno, af.codigo AS codigo_fisico, COALESCE(g.nombre, "Sin grupo") AS grupo_nombre')
            ->join('ciclos c', 'c.id_ciclo = a.id_ciclo')
            ->join('aulas_fisicas af', 'af.id_aula_fisica = a.id_aula_fisica', 'left')
            ->join('grupos_ciclo g', 'g.id_grupo = a.id_grupo', 'left')
            ->where('c.activo', 1)
            ->orderBy('a.id_ciclo', 'ASC')
            ->orderBy('a.nombre', 'ASC')
            ->get()->getResultArray();

        $docentesActivos = array_values(array_filter(
            $docentes,
            static fn($d) => (int) ($d['estado'] ?? 0) === 1 && ($d['estado_operativo'] ?? 'activo') === 'activo'
        ));

        $contingenciaSvc = new DocenteContingenciaService();
        $historial       = $contingenciaSvc->obtenerHistorialReciente($db, 15);
        $alertasDoc      = $contingenciaSvc->obtenerDocentesConAlertaContingencia($db);

        $csvPendiente = session()->get('csv_credenciales_docentes');

        return view('admin/gestion_docentes', [
            'docentes'                => $docentes,
            'docentes_activos'        => $docentesActivos,
            'ciclos_activos'          => $ciclosActivos,
            'cursos_catalogo'         => $cursosCatalogo,
            'aulas_activas'           => $aulasActivas,
            'historial_reasignaciones' => $historial,
            'docentes_alerta'         => $alertasDoc,
            'preseleccion_reasignar'  => (int) ($this->request->getGet('reasignar') ?: 0),
            'preseleccion_ciclo'      => (int) ($this->request->getGet('ciclo') ?: 0),
            'abrir_reasignar'         => ((string) $this->request->getGet('abrir_reasignar') === '1'),
            'conflictos_reasignacion' => session()->getFlashdata('conflictos_reasignacion') ?: [],
            'credencial_unica'        => session()->getFlashdata('credencial_unica'),
            'tiene_csv_credenciales'  => is_array($csvPendiente) && count($csvPendiente) > 0,
            'total_csv_credenciales'  => (is_array($csvPendiente) ? count($csvPendiente) : 0),
        ]);
    }

    public function crearIndividual()
    {
        $reglas = [
            'dni'       => 'required|numeric|exact_length[8]',
            'nombres'   => 'required|min_length[2]|max_length[100]',
            'apellidos' => 'required|min_length[2]|max_length[100]',
            'email'     => 'permit_empty|valid_email|max_length[100]',
            'telefono'  => 'permit_empty|max_length[15]',
        ];

        if (!$this->validate($reglas)) {
            return redirect()->back()->withInput()->with('error', 'Verifica los datos ingresados (DNI debe tener 8 dígitos).');
        }

        $dni = trim((string) $this->request->getPost('dni'));
        $db  = Database::connect();

        $existe = $db->table('usuarios')->where('dni', $dni)->countAllResults();
        if ($existe > 0) {
            return redirect()->back()->withInput()->with('error', "El DNI {$dni} ya se encuentra registrado en el sistema.");
        }

        $credencialService = new CredencialService();
        $colaCorreo        = new ColaCorreoService();

        $codigoUsuario  = $credencialService->generarCodigoDocente($db);
        $claveTemporal  = $credencialService->generarClaveTemporal();
        $nombresUpper   = mb_strtoupper(trim((string) $this->request->getPost('nombres')), 'UTF-8');
        $apellidosUpper = mb_strtoupper(trim((string) $this->request->getPost('apellidos')), 'UTF-8');
        $emailInput     = trim((string) $this->request->getPost('email')) ?: null;
        $nombreCompleto = trim($nombresUpper . ' ' . $apellidosUpper);

        $db->table('usuarios')->insert([
            'dni'                   => $dni,
            'codigo_usuario'        => $codigoUsuario,
            'password_hash'         => password_hash($claveTemporal, PASSWORD_DEFAULT),
            'debe_cambiar_password' => 1,
            'nombres'               => $nombresUpper,
            'apellidos'             => $apellidosUpper,
            'email'                 => $emailInput,
            'telefono'              => trim((string) $this->request->getPost('telefono')) ?: null,
            'id_rol'                => 2, // Rol Docente
            'estado'                => 1,
        ]);

        $idCorreo = $colaCorreo->encolarBienvenidaDocente(
            $emailInput,
            $nombreCompleto,
            $codigoUsuario,
            $claveTemporal,
            $db
        );

        session()->setFlashdata('credencial_unica', [
            'titulo'          => 'Credenciales generadas (Docente nuevo)',
            'codigo_usuario'  => $codigoUsuario,
            'nombre'          => $nombreCompleto,
            'correo'          => $emailInput ?: 'Sin correo registrado',
            'clave_temporal'  => $claveTemporal,
            'correo_encolado' => ($idCorreo !== null),
        ]);

        return redirect()->to('/admin/docentes')
            ->with('mensaje', "Docente registrado con código {$codigoUsuario}. Deberá cambiar su clave temporal al ingresar.");
    }

    public function descargarPlantilla()
    {
        $nombreArchivo = 'plantilla_docentes_cepre_unac.csv';

        $lineas = [
            ['DNI', 'NOMBRES', 'APELLIDOS', 'EMAIL', 'TELEFONO'],
            ['41234567', 'RICARDO', 'MENDOZA TORRES', 'rmendoza@unac.edu.pe', '987654321'],
            ['42987654', 'ELENA SOFIA', 'VARGAS RUIZ', 'evargas@unac.edu.pe', '912345678'],
        ];

        $contenidoCsv = "\xEF\xBB\xBF";
        foreach ($lineas as $fila) {
            $contenidoCsv .= implode(';', $fila) . "\r\n";
        }

        return $this->response
            ->setHeader('Content-Type', 'text/csv; charset=UTF-8')
            ->setHeader('Content-Disposition', 'attachment; filename="' . $nombreArchivo . '"')
            ->setBody($contenidoCsv);
    }

    public function procesarCsv()
    {
        $reglas = [
            'archivo_csv' => 'uploaded[archivo_csv]|ext_in[archivo_csv,csv]|max_size[archivo_csv,2048]',
        ];

        if (!$this->validate($reglas)) {
            return redirect()->back()->with('error', 'Selecciona un archivo .CSV válido (máx. 2MB).');
        }

        $archivo = $this->request->getFile('archivo_csv');
        if (!$archivo || !$archivo->isValid()) {
            return redirect()->back()->with('error', 'Error al leer el archivo subido.');
        }

        $db                = Database::connect();
        $credencialService = new CredencialService();
        $colaCorreo        = new ColaCorreoService();

        $db->transStart();

        $handle                = fopen($archivo->getTempName(), 'r');
        $filaNumero            = 0;
        $importados            = 0;
        $omitidos              = 0;
        $credencialesGeneradas = [];

        // Formato: DNI;NOMBRES;APELLIDOS;EMAIL;TELEFONO
        while (($datos = fgetcsv($handle, 1000, ';')) !== false) {
            $filaNumero++;
            if ($filaNumero === 1) {
                continue;
            }

            $dniCrudo  = preg_replace('/^\xEF\xBB\xBF/', '', trim($datos[0] ?? ''));
            $dni       = $dniCrudo !== '' ? str_pad($dniCrudo, 8, '0', STR_PAD_LEFT) : '';
            $nombres   = trim($datos[1] ?? '');
            $apellidos = trim($datos[2] ?? '');
            $email     = trim($datos[3] ?? '');
            $telefono  = trim($datos[4] ?? '');

            if (!preg_match('/^\d{8}$/', $dni) || empty($nombres) || empty($apellidos)) {
                $omitidos++;
                continue;
            }

            $existe = $db->table('usuarios')->where('dni', $dni)->countAllResults();
            if ($existe > 0) {
                $omitidos++;
                continue;
            }

            $codigoUsuario  = $credencialService->generarCodigoDocente($db);
            $claveTemporal  = $credencialService->generarClaveTemporal();
            $nombresUpper   = mb_strtoupper($nombres, 'UTF-8');
            $apellidosUpper = mb_strtoupper($apellidos, 'UTF-8');
            $emailLimpio    = $email ?: null;
            $nombreCompleto = trim($nombresUpper . ' ' . $apellidosUpper);

            $db->table('usuarios')->insert([
                'dni'                   => $dni,
                'codigo_usuario'        => $codigoUsuario,
                'password_hash'         => password_hash($claveTemporal, PASSWORD_DEFAULT),
                'debe_cambiar_password' => 1,
                'nombres'               => $nombresUpper,
                'apellidos'             => $apellidosUpper,
                'email'                 => $emailLimpio,
                'telefono'              => $telefono ?: null,
                'id_rol'                => 2,
                'estado'                => 1,
            ]);

            $colaCorreo->encolarBienvenidaDocente($emailLimpio, $nombreCompleto, $codigoUsuario, $claveTemporal, $db);

            $credencialesGeneradas[] = [
                'codigo_usuario' => $codigoUsuario,
                'nombre'         => $nombreCompleto,
                'correo'         => $emailLimpio ?? '',
                'clave_temporal' => $claveTemporal,
            ];
            $importados++;
        }

        fclose($handle);
        $db->transComplete();

        if ($db->transStatus() === false) {
            return redirect()->back()->with('error', 'Error en base de datos durante la carga masiva.');
        }

        if (!empty($credencialesGeneradas)) {
            session()->set('csv_credenciales_docentes', $credencialesGeneradas);
            if (count($credencialesGeneradas) === 1) {
                $c = $credencialesGeneradas[0];
                session()->setFlashdata('credencial_unica', [
                    'titulo'          => 'Credencial generada (Docente CSV)',
                    'codigo_usuario'  => $c['codigo_usuario'],
                    'nombre'          => $c['nombre'],
                    'correo'          => $c['correo'] !== '' ? $c['correo'] : 'Sin correo registrado',
                    'clave_temporal'  => $c['clave_temporal'],
                    'correo_encolado' => $c['correo'] !== '',
                ]);
            }
        }

        return redirect()->to('/admin/docentes')->with(
            'mensaje',
            "Carga masiva finalizada: {$importados} docentes registrados ({$omitidos} filas omitidas o duplicadas)."
        );
    }

    public function descargarCredenciales()
    {
        $lista = session()->get('csv_credenciales_docentes');
        session()->remove('csv_credenciales_docentes');

        if (!is_array($lista) || empty($lista)) {
            return redirect()->to('/admin/docentes')
                ->with('error', 'No hay credenciales de docentes pendientes de descarga.');
        }

        $csv = "\xEF\xBB\xBFcodigo_usuario;nombre;correo;clave_temporal\r\n";
        foreach ($lista as $fila) {
            $csv .= implode(';', [
                str_replace(';', '', (string) ($fila['codigo_usuario'] ?? '')),
                str_replace(';', '', (string) ($fila['nombre'] ?? '')),
                str_replace(';', '', (string) ($fila['correo'] ?? '')),
                str_replace(';', '', (string) ($fila['clave_temporal'] ?? '')),
            ]) . "\r\n";
        }

        $nombreArchivo = 'credenciales_docentes_' . date('Ymd_His') . '.csv';

        return $this->response
            ->setHeader('Content-Type', 'text/csv; charset=UTF-8')
            ->setHeader('Content-Disposition', 'attachment; filename="' . $nombreArchivo . '"')
            ->setHeader('Cache-Control', 'no-store, no-cache, must-revalidate')
            ->setBody($csv);
    }

    public function restablecerClave(int $idUsuario)
    {
        $db      = Database::connect();
        $usuario = $db->table('usuarios')->where(['id_usuario' => $idUsuario, 'id_rol' => 2])->get()->getRowArray();

        if (!$usuario) {
            return redirect()->to('/admin/docentes')->with('error', 'Docente no encontrado.');
        }

        $credencialService = new CredencialService();
        $colaCorreo        = new ColaCorreoService();
        $claveTemporal     = $credencialService->generarClaveTemporal();
        $nombreCompleto    = trim((string) $usuario['nombres'] . ' ' . (string) $usuario['apellidos']);
        $codigoUsuario     = (string) ($usuario['codigo_usuario'] ?? '');

        $db->table('usuarios')->where('id_usuario', $idUsuario)->update([
            'password_hash'         => password_hash($claveTemporal, PASSWORD_DEFAULT),
            'debe_cambiar_password' => 1,
            'session_token'         => null,
        ]);

        $idCorreo = $colaCorreo->encolarClaveRestablecida(
            $usuario['email'] ? (string) $usuario['email'] : null,
            $nombreCompleto,
            $codigoUsuario,
            $claveTemporal,
            $db
        );

        session()->setFlashdata('credencial_unica', [
            'titulo'          => 'Clave temporal restablecida (Docente)',
            'codigo_usuario'  => $codigoUsuario,
            'nombre'          => $nombreCompleto,
            'correo'          => !empty($usuario['email']) ? (string) $usuario['email'] : 'Sin correo registrado',
            'clave_temporal'  => $claveTemporal,
            'correo_encolado' => ($idCorreo !== null),
        ]);

        return redirect()->to('/admin/docentes')
            ->with('mensaje', "Se generó una nueva clave temporal para {$codigoUsuario}. Deberá cambiarla al ingresar.");
    }

    public function cambiarEstado(int $idUsuario)
    {
        $db      = Database::connect();
        $usuario = $db->table('usuarios')->where(['id_usuario' => $idUsuario, 'id_rol' => 2])->get()->getRowArray();

        if (!$usuario) {
            return redirect()->to('/admin/docentes')->with('error', 'Docente no encontrado.');
        }

        $nuevoEstado = ((int) $usuario['estado'] === 1) ? 0 : 1;
        $datosUpdate = [
            'estado'           => $nuevoEstado,
            'estado_operativo' => $nuevoEstado === 1 ? 'activo' : 'inactivo',
        ];
        if ($nuevoEstado === 0) {
            $datosUpdate['session_token'] = null;
        }

        $db->table('usuarios')->where('id_usuario', $idUsuario)->update($datosUpdate);

        $msg = $nuevoEstado === 1 ? 'Docente activado.' : 'Docente marcado como inactivo.';
        return redirect()->to('/admin/docentes')->with('mensaje', $msg);
    }

    public function cambiarEstadoOperativo(int $idUsuario)
    {
        $nuevoOp = (string) $this->request->getPost('estado_operativo');
        if (!in_array($nuevoOp, ['activo', 'licencia', 'inactivo'], true)) {
            return redirect()->to('/admin/docentes')->with('error', 'Estado operativo no válido.');
        }

        $db      = Database::connect();
        $usuario = $db->table('usuarios')->where(['id_usuario' => $idUsuario, 'id_rol' => 2])->get()->getRowArray();
        if (!$usuario) {
            return redirect()->to('/admin/docentes')->with('error', 'Docente no encontrado.');
        }

        $update = [
            'estado_operativo' => $nuevoOp,
            'estado'           => ($nuevoOp === 'inactivo') ? 0 : 1,
        ];
        if ($nuevoOp === 'inactivo') {
            $update['session_token'] = null;
        }

        $db->table('usuarios')->where('id_usuario', $idUsuario)->update($update);

        $etiqueta = match ($nuevoOp) {
            'licencia' => 'En licencia',
            'inactivo' => 'Inactivo',
            default    => 'Activo',
        };

        $bloquesPend = 0;
        if ($nuevoOp !== 'activo') {
            $bloquesPend = (int) $db->table('asignaciones a')
                ->join('aulas au', 'au.id_aula = a.id_aula')
                ->join('ciclos ci', 'ci.id_ciclo = au.id_ciclo')
                ->where(['a.id_docente' => $idUsuario, 'ci.activo' => 1])
                ->countAllResults();
        }

        $extra = $bloquesPend > 0
            ? " Aún tiene {$bloquesPend} asignación(es) en ciclos activos: usa \"Reasignar / Suplencia\" para cubrir sus bloques."
            : '';

        return redirect()->to('/admin/docentes')
            ->with('mensaje', "Estado operativo de {$usuario['apellidos']}, {$usuario['nombres']} actualizado a {$etiqueta}.{$extra}");
    }

    public function validarReasignacion()
    {
        $db               = Database::connect();
        $idCiclo          = (int) $this->request->getGet('id_ciclo');
        $idDocenteOrigen  = (int) $this->request->getGet('id_docente_origen');
        $idDocenteDestino = (int) $this->request->getGet('id_docente_destino');
        $idCurso          = (int) $this->request->getGet('id_curso') ?: null;
        $idAula           = (int) $this->request->getGet('id_aula') ?: null;

        $svc  = new DocenteContingenciaService();
        $resp = $svc->previsualizarReasignacion($db, $idCiclo, $idDocenteOrigen, $idDocenteDestino, $idCurso, $idAula);

        return $this->response->setJSON([
            'ok'                 => !empty($resp['ok']),
            'error'              => $resp['error'] ?? null,
            'total_asignaciones' => (int) ($resp['total_asignaciones'] ?? 0),
            'total_bloques'      => (int) ($resp['total_bloques'] ?? 0),
            'asignaciones'       => $resp['asignaciones'] ?? [],
            'conflictos'         => $resp['conflictos'] ?? [],
        ]);
    }

    public function reasignar()
    {
        $db          = Database::connect();
        $idAdmin     = (int) session()->get('id_usuario');
        $redirectTo  = trim((string) $this->request->getPost('redirect_to'));
        $destinoUrl  = '/admin/docentes';
        if ($redirectTo !== '' && preg_match('#^admin/(docentes|aulas)(\?[A-Za-z0-9_=&%-]*)?$#', $redirectTo)) {
            $destinoUrl = '/' . $redirectTo;
        }

        $params = [
            'id_ciclo'           => (int) $this->request->getPost('id_ciclo'),
            'id_docente_origen'  => (int) $this->request->getPost('id_docente_origen'),
            'id_docente_destino' => (int) $this->request->getPost('id_docente_destino'),
            'id_curso'           => (int) $this->request->getPost('id_curso') ?: null,
            'id_aula'            => (int) $this->request->getPost('id_aula') ?: null,
            'tipo'               => (string) $this->request->getPost('tipo'),
            'motivo'             => (string) $this->request->getPost('motivo'),
            'fecha_inicio'       => (string) $this->request->getPost('fecha_inicio'),
            'fecha_fin'          => (string) $this->request->getPost('fecha_fin'),
            'estado_saliente'    => (string) $this->request->getPost('estado_saliente'),
        ];

        $svc = new DocenteContingenciaService();
        $res = $svc->ejecutarReasignacion($db, $params, $idAdmin);

        if (empty($res['ok'])) {
            $conflictos = $res['conflictos'] ?? [];
            $detalle    = (string) ($res['error'] ?? 'No se pudo realizar la reasignación.');
            if (!empty($conflictos)) {
                $primeros = array_slice(array_column($conflictos, 'texto'), 0, 3);
                $detalle .= ' Conflicto(s): ' . implode(' | ', $primeros);
                if (count($conflictos) > 3) {
                    $detalle .= ' (+' . (count($conflictos) - 3) . ' más)';
                }
            }

            return redirect()->to($destinoUrl)
                ->withInput()
                ->with('error', $detalle)
                ->with('conflictos_reasignacion', $conflictos);
        }

        $tipoLabel = $res['tipo'] === 'suplencia' ? 'Suplencia' : 'Reasignación';
        $nomOrig   = trim((string) ($res['origen']['apellidos'] ?? '') . ', ' . (string) ($res['origen']['nombres'] ?? ''));
        $nomDest   = trim((string) ($res['destino']['apellidos'] ?? '') . ', ' . (string) ($res['destino']['nombres'] ?? ''));

        return redirect()->to($destinoUrl)->with(
            'mensaje',
            "{$tipoLabel} registrada: {$res['total_asignaciones']} asignación(es) y {$res['total_bloques']} bloque(s) horario(s) transferidos de {$nomOrig} a {$nomDest} sin alterar asistencias ni materiales previos."
        );
    }
}
