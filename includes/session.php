<?php
declare(strict_types=1);

/**
 * Manajemen Session PHP Aman SIBACA
 * - Cookie HttpOnly, SameSite=Lax, Use Strict Mode
 * - Perlindungan idle timeout
 * - Rotasi Session ID berkala
 */

require_once dirname(__DIR__) . '/config/app.php';
require_once __DIR__ . '/helpers.php';

function sibaca_is_https(): bool
{
    if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
        return true;
    }
    if (isset($_SERVER['SERVER_PORT']) && (int) $_SERVER['SERVER_PORT'] === 443) {
        return true;
    }
    if (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https') {
        return true;
    }
    return false;
}

function sibaca_session_start(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    $cookiePath = SIBACA_BASE_PATH === '' ? '/' : SIBACA_BASE_PATH . '/';
    $isHttps = sibaca_is_https();

    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.cookie_httponly', '1');

    session_name(SIBACA_SESSION_NAME);
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => $cookiePath,
        'domain'   => '',
        'secure'   => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    session_start();

    $now = time();

    // Periksa idle timeout jika user sudah login
    if (isset($_SESSION['auth_user']['id'])) {
        $lastActivity = (int) ($_SESSION['_last_activity'] ?? $now);
        if (($now - $lastActivity) > SIBACA_SESSION_IDLE_TIMEOUT) {
            sibaca_session_destroy_all();
            session_start();
            set_flash('warning', 'Sesi Berakhir', 'Kamu tidak aktif selama 30 menit. Silakan masuk kembali untuk melanjutkan.');
            return;
        }
    }

    $_SESSION['_last_activity'] = $now;

    // Rotasi session ID secara berkala setiap 15 menit
    if (!isset($_SESSION['_created_at'])) {
        $_SESSION['_created_at'] = $now;
    } elseif (($now - (int) $_SESSION['_created_at']) > 900) {
        session_regenerate_id(true);
        $_SESSION['_created_at'] = $now;
    }
}

function sibaca_session_destroy_all(): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        return;
    }

    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            [
                'expires'  => time() - 42000,
                'path'     => $params['path'] ?? '/',
                'domain'   => $params['domain'] ?? '',
                'secure'   => (bool) ($params['secure'] ?? false),
                'httponly' => true,
                'samesite' => $params['samesite'] ?? 'Lax',
            ]
        );
    }

    session_destroy();
}
