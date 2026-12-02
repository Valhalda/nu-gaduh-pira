<?php
declare(strict_types=1);

/**
 * Controller Action: Memulai Sesi Pengerjaan Baru Latihan Soal (POST)
 * - Wajib login, validasi role, dan CSRF token
 * - Memastikan paket latihan aktif (dipublikasikan) dan memiliki soal
 * - Menerbitkan token attempt sesi sekali pakai di server untuk mencegah double-submit
 */

require_once dirname(__DIR__) . '/includes/bootstrap.php';

$actor = require_role(['siswa', 'guru', 'admin']);
require_post_csrf();

$userId = (int) $actor['id'];
$setId = filter_var($_POST['practice_set_id'] ?? 0, FILTER_VALIDATE_INT) ?: 0;

if ($setId <= 0) {
    if (wants_json()) {
        json_response([
            'ok'      => false,
            'message' => 'Paket latihan yang dipilih tidak valid.',
        ], 400);
    }
    set_flash('warning', 'Permintaan Tidak Valid', 'Paket latihan yang dipilih tidak valid.');
    redirect('latihan.php');
}

try {
    $pdo = sibaca_db();
    $stmtSet = $pdo->prepare(
        "SELECT ps.id, ps.kode_paket, ps.judul_paket,
                (SELECT COUNT(*) FROM practice_questions pq WHERE pq.practice_set_id = ps.id) AS total_soal
         FROM practice_sets ps
         WHERE ps.id = :sid AND ps.status_publikasi = 'dipublikasikan'
         LIMIT 1"
    );
    $stmtSet->execute([':sid' => $setId]);
    $set = $stmtSet->fetch();

    if ($set === false || (int) $set['total_soal'] <= 0) {
        if (wants_json()) {
            json_response([
                'ok'      => false,
                'message' => 'Paket latihan tidak ditemukan atau belum memiliki soal aktif.',
            ], 404);
        }
        set_flash('warning', 'Latihan Tidak Tersedia', 'Paket latihan belum tersedia.');
        redirect('latihan.php');
    }

    if (!isset($_SESSION['_sibaca_practice_tokens']) || !is_array($_SESSION['_sibaca_practice_tokens'])) {
        $_SESSION['_sibaca_practice_tokens'] = [];
    }

    // Batasi jumlah token aktif per sesi agar ringan
    if (count($_SESSION['_sibaca_practice_tokens']) > 12) {
        $_SESSION['_sibaca_practice_tokens'] = array_slice($_SESSION['_sibaca_practice_tokens'], -8, null, true);
    }

    $attemptToken = bin2hex(random_bytes(16));
    $_SESSION['_sibaca_practice_tokens'][$attemptToken] = [
        'user_id'         => $userId,
        'practice_set_id' => $setId,
        'started_at'      => time(),
        'consumed'        => false,
    ];

    $redirectUrl = base_url('latihan.php?set_id=' . $setId . '&mode=new');

    if (wants_json()) {
        json_response([
            'ok'              => true,
            'practice_set_id' => $setId,
            'attempt_token'   => $attemptToken,
            'total_soal'      => (int) $set['total_soal'],
            'csrf_token'      => csrf_token(),
            'redirect_url'    => $redirectUrl,
            'message'         => 'Sesi latihan baru siap dikerjakan.',
        ], 200);
    }

    header('Location: ' . $redirectUrl, true, 302);
    exit;
} catch (Throwable $e) {
    error_log('[SIBACA Action Practice Start] ' . $e->getMessage());
    if (wants_json()) {
        json_response([
            'ok'      => false,
            'message' => 'Gagal memulai sesi latihan baru.',
        ], 500);
    }
    set_flash('danger', 'Gangguan Sistem', 'Gagal memulai sesi latihan baru.');
    redirect('latihan.php?set_id=' . $setId);
}
