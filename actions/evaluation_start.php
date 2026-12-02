<?php
declare(strict_types=1);

/**
 * Controller Action: Memulai atau Melanjutkan Sesi Evaluasi Sumatif (POST)
 * - Wajib login, validasi role, dan CSRF token
 * - Memastikan evaluasi dipublikasikan dan memiliki soal aktif
 * - Menutup otomatis sesi berlangsung yang sudah habis waktunya
 * - Jika sudah ada sesi berlangsung milik user yang masih valid, melanjutkan sesi tersebut
 * - Jika belum ada, membuat baris evaluation_sessions baru dengan started_at & expires_at dari jam server MySQL
 */

require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_once dirname(__DIR__) . '/includes/evaluation_service.php';

$actor = require_role(['siswa', 'guru', 'admin']);
require_post_csrf();

$userId = (int) $actor['id'];
$evalId = filter_var($_POST['evaluation_id'] ?? 0, FILTER_VALIDATE_INT) ?: 0;

$failAction = static function (int $statusCode, string $title, string $message, string $redirectPath = 'evaluasi.php'): never {
    if (wants_json()) {
        json_response([
            'ok'         => false,
            'message'    => $message,
            'csrf_token' => csrf_token(),
        ], $statusCode);
    }
    set_flash($statusCode >= 500 ? 'danger' : 'warning', $title, $message);
    redirect($redirectPath);
};

if ($evalId <= 0) {
    $failAction(400, 'Permintaan Tidak Valid', 'Evaluasi yang dipilih tidak valid.');
}

try {
    $pdo = sibaca_db();

    $stmtEval = $pdo->prepare(
        "SELECT e.id, e.kode_evaluasi, e.judul_evaluasi, e.durasi_menit, e.kkm,
                (SELECT COUNT(*) FROM evaluation_questions eq WHERE eq.evaluation_id = e.id) AS total_soal
         FROM evaluations e
         WHERE e.id = :eid AND e.status_publikasi = 'dipublikasikan'
         LIMIT 1"
    );
    $stmtEval->execute([':eid' => $evalId]);
    $evalRow = $stmtEval->fetch();

    if ($evalRow === false || (int) $evalRow['total_soal'] <= 0) {
        $failAction(
            404,
            'Evaluasi Tidak Tersedia',
            'Evaluasi tidak ditemukan, belum dipublikasikan, atau belum memiliki soal aktif.'
        );
    }

    // Pastikan sesi kedaluwarsa milik user untuk evaluasi ini ditutup terlebih dahulu
    sibaca_auto_close_expired_sessions($pdo, $userId, $evalId);

    $pdo->beginTransaction();

    $stmtUserLock = $pdo->prepare('SELECT id FROM users WHERE id = :uid LIMIT 1 FOR UPDATE');
    $stmtUserLock->execute([':uid' => $userId]);
    $stmtUserLock->fetchColumn();

    $stmtActive = $pdo->prepare(
        "SELECT id, started_at, expires_at,
                GREATEST(0, TIMESTAMPDIFF(SECOND, NOW(), expires_at)) AS remaining_seconds
         FROM evaluation_sessions
         WHERE evaluation_id = :eid AND user_id = :uid AND status_sesi = 'berlangsung'
         ORDER BY id DESC
         LIMIT 1
         FOR UPDATE"
    );
    $stmtActive->execute([
        ':eid' => $evalId,
        ':uid' => $userId,
    ]);
    $existingActive = $stmtActive->fetch();

    $durasiMenit = max(1, (int) $evalRow['durasi_menit']);

    if ($existingActive !== false && (int) $existingActive['remaining_seconds'] > 0) {
        $sessionId = (int) $existingActive['id'];
        $startedAt = (string) $existingActive['started_at'];
        $expiresAt = (string) $existingActive['expires_at'];
        $remainingSeconds = (int) $existingActive['remaining_seconds'];
        $resumed = true;
    } else {
        $stmtInsert = $pdo->prepare(
            "INSERT INTO evaluation_sessions
                (evaluation_id, user_id, status_sesi, started_at, expires_at, timed_out,
                 jumlah_benar_pg, total_soal_pg, skor_pg, skor_akhir, status_tuntas)
             VALUES
                (:eid, :uid, 'berlangsung', NOW(), DATE_ADD(NOW(), INTERVAL :mins MINUTE), 0,
                 0, 0, 0.00, 0.00, 0)"
        );
        $stmtInsert->execute([
            ':eid'  => $evalId,
            ':uid'  => $userId,
            ':mins' => $durasiMenit,
        ]);
        $sessionId = (int) $pdo->lastInsertId();

        $stmtFetchNew = $pdo->prepare(
            'SELECT started_at, expires_at,
                    GREATEST(0, TIMESTAMPDIFF(SECOND, NOW(), expires_at)) AS remaining_seconds
             FROM evaluation_sessions
             WHERE id = :sid
             LIMIT 1'
        );
        $stmtFetchNew->execute([':sid' => $sessionId]);
        $newRow = $stmtFetchNew->fetch();
        $startedAt = (string) ($newRow['started_at'] ?? '');
        $expiresAt = (string) ($newRow['expires_at'] ?? '');
        $remainingSeconds = (int) ($newRow['remaining_seconds'] ?? ($durasiMenit * 60));
        $resumed = false;
    }

    $pdo->commit();

    $redirectRel = 'evaluasi.php?eval_id=' . $evalId . '&session_id=' . $sessionId;
    $redirectUrl = base_url($redirectRel);

    if (wants_json()) {
        json_response([
            'ok'                => true,
            'session_id'        => $sessionId,
            'evaluation_id'     => $evalId,
            'resumed'           => $resumed,
            'started_at'        => $startedAt,
            'expires_at'        => $expiresAt,
            'remaining_seconds' => $remainingSeconds,
            'redirect_url'      => $redirectUrl,
            'csrf_token'        => csrf_token(),
            'message'           => $resumed
                ? 'Melanjutkan sesi evaluasi yang masih berlangsung.'
                : 'Sesi evaluasi dimulai. Waktu pengerjaan (' . $durasiMenit . ' menit) berjalan dari server.',
        ], 200);
    }

    redirect($redirectRel);
} catch (Throwable $e) {
    if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('[SIBACA Action Evaluation Start] ' . $e->getMessage());
    $failAction(500, 'Gangguan Sistem', 'Gagal memulai sesi evaluasi. Silakan coba kembali.', 'evaluasi.php?eval_id=' . $evalId);
}
