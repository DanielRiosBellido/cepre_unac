<?php

/**
 * The goal of this file is to allow developers a location
 * where they can overwrite core procedural functions and
 * replace them with their own. This file is loaded during
 * the bootstrap process and is called during the framework's
 * execution.
 *
 * This can be looked at as a `master helper` file that is
 * loaded early on, and may also contain additional functions
 * that you'd like to use throughout your entire application
 *
 * @see: https://codeigniter.com/user_guide/extending/common.html
 */

if (! function_exists('formatear_salon')) {
    /**
     * Formatea el nombre de salón evitando duplicar el código de aula física
     * cuando el nombre de la sección ya lo contiene (ej. "Aula 101" + "101" => "Aula 101";
     * "Sección A" + "101" => "Sección A (101)").
     */
    function formatear_salon(?string $nombreSeccion, ?string $codigoFisico = null, bool $esVirtual = false): string
    {
        $nombre = trim((string) $nombreSeccion);
        $codigo = trim((string) $codigoFisico);

        if ($esVirtual) {
            return $nombre !== '' ? $nombre : 'Virtual';
        }

        if ($nombre === '') {
            return $codigo !== '' ? 'Aula ' . $codigo : 'Por asignar';
        }

        if ($codigo === '') {
            return $nombre;
        }

        if (preg_match('/(?<![\p{L}\p{N}])' . preg_quote($codigo, '/') . '(?![\p{L}\p{N}])/iu', $nombre) === 1) {
            return $nombre;
        }

        return $nombre . ' (' . $codigo . ')';
    }
}
