<?php
declare(strict_types=1);

/**
 * Controller Action: Autosave Jawaban & Pengumpulan Akhir Evaluasi Sumatif (POST)
 * - Wajib login, validasi role, dan CSRF token
 * - Memeriksa kepemilikan sesi (user_id === actor.id)
 * - Mode 'autosave': menyimpan sementara jawaban saat sesi berlangsung & belum habis waktu (tanpa membuka kunci)
 * - Mode 'submit': menghitung nilai di server dalam transaksi database, mencegah submit ganda,
 *   memvalidasi timer server, dan memberikan XP idempoten melalui sibaca_award_xp()
 */

require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_once dirname(__DIR__) . '/includes/evaluation_service.php';

$actor = require_role(['siswa', 'guru', 'admin']);
require_post_csrf();

$userId = (int) $actor['id'];
$sessionId = filter_var($_POST['session_id'] ?? 0, FILTER_VALIDATE_INT) ?: 0;
$mode = strtolower(trim((string) ($_POST['mode'] ?? 'submit')));
if (!in_array($mode, ['autosave', 'submit'], true)) {
    $mode = 'submit';
}
$clientTimedOut = (string) ($_POST['timed_out'] ?? '0') === '1';

$failAction = static function (int $statusCode, string $title, string $message, string $redirectPath = 'evaluasi.php', array $extra = []): never {
    if (wants_json()) {
        json_response(array_merge([
            'ok'         => false,
            'message'    => $message,
            'csrf_token' => csrf_token(),
        ], $extra), $statusCode);
    }
    set_flash($statusCode >= 500 ? 'danger' : 'warning', $title, $message);
    redirect($redirectPath);
};

if ($sessionId <= 0) {
    $failAction(400, 'Permintaan Tidak Valid', 'Identitas sesi evaluasi tidak ditemukan.');
}

$submittedPgAnswers = isset($_POST['answers']) && is_array($_POST['answers']) ? $_POST['answers'] : [];
$submittedEssays = isset($_POST['essays']) && is_array($_POST['essays']) ? $_POST['essays'] : [];

