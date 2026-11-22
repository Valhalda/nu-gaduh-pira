<?php
declare(strict_types=1);

/**
 * Perlindungan CSRF (Cross-Site Request Forgery)
 * Menggunakan random_bytes(32) dan perbandingan konstan hash_equals().
 */

function csrf_token(): string
{
    if (empty($_SESSION['_csrf_token']) || !is_string($_SESSION['_csrf_token'])) {
        $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['_csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf_token(?string $submittedToken): bool
{
    $sessionToken = $_SESSION['_csrf_token'] ?? '';
    if (!is_string($sessionToken) || $sessionToken === '' || !is_string($submittedToken) || $submittedToken === '') {
        return false;
    }
    return hash_equals($sessionToken, $submittedToken);
}

function require_csrf_token(): void
{
    $token = $_POST['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null);
    if (!verify_csrf_token(is_string($token) ? $token : null)) {
        render_error_page(
            403,
            'Permintaan Tidak Dapat Diverifikasi',
            'Token keamanan formulir tidak cocok atau sesi telah kedaluwarsa. Muat ulang halaman lalu coba kembali.',
            base_url('login.php')
        );
    }
}
