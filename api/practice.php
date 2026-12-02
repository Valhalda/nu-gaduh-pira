<?php
declare(strict_types=1);

/**
 * Endpoint API Modul Latihan Soal SIBACA (GET)
 * - Wajib login & validasi role
 * - Mengembalikan daftar paket latihan, detail soal aktif (TANPA is_correct & TANPA pembahasan),
 *   atau rincian riwayat attempt milik user terautentikasi
 * - Kepemilikan riwayat attempt dijaga ketat (siswa tidak bisa melihat attempt siswa lain)
 */

require_once dirname(__DIR__) . '/includes/bootstrap.php';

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

    $attemptId = filter_input(INPUT_GET, 'attempt_id', FILTER_VALIDATE_INT) ?: 0;
    if ($attemptId > 0) {
        $stmtAttempt = $pdo->prepare(
            "SELECT pa.id, pa.practice_set_id, pa.user_id, pa.jumlah_benar, pa.total_soal,
                    pa.skor_persen, pa.submitted_at,
                    ps.kode_paket, ps.judul_paket, ps.material_id
             FROM practice_attempts pa
             INNER JOIN practice_sets ps ON ps.id = pa.practice_set_id
             WHERE pa.id = :aid
             LIMIT 1"
        );
        $stmtAttempt->execute([':aid' => $attemptId]);
        $attempt = $stmtAttempt->fetch();

        if ($attempt === false) {
            json_response([
                'ok'      => false,
                'error'   => 'not_found',
                'message' => 'Riwayat latihan tidak ditemukan.',
            ], 404);
        }

        if ((int) $attempt['user_id'] !== $targetUserId) {
            json_response([
                'ok'      => false,
                'error'   => 'forbidden',
                'message' => 'Kamu tidak memiliki izin untuk melihat riwayat latihan pengguna lain.',
            ], 403);
        }

        $setId = (int) $attempt['practice_set_id'];
        $stmtQuestions = $pdo->prepare(
            'SELECT id, urutan, kategori, teks_kutipan, pertanyaan, bobot_poin, pembahasan
             FROM practice_questions
             WHERE practice_set_id = :sid
             ORDER BY urutan ASC, id ASC'
        );
        $stmtQuestions->execute([':sid' => $setId]);
        $qRows = $stmtQuestions->fetchAll();

        $stmtAnswers = $pdo->prepare(
            'SELECT question_id, selected_option_id, kode_opsi_dipilih, is_correct
             FROM practice_answers
             WHERE attempt_id = :aid'
        );
        $stmtAnswers->execute([':aid' => $attemptId]);
        $ansRows = $stmtAnswers->fetchAll();
        $ansByQid = [];
        foreach ($ansRows as $ar) {
            $ansByQid[(int) $ar['question_id']] = $ar;
        }

        $optionsByQid = [];
        if (!empty($qRows)) {
            $qIds = array_map(static fn(array $r): int => (int) $r['id'], $qRows);
            $placeholders = implode(',', array_fill(0, count($qIds), '?'));
            $stmtOpts = $pdo->prepare(
                "SELECT id, question_id, kode_opsi, teks_opsi
                 FROM practice_options
                 WHERE question_id IN ({$placeholders})
                 ORDER BY question_id ASC, FIELD(kode_opsi, 'A', 'B', 'C', 'D')"
            );
            $stmtOpts->execute($qIds);
            foreach ($stmtOpts->fetchAll() as $opt) {
                $optionsByQid[(int) $opt['question_id']][] = [
                    'id'        => (int) $opt['id'],
                    'kode_opsi' => (string) $opt['kode_opsi'],
                    'teks_opsi' => (string) $opt['teks_opsi'],
                ];
            }
        }

        $reviewItems = [];
        foreach ($qRows as $q) {
            $qid = (int) $q['id'];
            $ans = $ansByQid[$qid] ?? null;
            $reviewItems[] = [
                'id'           => $qid,
                'urutan'       => (int) $q['urutan'],
                'kategori'     => (string) $q['kategori'],
                'teks_kutipan' => $q['teks_kutipan'],
                'pertanyaan'   => (string) $q['pertanyaan'],
                'bobot_poin'   => (int) $q['bobot_poin'],
                'pembahasan'   => (string) $q['pembahasan'],
                'options'      => $optionsByQid[$qid] ?? [],
                'user_answer'  => $ans !== null ? [
                    'selected_option_id' => $ans['selected_option_id'] !== null ? (int) $ans['selected_option_id'] : null,
                    'kode_opsi_dipilih'  => $ans['kode_opsi_dipilih'],
                    'is_correct'         => (int) $ans['is_correct'] === 1,
                ] : null,
            ];
        }

        json_response([
            'ok'         => true,
            'csrf_token' => csrf_token(),
            'attempt'    => [
                'id'              => (int) $attempt['id'],
                'practice_set_id' => $setId,
                'kode_paket'      => (string) $attempt['kode_paket'],
                'judul_paket'     => (string) $attempt['judul_paket'],
                'jumlah_benar'    => (int) $attempt['jumlah_benar'],
                'total_soal'      => (int) $attempt['total_soal'],
                'skor_persen'     => (float) $attempt['skor_persen'],
                'skor_bulat'      => (int) round((float) $attempt['skor_persen']),
                'submitted_at'    => (string) $attempt['submitted_at'],
            ],
            'questions' => $reviewItems,
        ], 200);
    }

    $setIdParam = filter_input(INPUT_GET, 'set_id', FILTER_VALIDATE_INT) ?: 0;
    $kodeParam = trim((string) ($_GET['kode'] ?? ''));

    if ($setIdParam > 0 || $kodeParam !== '') {
        $whereSql = $setIdParam > 0 ? 'ps.id = :param' : 'ps.kode_paket = :param';
        $paramVal = $setIdParam > 0 ? $setIdParam : $kodeParam;

        $stmtSet = $pdo->prepare(
            "SELECT ps.id, ps.kode_paket, ps.material_id, ps.judul_paket, ps.deskripsi,
                    m.judul_materi
             FROM practice_sets ps
             LEFT JOIN materials m ON m.id = ps.material_id
             WHERE {$whereSql} AND ps.status_publikasi = 'dipublikasikan'
             LIMIT 1"
        );
        $stmtSet->execute([':param' => $paramVal]);
        $set = $stmtSet->fetch();

        if ($set === false) {
            json_response([
                'ok'      => false,
                'error'   => 'not_found',
                'message' => 'Paket latihan tidak ditemukan atau belum dipublikasikan.',
            ], 404);
        }

        $activeSetId = (int) $set['id'];

        // PENTING: JANGAN pernah sertakan kolom pembahasan atau is_correct sebelum submit
        $stmtQuestions = $pdo->prepare(
            'SELECT id, urutan, kategori, teks_kutipan, pertanyaan, bobot_poin
             FROM practice_questions
             WHERE practice_set_id = :sid
             ORDER BY urutan ASC, id ASC'
        );
        $stmtQuestions->execute([':sid' => $activeSetId]);
        $qRows = $stmtQuestions->fetchAll();

        $optionsByQid = [];
        if (!empty($qRows)) {
            $qIds = array_map(static fn(array $r): int => (int) $r['id'], $qRows);
            $placeholders = implode(',', array_fill(0, count($qIds), '?'));
            $stmtOpts = $pdo->prepare(
                "SELECT id, question_id, kode_opsi, teks_opsi
                 FROM practice_options
                 WHERE question_id IN ({$placeholders})
                 ORDER BY question_id ASC, FIELD(kode_opsi, 'A', 'B', 'C', 'D')"
            );
            $stmtOpts->execute($qIds);
            foreach ($stmtOpts->fetchAll() as $opt) {
                $optionsByQid[(int) $opt['question_id']][] = [
                    'id'        => (int) $opt['id'],
                    'kode_opsi' => (string) $opt['kode_opsi'],
                    'teks_opsi' => (string) $opt['teks_opsi'],
                ];
            }
        }

        $questionsPayload = [];
        foreach ($qRows as $q) {
            $qid = (int) $q['id'];
            $questionsPayload[] = [
                'id'           => $qid,
                'urutan'       => (int) $q['urutan'],
                'kategori'     => (string) $q['kategori'],
                'teks_kutipan' => $q['teks_kutipan'],
                'pertanyaan'   => (string) $q['pertanyaan'],
                'bobot_poin'   => (int) $q['bobot_poin'],
                'options'      => $optionsByQid[$qid] ?? [],
            ];
        }

        $stmtHistory = $pdo->prepare(
            'SELECT id, jumlah_benar, total_soal, skor_persen, submitted_at
             FROM practice_attempts
             WHERE practice_set_id = :sid AND user_id = :uid
             ORDER BY submitted_at DESC, id DESC
             LIMIT 20'
        );
        $stmtHistory->execute([
            ':sid' => $activeSetId,
            ':uid' => $targetUserId,
        ]);
        $historyRows = $stmtHistory->fetchAll();

        $attempts = array_map(static fn(array $h): array => [
            'id'           => (int) $h['id'],
            'jumlah_benar' => (int) $h['jumlah_benar'],
            'total_soal'   => (int) $h['total_soal'],
            'skor_persen'  => (float) $h['skor_persen'],
            'skor_bulat'   => (int) round((float) $h['skor_persen']),
            'submitted_at' => (string) $h['submitted_at'],
            'review_url'   => 'latihan.php?set_id=' . $activeSetId . '&attempt_id=' . (int) $h['id'],
        ], $historyRows);

        json_response([
            'ok'           => true,
            'csrf_token'   => csrf_token(),
            'practice_set' => [
                'id'           => $activeSetId,
                'kode_paket'   => (string) $set['kode_paket'],
                'material_id'  => $set['material_id'] !== null ? (int) $set['material_id'] : null,
                'judul_materi' => $set['judul_materi'],
                'judul_paket'  => (string) $set['judul_paket'],
                'deskripsi'    => (string) ($set['deskripsi'] ?? ''),
            ],
            'questions' => $questionsPayload,
            'attempts'  => $attempts,
        ], 200);
    }

    $stmtSets = $pdo->prepare(
        "SELECT ps.id, ps.kode_paket, ps.material_id, ps.judul_paket, ps.deskripsi,
                m.judul_materi,
                (SELECT COUNT(*) FROM practice_questions pq WHERE pq.practice_set_id = ps.id) AS total_soal,
                (SELECT COUNT(*) FROM practice_attempts pa WHERE pa.practice_set_id = ps.id AND pa.user_id = :uid1) AS attempt_count,
                (SELECT MAX(pa2.skor_persen) FROM practice_attempts pa2 WHERE pa2.practice_set_id = ps.id AND pa2.user_id = :uid2) AS best_score,
                (SELECT pa3.skor_persen FROM practice_attempts pa3 WHERE pa3.practice_set_id = ps.id AND pa3.user_id = :uid3 ORDER BY pa3.submitted_at DESC, pa3.id DESC LIMIT 1) AS latest_score,
                (SELECT MAX(pa4.submitted_at) FROM practice_attempts pa4 WHERE pa4.practice_set_id = ps.id AND pa4.user_id = :uid4) AS last_submitted_at
         FROM practice_sets ps
         LEFT JOIN materials m ON m.id = ps.material_id
         WHERE ps.status_publikasi = 'dipublikasikan'
         ORDER BY ps.id ASC"
    );
    $stmtSets->execute([
        ':uid1' => $targetUserId,
        ':uid2' => $targetUserId,
        ':uid3' => $targetUserId,
        ':uid4' => $targetUserId,
    ]);
    $setRows = $stmtSets->fetchAll();

    $items = array_map(static fn(array $r): array => [
        'id'                => (int) $r['id'],
        'kode_paket'        => (string) $r['kode_paket'],
        'material_id'       => $r['material_id'] !== null ? (int) $r['material_id'] : null,
        'judul_materi'      => $r['judul_materi'],
        'judul_paket'       => (string) $r['judul_paket'],
        'deskripsi'         => (string) ($r['deskripsi'] ?? ''),
        'total_soal'        => (int) $r['total_soal'],
        'attempt_count'     => (int) $r['attempt_count'],
        'best_score'        => $r['best_score'] !== null ? (int) round((float) $r['best_score']) : null,
        'latest_score'      => $r['latest_score'] !== null ? (int) round((float) $r['latest_score']) : null,
        'last_submitted_at' => $r['last_submitted_at'],
        'url'               => 'latihan.php?set_id=' . (int) $r['id'],
    ], $setRows);

    json_response([
        'ok'         => true,
        'csrf_token' => csrf_token(),
        'items'      => $items,
    ], 200);
} catch (Throwable $e) {
    error_log('[SIBACA API Practice] ' . $e->getMessage());
    json_response([
        'ok'      => false,
        'error'   => 'server_error',
        'message' => 'Gagal memuat data latihan soal dari basis data.',
    ], 500);
}
