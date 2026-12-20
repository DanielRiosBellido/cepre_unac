<?php

namespace App\Libraries;

use CodeIgniter\Database\BaseConnection;
use Config\Database;
use Config\Email as EmailConfig;
use Config\Services;

class ColaCorreoService
{
    /**
     * Minutos de espera progresiva por número de intento fallido (1..5).
     */
    private const BACKOFF_MINUTOS = [
        1 => 2,
        2 => 5,
        3 => 15,
        4 => 30,
        5 => 60,
    ];

    /**
     * Tipos de correo cuyo cuerpo incluye una clave temporal que debe ocultarse al enviarse.
     */
    private const TIPOS_CON_CLAVE_TEMPORAL = [
        'bienvenida_estudiante',
        'bienvenida_docente',
        'clave_restablecida',
        'cambio_correo_otp',
    ];

    /**
     * Encola un correo en `cola_correos`. Si el destinatario no es válido, devuelve null sin error.
     */
    public function encolar(
        string $destinatario,
        ?string $nombreDestinatario,
        string $asunto,
        string $cuerpoHtml,
        ?string $cuerpoTexto = null,
        string $tipo = 'general',
        ?BaseConnection $db = null
    ): ?int {
        $emailLimpio = trim($destinatario);
        if ($emailLimpio === '' || !filter_var($emailLimpio, FILTER_VALIDATE_EMAIL)) {
            return null;
        }

        $db    = $db ?? Database::connect();
        $ahora = date('Y-m-d H:i:s');

        $db->table('cola_correos')->insert([
            'destinatario'       => mb_substr($emailLimpio, 0, 190, 'UTF-8'),
            'nombre_destinatario'=> $nombreDestinatario !== null ? mb_substr(trim($nombreDestinatario), 0, 190, 'UTF-8') : null,
            'asunto'             => mb_substr(trim($asunto), 0, 255, 'UTF-8'),
            'cuerpo_html'        => $cuerpoHtml,
            'cuerpo_texto'       => $cuerpoTexto,
            'tipo'               => mb_substr(trim($tipo) ?: 'general', 0, 50, 'UTF-8'),
            'estado'             => 'pendiente',
            'intentos'           => 0,
            'max_intentos'       => 5,
            'proximo_intento_en' => $ahora,
            'creado_en'          => $ahora,
        ]);

        return (int) $db->insertID();
    }

    /**
     * Encola correo de bienvenida con credenciales para estudiante nuevo.
     */
    public function encolarBienvenidaEstudiante(
        ?string $email,
        string $nombre,
        string $codigoUsuario,
        string $claveTemporal,
        string $cicloNombre,
        string $seccionNombre,
        ?BaseConnection $db = null
    ): ?int {
        if ($email === null || trim($email) === '') {
            return null;
        }

        $urlLogin = base_url('login');
        $asunto   = 'Bienvenido(a) a la Plataforma Virtual CEPRE-UNAC';
        $html     = $this->envolverHtml(
            'Bienvenido(a) a CEPRE-UNAC',
            '<p>Hola <strong>' . htmlspecialchars($nombre, ENT_QUOTES, 'UTF-8') . '</strong>,</p>'
            . '<p>Tu matrícula en <strong>' . htmlspecialchars($cicloNombre, ENT_QUOTES, 'UTF-8') . '</strong> (' . htmlspecialchars($seccionNombre, ENT_QUOTES, 'UTF-8') . ') fue registrada correctamente.</p>'
            . '<div style="background:#F5F5F7;border-radius:12px;padding:16px;margin:16px 0;border:1px solid #E5E7EB;">'
            . '<p style="margin:0 0 8px 0;"><strong>Código de usuario:</strong> <code style="font-size:15px;">' . htmlspecialchars($codigoUsuario, ENT_QUOTES, 'UTF-8') . '</code></p>'
            . '<p style="margin:0;"><strong>Clave temporal:</strong> <!--CLAVE_TEMP_INI--><code style="font-size:15px;">' . htmlspecialchars($claveTemporal, ENT_QUOTES, 'UTF-8') . '</code><!--CLAVE_TEMP_FIN--></p>'
            . '</div>'
            . '<p>Al ingresar por primera vez, el sistema te pedirá crear una contraseña personal.</p>'
            . '<p><a href="' . htmlspecialchars($urlLogin, ENT_QUOTES, 'UTF-8') . '" style="display:inline-block;background:#0071E3;color:#FFFFFF;text-decoration:none;padding:10px 18px;border-radius:10px;font-weight:600;">Ingresar a la plataforma</a></p>'
        );

        $texto = "Hola {$nombre},\n\n"
            . "Tu matrícula en {$cicloNombre} ({$seccionNombre}) fue registrada correctamente.\n"
            . "Código de usuario: {$codigoUsuario}\n"
            . "Clave temporal: {$claveTemporal}\n\n"
            . "Al ingresar por primera vez deberás cambiar tu contraseña.\n"
            . "Acceso: {$urlLogin}\n";

        return $this->encolar($email, $nombre, $asunto, $html, $texto, 'bienvenida_estudiante', $db);
    }

