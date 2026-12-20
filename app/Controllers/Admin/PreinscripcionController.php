<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Libraries\AsignacionSeccionService;
use App\Libraries\ColaCorreoService;
use App\Libraries\CredencialService;
use CodeIgniter\Database\BaseConnection;
use Config\Database;

class PreinscripcionController extends BaseController
{
    private const MIMES_SEGUROS = [
        'image/jpeg',
        'image/png',
        'image/webp',
        'application/pdf',
    ];

    public function index()
    {
        $db = Database::connect();

        $filtroCiclo  = (int) ($this->request->getGet('ciclo') ?? 0);
        $filtroEstado = trim((string) ($this->request->getGet('estado') ?? ''));
        $filtroQ      = trim((string) ($this->request->getGet('q') ?? ''));

        if (!in_array($filtroEstado, ['', 'por_pagar', 'pendiente', 'observada', 'aprobada', 'rechazada'], true)) {
            $filtroEstado = '';
        }

        // KPIs globales (incluyendo Por pagar)
        $kpis = [
            'por_pagar' => 0,
            'pendiente' => 0,
            'observada' => 0,
            'aprobada'  => 0,
            'rechazada' => 0,
        ];
        $kpiBuilder = $db->table('preinscripciones')
            ->select('estado, COUNT(*) AS total')
            ->groupBy('estado');
        if ($filtroCiclo > 0) {
            $kpiBuilder->where('id_ciclo', $filtroCiclo);
        }
        foreach ($kpiBuilder->get()->getResultArray() as $rowKpi) {
            $e = (string) $rowKpi['estado'];
            if (array_key_exists($e, $kpis)) {
                $kpis[$e] = (int) $rowKpi['total'];
            }
        }

        $ciclos = $db->table('ciclos')
            ->orderBy('activo', 'DESC')
            ->orderBy('id_ciclo', 'DESC')
            ->get()->getResultArray();

        $solicitudes = $this->consultarSolicitudes($db, $filtroCiclo, $filtroEstado, $filtroQ);
        $cuotasMapa  = $this->cargarCuotasPorPreinscripciones($solicitudes, $db);

        foreach ($solicitudes as &$sol) {
            $idPre        = (int) $sol['id_preinscripcion'];
            $esRecurrente = !empty($sol['usr_id']);
            $sol['es_recurrente']     = $esRecurrente;
            $sol['diff_nombres']      = $esRecurrente && (mb_strtoupper(trim((string) $sol['usr_nombres']), 'UTF-8') !== mb_strtoupper(trim((string) $sol['nombres']), 'UTF-8'));
            $sol['diff_apellidos']    = $esRecurrente && (mb_strtoupper(trim((string) $sol['usr_apellidos']), 'UTF-8') !== mb_strtoupper(trim((string) $sol['apellidos']), 'UTF-8'));
            $sol['diff_correo']       = $esRecurrente && (strtolower(trim((string) ($sol['usr_email'] ?? ''))) !== strtolower(trim((string) $sol['correo'])));
            $sol['tiene_diferencias'] = $sol['diff_nombres'] || $sol['diff_apellidos'] || $sol['diff_correo'];
            $sol['cuotas']            = $cuotasMapa[$idPre] ?? [];
            $sol['cuota_1']           = $this->buscarCuota($sol['cuotas'], 1);
            $sol['cuota_2']           = $this->buscarCuota($sol['cuotas'], 2);
        }
        unset($sol);

        $csvPendiente = session()->get('csv_credenciales_preinscripciones');

        return view('admin/preinscripciones', [
            'kpis'                   => $kpis,
            'ciclos'                 => $ciclos,
            'solicitudes'            => $solicitudes,
            'filtro_ciclo'           => $filtroCiclo,
            'filtro_estado'          => $filtroEstado,
            'filtro_q'               => $filtroQ,
            'credencial_unica'       => session()->getFlashdata('credencial_unica'),
            'errores_lote'           => session()->getFlashdata('errores_lote') ?? [],
            'tiene_csv_credenciales' => is_array($csvPendiente) && count($csvPendiente) > 0,
            'total_csv_credenciales' => is_array($csvPendiente) ? count($csvPendiente) : 0,
        ]);
    }

    /**
     * Compatibilidad con ruta existente admin/preinscripciones/voucher/(:num).
     */
    public function verVoucher(int $idPreinscripcion)
    {
        return $this->verArchivo($idPreinscripcion, 'voucher');
    }

    /**
     * Endpoint protegido SOLO para role:admin para servir voucher, voucher2, foto y conadis
     * validando realpath dentro de writable/uploads/ y enviando X-Content-Type-Options: nosniff.
     */
    public function verArchivo(int $idPreinscripcion, string $tipo)
    {
        $tipo = strtolower(trim($tipo));
        if (!in_array($tipo, ['voucher', 'voucher2', 'foto', 'conadis'], true)) {
            return $this->response->setStatusCode(404)->setBody('Tipo de archivo no válido.');
        }

        $db  = Database::connect();
        $row = $db->table('preinscripciones')
            ->select('id_preinscripcion, codigo_seguimiento, voucher_ruta, voucher_nombre_original, voucher_mime, foto_ruta, foto_mime, conadis_ruta, conadis_mime')
            ->where('id_preinscripcion', $idPreinscripcion)
            ->get()->getRowArray();

        if (!$row) {
            return $this->response->setStatusCode(404)->setBody('Solicitud no encontrada.');
        }

        $rutaBd   = null;
        $mimeBd   = '';
        $nomOrig  = (string) $row['codigo_seguimiento'] . '_' . $tipo;

        if ($tipo === 'voucher' || $tipo === 'voucher2') {
            $numCuota = ($tipo === 'voucher2') ? 2 : 1;
            $cuotaRow = $db->table('preinscripcion_pagos')
                ->select('voucher_ruta, voucher_nombre_original, voucher_mime')
                ->where(['id_preinscripcion' => $idPreinscripcion, 'numero_cuota' => $numCuota])
                ->get()->getRowArray();

            if ($cuotaRow && !empty($cuotaRow['voucher_ruta'])) {
                $rutaBd  = (string) $cuotaRow['voucher_ruta'];
                $mimeBd  = (string) ($cuotaRow['voucher_mime'] ?? '');
                $nomOrig = (string) ($cuotaRow['voucher_nombre_original'] ?: $nomOrig);
            } elseif ($numCuota === 1 && !empty($row['voucher_ruta'])) {
                $rutaBd  = (string) $row['voucher_ruta'];
                $mimeBd  = (string) ($row['voucher_mime'] ?? '');
                $nomOrig = (string) ($row['voucher_nombre_original'] ?: $nomOrig);
            }
        } elseif ($tipo === 'foto') {
            $rutaBd = !empty($row['foto_ruta']) ? (string) $row['foto_ruta'] : null;
            $mimeBd = (string) ($row['foto_mime'] ?? '');
        } elseif ($tipo === 'conadis') {
            $rutaBd = !empty($row['conadis_ruta']) ? (string) $row['conadis_ruta'] : null;
            $mimeBd = (string) ($row['conadis_mime'] ?? '');
        }

        if ($rutaBd === null || trim($rutaBd) === '') {
            return $this->response->setStatusCode(404)->setBody('Archivo no disponible.');
        }

        $baseUploads = realpath(WRITEPATH . 'uploads');
        $rutaRel     = ltrim(str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $rutaBd), DIRECTORY_SEPARATOR);
        $rutaAbs     = realpath(WRITEPATH . $rutaRel);

