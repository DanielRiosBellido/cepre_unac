<?php

namespace App\Libraries;

use CodeIgniter\Database\BaseConnection;
use CodeIgniter\HTTP\Files\UploadedFile;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Gestión centralizada de archivos privados de estudiantes (foto carné 3:4 y carné CONADIS).
 * - Almacenamiento exclusivo fuera de public/ (writable/uploads/fotos/YYYY/MM/ y writable/uploads/documentos/YYYY/MM/).
 * - Validación en servidor con finfo_file + getimagesize.
 * - Eliminación segura con unlink solo cuando ningún registro de usuarios ni preinscripciones referencia la ruta.
 * - Entrega con realpath restringido a writable/uploads/, Content-Type real, nosniff y Cache-Control: private, no-store.
 */
class ArchivoPrivadoService
{
    public const MAX_FOTO_BYTES    = 3145728; // 3 MB
    public const MAX_CONADIS_BYTES = 5242880; // 5 MB

    public const MIME_FOTOS = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];

    public const MIME_DOCUMENTOS = [
        'image/jpeg'      => 'jpg',
        'image/png'       => 'png',
        'image/webp'      => 'webp',
        'application/pdf' => 'pdf',
    ];

    /**
     * Valida y guarda una foto carné en writable/uploads/fotos/YYYY/MM/.
     *
     * @return array{ok:bool, presente:bool, ruta:?string, abs:?string, mime:?string, error:?string}
     */
    public function guardarFoto(?UploadedFile $archivo, bool $obligatorio = false): array
    {
        return $this->validarYGuardar($archivo, 'fotos', self::MIME_FOTOS, self::MAX_FOTO_BYTES, true, $obligatorio, 'foto carné');
    }

    /**
     * Valida y guarda un documento CONADIS en writable/uploads/documentos/YYYY/MM/.
     *
     * @return array{ok:bool, presente:bool, ruta:?string, abs:?string, mime:?string, error:?string}
     */
    public function guardarConadis(?UploadedFile $archivo, bool $obligatorio = false): array
    {
        return $this->validarYGuardar($archivo, 'documentos', self::MIME_DOCUMENTOS, self::MAX_CONADIS_BYTES, false, $obligatorio, 'carné CONADIS');
    }

    /**
     * Elimina un archivo en writable/uploads/ solo si ningún otro registro de `usuarios` ni `preinscripciones` lo referencia.
     */
    public function eliminarSiNoReferenciado(?string $rutaRel, BaseConnection $db): bool
    {
        if ($rutaRel === null || trim($rutaRel) === '') {
            return false;
        }

        $rutaNormal = trim($rutaRel);

        $refsUsuarios = $db->table('usuarios')
            ->groupStart()
                ->where('foto_path', $rutaNormal)
                ->orWhere('conadis_path', $rutaNormal)
            ->groupEnd()
            ->countAllResults();

        if ($refsUsuarios > 0) {
            return false;
        }

        $refsPre = $db->table('preinscripciones')
            ->groupStart()
                ->where('foto_ruta', $rutaNormal)
                ->orWhere('conadis_ruta', $rutaNormal)
            ->groupEnd()
            ->countAllResults();

        if ($refsPre > 0) {
            return false;
        }

        $rutaAbs = $this->resolverRutaSegura($rutaNormal);
        if ($rutaAbs !== null && is_file($rutaAbs)) {
            return @unlink($rutaAbs);
        }

        return false;
    }

    /**
     * Sirve un archivo privado desde writable/uploads/ con cabeceras de seguridad estrictas.
     */
    public function servirArchivo(
        ?string $rutaRel,
        ResponseInterface $response,
        string $nombreBase = 'archivo',
        bool $descargar = false,
        bool $soloImagen = false
    ): ResponseInterface {
        if ($rutaRel === null || trim($rutaRel) === '') {
            return $response->setStatusCode(404)->setBody('Archivo no disponible.');
        }

        $rutaAbs = $this->resolverRutaSegura($rutaRel);
        if ($rutaAbs === null || !is_file($rutaAbs) || !is_readable($rutaAbs)) {
            return $response->setStatusCode(404)->setBody('Archivo privado no encontrado.');
        }

        $mimeReal = $this->detectarMimeReal($rutaAbs);
        $permitidos = $soloImagen ? self::MIME_FOTOS : self::MIME_DOCUMENTOS;

        if (!array_key_exists($mimeReal, $permitidos)) {
            return $response->setStatusCode(403)->setBody('Tipo de archivo no permitido.');
        }

        $ext          = $permitidos[$mimeReal];
        $nombreSeguro = preg_replace('/[^A-Za-z0-9._-]/', '_', $nombreBase) ?: 'archivo';
        if (!str_ends_with(strtolower($nombreSeguro), '.' . $ext)) {
            $nombreSeguro .= '.' . $ext;
        }
        $disposicion = $descargar ? 'attachment' : 'inline';

        return $response
            ->setHeader('Content-Type', $mimeReal)
            ->setHeader('Content-Disposition', $disposicion . '; filename="' . $nombreSeguro . '"')
            ->setHeader('X-Content-Type-Options', 'nosniff')
            ->setHeader('Cache-Control', 'private, no-store')
            ->setBody((string) file_get_contents($rutaAbs));
    }

    /**
     * Resuelve realpath validando estrictamente que resida dentro de writable/uploads/.
     */
    public function resolverRutaSegura(string $rutaRel): ?string
    {
        $baseUploads = realpath(WRITEPATH . 'uploads');
        if ($baseUploads === false) {
            return null;
        }

        $relLimpia = ltrim(str_replace(['/', '\\'], DIRECTORY_SEPARATOR, trim($rutaRel)), DIRECTORY_SEPARATOR);
        if ($relLimpia === '' || str_contains($relLimpia, '..')) {
            return null;
        }

        $rutaAbs = realpath(WRITEPATH . $relLimpia);
        if ($rutaAbs === false || !str_starts_with($rutaAbs, $baseUploads . DIRECTORY_SEPARATOR)) {
            return null;
        }

        return $rutaAbs;
    }

    /**
     * @param array<string,string> $mimesPermitidos
     * @return array{ok:bool, presente:bool, ruta:?string, abs:?string, mime:?string, error:?string}
     */
    private function validarYGuardar(
        ?UploadedFile $archivo,
        string $carpeta,
        array $mimesPermitidos,
        int $maxBytes,
        bool $exigirImagen,
        bool $obligatorio,
        string $etiqueta
    ): array {
        if (!$archivo || $archivo->getError() === UPLOAD_ERR_NO_FILE) {
            if ($obligatorio) {
                return ['ok' => false, 'presente' => false, 'ruta' => null, 'abs' => null, 'mime' => null, 'error' => "Debes seleccionar un archivo de {$etiqueta}."];
            }
            return ['ok' => true, 'presente' => false, 'ruta' => null, 'abs' => null, 'mime' => null, 'error' => null];
        }

        if (!$archivo->isValid() || $archivo->hasMoved()) {
            return ['ok' => false, 'presente' => false, 'ruta' => null, 'abs' => null, 'mime' => null, 'error' => "No se pudo recibir el archivo de {$etiqueta}."];
        }

        $maxMb = (int) round($maxBytes / 1048576);
        if ($archivo->getSize() <= 0 || $archivo->getSize() > $maxBytes) {
            return ['ok' => false, 'presente' => false, 'ruta' => null, 'abs' => null, 'mime' => null, 'error' => "El archivo de {$etiqueta} supera el máximo permitido de {$maxMb} MB."];
        }

        $rutaTemp = $archivo->getTempName();
        if (!is_file($rutaTemp)) {
            return ['ok' => false, 'presente' => false, 'ruta' => null, 'abs' => null, 'mime' => null, 'error' => "Archivo temporal de {$etiqueta} no disponible."];
        }

        $mimeReal = $this->detectarMimeReal($rutaTemp);
        if (!array_key_exists($mimeReal, $mimesPermitidos)) {
            $extTxt = implode(', ', array_unique(array_map('strtoupper', array_values($mimesPermitidos))));
            return ['ok' => false, 'presente' => false, 'ruta' => null, 'abs' => null, 'mime' => null, 'error' => "Formato de {$etiqueta} no permitido. Usa únicamente {$extTxt}."];
        }

        // Validar integridad real con getimagesize() para cualquier imagen
        if ($exigirImagen || str_starts_with($mimeReal, 'image/')) {
            $infoImg = @getimagesize($rutaTemp);
            if ($infoImg === false || empty($infoImg[0]) || empty($infoImg[1]) || empty($infoImg['mime']) || $infoImg['mime'] !== $mimeReal) {
                return ['ok' => false, 'presente' => false, 'ruta' => null, 'abs' => null, 'mime' => null, 'error' => "La imagen de {$etiqueta} está dañada o no corresponde a un formato de imagen válido."];
            }
        }

        $extSegura = $mimesPermitidos[$mimeReal];
        $subDirRel = 'uploads/' . $carpeta . '/' . date('Y') . '/' . date('m');
        $dirAbs    = WRITEPATH . str_replace('/', DIRECTORY_SEPARATOR, $subDirRel);

        if (!is_dir($dirAbs) && !mkdir($dirAbs, 0755, true) && !is_dir($dirAbs)) {
            return ['ok' => false, 'presente' => false, 'ruta' => null, 'abs' => null, 'mime' => null, 'error' => "No se pudo preparar el almacenamiento privado de {$etiqueta}."];
        }

        $nombreSeguro = bin2hex(random_bytes(16)) . '.' . $extSegura;
        $archivo->move($dirAbs, $nombreSeguro);

        $rutaAbs = $dirAbs . DIRECTORY_SEPARATOR . $nombreSeguro;
        if (!is_file($rutaAbs)) {
            return ['ok' => false, 'presente' => false, 'ruta' => null, 'abs' => null, 'mime' => null, 'error' => "No se pudo guardar el archivo de {$etiqueta}."];
        }

        return [
            'ok'       => true,
            'presente' => true,
            'ruta'     => $subDirRel . '/' . $nombreSeguro,
            'abs'      => $rutaAbs,
            'mime'     => $mimeReal,
            'error'    => null,
        ];
    }

    private function detectarMimeReal(string $rutaAbs): string
    {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        if ($finfo === false) {
            return '';
        }
        $mime = (string) finfo_file($finfo, $rutaAbs);
        finfo_close($finfo);
        return $mime;
    }
}
