<?php
declare(strict_types=1);

/**
 * Endpoint API Modul E-LKPD SIBACA (GET)
 * - Wajib login & validasi role
 * - Mengembalikan daftar atau detail LKPD dipublikasikan beserta status/draft milik user terautentikasi
 * - Siswa tidak dapat mengakses submission milik siswa lain (require_student_scope)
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

    $lkpdId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: 0;
    $kodeRaw = trim((string) ($_GET['kode'] ?? ''));
    if ($lkpdId <= 0 && isset($_GET['id']) && !is_numeric($_GET['id'])) {
        $kodeRaw = trim((string) $_GET['id']);
    }

    if ($lkpdId > 0 || $kodeRaw !== '') {
        $whereSql = $lkpdId > 0 ? 'l.id = :param' : 'l.kode_lkpd = :param';
        $paramVal = $lkpdId > 0 ? $lkpdId : $kodeRaw;

        $stmt = $pdo->prepare(
            "SELECT l.id, l.kode_lkpd, l.material_id, l.judul_lkpd, l.topik,
                    l.tipe_pengerjaan, l.estimasi_menit, l.tujuan_pembelajaran,
                    l.instruksi, l.judul_bacaan, l.teks_referensi, l.tips_siswa,
                    l.label_q1, l.label_q2, l.label_q3, l.skor_maks,
                    m.judul_materi
             FROM lkpd l
             LEFT JOIN materials m ON m.id = l.material_id
             WHERE {$whereSql} AND l.status_publikasi = 'dipublikasikan'
             LIMIT 1"
        );
        $stmt->execute([':param' => $paramVal]);
        $lkpd = $stmt->fetch();

        if ($lkpd === false) {
            json_response([
                'ok'      => false,
                'error'   => 'not_found',
                'message' => 'E-LKPD tidak ditemukan.',
            ], 404);
        }

        $stmtSub = $pdo->prepare(
            'SELECT id, lkpd_id, class_id, nama_pengirim, anggota_kelompok,
                    gagasan_utama, informasi_penting, jawaban_lkpd, catatan_lkpd,
                    status_pengerjaan, skor, umpan_balik_guru, submitted_at, graded_at
             FROM lkpd_submissions
             WHERE user_id = :uid AND lkpd_id = :lid
             ORDER BY id DESC
             LIMIT 1'
        );
        $stmtSub->execute([
            ':uid' => $targetUserId,
            ':lid' => (int) $lkpd['id'],
        ]);
        $submission = $stmtSub->fetch() ?: null;

        json_response([
            'ok'         => true,
            'csrf_token' => csrf_token(),
            'lkpd'       => [
                'id'                  => (int) $lkpd['id'],
                'kode_lkpd'           => (string) $lkpd['kode_lkpd'],
                'material_id'         => $lkpd['material_id'] !== null ? (int) $lkpd['material_id'] : null,
                'judul_materi'        => $lkpd['judul_materi'],
                'judul_lkpd'          => (string) $lkpd['judul_lkpd'],
                'topik'               => (string) $lkpd['topik'],
                'tipe_pengerjaan'     => (string) $lkpd['tipe_pengerjaan'],
                'estimasi_menit'      => (int) $lkpd['estimasi_menit'],
                'tujuan_pembelajaran' => (string) $lkpd['tujuan_pembelajaran'],
                'instruksi'           => (string) $lkpd['instruksi'],
                'judul_bacaan'        => (string) $lkpd['judul_bacaan'],
                'teks_referensi'      => (string) $lkpd['teks_referensi'],
                'tips_siswa'          => $lkpd['tips_siswa'],
                'label_q1'            => (string) $lkpd['label_q1'],
                'label_q2'            => (string) $lkpd['label_q2'],
                'label_q3'            => (string) $lkpd['label_q3'],
                'skor_maks'           => (int) $lkpd['skor_maks'],
            ],
            'submission' => $submission,
        ], 200);
    }

    $stmtList = $pdo->prepare(
        "SELECT l.id, l.kode_lkpd, l.material_id, l.judul_lkpd, l.topik,
                l.tipe_pengerjaan, l.estimasi_menit, l.tujuan_pembelajaran, l.skor_maks,
                m.judul_materi,
                ls.id AS submission_id,
                ls.status_pengerjaan,
                ls.skor,
                ls.submitted_at,
                ls.graded_at
         FROM lkpd l
         LEFT JOIN materials m ON m.id = l.material_id
         LEFT JOIN lkpd_submissions ls
           ON ls.id = (
               SELECT s2.id
               FROM lkpd_submissions s2
               WHERE s2.lkpd_id = l.id AND s2.user_id = :uid
               ORDER BY s2.id DESC
               LIMIT 1
           )
         WHERE l.status_publikasi = 'dipublikasikan'
         ORDER BY l.id ASC"
    );
    $stmtList->execute([':uid' => $targetUserId]);
    $rows = $stmtList->fetchAll();

    $items = [];
    $submittedCount = 0;
    $gradedCount = 0;

    foreach ($rows as $r) {
        $subStatus = $r['submission_id'] !== null ? (string) $r['status_pengerjaan'] : 'tersedia';
        if (in_array($subStatus, ['terkumpul', 'dinilai'], true)) {
            $submittedCount++;
        }
        if ($subStatus === 'dinilai') {
            $gradedCount++;
        }

        $items[] = [
            'id'                  => (int) $r['id'],
            'kode_lkpd'           => (string) $r['kode_lkpd'],
            'material_id'         => $r['material_id'] !== null ? (int) $r['material_id'] : null,
            'judul_materi'        => $r['judul_materi'],
            'judul_lkpd'          => (string) $r['judul_lkpd'],
            'topik'               => (string) $r['topik'],
            'tipe_pengerjaan'     => (string) $r['tipe_pengerjaan'],
            'estimasi_menit'      => (int) $r['estimasi_menit'],
            'tujuan_pembelajaran' => (string) $r['tujuan_pembelajaran'],
            'skor_maks'           => (int) $r['skor_maks'],
            'has_draft'           => ($r['submission_id'] !== null && $subStatus === 'belum_dikerjakan'),
            'status_pengerjaan'   => $subStatus,
            'skor'                => $r['skor'] !== null ? (int) $r['skor'] : null,
            'submitted_at'        => $r['submitted_at'],
            'detail_url'          => 'detail-lkpd.php?id=' . (int) $r['id'],
        ];
    }

    $totalCount = count($items);
    $progressPct = $totalCount > 0 ? (int) min(100, round(($submittedCount / $totalCount) * 100)) : 0;

    json_response([
        'ok'         => true,
        'csrf_token' => csrf_token(),
        'summary'    => [
            'total_count'     => $totalCount,
            'submitted_count' => $submittedCount,
            'graded_count'    => $gradedCount,
            'progress_pct'    => $progressPct,
        ],
        'items' => $items,
    ], 200);
} catch (Throwable $e) {
    error_log('[SIBACA API LKPD] ' . $e->getMessage());
    json_response([
        'ok'      => false,
        'error'   => 'server_error',
        'message' => 'Gagal memuat data E-LKPD dari basis data.',
    ], 500);
}