    /**
     * Encola correo de confirmación de rematrícula para estudiante recurrente (conserva clave actual).
     */
    public function encolarRematricula(
        ?string $email,
        string $nombre,
        string $codigoUsuario,
        string $cicloNombre,
        string $seccionNombre,
        ?BaseConnection $db = null
    ): ?int {
        if ($email === null || trim($email) === '') {
            return null;
        }

        $urlLogin = base_url('login');
        $asunto   = 'Nueva matrícula confirmada — CEPRE-UNAC';
        $html     = $this->envolverHtml(
            'Matrícula confirmada',
            '<p>Hola <strong>' . htmlspecialchars($nombre, ENT_QUOTES, 'UTF-8') . '</strong>,</p>'
            . '<p>Se registró tu nueva matrícula en <strong>' . htmlspecialchars($cicloNombre, ENT_QUOTES, 'UTF-8') . '</strong> (' . htmlspecialchars($seccionNombre, ENT_QUOTES, 'UTF-8') . ').</p>'
            . '<p>Tu cuenta mantiene tu código permanente <strong>' . htmlspecialchars($codigoUsuario, ENT_QUOTES, 'UTF-8') . '</strong> y tu contraseña actual.</p>'
            . '<p><a href="' . htmlspecialchars($urlLogin, ENT_QUOTES, 'UTF-8') . '" style="display:inline-block;background:#0071E3;color:#FFFFFF;text-decoration:none;padding:10px 18px;border-radius:10px;font-weight:600;">Ir a la plataforma</a></p>'
        );

        $texto = "Hola {$nombre},\n\n"
            . "Se registró tu nueva matrícula en {$cicloNombre} ({$seccionNombre}).\n"
            . "Conservas tu código permanente ({$codigoUsuario}) y tu contraseña actual.\n"
            . "Acceso: {$urlLogin}\n";

        return $this->encolar($email, $nombre, $asunto, $html, $texto, 'rematricula', $db);
    }

    /**
     * Encola correo de bienvenida para docente nuevo.
     */
    public function encolarBienvenidaDocente(
        ?string $email,
        string $nombre,
        string $codigoUsuario,
        string $claveTemporal,
        ?BaseConnection $db = null
    ): ?int {
        if ($email === null || trim($email) === '') {
            return null;
        }

        $urlLogin = base_url('login');
        $asunto   = 'Credenciales de acceso Docente — CEPRE-UNAC';
        $html     = $this->envolverHtml(
            'Acceso al Portal Docente',
            '<p>Estimado(a) <strong>' . htmlspecialchars($nombre, ENT_QUOTES, 'UTF-8') . '</strong>,</p>'
            . '<p>Se habilitó tu cuenta docente en la Plataforma Virtual CEPRE-UNAC.</p>'
            . '<div style="background:#F5F5F7;border-radius:12px;padding:16px;margin:16px 0;border:1px solid #E5E7EB;">'
            . '<p style="margin:0 0 8px 0;"><strong>Código de usuario:</strong> <code style="font-size:15px;">' . htmlspecialchars($codigoUsuario, ENT_QUOTES, 'UTF-8') . '</code></p>'
            . '<p style="margin:0;"><strong>Clave temporal:</strong> <!--CLAVE_TEMP_INI--><code style="font-size:15px;">' . htmlspecialchars($claveTemporal, ENT_QUOTES, 'UTF-8') . '</code><!--CLAVE_TEMP_FIN--></p>'
            . '</div>'
            . '<p>Por seguridad, deberás definir tu contraseña personal al iniciar sesión.</p>'
            . '<p><a href="' . htmlspecialchars($urlLogin, ENT_QUOTES, 'UTF-8') . '" style="display:inline-block;background:#248A3D;color:#FFFFFF;text-decoration:none;padding:10px 18px;border-radius:10px;font-weight:600;">Ingresar al Portal Docente</a></p>'
        );

        $texto = "Estimado(a) {$nombre},\n\n"
            . "Se habilitó tu cuenta docente en CEPRE-UNAC.\n"
            . "Código de usuario: {$codigoUsuario}\n"
            . "Clave temporal: {$claveTemporal}\n\n"
            . "Deberás cambiar tu contraseña al ingresar por primera vez.\n"
            . "Acceso: {$urlLogin}\n";

        return $this->encolar($email, $nombre, $asunto, $html, $texto, 'bienvenida_docente', $db);
    }

