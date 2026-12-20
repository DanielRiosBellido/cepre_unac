<?php

declare(strict_types=1);

/**
 * Ejecutor automático de migraciones SQL incrementales para CEPRE-UNAC.
 *
 * Uso (CLI únicamente):
 *   php app/Database/aplicar_migraciones.php
 *   php app/Database/aplicar_migraciones.php --no-backup
 *
 * - Lee credenciales database.default.* desde .env (con fallback local XAMPP).
 * - Registra historial en la tabla `migraciones_sql`.
 * - Solo procesa archivos *.sql dentro de app/Database/migraciones/ (orden natural).
 * - Antes de aplicar migraciones pendientes genera respaldo en ../backups/ (retiene 5).
 */

if (PHP_SAPI !== 'cli') {
    if (function_exists('http_response_code')) {
        http_response_code(403);
    }
    echo "Este script solo puede ejecutarse por linea de comandos (CLI).\n";
    exit(1);
}

date_default_timezone_set('America/Lima');

$args     = array_slice($argv ?? [], 1);
$noBackup = in_array('--no-backup', $args, true);

$rootDir = dirname(__DIR__, 2);
$envPath = $rootDir . DIRECTORY_SEPARATOR . '.env';
$migDir  = __DIR__ . DIRECTORY_SEPARATOR . 'migraciones';

/**
 * Parsea un archivo .env respetando comillas simples/dobles y simbolos (@, #, $, etc.).
 *
 * @return array<string, string>
 */
function cargarDotEnv(string $ruta): array
{
    if (!is_file($ruta) || !is_readable($ruta)) {
        return [];
    }

    $vars   = [];
    $lineas = file($ruta, FILE_IGNORE_NEW_LINES);
    if ($lineas === false) {
        return [];
    }

    foreach ($lineas as $linea) {
        $linea = ltrim($linea);
        if ($linea === '' || $linea[0] === '#' || $linea[0] === ';') {
            continue;
        }

        $posIgual = strpos($linea, '=');
        if ($posIgual === false) {
            continue;
        }

        $clave = trim(substr($linea, 0, $posIgual));
        if (str_starts_with($clave, 'export ')) {
            $clave = trim(substr($clave, 7));
        }
        if ($clave === '') {
            continue;
        }

        $valorRaw = ltrim(substr($linea, $posIgual + 1));
        $valor    = '';

        if ($valorRaw !== '' && ($valorRaw[0] === '"' || $valorRaw[0] === "'")) {
            $comilla = $valorRaw[0];
            $len     = strlen($valorRaw);
            $buf     = '';
            for ($i = 1; $i < $len; $i++) {
                $ch = $valorRaw[$i];
                if ($comilla === '"' && $ch === '\\' && $i + 1 < $len) {
                    $sig = $valorRaw[$i + 1];
                    if ($sig === '"' || $sig === '\\' || $sig === '$') {
                        $buf .= $sig;
                        $i++;
                        continue;
                    }
                }
                if ($ch === $comilla) {
                    break;
                }
                $buf .= $ch;
            }
            $valor = $buf;
        } else {
            // Sin comillas: solo elimina comentario inline precedido por espacio
            $valor = trim((string) preg_replace('/\s+#.*$/', '', $valorRaw));
        }

        $vars[$clave] = $valor;
    }

    return $vars;
}

/**
 * Obtiene una clave de .env soportando notacion con punto o guion bajo.
 *
 * @param array<string, string> $env
 */
function envValor(array $env, string $clavePunto, string $default): string
{
    if (array_key_exists($clavePunto, $env)) {
        return $env[$clavePunto];
    }
    $claveGuion = str_replace('.', '_', $clavePunto);
    if (array_key_exists($claveGuion, $env)) {
        return $env[$claveGuion];
    }
    return $default;
}

/**
 * Elimina clausulas DEFINER=... para compatibilidad en hosting compartido.
 */
function limpiarDefiners(string $sql): string
{
    $sql = (string) preg_replace('/^\xEF\xBB\xBF/', '', $sql);
    $sql = (string) preg_replace('/\/\*!\d+\s+DEFINER\s*=\s*`[^`]+`@`[^`]+`\s*\*\//i', '', $sql);
    $sql = (string) preg_replace('/\bDEFINER\s*=\s*(?:`[^`]+`|[\'"][^\'"]+[\'"]|[^\s@]+)@(?:`[^`]+`|[\'"][^\'"]+[\'"]|[^\s]+)/i', '', $sql);
    $sql = (string) preg_replace('/\bCREATE\s{2,}(TRIGGER|PROCEDURE|FUNCTION|ALGORITHM|VIEW)/i', 'CREATE $1', $sql);
    return $sql;
}

