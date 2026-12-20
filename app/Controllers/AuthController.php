<?php

namespace App\Controllers;

use App\Libraries\ColaCorreoService;
use App\Models\UsuarioModel;
use Config\Database;

class AuthController extends BaseController
{
    public function index()
    {
        if (session()->get('is_logged_in')) {
            if ((int) session()->get('debe_cambiar_password') === 1) {
                return redirect()->to('/cambiar-password');
            }
            return $this->redirigirPorRol((string) session()->get('rol'));
        }

        return view('auth/login');
    }

    public function autenticar()
    {
        $reglas = [
            'codigo_usuario' => 'required|min_length[4]|max_length[24]|regex_match[/^[A-Za-z0-9-]+$/]',
            'password'       => 'required|min_length[4]',
        ];

        if (!$this->validate($reglas)) {
            return redirect()->back()
                             ->withInput()
                             ->with('error', 'Ingresa un código de usuario válido y tu contraseña.');
        }

        $codigo   = strtoupper(trim((string) $this->request->getPost('codigo_usuario')));
        $password = (string) $this->request->getPost('password');

        $usuarioModel = new UsuarioModel();
        // Autenticación estricta por codigo_usuario (rechaza ingreso directo por DNI)
        $usuario = $usuarioModel->obtenerPorCodigo($codigo);

        if (!$usuario || !password_verify($password, (string) $usuario['password_hash'])) {
            return redirect()->back()
                             ->withInput()
                             ->with('error', 'Código de usuario o contraseña incorrectos, o cuenta inactiva.');
        }

        // Generar token único para bloquear sesiones simultáneas en otros dispositivos
        $sessionToken = bin2hex(random_bytes(32));
        $usuarioModel->registrarSesionActiva((int) $usuario['id_usuario'], $sessionToken);

        // Regenerar sesión de CI4 por seguridad
        session()->regenerate(true);

        $debeCambiar = (int) ($usuario['debe_cambiar_password'] ?? 0);

        session()->set([
            'id_usuario'            => (int) $usuario['id_usuario'],
            'codigo_usuario'        => (string) $usuario['codigo_usuario'],
            'nombre_completo'       => trim((string) $usuario['nombres'] . ' ' . (string) $usuario['apellidos']),
            'rol'                   => (string) $usuario['rol_nombre'],
            'session_token'         => $sessionToken,
            'debe_cambiar_password' => $debeCambiar,
            'is_logged_in'          => true,
        ]);

        if ($debeCambiar === 1) {
            return redirect()->to('/cambiar-password')
                             ->with('aviso_cambio', 'Por seguridad, debes establecer una contraseña personal antes de continuar.');
        }

        return $this->redirigirPorRol((string) $usuario['rol_nombre']);
    }

    public function salir()
    {
        $idUsuario = session()->get('id_usuario');
        if ($idUsuario) {
            $usuarioModel = new UsuarioModel();
            $usuarioModel->update($idUsuario, ['session_token' => null]);
        }

        session()->destroy();
        return redirect()->to('/login')->with('mensaje', 'Sesión cerrada correctamente.');
    }

    // =========================================================================
    // CAMBIO DE CONTRASEÑA (OBLIGATORIO O VOLUNTARIO)
    // =========================================================================

    public function vistaCambiarPassword()
    {
        if (!session()->get('is_logged_in')) {
            return redirect()->to('/login')->with('error', 'Debes iniciar sesión para continuar.');
        }

        $idUsuario    = (int) session()->get('id_usuario');
        $usuarioModel = new UsuarioModel();
        $usuario      = $usuarioModel->find($idUsuario);

        if (!$usuario || (int) $usuario['estado'] !== 1) {
            session()->destroy();
            return redirect()->to('/login')->with('error', 'Tu cuenta no está activa.');
        }

        $obligatorio = ((int) ($usuario['debe_cambiar_password'] ?? 0) === 1);
        session()->set('debe_cambiar_password', $obligatorio ? 1 : 0);

        $rol = (string) session()->get('rol');

        return view('auth/cambiar_password', [
            'obligatorio'     => $obligatorio,
            'codigo_usuario'  => (string) ($usuario['codigo_usuario'] ?? session()->get('codigo_usuario')),
            'nombre_completo' => (string) session()->get('nombre_completo'),
            'rol'             => $rol,
            'url_volver'      => $this->urlDashboardPorRol($rol),
        ]);
    }

