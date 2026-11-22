<?php
declare(strict_types=1);

/**
 * Bootstrap Tunggal Backend PHP Native SIBACA
 * Memuat seluruh modul inti agar halaman tidak perlu menyalin kode autentikasi/konfigurasi.
 */

require_once dirname(__DIR__) . '/config/app.php';
require_once dirname(__DIR__) . '/config/database.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/session.php';
require_once __DIR__ . '/csrf.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/middleware.php';

sibaca_session_start();
