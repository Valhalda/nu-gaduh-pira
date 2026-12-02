<?php
declare(strict_types=1);

/**
 * Endpoint API Modul Aktivitas SQ3R SIBACA (GET)
 * - Wajib login (401 JSON jika belum masuk)
 * - Mengembalikan daftar aktivitas SQ3R aktif beserta status & draft milik siswa
 * - Tidak pernah mengirim kunci_survey / kunci_review sebelum aktivitas selesai
 */

require_once dirname(__DIR__) . '/includes/bootstrap.php';

$actor = require_role(['siswa', 'guru', 'admin']);

try {
    $pdo = sibaca_db();
    $targetUserId = (int) $actor['id'];

    if (isset($_GET['student_id']) && $_GET['student_id'] !== '') {
        $requestedId = filter_input(INPUT_GET, 'student_id', FILTER_VALIDATE_INT) ?: 0;
        if ($requestedId !== $targetUserId) {
            $scopedStudent = require_student_scope($pdo, (int) $requestedId);
            $targetUserId = (int) $scopedStudent['id'];
        }
    }

    $activityId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: 0;

    if ($activityId > 0) {
        $stmt = $pdo->prepare(
            "SELECT a.id, a.kode_aktivitas, a.material_id, a.judul_bacaan, a.teks_bacaan,
                    a.gambar_ilustrasi, a.opsi_survey_json, a.opsi_review_json,
                    m.judul_materi, m.kategori AS materi_kategori
             FROM sq3r_activities a
             LEFT JOIN materials m ON m.id = a.material_id
             WHERE a.id = :aid AND a.status_publikasi = 'dipublikasikan'
             LIMIT 1"
        );
        $stmt->execute([':aid' => $activityId]);
        $act = $stmt->fetch();

        if ($act === false) {
            json_response([
                'ok'      => false,
                'error'   => 'not_found',
                'message' => 'Aktivitas SQ3R tidak ditemukan.',
            ], 404);
        }

        $stmtSub = $pdo->prepare(
            'SELECT id, sq3r_activity_id, tahap_terakhir, jawaban_survey, catatan_survey,
                    pertanyaan_1, pertanyaan_2, kata_kunci, read_note,
                    gagasan_utama, informasi_penting, penjelasan_siswa,
                    jawaban_review_1, kesimpulan, status, submitted_at, updated_at
             FROM sq3r_submissions
             WHERE user_id = :uid AND sq3r_activity_id = :aid
             ORDER BY id DESC
             LIMIT 1'
        );
        $stmtSub->execute([
            ':uid' => $targetUserId,
            ':aid' => $activityId,
        ]);
        $submission = $stmtSub->fetch() ?: null;

        json_response([
            'ok'         => true,
            'csrf_token' => csrf_token(),
            'activity'   => [
                'id'               => (int) $act['id'],
                'kode_aktivitas'   => (string) $act['kode_aktivitas'],
                'material_id'      => $act['material_id'] !== null ? (int) $act['material_id'] : null,
                'judul_materi'     => $act['judul_materi'],
                'materi_kategori'  => $act['materi_kategori'],
                'judul_bacaan'     => (string) $act['judul_bacaan'],
                'teks_bacaan'      => (string) $act['teks_bacaan'],
                'gambar_ilustrasi' => $act['gambar_ilustrasi'] ?: 'assets/images/water-conservation.jpg',
                'opsi_survey'      => json_decode((string) ($act['opsi_survey_json'] ?? '{}'), true) ?: [],
                'opsi_review'      => json_decode((string) ($act['opsi_review_json'] ?? '{}'), true) ?: [],
            ],
            'submission' => $submission,
        ], 200);
    }

    $stmtList = $pdo->prepare(
        "SELECT a.id, a.kode_aktivitas, a.material_id, a.judul_bacaan,
                LEFT(a.teks_bacaan, 180) AS ringkasan_teks,
                a.gambar_ilustrasi,
                m.judul_materi,
                ss.id AS submission_id,
                COALESCE(ss.status, 'belum_mulai') AS student_status,
                COALESCE(ss.tahap_terakhir, 1) AS tahap_terakhir,
                ss.submitted_at,
                ss.updated_at
         FROM sq3r_activities a
         LEFT JOIN materials m ON m.id = a.material_id
         LEFT JOIN sq3r_submissions ss
           ON ss.id = (
               SELECT s2.id
               FROM sq3r_submissions s2
               WHERE s2.sq3r_activity_id = a.id AND s2.user_id = :uid
               ORDER BY s2.id DESC
               LIMIT 1
           )
         WHERE a.status_publikasi = 'dipublikasikan'
         ORDER BY a.id ASC"
    );
    $stmtList->execute([':uid' => $targetUserId]);
    $rows = $stmtList->fetchAll();

    $items = [];
    foreach ($rows as $r) {
        $items[] = [
            'id'               => (int) $r['id'],
            'kode_aktivitas'   => (string) $r['kode_aktivitas'],
            'material_id'      => $r['material_id'] !== null ? (int) $r['material_id'] : null,
            'judul_materi'     => $r['judul_materi'],
            'judul_bacaan'     => (string) $r['judul_bacaan'],
            'ringkasan_teks'   => (string) $r['ringkasan_teks'],
            'gambar_ilustrasi' => $r['gambar_ilustrasi'] ?: 'assets/images/water-conservation.jpg',
            'student_status'   => (string) $r['student_status'],
            'tahap_terakhir'   => (int) $r['tahap_terakhir'],
            'submitted_at'     => $r['submitted_at'],
            'updated_at'       => $r['updated_at'],
            'activity_url'     => 'aktivitas-sq3r.php?id=' . (int) $r['id'],
        ];
    }

    json_response([
        'ok'         => true,
        'csrf_token' => csrf_token(),
        'items'      => $items,
    ], 200);
} catch (Throwable $e) {
    error_log('[SIBACA API SQ3R Activity] ' . $e->getMessage());
    json_response([
        'ok'      => false,
        'error'   => 'server_error',
        'message' => 'Gagal memuat daftar aktivitas SQ3R dari basis data.',
    ], 500);
}
