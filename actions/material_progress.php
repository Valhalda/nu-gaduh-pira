<?php
declare(strict_types=1);

/**
 * Controller Action: Simpan Progres Membaca & Evaluasi Mini-Quiz Materi (POST)
 * - Wajib login & CSRF token valid
 * - User ID selalu berasal dari session (mencegah manipulasi progres siswa lain)
 * - Evaluasi kunci jawaban mini-quiz dilakukan sepenuhnya di server
 * - Idempoten (UNIQUE uq_user_material + sibaca_award_xp mencegah data & XP ganda)
 */

require_once dirname(__DIR__) . '/includes/bootstrap.php';

$actor = require_role(['siswa', 'guru', 'admin']);
require_post_csrf();

$userId = (int) $actor['id'];
$materialId = filter_var($_POST['material_id'] ?? 0, FILTER_VALIDATE_INT) ?: 0;
$actionType = trim((string) ($_POST['action_type'] ?? 'mini_quiz'));
$answerRaw = strtoupper(trim((string) ($_POST['jawaban_pemahaman'] ?? '')));

if ($materialId <= 0) {
    if (wants_json()) {
        json_response([
            'ok'      => false,
            'message' => 'Identitas materi tidak valid.',
        ], 400);
    }
    set_flash('warning', 'Permintaan Tidak Valid', 'Materi yang dipilih tidak valid.');
    redirect('materi.php');
}