/**
 * Genera respaldo pre-migracion con mysqldump usando MYSQL_PWD y rota a 5 archivos.
 */
function generarRespaldo(string $rootDir, string $host, int $port, string $user, string $pass, string $db): string
{
    $backupDir = dirname($rootDir) . DIRECTORY_SEPARATOR . 'backups';
    if (!is_dir($backupDir) && !mkdir($backupDir, 0755, true) && !is_dir($backupDir)) {
        throw new RuntimeException("No se pudo crear el directorio de respaldos: {$backupDir}");
    }

    $archivo = $backupDir . DIRECTORY_SEPARATOR . 'pre_migracion_' . date('Ymd_His') . '.sql';

    $mysqldump = 'mysqldump';
    if (DIRECTORY_SEPARATOR === '\\' && is_file('C:\\xampp\\mysql\\bin\\mysqldump.exe')) {
        $mysqldump = 'C:\\xampp\\mysql\\bin\\mysqldump.exe';
    }

    $cmd = [
        $mysqldump,
        '--host=' . $host,
        '--port=' . $port,
        '--user=' . $user,
        '--default-character-set=utf8mb4',
        '--triggers',
        '--routines',
        '--single-transaction',
        '--result-file=' . $archivo,
        $db,
    ];

    $envProc = getenv();
    if (!is_array($envProc)) {
        $envProc = [];
    }
    if ($pass !== '') {
        $envProc['MYSQL_PWD'] = $pass;
    } else {
        unset($envProc['MYSQL_PWD']);
    }

    $descriptors = [
        0 => ['pipe', 'r'],
        1 => ['pipe', 'w'],
        2 => ['pipe', 'w'],
    ];

    $proc = @proc_open($cmd, $descriptors, $pipes, $rootDir, $envProc);
    if (!is_resource($proc)) {
        throw new RuntimeException("No se pudo iniciar mysqldump ({$mysqldump}).");
    }

    fclose($pipes[0]);
    $stdout = stream_get_contents($pipes[1]);
    $stderr = stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);

    $exitCode = proc_close($proc);
    if ($exitCode !== 0 || !is_file($archivo) || filesize($archivo) === 0) {
        if (is_file($archivo)) {
            @unlink($archivo);
        }
        $detalle = trim((string) ($stderr ?: $stdout));
        throw new RuntimeException("mysqldump fallo (codigo {$exitCode}): {$detalle}");
    }

    // Conservar solo los ultimos 5 respaldos pre_migracion_*.sql
    $respaldos = glob($backupDir . DIRECTORY_SEPARATOR . 'pre_migracion_*.sql') ?: [];
    rsort($respaldos, SORT_STRING);
    foreach (array_slice($respaldos, 5) as $antiguo) {
        @unlink($antiguo);
    }

    return $archivo;
}

// 1. Cargar credenciales desde .env (con fallback local XAMPP)
$env  = cargarDotEnv($envPath);
$host = envValor($env, 'database.default.hostname', 'localhost');
$user = envValor($env, 'database.default.username', 'root');
$pass = envValor($env, 'database.default.password', '');
$db   = envValor($env, 'database.default.database', 'cepre_unac_virtual');
$port = (int) envValor($env, 'database.default.port', '3306');
if ($port <= 0) {
    $port = 3306;
}

// 2. Conectar a MySQL en utf8mb4
mysqli_report(MYSQLI_REPORT_OFF);
$mysqli = @new mysqli($host, $user, $pass, $db, $port);
if ($mysqli->connect_errno !== 0) {
    fwrite(STDERR, "[ERROR] No se pudo conectar a MySQL ({$host}:{$port}/{$db}): {$mysqli->connect_error}\n");
    exit(1);
}
if (!$mysqli->set_charset('utf8mb4')) {
    fwrite(STDERR, "[ERROR] No se pudo establecer charset utf8mb4: {$mysqli->error}\n");
    $mysqli->close();
    exit(1);
}
if (!$mysqli->query("SET time_zone = '-05:00'")) {
    fwrite(STDERR, "[ERROR] No se pudo sincronizar time_zone '-05:00': {$mysqli->error}\n");
    $mysqli->close();
    exit(1);
}

// 3. Crear tabla de control si no existe
$sqlTabla = <<<SQL
CREATE TABLE IF NOT EXISTS `migraciones_sql` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `archivo` VARCHAR(190) NOT NULL UNIQUE,
    `checksum` CHAR(64) NOT NULL,
    `aplicado_en` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL;

