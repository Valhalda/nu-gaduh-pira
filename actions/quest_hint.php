<?php
declare(strict_types=1);

/**
 * Controller Action: Pembukaan Petunjuk Bertahap, Simpan Checklist Lapangan, & Hint Misi (POST)
 * - Wajib login, validasi role, dan CSRF token
 * - Memastikan misi tidak terkunci dan clue dibuka secara bertahap di server
 * - Menyimpan status checklist langkah penyelidikan ke student_quest_progress.checklist_state_json
 * - Tidak pernah membocorkan kunci jawaban
 */

require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_once dirname(__DIR__) . '/includes/quest_service.php';

$actor = require_role(['siswa', 'guru', 'admin']);
require_post_csrf();

$userId = (int) $actor['id'];
$questId = filter_var($_POST['quest_id'] ?? 0, FILTER_VALIDATE_INT) ?: 0;
$action = trim((string) ($_POST['action'] ?? ''));

if ($questId <= 0 || !in_array($action, ['reveal_clue', 'reveal_all_clues', 'save_checklist', 'get_hint'], true)) {
    json_response([
        'ok'         => false,
        'message'    => 'Permintaan pembaruan progres investigasi tidak valid.',
        'csrf_token' => csrf_token(),
    ], 400);
}

try {
    $pdo = sibaca_db();
    $isTeacherOrAdmin = in_array($actor['role'], ['guru', 'admin'], true);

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
        json_response([
            'ok'         => false,
            'message'    => 'Misi masih terkunci. Selesaikan level sebelumnya terlebih dahulu.',
            'csrf_token' => csrf_token(),
        ], 403);
    }

    if ($action === 'reveal_clue' || $action === 'reveal_all_clues') {
        $stmtClues = $pdo->prepare(
            'SELECT id, urutan, label, teks_petunjuk
             FROM quest_clues
             WHERE quest_id = :qid
             ORDER BY urutan ASC'
        );
        $stmtClues->execute([':qid' => $questId]);
        $allClues = $stmtClues->fetchAll();
        $totalClues = count($allClues);

        $pdo->beginTransaction();

        $stmtUserLock = $pdo->prepare('SELECT id FROM users WHERE id = :uid LIMIT 1 FOR UPDATE');
        $stmtUserLock->execute([':uid' => $userId]);
        $stmtUserLock->fetchColumn();

        $stmtLock = $pdo->prepare(
            'SELECT id, status, revealed_clues_count
             FROM student_quest_progress
             WHERE user_id = :uid AND quest_id = :qid
             LIMIT 1
             FOR UPDATE'
        );
        $stmtLock->execute([':uid' => $userId, ':qid' => $questId]);
        $row = $stmtLock->fetch();

        $currCount = $row !== false ? max(1, (int) $row['revealed_clues_count']) : 1;
        $newCount = ($action === 'reveal_all_clues')
            ? max(1, $totalClues)
            : min(max(1, $totalClues), $currCount + 1);

        if ($row === false) {
            $stmtIns = $pdo->prepare(
                "INSERT INTO student_quest_progress (user_id, quest_id, status, revealed_clues_count, attempts_count, xp_awarded, started_at)
                 VALUES (:uid, :qid, 'in_progress', :rc, 0, 0, NOW())"
            );
            $stmtIns->execute([
                ':uid' => $userId,
                ':qid' => $questId,
                ':rc'  => $newCount,
            ]);
        } else {
            $stmtUpd = $pdo->prepare(
                "UPDATE student_quest_progress
                 SET revealed_clues_count = :rc,
                     status = IF(status = 'available', 'in_progress', status),
                     started_at = COALESCE(started_at, NOW())
                 WHERE id = :pid"
            );
            $stmtUpd->execute([
                ':rc'  => $newCount,
                ':pid' => (int) $row['id'],
            ]);
        }

        $pdo->commit();

        $visibleClues = [];
        foreach ($allClues as $idx => $cl) {
            if ($isTeacherOrAdmin || $idx < $newCount) {
                $visibleClues[] = [
                    'id'     => (int) $cl['id'],
                    'urutan' => (int) $cl['urutan'],
                    'label'  => (string) $cl['label'],
                    'text'   => (string) $cl['teks_petunjuk'],
                ];
            }
        }

        json_response([
            'ok'                   => true,
            'quest_id'             => $questId,
            'revealed_clues_count' => $newCount,
            'total_clues'          => $totalClues,
            'clues'                => $visibleClues,
            'csrf_token'           => csrf_token(),
        ], 200);
    }

    if ($action === 'save_checklist') {
        $stmtTasks = $pdo->prepare(
            'SELECT id, urutan FROM quest_tasks WHERE quest_id = :qid ORDER BY urutan ASC'
        );
        $stmtTasks->execute([':qid' => $questId]);
        $validOrders = [];
        foreach ($stmtTasks->fetchAll() as $tRow) {
            $validOrders[] = (int) $tRow['urutan'];
        }

        $rawCompleted = $_POST['completed_tasks'] ?? '[]';
        if (is_string($rawCompleted)) {
            $decoded = json_decode($rawCompleted, true);
        } elseif (is_array($rawCompleted)) {
            $decoded = $rawCompleted;
        } else {
            $decoded = [];
        }

        if (!is_array($decoded)) {
            $decoded = [];
        }

        $cleanOrders = [];
        foreach ($decoded as $val) {
            $num = (int) $val;
            if (in_array($num, $validOrders, true) && !in_array($num, $cleanOrders, true)) {
                $cleanOrders[] = $num;
            }
        }
        sort($cleanOrders);
        $jsonChecklist = json_encode($cleanOrders);

        $pdo->beginTransaction();

        $stmtUserLock = $pdo->prepare('SELECT id FROM users WHERE id = :uid LIMIT 1 FOR UPDATE');
        $stmtUserLock->execute([':uid' => $userId]);
        $stmtUserLock->fetchColumn();

        $stmtLock = $pdo->prepare(
            'SELECT id FROM student_quest_progress WHERE user_id = :uid AND quest_id = :qid LIMIT 1 FOR UPDATE'
        );
        $stmtLock->execute([':uid' => $userId, ':qid' => $questId]);
        $row = $stmtLock->fetch();

        if ($row === false) {
            $stmtIns = $pdo->prepare(
                "INSERT INTO student_quest_progress (user_id, quest_id, status, revealed_clues_count, checklist_state_json, attempts_count, xp_awarded, started_at)
                 VALUES (:uid, :qid, 'in_progress', 1, :chk, 0, 0, NOW())"
            );
            $stmtIns->execute([
                ':uid' => $userId,
                ':qid' => $questId,
                ':chk' => $jsonChecklist,
            ]);
        } else {
            $stmtUpd = $pdo->prepare(
                "UPDATE student_quest_progress
                 SET checklist_state_json = :chk,
                     status = IF(status = 'available', 'in_progress', status),
                     started_at = COALESCE(started_at, NOW())
                 WHERE id = :pid"
            );
            $stmtUpd->execute([
                ':chk' => $jsonChecklist,
                ':pid' => (int) $row['id'],
            ]);
        }

        $pdo->commit();

        json_response([
            'ok'              => true,
            'quest_id'        => $questId,
            'checklist_state' => $cleanOrders,
            'csrf_token'      => csrf_token(),
        ], 200);
    }

    // action === 'get_hint'
    $attemptsCount = $currentProgress !== null ? (int) $currentProgress['attempts_count'] : 0;
    if ($attemptsCount < 1 && !$isTeacherOrAdmin) {
        json_response([
            'ok'         => false,
            'message'    => 'Petunjuk tambahan tersedia setelah kamu mengirimkan percobaan jawaban pertama.',
            'csrf_token' => csrf_token(),
        ], 403);
    }

    $stmtHints = $pdo->prepare(
        'SELECT urutan, teks_hint FROM quest_hints WHERE quest_id = :qid ORDER BY urutan ASC'
    );
    $stmtHints->execute([':qid' => $questId]);
    $hintRows = $stmtHints->fetchAll();

    $hintText = 'Baca kembali teks petunjuk pelan-pelan ya.';
    if (!empty($hintRows)) {
        $idx = max(0, min($attemptsCount - 1, count($hintRows) - 1));
        $hintText = (string) $hintRows[$idx]['teks_hint'];
    }

    json_response([
        'ok'             => true,
        'quest_id'       => $questId,
        'attempt_number' => $attemptsCount,
        'hint'           => $hintText,
        'csrf_token'     => csrf_token(),
    ], 200);
} catch (Throwable $e) {
    if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('[SIBACA Action Quest Hint] ' . $e->getMessage());
    json_response([
        'ok'         => false,
        'message'    => 'Gagal memproses petunjuk atau progres tugas.',
        'csrf_token' => csrf_token(),
    ], 500);
}
