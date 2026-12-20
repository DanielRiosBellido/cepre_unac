<?php

namespace App\Controllers\Estudiante;

use App\Controllers\BaseController;
use App\Libraries\ArchivoPrivadoService;
use App\Libraries\BarcodeService;
use App\Libraries\ColaCorreoService;
use App\Libraries\EstudianteCicloService;
use CodeIgniter\Database\BaseConnection;
use Config\Database;
use DateTimeImmutable;
use DateTimeZone;

class PerfilController extends BaseController
{
    private const COOLDOWN_OTP_SEGUNDOS = 60;
    private const MAX_OTP_POR_HORA      = 5;
    private const MAX_INTENTOS_OTP      = 5;
    private const VIGENCIA_OTP_MINUTOS  = 15;

    public function index()
    {
        $db        = Database::connect();
        $idUsuario = (int) session()->get('id_usuario');

        $usuario = $db->table('usuarios')
            ->where(['id_usuario' => $idUsuario, 'id_rol' => 3])
            ->get()->getRowArray();

        if (!$usuario) {
            return redirect()->to('/estudiante/dashboard')->with('error', 'No se encontró tu perfil de estudiante.');
        }

        $cicloService     = new EstudianteCicloService();
        $contexto         = $cicloService->resolverContexto($idUsuario, $db);
        $tieneCicloActivo = $this->tieneMatriculaEnCicloActivo($contexto['matriculas']);
        $soloLectura      = !$tieneCicloActivo;

        // Solicitud OTP pendiente más reciente (sin exponer jamás el código)
        $otpPendiente = $db->table('cambio_correo_codigos')
            ->select('id, nuevo_correo, expira_en, intentos, creado_en')
            ->where('id_usuario', $idUsuario)
            ->where('usado_en IS NULL', null, false)
            ->where('expira_en >=', date('Y-m-d H:i:s'))
            ->orderBy('id', 'DESC')
            ->limit(1)
            ->get()->getRowArray();

        $edadLima    = $this->calcularEdadLima((string) ($usuario['fecha_nacimiento'] ?? ''));
        $esMenorEdad = ($edadLima !== null && $edadLima < 18);

        return view('estudiante/perfil', [
            'usuario'           => $usuario,
            'matricula'         => $contexto['matricula'],
            'matriculas'        => $contexto['matriculas'],
            'solo_lectura'      => $soloLectura,
            'otp_pendiente'     => $otpPendiente ?: null,
            'es_menor_edad'     => $esMenorEdad,
            'edad_actual'       => $edadLima,
            'max_intentos_otp'  => self::MAX_INTENTOS_OTP,
        ]);
    }

