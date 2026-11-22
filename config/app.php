<?php
declare(strict_types=1);

/**
 * Konfigurasi Global Aplikasi SIBACA
 * Target instalasi default: C:\xampp\htdocs\SIBACA (http://localhost/SIBACA/)
 */

if (defined('SIBACA_APP_LOADED')) {
    return;
}
define('SIBACA_APP_LOADED', true);

date_default_timezone_set('Asia/Jakarta');

define('SIBACA_ROOT_PATH', dirname(__DIR__));

// Muat konfigurasi lokal opsional jika tersedia (tidak di-commit ke Git)
$localConfigFile = __DIR__ . '/config.local.php';
$sibacaLocalConfig = [];
if (is_file($localConfigFile)) {
    $loadedLocal = require $localConfigFile;
    if (is_array($loadedLocal)) {
        $sibacaLocalConfig = $loadedLocal;
    }
}

/**
 * Ambil nilai konfigurasi dari environment variable atau config.local.php
 */
function sibaca_env(string $key, string $default = ''): string
{
    global $sibacaLocalConfig;
    $envVal = getenv($key);
    if ($envVal !== false && $envVal !== '') {
        return (string) $envVal;
    }
    if (isset($_ENV[$key]) && $_ENV[$key] !== '') {
        return (string) $_ENV[$key];
    }
    if (isset($sibacaLocalConfig[$key]) && $sibacaLocalConfig[$key] !== '') {
        return (string) $sibacaLocalConfig[$key];
    }
    return $default;
}

define('SIBACA_APP_NAME', 'SIBACA');
define('SIBACA_APP_ENV', sibaca_env('SIBACA_APP_ENV', 'local')); // 'local' atau 'production'

/**
 * Deteksi base path secara dinamis agar kompatibel dengan subfolder /SIBACA/ di XAMPP
 * maupun domain root, serta mendukung override manual via SIBACA_BASE_URL.
 */
function sibaca_detect_base_path(): string
{
    $configured = sibaca_env('SIBACA_BASE_URL', '');
    if ($configured !== '') {
        $parsedPath = parse_url($configured, PHP_URL_PATH);
        $path = $parsedPath !== null ? $parsedPath : $configured;
        return rtrim('/' . ltrim($path, '/'), '/');
    }

    $docRoot = isset($_SERVER['DOCUMENT_ROOT']) ? str_replace('\\', '/', realpath((string) $_SERVER['DOCUMENT_ROOT']) ?: '') : '';
    $appRoot = str_replace('\\', '/', realpath(SIBACA_ROOT_PATH) ?: '');

    if ($docRoot !== '' && $appRoot !== '' && str_starts_with(strtolower($appRoot), strtolower($docRoot))) {
        $relative = substr($appRoot, strlen($docRoot));
        $relative = '/' . trim((string) $relative, '/');
        return $relative === '/' ? '' : $relative;
    }

    return '/SIBACA';
}

define('SIBACA_BASE_PATH', sibaca_detect_base_path());

// Pengaturan Session & Keamanan
define('SIBACA_SESSION_NAME', 'SIBACA_SESSID');
define('SIBACA_SESSION_IDLE_TIMEOUT', 1800); // 30 menit tidak aktif
define('SIBACA_LOGIN_MAX_ATTEMPTS', 5);
define('SIBACA_LOGIN_LOCKOUT_SECONDS', 300); // 5 menit jeda jika gagal 5x

// Konfigurasi pelaporan error yang aman untuk production
if (SIBACA_APP_ENV === 'production') {
    ini_set('display_errors', '0');
    error_reporting(E_ALL & ~E_DEPRECATED & ~E_STRICT);
} else {
    ini_set('display_errors', '0'); // Tetap sembunyikan stack trace mentah ke browser siswa
    ini_set('log_errors', '1');
    error_reporting(E_ALL);
}
