<?php

namespace App\Models;

use CodeIgniter\Model;

class UsuarioModel extends Model
{
    protected $table            = 'usuarios';
    protected $primaryKey       = 'id_usuario';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $allowedFields    = [
        'dni', 'codigo_usuario', 'password_hash', 'debe_cambiar_password',
        'nombres', 'apellidos', 'email', 'telefono',
        'id_rol', 'session_token', 'ultimo_acceso', 'estado',
    ];

    /**
     * Busca un usuario activo por su DNI interno e incluye el nombre de su rol.
     */
    public function obtenerPorDni(string $dni): ?array
    {
        return $this->select('usuarios.*, roles.nombre AS rol_nombre')
                    ->join('roles', 'roles.id_rol = usuarios.id_rol')
                    ->where('usuarios.dni', $dni)
                    ->where('usuarios.estado', 1)
                    ->first();
    }

    /**
     * Busca un usuario activo por su código permanente (login oficial).
     */
    public function obtenerPorCodigo(string $codigo): ?array
    {
        $codigoLimpio = strtoupper(trim($codigo));
        if ($codigoLimpio === '') {
            return null;
        }

        return $this->select('usuarios.*, roles.nombre AS rol_nombre')
                    ->join('roles', 'roles.id_rol = usuarios.id_rol')
                    ->where('usuarios.codigo_usuario', $codigoLimpio)
                    ->where('usuarios.estado', 1)
                    ->first();
    }

    /**
     * Busca un usuario activo por código de usuario o correo electrónico (recuperación de clave).
     */
    public function obtenerPorCodigoOEmail(string $identificador): ?array
    {
        $limpio = trim($identificador);
        if ($limpio === '') {
            return null;
        }

        if (str_contains($limpio, '@')) {
            return $this->select('usuarios.*, roles.nombre AS rol_nombre')
                        ->join('roles', 'roles.id_rol = usuarios.id_rol')
                        ->where('LOWER(usuarios.email)', strtolower($limpio))
                        ->where('usuarios.estado', 1)
                        ->first();
        }

        return $this->obtenerPorCodigo($limpio);
    }

    /**
     * Actualiza el token de sesión única y la fecha de último acceso.
     */
    public function registrarSesionActiva(int $idUsuario, string $token): bool
    {
        return $this->update($idUsuario, [
            'session_token' => $token,
            'ultimo_acceso' => date('Y-m-d H:i:s'),
        ]);
    }
}