    public function actualizar()
    {
        $db        = Database::connect();
        $idUsuario = (int) session()->get('id_usuario');

        $usuario = $db->table('usuarios')
            ->where(['id_usuario' => $idUsuario, 'id_rol' => 3])
            ->get()->getRowArray();

        if (!$usuario) {
            return $this->response->setStatusCode(403)->setBody('Usuario no autorizado.');
        }

        // Bloquear escritura con HTTP 403 si no tiene matrícula en ningún ciclo activo
        if (!$this->usuarioTieneCicloActivo($idUsuario, $db)) {
            return $this->response->setStatusCode(403)->setBody('Tu cuenta está en modo solo lectura (sin matrícula en ciclo activo).');
        }

        // Rechazar explícitamente cualquier intento de alterar identidad, correo o foto verificada
        $camposBloqueados = [
            'codigo_usuario'  => (string) ($usuario['codigo_usuario'] ?? ''),
            'tipo_documento'  => (string) ($usuario['tipo_documento'] ?? 'DNI'),
            'dni'             => (string) ($usuario['dni'] ?? ''),
            'nombres'         => (string) ($usuario['nombres'] ?? ''),
            'apellidos'       => (string) ($usuario['apellidos'] ?? ''),
            'email'           => (string) ($usuario['email'] ?? ''),
            'correo'          => (string) ($usuario['email'] ?? ''),
            'foto_verificada' => (string) ($usuario['foto_verificada'] ?? '0'),
        ];
        foreach ($camposBloqueados as $campo => $valorActual) {
            $enviado = $this->request->getPost($campo);
            if ($enviado !== null && trim((string) $enviado) !== '' && strcasecmp(trim((string) $enviado), trim($valorActual)) !== 0) {
                return redirect()->to('/estudiante/perfil')
                    ->with('error', 'No está permitido modificar datos de identidad, correo electrónico o estado de verificación desde este formulario.');
            }
        }

        $fotoVerificada = ((int) ($usuario['foto_verificada'] ?? 0) === 1);
        $archivoFoto    = $this->request->getFile('foto');
        $intentoSubirFoto = ($archivoFoto !== null && $archivoFoto->getError() !== UPLOAD_ERR_NO_FILE);

        if ($fotoVerificada && $intentoSubirFoto) {
            return redirect()->to('/estudiante/perfil')
                ->with('error', 'Tu foto carné ya fue verificada por Administración y no puede ser reemplazada. Solicita el cambio en secretaría.');
        }

        $telefono         = trim((string) $this->request->getPost('telefono')) ?: null;
        $lugarNacimiento  = trim((string) $this->request->getPost('lugar_nacimiento')) ?: null;
        $domicilio        = trim((string) $this->request->getPost('domicilio')) ?: null;
        $colegio          = trim((string) $this->request->getPost('colegio_procedencia')) ?: null;
        $tipoColegio      = trim((string) $this->request->getPost('tipo_colegio')) ?: null;
        $anioRaw          = trim((string) $this->request->getPost('anio_egreso'));
        $anioEgreso       = ($anioRaw !== '' && ctype_digit($anioRaw)) ? (int) $anioRaw : null;
        $vecesPreparacion = trim((string) $this->request->getPost('veces_preparacion')) ?: null;

        $apodDni = strtoupper(preg_replace('/\s+/', '', trim((string) $this->request->getPost('apoderado_dni'))) ?? '') ?: null;
        $apodApe = mb_strtoupper(trim((string) $this->request->getPost('apoderado_apellidos')), 'UTF-8') ?: null;
        $apodNom = mb_strtoupper(trim((string) $this->request->getPost('apoderado_nombres')), 'UTF-8') ?: null;
        $apodTel = trim((string) $this->request->getPost('apoderado_telefono')) ?: null;
        $apodCor = strtolower(trim((string) $this->request->getPost('apoderado_correo'))) ?: null;

        if ($tipoColegio !== null && !in_array($tipoColegio, ['Nacional', 'Particular'], true)) {
            return redirect()->to('/estudiante/perfil')->withInput()->with('error', 'Tipo de colegio no válido.');
        }
        $anioMax = (int) date('Y') + 1;
        if ($anioEgreso !== null && ($anioEgreso < 1970 || $anioEgreso > $anioMax)) {
            return redirect()->to('/estudiante/perfil')->withInput()->with('error', "El año de egreso debe estar entre 1970 y {$anioMax}.");
        }

        // Apoderado obligatorio si el estudiante es menor de 18 años en hora America/Lima
        $edad = $this->calcularEdadLima((string) ($usuario['fecha_nacimiento'] ?? ''));
        if ($edad !== null && $edad < 18) {
            if ($apodDni === null || !preg_match('/^[A-Z0-9]{6,15}$/', $apodDni)
                || $apodApe === null || $apodNom === null
                || $apodTel === null || $apodCor === null
                || !filter_var($apodCor, FILTER_VALIDATE_EMAIL)
            ) {
                return redirect()->to('/estudiante/perfil')->withInput()
                    ->with('error', 'Por ser menor de 18 años, todos los datos del apoderado (documento, apellidos, nombres, teléfono y correo válido) son obligatorios.');
            }
        } elseif ($apodCor !== null && !filter_var($apodCor, FILTER_VALIDATE_EMAIL)) {
            return redirect()->to('/estudiante/perfil')->withInput()->with('error', 'El correo del apoderado no tiene un formato válido.');
        }

        $updateData = [
            'telefono'            => $telefono !== null ? mb_substr($telefono, 0, 30, 'UTF-8') : null,
            'lugar_nacimiento'    => $lugarNacimiento !== null ? mb_substr($lugarNacimiento, 0, 120, 'UTF-8') : null,
            'domicilio'           => $domicilio !== null ? mb_substr($domicilio, 0, 255, 'UTF-8') : null,
            'colegio_procedencia' => $colegio !== null ? mb_substr($colegio, 0, 160, 'UTF-8') : null,
            'tipo_colegio'        => $tipoColegio,
            'anio_egreso'         => $anioEgreso,
            'veces_preparacion'   => $vecesPreparacion !== null ? mb_substr($vecesPreparacion, 0, 40, 'UTF-8') : null,
            'apoderado_dni'       => $apodDni !== null ? mb_substr($apodDni, 0, 15, 'UTF-8') : null,
            'apoderado_apellidos' => $apodApe !== null ? mb_substr($apodApe, 0, 120, 'UTF-8') : null,
            'apoderado_nombres'   => $apodNom !== null ? mb_substr($apodNom, 0, 120, 'UTF-8') : null,
            'apoderado_telefono'  => $apodTel !== null ? mb_substr($apodTel, 0, 30, 'UTF-8') : null,
            'apoderado_correo'    => $apodCor !== null ? mb_substr($apodCor, 0, 190, 'UTF-8') : null,
        ];

        $archSvc      = new ArchivoPrivadoService();
        $fotoAnterior = !empty($usuario['foto_path']) ? (string) $usuario['foto_path'] : null;
        $fotoNueva    = null;

        if (!$fotoVerificada && $intentoSubirFoto) {
            $resFoto = $archSvc->guardarFoto($archivoFoto, true);
            if (!$resFoto['ok']) {
                return redirect()->to('/estudiante/perfil')->withInput()->with('error', $resFoto['error']);
            }
            $fotoNueva               = $resFoto['ruta'];
            $updateData['foto_path'] = $fotoNueva;
        }

        $db->table('usuarios')->where('id_usuario', $idUsuario)->update($updateData);

        if ($fotoNueva !== null && $fotoAnterior !== null && $fotoAnterior !== $fotoNueva) {
            $archSvc->eliminarSiNoReferenciado($fotoAnterior, $db);
        }

        return redirect()->to('/estudiante/perfil')->with('mensaje', 'Tu perfil fue actualizado correctamente.');
    }