    /**
     * Encola correo de clave restablecida desde Administración.
     */
    public function encolarClaveRestablecida(
        ?string $email,
        string $nombre,
        string $codigoUsuario,
        string $claveTemporal,
        ?BaseConnection $db = null
    ): ?int {
        if ($email === null || trim($email) === '') {
            return null;
        }

        $urlLogin = base_url('login');
        $asunto   = 'Tu contraseña ha sido restablecida — CEPRE-UNAC';
        $html     = $this->envolverHtml(
            'Contraseña restablecida',
            '<p>Hola <strong>' . htmlspecialchars($nombre, ENT_QUOTES, 'UTF-8') . '</strong>,</p>'
            . '<p>La administración generó una nueva clave temporal para tu cuenta.</p>'
            . '<div style="background:#F5F5F7;border-radius:12px;padding:16px;margin:16px 0;border:1px solid #E5E7EB;">'
            . '<p style="margin:0 0 8px 0;"><strong>Código de usuario:</strong> <code style="font-size:15px;">' . htmlspecialchars($codigoUsuario, ENT_QUOTES, 'UTF-8') . '</code></p>'
            . '<p style="margin:0;"><strong>Nueva clave temporal:</strong> <!--CLAVE_TEMP_INI--><code style="font-size:15px;">' . htmlspecialchars($claveTemporal, ENT_QUOTES, 'UTF-8') . '</code><!--CLAVE_TEMP_FIN--></p>'
            . '</div>'
            . '<p>Al iniciar sesión deberás cambiarla por una contraseña personal.</p>'
            . '<p><a href="' . htmlspecialchars($urlLogin, ENT_QUOTES, 'UTF-8') . '" style="display:inline-block;background:#0071E3;color:#FFFFFF;text-decoration:none;padding:10px 18px;border-radius:10px;font-weight:600;">Iniciar sesión</a></p>'
        );

        $texto = "Hola {$nombre},\n\n"
            . "Se generó una nueva clave temporal para tu cuenta ({$codigoUsuario}).\n"
            . "Clave temporal: {$claveTemporal}\n\n"
            . "Deberás cambiarla al ingresar.\n"
            . "Acceso: {$urlLogin}\n";

        return $this->encolar($email, $nombre, $asunto, $html, $texto, 'clave_restablecida', $db);
    }

    /**
     * Encola correo de recuperación con enlace de un solo uso (30 min).
     */
    public function encolarResetPassword(
        ?string $email,
        string $nombre,
        string $codigoUsuario,
        string $urlReset,
        int $minutosVigencia = 30,
        ?BaseConnection $db = null
    ): ?int {
        if ($email === null || trim($email) === '') {
            return null;
        }

        $asunto = 'Recuperación de contraseña — CEPRE-UNAC';
        $html   = $this->envolverHtml(
            'Restablece tu contraseña',
            '<p>Hola <strong>' . htmlspecialchars($nombre, ENT_QUOTES, 'UTF-8') . '</strong>,</p>'
            . '<p>Recibimos una solicitud para restablecer la contraseña de tu cuenta <strong>' . htmlspecialchars($codigoUsuario, ENT_QUOTES, 'UTF-8') . '</strong>.</p>'
            . '<p><a href="' . htmlspecialchars($urlReset, ENT_QUOTES, 'UTF-8') . '" style="display:inline-block;background:#0071E3;color:#FFFFFF;text-decoration:none;padding:10px 18px;border-radius:10px;font-weight:600;">Crear nueva contraseña</a></p>'
            . '<p style="font-size:13px;color:#6E6E73;">Este enlace es de un solo uso y caduca en ' . $minutosVigencia . ' minutos. Si no solicitaste este cambio, puedes ignorar este mensaje.</p>'
        );

        $texto = "Hola {$nombre},\n\n"
            . "Recibimos una solicitud para restablecer la contraseña de tu cuenta ({$codigoUsuario}).\n"
            . "Enlace (válido por {$minutosVigencia} minutos, un solo uso):\n{$urlReset}\n\n"
            . "Si no solicitaste este cambio, ignora este correo.\n";

        return $this->encolar($email, $nombre, $asunto, $html, $texto, 'reset_password', $db);
    }

