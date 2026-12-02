<?php
declare(strict_types=1);

/**
 * Controller Action: Penilaian Guru/Admin pada E-LKPD & Jawaban Uraian Evaluasi Sumatif (POST)
 * - Wajib login role 'guru' atau 'admin'
 * - Wajib validasi CSRF token
 * - Memvalidasi kepemilikan siswa dalam kelas binaan guru via require_student_scope()
 * - Menghitung ulang skor_akhir, kategori_nilai, predikat, & status_tuntas di server
 * - Mencatat jejak penilaian ke content_audit_logs
 */

require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_once dirname(__DIR__) . '/includes/evaluation_service.php';

$actor = require_role(['guru', 'admin']);
require_post_csrf();

$gradeType = trim((string) ($_POST['grade_type'] ?? ''));
$returnStudentId = filter_var($_POST['student_id'] ?? 0, FILTER_VALIDATE_INT) ?: 0;

$failAction = static function (int $statusCode, string $title, string $message, int $studentId = 0): never {
    if (wants_json()) {
        json_response([
            'ok'         => false,
            'message'    => $message,
            'csrf_token' => csrf_token(),
        ], $statusCode);
    }
    set_flash($statusCode >= 500 ? 'danger' : 'warning', $title, $message);
    $dest = $studentId > 0 ? 'guru/siswa_detail.php?id=' . $studentId : 'guru/index.php';
    redirect($dest);
};

if (!in_array($gradeType, ['evaluation_session', 'lkpd_submission'], true)) {
    $failAction(400, 'Permintaan Tidak Valid', 'Jenis penilaian tidak dikenali.', $returnStudentId);
}

$umpanBalik = trim((string) ($_POST['umpan_balik_guru'] ?? ''));
if (mb_strlen($umpanBalik) > 2000) {
    $umpanBalik = mb_substr($umpanBalik, 0, 2000);
}