    /**
     * Paso 1 de cambio de correo por OTP: valida contraseña actual, unicidad, cooldown 60s y tope 5/hora.
     */
    public function solicitarCambioCorreo()
    {
        $db        = Database::connect();
        $idUsuario = (int) session()->get('id_usuario');

        if (!$this->usuarioTieneCicloActivo($idUsuario, $db)) {
            return $this->response->setStatusCode(403)->setBody('Tu cuenta está en modo solo lectura (sin matrícula en ciclo activo).');
        }

        $usuario = $db->table('usuarios')
            ->where(['id_usuario' => $idUsuario, 'id_rol' => 3, 'estado' => 1])
            ->get()->getRowArray();

        if (!$usuario) {
            return $this->response->setStatusCode(403)->setBody('Cuenta no válida.');
        }

        $passwordActual = (string) $this->request->getPost('password_actual');
        $nuevoCorreo    = strtolower(trim((string) $this->request->getPost('nuevo_correo')));
        $correoActual   = strtolower(trim((string) ($usuario['email'] ?? '')));

        if ($passwordActual === '' || !password_verify($passwordActual, (string) $usuario['password_hash'])) {
            return redirect()->to('/estudiante/perfil')
                ->with('error_correo', 'La contraseña actual no es correcta.');
        }

        if ($nuevoCorreo === '' || !filter_var($nuevoCorreo, FILTER_VALIDATE_EMAIL) || mb_strlen($nuevoCorreo, 'UTF-8') > 190) {
            return redirect()->to('/estudiante/perfil')
                ->with('error_correo', 'Ingresa un correo electrónico válido.');
        }

        if ($nuevoCorreo === $correoActual) {
            return redirect()->to('/estudiante/perfil')
                ->with('error_correo', 'El nuevo correo debe ser distinto a tu correo actual.');
        }

        // Unicidad en usuarios con mensaje genérico exacto
        $dup = $db->query(
            'SELECT COUNT(*) AS c FROM usuarios WHERE LOWER(email) = ? AND id_usuario <> ?',
            [$nuevoCorreo, $idUsuario]
        )->getRowArray();
        if ((int) ($dup['c'] ?? 0) > 0) {
            return redirect()->to('/estudiante/perfil')
                ->with('error_correo', 'Ese correo no está disponible.');
        }

        $ahoraTs = time();
        $ahora   = date('Y-m-d H:i:s', $ahoraTs);

        // Cooldown 60 segundos entre solicitudes por usuario
        $ultimoOtp = $db->table('cambio_correo_codigos')
            ->select('creado_en')
            ->where('id_usuario', $idUsuario)
            ->orderBy('id', 'DESC')
            ->limit(1)
            ->get()->getRowArray();

        if ($ultimoOtp && !empty($ultimoOtp['creado_en'])) {
            $diffSeg = $ahoraTs - strtotime((string) $ultimoOtp['creado_en']);
            if ($diffSeg >= 0 && $diffSeg < self::COOLDOWN_OTP_SEGUNDOS) {
                $restantes = self::COOLDOWN_OTP_SEGUNDOS - $diffSeg;
                return redirect()->to('/estudiante/perfil')
                    ->with('error_correo', "Debes esperar {$restantes} segundos antes de solicitar otro código de verificación.");
            }
        }

        // Tope de 5 solicitudes por hora por usuario
        $haceUnaHora = date('Y-m-d H:i:s', $ahoraTs - 3600);
        $conteoHora  = $db->table('cambio_correo_codigos')
            ->where('id_usuario', $idUsuario)
            ->where('creado_en >=', $haceUnaHora)
            ->countAllResults();

        if ($conteoHora >= self::MAX_OTP_POR_HORA) {
            return redirect()->to('/estudiante/perfil')
                ->with('error_correo', 'Has alcanzado el límite de 5 solicitudes de cambio de correo por hora. Intenta más tarde.');
        }

        // Generar OTP numérico de 6 dígitos con CSPRNG y guardar SOLO password_hash()
        $codigoOtp  = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $codigoHash = password_hash($codigoOtp, PASSWORD_DEFAULT);
        $expiraEn   = date('Y-m-d H:i:s', $ahoraTs + (self::VIGENCIA_OTP_MINUTOS * 60));

        $idCorreo = null;
        $db->transBegin();
        try {
            // Invalidar solicitudes previas sin usar del usuario
            $db->table('cambio_correo_codigos')
                ->where('id_usuario', $idUsuario)
                ->where('usado_en IS NULL', null, false)
                ->update(['usado_en' => $ahora]);

            $db->table('cambio_correo_codigos')->insert([
                'id_usuario'      => $idUsuario,
                'correo_anterior' => $correoActual !== '' ? $correoActual : null,
                'nuevo_correo'    => $nuevoCorreo,
                'codigo_hash'     => $codigoHash,
                'expira_en'       => $expiraEn,
                'intentos'        => 0,
                'usado_en'        => null,
                'creado_en'       => $ahora,
            ]);

            $nombreCompleto = trim((string) $usuario['nombres'] . ' ' . (string) $usuario['apellidos']);
            $cola           = new ColaCorreoService();
            $idCorreo       = $cola->encolarCodigoCambioCorreo($nuevoCorreo, $nombreCompleto, $codigoOtp, self::VIGENCIA_OTP_MINUTOS, $db);

            $db->transCommit();
        } catch (\Throwable $e) {
            if ($db->transDepth > 0) {
                $db->transRollback();
            }
            return redirect()->to('/estudiante/perfil')
                ->with('error_correo', 'No se pudo generar el código de verificación. Intenta nuevamente.');
        }

        // Intentar despacho inmediato solo si hay SMTP configurado (si falla o no hay SMTP, queda en cola)
        if ($idCorreo !== null) {
            (new ColaCorreoService())->despacharCorreoInmediato($idCorreo, $db);
        }

        return redirect()->to('/estudiante/perfil')
            ->with('mensaje_correo', "Enviamos un código de verificación de 6 dígitos a {$nuevoCorreo}. Tienes " . self::VIGENCIA_OTP_MINUTOS . ' minutos para confirmarlo.');
    }