    /**
     * Encola aviso breve cuando una preinscripción pasa a estado 'observada'.
     */
    public function encolarPreinscripcionObservada(
        ?string $email,
        string $nombre,
        string $codigoSeguimiento,
        string $cicloNombre,
        string $observacion,
        ?BaseConnection $db = null
    ): ?int {
        if ($email === null || trim($email) === '') {
            return null;
        }

        $urlEstado = base_url('inscripcion/estado');
        $asunto    = "Observación en tu preinscripción ({$codigoSeguimiento}) — CEPRE-UNAC";
        $html      = $this->envolverHtml(
            'Tu preinscripción tiene una observación',
            '<p>Hola <strong>' . htmlspecialchars($nombre, ENT_QUOTES, 'UTF-8') . '</strong>,</p>'
            . '<p>Tu solicitud <strong>' . htmlspecialchars($codigoSeguimiento, ENT_QUOTES, 'UTF-8') . '</strong> para <strong>' . htmlspecialchars($cicloNombre, ENT_QUOTES, 'UTF-8') . '</strong> fue revisada con la siguiente observación:</p>'
            . '<div style="background:#FFF8EB;border-radius:12px;padding:14px;margin:14px 0;border:1px solid #FDE68A;color:#8A4B00;">'
            . nl2br(htmlspecialchars($observacion, ENT_QUOTES, 'UTF-8'))
            . '</div>'
            . '<p>Puedes verificar el estado actualizado en cualquier momento con tu código y DNI.</p>'
            . '<p><a href="' . htmlspecialchars($urlEstado, ENT_QUOTES, 'UTF-8') . '" style="display:inline-block;background:#0071E3;color:#FFFFFF;text-decoration:none;padding:10px 18px;border-radius:10px;font-weight:600;">Consultar estado</a></p>'
        );

        $texto = "Hola {$nombre},\n\n"
            . "Tu preinscripción {$codigoSeguimiento} ({$cicloNombre}) tiene una observación:\n"
            . "{$observacion}\n\n"
            . "Consulta el estado en: {$urlEstado}\n";

        return $this->encolar($email, $nombre, $asunto, $html, $texto, 'preinscripcion_observada', $db);
    }

    /**
     * Encola aviso breve cuando una preinscripción es rechazada.
     */
    public function encolarPreinscripcionRechazada(
        ?string $email,
        string $nombre,
        string $codigoSeguimiento,
        string $cicloNombre,
        string $motivo,
        ?BaseConnection $db = null
    ): ?int {
        if ($email === null || trim($email) === '') {
            return null;
        }

        $urlInscripcion = base_url('inscripcion');
        $asunto         = "Solicitud de preinscripción no aprobada ({$codigoSeguimiento}) — CEPRE-UNAC";
        $html           = $this->envolverHtml(
            'Actualización de tu preinscripción',
            '<p>Hola <strong>' . htmlspecialchars($nombre, ENT_QUOTES, 'UTF-8') . '</strong>,</p>'
            . '<p>Tu solicitud <strong>' . htmlspecialchars($codigoSeguimiento, ENT_QUOTES, 'UTF-8') . '</strong> para <strong>' . htmlspecialchars($cicloNombre, ENT_QUOTES, 'UTF-8') . '</strong> no pudo ser aprobada por el siguiente motivo:</p>'
            . '<div style="background:#FEF2F2;border-radius:12px;padding:14px;margin:14px 0;border:1px solid #FECACA;color:#B4231A;">'
            . nl2br(htmlspecialchars($motivo, ENT_QUOTES, 'UTF-8'))
            . '</div>'
            . '<p>Si deseas volver a enviar tu preinscripción corrigiendo los datos o comprobante, puedes hacerlo desde el formulario público.</p>'
            . '<p><a href="' . htmlspecialchars($urlInscripcion, ENT_QUOTES, 'UTF-8') . '" style="display:inline-block;background:#0071E3;color:#FFFFFF;text-decoration:none;padding:10px 18px;border-radius:10px;font-weight:600;">Ir a Preinscripción</a></p>'
        );

        $texto = "Hola {$nombre},\n\n"
            . "Tu preinscripción {$codigoSeguimiento} ({$cicloNombre}) no pudo ser aprobada.\n"
            . "Motivo: {$motivo}\n\n"
            . "Puedes registrar una nueva solicitud en: {$urlInscripcion}\n";

        return $this->encolar($email, $nombre, $asunto, $html, $texto, 'preinscripcion_rechazada', $db);
    }