        if (
            $baseUploads === false
            || $rutaAbs === false
            || !str_starts_with($rutaAbs, $baseUploads . DIRECTORY_SEPARATOR)
            || !is_file($rutaAbs)
            || !is_readable($rutaAbs)
        ) {
            return $this->response->setStatusCode(404)->setBody('Archivo privado no encontrado en disco.');
        }

        // Verificar MIME real en disco (evitar XSS / HTML / SVG)
        $mimeReal = '';
        $finfo    = finfo_open(FILEINFO_MIME_TYPE);
        if ($finfo !== false) {
            $mimeReal = (string) finfo_file($finfo, $rutaAbs);
            finfo_close($finfo);
        }
        if (!in_array($mimeReal, self::MIMES_SEGUROS, true)) {
            $mimeReal = in_array($mimeBd, self::MIMES_SEGUROS, true) ? $mimeBd : 'application/octet-stream';
        }

        $nombreSeguro = preg_replace('/[^A-Za-z0-9._-]/', '_', $nomOrig);
        $disposicion  = $this->request->getGet('descargar') ? 'attachment' : 'inline';

        return $this->response
            ->setHeader('Content-Type', $mimeReal)
            ->setHeader('Content-Disposition', $disposicion . '; filename="' . $nombreSeguro . '"')
            ->setHeader('X-Content-Type-Options', 'nosniff')
            ->setHeader('Cache-Control', 'private, no-store, max-age=0')
            ->setBody((string) file_get_contents($rutaAbs));
    }

    /**
     * Exporta CSV UTF-8 con BOM respetando filtros activos (ficha ampliada y cuotas 1/2, sin claves).
     */
    public function exportarCsv()
    {
        $db           = Database::connect();
        $filtroCiclo  = (int) ($this->request->getGet('ciclo') ?? 0);
        $filtroEstado = trim((string) ($this->request->getGet('estado') ?? ''));
        $filtroQ      = trim((string) ($this->request->getGet('q') ?? ''));

        if (!in_array($filtroEstado, ['', 'por_pagar', 'pendiente', 'observada', 'aprobada', 'rechazada'], true)) {
            $filtroEstado = '';
        }

        $filas      = $this->consultarSolicitudes($db, $filtroCiclo, $filtroEstado, $filtroQ);
        $cuotasMapa = $this->cargarCuotasPorPreinscripciones($filas, $db);

        $limpiar = static fn($v): string => str_replace(["\r", "\n", ';'], [' ', ' ', ','], trim((string) ($v ?? '')));

        $csv = "\xEF\xBB\xBF" . implode(';', [
            'CODIGO_SEGUIMIENTO',
            'FECHA_ENVIO',
            'ESTADO',
            'CICLO',
            'GRUPO',
            'SEDE',
            'MODALIDAD',
            'TURNO',
            'HORARIO',
            'CARRERA_1RA_OPCION',
            'CARRERA_2DA_OPCION',
            'TIPO_DOCUMENTO',
            'DOCUMENTO',
            'TIPO_POSTULANTE',
            'CODIGO_USUARIO',
            'APELLIDO_PATERNO',
            'APELLIDO_MATERNO',
            'NOMBRES',
            'SEXO',
            'FECHA_NACIMIENTO',
            'NACIONALIDAD',
            'CORREO',
            'TELEFONO',
            'IE_PROCEDENCIA',
            'IE_TIPO',
            'ANIO_EGRESO',
            'APODERADO',
            'DISCAPACIDAD_CONADIS',
            'CUOTA_1_MONTO',
            'CUOTA_1_ESTADO',
            'CUOTA_1_OPERACION',
            'CUOTA_2_MONTO',
            'CUOTA_2_ESTADO',
            'CUOTA_2_OPERACION',
            'OBSERVACION_ADMIN',
        ]) . "\r\n";

        foreach ($filas as $f) {
            $idPre     = (int) $f['id_preinscripcion'];
            $cuotas    = $cuotasMapa[$idPre] ?? [];
            $c1        = $this->buscarCuota($cuotas, 1);
            $c2        = $this->buscarCuota($cuotas, 2);
            $codigoUsr = (string) ($f['usr_vinculado_codigo'] ?: ($f['usr_codigo'] ?? ''));

            $apPat = (string) ($f['apellido_paterno'] ?? '');
            $apMat = (string) ($f['apellido_materno'] ?? '');
            if ($apPat === '' && $apMat === '' && !empty($f['apellidos'])) {
                $partes = preg_split('/\s+/', trim((string) $f['apellidos']), 2);
                $apPat  = $partes[0] ?? '';
                $apMat  = $partes[1] ?? '';
            }

            $apoderadoTxt = trim(
                trim((string) ($f['apoderado_apellidos'] ?? '') . ' ' . (string) ($f['apoderado_nombres'] ?? ''))
                . (!empty($f['apoderado_dni']) ? ' (' . $f['apoderado_dni'] . ')' : '')
                . (!empty($f['apoderado_telefono']) ? ' Tel:' . $f['apoderado_telefono'] : '')
            );

            $discTxt = !empty($f['tiene_discapacidad'])
                ? trim((string) ($f['tipo_discapacidad'] ?: 'Sí') . (!empty($f['numero_conadis']) ? ' / CONADIS ' . $f['numero_conadis'] : ''))
                : 'No';

            $horarioTxt = (string) ($f['oferta_horario'] ?: (($f['turno'] === 'Tarde') ? '15:00 a 20:00' : '08:00 a 14:20'));

            $csv .= implode(';', [
                $limpiar($f['codigo_seguimiento']),
                $limpiar($f['creado_en']),
                $limpiar(strtoupper((string) $f['estado'])),
                $limpiar($f['ciclo_nombre']),
                $limpiar($f['grupo_nombre'] ?: 'Automático'),
                $limpiar($f['sede_nombre']),
                $limpiar($f['modalidad']),
                $limpiar($f['turno']),
                $limpiar($horarioTxt),
                $limpiar($f['carrera_1_nombre']),
                $limpiar($f['carrera_2_nombre'] ?? ''),
                $limpiar($f['tipo_documento'] ?: 'DNI'),
                $limpiar($f['dni']),
                !empty($f['usr_id']) ? 'Recurrente' : 'Nuevo',
                $limpiar($codigoUsr),
                $limpiar($apPat),
                $limpiar($apMat),
                $limpiar($f['nombres']),
                $limpiar($f['sexo'] ?? ''),
                $limpiar($f['fecha_nacimiento'] ?? ''),
                $limpiar($f['nacionalidad'] ?: 'Peruana'),
                $limpiar($f['correo']),
                $limpiar($f['telefono'] ?? ''),
                $limpiar($f['ie_procedencia'] ?? ''),
                $limpiar($f['ie_tipo'] ?? ''),
                $limpiar($f['anio_egreso'] ?? ''),
                $limpiar($apoderadoTxt),
                $limpiar($discTxt),
                $c1 ? number_format((float) $c1['monto'], 2, '.', '') : ($f['monto_pagado'] !== null ? number_format((float) $f['monto_pagado'], 2, '.', '') : ''),
                $c1 ? $limpiar(strtoupper((string) $c1['estado'])) : '',
                $c1 ? $limpiar($c1['numero_operacion'] ?? '') : $limpiar($f['numero_operacion'] ?? ''),
                $c2 ? number_format((float) $c2['monto'], 2, '.', '') : '0.00',
                $c2 ? $limpiar(strtoupper((string) $c2['estado'])) : 'PAGO_UNICO',
                $c2 ? $limpiar($c2['numero_operacion'] ?? '') : '',
                $limpiar($f['observacion_admin'] ?? ''),
            ]) . "\r\n";
        }

        $nombreArchivo = 'preinscripciones_cepre_unac_' . date('Ymd_His') . '.csv';

        return $this->response
            ->setHeader('Content-Type', 'text/csv; charset=UTF-8')
            ->setHeader('Content-Disposition', 'attachment; filename="' . $nombreArchivo . '"')
            ->setHeader('Cache-Control', 'no-store, no-cache, must-revalidate')
            ->setBody($csv);
    }

    /**
     * Aprobación individual (CSRF). Si está en por_pagar sin voucher, exige confirmar_pago_manual=1.
     */
    public function aprobar(int $idPreinscripcion)
    {
        $db                  = Database::connect();
        $idAdmin             = (int) session()->get('id_usuario');
        $confirmarPagoManual = (bool) $this->request->getPost('confirmar_pago_manual');
        $res                 = $this->aprobarUnaSolicitud($idPreinscripcion, $idAdmin, $db, $confirmarPagoManual);

        if (!$res['ok']) {
            return redirect()->to('/admin/preinscripciones')->with('error', $res['error']);
        }

        if (!empty($res['es_nuevo']) && !empty($res['credencial'])) {
            $cred = $res['credencial'];
            session()->setFlashdata('credencial_unica', [
                'titulo'          => 'Preinscripción aprobada · Credenciales generadas',
                'codigo_usuario'  => $cred['codigo_usuario'],
                'nombre'          => $cred['nombre'],
                'correo'          => $cred['correo'] ?: 'Sin correo registrado',
                'clave_temporal'  => $cred['clave_temporal'],
                'correo_encolado' => (bool) ($res['correo_encolado'] ?? false),
            ]);
            session()->set('csv_credenciales_preinscripciones', [$cred]);
        }

        $detalleCuenta = !empty($res['es_nuevo'])
            ? "Cuenta nueva creada ({$res['codigo_usuario']})."
            : "Cuenta recurrente vinculada ({$res['codigo_usuario']}, conserva su contraseña actual).";

        return redirect()->to('/admin/preinscripciones')
            ->with('mensaje', "Solicitud {$res['codigo_seguimiento']} aprobada, 1.ª cuota marcada como pagada y matriculada en '{$res['seccion']}'. {$detalleCuenta}");
    }

    /**
     * Aprobación en lote mediante checkboxes (transacción independiente por solicitud).
     */
    public function aprobarLote()
    {
        $idsRaw = $this->request->getPost('ids');
        if (!is_array($idsRaw) || empty($idsRaw)) {
            return redirect()->to('/admin/preinscripciones')->with('error', 'Selecciona al menos una solicitud pendiente para aprobar en lote.');
        }

        $ids = array_values(array_unique(array_filter(array_map('intval', $idsRaw), static fn($v) => $v > 0)));
        if (empty($ids)) {
            return redirect()->to('/admin/preinscripciones')->with('error', 'No se recibieron identificadores válidos.');
        }

        $db                   = Database::connect();
        $idAdmin              = (int) session()->get('id_usuario');
        $confirmarPagoManual  = (bool) $this->request->getPost('confirmar_pago_manual');
        $aprobadas            = 0;
        $recurrentes          = 0;
        $credencialesNuevas   = [];
        $erroresParciales     = [];

        foreach ($ids as $idPre) {
            $res = $this->aprobarUnaSolicitud($idPre, $idAdmin, $db, $confirmarPagoManual);
            if ($res['ok']) {
                $aprobadas++;
                if (!empty($res['es_nuevo']) && !empty($res['credencial'])) {
                    $credencialesNuevas[] = $res['credencial'];
                } else {
                    $recurrentes++;
                }
            } else {
                $erroresParciales[] = "#{$idPre}: {$res['error']}";
            }
        }

        if (!empty($credencialesNuevas)) {
            session()->set('csv_credenciales_preinscripciones', $credencialesNuevas);
            if (count($credencialesNuevas) === 1) {
                $c = $credencialesNuevas[0];
                session()->setFlashdata('credencial_unica', [
                    'titulo'          => 'Credencial generada en aprobación por lote',
                    'codigo_usuario'  => $c['codigo_usuario'],
                    'nombre'          => $c['nombre'],
                    'correo'          => $c['correo'] ?: 'Sin correo registrado',
                    'clave_temporal'  => $c['clave_temporal'],
                    'correo_encolado' => $c['correo'] !== '',
                ]);
            }
        }

        if (!empty($erroresParciales)) {
            session()->setFlashdata('errores_lote', $erroresParciales);
        }

        if ($aprobadas === 0) {
            return redirect()->to('/admin/preinscripciones')
                ->with('error', 'No se pudo aprobar ninguna solicitud del lote seleccionado.');
        }

        $partes = ["{$aprobadas} solicitud(es) aprobada(s) y matriculada(s)"];
        if (!empty($credencialesNuevas)) {
            $partes[] = count($credencialesNuevas) . ' cuenta(s) nueva(s) con CSV de claves listo';
        }
        if ($recurrentes > 0) {
            $partes[] = "{$recurrentes} alumno(s) recurrente(s) vinculado(s)";
        }
        if (!empty($erroresParciales)) {
            $partes[] = count($erroresParciales) . ' con error parcial';
        }

        return redirect()->to('/admin/preinscripciones')->with('mensaje', implode(' · ', $partes) . '.');
    }

    /**
     * Valida (aprueba u observa/rechaza) la 2.ª cuota cuando esté en_revision.
     */
    public function validarCuota(int $idPago)
    {
        $db      = Database::connect();
        $idAdmin = (int) session()->get('id_usuario');
        $accion  = strtolower(trim((string) ($this->request->getPost('accion') ?? 'pagado')));
        $motivo  = trim((string) ($this->request->getPost('observacion') ?? ''));

        $pago = $db->table('preinscripcion_pagos pp')
            ->select('pp.*, p.codigo_seguimiento')
            ->join('preinscripciones p', 'p.id_preinscripcion = pp.id_preinscripcion')
            ->where('pp.id_pago', $idPago)
            ->get()->getRowArray();

        if (!$pago) {
            return redirect()->to('/admin/preinscripciones')->with('error', 'Registro de cuota no encontrado.');
        }

        if ((string) $pago['estado'] !== 'en_revision') {
            return redirect()->to('/admin/preinscripciones')
                ->with('error', 'Esta cuota no se encuentra en estado "En revisión".');
        }

        $ahora = date('Y-m-d H:i:s');
        if ($accion === 'pagado') {
            $db->table('preinscripcion_pagos')->where('id_pago', $idPago)->update([
                'estado'       => 'pagado',
                'observacion'  => null,
                'validado_por' => $idAdmin,
                'validado_en'  => $ahora,
            ]);
            return redirect()->to('/admin/preinscripciones')
                ->with('mensaje', "Cuota #{$pago['numero_cuota']} de {$pago['codigo_seguimiento']} validada como Pagada.");
        }

        if (in_array($accion, ['observado', 'rechazado'], true)) {
            if (mb_strlen($motivo, 'UTF-8') < 4) {
                return redirect()->to('/admin/preinscripciones')->with('error', 'Indica un motivo breve para observar o rechazar la cuota.');
            }
            $db->table('preinscripcion_pagos')->where('id_pago', $idPago)->update([
                'estado'       => $accion,
                'observacion'  => $motivo,
                'validado_por' => $idAdmin,
                'validado_en'  => $ahora,
            ]);
            return redirect()->to('/admin/preinscripciones')
                ->with('mensaje', "Cuota #{$pago['numero_cuota']} de {$pago['codigo_seguimiento']} marcada como {$accion}.");
        }

        return redirect()->to('/admin/preinscripciones')->with('error', 'Acción no válida sobre la cuota.');
    }

    /**
     * Descarga única en CSV (codigo_usuario;nombre;correo;clave_temporal) de las credenciales nuevas generadas al aprobar.
     */
    public function descargarCredenciales()
    {
        $lista = session()->get('csv_credenciales_preinscripciones');
        session()->remove('csv_credenciales_preinscripciones');

        if (!is_array($lista) || empty($lista)) {
            return redirect()->to('/admin/preinscripciones')
                ->with('error', 'No hay credenciales pendientes de descarga (el CSV solo se puede descargar una vez).');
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

        $nombreArchivo = 'credenciales_preinscripciones_' . date('Ymd_His') . '.csv';

        return $this->response
            ->setHeader('Content-Type', 'text/csv; charset=UTF-8')
            ->setHeader('Content-Disposition', 'attachment; filename="' . $nombreArchivo . '"')
            ->setHeader('Cache-Control', 'no-store, no-cache, must-revalidate')
            ->setBody($csv);
    }

    /**
     * Marca una solicitud como observada con motivo obligatorio, actualiza cuota 1 y encola aviso breve.
     */
    public function observar(int $idPreinscripcion)
    {
        $motivo = trim((string) $this->request->getPost('observacion_admin'));
        if (mb_strlen($motivo, 'UTF-8') < 5) {
            return redirect()->to('/admin/preinscripciones')
                ->with('error', 'Debes indicar un motivo de observación (mínimo 5 caracteres).');
        }

        $db  = Database::connect();
        $sol = $db->table('preinscripciones p')
            ->select('p.*, c.nombre AS ciclo_nombre')
            ->join('ciclos c', 'c.id_ciclo = p.id_ciclo')
            ->where('p.id_preinscripcion', $idPreinscripcion)
            ->get()->getRowArray();

        if (!$sol) {
            return redirect()->to('/admin/preinscripciones')->with('error', 'Preinscripción no encontrada.');
        }

        if (!in_array((string) $sol['estado'], ['por_pagar', 'pendiente', 'observada'], true)) {
            return redirect()->to('/admin/preinscripciones')
                ->with('error', 'Solo se pueden observar solicitudes activas no aprobadas ni rechazadas.');
        }

        $idAdmin = (int) session()->get('id_usuario');
        $ahora   = date('Y-m-d H:i:s');

        $db->transBegin();
        try {
            $db->table('preinscripciones')->where('id_preinscripcion', $idPreinscripcion)->update([
                'estado'            => 'observada',
                'observacion_admin' => $motivo,
                'revisado_por'      => $idAdmin,
                'revisado_en'       => $ahora,
            ]);

            $db->table('preinscripcion_pagos')
                ->where(['id_preinscripcion' => $idPreinscripcion, 'numero_cuota' => 1])
                ->whereIn('estado', ['por_pagar', 'en_revision', 'observado'])
                ->update([
                    'estado'       => 'observado',
                    'observacion'  => $motivo,
                    'validado_por' => $idAdmin,
                    'validado_en'  => $ahora,
                ]);

            $cola = new ColaCorreoService();
            $cola->encolarPreinscripcionObservada(
                (string) $sol['correo'],
                trim((string) $sol['nombres'] . ' ' . (string) $sol['apellidos']),
                (string) $sol['codigo_seguimiento'],
                (string) $sol['ciclo_nombre'],
                $motivo,
                $db
            );

            $db->transCommit();
        } catch (\Throwable $e) {
            if ($db->transDepth > 0) {
                $db->transRollback();
            }
            return redirect()->to('/admin/preinscripciones')->with('error', 'No se pudo observar la solicitud.');
        }

        return redirect()->to('/admin/preinscripciones')
            ->with('mensaje', "Solicitud {$sol['codigo_seguimiento']} marcada como Observada y aviso encolado.");
    }

    /**
     * Rechaza una solicitud con motivo obligatorio, actualiza cuota en revisión y libera numero_operacion normalizado.
     */
    public function rechazar(int $idPreinscripcion)
    {
        $motivo = trim((string) $this->request->getPost('observacion_admin'));
        if (mb_strlen($motivo, 'UTF-8') < 5) {
            return redirect()->to('/admin/preinscripciones')
                ->with('error', 'Debes indicar el motivo del rechazo (mínimo 5 caracteres).');
        }

        $db  = Database::connect();
        $sol = $db->table('preinscripciones p')
            ->select('p.*, c.nombre AS ciclo_nombre')
            ->join('ciclos c', 'c.id_ciclo = p.id_ciclo')
            ->where('p.id_preinscripcion', $idPreinscripcion)
            ->get()->getRowArray();

        if (!$sol) {
            return redirect()->to('/admin/preinscripciones')->with('error', 'Preinscripción no encontrada.');
        }

        if (!in_array((string) $sol['estado'], ['por_pagar', 'pendiente', 'observada'], true)) {
            return redirect()->to('/admin/preinscripciones')
                ->with('error', 'Solo se pueden rechazar solicitudes en estado por pagar, pendiente u observada.');
        }

        $idAdmin = (int) session()->get('id_usuario');
        $ahora   = date('Y-m-d H:i:s');

        $db->transBegin();
        try {
            // Al cambiar estado = 'rechazada', numero_operacion_activo pasa a NULL y libera la operación
            $db->table('preinscripciones')->where('id_preinscripcion', $idPreinscripcion)->update([
                'estado'            => 'rechazada',
                'observacion_admin' => $motivo,
                'revisado_por'      => $idAdmin,
                'revisado_en'       => $ahora,
            ]);

            $db->table('preinscripcion_pagos')
                ->where('id_preinscripcion', $idPreinscripcion)
                ->whereIn('estado', ['por_pagar', 'en_revision', 'observado'])
                ->update([
                    'estado'       => 'rechazado',
                    'observacion'  => $motivo,
                    'validado_por' => $idAdmin,
                    'validado_en'  => $ahora,
                ]);

            $cola = new ColaCorreoService();
            $cola->encolarPreinscripcionRechazada(
                (string) $sol['correo'],
                trim((string) $sol['nombres'] . ' ' . (string) $sol['apellidos']),
                (string) $sol['codigo_seguimiento'],
                (string) $sol['ciclo_nombre'],
                $motivo,
                $db
            );

            $db->transCommit();
        } catch (\Throwable $e) {
            if ($db->transDepth > 0) {
                $db->transRollback();
            }
            return redirect()->to('/admin/preinscripciones')->with('error', 'No se pudo rechazar la solicitud.');
        }

        return redirect()->to('/admin/preinscripciones')
            ->with('mensaje', "Solicitud {$sol['codigo_seguimiento']} rechazada. El número de operación quedó liberado para reintento.");
    }

    /**
     * Transacción atómica por solicitud para aprobar, marcar cuota 1 como pagada, vincular/crear usuario, matricular y encolar correo.
     *
     * @return array<string,mixed>
     */
    private function aprobarUnaSolicitud(
        int $idPreinscripcion,
        int $idAdmin,
        BaseConnection $db,
        bool $confirmarPagoManual = false
    ): array {
        $seccionService    = new AsignacionSeccionService();
        $credencialService = new CredencialService();
        $colaCorreo        = new ColaCorreoService();

        $db->transBegin();
        try {
            $sol = $db->query(
                'SELECT * FROM preinscripciones WHERE id_preinscripcion = ? FOR UPDATE',
                [$idPreinscripcion]
            )->getRowArray();

            if (!$sol) {
                $db->transRollback();
                return ['ok' => false, 'error' => 'Solicitud no encontrada.'];
            }

            $estadoActual = (string) $sol['estado'];
            if (!in_array($estadoActual, ['por_pagar', 'pendiente', 'observada'], true)) {
                $db->transRollback();
                return ['ok' => false, 'error' => "La solicitud {$sol['codigo_seguimiento']} ya está en estado '{$estadoActual}'."];
            }

            $cuota1 = $db->table('preinscripcion_pagos')
                ->where(['id_preinscripcion' => $idPreinscripcion, 'numero_cuota' => 1])
                ->get()->getRowArray();

            $sinVoucher = empty($sol['voucher_ruta']) && empty($cuota1['voucher_ruta']);
            if ($estadoActual === 'por_pagar' && $sinVoucher && !$confirmarPagoManual) {
                $db->transRollback();
                return [
                    'ok'    => false,
                    'error' => "La solicitud {$sol['codigo_seguimiento']} está en 'Por pagar' sin comprobante adjunto. Marca la confirmación explícita de validación bancaria manual para aprobarla.",
                ];
            }

            $idCiclo    = (int) $sol['id_ciclo'];
            $idGrupoReq = !empty($sol['id_grupo']) ? (int) $sol['id_grupo'] : null;
            $idSede     = (int) $sol['id_sede'];
            $modalidad  = (string) $sol['modalidad'];
            $turno      = (string) $sol['turno'];
            $dni        = strtoupper(trim((string) $sol['dni']));

            // Verificar que el ciclo exista y esté activo
            $ciclo = $db->table('ciclos')->where(['id_ciclo' => $idCiclo, 'activo' => 1])->get()->getRowArray();
            if (!$ciclo) {
                $db->transRollback();
                return ['ok' => false, 'error' => "El ciclo de {$sol['codigo_seguimiento']} ya no está activo."];
            }

            // Si el grupo de la solicitud fue desactivado o no existe, pasar NULL para tomar el abierto más reciente
            if ($idGrupoReq !== null) {
                $grpOk = $db->table('grupos_ciclo')
                    ->where(['id_grupo' => $idGrupoReq, 'id_ciclo' => $idCiclo, 'activo' => 1])
                    ->countAllResults();
                if ($grpOk === 0) {
                    $idGrupoReq = null;
                }
            }

            // Cruce por DNI/documento en usuarios (con bloqueo FOR UPDATE)
            $usuarioExistente = $db->query('SELECT * FROM usuarios WHERE dni = ? FOR UPDATE', [$dni])->getRowArray();
            if ($usuarioExistente && (int) $usuarioExistente['id_rol'] !== 3) {
                $db->transRollback();
                return ['ok' => false, 'error' => "El documento {$dni} pertenece a una cuenta docente o administrativa."];
            }

            if ($usuarioExistente && $seccionService->estaMatriculadoEnCiclo((int) $usuarioExistente['id_usuario'], $idCiclo, $db)) {
                $db->transRollback();
                return ['ok' => false, 'error' => "El postulante con documento {$dni} ya está matriculado en {$ciclo['nombre']}."];
            }

            // Asignar o abrir sección automáticamente por orden de llegada
            $asignada      = $seccionService->obtenerOCrearSeccion($idCiclo, $idGrupoReq, $idSede, $modalidad, $turno, 60, $db);
            $idAula        = (int) $asignada['id_aula'];
            $idGrupoFinal  = (int) $asignada['id_grupo'];
            $nombreSeccion = (string) $asignada['nombre'];

            $esNuevo       = false;
            $claveTemporal = null;
            $credencial    = null;

            if ($usuarioExistente) {
                $idEstudiante  = (int) $usuarioExistente['id_usuario'];
                $codigoUsuario = (string) ($usuarioExistente['codigo_usuario'] ?? '');
                $syncUpdate    = [];
                if ($codigoUsuario === '') {
                    $codigoUsuario = $credencialService->generarCodigoEstudiante($idCiclo, $idGrupoFinal, $db);
                    $syncUpdate['codigo_usuario'] = $codigoUsuario;
                }

                // Sincronizar campos de perfil faltantes sin sobrescribir datos ya registrados en rematrículas
                $mapaSync = [
                    'tipo_documento'        => $sol['tipo_documento'] ?? null,
                    'sexo'                  => $sol['sexo'] ?? null,
                    'fecha_nacimiento'      => $sol['fecha_nacimiento'] ?? null,
                    'nacionalidad'          => $sol['nacionalidad'] ?? null,
                    'telefono'              => !empty($sol['telefono']) ? mb_substr((string) $sol['telefono'], 0, 30, 'UTF-8') : null,
                    'domicilio'             => $sol['direccion_actual'] ?? null,
                    'colegio_procedencia'   => $sol['ie_procedencia'] ?? null,
                    'tipo_colegio'          => $sol['ie_tipo'] ?? null,
                    'anio_egreso'           => !empty($sol['anio_egreso']) ? (int) $sol['anio_egreso'] : null,
                    'veces_preparacion'     => $sol['veces_preparacion'] ?? null,
                    'apoderado_dni'         => $sol['apoderado_dni'] ?? null,
                    'apoderado_apellidos'   => $sol['apoderado_apellidos'] ?? null,
                    'apoderado_nombres'     => $sol['apoderado_nombres'] ?? null,
                    'apoderado_telefono'    => $sol['apoderado_telefono'] ?? null,
                    'apoderado_correo'      => $sol['apoderado_correo'] ?? null,
                    'carnet_conadis_numero' => $sol['numero_conadis'] ?? null,
                    'conadis_path'          => $sol['conadis_ruta'] ?? null,
                    'foto_path'             => $sol['foto_ruta'] ?? null,
                ];
                foreach ($mapaSync as $col => $valNuevo) {
                    $actual = $usuarioExistente[$col] ?? null;
                    $actualVacio = ($actual === null || trim((string) $actual) === '');
                    $nuevoValido = ($valNuevo !== null && trim((string) $valNuevo) !== '');
                    if ($actualVacio && $nuevoValido) {
                        $syncUpdate[$col] = $valNuevo;
                    }
                }
                if ((int) ($usuarioExistente['tiene_discapacidad'] ?? 0) === 0 && !empty($sol['tiene_discapacidad'])) {
                    $syncUpdate['tiene_discapacidad'] = 1;
                }
                if (!empty($syncUpdate)) {
                    $db->table('usuarios')->where('id_usuario', $idEstudiante)->update($syncUpdate);
                }

                $nombreUsuario = trim((string) $usuarioExistente['nombres'] . ' ' . (string) $usuarioExistente['apellidos']);
                $correoDestino = !empty($usuarioExistente['email']) ? (string) $usuarioExistente['email'] : (string) $sol['correo'];
            } else {
                $esNuevo        = true;
                $codigoUsuario  = $credencialService->generarCodigoEstudiante($idCiclo, $idGrupoFinal, $db);
                $claveTemporal  = $credencialService->generarClaveTemporal();
                $nombresUpper   = mb_strtoupper(trim((string) $sol['nombres']), 'UTF-8');
                $apellidosUpper = mb_strtoupper(trim((string) $sol['apellidos']), 'UTF-8');
                $correoDestino  = trim((string) $sol['correo']);
                $nombreUsuario  = trim($nombresUpper . ' ' . $apellidosUpper);

                $db->table('usuarios')->insert([
                    'tipo_documento'        => !empty($sol['tipo_documento']) ? (string) $sol['tipo_documento'] : 'DNI',
                    'dni'                   => $dni,
                    'codigo_usuario'        => $codigoUsuario,
                    'password_hash'         => password_hash($claveTemporal, PASSWORD_DEFAULT),
                    'debe_cambiar_password' => 1,
                    'nombres'               => mb_substr($nombresUpper, 0, 100, 'UTF-8'),
                    'apellidos'             => mb_substr($apellidosUpper, 0, 100, 'UTF-8'),
                    'sexo'                  => !empty($sol['sexo']) ? (string) $sol['sexo'] : null,
                    'fecha_nacimiento'      => !empty($sol['fecha_nacimiento']) ? (string) $sol['fecha_nacimiento'] : null,
                    'nacionalidad'          => !empty($sol['nacionalidad']) ? mb_substr((string) $sol['nacionalidad'], 0, 60, 'UTF-8') : 'Peruana',
                    'email'                 => $correoDestino ? mb_substr($correoDestino, 0, 190, 'UTF-8') : null,
                    'telefono'              => !empty($sol['telefono']) ? mb_substr((string) $sol['telefono'], 0, 30, 'UTF-8') : null,
                    'domicilio'             => !empty($sol['direccion_actual']) ? mb_substr((string) $sol['direccion_actual'], 0, 255, 'UTF-8') : null,
                    'colegio_procedencia'   => !empty($sol['ie_procedencia']) ? mb_substr((string) $sol['ie_procedencia'], 0, 160, 'UTF-8') : null,
                    'tipo_colegio'          => !empty($sol['ie_tipo']) ? (string) $sol['ie_tipo'] : null,
                    'anio_egreso'           => !empty($sol['anio_egreso']) ? (int) $sol['anio_egreso'] : null,
                    'veces_preparacion'     => !empty($sol['veces_preparacion']) ? mb_substr((string) $sol['veces_preparacion'], 0, 40, 'UTF-8') : null,
                    'apoderado_dni'         => !empty($sol['apoderado_dni']) ? mb_substr((string) $sol['apoderado_dni'], 0, 15, 'UTF-8') : null,
                    'apoderado_apellidos'   => !empty($sol['apoderado_apellidos']) ? mb_substr((string) $sol['apoderado_apellidos'], 0, 120, 'UTF-8') : null,
                    'apoderado_nombres'     => !empty($sol['apoderado_nombres']) ? mb_substr((string) $sol['apoderado_nombres'], 0, 120, 'UTF-8') : null,
                    'apoderado_telefono'    => !empty($sol['apoderado_telefono']) ? mb_substr((string) $sol['apoderado_telefono'], 0, 30, 'UTF-8') : null,
                    'apoderado_correo'      => !empty($sol['apoderado_correo']) ? mb_substr((string) $sol['apoderado_correo'], 0, 190, 'UTF-8') : null,
                    'tiene_discapacidad'    => !empty($sol['tiene_discapacidad']) ? 1 : 0,
                    'carnet_conadis_numero' => !empty($sol['numero_conadis']) ? mb_substr((string) $sol['numero_conadis'], 0, 40, 'UTF-8') : null,
                    'conadis_path'          => !empty($sol['conadis_ruta']) ? (string) $sol['conadis_ruta'] : null,
                    'foto_path'             => !empty($sol['foto_ruta']) ? (string) $sol['foto_ruta'] : null,
                    'foto_verificada'       => 0,
                    'id_rol'                => 3,
                    'estado'                => 1,
                ]);
                $idEstudiante = (int) $db->insertID();

                $credencial = [
                    'codigo_usuario' => $codigoUsuario,
                    'nombre'         => $nombreUsuario,
                    'correo'         => $correoDestino,
                    'clave_temporal' => $claveTemporal,
                ];
            }

            // Registrar matrícula
            $db->table('matriculas')->insert([
                'id_estudiante'             => $idEstudiante,
                'id_aula'                   => $idAula,
                'id_carrera_objetivo'       => (int) $sol['id_carrera_objetivo'],
                'id_carrera_segunda_opcion' => !empty($sol['id_carrera_segunda_opcion']) ? (int) $sol['id_carrera_segunda_opcion'] : null,
            ]);
            $idMatricula = (int) $db->insertID();

            $ahora = date('Y-m-d H:i:s');

            // Marcar cuota 1 como pagado con validado_por/validado_en
            $montoCuota1 = $cuota1 ? (float) $cuota1['monto'] : (float) ($sol['monto_pagado'] ?? 0);
            if ($cuota1) {
                $obsManual = ($sinVoucher && $confirmarPagoManual)
                    ? 'Validación bancaria manual confirmada por Administración.'
                    : null;
                $db->table('preinscripcion_pagos')->where('id_pago', (int) $cuota1['id_pago'])->update([
                    'estado'       => 'pagado',
                    'observacion'  => $obsManual,
                    'validado_por' => $idAdmin,
                    'validado_en'  => $ahora,
                ]);
            } else {
                $db->table('preinscripcion_pagos')->insert([
                    'id_preinscripcion' => $idPreinscripcion,
                    'numero_cuota'      => 1,
                    'concepto'          => '1.° Pago (Matrícula)',
                    'monto'             => $montoCuota1,
                    'numero_operacion'  => $sol['numero_operacion'] ?: null,
                    'fecha_pago'        => $sol['fecha_pago'] ?: date('Y-m-d'),
                    'estado'            => 'pagado',
                    'validado_por'      => $idAdmin,
                    'validado_en'       => $ahora,
                    'creado_en'         => $ahora,
                ]);
            }

            // Actualizar preinscripción como aprobada
            $updatePre = [
                'id_grupo'              => $idGrupoFinal,
                'estado'                => 'aprobada',
                'id_usuario_vinculado'  => $idEstudiante,
                'id_matricula_generada' => $idMatricula,
                'revisado_por'          => $idAdmin,
                'revisado_en'           => $ahora,
            ];
            if ($sol['monto_pagado'] === null && $montoCuota1 > 0) {
                $updatePre['monto_pagado'] = $montoCuota1;
            }
            $db->table('preinscripciones')->where('id_preinscripcion', $idPreinscripcion)->update($updatePre);

            // Encolar correo correspondiente
            if ($esNuevo) {
                $idCorreo = $colaCorreo->encolarBienvenidaEstudiante(
                    $correoDestino,
                    $nombreUsuario,
                    $codigoUsuario,
                    (string) $claveTemporal,
                    (string) $ciclo['nombre'],
                    $nombreSeccion,
                    $db
                );
            } else {
                $idCorreo = $colaCorreo->encolarRematricula(
                    $correoDestino,
                    $nombreUsuario,
                    $codigoUsuario,
                    (string) $ciclo['nombre'],
                    $nombreSeccion,
                    $db
                );
            }

            $db->transCommit();

            return [
                'ok'                 => true,
                'codigo_seguimiento' => (string) $sol['codigo_seguimiento'],
                'codigo_usuario'     => $codigoUsuario,
                'seccion'            => $nombreSeccion,
                'es_nuevo'           => $esNuevo,
                'credencial'         => $credencial,
                'correo_encolado'    => ($idCorreo !== null),
            ];
        } catch (\Throwable $e) {
            if ($db->transDepth > 0) {
                $db->transRollback();
            }
            return ['ok' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Consulta unificada para listado y exportación CSV (incluye cruce seguro por DNI y horario de oferta).
     *
     * @return list<array<string,mixed>>
     */
    private function consultarSolicitudes(BaseConnection $db, int $idCiclo, string $estado, string $q): array
    {
        $builder = $db->table('preinscripciones p')
            ->select('
                p.*,
                c.nombre AS ciclo_nombre,
                g.nombre AS grupo_nombre,
                s.nombre AS sede_nombre,
                om.horario_texto AS oferta_horario,
                cr1.nombre AS carrera_1_nombre,
                cr2.nombre AS carrera_2_nombre,
                u_dni.id_usuario AS usr_id,
                u_dni.codigo_usuario AS usr_codigo,
                u_dni.nombres AS usr_nombres,
                u_dni.apellidos AS usr_apellidos,
                u_dni.email AS usr_email,
                u_dni.id_rol AS usr_rol,
                u_vinc.codigo_usuario AS usr_vinculado_codigo,
                CONCAT(u_rev.nombres, " ", u_rev.apellidos) AS revisor_nombre
            ')
            ->join('ciclos c', 'c.id_ciclo = p.id_ciclo')
            ->join('grupos_ciclo g', 'g.id_grupo = p.id_grupo', 'left')
            ->join('sedes s', 's.id_sede = p.id_sede')
            ->join('oferta_matricula om', 'om.id_oferta = p.id_oferta', 'left')
            ->join('carreras_referenciales cr1', 'cr1.id_carrera = p.id_carrera_objetivo')
            ->join('carreras_referenciales cr2', 'cr2.id_carrera = p.id_carrera_segunda_opcion', 'left')
            ->join('usuarios u_dni', 'u_dni.dni = p.dni', 'left')
            ->join('usuarios u_vinc', 'u_vinc.id_usuario = p.id_usuario_vinculado', 'left')
            ->join('usuarios u_rev', 'u_rev.id_usuario = p.revisado_por', 'left');

        if ($idCiclo > 0) {
            $builder->where('p.id_ciclo', $idCiclo);
        }
        if ($estado !== '') {
            $builder->where('p.estado', $estado);
        }
        if ($q !== '') {
            $builder->groupStart()
                ->like('p.dni', $q)
                ->orLike('p.nombres', $q)
                ->orLike('p.apellidos', $q)
                ->orLike('p.codigo_seguimiento', $q)
                ->orLike('p.numero_operacion', $q)
            ->groupEnd();
        }

        return $builder
            ->orderBy("FIELD(p.estado, 'pendiente', 'observada', 'por_pagar', 'aprobada', 'rechazada')", '', false)
            ->orderBy('p.creado_en', 'DESC')
            ->limit(250)
            ->get()->getResultArray();
    }

    /**
     * Carga en lote las cuotas de `preinscripcion_pagos` agrupadas por `id_preinscripcion`.
     *
     * @param list<array<string,mixed>> $solicitudes
     * @return array<int, list<array<string,mixed>>>
     */
    private function cargarCuotasPorPreinscripciones(array $solicitudes, BaseConnection $db): array
    {
        if (empty($solicitudes)) {
            return [];
        }
        $ids = array_map(static fn($s) => (int) $s['id_preinscripcion'], $solicitudes);
        $rows = $db->table('preinscripcion_pagos')
            ->whereIn('id_preinscripcion', $ids)
            ->orderBy('id_preinscripcion', 'ASC')
            ->orderBy('numero_cuota', 'ASC')
            ->get()->getResultArray();

        $mapa = [];
        foreach ($rows as $r) {
            $mapa[(int) $r['id_preinscripcion']][] = $r;
        }
        return $mapa;
    }

    /**
     * @param list<array<string,mixed>> $cuotas
     */
    private function buscarCuota(array $cuotas, int $numero): ?array
    {
        foreach ($cuotas as $c) {
            if ((int) $c['numero_cuota'] === $numero) {
                return $c;
            }
        }
        return null;
    }
}