    /**
     * Paso 2 de cambio de correo: valida el código OTP, controla 5 intentos máximos, actualiza usuarios.email y notifica al correo anterior.
     */
    public function confirmarCambioCorreo()
    {
        $db        = Database::connect();
        $idUsuario = (int) session()->get('id_usuario');

        if (!$this->usuarioTieneCicloActivo($idUsuario, $db)) {
            return $this->response->setStatusCode(403)->setBody('Tu cuenta está en modo solo lectura (sin matrícula en ciclo activo).');
        }

        $codigoIngresado = preg_replace('/\s+/', '', trim((string) $this->request->getPost('codigo_otp'))) ?? '';
        if (!preg_match('/^\d{6}$/', $codigoIngresado)) {
            return redirect()->to('/estudiante/perfil')
                ->with('error_correo', 'Ingresa el código numérico de 6 dígitos enviado a tu nuevo correo.');
        }

        $ahora = date('Y-m-d H:i:s');
        $sol   = $db->table('cambio_correo_codigos')
            ->where('id_usuario', $idUsuario)
            ->where('usado_en IS NULL', null, false)
            ->where('expira_en >=', $ahora)
            ->orderBy('id', 'DESC')
            ->limit(1)
            ->get()->getRowArray();

        if (!$sol) {
            return redirect()->to('/estudiante/perfil')
                ->with('error_correo', 'No tienes un código de verificación vigente. Solicita uno nuevo.');
        }

        $idSol = (int) $sol['id'];
        if (!password_verify($codigoIngresado, (string) $sol['codigo_hash'])) {
            $nuevosIntentos = ((int) $sol['intentos']) + 1;
            $updateFallo    = ['intentos' => $nuevosIntentos];
            if ($nuevosIntentos >= self::MAX_INTENTOS_OTP) {
                $updateFallo['usado_en'] = $ahora;
            }
            $db->table('cambio_correo_codigos')->where('id', $idSol)->update($updateFallo);

            if ($nuevosIntentos >= self::MAX_INTENTOS_OTP) {
                return redirect()->to('/estudiante/perfil')
                    ->with('error_correo', 'Código incorrecto. Se alcanzó el máximo de 5 intentos y la solicitud fue invalidada; solicita un nuevo código.');
            }

            $restantes = self::MAX_INTENTOS_OTP - $nuevosIntentos;
            return redirect()->to('/estudiante/perfil')
                ->with('error_correo', "Código incorrecto. Te quedan {$restantes} intento(s).");
        }

        // Coincidencia válida: actualizar dentro de transacción revalidando unicidad
        $nuevoCorreo    = strtolower(trim((string) $sol['nuevo_correo']));
        $correoAnterior = !empty($sol['correo_anterior']) ? (string) $sol['correo_anterior'] : null;

        $db->transBegin();
        try {
            $solLock = $db->query('SELECT * FROM cambio_correo_codigos WHERE id = ? FOR UPDATE', [$idSol])->getRowArray();
            if (!$solLock || $solLock['usado_en'] !== null || (string) $solLock['expira_en'] < $ahora) {
                $db->transRollback();
                return redirect()->to('/estudiante/perfil')->with('error_correo', 'El código ya fue utilizado o expiró.');
            }

            $dup = $db->query(
                'SELECT COUNT(*) AS c FROM usuarios WHERE LOWER(email) = ? AND id_usuario <> ? FOR UPDATE',
                [$nuevoCorreo, $idUsuario]
            )->getRowArray();
            if ((int) ($dup['c'] ?? 0) > 0) {
                $db->transRollback();
                return redirect()->to('/estudiante/perfil')->with('error_correo', 'Ese correo no está disponible.');
            }

            $usuario = $db->query('SELECT nombres, apellidos, email FROM usuarios WHERE id_usuario = ? FOR UPDATE', [$idUsuario])->getRowArray();
            if (!$usuario) {
                $db->transRollback();
                return redirect()->to('/estudiante/perfil')->with('error_correo', 'Cuenta no encontrada.');
            }

            $db->table('usuarios')->where('id_usuario', $idUsuario)->update([
                'email' => $nuevoCorreo,
            ]);

            $db->table('cambio_correo_codigos')->where('id', $idSol)->update([
                'usado_en' => $ahora,
            ]);

            // Encolar aviso breve de seguridad al correo anterior
            $nombreCompleto = trim((string) $usuario['nombres'] . ' ' . (string) $usuario['apellidos']);
            $emailPrevio    = $correoAnterior ?: (!empty($usuario['email']) ? (string) $usuario['email'] : null);
            if ($emailPrevio !== null && strtolower($emailPrevio) !== $nuevoCorreo) {
                (new ColaCorreoService())->encolarAvisoCambioCorreoAnterior($emailPrevio, $nombreCompleto, $nuevoCorreo, $db);
            }

            $db->transCommit();
        } catch (\Throwable $e) {
            if ($db->transDepth > 0) {
                $db->transRollback();
            }
            return redirect()->to('/estudiante/perfil')->with('error_correo', 'No se pudo completar el cambio de correo. Intenta nuevamente.');
        }

        if (session()->has('email')) {
            session()->set('email', $nuevoCorreo);
        }

        return redirect()->to('/estudiante/perfil')
            ->with('mensaje_correo', "Tu correo electrónico fue actualizado correctamente a {$nuevoCorreo}.");
    }

