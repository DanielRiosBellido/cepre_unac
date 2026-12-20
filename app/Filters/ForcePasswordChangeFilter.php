<?php

namespace App\Filters;

use App\Models\UsuarioModel;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Redirige obligatoriamente a /cambiar-password a cualquier usuario autenticado
 * que tenga `debe_cambiar_password = 1`, permitiendo únicamente cambiar-password y logout.
 */
class ForcePasswordChangeFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $session = session();
        if (!$session->get('is_logged_in')) {
            return;
        }

        $ruta = trim($request->getUri()->getPath(), '/');
        // Permitir siempre cambiar-password y logout (contemplando posible subdirectorio baseURL)
        if (
            $ruta === 'cambiar-password'
            || str_ends_with($ruta, '/cambiar-password')
            || $ruta === 'logout'
            || str_ends_with($ruta, '/logout')
        ) {
            return;
        }

        $idUsuario = (int) $session->get('id_usuario');
        if ($idUsuario <= 0) {
            return;
        }

        $debeCambiar = (int) ($session->get('debe_cambiar_password') ?? 0);
        if ($debeCambiar !== 1) {
            // Confirmar en BD por si la administración acaba de restablecer la clave
            $usuarioModel = new UsuarioModel();
            $fila         = $usuarioModel->select('debe_cambiar_password')->find($idUsuario);
            $debeCambiar  = (int) ($fila['debe_cambiar_password'] ?? 0);
            if ($debeCambiar === 1) {
                $session->set('debe_cambiar_password', 1);
            }
        }

        if ($debeCambiar === 1) {
            return redirect()->to('/cambiar-password')
                ->with('aviso_cambio', 'Por seguridad, debes establecer una contraseña personal antes de continuar.');
        }
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        // Sin acción posterior
    }
}
