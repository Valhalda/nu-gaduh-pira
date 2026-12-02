<?php
declare(strict_types=1);

/**
 * Controller Action: Pengumpulan & Penilaian Laporan Detektif Quest (POST)
 * - Wajib login, validasi role, dan CSRF token
 * - Kunci jawaban diperiksa 100% di server (quest_options.is_correct)
 * - Validasi bahwa option benar-benar milik quest yang dikerjakan
 * - Mencegah pengumpulan ganda pada misi yang sudah berstatus 'completed'
 * - Menyimpan quest_submissions, memperbarui student_quest_progress, membuka level berikutnya,
 *   menganugerahkan user_badges dan XP idempoten melalui sibaca_award_xp()
 */

require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_once dirname(__DIR__) . '/includes/quest_service.php';

$actor = require_role(['siswa', 'guru', 'admin']);
require_post_csrf();

$userId = (int) $actor['id'];
$questId = filter_var($_POST['quest_id'] ?? 0, FILTER_VALIDATE_INT) ?: 0;
$questCodeParam = trim((string) ($_POST['quest_code'] ?? ''));

$trimBounded = static function (string $key, int $maxLen): string {
    $val = trim((string) ($_POST[$key] ?? ''));
    if ($val !== '' && mb_strlen($val) > $maxLen) {
        $val = mb_substr($val, 0, $maxLen);
    }
    return $val;
};

$hasilPengamatan  = $trimBounded('hasil_pengamatan', 3000);
$selectedOptionIdRaw = filter_var($_POST['selected_option_id'] ?? 0, FILTER_VALIDATE_INT) ?: 0;
$jawabanQuestRaw  = strtoupper(trim((string) ($_POST['jawaban_quest'] ?? '')));
$jawabanPemahaman = $trimBounded('jawaban_pemahaman', 3000);
$kesimpulanSiswa  = $trimBounded('kesimpulan_siswa', 3000);
$catatanSiswa     = $trimBounded('catatan_siswa', 1500);

if ($questId <= 0 && $questCodeParam === '') {
    json_response([
        'ok'         => false,
        'message'    => 'Identitas misi tidak valid.',
        'csrf_token' => csrf_token(),
    ], 400);
}

$errors = [];
if (mb_strlen($hasilPengamatan) < 3) {
    $errors['hasil_pengamatan'] = 'Hasil pengamatan objek nyata wajib diisi (minimal 3 karakter).';
}
if ($selectedOptionIdRaw <= 0 && !in_array($jawabanQuestRaw, ['A', 'B', 'C', 'D'], true)) {
    $errors['jawaban_quest'] = 'Silakan pilih salah satu opsi jawaban identifikasi.';
}
if (mb_strlen($jawabanPemahaman) < 3) {
    $errors['jawaban_pemahaman'] = 'Bukti informasi tersurat dari teks wajib diisi (minimal 3 karakter).';
}
if (mb_strlen($kesimpulanSiswa) < 3) {
    $errors['kesimpulan_siswa'] = 'Kesimpulan penalaran siswa wajib diisi (minimal 3 karakter).';
}

if (!empty($errors)) {
    json_response([
        'ok'         => false,
        'message'    => 'Mohon lengkapi seluruh kolom laporan detektif dengan benar.',
        'errors'     => $errors,
        'csrf_token' => csrf_token(),
    ], 422);
}

