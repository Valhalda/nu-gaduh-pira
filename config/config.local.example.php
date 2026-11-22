<?php
/**
 * Contoh Konfigurasi Lokal SIBACA untuk XAMPP / Hosting
 * Salin file ini menjadi config.local.php jika kredensial MySQL atau URL berbeda dari default XAMPP.
 */

return [
    'SIBACA_APP_ENV'  => 'local', // Ubah menjadi 'production' saat online
    'SIBACA_BASE_URL' => '/SIBACA',
    'SIBACA_DB_HOST'  => '127.0.0.1',
    'SIBACA_DB_PORT'  => '3306',
    'SIBACA_DB_NAME'  => 'db_sibaca',
    'SIBACA_DB_USER'  => 'root',
    'SIBACA_DB_PASS'  => '',
];
