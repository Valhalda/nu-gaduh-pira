<?php
declare(strict_types=1);

/**
 * Endpoint Status Session & CSRF Token (Read-Only JSON)
 * Tidak pernah mengembalikan kata sandi atau hash pengguna.
 */

require_once dirname(__DIR__) . '/includes/bootstrap.php';

$user = current_user();
if ($user !== null) {
    try {
        $user = sibaca_refresh_session_user();
    } catch (Throwable $e) {
        error_log('[SIBACA API Auth Status] ' . $e->getMessage());
    }
}

json_response([
    'ok'            => true,
    'authenticated' => $user !== null,
    'csrf_token'    => csrf_token(),
    'base_path'     => SIBACA_BASE_PATH,
    'user'          => $user,
    'urls'          => [
        'login'       => base_url('login.php'),
        'auth_login'  => base_url('actions/auth_login.php'),
        'auth_logout' => base_url('actions/auth_logout.php'),
        'home'        => $user !== null ? role_home_url($user['role']) : base_url('login.php'),
    ],
], 200);