    public function procesarCambiarPassword()
    {
        if (!session()->get('is_logged_in')) {
            return redirect()->to('/login')->with('error', 'Debes iniciar sesión para continuar.');
        }

        $idUsuario    = (int) session()->get('id_usuario');
        $usuarioModel = new UsuarioModel();
        $usuario      = $usuarioModel->find($idUsuario);

        if (!$usuario || (int) $usuario['estado'] !== 1) {
            session()->destroy();
            return redirect()->to('/login')->with('error', 'Tu cuenta no está activa.');
        }

        $obligatorio = ((int) ($usuario['debe_cambiar_password'] ?? 0) === 1);

        $reglas = [
            'nueva_password'     => 'required|min_length[8]|max_length[128]',
            'confirmar_password' => 'required|matches[nueva_password]',
        ];
        if (!$obligatorio) {
            $reglas['password_actual'] = 'required';
        }

        if (!$this->validate($reglas)) {
            return redirect()->back()->with('error', 'La nueva contraseña debe tener al menos 8 caracteres y coincidir con la confirmación.');
        }

        $nuevaPassword = (string) $this->request->getPost('nueva_password');

        if (!$obligatorio) {
            $actual = (string) $this->request->getPost('password_actual');
            if (!password_verify($actual, (string) $usuario['password_hash'])) {
                return redirect()->back()->with('error', 'La contraseña actual no es correcta.');
            }
        }

        if (password_verify($nuevaPassword, (string) $usuario['password_hash'])) {
            return redirect()->back()->with('error', 'La nueva contraseña debe ser distinta a tu contraseña actual.');
        }

        $usuarioModel->update($idUsuario, [
            'password_hash'         => password_hash($nuevaPassword, PASSWORD_DEFAULT),
            'debe_cambiar_password' => 0,
        ]);

        session()->set('debe_cambiar_password', 0);

        return $this->redirigirPorRol((string) session()->get('rol'))
            ->with('mensaje', 'Tu contraseña se actualizó correctamente.');
    }

    // =========================================================================
    // RECUPERACIÓN DE CONTRASEÑA (/olvide-password y /restablecer-password)
    // =========================================================================

    public function vistaOlvidePassword()
    {
        if (session()->get('is_logged_in')) {
            return $this->redirigirPorRol((string) session()->get('rol'));
        }

        return view('auth/olvide_password');
    }

    public function procesarOlvidePassword()
    {
        $identificador = trim((string) $this->request->getPost('identificador'));
        if ($identificador === '') {
            return redirect()->back()->with('error', 'Ingresa tu código de usuario o correo electrónico.');
        }

        $mensajeNeutro = 'Si la cuenta existe y tiene un correo registrado, recibirás un enlace de recuperación válido por 30 minutos.';

        $usuarioModel = new UsuarioModel();
        $usuario      = $usuarioModel->obtenerPorCodigoOEmail($identificador);

        if ($usuario && !empty($usuario['email']) && filter_var($usuario['email'], FILTER_VALIDATE_EMAIL)) {
            $db        = Database::connect();
            $idUsuario = (int) $usuario['id_usuario'];
            $ahora     = date('Y-m-d H:i:s');
            $expiraEn  = date('Y-m-d H:i:s', time() + 1800); // 30 minutos (America/Lima)

            // Invalidar tokens previos sin usar del usuario
            $db->table('password_resets')
                ->where('id_usuario', $idUsuario)
                ->where('usado_en IS NULL', null, false)
                ->update(['usado_en' => $ahora]);

            $tokenPlano = bin2hex(random_bytes(32));
            $tokenHash  = hash('sha256', $tokenPlano);

            $db->table('password_resets')->insert([
                'id_usuario' => $idUsuario,
                'token_hash' => $tokenHash,
                'expira_en'  => $expiraEn,
                'creado_en'  => $ahora,
            ]);

            $urlReset       = base_url('restablecer-password/' . $tokenPlano);
            $nombreCompleto = trim((string) $usuario['nombres'] . ' ' . (string) $usuario['apellidos']);

            $cola = new ColaCorreoService();
            $cola->encolarResetPassword(
                (string) $usuario['email'],
                $nombreCompleto,
                (string) $usuario['codigo_usuario'],
                $urlReset,
                30,
                $db
            );

            // Solo en desarrollo: registrar el enlace en log interno (NUNCA en HTML)
            if (ENVIRONMENT === 'development') {
                log_message('info', '[DEV_PASSWORD_RESET] Usuario ' . $usuario['codigo_usuario'] . ' -> ' . $urlReset);
            }
        }

        return redirect()->to('/olvide-password')->with('mensaje', $mensajeNeutro);
    }