    /**
     * Encola el código OTP de 6 dígitos para confirmar cambio de correo del estudiante.
     * El código queda delimitado para ocultarse automáticamente en cola_correos al marcarse como enviado.
     */
    public function encolarCodigoCambioCorreo(
        string $nuevoCorreo,
        string $nombre,
        string $codigoOtp,
        int $minutosVigencia = 15,
        ?BaseConnection $db = null
    ): ?int {
        $asunto = 'Código de verificación para cambio de correo — CEPRE-UNAC';
        $html   = $this->envolverHtml(
            'Confirma tu nuevo correo electrónico',
            '<p>Hola <strong>' . htmlspecialchars($nombre, ENT_QUOTES, 'UTF-8') . '</strong>,</p>'
            . '<p>Recibimos una solicitud para cambiar el correo electrónico asociado a tu cuenta en la Plataforma Virtual CEPRE-UNAC.</p>'
            . '<div style="background:#F5F5F7;border-radius:12px;padding:18px;margin:16px 0;border:1px solid #E5E7EB;text-align:center;">'
            . '<div style="font-size:12px;color:#6E6E73;margin-bottom:6px;">Código de verificación (válido por ' . $minutosVigencia . ' minutos)</div>'
            . '<!--OTP_CODE_INI--><code style="font-size:26px;font-weight:800;letter-spacing:0.22em;color:#0071E3;">' . htmlspecialchars($codigoOtp, ENT_QUOTES, 'UTF-8') . '</code><!--OTP_CODE_FIN-->'
            . '</div>'
            . '<p style="font-size:13px;color:#6E6E73;">Si no realizaste esta solicitud, ignora este mensaje y mantén tu contraseña segura.</p>'
        );

        $texto = "Hola {$nombre},\n\n"
            . "Recibimos una solicitud para cambiar tu correo electrónico en CEPRE-UNAC.\n"
            . "Código de verificación: {$codigoOtp}\n"
            . "Válido por {$minutosVigencia} minutos.\n\n"
            . "Si no realizaste esta solicitud, ignora este mensaje.\n";

        return $this->encolar($nuevoCorreo, $nombre, $asunto, $html, $texto, 'cambio_correo_otp', $db);
    }

    /**
     * Encola aviso breve de seguridad al correo anterior tras confirmar el cambio de correo.
     */
    public function encolarAvisoCambioCorreoAnterior(
        ?string $correoAnterior,
        string $nombre,
        string $nuevoCorreo,
        ?BaseConnection $db = null
    ): ?int {
        if ($correoAnterior === null || trim($correoAnterior) === '') {
            return null;
        }

        $asunto = 'Aviso de seguridad: correo actualizado — CEPRE-UNAC';
        $html   = $this->envolverHtml(
            'Tu correo electrónico fue actualizado',
            '<p>Hola <strong>' . htmlspecialchars($nombre, ENT_QUOTES, 'UTF-8') . '</strong>,</p>'
            . '<p>Te informamos que el correo asociado a tu cuenta CEPRE-UNAC fue cambiado a <strong>' . htmlspecialchars($nuevoCorreo, ENT_QUOTES, 'UTF-8') . '</strong>.</p>'
            . '<p style="font-size:13px;color:#6E6E73;">Si no reconoces este cambio, comunícate inmediatamente con la administración de CEPRE-UNAC.</p>'
        );

        $texto = "Hola {$nombre},\n\n"
            . "El correo asociado a tu cuenta CEPRE-UNAC fue actualizado a {$nuevoCorreo}.\n"
            . "Si no reconoces este cambio, comunícate con la administración de CEPRE-UNAC.\n";

        return $this->encolar($correoAnterior, $nombre, $asunto, $html, $texto, 'aviso_cambio_correo', $db);
    }

