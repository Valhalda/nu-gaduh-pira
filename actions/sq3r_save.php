<?php
declare(strict_types=1);

/**
 * Controller Action: Simpan Draft & Kirim Final Aktivitas SQ3R 5 Tahap (POST)
 * - Wajib login & CSRF token valid
 * - User ID selalu berasal dari session (mencegah manipulasi data siswa lain)
 * - Mencegah duplikasi baris & mencegah perubahan/pengiriman ulang jika status sudah 'selesai'
 * - Validasi seluruh tahap wajib di sisi server saat final submit
 */

require_once dirname(__DIR__) . '/includes/bootstrap.php';

$actor = require_role(['siswa', 'guru', 'admin']);
require_post_csrf();

$userId = (int) $actor['id'];
$activityId = filter_var($_POST['sq3r_activity_id'] ?? 0, FILTER_VALIDATE_INT) ?: 0;
$mode = strtolower(trim((string) ($_POST['mode'] ?? 'draft')));
if (!in_array($mode, ['draft', 'submit'], true)) {
    $mode = 'draft';
}

$tahapRaw = filter_var($_POST['tahap_sq3r'] ?? 1, FILTER_VALIDATE_INT) ?: 1;
$tahap = max(1, min(5, $tahapRaw));

if ($activityId <= 0) {
    if (wants_json()) {
        json_response([
            'ok'      => false,
            'message' => 'Identitas aktivitas SQ3R tidak valid.',
        ], 400);
    }
    set_flash('warning', 'Aktivitas Tidak Valid', 'Aktivitas SQ3R yang dipilih tidak valid.');
    redirect('aktivitas-sq3r.php');
}

$trimOrNull = static function (string $key, ?int $maxLen = null): ?string {
    $val = trim((string) ($_POST[$key] ?? ''));
    if ($val === '') {
        return null;
    }
    if ($maxLen !== null && mb_strlen($val) > $maxLen) {
        $val = mb_substr($val, 0, $maxLen);
    }
    return $val;
};

$jawabanSurvey    = $trimOrNull('jawaban_survey', 120);
$catatanSurvey    = $trimOrNull('catatan_survey', 2000);
$pertanyaan1      = $trimOrNull('pertanyaan_1', 255);
$pertanyaan2      = $trimOrNull('pertanyaan_2', 255);
$kataKunci        = $trimOrNull('kata_kunci', 255);
$readNote         = $trimOrNull('read_note', 4000) ?? $kataKunci;
$gagasanUtama     = $trimOrNull('gagasan_utama', 4000);
$informasiPenting = $trimOrNull('informasi_penting', 4000);
$penjelasanSiswa  = $trimOrNull('penjelasan_siswa', 4000);
$jawabanReview1   = $trimOrNull('jawaban_review_1', 120);
$kesimpulan       = $trimOrNull('kesimpulan', 4000);

