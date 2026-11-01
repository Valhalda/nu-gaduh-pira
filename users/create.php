<?php
declare(strict_types=1);

/**
 * Endpoint pembuatan akun.
 * Admin boleh membuat akun guru dan siswa.
 * Guru hanya boleh membuat akun siswa.
 * Pembuatan admin baru tidak disediakan melalui endpoint web.
 */
require_once __DIR__ . '/../includes/bootstrap.php';

require_role(['admin', 'guru']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit('Method Not Allowed');
}

if (!verify_csrf($_POST['_csrf'] ?? null)) {
    http_response_code(419);
    exit('Token keamanan tidak valid. Muat ulang formulir.');
}

$actor = current_user();
$requestedRole = (string) ($_POST['role'] ?? '');
$allowedForActor = $actor['role'] === 'admin' ? ['guru', 'siswa'] : ['siswa'];

if (!in_array($requestedRole, $allowedForActor, true)) {
    http_response_code(403);
    exit('Anda tidak diizinkan membuat akun dengan role tersebut.');
}

$name = trim((string) ($_POST['nama_lengkap'] ?? ''));
$password = (string) ($_POST['password'] ?? '');
$username = trim((string) ($_POST['username'] ?? ''));
$nisn = trim((string) ($_POST['nisn'] ?? ''));
$classIdInput = trim((string) ($_POST['kelas_id'] ?? ''));

$errors = [];

if ($name === '' || mb_strlen($name) > 120) {
    $errors[] = 'Nama wajib diisi dan maksimal 120 karakter.';
}

if (strlen($password) < 8) {
    $errors[] = 'Password minimal 8 karakter.';
}

if ($requestedRole === 'siswa') {
    if (!preg_match('/^[0-9]{10}$/', $nisn)) {
        $errors[] = 'NISN siswa harus terdiri dari 10 digit angka.';
    }
    $username = '';
} else {
    if (!preg_match('/^[A-Za-z0-9._-]{4,50}$/', $username)) {
        $errors[] = 'Username guru harus 4-50 karakter (huruf, angka, titik, garis bawah, atau strip).';
    }
    $nisn = '';
}

$classId = null;
if ($classIdInput !== '') {
    if (!ctype_digit($classIdInput) || (int) $classIdInput < 1) {
        $errors[] = 'Pilihan kelas tidak valid.';
    } else {
        $classId = (int) $classIdInput;
    }
}

if ($requestedRole === 'siswa' && $classId === null) {
    $errors[] = 'Kelas wajib dipilih untuk akun siswa.';
}

if ($errors) {
    http_response_code(422);
    exit(implode("\n", $errors));
}

try {
    if ($classId !== null) {
        $checkClass = db()->prepare('SELECT id FROM kelas WHERE id = :id LIMIT 1');
        $checkClass->execute(['id' => $classId]);
        if (!$checkClass->fetch()) {
            http_response_code(422);
            exit('Kelas yang dipilih tidak ditemukan.');
        }
    }

    $insert = db()->prepare(
        'INSERT INTO users (nisn, username, nama_lengkap, password_hash, role, kelas_id, status)
         VALUES (:nisn, :username, :nama, :password_hash, :role, :kelas_id, "aktif")'
    );

    $insert->execute([
        'nisn' => $nisn !== '' ? $nisn : null,
        'username' => $username !== '' ? $username : null,
        'nama' => $name,
        'password_hash' => password_hash($password, PASSWORD_DEFAULT),
        'role' => $requestedRole,
        'kelas_id' => $classId,
    ]);

    set_flash('success', 'Akun ' . $requestedRole . ' berhasil dibuat.');
    $destination = $actor['role'] === 'admin'
        ? '/SIBACA/admin/users/index.php'
        : '/SIBACA/guru/users/index.php';
    redirect($destination);
} catch (PDOException $exception) {
    error_log('[SIBACA CREATE USER] ' . $exception->getMessage());
    if ($exception->getCode() === '23000') {
        http_response_code(409);
        exit('NISN atau username sudah digunakan.');
    }
    http_response_code(500);
    exit('Akun gagal dibuat karena terjadi kesalahan database.');
}
