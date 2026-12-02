<?php
declare(strict_types=1);

/**
 * Endpoint API Modul Materi SIBACA (GET)
 * - Wajib login (401 JSON jika belum masuk)
 * - Tidak pernah mengirim cek_kunci_opsi ke client
 * - Mengembalikan daftar materi aktif & progres belajar siswa terautentikasi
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

    $materialId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: 0;

    if ($materialId > 0) {
        $stmt = $pdo->prepare(
            "SELECT m.id, m.kode_materi, m.urutan_topik, m.judul_materi, m.kategori,
                    m.deskripsi_singkat, m.isi_materi, m.estimasi_menit, m.badge_color,
                    m.cek_pertanyaan, m.cek_opsi_a, m.cek_opsi_b, m.cek_opsi_c,
                    COALESCE(mp.status, 'belum_mulai') AS progress_status,
                    COALESCE(mp.persen_baca, 0) AS persen_baca,
                    mp.mini_quiz_answer,
                    COALESCE(mp.mini_quiz_passed, 0) AS mini_quiz_passed,
                    mp.last_accessed_at,
                    mp.completed_at
             FROM materials m
             LEFT JOIN material_progress mp
               ON mp.material_id = m.id AND mp.user_id = :uid
             WHERE m.id = :mid AND m.status_publikasi = 'dipublikasikan'
             LIMIT 1"
        );
        $stmt->execute([
            ':uid' => $targetUserId,
            ':mid' => $materialId,
        ]);
        $row = $stmt->fetch();

        if ($row === false) {
            json_response([
                'ok'      => false,
                'error'   => 'not_found',
                'message' => 'Materi tidak ditemukan.',
            ], 404);
        }

        json_response([
            'ok'   => true,
            'data' => [
                'id'               => (int) $row['id'],
                'kode_materi'      => (string) $row['kode_materi'],
                'urutan_topik'     => (int) $row['urutan_topik'],
                'judul_materi'     => (string) $row['judul_materi'],
                'kategori'         => (string) $row['kategori'],
                'deskripsi_singkat'=> (string) $row['deskripsi_singkat'],
                'isi_materi'       => (string) $row['isi_materi'],
                'estimasi_menit'   => (int) $row['estimasi_menit'],
                'badge_color'      => (string) $row['badge_color'],
                'has_mini_quiz'    => !empty($row['cek_pertanyaan']),
                'cek_pertanyaan'   => $row['cek_pertanyaan'],
                'cek_opsi_a'       => $row['cek_opsi_a'],
                'cek_opsi_b'       => $row['cek_opsi_b'],
                'cek_opsi_c'       => $row['cek_opsi_c'],
                'progress_status'  => (string) $row['progress_status'],
                'persen_baca'      => (int) $row['persen_baca'],
                'mini_quiz_answer' => $row['mini_quiz_answer'],
                'mini_quiz_passed' => (int) $row['mini_quiz_passed'] === 1,
                'completed_at'     => $row['completed_at'],
            ],
        ], 200);
    }

    $stmtList = $pdo->prepare(
        "SELECT m.id, m.kode_materi, m.urutan_topik, m.judul_materi, m.kategori,
                m.deskripsi_singkat, m.estimasi_menit, m.badge_color,
                COALESCE(mp.status, 'belum_mulai') AS progress_status,
                COALESCE(mp.persen_baca, 0) AS persen_baca,
                COALESCE(mp.mini_quiz_passed, 0) AS mini_quiz_passed,
                mp.completed_at
         FROM materials m
         LEFT JOIN material_progress mp
           ON mp.material_id = m.id AND mp.user_id = :uid
         WHERE m.status_publikasi = 'dipublikasikan'
         ORDER BY m.urutan_topik ASC, m.id ASC"
    );
    $stmtList->execute([':uid' => $targetUserId]);
    $rows = $stmtList->fetchAll();

    $items = [];
    $completedCount = 0;
    foreach ($rows as $r) {
        if ($r['progress_status'] === 'selesai') {
            $completedCount++;
        }
        $items[] = [
            'id'               => (int) $r['id'],
            'kode_materi'      => (string) $r['kode_materi'],
            'urutan_topik'     => (int) $r['urutan_topik'],
            'judul_materi'     => (string) $r['judul_materi'],
            'kategori'         => (string) $r['kategori'],
            'deskripsi_singkat'=> (string) $r['deskripsi_singkat'],
            'estimasi_menit'   => (int) $r['estimasi_menit'],
            'badge_color'      => (string) $r['badge_color'],
            'progress_status'  => (string) $r['progress_status'],
            'persen_baca'      => (int) $r['persen_baca'],
            'mini_quiz_passed' => (int) $r['mini_quiz_passed'] === 1,
            'completed_at'     => $r['completed_at'],
            'detail_url'       => 'detail-materi.php?id=' . (int) $r['id'],
        ];
    }

    $totalCount = count($items);
    $progressPct = $totalCount > 0 ? (int) min(100, round(($completedCount / $totalCount) * 100)) : 0;

    json_response([
        'ok'         => true,
        'csrf_token' => csrf_token(),
        'summary'    => [
            'total_count'     => $totalCount,
            'completed_count' => $completedCount,
            'progress_pct'    => $progressPct,
        ],
        'items' => $items,
    ], 200);
} catch (Throwable $e) {
    error_log('[SIBACA API Materials] ' . $e->getMessage());
    json_response([
        'ok'      => false,
        'error'   => 'server_error',
        'message' => 'Gagal memuat data materi dari basis data.',
    ], 500);
}