try {
    $pdo = sibaca_db();

    $stmtMat = $pdo->prepare(
        "SELECT id, kode_materi, urutan_topik, judul_materi,
                cek_pertanyaan, cek_opsi_a, cek_opsi_b, cek_opsi_c, cek_kunci_opsi
         FROM materials
         WHERE id = :mid AND status_publikasi = 'dipublikasikan'
         LIMIT 1"
    );
    $stmtMat->execute([':mid' => $materialId]);
    $material = $stmtMat->fetch();

    if ($material === false) {
        if (wants_json()) {
            json_response([
                'ok'      => false,
                'message' => 'Materi tidak ditemukan atau belum dipublikasikan.',
            ], 404);
        }
        set_flash('warning', 'Materi Tidak Ditemukan', 'Materi yang kamu cari tidak tersedia.');
        redirect('materi.php');
    }

    $hasQuiz = !empty($material['cek_pertanyaan']) && !empty($material['cek_kunci_opsi']);
    $xpEarnedNow = false;
    $isCorrect = false;
    $alreadyCompleted = false;

    $pdo->beginTransaction();
    try {
        $stmtUserLock = $pdo->prepare('SELECT id FROM users WHERE id = :uid LIMIT 1 FOR UPDATE');
        $stmtUserLock->execute([':uid' => $userId]);
        $stmtUserLock->fetchColumn();

        $stmtExist = $pdo->prepare(
            'SELECT id, status, persen_baca, mini_quiz_passed, completed_at
             FROM material_progress
             WHERE user_id = :uid AND material_id = :mid
             LIMIT 1
             FOR UPDATE'
        );
        $stmtExist->execute([
            ':uid' => $userId,
            ':mid' => $materialId,
        ]);
        $existing = $stmtExist->fetch();
        $alreadyCompleted = ($existing !== false && $existing['status'] === 'selesai');

        if ($hasQuiz && $actionType === 'mini_quiz') {
            if (!in_array($answerRaw, ['A', 'B', 'C'], true)) {
                $pdo->rollBack();
                if (wants_json()) {
                    json_response([
                        'ok'      => false,
                        'message' => 'Silakan pilih salah satu jawaban (A, B, atau C) terlebih dahulu ya!',
                    ], 422);
                }
                set_flash('warning', 'Pilih Jawaban', 'Silakan pilih salah satu jawaban terlebih dahulu.');
                redirect('detail-materi.php?id=' . $materialId);
            }

            $kunci = strtoupper(trim((string) $material['cek_kunci_opsi']));
            $isCorrect = ($answerRaw === $kunci);

            if ($isCorrect) {
                if ($existing !== false) {
                    $stmtUpd = $pdo->prepare(
                        "UPDATE material_progress
                         SET status = 'selesai',
                             persen_baca = 100,
                             mini_quiz_answer = :ans,
                             mini_quiz_passed = 1,
                             last_accessed_at = NOW(),
                             completed_at = COALESCE(completed_at, NOW())
                         WHERE id = :id AND user_id = :uid"
                    );
                    $stmtUpd->execute([
                        ':ans' => $answerRaw,
                        ':id'  => (int) $existing['id'],
                        ':uid' => $userId,
                    ]);
                } else {
                    $stmtIns = $pdo->prepare(
                        "INSERT INTO material_progress
                            (user_id, material_id, status, persen_baca, mini_quiz_answer, mini_quiz_passed, last_accessed_at, completed_at)
                         VALUES
                            (:uid, :mid, 'selesai', 100, :ans, 1, NOW(), NOW())"
                    );
                    $stmtIns->execute([
                        ':uid' => $userId,
                        ':mid' => $materialId,
                        ':ans' => $answerRaw,
                    ]);
                }

                $xpEarnedNow = sibaca_award_xp(
                    $pdo,
                    $userId,
                    'materi',
                    $materialId,
                    20,
                    'Menyelesaikan materi: ' . (string) $material['judul_materi']
                );
            } else {
                $nextStatus = $alreadyCompleted ? 'selesai' : 'sedang_dibaca';
                $nextPct = $alreadyCompleted ? 100 : max(50, (int) ($existing['persen_baca'] ?? 50));
                $keepPassed = ($existing !== false && (int) $existing['mini_quiz_passed'] === 1) ? 1 : 0;

                if ($existing !== false) {
                    $stmtUpd = $pdo->prepare(
                        "UPDATE material_progress
                         SET status = :st,
                             persen_baca = :pct,
                             mini_quiz_answer = :ans,
                             mini_quiz_passed = :passed,
                             last_accessed_at = NOW()
                         WHERE id = :id AND user_id = :uid"
                    );
                    $stmtUpd->execute([
                        ':st'     => $nextStatus,
                        ':pct'    => $nextPct,
                        ':ans'    => $answerRaw,
                        ':passed' => $keepPassed,
                        ':id'     => (int) $existing['id'],
                        ':uid'    => $userId,
                    ]);
                } else {
                    $stmtIns = $pdo->prepare(
                        "INSERT INTO material_progress
                            (user_id, material_id, status, persen_baca, mini_quiz_answer, mini_quiz_passed, last_accessed_at)
                         VALUES
                            (:uid, :mid, 'sedang_dibaca', 50, :ans, 0, NOW())"
                    );
                    $stmtIns->execute([
                        ':uid' => $userId,
                        ':mid' => $materialId,
                        ':ans' => $answerRaw,
                    ]);
                }
            }
        } elseif ($hasQuiz) {
            $pdo->rollBack();
            $quizRequiredMsg = 'Topik ini memiliki cek pemahaman kilat. Jawab cek pemahaman dengan benar untuk menuntaskan materi.';
            if (wants_json()) {
                json_response([
                    'ok'      => false,
                    'message' => $quizRequiredMsg,
                ], 422);
            }
            set_flash('warning', 'Cek Pemahaman Diperlukan', $quizRequiredMsg);
            redirect('detail-materi.php?id=' . $materialId);
        } else {
            // Materi tanpa mini-quiz ("Tandai Selesai Membaca")
            $isCorrect = true;
            if ($existing !== false) {
                $stmtUpd = $pdo->prepare(
                    "UPDATE material_progress
                     SET status = 'selesai',
                         persen_baca = 100,
                         last_accessed_at = NOW(),
                         completed_at = COALESCE(completed_at, NOW())
                     WHERE id = :id AND user_id = :uid"
                );
                $stmtUpd->execute([
                    ':id'  => (int) $existing['id'],
                    ':uid' => $userId,
                ]);
            } else {
                $stmtIns = $pdo->prepare(
                    "INSERT INTO material_progress
                        (user_id, material_id, status, persen_baca, mini_quiz_answer, mini_quiz_passed, last_accessed_at, completed_at)
                     VALUES
                        (:uid, :mid, 'selesai', 100, NULL, 0, NOW(), NOW())"
                );
                $stmtIns->execute([
                    ':uid' => $userId,
                    ':mid' => $materialId,
                ]);
            }

            $xpEarnedNow = sibaca_award_xp(
                $pdo,
                $userId,
                'materi',
                $materialId,
                20,
                'Menyelesaikan materi: ' . (string) $material['judul_materi']
            );
        }

        $pdo->commit();
        sibaca_sync_session_xp($pdo, $userId);
    } catch (Throwable $inner) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $inner;
    }

    // Hitung ulang ringkasan progres materi siswa
    $stmtTotal = $pdo->query("SELECT COUNT(*) FROM materials WHERE status_publikasi = 'dipublikasikan'");
    $totalMaterials = max(1, (int) $stmtTotal->fetchColumn());

    $stmtDone = $pdo->prepare(
        "SELECT COUNT(*)
         FROM material_progress mp
         INNER JOIN materials m ON m.id = mp.material_id AND m.status_publikasi = 'dipublikasikan'
         WHERE mp.user_id = :uid AND mp.status = 'selesai'"
    );
    $stmtDone->execute([':uid' => $userId]);
    $completedCount = (int) $stmtDone->fetchColumn();
    $progressPct = (int) min(100, round(($completedCount / $totalMaterials) * 100));

    if ($hasQuiz && $actionType === 'mini_quiz' && !$isCorrect) {
        $msg = 'Hampir tepat! Yuk baca kembali teks materi di atas dengan teliti lalu coba pilih jawaban lain.';
        if (wants_json()) {
            json_response([
                'ok'               => true,
                'passed'           => false,
                'status'           => $alreadyCompleted ? 'selesai' : 'sedang_dibaca',
                'xp_awarded'       => 0,
                'already_completed'=> $alreadyCompleted,
                'completed_count'  => $completedCount,
                'total_count'      => $totalMaterials,
                'progress_pct'     => $progressPct,
                'message'          => $msg,
            ], 200);
        }
        set_flash('warning', 'Coba Lagi', $msg);
        redirect('detail-materi.php?id=' . $materialId);
    }

    $successMsg = $xpEarnedNow
        ? 'Tepat sekali! Progres materi tersimpan dan kamu mendapatkan +20 XP.'
        : ($alreadyCompleted
            ? 'Hebat! Materi ini sudah tercatat selesai pada akun belajarmu.'
            : 'Tepat sekali! Materi ini berhasil ditandai selesai pada akun belajarmu.');

    if (wants_json()) {
        json_response([
            'ok'                => true,
            'passed'            => true,
            'status'            => 'selesai',
            'xp_awarded'        => $xpEarnedNow ? 20 : 0,
            'already_completed' => $alreadyCompleted,
            'completed_count'   => $completedCount,
            'total_count'       => $totalMaterials,
            'progress_pct'      => $progressPct,
            'message'           => $successMsg,
        ], 200);
    }

    set_flash('success', 'Progres Disimpan', $successMsg);
    redirect('detail-materi.php?id=' . $materialId);
} catch (Throwable $e) {
    error_log('[SIBACA Action Material Progress] ' . $e->getMessage());
    if (wants_json()) {
        json_response([
            'ok'      => false,
            'message' => 'Terjadi gangguan saat menyimpan progres materi. Silakan coba kembali.',
        ], 500);
    }
    set_flash('danger', 'Gagal Menyimpan', 'Terjadi gangguan saat menyimpan progres materi.');
    redirect('detail-materi.php?id=' . $materialId);
}
