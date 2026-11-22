<?php
declare(strict_types=1);

/**
 * Koneksi Database PDO MySQL SIBACA
 * Menggunakan prepared statements native (EMULATE_PREPARES => false) dan utf8mb4.
 */

require_once __DIR__ . '/app.php';

/**
 * Mengembalikan instance PDO tunggal (singleton per request).
 *
 * @throws RuntimeException Jika koneksi gagal tanpa membocorkan kredensial database.
 */
function sibaca_db(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $host    = sibaca_env('SIBACA_DB_HOST', '127.0.0.1');
    $port    = sibaca_env('SIBACA_DB_PORT', '3306');
    $dbName  = sibaca_env('SIBACA_DB_NAME', 'db_sibaca');
    $user    = sibaca_env('SIBACA_DB_USER', 'root');
    $pass    = sibaca_env('SIBACA_DB_PASS', '');
    $charset = 'utf8mb4';

    $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=%s', $host, $port, $dbName, $charset);

    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    try {
        $pdo = new PDO($dsn, $user, $pass, $options);
        return $pdo;
    } catch (PDOException $e) {
        error_log('[SIBACA DB Error] ' . $e->getMessage());
        throw new RuntimeException('Koneksi ke basis data pembelajaran sedang mengalami gangguan. Silakan periksa layanan MySQL XAMPP.');
    }
}