    public function cancelarCambioCorreo()
    {
        $db        = Database::connect();
        $idUsuario = (int) session()->get('id_usuario');

        if (!$this->usuarioTieneCicloActivo($idUsuario, $db)) {
            return $this->response->setStatusCode(403)->setBody('Tu cuenta está en modo solo lectura (sin matrícula en ciclo activo).');
        }

        $db->table('cambio_correo_codigos')
            ->where('id_usuario', $idUsuario)
            ->where('usado_en IS NULL', null, false)
            ->update(['usado_en' => date('Y-m-d H:i:s')]);

        return redirect()->to('/estudiante/perfil')
            ->with('mensaje_correo', 'Solicitud de cambio de correo cancelada. Puedes iniciar una nueva cuando gustes.');
    }

    /**
     * Sirve únicamente la foto o documento CONADIS del propio estudiante autenticado.
     */
    public function verArchivo(string $tipo)
    {
        $tipo = strtolower(trim($tipo));
        if (!in_array($tipo, ['foto', 'conadis'], true)) {
            return $this->response->setStatusCode(403)->setBody('Acceso no autorizado.');
        }

        // Bloquear cualquier intento de solicitar archivo de otro usuario vía query param
        if ($this->request->getGet('id') !== null || $this->request->getGet('id_usuario') !== null) {
            return $this->response->setStatusCode(403)->setBody('Acceso restringido al propio usuario.');
        }

        $idUsuario = (int) session()->get('id_usuario');
        $db        = Database::connect();
        $usuario   = $db->table('usuarios')
            ->select('codigo_usuario, foto_path, conadis_path')
            ->where(['id_usuario' => $idUsuario, 'id_rol' => 3])
            ->get()->getRowArray();

        if (!$usuario) {
            return $this->response->setStatusCode(403)->setBody('Acceso no autorizado.');
        }

        $ruta      = ($tipo === 'foto') ? ($usuario['foto_path'] ?? null) : ($usuario['conadis_path'] ?? null);
        $descargar = (bool) $this->request->getGet('descargar');
        $baseNom   = ((string) ($usuario['codigo_usuario'] ?: 'mi_' . $idUsuario)) . '_' . $tipo;

        return (new ArchivoPrivadoService())->servirArchivo(
            $ruta !== null ? (string) $ruta : null,
            $this->response,
            $baseNom,
            $descargar,
            $tipo === 'foto'
        );
    }

