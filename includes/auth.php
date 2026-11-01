<?php
declare(strict_types=1);

/** Data pengguna aktif dari session, atau null jika belum login. */
function current_user(): ?array
{
    return isset($_SESSION['user']) && is_array($_SESSION['user'])
        ? $_SESSION['user']
        : null;
}

/** Wajibkan login. */
function require_login(): void
{
    if (current_user() === null) {
        set_flash('error', 'Silakan login terlebih dahulu.');
        redirect('/SIBACA/login.html');
    }
}

/** Wajibkan salah satu role yang diizinkan. */
function require_role(array $allowedRoles): void
{
    require_login();

    $role = current_user()['role'] ?? '';
    if (!in_array($role, $allowedRoles, true)) {
        http_response_code(403);
        exit('403 - Anda tidak memiliki izin untuk mengakses halaman ini.');
    }
}

/** Arah dashboard berdasarkan role pengguna. */
function dashboard_path(string $role): string
{
    return match ($role) {
        'admin' => '/SIBACA/admin/dashboard.php',
        'guru'  => '/SIBACA/guru/dashboard.php',
        'siswa' => '/SIBACA/siswa/dashboard.php',
        default => '/SIBACA/login.html',
    };
}