    /**
     * Intenta despachar inmediatamente un único correo encolado SOLO si hay SMTP configurado.
     * Si no hay SMTP configurado o ocurre un fallo temporal, el correo permanece en cola para el cron.
     */
    public function despacharCorreoInmediato(int $idCorreo, ?BaseConnection $db = null): bool
    {
        $emailConfig = config(EmailConfig::class);
        if (strtolower((string) $emailConfig->protocol) !== 'smtp' || trim((string) $emailConfig->SMTPHost) === '') {
            return false;
        }

        $db   = $db ?? Database::connect();
        $fila = $db->table('cola_correos')->where('id_correo', $idCorreo)->get()->getRowArray();
        if (!$fila || (string) $fila['estado'] !== 'pendiente') {
            return false;
        }

        $db->table('cola_correos')
            ->where(['id_correo' => $idCorreo, 'estado' => 'pendiente'])
            ->update([
                'estado'             => 'enviando',
                'proximo_intento_en' => date('Y-m-d H:i:s'),
            ]);

        if ($db->affectedRows() !== 1) {
            return false;
        }

        $fromEmail = trim((string) ($emailConfig->fromEmail ?: $emailConfig->SMTPUser ?: 'no-reply@cepre-unac.local'));
        $fromName  = trim((string) ($emailConfig->fromName ?: 'Plataforma Virtual CEPRE-UNAC'));
        $enviado   = false;
        $errorMsg  = '';

        try {
            $mailer = Services::email($emailConfig, false);
            $mailer->initialize([
                'mailType' => 'html',
                'charset'  => 'UTF-8',
                'CRLF'     => "\r\n",
                'newline'  => "\r\n",
            ]);
            $mailer->clear(true);
            $mailer->setFrom($fromEmail, $fromName);
            $mailer->setTo((string) $fila['destinatario']);
            $mailer->setSubject((string) $fila['asunto']);
            $mailer->setMessage((string) $fila['cuerpo_html']);
            if (!empty($fila['cuerpo_texto'])) {
                $mailer->setAltMessage((string) $fila['cuerpo_texto']);
            }
            if ($mailer->send(false)) {
                $enviado = true;
            } else {
                $errorMsg = trim(strip_tags((string) $mailer->printDebugger(['headers']))) ?: 'Rechazado por SMTP.';
            }
        } catch (\Throwable $e) {
            $errorMsg = $e->getMessage();
        }

        $nuevosIntentos = ((int) $fila['intentos']) + 1;
        if ($enviado) {
            $datosExito = [
                'estado'       => 'enviado',
                'intentos'     => $nuevosIntentos,
                'enviado_en'   => date('Y-m-d H:i:s'),
                'ultimo_error' => null,
            ];
            if (in_array((string) $fila['tipo'], self::TIPOS_CON_CLAVE_TEMPORAL, true)) {
                $datosExito['cuerpo_html']  = $this->sanitizarClaveHtml((string) $fila['cuerpo_html']);
                $datosExito['cuerpo_texto'] = $fila['cuerpo_texto'] !== null
                    ? $this->sanitizarClaveTexto((string) $fila['cuerpo_texto'])
                    : null;
            }
            $db->table('cola_correos')->where('id_correo', $idCorreo)->update($datosExito);
            return true;
        }

        $minutosEspera  = self::BACKOFF_MINUTOS[$nuevosIntentos] ?? 5;
        $errorRecortado = mb_substr(preg_replace('/\s+/', ' ', trim($errorMsg)) ?: 'Error SMTP temporal', 0, 1000, 'UTF-8');
        $db->table('cola_correos')->where('id_correo', $idCorreo)->update([
            'estado'             => 'pendiente',
            'intentos'           => $nuevosIntentos,
            'proximo_intento_en' => date('Y-m-d H:i:s', time() + ($minutosEspera * 60)),
            'ultimo_error'       => $errorRecortado,
        ]);
        return false;
    }

