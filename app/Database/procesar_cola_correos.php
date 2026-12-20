<?php

declare(strict_types=1);

/**
 * Worker CLI para despachar la cola persistente de correos (`cola_correos`).
 *
 * Uso exclusivo por CLI / Cron:
 *   php app/Database/procesar_cola_correos.php --limit=20
 */

if (PHP_SAPI !== 'cli') {
    if (function_exists('http_response_code')) {
        http_response_code(403);
    }
    echo "Este script solo puede ejecutarse por linea de comandos (CLI).\n";
    exit(1);
}

date_default_timezone_set('America/Lima');

// Parsear --limit=N
$limite = 20;
foreach (array_slice($argv ?? [], 1) as $arg) {
    if (str_starts_with($arg, '--limit=')) {
        $val = (int) substr($arg, 8);
        if ($val > 0) {
            $limite = min(200, $val);
        }
    }
}

$rootDir = dirname(__DIR__, 2);
if (!defined('FCPATH')) {
    define('FCPATH', $rootDir . DIRECTORY_SEPARATOR . 'public' . DIRECTORY_SEPARATOR);
}

require $rootDir . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR . 'Config' . DIRECTORY_SEPARATOR . 'Paths.php';
$paths = new \Config\Paths();
require $paths->systemDirectory . '/Boot.php';

if (!defined('ENVIRONMENT')) {
    $envDetectado = getenv('CI_ENVIRONMENT') ?: '';
    if ($envDetectado === '') {
        $envFile = $rootDir . DIRECTORY_SEPARATOR . '.env';
        if (is_file($envFile) && is_readable($envFile)) {
            $contenidoEnv = (string) file_get_contents($envFile);
            if (preg_match('/^\s*CI_ENVIRONMENT\s*=\s*[\'"]?([a-zA-Z0-9_-]+)[\'"]?/m', $contenidoEnv, $m)) {
                $envDetectado = $m[1];
            }
        }
    }
    define('ENVIRONMENT', $envDetectado !== '' ? $envDetectado : 'development');
}

\CodeIgniter\Boot::bootConsole($paths);

// Reafirmar America/Lima tras el boot del framework
date_default_timezone_set('America/Lima');

try {
    $db = \Config\Database::connect();
    $db->query("SET time_zone = '-05:00'");

    $servicio = new \App\Libraries\ColaCorreoService();
    $resumen  = $servicio->procesarLote($limite);

    echo sprintf(
        "[%s] Cola de correos (limite=%d) -> procesados=%d, enviados=%d, reintentos=%d, fallidos=%d, recuperados=%d\n",
        date('Y-m-d H:i:s'),
        $limite,
        $resumen['procesados'],
        $resumen['enviados'],
        $resumen['reintentos'],
        $resumen['fallidos'],
        $resumen['recuperados']
    );
    exit(0);
} catch (\Throwable $e) {
    fwrite(STDERR, '[' . date('Y-m-d H:i:s') . '] ERROR worker cola_correos: ' . $e->getMessage() . "\n");
    exit(1);
}