try {
    $pdo = sibaca_db();

    if ($mode === 'autosave') {
        $pdo->beginTransaction();

        $stmtSes = $pdo->prepare(
            "SELECT es.id, es.evaluation_id, es.user_id, es.status_sesi,
                    TIMESTAMPDIFF(SECOND, NOW(), es.expires_at) AS remaining_seconds,
                    e.status_publikasi
             FROM evaluation_sessions es
             INNER JOIN evaluations e ON e.id = es.evaluation_id
             WHERE es.id = :sid
             LIMIT 1
             FOR UPDATE"
        );
        $stmtSes->execute([':sid' => $sessionId]);
        $session = $stmtSes->fetch();

        if ($session === false) {
            $pdo->rollBack();
            $failAction(404, 'Sesi Tidak Ditemukan', 'Sesi evaluasi tidak ditemukan.');
        }
        if ((int) $session['user_id'] !== $userId) {
            $pdo->rollBack();
            $failAction(403, 'Akses Ditolak', 'Kamu tidak berhak mengubah sesi evaluasi milik pengguna lain.');
        }
        if ($session['status_publikasi'] !== 'dipublikasikan') {
            $pdo->rollBack();
            $failAction(403, 'Evaluasi Tidak Tersedia', 'Evaluasi ini sudah tidak dipublikasikan.');
        }
        if ((string) $session['status_sesi'] !== 'berlangsung') {
            $pdo->rollBack();
            $failAction(409, 'Sesi Sudah Selesai', 'Sesi evaluasi sudah dikumpulkan sebelumnya.', 'hasil-evaluasi.php?session_id=' . $sessionId, [
                'alreadyDone'  => true,
                'redirect_url' => base_url('hasil-evaluasi.php?session_id=' . $sessionId),
            ]);
        }

        $remaining = (int) $session['remaining_seconds'];
        if ($remaining <= 0) {
            // Waktu server habis: langsung finalisasi dengan jawaban terakhir yang dikirim
            $finalRes = sibaca_finalize_evaluation_session($pdo, $sessionId, $userId, $submittedPgAnswers, $submittedEssays, true);
            $pdo->commit();
            sibaca_sync_session_xp($pdo, $userId);
            $redirectRel = 'hasil-evaluasi.php?session_id=' . $sessionId;
            json_response([
                'ok'           => false,
                'expired'      => true,
                'redirect_url' => base_url($redirectRel),
                'csrf_token'   => csrf_token(),
                'message'      => 'Waktu evaluasi telah habis. Jawabanmu otomatis dikumpulkan.',
            ], 409);
        }

        $evaluationId = (int) $session['evaluation_id'];
        $stmtQ = $pdo->prepare(
            'SELECT id, tipe_soal FROM evaluation_questions WHERE evaluation_id = :eid'
        );
        $stmtQ->execute([':eid' => $evaluationId]);
        $qMap = [];
        foreach ($stmtQ->fetchAll() as $qr) {
            $qMap[(int) $qr['id']] = (string) $qr['tipe_soal'];
        }

        if (!empty($qMap)) {
            $qIds = array_keys($qMap);
            $placeholders = implode(',', array_fill(0, count($qIds), '?'));
            $stmtOpts = $pdo->prepare(
                "SELECT id, question_id, kode_opsi
                 FROM evaluation_options
                 WHERE question_id IN ({$placeholders})"
            );
            $stmtOpts->execute($qIds);
            $validOptsByQid = [];
            $validOptsByCode = [];
            foreach ($stmtOpts->fetchAll() as $op) {
                $qid = (int) $op['question_id'];
                $validOptsByQid[$qid][(int) $op['id']] = $op;
                $validOptsByCode[$qid][strtoupper((string) $op['kode_opsi'])] = $op;
            }

            $stmtSave = $pdo->prepare(
                'INSERT INTO evaluation_answers
                    (session_id, question_id, selected_option_id, kode_opsi_dipilih, jawaban_uraian, is_correct, poin_diperoleh)
                 VALUES
                    (:sid, :qid, :oid, :kode, :uraian, NULL, 0.00)
                 ON DUPLICATE KEY UPDATE
                    selected_option_id = :oid_u,
                    kode_opsi_dipilih  = :kode_u,
                    jawaban_uraian     = :uraian_u'
            );

            foreach ($qMap as $qid => $tipe) {
                if ($tipe === 'pilihan_ganda') {
                    if (!array_key_exists((string) $qid, $submittedPgAnswers) && !array_key_exists($qid, $submittedPgAnswers)) {
                        continue;
                    }
                    $rawChoice = trim((string) ($submittedPgAnswers[(string) $qid] ?? $submittedPgAnswers[$qid] ?? ''));
                    if ($rawChoice === '') {
                        continue;
                    }
                    $chosen = ctype_digit($rawChoice)
                        ? ($validOptsByQid[$qid][(int) $rawChoice] ?? null)
                        : ($validOptsByCode[$qid][strtoupper($rawChoice)] ?? null);
                    if ($chosen === null) {
                        continue;
                    }
                    $oid = (int) $chosen['id'];
                    $kode = (string) $chosen['kode_opsi'];
                    $stmtSave->execute([
                        ':sid'      => $sessionId,
                        ':qid'      => $qid,
                        ':oid'      => $oid,
                        ':kode'     => $kode,
                        ':uraian'   => null,
                        ':oid_u'    => $oid,
                        ':kode_u'   => $kode,
                        ':uraian_u' => null,
                    ]);
                } else {
                    if (!array_key_exists((string) $qid, $submittedEssays) && !array_key_exists($qid, $submittedEssays)) {
                        continue;
                    }
                    $essay = trim((string) ($submittedEssays[(string) $qid] ?? $submittedEssays[$qid] ?? ''));
                    if (mb_strlen($essay) > 5000) {
                        $essay = mb_substr($essay, 0, 5000);
                    }
                    $essayVal = $essay !== '' ? $essay : null;
                    $stmtSave->execute([
                        ':sid'      => $sessionId,
                        ':qid'      => $qid,
                        ':oid'      => null,
                        ':kode'     => null,
                        ':uraian'   => $essayVal,
                        ':oid_u'    => null,
                        ':kode_u'   => null,
                        ':uraian_u' => $essayVal,
                    ]);
                }
            }
        }

        $pdo->commit();

        json_response([
            'ok'                => true,
            'mode'              => 'autosave',
            'session_id'        => $sessionId,
            'remaining_seconds' => $remaining,
            'saved_at_label'    => date('H:i:s'),
            'csrf_token'        => csrf_token(),
        ], 200);
    }

    // mode === 'submit'
    $result = sibaca_finalize_evaluation_session(
        $pdo,
        $sessionId,
        $userId,
        $submittedPgAnswers,
        $submittedEssays,
        $clientTimedOut
    );

    if (!$result['ok']) {
        $extra = [];
        if (!empty($result['alreadyDone'])) {
            $extra['alreadyDone'] = true;
            $extra['redirect_url'] = base_url('hasil-evaluasi.php?session_id=' . $sessionId);
        }
        $failAction(
            (int) ($result['status'] ?? 400),
            'Pengumpulan Evaluasi',
            (string) ($result['message'] ?? 'Gagal mengumpulkan evaluasi.'),
            !empty($result['alreadyDone']) ? 'hasil-evaluasi.php?session_id=' . $sessionId : 'evaluasi.php',
            $extra
        );
    }

    $redirectRel = 'hasil-evaluasi.php?session_id=' . $sessionId;
    $redirectUrl = base_url($redirectRel);

    $msg = $result['timed_out']
        ? 'Waktu evaluasi berakhir. Jawabanmu telah disimpan dan dinilai otomatis.'
        : 'Evaluasi selesai! Nilai Pilihan Ganda: ' . $result['skor_bulat'] . '/100' . ($result['xp_awarded'] > 0 ? ' (+' . $result['xp_awarded'] . ' XP!)' : '.');

    if (wants_json()) {
        json_response([
            'ok'              => true,
            'session_id'      => $sessionId,
            'evaluation_id'   => $result['evaluation_id'],
            'status_sesi'     => $result['status_sesi'],
            'timed_out'       => $result['timed_out'],
            'skor_bulat'      => $result['skor_bulat'],
            'jumlah_benar_pg' => $result['jumlah_benar_pg'],
            'total_soal_pg'   => $result['total_soal_pg'],
            'xp_awarded'      => $result['xp_awarded'],
            'redirect_url'    => $redirectUrl,
            'csrf_token'      => csrf_token(),
            'message'         => $msg,
        ], 200);
    }

    set_flash($result['timed_out'] ? 'warning' : 'success', 'Evaluasi Dikumpulkan', $msg);
    redirect($redirectRel);
} catch (Throwable $e) {
    if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('[SIBACA Action Evaluation Submit] ' . $e->getMessage());
    $failAction(500, 'Gangguan Sistem', 'Terjadi gangguan saat menyimpan jawaban evaluasi. Silakan coba kembali.', 'evaluasi.php');
}