try {
    $pdo = sibaca_db();
    $isTeacherOrAdmin = in_array($actor['role'], ['guru', 'admin'], true);

    $synced = sibaca_sync_quest_progression($pdo, $userId, $isTeacherOrAdmin);
    $quests = $synced['quests'] ?? [];

    $targetQuest = null;
    foreach ($quests as $q) {
        if ($questId > 0 && (int) $q['id'] === $questId) {
            $targetQuest = $q;
            break;
        }
        if ($questId <= 0 && $questCodeParam !== '' && (string) $q['quest_code'] === $questCodeParam) {
            $targetQuest = $q;
            break;
        }
    }

    if ($targetQuest === null) {
        json_response([
            'ok'         => false,
            'message'    => 'Misi tidak ditemukan atau belum dipublikasikan.',
            'csrf_token' => csrf_token(),
        ], 404);
    }

    $questId = (int) $targetQuest['id'];

    // Validasi bahwa option benar-benar milik quest terkait
    $stmtOpts = $pdo->prepare(
        'SELECT id, kode_opsi, teks_opsi, is_correct
         FROM quest_options
         WHERE quest_id = :qid'
    );
    $stmtOpts->execute([':qid' => $questId]);
    $optRows = $stmtOpts->fetchAll();

    $chosenOption = null;
    foreach ($optRows as $opt) {
        if ($selectedOptionIdRaw > 0 && (int) $opt['id'] === $selectedOptionIdRaw) {
            $chosenOption = $opt;
            break;
        }
        if ($selectedOptionIdRaw <= 0 && (string) $opt['kode_opsi'] === $jawabanQuestRaw) {
            $chosenOption = $opt;
            break;
        }
    }

    if ($chosenOption === null) {
        json_response([
            'ok'         => false,
            'message'    => 'Pilihan jawaban tidak valid untuk misi ini.',
            'csrf_token' => csrf_token(),
        ], 422);
    }

    // Jika keduanya dikirim (id dan kode), pastikan konsisten
    if ($selectedOptionIdRaw > 0 && $jawabanQuestRaw !== '' && (string) $chosenOption['kode_opsi'] !== $jawabanQuestRaw) {
        json_response([
            'ok'         => false,
            'message'    => 'Pilihan opsi jawaban tidak cocok.',
            'csrf_token' => csrf_token(),
        ], 422);
    }

    $selectedOptionId = (int) $chosenOption['id'];
    $jawabanKode = (string) $chosenOption['kode_opsi'];
    $selectedOptionText = (string) $chosenOption['teks_opsi'];
    $isCorrect = ((int) $chosenOption['is_correct'] === 1) ? 1 : 0;

    $pdo->beginTransaction();

    $stmtUserLock = $pdo->prepare('SELECT id FROM users WHERE id = :uid LIMIT 1 FOR UPDATE');
    $stmtUserLock->execute([':uid' => $userId]);
    $stmtUserLock->fetchColumn();

    $stmtLock = $pdo->prepare(
        'SELECT id, status, attempts_count, xp_awarded
         FROM student_quest_progress
         WHERE user_id = :uid AND quest_id = :qid
         LIMIT 1
         FOR UPDATE'
    );
    $stmtLock->execute([':uid' => $userId, ':qid' => $questId]);
    $progRow = $stmtLock->fetch();

    if ($progRow === false) {
        $initStatus = ((int) $targetQuest['level_number'] === 1 || $isTeacherOrAdmin) ? 'available' : 'locked';
        if ($initStatus === 'locked') {
            $pdo->rollBack();
            json_response([
                'ok'         => false,
                'message'    => 'Misi ini masih terkunci. Selesaikan misi sebelumnya terlebih dahulu.',
                'csrf_token' => csrf_token(),
            ], 403);
        }
        $stmtCreateProg = $pdo->prepare(
            "INSERT INTO student_quest_progress (user_id, quest_id, status, revealed_clues_count, attempts_count, xp_awarded, started_at)
             VALUES (:uid, :qid, 'in_progress', 1, 0, 0, NOW())"
        );
        $stmtCreateProg->execute([':uid' => $userId, ':qid' => $questId]);
        $progressId = (int) $pdo->lastInsertId();
        $currentStatus = 'in_progress';
        $currentAttempts = 0;
    } else {
        $progressId = (int) $progRow['id'];
        $currentStatus = (string) $progRow['status'];
        $currentAttempts = (int) $progRow['attempts_count'];
    }

    if ($currentStatus === 'locked' && !$isTeacherOrAdmin) {
        $pdo->rollBack();
        json_response([
            'ok'         => false,
            'message'    => 'Misi ini masih terkunci. Selesaikan misi sebelumnya terlebih dahulu.',
            'csrf_token' => csrf_token(),
        ], 403);
    }

    if ($currentStatus === 'completed') {
        $pdo->rollBack();
        json_response([
            'ok'         => false,
            'message'    => 'Misi ini sudah selesai dan terverifikasi. Kamu dapat meninjau hasilnya di Jurnal Bukti.',
            'csrf_token' => csrf_token(),
        ], 409);
    }

    $attemptNumber = $currentAttempts + 1;
    $statusTransisi = $isCorrect === 1 ? 'completed' : 'revisi';

    $stmtInsertSub = $pdo->prepare(
        'INSERT INTO quest_submissions
            (progress_id, user_id, quest_id, attempt_number, tahap_quest, hasil_pengamatan,
             selected_option_id, jawaban_quest, jawaban_pemahaman, kesimpulan_siswa,
             catatan_siswa, is_correct, status_transisi)
         VALUES
            (:pid, :uid, :qid, :att, :tahap, :obs,
             :oid, :jk, :jp, :ks,
             :cs, :correct, :st)'
    );
    $stmtInsertSub->execute([
        ':pid'     => $progressId,
        ':uid'     => $userId,
        ':qid'     => $questId,
        ':att'     => $attemptNumber,
        ':tahap'   => 'laporan_temuan',
        ':obs'     => $hasilPengamatan,
        ':oid'     => $selectedOptionId,
        ':jk'      => $jawabanKode,
        ':jp'      => $jawabanPemahaman,
        ':ks'      => $kesimpulanSiswa,
        ':cs'      => $catatanSiswa !== '' ? $catatanSiswa : null,
        ':correct' => $isCorrect,
        ':st'      => $statusTransisi,
    ]);
    $submissionId = (int) $pdo->lastInsertId();

    $xpAwardedNow = 0;
    $badgeResult = null;
    $unlockedNextLevel = null;
    $hintText = null;

    if ($isCorrect === 1) {
        $rewardXp = max(0, (int) $targetQuest['reward_xp']);

        $stmtUpdProg = $pdo->prepare(
            "UPDATE student_quest_progress
             SET status = 'completed',
                 attempts_count = :att,
                 xp_awarded = GREATEST(xp_awarded, :rxp),
                 started_at = COALESCE(started_at, NOW()),
                 completed_at = COALESCE(completed_at, NOW())
             WHERE id = :pid"
        );
        $stmtUpdProg->execute([
            ':att' => $attemptNumber,
            ':rxp' => $rewardXp,
            ':pid' => $progressId,
        ]);

        // XP idempoten untuk quest
        if ($rewardXp > 0) {
            $questXpGiven = sibaca_award_xp(
                $pdo,
                $userId,
                'quest',
                $questId,
                $rewardXp,
                'Menyelesaikan Misi Level ' . (int) $targetQuest['level_number'] . ': ' . (string) $targetQuest['title']
            );
            if ($questXpGiven) {
                $xpAwardedNow += $rewardXp;
            }
        }

        // Lencana idempoten
        if ($targetQuest['badge_id'] !== null) {
            $badgeId = (int) $targetQuest['badge_id'];
            $stmtBadgeIns = $pdo->prepare(
                'INSERT IGNORE INTO user_badges (user_id, badge_id, quest_id) VALUES (:uid, :bid, :qid)'
            );
            $stmtBadgeIns->execute([
                ':uid' => $userId,
                ':bid' => $badgeId,
                ':qid' => $questId,
            ]);

            $badgeXpBonus = max(0, (int) ($targetQuest['xp_bonus'] ?? 0));
            if ($stmtBadgeIns->rowCount() > 0 && $badgeXpBonus > 0) {
                $bonusGiven = sibaca_award_xp(
                    $pdo,
                    $userId,
                    'badge',
                    $badgeId,
                    $badgeXpBonus,
                    'Bonus Lencana: ' . (string) ($targetQuest['nama_lencana'] ?? 'Lencana Detektif')
                );
                if ($bonusGiven) {
                    $xpAwardedNow += $badgeXpBonus;
                }
            }

            $badgeResult = [
                'id'          => $badgeId,
                'kode_badge'  => (string) ($targetQuest['kode_badge'] ?? ('badge_' . $badgeId)),
                'name'        => (string) ($targetQuest['nama_lencana'] ?? 'Lencana Detektif'),
                'description' => (string) ($targetQuest['badge_deskripsi'] ?? ''),
                'icon'        => (string) ($targetQuest['icon_class'] ?? 'bi-award-fill'),
                'color'       => (string) ($targetQuest['warna_hex'] ?? '#0284c7'),
            ];
        }

        // Buka level berikutnya yang dipublikasikan jika masih locked/belum ada
        $nextFilter = $isTeacherOrAdmin ? '1 = 1' : "status_publikasi = 'dipublikasikan'";
        $stmtNext = $pdo->prepare(
            "SELECT id, level_number, title
             FROM quests
             WHERE {$nextFilter} AND level_number > :lvl
             ORDER BY level_number ASC
             LIMIT 1"
        );
        $stmtNext->execute([':lvl' => (int) $targetQuest['level_number']]);
        $nextQuest = $stmtNext->fetch();

        if ($nextQuest !== false) {
            $nextQid = (int) $nextQuest['id'];
            $stmtNextProg = $pdo->prepare(
                'SELECT id, status FROM student_quest_progress WHERE user_id = :uid AND quest_id = :nqid LIMIT 1 FOR UPDATE'
            );
            $stmtNextProg->execute([':uid' => $userId, ':nqid' => $nextQid]);
            $nextProgRow = $stmtNextProg->fetch();

            if ($nextProgRow === false) {
                $stmtInsNext = $pdo->prepare(
                    "INSERT INTO student_quest_progress (user_id, quest_id, status, revealed_clues_count, attempts_count, xp_awarded)
                     VALUES (:uid, :nqid, 'available', 1, 0, 0)"
                );
                $stmtInsNext->execute([':uid' => $userId, ':nqid' => $nextQid]);
            } elseif ($nextProgRow['status'] === 'locked') {
                $stmtUpdNext = $pdo->prepare(
                    "UPDATE student_quest_progress SET status = 'available' WHERE id = :npid"
                );
                $stmtUpdNext->execute([':npid' => (int) $nextProgRow['id']]);
            }

            $unlockedNextLevel = [
                'id'          => $nextQid,
                'levelNumber' => (int) $nextQuest['level_number'],
                'title'       => (string) $nextQuest['title'],
            ];
        }
    } else {
        // Jawaban belum tepat: simpan status 'submitted' agar siswa dapat mencoba kembali
        $stmtUpdProg = $pdo->prepare(
            "UPDATE student_quest_progress
             SET status = 'submitted',
                 attempts_count = :att,
                 started_at = COALESCE(started_at, NOW())
             WHERE id = :pid"
        );
        $stmtUpdProg->execute([
            ':att' => $attemptNumber,
            ':pid' => $progressId,
        ]);

        $stmtHints = $pdo->prepare(
            'SELECT teks_hint FROM quest_hints WHERE quest_id = :qid ORDER BY urutan ASC'
        );
        $stmtHints->execute([':qid' => $questId]);
        $hRows = $stmtHints->fetchAll(PDO::FETCH_COLUMN);
        if (!empty($hRows)) {
            $hIdx = min($attemptNumber - 1, count($hRows) - 1);
            $hintText = (string) $hRows[$hIdx];
        } else {
            $hintText = 'Baca kembali teks petunjuk pelan-pelan ya.';
        }
    }

    $pdo->commit();
    sibaca_sync_session_xp($pdo, $userId);

    $payload = sibaca_get_game_payload($pdo, $userId, $isTeacherOrAdmin);

    json_response([
        'ok'                  => true,
        'submission_id'       => $submissionId,
        'quest_id'            => $questId,
        'level_number'        => (int) $targetQuest['level_number'],
        'is_correct'          => $isCorrect === 1,
        'attempt_number'      => $attemptNumber,
        'selected_answer'     => $jawabanKode,
        'selected_text'       => $selectedOptionText,
        'xp_awarded'          => $xpAwardedNow,
        'reward_xp'           => (int) $targetQuest['reward_xp'],
        'pass_criteria'       => $isCorrect === 1 ? (string) $targetQuest['pass_criteria'] : '',
        'badge'               => $badgeResult,
        'hint'                => $hintText,
        'unlocked_next_level' => $unlockedNextLevel,
        'summary'             => $payload['summary'],
        'quests'              => $payload['quests'],
        'badges'              => $payload['badges'],
        'evidence_log'        => $payload['evidence_log'],
        'csrf_token'          => csrf_token(),
        'message'             => $isCorrect === 1
            ? "Misi Level {$targetQuest['level_number']} tuntas! Kamu mendapatkan +{$xpAwardedNow} XP dan lencana baru!"
            : 'Hampir tepat! Simak petunjuk tambahan lalu coba jawab lagi ya.',
    ], 200);
} catch (Throwable $e) {
    if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('[SIBACA Action Quest Submit] ' . $e->getMessage());
    json_response([
        'ok'         => false,
        'message'    => 'Terjadi gangguan saat menyimpan laporan detektif. Silakan coba lagi.',
        'csrf_token' => csrf_token(),
    ], 500);
}