    public function vistaRestablecerPassword(string $token)
    {
        $registro = $this->buscarResetValido($token);

        return view('auth/restablecer_password', [
            'token_valido'   => $registro !== null,
            'token'          => $token,
            'codigo_usuario' => $registro['codigo_usuario'] ?? null,
        ]);
    }

    public function procesarRestablecerPassword(string $token)
    {
        $registro = $this->buscarResetValido($token);
        if (!$registro) {
            return redirect()->to('/olvide-password')
                ->with('error', 'El enlace de recuperación es inválido o ya caducó. Solicita uno nuevo.');
        }

        $reglas = [
            'nueva_password'     => 'required|min_length[8]|max_length[128]',
            'confirmar_password' => 'required|matches[nueva_password]',
        ];

        if (!$this->validate($reglas)) {
            return redirect()->back()->with('error', 'La nueva contraseña debe tener al menos 8 caracteres y coincidir con la confirmación.');
        }

        $nuevaPassword = (string) $this->request->getPost('nueva_password');
        $db            = Database::connect();
        $ahora         = date('Y-m-d H:i:s');

        $db->transBegin();
        try {
            $db->table('usuarios')
                ->where('id_usuario', (int) $registro['id_usuario'])
                ->update([
                    'password_hash'         => password_hash($nuevaPassword, PASSWORD_DEFAULT),
                    'debe_cambiar_password' => 0,
                    'session_token'         => null,
                ]);

            $db->table('password_resets')
                ->where('id_reset', (int) $registro['id_reset'])
                ->update(['usado_en' => $ahora]);

            $db->transCommit();
        } catch (\Throwable $e) {
            if ($db->transDepth > 0) {
                $db->transRollback();
            }
            return redirect()->back()->with('error', 'No se pudo actualizar la contraseña. Intenta nuevamente.');
        }

        return redirect()->to('/login')
            ->with('mensaje', 'Tu contraseña ha sido restablecida. Ya puedes iniciar sesión con tu código de usuario.');
    }

    private function buscarResetValido(string $token): ?array
    {
        $tokenLimpio = trim($token);
        if (!preg_match('/^[a-f0-9]{64}$/i', $tokenLimpio)) {
            return null;
        }

        $db = Database::connect();
        return $db->table('password_resets pr')
            ->select('pr.id_reset, pr.id_usuario, pr.expira_en, u.codigo_usuario, u.estado')
            ->join('usuarios u', 'u.id_usuario = pr.id_usuario')
            ->where('pr.token_hash', hash('sha256', $tokenLimpio))
            ->where('pr.usado_en IS NULL', null, false)
            ->where('pr.expira_en >=', date('Y-m-d H:i:s'))
            ->where('u.estado', 1)
            ->get()->getRowArray() ?: null;
    }

    private function urlDashboardPorRol(string $rol): string
    {
        return match ($rol) {
            'admin'      => base_url('admin/dashboard'),
            'docente'    => base_url('docente/dashboard'),
            'estudiante' => base_url('estudiante/dashboard'),
            default      => base_url('login'),
        };
    }

    private function redirigirPorRol(string $rol)
    {
        return match ($rol) {
            'admin'      => redirect()->to('/admin/dashboard'),
            'docente'    => redirect()->to('/docente/dashboard'),
            'estudiante' => redirect()->to('/estudiante/dashboard'),
            default      => redirect()->to('/login'),
        };
    }
}
