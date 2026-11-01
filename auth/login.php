<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/SIBACA/login.html');
}

if (!verify_csrf($_POST['_csrf'] ?? null)) {
    http_response_code(419);
    exit('Sesi formulir tidak valid. Muat ulang halaman login dan coba kembali.');
}

$role = (string) ($_POST['role'] ?? '');
$identifier = trim((string) ($_POST['identifier'] ?? ''));
$password = (string) ($_POST['password'] ?? '');

if (!in_array($role, ['admin', 'guru', 'siswa'], true)
    || $identifier === ''
    || $password === '') {
    set_flash('error', 'Lengkapi identitas login dan password.');
    redirect('/SIBACA/login.html');
}

$column = $role === 'siswa' ? 'nisn' : 'username';

try {
    // Nama kolom dipilih hanya dari whitelist di atas, nilai tetap parameter PDO.
    $sql = "SELECT id, nisn, username, nama_lengkap, password_hash, role, kelas_id, status
            FROM users
            WHERE {$column} = :identifier AND role = :role
            LIMIT 1";
    $statement = db()->prepare($sql);
    $statement->execute([
        'identifier' => $identifier,
        'role' => $role,
    ]);
    $user = $statement->fetch();

    if (!$user
        || $user['status'] !== 'aktif'
        || !password_verify($password, $user['password_hash'])) {
        set_flash('error', 'Identitas atau password tidak sesuai.');
        redirect('/SIBACA/login.html');
    }

    if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
        $rehash = db()->prepare('UPDATE users SET password_hash = :hash WHERE id = :id');
        $rehash->execute([
            'hash' => password_hash($password, PASSWORD_DEFAULT),
            'id' => $user['id'],
        ]);
    }

    session_regenerate_id(true);
    unset($user['password_hash']);
    $_SESSION['user'] = $user;

    $updateLogin = db()->prepare('UPDATE users SET last_login_at = NOW() WHERE id = :id');
    $updateLogin->execute(['id' => $user['id']]);

    redirect(dashboard_path($user['role']));
} catch (RuntimeException $exception) {
    error_log('[SIBACA LOGIN] ' . $exception->getMessage());
    http_response_code(503);
    exit('Layanan login sedang tidak tersedia. Silakan coba kembali.');
} catch (PDOException $exception) {
    error_log('[SIBACA LOGIN] ' . $exception->getMessage());
    http_response_code(500);
    exit('Terjadi kesalahan saat memproses login.');
}
