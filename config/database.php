<?php
declare(strict_types=1);

/**
 * Koneksi database SIBACA menggunakan PDO.
 *
 * Konfigurasi dapat diatur melalui environment variables:
 * SIBACA_DB_HOST, SIBACA_DB_PORT, SIBACA_DB_NAME,
 * SIBACA_DB_USER, dan SIBACA_DB_PASS.
 *
 * Default ditujukan untuk instalasi Laragon lokal:
 * host=127.0.0.1, port=3306, database=sibaca, user=root, password kosong.
 */

function db(): PDO
{
    static $connection = null;

    if ($connection instanceof PDO) {
        return $connection;
    }

    $host = getenv('SIBACA_DB_HOST') ?: '127.0.0.1';
    $port = getenv('SIBACA_DB_PORT') ?: '3306';
    $database = getenv('SIBACA_DB_NAME') ?: 'sibaca';
    $username = getenv('SIBACA_DB_USER') ?: 'root';
    $password = getenv('SIBACA_DB_PASS');

    if ($password === false) {
        $password = '';
    }

    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
        $host,
        $port,
        $database
    );

    try {
        $connection = new PDO($dsn, $username, $password, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
            PDO::ATTR_STRINGIFY_FETCHES  => false,
        ]);
    } catch (PDOException $exception) {
        // Detail koneksi tidak ditampilkan ke pengunjung.
        error_log('[SIBACA DB] ' . $exception->getMessage());
        throw new RuntimeException(
            'Koneksi database SIBACA gagal. Periksa konfigurasi database dan pastikan MySQL aktif.',
            0,
            $exception
        );
    }

    return $connection;
}
