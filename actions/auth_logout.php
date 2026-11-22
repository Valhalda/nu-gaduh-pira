<?php
declare(strict_types=1);

/**
 * Controller Action: Logout Pengguna SIBACA (POST + CSRF)
 */

require_once dirname(__DIR__) . '/includes/bootstrap.php';

if (!is_post()) {
    redirect('logout.php');
}

require_csrf_token();
logout_user();

if (wants_json()) {
    json_response([
        'ok'           => true,
        'message'      => 'Berhasil keluar dari sesi SIBACA.',
        'redirect_url' => base_url('login.php'),
    ], 200);
}

redirect('login.php');
