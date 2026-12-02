<?php
declare(strict_types=1);

/**
 * Modul Autentikasi Inti SIBACA
 * - Password hashing & verifikasi (PASSWORD_BCRYPT / password_verify)
 * - Lookup pengguna via PDO prepared statements
 * - Pembatasan percobaan login gagal (session rate limiting)
 * - Pengambilan profil pengguna aktif dari session
 */

function hash_password(string $plainPassword): string
{
    return password_hash($plainPassword, PASSWORD_BCRYPT);
}

function verify_password(string $plainPassword, string $hash): bool
{
    return password_verify($plainPassword, $hash);
}

function is_logged_in(): bool
{
    return isset($_SESSION['auth_user']['id']) && (int) $_SESSION['auth_user']['id'] > 0;
}

function current_user(): ?array
{
    if (!is_logged_in()) {
        return null;
    }
    return $_SESSION['auth_user'];
}

/**
 * Segarkan dan verifikasi data pengguna di session terhadap database (status aktif & role terkini).
 * Jika akun dinonaktifkan atau tidak ditemukan lagi, session langsung dihancurkan.
 */
function sibaca_refresh_session_user(?PDO $pdo = null): ?array
{
    if (!is_logged_in()) {
        return null;
    }

    $userId = (int) $_SESSION['auth_user']['id'];
    $conn = $pdo ?? sibaca_db();
    $dbUser = find_user_by_id($conn, $userId);

    if ($dbUser === null || (int) $dbUser['is_active'] !== 1) {
        sibaca_session_destroy_all();
        sibaca_session_start();
        set_flash(
            'warning',
            'Sesi Tidak Berlaku',
            'Akunmu sedang tidak aktif atau tidak ditemukan. Silakan hubungi guru atau administrator sekolah.'
        );
        return null;
    }

    $_SESSION['auth_user'] = [
        'id'              => (int) $dbUser['id'],
        'username'        => (string) $dbUser['username'],
        'nama_lengkap'    => (string) $dbUser['nama_lengkap'],
        'role'            => (string) $dbUser['role'],
        'preferensi_font' => (string) $dbUser['preferensi_font'],
        'xp_total'        => (int) $dbUser['xp_total'],
        'streak_hari'     => (int) $dbUser['streak_hari'],
    ];

    return $_SESSION['auth_user'];
}

function current_user_id(): int
{
    return is_logged_in() ? (int) $_SESSION['auth_user']['id'] : 0;
}

function current_user_role(): string
{
    return is_logged_in() ? (string) $_SESSION['auth_user']['role'] : '';
}

function has_role(string|array $roles): bool
{
    if (!is_logged_in()) {
        return false;
    }
    $roleList = is_array($roles) ? $roles : [$roles];
    return in_array(current_user_role(), $roleList, true);
}

function role_home_url(string $role): string
{
    return match ($role) {
        'admin' => base_url('admin/index.php'),
        'guru'  => base_url('guru/index.php'),
        default => base_url('dashboard.php'),
    };
}

/**
 * Periksa apakah percobaan login sedang dibatasi sementara akibat gagal berulang.
 *
 * @return array{limited: bool, remaining_seconds: int}
 */
function check_login_rate_limit(): array
{
    $state = $_SESSION['_login_rate_limit'] ?? ['count' => 0, 'locked_until' => 0];
    $now = time();
    $lockedUntil = (int) ($state['locked_until'] ?? 0);

    if ($lockedUntil > $now) {
        return ['limited' => true, 'remaining_seconds' => $lockedUntil - $now];
    }

    if ($lockedUntil > 0 && $lockedUntil <= $now) {
        unset($_SESSION['_login_rate_limit']);
    }

    return ['limited' => false, 'remaining_seconds' => 0];
}

function record_login_failure(): void
{
    $state = $_SESSION['_login_rate_limit'] ?? ['count' => 0, 'locked_until' => 0];
    $count = ((int) ($state['count'] ?? 0)) + 1;

    if ($count >= SIBACA_LOGIN_MAX_ATTEMPTS) {
        $_SESSION['_login_rate_limit'] = [
            'count'        => 0,
            'locked_until' => time() + SIBACA_LOGIN_LOCKOUT_SECONDS,
        ];
    } else {
        $_SESSION['_login_rate_limit'] = [
            'count'        => $count,
            'locked_until' => 0,
        ];
    }
}

