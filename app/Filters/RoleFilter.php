<?php

namespace App\Filters;

use App\Models\UsuarioModel;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class RoleFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $session  = session();
        $esJson   = ($request->hasHeader('X-Requested-With') && strtolower($request->getHeaderLine('X-Requested-With')) === 'xmlhttprequest')
            || str_contains($request->getHeaderLine('Accept'), 'application/json');

        // 1. Verificar si existe sesión activa
        if (!$session->get('is_logged_in')) {
            if ($esJson) {
                return service('response')->setStatusCode(403)->setJSON([
                    'ok'      => false,
                    'mensaje' => 'Sesión no autorizada.',
                ]);
            }
            return redirect()->to('/login')
                             ->with('error', 'Debes iniciar sesión con tu código de usuario para continuar.');
        }

        // 2. Validar Sesión Única contra la Base de Datos
        $usuarioModel = new UsuarioModel();
        $usuarioDb    = $usuarioModel->select('session_token, estado, codigo_usuario, debe_cambiar_password')
                                     ->find($session->get('id_usuario'));

        if (!$usuarioDb || (int) $usuarioDb['estado'] !== 1) {
            $session->destroy();
            return redirect()->to('/login')
                             ->with('error', 'Tu cuenta ha sido desactivada.');
        }

        if ($usuarioDb['session_token'] !== $session->get('session_token')) {
            $session->destroy();
            return redirect()->to('/login')
                             ->with('error', 'Se inició sesión con tu cuenta desde otro dispositivo.');
        }

        // Mantener sincronizados código y bandera de cambio obligatorio en sesión
        if (empty($session->get('codigo_usuario')) && !empty($usuarioDb['codigo_usuario'])) {
            $session->set('codigo_usuario', $usuarioDb['codigo_usuario']);
        }
        $session->set('debe_cambiar_password', (int) ($usuarioDb['debe_cambiar_password'] ?? 0));

        // 3. Validar permisos por Rol (ej. role:estudiante)
        if (!empty($arguments)) {
            $rolUsuario = $session->get('rol');
            if (!in_array($rolUsuario, $arguments, true)) {
                if ($esJson) {
                    return service('response')->setStatusCode(403)->setJSON([
                        'ok'      => false,
                        'mensaje' => 'No tienes permisos para acceder a este recurso.',
                    ]);
                }
                return redirect()->to('/' . $rolUsuario . '/dashboard')
                                 ->with('error', 'No tienes permisos para acceder a esa sección.');
            }
        }
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        // No requiere acción posterior
    }
}
