<?php

namespace App\Controllers;

use CodeIgniter\Database\BaseConnection;
use CodeIgniter\HTTP\Files\UploadedFile;
use Config\Database;
use Config\Services;
use DateTimeImmutable;
use DateTimeZone;

class PreinscripcionController extends BaseController
{
    private const MIME_DOCUMENTOS = [
        'image/jpeg'      => 'jpg',
        'image/png'       => 'png',
        'image/webp'      => 'webp',
        'application/pdf' => 'pdf',
    ];

    private const MIME_FOTOS = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];

    private const MAX_ARCHIVO_BYTES = 5242880; // 5 MB

    private const TIPOS_DISCAPACIDAD = [
        'Motriz',
        'Visual',
        'Auditiva',
        'Intelectual',
        'Psicosocial',
        'Otra',
    ];

    private const VECES_PREPARACION = [
        'Primera vez',
        'Segunda vez',
        'Tercera vez a más',
        'Academia particular',
    ];

    public function index()
    {
        $db      = Database::connect();
        $ofertas = $this->obtenerOfertasPublicasAbiertas($db);

        $carrerasRaw = $db->table('carreras_referenciales cr')
            ->select('cr.id_carrera, cr.id_bloque, cr.nombre, b.nombre AS bloque_nombre')
            ->join('bloques_academicos b', 'b.id_bloque = cr.id_bloque')
            ->where('cr.activo_cepre', 1)
            ->orderBy('cr.id_bloque', 'ASC')
            ->orderBy('cr.nombre', 'ASC')
            ->get()->getResultArray();

        $carrerasPorBloque = [];
        foreach ($carrerasRaw as $car) {
            $idB = (int) $car['id_bloque'];
            if (!isset($carrerasPorBloque[$idB])) {
                $carrerasPorBloque[$idB] = [
                    'id_bloque'     => $idB,
                    'bloque_nombre' => (string) $car['bloque_nombre'],
                    'carreras'      => [],
                ];
            }
            $carrerasPorBloque[$idB]['carreras'][] = $car;
        }

        return view('publico/inscripcion', [
            'ofertas'             => $ofertas,
            'carreras'            => $carrerasRaw,
            'carreras_por_bloque' => array_values($carrerasPorBloque),
            'tipos_discapacidad'  => self::TIPOS_DISCAPACIDAD,
            'veces_preparacion'   => self::VECES_PREPARACION,
            'confirmacion'        => session()->getFlashdata('preinscripcion_confirmada'),
        ]);
    }

    public function registrar()
    {
        // Rate-limit por IP con Throttler de CI4 (15 envíos cada 10 min)
        $throttler = Services::throttler();
        $claveIp   = 'preinscripcion_reg_' . md5((string) $this->request->getIPAddress());
        if ($throttler->check($claveIp, 15, 600) === false) {
            return redirect()->back()->withInput()
                ->with('error', 'Has realizado demasiados envíos recientes. Por favor espera unos minutos e intenta nuevamente.');
        }

        $tipoDoc      = strtoupper(trim((string) $this->request->getPost('tipo_documento')));
        $dni          = strtoupper(preg_replace('/\s+/', '', trim((string) $this->request->getPost('dni'))) ?? '');
        $apPaterno    = mb_strtoupper(trim((string) $this->request->getPost('apellido_paterno')), 'UTF-8');
        $apMaterno    = mb_strtoupper(trim((string) $this->request->getPost('apellido_materno')), 'UTF-8');
        $nombres      = mb_strtoupper(trim((string) $this->request->getPost('nombres')), 'UTF-8');
        $sexo         = strtoupper(trim((string) $this->request->getPost('sexo')));
        $fechaNac     = trim((string) $this->request->getPost('fecha_nacimiento'));
        $nacionalidad = trim((string) $this->request->getPost('nacionalidad'));
        $correo       = strtolower(trim((string) $this->request->getPost('correo')));
        $telefono     = trim((string) $this->request->getPost('telefono')) ?: null;
        $direccion    = trim((string) $this->request->getPost('direccion_actual')) ?: null;

        $tieneDiscapacidad = $this->request->getPost('tiene_discapacidad') ? 1 : 0;
        $tipoDiscapacidad  = trim((string) $this->request->getPost('tipo_discapacidad')) ?: null;
        $numeroConadis     = strtoupper(trim((string) $this->request->getPost('numero_conadis'))) ?: null;

        $ieProcedencia    = trim((string) $this->request->getPost('ie_procedencia')) ?: null;
        $ieTipo           = trim((string) $this->request->getPost('ie_tipo')) ?: null;
        $anioEgresoRaw    = trim((string) $this->request->getPost('anio_egreso'));
        $anioEgreso       = ($anioEgresoRaw !== '' && ctype_digit($anioEgresoRaw)) ? (int) $anioEgresoRaw : null;
        $vecesPreparacion = trim((string) $this->request->getPost('veces_preparacion')) ?: null;

        $apoderadoDni       = strtoupper(preg_replace('/\s+/', '', trim((string) $this->request->getPost('apoderado_dni'))) ?? '') ?: null;
        $apoderadoApellidos = mb_strtoupper(trim((string) $this->request->getPost('apoderado_apellidos')), 'UTF-8') ?: null;
        $apoderadoNombres   = mb_strtoupper(trim((string) $this->request->getPost('apoderado_nombres')), 'UTF-8') ?: null;
        $apoderadoTelefono  = trim((string) $this->request->getPost('apoderado_telefono')) ?: null;
        $apoderadoCorreo    = strtolower(trim((string) $this->request->getPost('apoderado_correo'))) ?: null;

        $idOferta    = (int) ($this->request->getPost('id_oferta') ?? 0);
        $idCarrera1  = (int) ($this->request->getPost('id_carrera_objetivo') ?? 0);
        $rawCarrera2 = trim((string) $this->request->getPost('id_carrera_segunda_opcion'));
        $idCarrera2  = ($rawCarrera2 !== '' && ctype_digit($rawCarrera2)) ? (int) $rawCarrera2 : null;

        $yaPagoCuota1 = (bool) $this->request->getPost('ya_pago_cuota_1');

        // 1. Validar tipo y formato de documento
        if (!$this->validarDocumento($tipoDoc, $dni)) {
            return redirect()->back()->withInput()
                ->with('error', 'Número de documento inválido según el tipo elegido (DNI: 8 dígitos, CE: 9–12 alfanuméricos, Pasaporte: 6–12 alfanuméricos).');
        }

        if ($apPaterno === '' || $apMaterno === '' || $nombres === ''
            || mb_strlen($apPaterno, 'UTF-8') > 80 || mb_strlen($apMaterno, 'UTF-8') > 80 || mb_strlen($nombres, 'UTF-8') > 120
        ) {
            return redirect()->back()->withInput()
                ->with('error', 'Completa correctamente apellido paterno, apellido materno y nombres.');
        }

        if (!in_array($sexo, ['M', 'F'], true)) {
            return redirect()->back()->withInput()->with('error', 'Selecciona el sexo del postulante.');
        }

        $edad = $this->calcularEdadLima($fechaNac);
        if ($edad === null || $edad < 10 || $edad > 95) {
            return redirect()->back()->withInput()->with('error', 'Ingresa una fecha de nacimiento válida.');
        }

        if ($nacionalidad === '') {
            $nacionalidad = ($tipoDoc === 'DNI') ? 'Peruana' : 'Extranjera';
        }
        $nacionalidad = mb_substr($nacionalidad, 0, 60, 'UTF-8');

        if (!filter_var($correo, FILTER_VALIDATE_EMAIL) || mb_strlen($correo, 'UTF-8') > 190) {
            return redirect()->back()->withInput()->with('error', 'Ingresa un correo electrónico válido.');
        }
        if ($telefono !== null && mb_strlen($telefono, 'UTF-8') > 30) {
            return redirect()->back()->withInput()->with('error', 'El teléfono no debe superar 30 caracteres.');
        }
        if ($direccion !== null && mb_strlen($direccion, 'UTF-8') > 255) {
            return redirect()->back()->withInput()->with('error', 'La dirección actual no debe superar 255 caracteres.');
        }

        // 2. Discapacidad / CONADIS
        if ($tieneDiscapacidad === 1) {
            if ($tipoDiscapacidad === null || !in_array($tipoDiscapacidad, self::TIPOS_DISCAPACIDAD, true)) {
                return redirect()->back()->withInput()->with('error', 'Selecciona el tipo de discapacidad.');
            }
            if ($numeroConadis !== null && mb_strlen($numeroConadis, 'UTF-8') > 40) {
                return redirect()->back()->withInput()->with('error', 'El número de carné CONADIS no debe superar 40 caracteres.');
            }
        } else {
            $tipoDiscapacidad = null;
            $numeroConadis    = null;
        }

        // 3. Datos académicos
        if ($ieProcedencia === null || mb_strlen($ieProcedencia, 'UTF-8') < 2 || mb_strlen($ieProcedencia, 'UTF-8') > 160) {
            return redirect()->back()->withInput()->with('error', 'Indica la institución educativa (colegio) de procedencia.');
        }
        if (!in_array($ieTipo, ['Nacional', 'Particular'], true)) {
            return redirect()->back()->withInput()->with('error', 'Selecciona el tipo de institución educativa (Nacional o Particular).');
        }
        $anioMax = (int) date('Y') + 1;
        if ($anioEgreso === null || $anioEgreso < 1970 || $anioEgreso > $anioMax) {
            return redirect()->back()->withInput()->with('error', "Ingresa un año de egreso válido (1970–{$anioMax}).");
        }
        if ($vecesPreparacion === null || !in_array($vecesPreparacion, self::VECES_PREPARACION, true)) {
            return redirect()->back()->withInput()->with('error', 'Selecciona cuántas veces te preparaste anteriormente.');
        }

        // 4. Datos del apoderado: obligatorios si menor de 18 años en hora America/Lima
        $esMenorEdad = ($edad < 18);
        if ($esMenorEdad) {
            if ($apoderadoDni === null || !preg_match('/^[A-Z0-9]{6,15}$/', $apoderadoDni)
                || $apoderadoApellidos === null || $apoderadoNombres === null
                || $apoderadoTelefono === null || $apoderadoCorreo === null
                || !filter_var($apoderadoCorreo, FILTER_VALIDATE_EMAIL)
            ) {
                return redirect()->back()->withInput()
                    ->with('error', 'Por ser menor de 18 años, los datos completos del apoderado (documento, apellidos, nombres, teléfono y correo válido) son obligatorios.');
            }
        } else {
            if ($apoderadoCorreo !== null && !filter_var($apoderadoCorreo, FILTER_VALIDATE_EMAIL)) {
                return redirect()->back()->withInput()->with('error', 'El correo del apoderado no tiene un formato válido.');
            }
        }

        $db = Database::connect();

        // 5. Verificar oferta cerrada activa en oferta_matricula y ventana pública del grupo
        $oferta = $this->obtenerOfertaPublicaPorId($idOferta, $db);
        if (!$oferta) {
            return redirect()->back()->withInput()
                ->with('error', 'La oferta académica seleccionada no está disponible o su ventana de inscripción se encuentra cerrada.');
        }

        $idCiclo   = (int) $oferta['id_ciclo'];
        $idGrupo   = (int) $oferta['id_grupo'];
        $idSede    = (int) $oferta['id_sede'];
        $modalidad = (string) $oferta['modalidad'];
        $turno     = (string) $oferta['turno'];
        $cuota1    = round((float) $oferta['cuota_1'], 2);
        $cuota2    = round((float) $oferta['cuota_2'], 2);
        $fechaV1   = !empty($oferta['fecha_venc_1']) ? (string) $oferta['fecha_venc_1'] : null;
        $fechaV2   = ($cuota2 > 0 && !empty($oferta['fecha_venc_2'])) ? (string) $oferta['fecha_venc_2'] : null;

        // 6. Validar carrera 1ra opción (activo_cepre = 1) y 2da opción al mismo bloque y activo_cepre = 1
        $c1 = $db->table('carreras_referenciales')
            ->where(['id_carrera' => $idCarrera1, 'activo_cepre' => 1])
            ->get()->getRowArray();
        if (!$c1) {
            return redirect()->back()->withInput()->with('error', 'La carrera de 1ra opción seleccionada no está habilitada para inscripción CEPRE.');
        }

        if ($idCarrera2 !== null) {
            if ($idCarrera2 === $idCarrera1) {
                return redirect()->back()->withInput()->with('error', 'La segunda opción de carrera debe ser distinta a la primera opción.');
            }
            $c2 = $db->table('carreras_referenciales')
                ->where(['id_carrera' => $idCarrera2, 'activo_cepre' => 1])
                ->get()->getRowArray();
            if (!$c2 || (int) $c2['id_bloque'] !== (int) $c1['id_bloque']) {
                return redirect()->back()->withInput()
                    ->with('error', 'La segunda opción de carrera debe estar habilitada y pertenecer al mismo bloque académico que la primera opción.');
            }
        }

        // 7. Evitar duplicar solicitud vigente del mismo documento en el mismo ciclo (privacidad estricta: no consulta usuarios)
        $solicitudDuplicada = $db->table('preinscripciones')
            ->where(['dni' => $dni, 'id_ciclo' => $idCiclo])
            ->whereIn('estado', ['por_pagar', 'pendiente', 'observada', 'aprobada'])
            ->countAllResults();

        if ($solicitudDuplicada > 0) {
            return redirect()->back()->withInput()
                ->with('error', 'Ya existe una preinscripción registrada y vigente para este documento en el ciclo seleccionado. Puedes revisar su avance en "Consultar estado".');
        }

        // 8. Validar pago opcional de 1.° cuota si activó el switch
        $numeroOperacion = null;
        $fechaPago       = null;
        $archivoVoucher  = null;
        $mimeVoucher     = null;
        $extVoucher      = null;

        if ($yaPagoCuota1) {
            $numeroOperacion = $this->normalizarOperacion((string) $this->request->getPost('numero_operacion'));
            $fechaPago       = trim((string) $this->request->getPost('fecha_pago'));

            if (!preg_match('/^[A-Z0-9]{4,60}$/', $numeroOperacion)) {
                return redirect()->back()->withInput()
                    ->with('error', 'El número de operación debe tener entre 4 y 60 caracteres alfanuméricos (sin símbolos).');
            }
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaPago) || $fechaPago > date('Y-m-d')) {
                return redirect()->back()->withInput()
                    ->with('error', 'Ingresa una fecha de pago válida que no sea futura.');
            }

            if ($this->operacionEnUso($numeroOperacion, $db)) {
                return redirect()->back()->withInput()
                    ->with('error', 'El número de operación ingresado ya se encuentra registrado en otra solicitud o cuota vigente.');
            }

            $archivoVoucher = $this->request->getFile('voucher');
            $valV           = $this->validarArchivoSubido($archivoVoucher, self::MIME_DOCUMENTOS, true, 'comprobante de pago');
            if (!$valV['ok']) {
                return redirect()->back()->withInput()->with('error', $valV['error']);
            }
            $mimeVoucher = $valV['mime'];
            $extVoucher  = $valV['ext'];
        }

        // 9. Validar foto carné opcional y CONADIS opcional antes de mover nada a disco
        $archivoFoto = $this->request->getFile('foto');
        $valFoto     = $this->validarArchivoSubido($archivoFoto, self::MIME_FOTOS, false, 'foto carné');
        if (!$valFoto['ok']) {
            return redirect()->back()->withInput()->with('error', $valFoto['error']);
        }

        $archivoConadis = null;
        $valConadis     = ['ok' => true, 'presente' => false, 'mime' => null, 'ext' => null];
        if ($tieneDiscapacidad === 1) {
            $archivoConadis = $this->request->getFile('conadis_archivo');
            $valConadis     = $this->validarArchivoSubido($archivoConadis, self::MIME_DOCUMENTOS, false, 'carné CONADIS');
            if (!$valConadis['ok']) {
                return redirect()->back()->withInput()->with('error', $valConadis['error']);
            }
        }

        // 10. Guardar archivos privados fuera de public/
        $archivosGuardadosAbs = [];
        $fotoRutaRel    = null;
        $fotoMime       = null;
        $conadisRutaRel = null;
        $conadisMime    = null;
        $voucherRutaRel = null;
        $voucherOrig    = null;

        try {
            if ($valFoto['presente']) {
                $gFoto                  = $this->guardarArchivoPrivado($archivoFoto, 'fotos', (string) $valFoto['ext']);
                $fotoRutaRel            = $gFoto['rel'];
                $fotoMime               = $valFoto['mime'];
                $archivosGuardadosAbs[] = $gFoto['abs'];
            }
            if ($valConadis['presente']) {
                $gCon                   = $this->guardarArchivoPrivado($archivoConadis, 'documentos', (string) $valConadis['ext']);
                $conadisRutaRel         = $gCon['rel'];
                $conadisMime            = $valConadis['mime'];
                $archivosGuardadosAbs[] = $gCon['abs'];
            }
            if ($yaPagoCuota1 && $archivoVoucher !== null) {
                $gVou                   = $this->guardarArchivoPrivado($archivoVoucher, 'vouchers', (string) $extVoucher);
                $voucherRutaRel         = $gVou['rel'];
                $voucherOrig            = mb_substr((string) $archivoVoucher->getClientName(), 0, 255, 'UTF-8');
                $archivosGuardadosAbs[] = $gVou['abs'];
            }
        } catch (\Throwable $e) {
            $this->eliminarArchivos($archivosGuardadosAbs);
            return redirect()->back()->withInput()
                ->with('error', 'No se pudo almacenar alguno de los archivos adjuntos. Intenta nuevamente.');
        }

        // 11. Transacción atómica: preinscripciones + preinscripcion_pagos (cuota 1 y cuota 2 si > 0)
        $apellidosConcat   = mb_substr(trim($apPaterno . ' ' . $apMaterno), 0, 120, 'UTF-8');
        $estadoPre         = $yaPagoCuota1 ? 'pendiente' : 'por_pagar';
        $estadoCuota1      = $yaPagoCuota1 ? 'en_revision' : 'por_pagar';
        $ahora             = date('Y-m-d H:i:s');
        $codigoSeguimiento = '';

        $db->transBegin();
        try {
            $codigoSeguimiento = $this->generarCodigoSeguimiento($db);

            $db->table('preinscripciones')->insert([
                'codigo_seguimiento'        => $codigoSeguimiento,
                'id_ciclo'                  => $idCiclo,
                'id_grupo'                  => $idGrupo,
                'id_sede'                   => $idSede,
                'id_oferta'                 => $idOferta,
                'modalidad'                 => $modalidad,
                'turno'                     => $turno,
                'id_carrera_objetivo'       => $idCarrera1,
                'id_carrera_segunda_opcion' => $idCarrera2,
                'tipo_documento'            => $tipoDoc,
                'dni'                       => $dni,
                'nombres'                   => $nombres,
                'apellidos'                 => $apellidosConcat,
                'apellido_paterno'          => $apPaterno,
                'apellido_materno'          => $apMaterno,
                'sexo'                      => $sexo,
                'fecha_nacimiento'          => $fechaNac,
                'nacionalidad'              => $nacionalidad,
                'correo'                    => $correo,
                'telefono'                  => $telefono,
                'direccion_actual'          => $direccion,
                'foto_ruta'                 => $fotoRutaRel,
                'foto_mime'                 => $fotoMime,
                'tiene_discapacidad'        => $tieneDiscapacidad,
                'tipo_discapacidad'         => $tipoDiscapacidad,
                'numero_conadis'            => $numeroConadis,
                'conadis_ruta'              => $conadisRutaRel,
                'conadis_mime'              => $conadisMime,
                'ie_procedencia'            => $ieProcedencia,
                'ie_tipo'                   => $ieTipo,
                'anio_egreso'               => $anioEgreso,
                'veces_preparacion'         => $vecesPreparacion,
                'apoderado_dni'             => $apoderadoDni,
                'apoderado_apellidos'       => $apoderadoApellidos,
                'apoderado_nombres'         => $apoderadoNombres,
                'apoderado_telefono'        => $apoderadoTelefono,
                'apoderado_correo'          => $apoderadoCorreo,
                'numero_operacion'          => $numeroOperacion,
                'fecha_pago'                => $fechaPago,
                'monto_pagado'              => $yaPagoCuota1 ? $cuota1 : null,
                'voucher_ruta'              => $voucherRutaRel,
                'voucher_nombre_original'   => $voucherOrig,
                'voucher_mime'              => $mimeVoucher,
                'estado'                    => $estadoPre,
                'creado_en'                 => $ahora,
            ]);

            $idPreinscripcion = (int) $db->insertID();

            // Cuota 1 siempre desde oferta_matricula.cuota_1
            $db->table('preinscripcion_pagos')->insert([
                'id_preinscripcion'       => $idPreinscripcion,
                'numero_cuota'            => 1,
                'concepto'                => ($cuota2 > 0) ? '1.° Pago (Matrícula y 1.ª cuota)' : 'Pago único de matrícula',
                'monto'                   => $cuota1,
                'fecha_vencimiento'       => $fechaV1,
                'numero_operacion'        => $numeroOperacion,
                'fecha_pago'              => $fechaPago,
                'voucher_ruta'            => $voucherRutaRel,
                'voucher_nombre_original' => $voucherOrig,
                'voucher_mime'            => $mimeVoucher,
                'estado'                  => $estadoCuota1,
                'creado_en'               => $ahora,
            ]);

            // Cuota 2 si oferta_matricula.cuota_2 > 0
            if ($cuota2 > 0) {
                $db->table('preinscripcion_pagos')->insert([
                    'id_preinscripcion' => $idPreinscripcion,
                    'numero_cuota'      => 2,
                    'concepto'          => '2.° Pago (Saldo de pensión)',
                    'monto'             => $cuota2,
                    'fecha_vencimiento' => $fechaV2,
                    'estado'            => 'por_pagar',
                    'creado_en'         => $ahora,
                ]);
            }

            $db->transCommit();
        } catch (\Throwable $e) {
            if ($db->transDepth > 0) {
                $db->transRollback();
            }
            $this->eliminarArchivos($archivosGuardadosAbs);

            $msg = str_contains(strtolower($e->getMessage()), 'uk_pre_operacion_activa')
                ? 'El número de operación ingresado ya se encuentra registrado en otra solicitud vigente.'
                : 'No se pudo registrar tu preinscripción. Verifica tus datos e intenta nuevamente.';

            return redirect()->back()->withInput()->with('error', $msg);
        }

        // Autorizar esta constancia en la sesión actual
        $this->autorizarConstanciaEnSesion($codigoSeguimiento, $dni);

        return redirect()->to('/inscripcion')->with('preinscripcion_confirmada', [
            'codigo_seguimiento' => $codigoSeguimiento,
            'estado'             => $estadoPre,
            'ciclo_nombre'       => (string) $oferta['ciclo_nombre'],
            'grupo_nombre'       => (string) $oferta['grupo_nombre'],
            'sede_nombre'        => (string) $oferta['sede_nombre'],
            'modalidad'          => $modalidad,
            'turno'              => $turno,
            'horario_texto'      => (string) $oferta['horario_texto'],
            'cuota_1'            => $cuota1,
            'cuota_2'            => $cuota2,
            'fecha_envio'        => date('d/m/Y H:i'),
        ]);
    }

    public function vistaEstado()
    {
        $codigoFlash = (string) (session()->getFlashdata('estado_codigo_refresco') ?? '');
        if ($codigoFlash !== '' && $this->tieneConstanciaAutorizada($codigoFlash)) {
            $db = Database::connect();
            $data = $this->cargarResumenEstadoAutorizado($codigoFlash, $db);
            if ($data !== null) {
                return view('publico/estado_inscripcion', [
                    'resultado'         => $data['resultado'],
                    'cuotas'            => $data['cuotas'],
                    'consultado'        => true,
                    'codigo_consultado' => (string) $data['resultado']['codigo_seguimiento'],
                    'dni_consultado'    => (string) $data['resultado']['dni'],
                ]);
            }
        }

        return view('publico/estado_inscripcion', [
            'resultado'  => null,
            'cuotas'     => [],
            'consultado' => false,
        ]);
    }

    public function consultarEstado()
    {
        $throttler = Services::throttler();
        $claveIp   = 'preinscripcion_est_' . md5((string) $this->request->getIPAddress());
        if ($throttler->check($claveIp, 30, 600) === false) {
            return redirect()->back()->with('error', 'Has realizado demasiadas consultas. Espera unos minutos e intenta nuevamente.');
        }

        $codigo = strtoupper(trim((string) $this->request->getPost('codigo_seguimiento')));
        $dni    = strtoupper(preg_replace('/\s+/', '', trim((string) $this->request->getPost('dni'))) ?? '');

        if ($codigo === '' || !preg_match('/^[A-Z0-9]{6,15}$/', $dni)) {
            return redirect()->back()->withInput()
                ->with('error', 'Ingresa tu código de seguimiento y tu número de documento (DNI, CE o Pasaporte).');
        }

        $db  = Database::connect();
        $row = $db->table('preinscripciones p')
            ->select('p.id_preinscripcion, p.codigo_seguimiento, p.dni, p.estado, p.creado_en, p.observacion_admin, c.nombre AS ciclo_nombre')
            ->join('ciclos c', 'c.id_ciclo = p.id_ciclo')
            ->where([
                'p.codigo_seguimiento' => $codigo,
                'p.dni'                => $dni,
            ])
            ->get()->getRowArray();

        $cuotas = [];
        if ($row) {
            $this->autorizarConstanciaEnSesion((string) $row['codigo_seguimiento'], (string) $row['dni']);
            $cuotas = $db->table('preinscripcion_pagos')
                ->where('id_preinscripcion', (int) $row['id_preinscripcion'])
                ->orderBy('numero_cuota', 'ASC')
                ->get()->getResultArray();
        }

        return view('publico/estado_inscripcion', [
            'resultado'         => $row ?: null,
            'cuotas'            => $cuotas,
            'consultado'        => true,
            'codigo_consultado' => $codigo,
            'dni_consultado'    => $dni,
        ]);
    }

    /**
     * Reporte posterior de comprobante de pago desde /inscripcion/estado (Cuota 1 o Cuota 2).
     */
    public function reportarPago()
    {
        $throttler = Services::throttler();
        $claveIp   = 'preinscripcion_pago_' . md5((string) $this->request->getIPAddress());
        if ($throttler->check($claveIp, 20, 600) === false) {
            return redirect()->to('/inscripcion/estado')
                ->with('error', 'Has realizado demasiados envíos recientes. Espera unos minutos e intenta nuevamente.');
        }

        $codigo      = strtoupper(trim((string) $this->request->getPost('codigo_seguimiento')));
        $numeroCuota = (int) ($this->request->getPost('numero_cuota') ?? 0);

        if ($codigo === '' || !$this->tieneConstanciaAutorizada($codigo)) {
            return redirect()->to('/inscripcion/estado')
                ->with('error', 'Tu sesión de consulta expiró o no está autorizada. Vuelve a consultar tu código y documento.');
        }

        $numeroOperacion = $this->normalizarOperacion((string) $this->request->getPost('numero_operacion'));
        $fechaPago       = trim((string) $this->request->getPost('fecha_pago'));

        if (!preg_match('/^[A-Z0-9]{4,60}$/', $numeroOperacion)) {
            return redirect()->to('/inscripcion/estado')
                ->with('estado_codigo_refresco', $codigo)
                ->with('error', 'El número de operación debe tener entre 4 y 60 caracteres alfanuméricos.');
        }

        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaPago) || $fechaPago > date('Y-m-d')) {
            return redirect()->to('/inscripcion/estado')
                ->with('estado_codigo_refresco', $codigo)
                ->with('error', 'Ingresa una fecha de pago válida que no sea futura.');
        }

        $archivoVoucher = $this->request->getFile('voucher');
        $valV           = $this->validarArchivoSubido($archivoVoucher, self::MIME_DOCUMENTOS, true, 'comprobante de pago');
        if (!$valV['ok']) {
            return redirect()->to('/inscripcion/estado')
                ->with('estado_codigo_refresco', $codigo)
                ->with('error', $valV['error']);
        }

        $db  = Database::connect();
        $pre = $db->table('preinscripciones')
            ->where('codigo_seguimiento', $codigo)
            ->get()->getRowArray();

        if (!$pre) {
            return redirect()->to('/inscripcion/estado')->with('error', 'Solicitud no encontrada.');
        }

        $idPre  = (int) $pre['id_preinscripcion'];
        $estPre = (string) $pre['estado'];

        $cuota = $db->table('preinscripcion_pagos')
            ->where(['id_preinscripcion' => $idPre, 'numero_cuota' => $numeroCuota])
            ->get()->getRowArray();

        if (!$cuota) {
            return redirect()->to('/inscripcion/estado')
                ->with('estado_codigo_refresco', $codigo)
                ->with('error', 'La cuota seleccionada no existe.');
        }

        $estCuota = (string) $cuota['estado'];
        $habilitada = false;
        if ($numeroCuota === 1) {
            $habilitada = in_array($estCuota, ['por_pagar', 'observado', 'rechazado'], true)
                && in_array($estPre, ['por_pagar', 'observada'], true);
        } elseif ($numeroCuota === 2) {
            $habilitada = ($estPre === 'aprobada')
                && in_array($estCuota, ['por_pagar', 'observado', 'rechazado'], true);
        }

        if (!$habilitada) {
            return redirect()->to('/inscripcion/estado')
                ->with('estado_codigo_refresco', $codigo)
                ->with('error', 'Esta cuota no admite reporte de comprobante en su estado actual.');
        }

        // Bloqueo de número de operación normalizado duplicado (excluyendo esta misma cuota/preinscripción si reenvía observada)
        if ($this->operacionEnUso($numeroOperacion, $db, $idPre, (int) $cuota['id_pago'])) {
            return redirect()->to('/inscripcion/estado')
                ->with('estado_codigo_refresco', $codigo)
                ->with('error', 'El número de operación ingresado ya se encuentra registrado en otra solicitud o cuota vigente.');
        }

        try {
            $gVou = $this->guardarArchivoPrivado($archivoVoucher, 'vouchers', (string) $valV['ext']);
        } catch (\Throwable $e) {
            return redirect()->to('/inscripcion/estado')
                ->with('estado_codigo_refresco', $codigo)
                ->with('error', 'No se pudo almacenar el comprobante de pago. Intenta nuevamente.');
        }

        $voucherOrig = mb_substr((string) $archivoVoucher->getClientName(), 0, 255, 'UTF-8');

        $db->transBegin();
        try {
            $db->table('preinscripcion_pagos')
                ->where('id_pago', (int) $cuota['id_pago'])
                ->update([
                    'numero_operacion'        => $numeroOperacion,
                    'fecha_pago'              => $fechaPago,
                    'voucher_ruta'            => $gVou['rel'],
                    'voucher_nombre_original' => $voucherOrig,
                    'voucher_mime'            => $valV['mime'],
                    'estado'                  => 'en_revision',
                    'observacion'             => null,
                ]);

            if ($numeroCuota === 1) {
                $db->table('preinscripciones')
                    ->where('id_preinscripcion', $idPre)
                    ->update([
                        'numero_operacion'        => $numeroOperacion,
                        'fecha_pago'              => $fechaPago,
                        'monto_pagado'            => (float) $cuota['monto'],
                        'voucher_ruta'            => $gVou['rel'],
                        'voucher_nombre_original' => $voucherOrig,
                        'voucher_mime'            => $valV['mime'],
                        'estado'                  => 'pendiente',
                        'observacion_admin'       => null,
                    ]);
            }

            $db->transCommit();
        } catch (\Throwable $e) {
            if ($db->transDepth > 0) {
                $db->transRollback();
            }
            $this->eliminarArchivos([$gVou['abs']]);

            $msg = str_contains(strtolower($e->getMessage()), 'uk_pre_operacion_activa')
                ? 'El número de operación ingresado ya se encuentra registrado en otra solicitud vigente.'
                : 'No se pudo registrar el comprobante de pago.';

            return redirect()->to('/inscripcion/estado')
                ->with('estado_codigo_refresco', $codigo)
                ->with('error', $msg);
        }

        return redirect()->to('/inscripcion/estado')
            ->with('estado_codigo_refresco', $codigo)
            ->with('mensaje', "Comprobante de {$cuota['concepto']} registrado correctamente (Op. {$numeroOperacion}). Quedó en revisión administrativa.");
    }

    /**
     * Constancia imprimible de inscripción — accesible SOLO con sesión autorizada.
     */
    public function constancia(string $codigoSeguimiento)
    {
        $codigo = strtoupper(trim($codigoSeguimiento));
        if ($codigo === '' || !$this->tieneConstanciaAutorizada($codigo)) {
            return $this->response->setStatusCode(403)->setBody(
                '<!DOCTYPE html><html lang="es"><head><meta charset="UTF-8"><title>Acceso restringido</title>'
                . '<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"></head>'
                . '<body class="bg-light d-flex align-items-center justify-content-center min-vh-100 p-4">'
                . '<div class="card border-0 shadow-sm p-4 text-center" style="max-width:440px;">'
                . '<h1 class="h5 fw-bold text-danger mb-2">Acceso no autorizado a la constancia</h1>'
                . '<p class="text-muted small mb-3">Por privacidad, debes consultar tu estado con tu código de seguimiento y número de documento para abrir tu constancia.</p>'
                . '<a href="' . esc(base_url('inscripcion/estado')) . '" class="btn btn-primary btn-sm fw-semibold">Ir a Consultar estado</a>'
                . '</div></body></html>'
            );
        }

        $db  = Database::connect();
        $row = $db->table('preinscripciones p')
            ->select('
                p.*,
                c.nombre AS ciclo_nombre,
                c.tipo AS ciclo_tipo,
                g.nombre AS grupo_nombre,
                s.nombre AS sede_nombre,
                s.direccion AS sede_direccion,
                om.horario_texto AS oferta_horario,
                cr1.nombre AS carrera_1_nombre,
                cr2.nombre AS carrera_2_nombre
            ')
            ->join('ciclos c', 'c.id_ciclo = p.id_ciclo')
            ->join('grupos_ciclo g', 'g.id_grupo = p.id_grupo', 'left')
            ->join('sedes s', 's.id_sede = p.id_sede')
            ->join('oferta_matricula om', 'om.id_oferta = p.id_oferta', 'left')
            ->join('carreras_referenciales cr1', 'cr1.id_carrera = p.id_carrera_objetivo')
            ->join('carreras_referenciales cr2', 'cr2.id_carrera = p.id_carrera_segunda_opcion', 'left')
            ->where('p.codigo_seguimiento', $codigo)
            ->get()->getRowArray();

        if (!$row) {
            return $this->response->setStatusCode(404)->setBody('Constancia no encontrada.');
        }

        $cuotas = $db->table('preinscripcion_pagos')
            ->where('id_preinscripcion', (int) $row['id_preinscripcion'])
            ->orderBy('numero_cuota', 'ASC')
            ->get()->getResultArray();

        return view('publico/constancia_inscripcion', [
            'pre'    => $row,
            'cuotas' => $cuotas,
        ]);
    }

    /**
     * Sirve la foto carné de la constancia únicamente bajo la misma sesión autorizada.
     */
    public function constanciaFoto(string $codigoSeguimiento)
    {
        $codigo = strtoupper(trim($codigoSeguimiento));
        if ($codigo === '' || !$this->tieneConstanciaAutorizada($codigo)) {
            return $this->response->setStatusCode(403)->setBody('Acceso no autorizado.');
        }

        $db  = Database::connect();
        $row = $db->table('preinscripciones')
            ->select('foto_ruta, foto_mime')
            ->where('codigo_seguimiento', $codigo)
            ->get()->getRowArray();

        if (!$row || empty($row['foto_ruta'])) {
            return $this->response->setStatusCode(404)->setBody('Foto no disponible.');
        }

        $baseFotos = realpath(WRITEPATH . 'uploads' . DIRECTORY_SEPARATOR . 'fotos');
        $rutaRel   = ltrim(str_replace(['/', '\\'], DIRECTORY_SEPARATOR, (string) $row['foto_ruta']), DIRECTORY_SEPARATOR);
        $rutaAbs   = realpath(WRITEPATH . $rutaRel);

        if (
            $baseFotos === false
            || $rutaAbs === false
            || !str_starts_with($rutaAbs, $baseFotos . DIRECTORY_SEPARATOR)
            || !is_file($rutaAbs)
            || !is_readable($rutaAbs)
        ) {
            return $this->response->setStatusCode(404)->setBody('Archivo de foto no encontrado.');
        }

        $mimeReal = '';
        $finfo    = finfo_open(FILEINFO_MIME_TYPE);
        if ($finfo !== false) {
            $mimeReal = (string) finfo_file($finfo, $rutaAbs);
            finfo_close($finfo);
        }
        if (!array_key_exists($mimeReal, self::MIME_FOTOS)) {
            return $this->response->setStatusCode(403)->setBody('Tipo de archivo no permitido.');
        }

        return $this->response
            ->setHeader('Content-Type', $mimeReal)
            ->setHeader('Content-Disposition', 'inline; filename="foto_postulante.' . self::MIME_FOTOS[$mimeReal] . '"')
            ->setHeader('X-Content-Type-Options', 'nosniff')
            ->setHeader('Cache-Control', 'private, no-store, max-age=0')
            ->setBody((string) file_get_contents($rutaAbs));
    }

    // =========================================================================
    // HELPERS PRIVADOS
    // =========================================================================

    /**
     * Devuelve todas las ofertas activas cuya ventana pública esté abierta hoy (America/Lima).
     *
     * @return list<array<string,mixed>>
     */
    private function obtenerOfertasPublicasAbiertas(BaseConnection $db): array
    {
        $hoy = date('Y-m-d');

        return $db->query(
            "SELECT
                om.id_oferta,
                om.id_ciclo,
                c.nombre AS ciclo_nombre,
                c.tipo AS ciclo_tipo,
                c.duracion_semanas,
                c.ingreso_directo,
                om.id_grupo,
                g.nombre AS grupo_nombre,
                g.semana_actual,
                g.fecha_inicio AS grupo_fecha_inicio,
                om.id_sede,
                s.nombre AS sede_nombre,
                om.modalidad,
                om.turno,
                om.horario_texto,
                om.cuota_1,
                om.fecha_venc_1,
                om.cuota_2,
                om.fecha_venc_2
             FROM oferta_matricula om
             INNER JOIN ciclos c ON c.id_ciclo = om.id_ciclo AND c.activo = 1
             INNER JOIN grupos_ciclo g ON g.id_grupo = om.id_grupo
                AND g.activo = 1
                AND g.matricula_abierta = 1
                AND (g.fecha_inicio_matricula IS NULL OR g.fecha_inicio_matricula <= ?)
                AND (g.fecha_fin_matricula IS NULL OR g.fecha_fin_matricula >= ?)
             INNER JOIN sedes s ON s.id_sede = om.id_sede AND s.activo = 1
             WHERE om.activo = 1
             ORDER BY
                FIELD(c.tipo, 'Regular', 'Reforzamiento', 'Intensivo'),
                c.id_ciclo ASC,
                s.id_sede ASC,
                g.semana_actual ASC,
                g.fecha_inicio DESC,
                g.id_grupo DESC,
                om.modalidad ASC,
                om.turno ASC",
            [$hoy, $hoy]
        )->getResultArray();
    }

    private function obtenerOfertaPublicaPorId(int $idOferta, BaseConnection $db): ?array
    {
        if ($idOferta <= 0) {
            return null;
        }
        $hoy = date('Y-m-d');

        $row = $db->query(
            "SELECT
                om.*,
                c.nombre AS ciclo_nombre,
                g.nombre AS grupo_nombre,
                s.nombre AS sede_nombre
             FROM oferta_matricula om
             INNER JOIN ciclos c ON c.id_ciclo = om.id_ciclo AND c.activo = 1
             INNER JOIN grupos_ciclo g ON g.id_grupo = om.id_grupo
                AND g.activo = 1
                AND g.matricula_abierta = 1
                AND (g.fecha_inicio_matricula IS NULL OR g.fecha_inicio_matricula <= ?)
                AND (g.fecha_fin_matricula IS NULL OR g.fecha_fin_matricula >= ?)
             INNER JOIN sedes s ON s.id_sede = om.id_sede AND s.activo = 1
             WHERE om.id_oferta = ?
               AND om.activo = 1
             LIMIT 1",
            [$hoy, $hoy, $idOferta]
        )->getRowArray();

        return $row ?: null;
    }

    private function validarDocumento(string $tipo, string $numero): bool
    {
        return match ($tipo) {
            'DNI'       => (bool) preg_match('/^\d{8}$/', $numero),
            'CE'        => (bool) preg_match('/^[A-Z0-9]{9,12}$/', $numero),
            'PASAPORTE' => (bool) preg_match('/^[A-Z0-9]{6,12}$/', $numero),
            default     => false,
        };
    }

    private function calcularEdadLima(string $fechaNac): ?int
    {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaNac)) {
            return null;
        }
        try {
            $tz  = new DateTimeZone('America/Lima');
            $nac = DateTimeImmutable::createFromFormat('!Y-m-d', $fechaNac, $tz);
            if (!$nac || $nac->format('Y-m-d') !== $fechaNac) {
                return null;
            }
            $hoy = new DateTimeImmutable('today', $tz);
            if ($nac > $hoy) {
                return null;
            }
            return (int) $nac->diff($hoy)->y;
        } catch (\Throwable $e) {
            return null;
        }
    }

    private function normalizarOperacion(string $raw): string
    {
        return strtoupper(preg_replace('/[\s\-]+/', '', trim($raw)) ?? '');
    }

    private function operacionEnUso(
        string $numeroOperacion,
        BaseConnection $db,
        int $excluirIdPre = 0,
        int $excluirIdPago = 0
    ): bool {
        $bPre = $db->table('preinscripciones')
            ->where('numero_operacion_activo', $numeroOperacion);
        if ($excluirIdPre > 0) {
            $bPre->where('id_preinscripcion !=', $excluirIdPre);
        }
        if ($bPre->countAllResults() > 0) {
            return true;
        }

        $bPag = $db->table('preinscripcion_pagos')
            ->where('numero_operacion', $numeroOperacion)
            ->whereIn('estado', ['en_revision', 'pagado', 'observado']);
        if ($excluirIdPago > 0) {
            $bPag->where('id_pago !=', $excluirIdPago);
        }

        return $bPag->countAllResults() > 0;
    }

    /**
     * @param array<string,string> $mimesPermitidos
     * @return array{ok:bool, presente:bool, mime:?string, ext:?string, error:?string}
     */
    private function validarArchivoSubido(
        ?UploadedFile $archivo,
        array $mimesPermitidos,
        bool $obligatorio,
        string $etiqueta
    ): array {
        if (!$archivo || $archivo->getError() === UPLOAD_ERR_NO_FILE) {
            if ($obligatorio) {
                return ['ok' => false, 'presente' => false, 'mime' => null, 'ext' => null, 'error' => "Debes adjuntar el archivo de {$etiqueta} (máx. 5 MB)."];
            }
            return ['ok' => true, 'presente' => false, 'mime' => null, 'ext' => null, 'error' => null];
        }

        if (!$archivo->isValid() || $archivo->hasMoved()) {
            return ['ok' => false, 'presente' => false, 'mime' => null, 'ext' => null, 'error' => "El archivo de {$etiqueta} no se cargó correctamente."];
        }

        if ($archivo->getSize() <= 0 || $archivo->getSize() > self::MAX_ARCHIVO_BYTES) {
            return ['ok' => false, 'presente' => false, 'mime' => null, 'ext' => null, 'error' => "El archivo de {$etiqueta} no debe superar los 5 MB."];
        }

        $rutaTemp = $archivo->getTempName();
        $mimeReal = '';
        if (is_file($rutaTemp)) {
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            if ($finfo !== false) {
                $mimeReal = (string) finfo_file($finfo, $rutaTemp);
                finfo_close($finfo);
            }
        }

        if (!array_key_exists($mimeReal, $mimesPermitidos)) {
            $permitidosTxt = implode(', ', array_unique(array_map('strtoupper', array_values($mimesPermitidos))));
            return ['ok' => false, 'presente' => false, 'mime' => null, 'ext' => null, 'error' => "Formato de {$etiqueta} no permitido. Usa únicamente {$permitidosTxt}."];
        }

        return [
            'ok'       => true,
            'presente' => true,
            'mime'     => $mimeReal,
            'ext'      => $mimesPermitidos[$mimeReal],
            'error'    => null,
        ];
    }

    /**
     * @return array{rel:string, abs:string}
     */
    private function guardarArchivoPrivado(UploadedFile $archivo, string $carpeta, string $extSegura): array
    {
        $subDirRel = 'uploads/' . $carpeta . '/' . date('Y') . '/' . date('m');
        $dirAbs    = WRITEPATH . str_replace('/', DIRECTORY_SEPARATOR, $subDirRel);
        if (!is_dir($dirAbs) && !mkdir($dirAbs, 0755, true) && !is_dir($dirAbs)) {
            throw new \RuntimeException("No se pudo crear el directorio {$carpeta}.");
        }

        $nombreSeguro = bin2hex(random_bytes(16)) . '.' . $extSegura;
        $archivo->move($dirAbs, $nombreSeguro);

        $rutaAbs = $dirAbs . DIRECTORY_SEPARATOR . $nombreSeguro;
        if (!is_file($rutaAbs)) {
            throw new \RuntimeException("No se pudo guardar el archivo en {$carpeta}.");
        }

        return [
            'rel' => $subDirRel . '/' . $nombreSeguro,
            'abs' => $rutaAbs,
        ];
    }

    /**
     * @param list<string> $rutasAbs
     */
    private function eliminarArchivos(array $rutasAbs): void
    {
        foreach ($rutasAbs as $ruta) {
            if ($ruta !== '' && is_file($ruta)) {
                @unlink($ruta);
            }
        }
    }

    private function autorizarConstanciaEnSesion(string $codigoSeguimiento, string $dni): void
    {
        $mapa = session()->get('constancias_autorizadas');
        if (!is_array($mapa)) {
            $mapa = [];
        }
        $mapa[strtoupper(trim($codigoSeguimiento))] = [
            'dni' => strtoupper(trim($dni)),
            'ts'  => time(),
        ];
        session()->set('constancias_autorizadas', $mapa);
    }

    private function tieneConstanciaAutorizada(string $codigoSeguimiento): bool
    {
        $mapa = session()->get('constancias_autorizadas');
        return is_array($mapa) && isset($mapa[strtoupper(trim($codigoSeguimiento))]);
    }

    private function cargarResumenEstadoAutorizado(string $codigo, BaseConnection $db): ?array
    {
        $row = $db->table('preinscripciones p')
            ->select('p.id_preinscripcion, p.codigo_seguimiento, p.dni, p.estado, p.creado_en, p.observacion_admin, c.nombre AS ciclo_nombre')
            ->join('ciclos c', 'c.id_ciclo = p.id_ciclo')
            ->where('p.codigo_seguimiento', strtoupper(trim($codigo)))
            ->get()->getRowArray();

        if (!$row) {
            return null;
        }

        $cuotas = $db->table('preinscripcion_pagos')
            ->where('id_preinscripcion', (int) $row['id_preinscripcion'])
            ->orderBy('numero_cuota', 'ASC')
            ->get()->getResultArray();

        return ['resultado' => $row, 'cuotas' => $cuotas];
    }

    private function generarCodigoSeguimiento(BaseConnection $db): string
    {
        $prefijo = 'PRE-' . date('y') . '-';
        $rowMax  = $db->query(
            "SELECT MAX(CAST(SUBSTRING(codigo_seguimiento, 8) AS UNSIGNED)) AS max_corr
             FROM preinscripciones
             WHERE codigo_seguimiento LIKE ?
               AND codigo_seguimiento REGEXP '^PRE-[0-9]{2}-[0-9]{5,}$'",
            [$prefijo . '%']
        )->getRowArray();

        $siguiente = ((int) ($rowMax['max_corr'] ?? 0)) + 1;
        while (true) {
            $candidato = $prefijo . str_pad((string) $siguiente, 5, '0', STR_PAD_LEFT);
            $existe    = $db->table('preinscripciones')->where('codigo_seguimiento', $candidato)->countAllResults();
            if ($existe === 0) {
                return $candidato;
            }
            $siguiente++;
        }
    }
}
