<?php
declare(strict_types=1);

/**
 * Endpoint API Modul 1: Statistik & Progres Dashboard Siswa
 * - Wajib login (401 JSON jika belum masuk)
 * - Tidak pernah mempercayai user_id dari browser tanpa otorisasi session
 * - Guru/admin hanya boleh melihat siswa sesuai lingkup kelasnya (require_student_scope)
 */

require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_once dirname(__DIR__) . '/includes/student_dashboard_service.php';

$actor = require_login();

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

    $stats = get_student_dashboard_stats($pdo, $targetUserId);

    json_response([
        'ok'         => true,
        'csrf_token' => csrf_token(),
        'data'       => $stats,
    ], 200);
} catch (Throwable $e) {
    error_log('[SIBACA API Student Dashboard] ' . $e->getMessage());
    json_response([
        'ok'      => false,
        'error'   => 'server_error',
        'message' => 'Gagal memuat statistik dashboard dari basis data.',
    ], 500);
}
