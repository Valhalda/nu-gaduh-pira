<?php
declare(strict_types=1);

/**
 * Controller Action: Memulai Misi Investigasi Quest (POST)
 * - Wajib login, validasi role, dan CSRF token
 * - Memastikan misi dipublikasikan dan tidak dalam status terkunci (prasyarat level sebelumnya terpenuhi)
 * - Mengubah status progres di student_quest_progress dari 'available' menjadi 'in_progress'
 */

require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_once dirname(__DIR__) . '/includes/quest_service.php';

$actor = require_role(['siswa', 'guru', 'admin']);
require_post_csrf();

$userId = (int) $actor['id'];
$questId = filter_var($_POST['quest_id'] ?? 0, FILTER_VALIDATE_INT) ?: 0;

if ($questId <= 0) {
    json_response([
        'ok'         => false,
        'message'    => 'Identitas misi yang dipilih tidak valid.',
        'csrf_token' => csrf_token(),
    ], 400);
}

try {
    $pdo = sibaca_db();
    $isTeacherOrAdmin = in_array($actor['role'], ['guru', 'admin'], true);

    // Sinkronkan progres berurutan terlebih dahulu
    $synced = sibaca_sync_quest_progression($pdo, $userId, $isTeacherOrAdmin);
    $quests = $synced['quests'] ?? [];
    $progMap = $synced['progress'] ?? [];

    $targetQuest = null;
    foreach ($quests as $q) {
        if ((int) $q['id'] === $questId) {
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

    $currentProgress = $progMap[$questId] ?? null;
    $currentStatus = $currentProgress !== null ? (string) $currentProgress['status'] : 'locked';

    if ($currentStatus === 'locked' && !$isTeacherOrAdmin) {
        $prevLevel = max(1, (int) $targetQuest['level_number'] - 1);
        json_response([
            'ok'         => false,
            'message'    => "Level {$targetQuest['level_number']} masih terkunci. Selesaikan Level {$prevLevel} terlebih dahulu!",
            'csrf_token' => csrf_token(),
        ], 403);
    }

    $pdo->beginTransaction();

    $stmtUserLock = $pdo->prepare('SELECT id FROM users WHERE id = :uid LIMIT 1 FOR UPDATE');
    $stmtUserLock->execute([':uid' => $userId]);
    $stmtUserLock->fetchColumn();

    $stmtLock = $pdo->prepare(
        'SELECT id, status, revealed_clues_count, started_at
         FROM student_quest_progress
         WHERE user_id = :uid AND quest_id = :qid
         LIMIT 1
         FOR UPDATE'
    );
    $stmtLock->execute([
        ':uid' => $userId,
        ':qid' => $questId,
    ]);
    $row = $stmtLock->fetch();

    $newStatus = $currentStatus;
    if ($row === false) {
        $newStatus = 'in_progress';
        $stmtIns = $pdo->prepare(
            "INSERT INTO student_quest_progress (user_id, quest_id, status, revealed_clues_count, attempts_count, xp_awarded, started_at)
             VALUES (:uid, :qid, 'in_progress', 1, 0, 0, NOW())"
        );
        $stmtIns->execute([
            ':uid' => $userId,
            ':qid' => $questId,
        ]);
    } elseif ($row['status'] === 'available' || ($row['status'] === 'locked' && $isTeacherOrAdmin)) {
        $newStatus = 'in_progress';
        $stmtUpd = $pdo->prepare(
            "UPDATE student_quest_progress
             SET status = 'in_progress',
                 revealed_clues_count = GREATEST(revealed_clues_count, 1),
                 started_at = COALESCE(started_at, NOW())
             WHERE id = :pid"
        );
        $stmtUpd->execute([':pid' => (int) $row['id']]);
    } else {
        $newStatus = (string) $row['status'];
    }

    $pdo->commit();

    $payload = sibaca_get_game_payload($pdo, $userId, $isTeacherOrAdmin);
    $updatedQuest = null;
    foreach ($payload['quests'] as $qi) {
        if ((int) $qi['id'] === $questId) {
            $updatedQuest = $qi;
            break;
        }
    }

    json_response([
        'ok'         => true,
        'quest_id'   => $questId,
        'status'     => $newStatus,
        'quest'      => $updatedQuest,
        'summary'    => $payload['summary'],
        'csrf_token' => csrf_token(),
        'message'    => "Misi Level {$targetQuest['level_number']} dimulai! Periksa petunjuk di Mode Investigasi.",
    ], 200);
} catch (Throwable $e) {
    if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('[SIBACA Action Quest Start] ' . $e->getMessage());
    json_response([
        'ok'         => false,
        'message'    => 'Gagal memulai misi petualangan.',
        'csrf_token' => csrf_token(),
    ], 500);
}
