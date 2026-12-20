<?php

namespace App\Libraries;

use CodeIgniter\Database\BaseConnection;
use Config\Database;

class CredencialService
{
    /**
     * Alfabeto legible para claves temporales: sin 0, O, o, 1, l, I.
     */
    private const ALFABETO_CLAVE = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    /**
     * Genera un código permanente único para un estudiante:
     *   AA (2 dígitos del año del ciclo)
     * + P  ('1' si -I, '2' si -II, fallback '1')
     * + G  ('1'/'2'/'3' en Regular, '0' en Reforzamiento/Repaso/Intensivo)
     * + NNNN (correlativo de 4 dígitos)
     * Ejemplo: 26210001
     */
    public function generarCodigoEstudiante(int $idCiclo, ?int $idGrupo = null, ?BaseConnection $db = null): string
    {
        $db = $db ?? Database::connect();

        $ciclo = $db->table('ciclos')
            ->select('nombre, tipo, fecha_inicio')
            ->where('id_ciclo', $idCiclo)
            ->get()->getRowArray();

        $grupo = null;
        if ($idGrupo !== null && $idGrupo > 0) {
            $grupo = $db->table('grupos_ciclo')
                ->select('nombre')
                ->where('id_grupo', $idGrupo)
                ->get()->getRowArray();
        }

        // Año (2 dígitos)
        $anio2 = date('y');
        if (!empty($ciclo['fecha_inicio']) && preg_match('/^(\d{4})-/', (string) $ciclo['fecha_inicio'], $m)) {
            $anio2 = substr($m[1], -2);
        } elseif (!empty($ciclo['nombre']) && preg_match('/(20\d{2})/', (string) $ciclo['nombre'], $m)) {
            $anio2 = substr($m[1], -2);
        }

        // Periodo: -II -> '2', -I -> '1', fallback '1'
        $nombreCicloUpper = mb_strtoupper((string) ($ciclo['nombre'] ?? ''), 'UTF-8');
        if (str_contains($nombreCicloUpper, '-II')) {
            $periodo = '2';
        } elseif (str_contains($nombreCicloUpper, '-I')) {
            $periodo = '1';
        } else {
            $periodo = '1';
        }

        // Dígito de grupo: '1'/'2'/'3' en Regular, '0' en Reforzamiento/Intensivo/otros
        $tipoCiclo = (string) ($ciclo['tipo'] ?? '');
        if ($tipoCiclo !== 'Regular') {
            $digitoGrupo = '0';
        } else {
            $nombreGrupoUpper = mb_strtoupper((string) ($grupo['nombre'] ?? ''), 'UTF-8');
            if (str_contains($nombreGrupoUpper, 'III') || str_contains($nombreGrupoUpper, '3')) {
                $digitoGrupo = '3';
            } elseif (str_contains($nombreGrupoUpper, 'II') || str_contains($nombreGrupoUpper, '2')) {
                $digitoGrupo = '2';
            } else {
                $digitoGrupo = '1';
            }
        }

        $prefijo = $anio2 . $periodo . $digitoGrupo;

        $rowMax = $db->query(
            "SELECT MAX(CAST(SUBSTRING(codigo_usuario, 5) AS UNSIGNED)) AS max_corr
             FROM usuarios
             WHERE codigo_usuario LIKE ?
               AND codigo_usuario REGEXP '^[0-9]{8,}$'",
            [$prefijo . '%']
        )->getRowArray();

        $siguiente = ((int) ($rowMax['max_corr'] ?? 0)) + 1;

        while (true) {
            $candidato = $prefijo . str_pad((string) $siguiente, 4, '0', STR_PAD_LEFT);
            if (!$this->existeCodigo($candidato, $db)) {
                return $candidato;
            }
            $siguiente++;
        }
    }

    /**
     * Genera un código permanente único para un docente:
     *   D + AA (2 últimos dígitos del año) + NNN (correlativo 3 dígitos)
     * Ejemplo: D26015
     */
    public function generarCodigoDocente(?BaseConnection $db = null): string
    {
        $db      = $db ?? Database::connect();
        $prefijo = 'D' . date('y');

        $rowMax = $db->query(
            "SELECT MAX(CAST(SUBSTRING(codigo_usuario, 4) AS UNSIGNED)) AS max_corr
             FROM usuarios
             WHERE codigo_usuario LIKE ?
               AND codigo_usuario REGEXP '^D[0-9]{5,}$'",
            [$prefijo . '%']
        )->getRowArray();

        $siguiente = ((int) ($rowMax['max_corr'] ?? 0)) + 1;

        while (true) {
            $candidato = $prefijo . str_pad((string) $siguiente, 3, '0', STR_PAD_LEFT);
            if (!$this->existeCodigo($candidato, $db)) {
                return $candidato;
            }
            $siguiente++;
        }
    }

    /**
     * Genera una clave temporal aleatoria criptográficamente segura con formato XXXX-XXXX.
     * Nunca deriva del nombre ni del DNI y excluye caracteres ambiguos (0, O, o, 1, l, I).
     */
    public function generarClaveTemporal(): string
    {
        $alfabeto = self::ALFABETO_CLAVE;
        $maxIdx   = strlen($alfabeto) - 1;
        $bloque1  = '';
        $bloque2  = '';

        for ($i = 0; $i < 4; $i++) {
            $bloque1 .= $alfabeto[random_int(0, $maxIdx)];
            $bloque2 .= $alfabeto[random_int(0, $maxIdx)];
        }

        return $bloque1 . '-' . $bloque2;
    }

    private function existeCodigo(string $codigo, BaseConnection $db): bool
    {
        return $db->table('usuarios')
            ->where('codigo_usuario', $codigo)
            ->countAllResults() > 0;
    }
}