    /**
     * Procesa un lote de correos pendientes:
     * - Recupera filas atascadas en 'enviando' por más de 10 minutos.
     * - Envía usando la librería Email de CI4 configurada por .env.
     * - Aplica backoff progresivo (2, 5, 15, 30, 60 min) hasta max_intentos.
     * - Sanitiza/oculta la clave temporal en cola_correos tras marcar 'enviado'.
     *
     * @return array{recuperados:int, procesados:int, enviados:int, reintentos:int, fallidos:int}
     */
    public function procesarLote(int $limite = 20): array
    {
        $limite = max(1, min(200, $limite));
        $db     = Database::connect();
        $ahora  = date('Y-m-d H:i:s');
        $hace10 = date('Y-m-d H:i:s', time() - 600);

        // 1. Recuperar filas atascadas en 'enviando' > 10 min
        $db->table('cola_correos')
            ->where('estado', 'enviando')
            ->where('proximo_intento_en <=', $hace10)
            ->update([
                'estado'       => 'pendiente',
                'ultimo_error' => 'Recuperado automáticamente tras bloqueo en estado enviando (>10 min).',
            ]);
        $recuperados = (int) $db->affectedRows();

        // 2. Obtener lote pendiente listo para despachar
        $pendientes = $db->table('cola_correos')
            ->where('estado', 'pendiente')
            ->where('proximo_intento_en <=', $ahora)
            ->orderBy('id_correo', 'ASC')
            ->limit($limite)
            ->get()->getResultArray();

        $resumen = [
            'recuperados' => $recuperados,
            'procesados'  => 0,
            'enviados'    => 0,
            'reintentos'  => 0,
            'fallidos'    => 0,
        ];

        $emailConfig = config(EmailConfig::class);
        $fromEmail   = trim((string) ($emailConfig->fromEmail ?: $emailConfig->SMTPUser ?: 'no-reply@cepre-unac.local'));
        $fromName    = trim((string) ($emailConfig->fromName ?: 'Plataforma Virtual CEPRE-UNAC'));

        foreach ($pendientes as $fila) {
            $idCorreo = (int) $fila['id_correo'];

            // Bloqueo optimista para evitar envíos duplicados entre workers concurrentes
            $db->table('cola_correos')
                ->where(['id_correo' => $idCorreo, 'estado' => 'pendiente'])
                ->update([
                    'estado'             => 'enviando',
                    'proximo_intento_en' => date('Y-m-d H:i:s'),
                ]);

            if ($db->affectedRows() !== 1) {
                continue;
            }

            $resumen['procesados']++;

            $enviado  = false;
            $errorMsg = '';

            try {
                // Si protocolo es SMTP pero no hay SMTPHost configurado, fallar rápido con mensaje claro
                if (strtolower((string) $emailConfig->protocol) === 'smtp' && trim((string) $emailConfig->SMTPHost) === '') {
                    throw new \RuntimeException('SMTP no configurado (define email.SMTPHost en .env).');
                }

                // En entornos Windows/XAMPP sin SMTP configurado, mail() suele fallar o quedar colgado si no hay sendmail
                if (strtolower((string) $emailConfig->protocol) === 'mail' && trim((string) $emailConfig->SMTPHost) === '' && DIRECTORY_SEPARATOR === '\\') {
                    throw new \RuntimeException('Transporte de correo no configurado en local (define email.protocol=smtp y email.SMTPHost en .env).');
                }

                $mailer = Services::email($emailConfig, false);
                $mailer->initialize([
                    'mailType' => 'html',
                    'charset'  => 'UTF-8',
                    'CRLF'     => "\r\n",
                    'newline'  => "\r\n",
                ]);
                $mailer->clear(true);
                $mailer->setFrom($fromEmail, $fromName);
                $mailer->setTo((string) $fila['destinatario']);
                $mailer->setSubject((string) $fila['asunto']);
                $mailer->setMessage((string) $fila['cuerpo_html']);
                if (!empty($fila['cuerpo_texto'])) {
                    $mailer->setAltMessage((string) $fila['cuerpo_texto']);
                }

                if ($mailer->send(false)) {
                    $enviado = true;
                } else {
                    $debug = trim(strip_tags((string) $mailer->printDebugger(['headers'])));
                    $errorMsg = $debug !== '' ? $debug : 'El servidor de correo rechazó el envío.';
                }
            } catch (\Throwable $e) {
                $errorMsg = $e->getMessage();
            }

            $nuevosIntentos = ((int) $fila['intentos']) + 1;
            $maxIntentos    = max(1, (int) $fila['max_intentos']);

            if ($enviado) {
                $datosExito = [
                    'estado'       => 'enviado',
                    'intentos'     => $nuevosIntentos,
                    'enviado_en'   => date('Y-m-d H:i:s'),
                    'ultimo_error' => null,
                ];

                // Sanitizar clave temporal inmediatamente tras marcar enviado
                if (in_array((string) $fila['tipo'], self::TIPOS_CON_CLAVE_TEMPORAL, true)) {
                    $datosExito['cuerpo_html']  = $this->sanitizarClaveHtml((string) $fila['cuerpo_html']);
                    $datosExito['cuerpo_texto'] = $fila['cuerpo_texto'] !== null
                        ? $this->sanitizarClaveTexto((string) $fila['cuerpo_texto'])
                        : null;
                }

                $db->table('cola_correos')->where('id_correo', $idCorreo)->update($datosExito);
                $resumen['enviados']++;
            } else {
                $errorRecortado = mb_substr(preg_replace('/\s+/', ' ', trim($errorMsg)) ?: 'Error desconocido al enviar', 0, 1000, 'UTF-8');

                if ($nuevosIntentos >= $maxIntentos) {
                    $db->table('cola_correos')->where('id_correo', $idCorreo)->update([
                        'estado'       => 'fallido',
                        'intentos'     => $nuevosIntentos,
                        'ultimo_error' => $errorRecortado,
                    ]);
                    $resumen['fallidos']++;
                } else {
                    $minutosEspera = self::BACKOFF_MINUTOS[$nuevosIntentos] ?? 60;
                    $db->table('cola_correos')->where('id_correo', $idCorreo)->update([
                        'estado'             => 'pendiente',
                        'intentos'           => $nuevosIntentos,
                        'proximo_intento_en' => date('Y-m-d H:i:s', time() + ($minutosEspera * 60)),
                        'ultimo_error'       => $errorRecortado,
                    ]);
                    $resumen['reintentos']++;
                }
            }
        }

        return $resumen;
    }

