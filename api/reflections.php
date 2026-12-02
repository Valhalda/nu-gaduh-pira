<?php
declare(strict_types=1);

/**
 * Endpoint API Modul Refleksi Belajar SIBACA (GET)
 * - Wajib login & validasi role
 * - Mengembalikan daftar atau detail refleksi milik pengguna yang sedang login
 * - Siswa hanya boleh melihat refleksi miliknya sendiri; Guru/Admin melalui require_student_scope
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

    $constraintLabels = sibaca_reflection_constraint_labels();
    $feelingLabels = [
        'sangat_paham' => 'Sangat Paham',
        'cukup_paham'  => 'Cukup Paham',
        'kurang_paham' => 'Perlu Bimbingan',
    ];

    $formatRow = static function (array $r) use ($constraintLabels, $feelingLabels): array {
        $kat = (string) $r['kendala_kategori'];
        $tPem = (string) $r['tingkat_pemahaman'];
        $ts = strtotime((string) $r['created_at']);

        return [
            'id'                      => (int) $r['id'],
            'user_id'                 => (int) $r['user_id'],
            'class_id'                => $r['class_id'] !== null ? (int) $r['class_id'] : null,
            'nama_kelas'              => $r['nama_kelas'] ?? null,
            'topik_refleksi'          => (string) $r['topik_refleksi'],
            'emotikon_perasaan'       => (string) $r['emotikon_perasaan'],
            'tingkat_pemahaman'       => $tPem,
            'tingkat_pemahaman_label' => $feelingLabels[$tPem] ?? $tPem,
            'kendala_kategori'        => $kat,
            'kendala_label'           => $constraintLabels[$kat] ?? $kat,
            'hal_dipahami'            => (string) $r['hal_dipahami'],
            'kendala_detail'          => $r['kendala_detail'],
            'rencana_perbaikan'       => $r['rencana_perbaikan'],
            'created_at'              => (string) $r['created_at'],
            'updated_at'              => (string) $r['updated_at'],
            'date_formatted'          => $ts !== false ? date('d M Y, H:i', $ts) : (string) $r['created_at'],
        ];
    };

    $refId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: 0;
    if ($refId > 0) {
        $stmtOne = $pdo->prepare(
            'SELECT r.*, c.nama_kelas
             FROM reflections r
             LEFT JOIN classes c ON c.id = r.class_id
             WHERE r.id = :rid
             LIMIT 1'
        );
        $stmtOne->execute([':rid' => $refId]);
        $row = $stmtOne->fetch();

        if ($row === false) {
            json_response([
                'ok'      => false,
                'error'   => 'not_found',
                'message' => 'Data refleksi tidak ditemukan.',
            ], 404);
        }
        if ((int) $row['user_id'] !== $targetUserId) {
            json_response([
                'ok'      => false,
                'error'   => 'forbidden',
                'message' => 'Kamu tidak memiliki izin untuk melihat refleksi milik pengguna lain.',
            ], 403);
        }

        json_response([
            'ok'         => true,
            'csrf_token' => csrf_token(),
            'item'       => $formatRow($row),
        ], 200);
    }

    $stmtList = $pdo->prepare(
        'SELECT r.*, c.nama_kelas
         FROM reflections r
         LEFT JOIN classes c ON c.id = r.class_id
         WHERE r.user_id = :uid
         ORDER BY r.created_at DESC, r.id DESC
         LIMIT 50'
    );
    $stmtList->execute([':uid' => $targetUserId]);
    $rows = $stmtList->fetchAll();

    json_response([
        'ok'         => true,
        'csrf_token' => csrf_token(),
        'items'      => array_map($formatRow, $rows),
    ], 200);
} catch (Throwable $e) {
    error_log('[SIBACA API Reflections] ' . $e->getMessage());
    json_response([
        'ok'      => false,
        'error'   => 'server_error',
        'message' => 'Gagal memuat riwayat refleksi dari basis data.',
    ], 500);
}
