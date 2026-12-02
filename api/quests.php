<?php
declare(strict_types=1);

/**
 * Endpoint API Modul Game Real-Life Adventure SIBACA (GET)
 * - Wajib login & validasi role
 * - Mengembalikan daftar/detail misi, clue yang telah dibuka, tugas, opsi jawaban (TANPA is_correct),
 *   progres siswa, lencana, dan jurnal bukti milik pengguna yang terautentikasi
 * - Parameter include_teacher=1 hanya diizinkan untuk role 'guru' atau 'admin'
 */

require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_once dirname(__DIR__) . '/includes/quest_service.php';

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

    $wantsTeacher = isset($_GET['include_teacher']) && (string) $_GET['include_teacher'] === '1';
    if ($wantsTeacher) {
        if (!in_array($actor['role'], ['guru', 'admin'], true) || $targetUserId !== (int) $actor['id']) {
            json_response([
                'ok'      => false,
                'error'   => 'forbidden',
                'message' => 'Hanya guru atau administrator yang berwenang mengakses konfigurasi misi.',
            ], 403);
        }
    }

    $includeTeacherFields = $wantsTeacher && in_array($actor['role'], ['guru', 'admin'], true);
    $payload = sibaca_get_game_payload($pdo, $targetUserId, $includeTeacherFields);

    $questIdParam = filter_input(INPUT_GET, 'quest_id', FILTER_VALIDATE_INT) ?: 0;
    if ($questIdParam > 0) {
        $found = null;
        foreach ($payload['quests'] as $q) {
            if ((int) $q['id'] === $questIdParam) {
                $found = $q;
                break;
            }
        }
        if ($found === null) {
            json_response([
                'ok'      => false,
                'error'   => 'not_found',
                'message' => 'Misi petualangan tidak ditemukan atau belum dipublikasikan.',
            ], 404);
        }

        json_response([
            'ok'         => true,
            'csrf_token' => csrf_token(),
            'summary'    => $payload['summary'],
            'quest'      => $found,
        ], 200);
    }

    json_response([
        'ok'           => true,
        'csrf_token'   => csrf_token(),
        'summary'      => $payload['summary'],
        'quests'       => $payload['quests'],
        'badges'       => $payload['badges'],
        'evidence_log' => $payload['evidence_log'],
    ], 200);
} catch (Throwable $e) {
    error_log('[SIBACA API Quests] ' . $e->getMessage());
    json_response([
        'ok'      => false,
        'error'   => 'server_error',
        'message' => 'Gagal memuat data petualangan misi dari basis data.',
    ], 500);
}