if (!$mysqli->query($sqlTabla)) {
    fwrite(STDERR, "[ERROR] No se pudo crear/verificar la tabla migraciones_sql: {$mysqli->error}\n");
    $mysqli->close();
    exit(1);
}

// 4. Listar archivos *.sql pendientes en app/Database/migraciones/
if (!is_dir($migDir)) {
    echo "Sin migraciones pendientes.\n";
    $mysqli->close();
    exit(0);
}

$archivosRuta = glob($migDir . DIRECTORY_SEPARATOR . '*.sql') ?: [];
natsort($archivosRuta);

$aplicadas = [];
$res = $mysqli->query('SELECT archivo FROM migraciones_sql');
if ($res === false) {
    fwrite(STDERR, "[ERROR] No se pudo consultar migraciones_sql: {$mysqli->error}\n");
    $mysqli->close();
    exit(1);
}
while ($fila = $res->fetch_assoc()) {
    $aplicadas[$fila['archivo']] = true;
}
$res->free();

$pendientes = [];
foreach ($archivosRuta as $ruta) {
    $nombre = basename($ruta);
    if (!isset($aplicadas[$nombre])) {
        $pendientes[$nombre] = $ruta;
    }
}

if (empty($pendientes)) {
    echo "Sin migraciones pendientes.\n";
    $mysqli->close();
    exit(0);
}

echo 'Migraciones pendientes detectadas: ' . count($pendientes) . "\n";

// 5. Generar respaldo previo (salvo --no-backup)
if (!$noBackup) {
    try {
        $rutaBackup = generarRespaldo($rootDir, $host, $port, $user, $pass, $db);
        echo "[BACKUP] Respaldo generado: {$rutaBackup}\n";
    } catch (Throwable $e) {
        fwrite(STDERR, "[ERROR] Fallo el respaldo previo. Migracion abortada: {$e->getMessage()}\n");
        $mysqli->close();
        exit(1);
    }
} else {
    echo "[AVISO] Respaldo previo omitido (--no-backup).\n";
}

// 6. Ejecutar cada migracion pendiente
$stmtInsert = $mysqli->prepare('INSERT INTO migraciones_sql (archivo, checksum) VALUES (?, ?)');
if ($stmtInsert === false) {
    fwrite(STDERR, "[ERROR] No se pudo preparar registro en migraciones_sql: {$mysqli->error}\n");
    $mysqli->close();
    exit(1);
}

foreach ($pendientes as $nombre => $ruta) {
    $rawSql = file_get_contents($ruta);
    if ($rawSql === false) {
        fwrite(STDERR, "[ERROR] No se pudo leer el archivo de migracion: {$nombre}\n");
        $stmtInsert->close();
        $mysqli->close();
        exit(1);
    }

    $checksum = hash('sha256', $rawSql);
    $sql      = trim(limpiarDefiners($rawSql));

    echo "[APLICANDO] {$nombre}...\n";

    if ($sql !== '') {
        if (!$mysqli->multi_query($sql)) {
            fwrite(STDERR, "[ERROR] Fallo en {$nombre}: ({$mysqli->errno}) {$mysqli->error}\n");
            $stmtInsert->close();
            $mysqli->close();
            exit(1);
        }

        do {
            if ($result = $mysqli->store_result()) {
                $result->free();
            }
            if ($mysqli->errno !== 0) {
                fwrite(STDERR, "[ERROR] Fallo en {$nombre}: ({$mysqli->errno}) {$mysqli->error}\n");
                $stmtInsert->close();
                $mysqli->close();
                exit(1);
            }
        } while ($mysqli->more_results() && $mysqli->next_result());

        if ($mysqli->errno !== 0) {
            fwrite(STDERR, "[ERROR] Fallo en {$nombre}: ({$mysqli->errno}) {$mysqli->error}\n");
            $stmtInsert->close();
            $mysqli->close();
            exit(1);
        }
    }

    $stmtInsert->bind_param('ss', $nombre, $checksum);
    if (!$stmtInsert->execute()) {
        fwrite(STDERR, "[ERROR] Migracion ejecutada pero fallo el registro en migraciones_sql ({$nombre}): {$stmtInsert->error}\n");
        $stmtInsert->close();
        $mysqli->close();
        exit(1);
    }

    echo "[OK] {$nombre} registrada (sha256: " . substr($checksum, 0, 12) . "...)\n";
}

$stmtInsert->close();
$mysqli->close();
echo "Migraciones aplicadas correctamente.\n";
exit(0);