    /**
     * Oculta la clave temporal en el HTML guardado en cola_correos tras el envío exitoso.
     */
    public function sanitizarClaveHtml(string $html): string
    {
        $sanitizado = preg_replace(
            '/<!--CLAVE_TEMP_INI-->.*?<!--CLAVE_TEMP_FIN-->/s',
            '<em style="color:#6E6E73;">[Clave temporal oculta por seguridad]</em>',
            $html
        );
        $sanitizado = preg_replace(
            '/<!--OTP_CODE_INI-->.*?<!--OTP_CODE_FIN-->/s',
            '<em style="color:#6E6E73;">[Código de verificación oculto por seguridad]</em>',
            $sanitizado ?? $html
        );
        return $sanitizado ?? $html;
    }

    /**
     * Oculta la clave temporal o código OTP en el texto plano guardado en cola_correos tras el envío exitoso.
     */
    public function sanitizarClaveTexto(string $texto): string
    {
        $sanitizado = preg_replace(
            '/^(Clave temporal:\s*).+$/mi',
            '$1[Oculta por seguridad]',
            $texto
        );
        $sanitizado = preg_replace(
            '/^(Código de verificación:\s*).+$/mi',
            '$1[Oculto por seguridad]',
            $sanitizado ?? $texto
        );
        return $sanitizado ?? $texto;
    }

    private function envolverHtml(string $titulo, string $contenidoHtml): string
    {
        return '<!DOCTYPE html><html lang="es"><head><meta charset="UTF-8"></head>'
            . '<body style="margin:0;padding:24px;background:#F5F5F7;font-family:-apple-system,BlinkMacSystemFont,\'Segoe UI\',Roboto,Helvetica,Arial,sans-serif;color:#1D1D1F;">'
            . '<div style="max-width:560px;margin:0 auto;background:#FFFFFF;border-radius:18px;padding:28px;border:1px solid rgba(15,23,42,0.08);">'
            . '<div style="font-size:12px;font-weight:700;letter-spacing:0.06em;text-transform:uppercase;color:#6E6E73;margin-bottom:6px;">CEPRE-UNAC · Plataforma Virtual</div>'
            . '<h2 style="margin:0 0 16px 0;font-size:20px;color:#1D1D1F;">' . htmlspecialchars($titulo, ENT_QUOTES, 'UTF-8') . '</h2>'
            . '<div style="font-size:14px;line-height:1.6;color:#1D1D1F;">' . $contenidoHtml . '</div>'
            . '<hr style="border:none;border-top:1px solid #E5E7EB;margin:22px 0 14px 0;">'
            . '<div style="font-size:12px;color:#6E6E73;">Mensaje automático generado por el Centro Preuniversitario de la Universidad Nacional del Callao. No respondas a este correo.</div>'
            . '</div></body></html>';
    }
}
