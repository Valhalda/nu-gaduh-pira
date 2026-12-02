<?php
declare(strict_types=1);

/**
 * Controller Action: Pengumpulan & Penilaian Latihan Soal (POST)
 * - Wajib login, validasi role, dan CSRF token
 * - Memvalidasi token attempt sesi sekali pakai (anti double-submit)
 * - Kunci jawaban & perhitungan skor diproses 100% di server (tidak pernah di frontend)
 * - Menyimpan attempt & detail jawaban secara transaksional ke practice_attempts & practice_answers
 * - Memberikan XP idempoten melalui sibaca_award_xp('latihan', $setId, 25, ...)
 */

require_once dirname(__DIR__) . '/includes/bootstrap.php';

$actor = require_role(['siswa', 'guru', 'admin']);
require_post_csrf();

$userId = (int) $actor['id'];
$setId = filter_var($_POST['practice_set_id'] ?? 0, FILTER_VALIDATE_INT) ?: 0;
$attemptToken = trim((string) ($_POST['attempt_token'] ?? ''));

$failAction = static function (int $statusCode, string $title, string $message, string $redirectPath = 'latihan.php'): never {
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

if ($setId <= 0 || $attemptToken === '') {
    $failAction(400, 'Permintaan Tidak Valid', 'Identitas paket latihan atau token sesi pengerjaan tidak lengkap.');
}

$sessionTokens = $_SESSION['_sibaca_practice_tokens'] ?? [];
$tokenRecord = is_array($sessionTokens) && isset($sessionTokens[$attemptToken]) && is_array($sessionTokens[$attemptToken])
    ? $sessionTokens[$attemptToken]
    : null;

if (
    $tokenRecord === null ||
    (int) ($tokenRecord['user_id'] ?? 0) !== $userId ||
    (int) ($tokenRecord['practice_set_id'] ?? 0) !== $setId
) {
    $failAction(
        403,
        'Sesi Latihan Tidak Valid',
        'Sesi pengerjaan latihan tidak valid atau telah kedaluwarsa. Klik "Ulangi Latihan" untuk memulai sesi baru.',
        'latihan.php?set_id=' . $setId
    );
}

if (!empty($tokenRecord['consumed'])) {
    $failAction(
        409,
        'Jawaban Sudah Dikirim',
        'Sesi latihan ini sudah dikumpulkan sebelumnya. Mulai sesi baru jika ingin berlatih kembali.',
        'latihan.php?set_id=' . $setId
    );
}

try {
    $pdo = sibaca_db();

    $stmtSet = $pdo->prepare(
        "SELECT id, kode_paket, judul_paket
         FROM practice_sets
         WHERE id = :sid AND status_publikasi = 'dipublikasikan'
         LIMIT 1"
    );
    $stmtSet->execute([':sid' => $setId]);
    $set = $stmtSet->fetch();

    if ($set === false) {
        $failAction(404, 'Paket Latihan Tidak Ditemukan', 'Paket latihan tidak ditemukan atau belum dipublikasikan.');
    }

    $stmtQuestions = $pdo->prepare(
        'SELECT id, urutan, kategori, bobot_poin, pembahasan
         FROM practice_questions
         WHERE practice_set_id = :sid
         ORDER BY urutan ASC, id ASC'
    );
    $stmtQuestions->execute([':sid' => $setId]);
    $questions = $stmtQuestions->fetchAll();

    if (empty($questions)) {
        $failAction(404, 'Soal Belum Tersedia', 'Paket latihan ini belum memiliki daftar soal aktif.', 'latihan.php?set_id=' . $setId);
    }

    $questionIds = array_map(static fn(array $q): int => (int) $q['id'], $questions);
    $placeholders = implode(',', array_fill(0, count($questionIds), '?'));

    $stmtOptions = $pdo->prepare(
        "SELECT id, question_id, kode_opsi, is_correct
         FROM practice_options
         WHERE question_id IN ({$placeholders})
         ORDER BY question_id ASC, FIELD(kode_opsi, 'A', 'B', 'C', 'D')"
    );
    $stmtOptions->execute($questionIds);
    $optionRows = $stmtOptions->fetchAll();

    $optionsByQuestionId = [];
    $optionsByQuestionKode = [];
    foreach ($optionRows as $opt) {
        $qid = (int) $opt['question_id'];
        $oid = (int) $opt['id'];
        $kode = (string) $opt['kode_opsi'];
        $optionsByQuestionId[$qid][$oid] = $opt;
        $optionsByQuestionKode[$qid][$kode] = $opt;
    }

    $rawAnswers = isset($_POST['answers']) && is_array($_POST['answers']) ? $_POST['answers'] : [];

    $preparedAnswers = [];
    $jumlahBenar = 0;
    $answeredCount = 0;
    $totalSoal = count($questions);
    $totalBobot = 0;
    $earnedBobot = 0;

    foreach ($questions as $q) {
        $qid = (int) $q['id'];
        $urutan = (int) $q['urutan'];
        $bobot = max(0, (int) $q['bobot_poin']);
        $totalBobot += $bobot;

        $submittedVal = null;
        if (array_key_exists((string) $qid, $rawAnswers)) {
            $submittedVal = trim((string) $rawAnswers[(string) $qid]);
        } elseif (array_key_exists($qid, $rawAnswers)) {
            $submittedVal = trim((string) $rawAnswers[$qid]);
        } elseif (isset($_POST['jawaban_latihan_' . $urutan])) {
            $submittedVal = trim((string) $_POST['jawaban_latihan_' . $urutan]);
        }

        $selectedOption = null;
        if ($submittedVal !== null && $submittedVal !== '') {
            if (ctype_digit($submittedVal)) {
                $oid = (int) $submittedVal;
                if (isset($optionsByQuestionId[$qid][$oid])) {
                    $selectedOption = $optionsByQuestionId[$qid][$oid];
                } else {
                    $failAction(
                        422,
                        'Pilihan Jawaban Tidak Valid',
                        'Pilihan jawaban untuk Soal ' . $urutan . ' tidak sesuai dengan soal yang aktif.',
                        'latihan.php?set_id=' . $setId
                    );
                }
            } else {
                $kodeUpper = strtoupper($submittedVal);
                if (isset($optionsByQuestionKode[$qid][$kodeUpper])) {
                    $selectedOption = $optionsByQuestionKode[$qid][$kodeUpper];
                } else {
                    $failAction(
                        422,
                        'Pilihan Jawaban Tidak Valid',
                        'Kode jawaban untuk Soal ' . $urutan . ' tidak dikenali.',
                        'latihan.php?set_id=' . $setId
                    );
                }
            }
        }

        $selectedOptionId = $selectedOption !== null ? (int) $selectedOption['id'] : null;
        $selectedKode = $selectedOption !== null ? (string) $selectedOption['kode_opsi'] : null;
        $isCorrect = ($selectedOption !== null && (int) $selectedOption['is_correct'] === 1) ? 1 : 0;

        if ($selectedOption !== null) {
            $answeredCount++;
        }
        if ($isCorrect === 1) {
            $jumlahBenar++;
            $earnedBobot += $bobot;
        }

        $preparedAnswers[] = [
            'question_id'        => $qid,
            'urutan'             => $urutan,
            'selected_option_id' => $selectedOptionId,
            'kode_opsi_dipilih'  => $selectedKode,
            'is_correct'         => $isCorrect,
            'pembahasan'         => (string) $q['pembahasan'],
        ];
    }

    if ($answeredCount < $totalSoal) {
        $failAction(
            422,
            'Jawaban Belum Lengkap',
            'Masih ada soal yang belum dijawab. Lengkapi semua ' . $totalSoal . ' soal sebelum mengirim jawaban.',
            'latihan.php?set_id=' . $setId
        );
    }

    if ($totalBobot > 0) {
        $skorPersen = round(($earnedBobot / $totalBobot) * 100, 2);
    } else {
        $skorPersen = $totalSoal > 0 ? round(($jumlahBenar / $totalSoal) * 100, 2) : 0.00;
    }
    $skorPersen = min(100.00, max(0.00, $skorPersen));
    $skorBulat = (int) round($skorPersen);

    if ($skorBulat >= 80) {
        $feedbackText = 'Luar biasa! Pemahamanmu terhadap teks informasi sangat mendalam.';
    } elseif ($skorBulat >= 60) {
        $feedbackText = 'Bagus! Kamu sudah memahami konsep dasar dengan baik.';
    } else {
        $feedbackText = 'Terus semangat! Kamu bisa membaca ulang materi dan pembahasan di bawah.';
    }

    $pdo->beginTransaction();

    // Kunci token sesi segera sebelum insert agar tidak terjadi double-submit
    $_SESSION['_sibaca_practice_tokens'][$attemptToken]['consumed'] = true;
    $_SESSION['_sibaca_practice_tokens'][$attemptToken]['consumed_at'] = time();

    $stmtAttempt = $pdo->prepare(
        'INSERT INTO practice_attempts (practice_set_id, user_id, jumlah_benar, total_soal, skor_persen)
         VALUES (:sid, :uid, :benar, :total, :skor)'
    );
    $stmtAttempt->execute([
        ':sid'   => $setId,
        ':uid'   => $userId,
        ':benar' => $jumlahBenar,
        ':total' => $totalSoal,
        ':skor'  => number_format($skorPersen, 2, '.', ''),
    ]);
    $attemptId = (int) $pdo->lastInsertId();

    $stmtAnswer = $pdo->prepare(
        'INSERT INTO practice_answers (attempt_id, question_id, selected_option_id, kode_opsi_dipilih, is_correct)
         VALUES (:aid, :qid, :oid, :kode, :correct)'
    );

    $reviewMap = [];
    foreach ($preparedAnswers as $ans) {
        $stmtAnswer->execute([
            ':aid'     => $attemptId,
            ':qid'     => $ans['question_id'],
            ':oid'     => $ans['selected_option_id'],
            ':kode'    => $ans['kode_opsi_dipilih'],
            ':correct' => $ans['is_correct'],
        ]);

        $reviewMap[(string) $ans['question_id']] = [
            'question_id'        => $ans['question_id'],
            'selected_option_id' => $ans['selected_option_id'],
            'kode_opsi_dipilih'  => $ans['kode_opsi_dipilih'],
            'is_correct'         => $ans['is_correct'] === 1,
            'pembahasan'         => $ans['pembahasan'],
        ];
    }

    // Berikan XP idempoten 1x per paket latihan (sumber 'latihan')
    $xpGiven = sibaca_award_xp(
        $pdo,
        $userId,
        'latihan',
        $setId,
        25,
        'Menyelesaikan latihan: ' . (string) $set['judul_paket']
    );
    $xpAwarded = $xpGiven ? 25 : 0;

    $pdo->commit();

    $xpTotal = sibaca_sync_session_xp($pdo, $userId);

    $attemptRelativePath = 'latihan.php?set_id=' . $setId . '&attempt_id=' . $attemptId;
    $attemptUrl = base_url($attemptRelativePath);

    if (wants_json()) {
        json_response([
            'ok'              => true,
            'attempt_id'      => $attemptId,
            'practice_set_id' => $setId,
            'jumlah_benar'    => $jumlahBenar,
            'total_soal'      => $totalSoal,
            'skor_persen'     => $skorPersen,
            'skor_bulat'      => $skorBulat,
            'feedback'        => $feedbackText,
            'xp_awarded'      => $xpAwarded,
            'xp_total'        => $xpTotal,
            'submitted_at'    => date('d M Y, H:i'),
            'attempt_url'     => $attemptUrl,
            'review'          => $reviewMap,
            'csrf_token'      => csrf_token(),
            'message'         => 'Skor kamu: ' . $skorBulat . ' / 100. Simak pembahasannya!',
        ], 200);
    }

    set_flash('success', 'Latihan Selesai', 'Skor kamu: ' . $skorBulat . ' / 100. Simak pembahasannya!');
    redirect($attemptRelativePath);
} catch (Throwable $e) {
    if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    if (isset($_SESSION['_sibaca_practice_tokens'][$attemptToken])) {
        $_SESSION['_sibaca_practice_tokens'][$attemptToken]['consumed'] = false;
        unset($_SESSION['_sibaca_practice_tokens'][$attemptToken]['consumed_at']);
    }
    error_log('[SIBACA Action Practice Submit] ' . $e->getMessage());
    $failAction(500, 'Gagal Menyimpan Latihan', 'Terjadi gangguan saat menyimpan jawaban latihanmu. Silakan coba kembali.', 'latihan.php?set_id=' . $setId);
}
