<?php
declare(strict_types=1);

/**
 * Endpoint API Modul Evaluasi Sumatif SIBACA (GET)
 * - Wajib login & validasi role
 * - Mengembalikan daftar evaluasi dipublikasikan + status/riwayat sesi milik user
 * - Mengembalikan detail soal sesi berlangsung TANPA kunci jawaban (is_correct) dan TANPA rubrik
 * - Mengembalikan hasil evaluasi lengkap HANYA untuk sesi yang sudah selesai milik user terkait
 */

require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_once dirname(__DIR__) . '/includes/evaluation_service.php';

$actor = require_role(['siswa', 'guru', 'admin']);

try {
    $pdo = sibaca_db();
    $targetUserId = (int) $actor['id'];

    if (isset($_GET['student_id']) && $_GET['student_id'] !== '') {
        $requestedStudentId = filter_input(INPUT_GET, 'student_id', FILTER_VALIDATE_INT) ?: 0;
        if ($requestedStudentId !== $targetUserId) {
            $scopedStudent = require_student_scope($pdo, (int) $requestedStudentId);
            $targetUserId = (int) $scopedStudent['id'];
        }
    }

    // Tutup otomatis sesi berlangsung milik user yang telah melewati expires_at di server
    sibaca_auto_close_expired_sessions($pdo, $targetUserId);

    // 1. Jika meminta hasil sesi tertentu (?session_id=...)
    $sessionIdParam = filter_input(INPUT_GET, 'session_id', FILTER_VALIDATE_INT) ?: 0;
    if ($sessionIdParam > 0) {
        $resultData = sibaca_get_completed_evaluation_result($pdo, $sessionIdParam);
        if ($resultData === null) {
            json_response([
                'ok'      => false,
                'error'   => 'not_found',
                'message' => 'Sesi evaluasi tidak ditemukan.',
            ], 404);
        }

        $ses = $resultData['session'];
        if ((int) $ses['user_id'] !== $targetUserId) {
            json_response([
                'ok'      => false,
                'error'   => 'forbidden',
                'message' => 'Kamu tidak memiliki izin untuk melihat hasil evaluasi milik pengguna lain.',
            ], 403);
        }

        if (!empty($resultData['incomplete'])) {
            json_response([
                'ok'      => false,
                'error'   => 'in_progress',
                'message' => 'Hasil evaluasi hanya dapat diakses setelah evaluasi selesai dikumpulkan.',
            ], 403);
        }

        json_response([
            'ok'              => true,
            'csrf_token'      => csrf_token(),
            'session'         => [
                'id'              => (int) $ses['id'],
                'evaluation_id'   => (int) $ses['evaluation_id'],
                'judul_evaluasi'  => (string) $ses['judul_evaluasi'],
                'judul_bacaan'    => (string) $ses['judul_bacaan'],
                'status_sesi'     => (string) $ses['status_sesi'],
                'started_at'      => (string) $ses['started_at'],
                'submitted_at'    => (string) $ses['submitted_at'],
                'timed_out'       => (int) $ses['timed_out'] === 1,
                'kkm'             => (int) $ses['kkm'],
                'jumlah_benar_pg' => $resultData['benar_pg'],
                'jumlah_salah_pg' => $resultData['salah_pg'],
                'total_soal_pg'   => $resultData['total_pg'],
                'skor_pg'         => $resultData['skor_pg'],
                'skor_uraian'     => $resultData['skor_uraian'],
                'skor_akhir'      => $resultData['skor_akhir'],
                'skor_bulat'      => $resultData['skor_bulat'],
                'kategori_nilai'  => $ses['kategori_nilai'],
                'predikat'        => $ses['predikat'],
                'status_tuntas'   => $resultData['status_tuntas'],
                'feedback_text'   => $resultData['feedback_text'],
            ],
            'competency_bars' => $resultData['competency_bars'],
            'uraian_items'    => $resultData['uraian_items'],
            'review_items'    => $resultData['review_items'],
        ], 200);
    }

    // 2. Jika meminta detail evaluasi tertentu (?eval_id=... atau ?kode=...)
    $evalIdParam = filter_input(INPUT_GET, 'eval_id', FILTER_VALIDATE_INT) ?: 0;
    $kodeParam = trim((string) ($_GET['kode'] ?? ''));

    if ($evalIdParam > 0 || $kodeParam !== '') {
        $whereSql = $evalIdParam > 0 ? 'e.id = :param' : 'e.kode_evaluasi = :param';
        $paramVal = $evalIdParam > 0 ? $evalIdParam : $kodeParam;

        $stmtEval = $pdo->prepare(
            "SELECT e.id, e.kode_evaluasi, e.material_id, e.judul_evaluasi, e.tipe_evaluasi,
                    e.judul_bacaan, e.teks_stimulus, e.durasi_menit, e.kkm, m.judul_materi
             FROM evaluations e
             LEFT JOIN materials m ON m.id = e.material_id
             WHERE {$whereSql} AND e.status_publikasi = 'dipublikasikan'
             LIMIT 1"
        );
        $stmtEval->execute([':param' => $paramVal]);
        $evalRow = $stmtEval->fetch();

        if ($evalRow === false) {
            json_response([
                'ok'      => false,
                'error'   => 'not_found',
                'message' => 'Evaluasi tidak ditemukan atau belum dipublikasikan.',
            ], 404);
        }

        $evalId = (int) $evalRow['id'];

        $stmtActive = $pdo->prepare(
            "SELECT id, status_sesi, started_at, expires_at,
                    GREATEST(0, TIMESTAMPDIFF(SECOND, NOW(), expires_at)) AS remaining_seconds
             FROM evaluation_sessions
             WHERE evaluation_id = :eid AND user_id = :uid AND status_sesi = 'berlangsung'
             ORDER BY id DESC
             LIMIT 1"
        );
        $stmtActive->execute([
            ':eid' => $evalId,
            ':uid' => $targetUserId,
        ]);
        $activeSession = $stmtActive->fetch();

        $activePayload = null;
        $questionsPayload = [];
        $savedAnswers = [];

        if ($activeSession !== false) {
            $activeId = (int) $activeSession['id'];
            $qData = sibaca_get_active_evaluation_questions($pdo, $evalId, $activeId);
            $questionsPayload = $qData['questions'];
            $savedAnswers = $qData['saved_answers'];
            $activePayload = [
                'id'                => $activeId,
                'status_sesi'       => (string) $activeSession['status_sesi'],
                'started_at'        => (string) $activeSession['started_at'],
                'expires_at'        => (string) $activeSession['expires_at'],
                'remaining_seconds' => (int) $activeSession['remaining_seconds'],
            ];
        }

        $stmtHistory = $pdo->prepare(
            "SELECT id, status_sesi, started_at, submitted_at, timed_out,
                    jumlah_benar_pg, total_soal_pg, skor_akhir, kategori_nilai, predikat, status_tuntas
             FROM evaluation_sessions
             WHERE evaluation_id = :eid AND user_id = :uid AND status_sesi IN ('selesai', 'waktu_habis')
             ORDER BY submitted_at DESC, id DESC
             LIMIT 20"
        );
        $stmtHistory->execute([
            ':eid' => $evalId,
            ':uid' => $targetUserId,
        ]);
        $historyRows = $stmtHistory->fetchAll();

        $stmtCountQ = $pdo->prepare('SELECT COUNT(*) FROM evaluation_questions WHERE evaluation_id = :eid');
        $stmtCountQ->execute([':eid' => $evalId]);
        $totalQuestions = (int) $stmtCountQ->fetchColumn();

        json_response([
            'ok'             => true,
            'csrf_token'     => csrf_token(),
            'evaluation'     => [
                'id'             => $evalId,
                'kode_evaluasi'  => (string) $evalRow['kode_evaluasi'],
                'material_id'    => $evalRow['material_id'] !== null ? (int) $evalRow['material_id'] : null,
                'judul_materi'   => $evalRow['judul_materi'],
                'judul_evaluasi' => (string) $evalRow['judul_evaluasi'],
                'tipe_evaluasi'  => (string) $evalRow['tipe_evaluasi'],
                'judul_bacaan'   => (string) $evalRow['judul_bacaan'],
                'teks_stimulus'  => $activeSession !== false ? (string) $evalRow['teks_stimulus'] : '',
                'durasi_menit'   => (int) $evalRow['durasi_menit'],
                'kkm'            => (int) $evalRow['kkm'],
                'total_soal'     => $totalQuestions,
            ],
            'active_session' => $activePayload,
            'questions'      => $questionsPayload,
            'saved_answers'  => $savedAnswers,
            'history'        => array_map(static fn(array $h): array => [
                'id'              => (int) $h['id'],
                'status_sesi'     => (string) $h['status_sesi'],
                'submitted_at'    => (string) $h['submitted_at'],
                'timed_out'       => (int) $h['timed_out'] === 1,
                'jumlah_benar_pg' => (int) $h['jumlah_benar_pg'],
                'total_soal_pg'   => (int) $h['total_soal_pg'],
                'skor_akhir'      => (float) $h['skor_akhir'],
                'skor_bulat'      => (int) round((float) $h['skor_akhir']),
                'kategori_nilai'  => $h['kategori_nilai'],
                'predikat'        => $h['predikat'],
                'status_tuntas'   => (int) $h['status_tuntas'] === 1,
                'result_url'      => 'hasil-evaluasi.php?session_id=' . (int) $h['id'],
            ], $historyRows),
        ], 200);
    }

    // 3. Daftar seluruh evaluasi yang dipublikasikan + ringkasan status pengerjaan user
    $stmtList = $pdo->prepare(
        "SELECT e.id, e.kode_evaluasi, e.material_id, e.judul_evaluasi, e.tipe_evaluasi,
                e.judul_bacaan, e.durasi_menit, e.kkm, m.judul_materi,
                (SELECT COUNT(*) FROM evaluation_questions eq WHERE eq.evaluation_id = e.id) AS total_soal,
                (SELECT COUNT(*) FROM evaluation_sessions es1
                 WHERE es1.evaluation_id = e.id AND es1.user_id = :uid1 AND es1.status_sesi IN ('selesai', 'waktu_habis')) AS finished_count,
                (SELECT MAX(es2.skor_akhir) FROM evaluation_sessions es2
                 WHERE es2.evaluation_id = e.id AND es2.user_id = :uid2 AND es2.status_sesi IN ('selesai', 'waktu_habis')) AS best_score,
                (SELECT es3.id FROM evaluation_sessions es3
                 WHERE es3.evaluation_id = e.id AND es3.user_id = :uid3 AND es3.status_sesi = 'berlangsung'
                 ORDER BY es3.id DESC LIMIT 1) AS active_session_id
         FROM evaluations e
         LEFT JOIN materials m ON m.id = e.material_id
         WHERE e.status_publikasi = 'dipublikasikan'
         ORDER BY e.id ASC"
    );
    $stmtList->execute([
        ':uid1' => $targetUserId,
        ':uid2' => $targetUserId,
        ':uid3' => $targetUserId,
    ]);
    $rows = $stmtList->fetchAll();

    json_response([
        'ok'         => true,
        'csrf_token' => csrf_token(),
        'items'      => array_map(static fn(array $r): array => [
            'id'                => (int) $r['id'],
            'kode_evaluasi'     => (string) $r['kode_evaluasi'],
            'material_id'       => $r['material_id'] !== null ? (int) $r['material_id'] : null,
            'judul_materi'      => $r['judul_materi'],
            'judul_evaluasi'    => (string) $r['judul_evaluasi'],
            'tipe_evaluasi'     => (string) $r['tipe_evaluasi'],
            'judul_bacaan'      => (string) $r['judul_bacaan'],
            'durasi_menit'      => (int) $r['durasi_menit'],
            'kkm'               => (int) $r['kkm'],
            'total_soal'        => (int) $r['total_soal'],
            'finished_count'    => (int) $r['finished_count'],
            'best_score'        => $r['best_score'] !== null ? (int) round((float) $r['best_score']) : null,
            'active_session_id' => $r['active_session_id'] !== null ? (int) $r['active_session_id'] : null,
            'url'               => 'evaluasi.php?eval_id=' . (int) $r['id'],
        ], $rows),
    ], 200);
} catch (Throwable $e) {
    error_log('[SIBACA API Evaluations] ' . $e->getMessage());
    json_response([
        'ok'      => false,
        'error'   => 'server_error',
        'message' => 'Gagal memuat data evaluasi dari basis data.',
    ], 500);
}
