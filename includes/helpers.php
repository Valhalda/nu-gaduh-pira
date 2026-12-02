<?php
declare(strict_types=1);

/**
 * Kumpulan Helper Umum SIBACA
 * - Output escaping (XSS protection)
 * - Base URL & Asset URL builder
 * - Redirect & JSON response helper
 * - Flash message & Old input helper
 * - Validasi input server-side
 */

/**
 * Escape string aman untuk HTML output.
 */
function e(mixed $value): string
{
    if ($value === null) {
        return '';
    }
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Bangun URL absolut path aplikasi berdasarkan SIBACA_BASE_PATH (contoh: /SIBACA/login.php).
 */
function base_url(string $path = ''): string
{
    $base = defined('SIBACA_BASE_PATH') ? SIBACA_BASE_PATH : '/SIBACA';
    $trimmed = ltrim($path, '/');
    if ($trimmed === '') {
        return $base === '' ? '/' : $base . '/';
    }
    return ($base === '' ? '' : $base) . '/' . $trimmed;
}

/**
 * Bangun URL aset statis SIBACA.
 */
function asset_url(string $path): string
{
    return base_url(ltrim($path, '/'));
}

/**
 * Redirect aman ke path relatif internal aplikasi.
 */
function redirect(string $path, int $statusCode = 302): never
{
    if (preg_match('#^https?://#i', $path) === 1) {
        $target = base_url('index.php');
    } else {
        $target = str_starts_with($path, '/') ? $path : base_url($path);
    }
    header('Location: ' . $target, true, $statusCode);
    exit;
}

/**
 * Sanitasi path redirect agar hanya mengizinkan path internal relatif (mencegah open redirect).
 */
function sanitize_relative_path(?string $candidate): ?string
{
    if ($candidate === null) {
        return null;
    }
    $trimmed = trim($candidate);
    if ($trimmed === '') {
        return null;
    }
    // Tolak URL eksternal, protocol-relative URL (//), atau karakter kontrol/newline
    if (
        preg_match('/[\r\n\0]/', $trimmed) === 1 ||
        str_contains($trimmed, '://') ||
        str_starts_with($trimmed, '//') ||
        str_starts_with($trimmed, '\\')
    ) {
        return null;
    }

    $base = defined('SIBACA_BASE_PATH') ? SIBACA_BASE_PATH : '/SIBACA';
    if ($base !== '' && str_starts_with($trimmed, $base . '/')) {
        $trimmed = substr($trimmed, strlen($base) + 1);
    } else {
        $trimmed = ltrim($trimmed, '/');
    }

    // Hanya izinkan karakter path yang wajar
    if ($trimmed === '' || preg_match('/^[a-zA-Z0-9_\/.\-?=&]+$/', $trimmed) !== 1) {
        return null;
    }
    if (str_contains($trimmed, '..')) {
        return null;
    }

    return $trimmed;
}

function is_post(): bool
{
    return strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

function wants_json(): bool
{
    $accept = $_SERVER['HTTP_ACCEPT'] ?? '';
    $xrw = $_SERVER['HTTP_X_REQUESTED_WITH'] ?? '';
    return str_contains($accept, 'application/json') || strcasecmp($xrw, 'XMLHttpRequest') === 0;
}

function json_response(array $payload, int $statusCode = 200): never
{
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function set_flash(string $type, string $title, string $message): void
{
    $_SESSION['_sibaca_flash'] = [
        'type'    => $type, // success | warning | danger | info
        'title'   => $title,
        'message' => $message,
    ];
}

function get_flash(): ?array
{
    if (!isset($_SESSION['_sibaca_flash']) || !is_array($_SESSION['_sibaca_flash'])) {
        return null;
    }
    $flash = $_SESSION['_sibaca_flash'];
    unset($_SESSION['_sibaca_flash']);
    return $flash;
}

function set_old_input(array $data): void
{
    unset($data['password'], $data['password_confirmation'], $data['csrf_token']);
    $_SESSION['_sibaca_old'] = $data;
}

function old(string $key, string $default = ''): string
{
    if (isset($_SESSION['_sibaca_old'][$key])) {
        return (string) $_SESSION['_sibaca_old'][$key];
    }
    return $default;
}

function clear_old_input(): void
{
    unset($_SESSION['_sibaca_old']);
}

/**
 * Validasi input login server-side.
 *
 * @return array{valid: bool, errors: array<string, string>, data: array{username: string, password: string, role_user: ?string}}
 */
function validate_login_input(array $input): array
{
    $username = trim((string) ($input['username'] ?? ''));
    $password = (string) ($input['password'] ?? '');
    $roleRaw  = isset($input['role_user']) ? trim((string) $input['role_user']) : '';

    $errors = [];

    if ($username === '') {
        $errors['username'] = 'NISN atau nama pengguna wajib diisi.';
    } elseif (mb_strlen($username) < 3 || mb_strlen($username) > 50) {
        $errors['username'] = 'NISN / nama pengguna harus 3 sampai 50 karakter.';
    } elseif (preg_match('/^[a-zA-Z0-9_.\-@]+$/', $username) !== 1) {
        $errors['username'] = 'NISN / nama pengguna hanya boleh berisi huruf, angka, titik, garis bawah, atau strip.';
    }

    if ($password === '') {
        $errors['password'] = 'Kata sandi wajib diisi.';
    } elseif (strlen($password) > 128) {
        $errors['password'] = 'Kata sandi terlalu panjang.';
    }

    $allowedRoles = ['siswa', 'guru', 'admin'];
    $role = null;
    if ($roleRaw !== '') {
        if (!in_array($roleRaw, $allowedRoles, true)) {
            $errors['role_user'] = 'Peran pengguna yang dipilih tidak valid.';
        } else {
            $role = $roleRaw;
        }
    }

    return [
        'valid'  => empty($errors),
        'errors' => $errors,
        'data'   => [
            'username'  => $username,
            'password'  => $password,
            'role_user' => $role,
        ],
    ];
}

/**
 * Ambil ID kelas utama siswa dari class_enrollments.
 */
function sibaca_get_user_primary_class_id(PDO $pdo, int $userId): ?int
{
    $stmt = $pdo->prepare(
        "SELECT ce.class_id
         FROM class_enrollments ce
         INNER JOIN classes c ON c.id = ce.class_id AND c.is_active = 1
         WHERE ce.user_id = :uid AND ce.peran_kelas = 'siswa'
         ORDER BY ce.is_primary DESC, ce.id ASC
         LIMIT 1"
    );
    $stmt->execute([':uid' => $userId]);
    $val = $stmt->fetchColumn();
    return $val !== false ? (int) $val : null;
}

/**
 * Berikan XP secara idempoten (1x per user + source_type + source_id) dan perbarui users.xp_total.
 */
function sibaca_award_xp(
    PDO $pdo,
    int $userId,
    string $sourceType,
    int $sourceId,
    int $xpAmount,
    string $keterangan
): bool {
    if ($userId <= 0 || $sourceId <= 0 || $xpAmount <= 0) {
        return false;
    }

    $allowedSources = ['quest', 'badge', 'materi', 'sq3r', 'lkpd', 'latihan', 'evaluasi', 'bonus_guru'];
    if (!in_array($sourceType, $allowedSources, true)) {
        return false;
    }

    $stmtInsert = $pdo->prepare(
        'INSERT IGNORE INTO xp_transactions (user_id, source_type, source_id, xp_amount, keterangan)
         VALUES (:uid, :stype, :sid, :amt, :ket)'
    );
    $stmtInsert->execute([
        ':uid'   => $userId,
        ':stype' => $sourceType,
        ':sid'   => $sourceId,
        ':amt'   => $xpAmount,
        ':ket'   => mb_substr($keterangan, 0, 200),
    ]);

    if ($stmtInsert->rowCount() <= 0) {
        return false;
    }

    $stmtUpd = $pdo->prepare('UPDATE users SET xp_total = xp_total + :amt WHERE id = :uid');
    $stmtUpd->execute([
        ':amt' => $xpAmount,
        ':uid' => $userId,
    ]);

    if (
        !$pdo->inTransaction() &&
        isset($_SESSION['auth_user']['id']) &&
        (int) $_SESSION['auth_user']['id'] === $userId
    ) {
        $_SESSION['auth_user']['xp_total'] = ((int) ($_SESSION['auth_user']['xp_total'] ?? 0)) + $xpAmount;
    }

    return true;
}

/**
 * Sinkronkan nilai xp_total pada session dengan nilai final di database setelah transaksi commit.
 */
function sibaca_sync_session_xp(PDO $pdo, int $userId): int
{
    if ($userId <= 0) {
        return 0;
    }

    $stmt = $pdo->prepare('SELECT xp_total FROM users WHERE id = :uid LIMIT 1');
    $stmt->execute([':uid' => $userId]);
    $val = $stmt->fetchColumn();
    $xpTotal = $val !== false ? (int) $val : ((int) ($_SESSION['auth_user']['xp_total'] ?? 0));

    if (isset($_SESSION['auth_user']['id']) && (int) $_SESSION['auth_user']['id'] === $userId) {
        $_SESSION['auth_user']['xp_total'] = $xpTotal;
    }

    return $xpTotal;
}

/**
 * Catat jejak aktivitas pengelolaan konten / penilaian oleh guru atau admin.
 */
function sibaca_audit_log(
    PDO $pdo,
    int $actorUserId,
    string $entityType,
    int $entityId,
    string $actionType,
    string $summary
): void {
    $stmt = $pdo->prepare(
        'INSERT INTO content_audit_logs (actor_user_id, entity_type, entity_id, action_type, summary)
         VALUES (:actor, :etype, :eid, :atype, :summary)'
    );
    $stmt->execute([
        ':actor'   => $actorUserId > 0 ? $actorUserId : null,
        ':etype'   => $entityType,
        ':eid'     => max(0, $entityId),
        ':atype'   => $actionType,
        ':summary' => mb_substr($summary, 0, 255),
    ]);
}

/**
 * Tampilkan halaman error aman (tanpa stack trace / rincian sistem).
 */
function render_error_page(int $statusCode, string $title, string $message, ?string $backUrl = null): never
{
    http_response_code($statusCode);
    if (wants_json()) {
        json_response([
            'ok'      => false,
            'status'  => $statusCode,
            'error'   => $title,
            'message' => $message,
        ], $statusCode);
    }

    $safeBack = $backUrl ?? base_url('index.php');
    ?>
    <!DOCTYPE html>
    <html lang="id">
    <head>
      <meta charset="UTF-8">
      <meta name="viewport" content="width=device-width, initial-scale=1.0">
      <title><?= e($title) ?> - SIBACA</title>
      <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
      <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
      <link rel="stylesheet" href="<?= e(asset_url('assets/css/style.css')) ?>">
    </head>
    <body class="d-flex flex-column min-vh-100 justify-content-center align-items-center bg-light p-3">
      <main class="sibaca-card p-4 p-md-5 text-center shadow-lg border-0" style="max-width: 540px; width: 100%;">
        <div class="mb-3">
          <span class="badge bg-danger-subtle text-danger rounded-pill px-3 py-2 fw-bold">
            Kode <?= (int) $statusCode ?>
          </span>
        </div>
        <div class="fs-1 text-danger mb-2"><i class="bi bi-shield-lock-fill"></i></div>
        <h1 class="h4 fw-bold text-navy mb-2"><?= e($title) ?></h1>
        <p class="text-secondary small mb-4"><?= e($message) ?></p>
        <div class="d-flex justify-content-center gap-2 flex-wrap">
          <a href="<?= e($safeBack) ?>" class="btn btn-sibaca-primary px-4">
            <i class="bi bi-arrow-left me-1"></i> Kembali ke Halaman Aman
          </a>
          <a href="<?= e(base_url('login.php')) ?>" class="btn btn-outline-secondary rounded-pill px-4">
            Halaman Masuk
          </a>
        </div>
      </main>
    </body>
    </html>
    <?php
    exit;
}