function clear_login_failures(): void
{
    unset($_SESSION['_login_rate_limit']);
}

function find_user_by_username(PDO $pdo, string $username): ?array
{
    $stmt = $pdo->prepare(
        'SELECT id, username, nama_lengkap, password_hash, role, preferensi_font, xp_total, streak_hari, is_active
         FROM users
         WHERE username = :username
         LIMIT 1'
    );
    $stmt->execute([':username' => $username]);
    $row = $stmt->fetch();
    return $row !== false ? $row : null;
}

function find_user_by_id(PDO $pdo, int $userId): ?array
{
    $stmt = $pdo->prepare(
        'SELECT id, username, nama_lengkap, role, preferensi_font, xp_total, streak_hari, is_active, last_login_at
         FROM users
         WHERE id = :id
         LIMIT 1'
    );
    $stmt->execute([':id' => $userId]);
    $row = $stmt->fetch();
    return $row !== false ? $row : null;
}

/**
 * Proses autentikasi pengguna secara aman via PDO & password_verify.
 *
 * @return array{ok: bool, message: string, user?: array}
 */
function attempt_login(PDO $pdo, string $username, string $password, ?string $expectedRole = null): array
{
    $rate = check_login_rate_limit();
    if ($rate['limited']) {
        $menit = (int) ceil($rate['remaining_seconds'] / 60);
        return [
            'ok'      => false,
            'message' => "Terlalu banyak percobaan masuk yang gagal. Silakan tunggu sekitar {$menit} menit lalu coba lagi.",
        ];
    }

    $user = find_user_by_username($pdo, $username);

    // Dummy verification untuk menyamakan waktu respons bila username tidak ditemukan
    $dummyHash = '$2y$10$usesomesillystringfore7hnbRJHxXVLeakoG8K30oukPsA.ztMG';
    $hashToCheck = $user['password_hash'] ?? $dummyHash;
    $passwordMatches = verify_password($password, $hashToCheck);

    if ($user === null || !$passwordMatches) {
        record_login_failure();
        return [
            'ok'      => false,
            'message' => 'NISN / Nama Pengguna atau Kata Sandi tidak sesuai.',
        ];
    }

    if ((int) $user['is_active'] !== 1) {
        return [
            'ok'      => false,
            'message' => 'Akun ini sedang dinonaktifkan. Hubungi guru atau administrator sekolah.',
        ];
    }

    if ($expectedRole !== null && $user['role'] !== $expectedRole) {
        record_login_failure();
        return [
            'ok'      => false,
            'message' => 'Peran yang dipilih tidak sesuai dengan akun ini. Silakan pilih peran yang tepat.',
        ];
    }

    clear_login_failures();

    // Perbarui hash otomatis jika algoritma default PHP ditingkatkan di masa depan
    if (password_needs_rehash($user['password_hash'], PASSWORD_BCRYPT)) {
        $newHash = hash_password($password);
        $updHash = $pdo->prepare('UPDATE users SET password_hash = :hash WHERE id = :id');
        $updHash->execute([':hash' => $newHash, ':id' => (int) $user['id']]);
    }

    $updLogin = $pdo->prepare('UPDATE users SET last_login_at = NOW() WHERE id = :id');
    $updLogin->execute([':id' => (int) $user['id']]);

    // Regenerasi session ID untuk mencegah session fixation
    session_regenerate_id(true);
    $_SESSION['_created_at'] = time();
    $_SESSION['_last_activity'] = time();

    // Simpan hanya data non-sensitif di session
    $_SESSION['auth_user'] = [
        'id'              => (int) $user['id'],
        'username'        => (string) $user['username'],
        'nama_lengkap'    => (string) $user['nama_lengkap'],
        'role'            => (string) $user['role'],
        'preferensi_font' => (string) $user['preferensi_font'],
        'xp_total'        => (int) $user['xp_total'],
        'streak_hari'     => (int) $user['streak_hari'],
    ];

    // Putar ulang CSRF token setelah autentikasi berhasil
    $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));

    return [
        'ok'      => true,
        'message' => 'Berhasil masuk ke SIBACA.',
        'user'    => $_SESSION['auth_user'],
    ];
}

function logout_user(): void
{
    sibaca_session_destroy_all();
    sibaca_session_start();
    set_flash('info', 'Berhasil Keluar', 'Kamu telah keluar dari akun SIBACA dengan aman.');
}