    /**
     * Carné CR80 vertical imprimible del estudiante autenticado.
     */
    public function verCarnet()
    {
        $db        = Database::connect();
        $idUsuario = (int) session()->get('id_usuario');

        $usuario = $db->table('usuarios')
            ->where(['id_usuario' => $idUsuario, 'id_rol' => 3])
            ->get()->getRowArray();

        if (!$usuario) {
            return redirect()->to('/estudiante/dashboard')->with('error', 'Usuario no encontrado.');
        }

        $contexto = (new EstudianteCicloService())->resolverContexto($idUsuario, $db);
        $mat      = $contexto['matricula'];
        $barcode  = new BarcodeService();

        $codigoUsuario = (string) ($usuario['codigo_usuario'] ?: $usuario['dni']);
        $modalidad     = (string) ($mat['modalidad'] ?? '');
        $salon         = $mat
            ? formatear_salon($mat['aula_nombre'] ?? '', $mat['codigo_fisico'] ?? null, $modalidad === 'Virtual')
            : 'Sin sección';

        $carnet = [
            'id_usuario'         => $idUsuario,
            'codigo_usuario'     => $codigoUsuario,
            'tipo_documento'     => (string) ($usuario['tipo_documento'] ?: 'DNI'),
            'dni'                => (string) $usuario['dni'],
            'apellidos'          => (string) $usuario['apellidos'],
            'nombres'            => (string) $usuario['nombres'],
            'foto_url'           => !empty($usuario['foto_path']) ? base_url('estudiante/archivo/foto') : '',
            'foto_verificada'    => ((int) ($usuario['foto_verificada'] ?? 0) === 1),
            'tiene_matricula'    => ($mat !== null),
            'ciclo_activo'       => ($mat !== null && (int) ($mat['ciclo_activo'] ?? 0) === 1),
            'ciclo_nombre'       => (string) ($mat['ciclo_nombre'] ?? 'Sin matrícula activa'),
            'sede_nombre'        => (string) ($mat['sede_nombre'] ?? 'Sede Central Bellavista'),
            'grupo_nombre'       => (string) ($mat['grupo_nombre'] ?? '—'),
            'salon_label'        => $salon,
            'turno'              => (string) ($mat['turno'] ?? '—'),
            'modalidad'          => $modalidad ?: '—',
            'apoderado_nombre'   => trim((string) ($usuario['apoderado_apellidos'] ?? '') . ' ' . (string) ($usuario['apoderado_nombres'] ?? '')),
            'apoderado_telefono' => (string) ($usuario['apoderado_telefono'] ?? ''),
            'fecha_emision'      => date('d/m/Y'),
            'barcode_svg'        => $barcode->generarSvgCode128B($codigoUsuario, 36, 2, false),
        ];

        return view('estudiante/carnet', [
            'carnet' => $carnet,
        ]);
    }

    /**
     * @param list<array<string,mixed>> $matriculas
     */
    private function tieneMatriculaEnCicloActivo(array $matriculas): bool
    {
        foreach ($matriculas as $m) {
            if ((int) ($m['ciclo_activo'] ?? 0) === 1) {
                return true;
            }
        }
        return false;
    }

    private function usuarioTieneCicloActivo(int $idUsuario, BaseConnection $db): bool
    {
        return $db->table('matriculas m')
            ->join('aulas a', 'a.id_aula = m.id_aula')
            ->join('ciclos c', 'c.id_ciclo = a.id_ciclo')
            ->where(['m.id_estudiante' => $idUsuario, 'c.activo' => 1])
            ->countAllResults() > 0;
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
}
