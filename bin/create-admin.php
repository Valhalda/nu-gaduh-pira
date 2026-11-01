<?php
declare(strict_types=1);

/**
 * Membuat akun admin pertama melalui terminal CLI.
 *
 * Jalankan dari root proyek:
 * php bin/create-admin.php
 *
 * File ini menolak akses melalui web server.
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit('Not Found');
}

require_once __DIR__ . '/../config/database.php';

echo "=== SIBACA: Buat akun admin ===\n";
echo "Username: ";
$username = trim((string) fgets(STDIN));

echo "Nama lengkap: ";
$name = trim((string) fgets(STDIN));

echo "Password (minimal 12 karakter): ";
$password = trim((string) fgets(STDIN));

if (!preg_match('/^[A-Za-z0-9._-]{4,50}$/', $username)) {
    fwrite(STDERR, "Username harus 4-50 karakter dan hanya berisi huruf, angka, titik, _ atau -.\n");
    exit(1);
}

if ($name === '' || mb_strlen($name) > 120) {
    fwrite(STDERR, "Nama lengkap wajib diisi (maksimal 120 karakter).\n");
    exit(1);
}

if (strlen($password) < 12) {
    fwrite(STDERR, "Password admin minimal 12 karakter.\n");
    exit(1);
}

try {
    $pdo = db();
    $count = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetchColumn();

    if ($count > 0) {
        fwrite(STDERR, "Akun admin sudah ada. Pembuatan admin awal ditolak.\n");
        exit(1);
    }

    $statement = $pdo->prepare(
        "INSERT INTO users (username, nama_lengkap, password_hash, role, status)
         VALUES (:username, :nama, :password_hash, 'admin', 'aktif')"
    );
    $statement->execute([
        'username' => $username,
        'nama' => $name,
        'password_hash' => password_hash($password, PASSWORD_DEFAULT),
    ]);

    echo "Akun admin berhasil dibuat. Simpan kredensial dengan aman.\n";
} catch (Throwable $exception) {
    error_log('[SIBACA CREATE ADMIN] ' . $exception->getMessage());
    fwrite(STDERR, "Gagal membuat admin. Periksa koneksi database dan log PHP.\n");
    exit(1);
}
