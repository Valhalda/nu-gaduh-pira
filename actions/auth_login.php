<?php
declare(strict_types=1);

/**
 * Controller Action: Login Pengguna SIBACA (POST)
 * - Verifikasi metode POST & CSRF token
 * - Validasi input server-side
 * - Verifikasi PDO prepared statement + password_verify()
 * - Pengalihan aman sesuai role (siswa, guru, admin)
 */

require_once dirname(__DIR__) . '/includes/bootstrap.php';

if (!is_post()) {
    redirect('login.php');
}

require_csrf_token();

$validation = validate_login_input($_POST);
if (!$validation['valid']) {
    set_old_input([
        'username'  => $validation['data']['username'],
        'role_user' => $_POST['role_user'] ?? 'siswa',
    ]);
    $firstError = reset($validation['errors']) ?: 'Periksa kembali data masuk yang diisi.';
    if (wants_json()) {
        json_response([
            'ok'      => false,
            'message' => $firstError,
            'errors'  => $validation['errors'],
        ], 422);
    }
    set_flash('warning', 'Data Belum Lengkap', $firstError);
    redirect('login.php');
}

try {
    $pdo = sibaca_db();
    $result = attempt_login(
        $pdo,
        $validation['data']['username'],
        $validation['data']['password'],
        $validation['data']['role_user']
    );
} catch (Throwable $e) {
    error_log('[SIBACA Login Controller] ' . $e->getMessage());
    if (wants_json()) {
        json_response([
            'ok'      => false,
            'message' => 'Terjadi gangguan saat memproses masuk. Pastikan layanan MySQL XAMPP aktif.',
        ], 500);
    }
    set_flash('danger', 'Gangguan Sistem', 'Terjadi gangguan saat memproses masuk. Pastikan layanan MySQL XAMPP aktif.');
    redirect('login.php');
}

if (!$result['ok']) {
    set_old_input([
        'username'  => $validation['data']['username'],
        'role_user' => $_POST['role_user'] ?? 'siswa',
    ]);
    if (wants_json()) {
        json_response([
            'ok'      => false,
            'message' => $result['message'],
        ], 401);
    }
    set_flash('danger', 'Gagal Masuk', $result['message']);
    redirect('login.php');
}

clear_old_input();

$user = $result['user'];
$role = (string) $user['role'];
$targetUrl = role_home_url($role);

// Gunakan intended_url hanya jika valid, relatif, dan sesuai otorisasi role
$intended = sanitize_relative_path($_SESSION['_intended_url'] ?? null);
unset($_SESSION['_intended_url']);

if ($intended !== null) {
    $canVisitIntended = true;
    if (str_starts_with($intended, 'admin/') && $role !== 'admin') {
        $canVisitIntended = false;
    } elseif (str_starts_with($intended, 'guru/') && !in_array($role, ['guru', 'admin'], true)) {
        $canVisitIntended = false;
    }
    if ($canVisitIntended) {
        $targetUrl = base_url($intended);
    }
}

set_flash('success', 'Selamat Datang, ' . $user['nama_lengkap'] . '!', 'Kamu berhasil masuk ke ruang belajar SIBACA.');

if (wants_json()) {
    json_response([
        'ok'           => true,
        'message'      => 'Berhasil masuk ke SIBACA.',
        'redirect_url' => $targetUrl,
        'user'         => $user,
        'csrf_token'   => csrf_token(),
    ], 200);
}

header('Location: ' . $targetUrl, true, 302);
exit;