try {
    $pdo = sibaca_db();

    $stmtAct = $pdo->prepare(
        "SELECT id, kode_aktivitas, material_id, judul_bacaan,
                opsi_survey_json, kunci_survey, opsi_review_json, kunci_review
         FROM sq3r_activities
         WHERE id = :aid AND status_publikasi = 'dipublikasikan'
         LIMIT 1"
    );
    $stmtAct->execute([':aid' => $activityId]);
    $activity = $stmtAct->fetch();

    if ($activity === false) {
        if (wants_json()) {
            json_response([
                'ok'      => false,
                'message' => 'Aktivitas SQ3R tidak ditemukan atau belum dipublikasikan.',
            ], 404);
        }
        set_flash('warning', 'Aktivitas Tidak Ditemukan', 'Aktivitas SQ3R yang kamu pilih tidak tersedia.');
        redirect('aktivitas-sq3r.php');
    }

    $surveyOpts = json_decode((string) ($activity['opsi_survey_json'] ?? ''), true);
    $reviewOpts = json_decode((string) ($activity['opsi_review_json'] ?? ''), true);

    if ($jawabanSurvey !== null && is_array($surveyOpts) && !empty($surveyOpts)) {
        if (!array_key_exists($jawabanSurvey, $surveyOpts)) {
            $jawabanSurvey = null;
        }
    }
    if ($jawabanReview1 !== null && is_array($reviewOpts) && !empty($reviewOpts)) {
        if (!array_key_exists($jawabanReview1, $reviewOpts)) {
            $jawabanReview1 = null;
        }
    }

    if ($mode === 'submit') {
        $validationError = null;
        $invalidStep = 1;

        if ($jawabanSurvey === null) {
            $validationError = 'Silakan pilih perkiraan topik bacaan pada tahap Survey terlebih dahulu.';
            $invalidStep = 1;
        } elseif ($pertanyaan1 === null) {
            $validationError = 'Silakan tuliskan minimal 1 pertanyaan pada tahap Question.';
            $invalidStep = 2;
        } elseif ($gagasanUtama === null) {
            $validationError = 'Silakan tuliskan gagasan utama bacaan pada tahap Recite.';
            $invalidStep = 4;
        } elseif ($jawabanReview1 === null) {
            $validationError = 'Silakan pilih jawaban evaluasi gagasan utama pada tahap Review.';
            $invalidStep = 5;
        } elseif ($kesimpulan === null) {
            $validationError = 'Silakan tuliskan kesimpulan teks pada tahap Review.';
            $invalidStep = 5;
        }

        if ($validationError !== null) {
            if (wants_json()) {
                json_response([
                    'ok'      => false,
                    'step'    => $invalidStep,
                    'message' => $validationError,
                ], 422);
            }
            set_flash('warning', 'Isian Belum Lengkap', $validationError);
            redirect('aktivitas-sq3r.php?id=' . $activityId);
        }
    }

    $xpAwardedNow = false;
    $submissionId = 0;

    $pdo->beginTransaction();
    try {
        $stmtUserLock = $pdo->prepare('SELECT id FROM users WHERE id = :uid LIMIT 1 FOR UPDATE');
        $stmtUserLock->execute([':uid' => $userId]);
        $stmtUserLock->fetchColumn();

        $stmtExisting = $pdo->prepare(
            'SELECT id, status
             FROM sq3r_submissions
             WHERE user_id = :uid AND sq3r_activity_id = :aid
             ORDER BY id DESC
             LIMIT 1
             FOR UPDATE'
        );
        $stmtExisting->execute([
            ':uid' => $userId,
            ':aid' => $activityId,
        ]);
        $existing = $stmtExisting->fetch();

        if ($existing !== false && $existing['status'] === 'selesai') {
            $pdo->rollBack();
            $lockedMsg = 'Aktivitas SQ3R ini sudah kamu kumpulkan sebelumnya dan tidak dapat diubah lagi.';
            if (wants_json()) {
                json_response([
                    'ok'      => false,
                    'locked'  => true,
                    'status'  => 'selesai',
                    'message' => $lockedMsg,
                ], 409);
            }
            set_flash('info', 'Sudah Dikumpulkan', $lockedMsg);
            redirect('aktivitas-sq3r.php?id=' . $activityId);
        }

        $targetStatus = ($mode === 'submit') ? 'selesai' : 'draft';
        $targetTahap = ($mode === 'submit') ? 5 : $tahap;
        $judulTeks = mb_substr((string) $activity['judul_bacaan'], 0, 180);

        if ($existing !== false) {
            $submissionId = (int) $existing['id'];
            $stmtUpdate = $pdo->prepare(
                "UPDATE sq3r_submissions
                 SET judul_teks = :judul,
                     tahap_terakhir = :tahap,
                     jawaban_survey = :j_survey,
                     catatan_survey = :c_survey,
                     pertanyaan_1 = :p1,
                     pertanyaan_2 = :p2,
                     kata_kunci = :kata_kunci,
                     read_note = :read_note,
                     gagasan_utama = :gagasan,
                     informasi_penting = :info_penting,
                     penjelasan_siswa = :penjelasan,
                     jawaban_review_1 = :j_review,
                     kesimpulan = :kesimpulan,
                     status = :status,
                     submitted_at = IF(:is_submit = 1, NOW(), submitted_at)
                 WHERE id = :id AND user_id = :uid"
            );
            $stmtUpdate->execute([
                ':judul'        => $judulTeks,
                ':tahap'        => $targetTahap,
                ':j_survey'     => $jawabanSurvey,
                ':c_survey'     => $catatanSurvey,
                ':p1'           => $pertanyaan1,
                ':p2'           => $pertanyaan2,
                ':kata_kunci'   => $kataKunci,
                ':read_note'    => $readNote,
                ':gagasan'      => $gagasanUtama,
                ':info_penting' => $informasiPenting,
                ':penjelasan'   => $penjelasanSiswa,
                ':j_review'     => $jawabanReview1,
                ':kesimpulan'   => $kesimpulan,
                ':status'       => $targetStatus,
                ':is_submit'    => $mode === 'submit' ? 1 : 0,
                ':id'           => $submissionId,
                ':uid'          => $userId,
            ]);
        } else {
            $stmtInsert = $pdo->prepare(
                "INSERT INTO sq3r_submissions
                    (sq3r_activity_id, user_id, judul_teks, tahap_terakhir,
                     jawaban_survey, catatan_survey, pertanyaan_1, pertanyaan_2,
                     kata_kunci, read_note, gagasan_utama, informasi_penting,
                     penjelasan_siswa, jawaban_review_1, kesimpulan, status, submitted_at)
                 VALUES
                    (:aid, :uid, :judul, :tahap,
                     :j_survey, :c_survey, :p1, :p2,
                     :kata_kunci, :read_note, :gagasan, :info_penting,
                     :penjelasan, :j_review, :kesimpulan, :status,
                     IF(:is_submit = 1, NOW(), NULL))"
            );
            $stmtInsert->execute([
                ':aid'          => $activityId,
                ':uid'          => $userId,
                ':judul'        => $judulTeks,
                ':tahap'        => $targetTahap,
                ':j_survey'     => $jawabanSurvey,
                ':c_survey'     => $catatanSurvey,
                ':p1'           => $pertanyaan1,
                ':p2'           => $pertanyaan2,
                ':kata_kunci'   => $kataKunci,
                ':read_note'    => $readNote,
                ':gagasan'      => $gagasanUtama,
                ':info_penting' => $informasiPenting,
                ':penjelasan'   => $penjelasanSiswa,
                ':j_review'     => $jawabanReview1,
                ':kesimpulan'   => $kesimpulan,
                ':status'       => $targetStatus,
                ':is_submit'    => $mode === 'submit' ? 1 : 0,
            ]);
            $submissionId = (int) $pdo->lastInsertId();
        }

        if ($mode === 'submit') {
            $xpAwardedNow = sibaca_award_xp(
                $pdo,
                $userId,
                'sq3r',
                $activityId,
                40,
                'Menuntaskan aktivitas SQ3R: ' . $judulTeks
            );
        }

        $pdo->commit();
        if ($mode === 'submit') {
            sibaca_sync_session_xp($pdo, $userId);
        }
    } catch (Throwable $inner) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $inner;
    }

    if ($mode === 'draft') {
        $msg = 'Draft aktivitas SQ3R tersimpan otomatis di server.';
        if (wants_json()) {
            json_response([
                'ok'               => true,
                'mode'             => 'draft',
                'status'           => 'draft',
                'submission_id'    => $submissionId,
                'sq3r_activity_id' => $activityId,
                'tahap_terakhir'   => $tahap,
                'saved_at_label'   => date('H:i:s'),
                'message'          => $msg,
            ], 200);
        }
        set_flash('info', 'Draft Tersimpan', $msg);
        redirect('aktivitas-sq3r.php?id=' . $activityId);
    }

    $reviewCorrect = (!empty($activity['kunci_review']) && $jawabanReview1 === $activity['kunci_review']);
    $surveyCorrect = (!empty($activity['kunci_survey']) && $jawabanSurvey === $activity['kunci_survey']);

    $finishMsg = $xpAwardedNow
        ? 'Hebat! Semua 5 tahap SQ3R berhasil dikumpulkan dan kamu mendapatkan +40 XP.'
        : 'Hebat! Semua 5 tahap SQ3R berhasil disimpan ke akun belajarmu.';

    if (wants_json()) {
        json_response([
            'ok'               => true,
            'mode'             => 'submit',
            'status'           => 'selesai',
            'submission_id'    => $submissionId,
            'sq3r_activity_id' => $activityId,
            'xp_awarded'       => $xpAwardedNow ? 40 : 0,
            'survey_correct'   => $surveyCorrect,
            'review_correct'   => $reviewCorrect,
            'redirect_url'     => base_url('e-lkpd.php'),
            'message'          => $finishMsg,
        ], 200);
    }

    set_flash('success', 'Aktivitas SQ3R Selesai!', $finishMsg);
    redirect('e-lkpd.php');
} catch (Throwable $e) {
    error_log('[SIBACA Action SQ3R Save] ' . $e->getMessage());
    if (wants_json()) {
        json_response([
            'ok'      => false,
            'message' => 'Gagal menyimpan catatan SQ3R ke basis data. Silakan coba kembali.',
        ], 500);
    }
    set_flash('danger', 'Gagal Menyimpan', 'Terjadi gangguan saat menyimpan aktivitas SQ3R.');
    redirect('aktivitas-sq3r.php?id=' . $activityId);
}