try {
    $pdo = sibaca_db();

    if ($gradeType === 'evaluation_session') {
        $sessionId = filter_var($_POST['session_id'] ?? 0, FILTER_VALIDATE_INT) ?: 0;
        $rawSkorUraian = trim((string) ($_POST['skor_uraian'] ?? ''));

        if ($sessionId <= 0 || $rawSkorUraian === '' || !is_numeric($rawSkorUraian)) {
            $failAction(422, 'Nilai Tidak Valid', 'Masukkan nilai uraian berupa angka antara 0 sampai 100.', $returnStudentId);
        }

        $skorUraian = round((float) $rawSkorUraian, 2);
        if ($skorUraian < 0.0 || $skorUraian > 100.0) {
            $failAction(422, 'Rentang Nilai Salah', 'Nilai uraian harus berada pada rentang 0 hingga 100.', $returnStudentId);
        }

        $stmtSes = $pdo->prepare(
            "SELECT es.*, e.kkm, e.judul_evaluasi
             FROM evaluation_sessions es
             INNER JOIN evaluations e ON e.id = es.evaluation_id
             WHERE es.id = :sid
             LIMIT 1"
        );
        $stmtSes->execute([':sid' => $sessionId]);
        $sesRow = $stmtSes->fetch();

        if ($sesRow === false) {
            $failAction(404, 'Sesi Tidak Ditemukan', 'Sesi evaluasi yang akan dinilai tidak ditemukan.', $returnStudentId);
        }

        $ownerUserId = (int) $sesRow['user_id'];
        // Verifikasi ketat: guru hanya bisa menilai siswa di kelas tanggung jawabnya
        $student = require_student_scope($pdo, $ownerUserId);

        if (!in_array((string) $sesRow['status_sesi'], ['selesai', 'waktu_habis'], true)) {
            $failAction(409, 'Evaluasi Masih Berlangsung', 'Penilaian uraian hanya dapat diberikan setelah siswa menyelesaikan evaluasi.', (int) $student['id']);
        }

        $pdo->beginTransaction();
        try {
            $stmtLockSes = $pdo->prepare(
                "SELECT es.*, e.kkm, e.judul_evaluasi
                 FROM evaluation_sessions es
                 INNER JOIN evaluations e ON e.id = es.evaluation_id
                 WHERE es.id = :sid
                 LIMIT 1
                 FOR UPDATE"
            );
            $stmtLockSes->execute([':sid' => $sessionId]);
            $sesRow = $stmtLockSes->fetch();

            if ($sesRow === false || (int) $sesRow['user_id'] !== $ownerUserId) {
                $pdo->rollBack();
                $failAction(404, 'Sesi Tidak Ditemukan', 'Sesi evaluasi yang akan dinilai tidak ditemukan.', (int) $student['id']);
            }
            if (!in_array((string) $sesRow['status_sesi'], ['selesai', 'waktu_habis'], true)) {
                $pdo->rollBack();
                $failAction(409, 'Evaluasi Masih Berlangsung', 'Penilaian uraian hanya dapat diberikan setelah siswa menyelesaikan evaluasi.', (int) $student['id']);
            }

            $stmtQWeights = $pdo->prepare(
                'SELECT id, tipe_soal, bobot_skor
                 FROM evaluation_questions
                 WHERE evaluation_id = :eid'
            );
            $stmtQWeights->execute([':eid' => (int) $sesRow['evaluation_id']]);

            $pgWeight = 0.0;
            $uraianWeight = 0.0;
            $uraianQuestions = [];
            foreach ($stmtQWeights->fetchAll() as $qw) {
                $bobot = max(0.0, (float) $qw['bobot_skor']);
                if ($qw['tipe_soal'] === 'pilihan_ganda') {
                    $pgWeight += $bobot;
                } else {
                    $uraianWeight += $bobot;
                    $uraianQuestions[] = $qw;
                }
            }

            // Perbarui poin jawaban uraian pada evaluation_answers jika soal uraian ada
            $stmtUpdAns = $pdo->prepare(
                'UPDATE evaluation_answers
                 SET is_correct = :isc,
                     poin_diperoleh = :poin
                 WHERE session_id = :sid AND question_id = :qid'
            );
            foreach ($uraianQuestions as $uq) {
                $qBobot = max(0.0, (float) $uq['bobot_skor']);
                $earnedPoin = round(($skorUraian / 100.0) * $qBobot, 2);
                $stmtUpdAns->execute([
                    ':isc'  => $skorUraian >= 60.0 ? 1 : 0,
                    ':poin' => number_format($earnedPoin, 2, '.', ''),
                    ':sid'  => $sessionId,
                    ':qid'  => (int) $uq['id'],
                ]);
            }

            $skorPg = (float) $sesRow['skor_pg'];
            $totalWeight = $pgWeight + $uraianWeight;
            if ($totalWeight > 0.0 && $uraianWeight > 0.0) {
                $skorAkhir = round((($skorPg / 100.0 * $pgWeight) + ($skorUraian / 100.0 * $uraianWeight)) / $totalWeight * 100.0, 2);
            } else {
                $skorAkhir = $skorPg;
            }
            $skorAkhir = min(100.00, max(0.00, $skorAkhir));

            $gradeMeta = sibaca_evaluate_grade_meta($skorAkhir, (int) $sesRow['kkm']);

            $stmtUpdSes = $pdo->prepare(
                'UPDATE evaluation_sessions
                 SET skor_uraian = :su,
                     skor_akhir = :sa,
                     kategori_nilai = :kat,
                     predikat = :pred,
                     status_tuntas = :tuntas,
                     umpan_balik_guru = :fb
                 WHERE id = :sid'
            );
            $stmtUpdSes->execute([
                ':su'     => number_format($skorUraian, 2, '.', ''),
                ':sa'     => number_format($skorAkhir, 2, '.', ''),
                ':kat'    => $gradeMeta['kategori'],
                ':pred'   => $gradeMeta['predikat'],
                ':tuntas' => $gradeMeta['status_tuntas'],
                ':fb'     => $umpanBalik !== '' ? $umpanBalik : null,
                ':sid'    => $sessionId,
            ]);

            sibaca_audit_log(
                $pdo,
                (int) $actor['id'],
                'evaluations',
                (int) $sesRow['evaluation_id'],
                'grade',
                'Menilai uraian evaluasi ' . (string) $sesRow['judul_evaluasi'] . ' untuk ' . (string) $student['nama_lengkap'] . ' (Nilai Uraian: ' . (int) round($skorUraian) . ', Akhir: ' . (int) round($skorAkhir) . ')'
            );

            $pdo->commit();
        } catch (Throwable $inner) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $inner;
        }

        $msg = 'Nilai uraian (' . (int) round($skorUraian) . '/100) berhasil disimpan. Nilai akhir diperbarui menjadi ' . (int) round($skorAkhir) . '/100.';
        if (wants_json()) {
            json_response([
                'ok'         => true,
                'skor_akhir' => $skorAkhir,
                'predikat'   => $gradeMeta['predikat'],
                'csrf_token' => csrf_token(),
                'message'    => $msg,
            ], 200);
        }
        set_flash('success', 'Penilaian Evaluasi Disimpan', $msg);
        redirect('guru/siswa_detail.php?id=' . (int) $student['id'] . '#section-evaluasi');
    }

    // grade_type === 'lkpd_submission'
    $submissionId = filter_var($_POST['submission_id'] ?? 0, FILTER_VALIDATE_INT) ?: 0;
    $rawSkor = trim((string) ($_POST['skor'] ?? ''));

    if ($submissionId <= 0 || $rawSkor === '' || !is_numeric($rawSkor)) {
        $failAction(422, 'Nilai LKPD Tidak Valid', 'Masukkan skor E-LKPD berupa angka bulat yang valid.', $returnStudentId);
    }

    $stmtSub = $pdo->prepare(
        "SELECT ls.*, l.judul_lkpd, l.skor_maks
         FROM lkpd_submissions ls
         INNER JOIN lkpd l ON l.id = ls.lkpd_id
         WHERE ls.id = :sub_id
         LIMIT 1"
    );
    $stmtSub->execute([':sub_id' => $submissionId]);
    $subRow = $stmtSub->fetch();

    if ($subRow === false) {
        $failAction(404, 'Pengumpulan Tidak Ditemukan', 'Pengumpulan E-LKPD yang akan dinilai tidak ditemukan.', $returnStudentId);
    }

    $ownerUserId = (int) $subRow['user_id'];
    $student = require_student_scope($pdo, $ownerUserId);

    $maxScore = max(1, min(100, (int) $subRow['skor_maks']));
    $skorInt = (int) round((float) $rawSkor);
    if ($skorInt < 0 || $skorInt > $maxScore) {
        $failAction(422, 'Rentang Nilai Salah', 'Skor E-LKPD harus berada di antara 0 sampai ' . $maxScore . '.', (int) $student['id']);
    }

    if (!in_array((string) $subRow['status_pengerjaan'], ['terkumpul', 'dinilai'], true)) {
        $failAction(409, 'Belum Dikumpulkan', 'Siswa belum mengumpulkan E-LKPD ini secara final.', (int) $student['id']);
    }

    $pdo->beginTransaction();
    try {
        $stmtLockSub = $pdo->prepare(
            "SELECT ls.*, l.judul_lkpd, l.skor_maks
             FROM lkpd_submissions ls
             INNER JOIN lkpd l ON l.id = ls.lkpd_id
             WHERE ls.id = :sub_id
             LIMIT 1
             FOR UPDATE"
        );
        $stmtLockSub->execute([':sub_id' => $submissionId]);
        $subRow = $stmtLockSub->fetch();

        if ($subRow === false || (int) $subRow['user_id'] !== $ownerUserId) {
            $pdo->rollBack();
            $failAction(404, 'Pengumpulan Tidak Ditemukan', 'Pengumpulan E-LKPD yang akan dinilai tidak ditemukan.', (int) $student['id']);
        }
        $maxScore = max(1, min(100, (int) $subRow['skor_maks']));
        if ($skorInt < 0 || $skorInt > $maxScore) {
            $pdo->rollBack();
            $failAction(422, 'Rentang Nilai Salah', 'Skor E-LKPD harus berada di antara 0 sampai ' . $maxScore . '.', (int) $student['id']);
        }
        if (!in_array((string) $subRow['status_pengerjaan'], ['terkumpul', 'dinilai'], true)) {
            $pdo->rollBack();
            $failAction(409, 'Belum Dikumpulkan', 'Siswa belum mengumpulkan E-LKPD ini secara final.', (int) $student['id']);
        }

        $stmtUpd = $pdo->prepare(
            "UPDATE lkpd_submissions
             SET skor = :skor,
                 umpan_balik_guru = :fb,
                 status_pengerjaan = 'dinilai',
                 graded_by = :grader,
                 graded_at = NOW()
             WHERE id = :sub_id"
        );
        $stmtUpd->execute([
            ':skor'   => $skorInt,
            ':fb'     => $umpanBalik !== '' ? $umpanBalik : null,
            ':grader' => (int) $actor['id'],
            ':sub_id' => $submissionId,
        ]);

        sibaca_audit_log(
            $pdo,
            (int) $actor['id'],
            'lkpd',
            (int) $subRow['lkpd_id'],
            'grade',
            'Menilai ' . (string) $subRow['judul_lkpd'] . ' milik ' . (string) $student['nama_lengkap'] . ' (Skor: ' . $skorInt . ')'
        );

        $pdo->commit();
    } catch (Throwable $inner) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $inner;
    }

    $msg = 'Nilai E-LKPD (' . $skorInt . '/' . $maxScore . ') untuk ' . (string) $student['nama_lengkap'] . ' berhasil disimpan.';
    if (wants_json()) {
        json_response([
            'ok'         => true,
            'skor'       => $skorInt,
            'csrf_token' => csrf_token(),
            'message'    => $msg,
        ], 200);
    }

    set_flash('success', 'Penilaian LKPD Disimpan', $msg);
    redirect('guru/siswa_detail.php?id=' . (int) $student['id'] . '#section-lkpd');
} catch (Throwable $e) {
    error_log('[SIBACA Teacher Grade Save] ' . $e->getMessage());
    $failAction(500, 'Gagal Menyimpan Penilaian', 'Terjadi gangguan pada basis data saat menyimpan nilai.', $returnStudentId);
}
