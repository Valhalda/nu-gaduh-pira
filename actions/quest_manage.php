<?php
declare(strict_types=1);

/**
 * Controller Action: Pengelolaan Konfigurasi Misi Quest (POST - Khusus Guru & Admin)
 * - Dilarang keras diakses oleh akun siswa (require_role(['guru', 'admin']))
 * - Memvalidasi CSRF token dan input form
 * - Memperbarui quests, quest_clues, quest_tasks, quest_options, quest_hints, & badges secara transaksional
 * - Mencatat audit log ke content_audit_logs melalui sibaca_audit_log()
 */

require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_once dirname(__DIR__) . '/includes/quest_service.php';

$actor = require_role(['guru', 'admin']);
require_post_csrf();

$actorId = (int) $actor['id'];
$questId = filter_var($_POST['quest_id'] ?? ($_POST['level_id'] ?? 0), FILTER_VALIDATE_INT) ?: 0;

if ($questId <= 0) {
    json_response([
        'ok'         => false,
        'message'    => 'Identitas misi yang akan diperbarui tidak valid.',
        'csrf_token' => csrf_token(),
    ], 400);
}

$trimBounded = static function (string $key, int $maxLen): string {
    $val = trim((string) ($_POST[$key] ?? ''));
    if ($val !== '' && mb_strlen($val) > $maxLen) {
        $val = mb_substr($val, 0, $maxLen);
    }
    return $val;
};

$title              = $trimBounded('judul_quest', 140);
$location           = $trimBounded('lokasi_quest', 120);
$difficulty         = trim((string) ($_POST['tingkat_kesulitan'] ?? 'Mudah'));
$estimatedMinutes   = (int) ($_POST['estimasi_menit'] ?? 15);
$rewardXp           = (int) ($_POST['reward_xp'] ?? 100);
$learningObjective  = $trimBounded('tujuan_pembelajaran', 2000);
$equipment          = $trimBounded('peralatan_dibutuhkan', 255);
$safetyNotes        = $trimBounded('catatan_keselamatan', 2000);
$cluesRaw           = trim((string) ($_POST['teks_petunjuk'] ?? ''));
$tasksRaw           = trim((string) ($_POST['daftar_tugas'] ?? ''));
$questionPrompt     = $trimBounded('pertanyaan_quest', 2000);
$optA               = $trimBounded('opsi_a', 255);
$optB               = $trimBounded('opsi_b', 255);
$optC               = $trimBounded('opsi_c', 255);
$optD               = $trimBounded('opsi_d', 255);
$correctOption      = strtoupper(trim((string) ($_POST['kunci_jawaban_acuan'] ?? 'A')));
$comprehensionPrompt = $trimBounded('pertanyaan_pemahaman_esai', 2000);
$hint1              = $trimBounded('hint_1', 2000);
$hint2              = $trimBounded('hint_2', 2000);
$badgeName          = $trimBounded('nama_lencana', 140);
$statusPublikasi    = trim((string) ($_POST['status_publikasi'] ?? 'dipublikasikan'));

$allowedDifficulties = ['Mudah', 'Sedang', 'Menantang', 'Tinggi', 'Master'];
if (!in_array($difficulty, $allowedDifficulties, true)) {
    $difficulty = 'Mudah';
}
if (!in_array($correctOption, ['A', 'B', 'C', 'D'], true)) {
    $correctOption = 'A';
}
if (!in_array($statusPublikasi, ['dipublikasikan', 'draf'], true)) {
    $statusPublikasi = 'dipublikasikan';
}

$estimatedMinutes = max(5, min(120, $estimatedMinutes));
$rewardXp = max(50, min(1000, $rewardXp));

if (
    $title === '' || $location === '' || $learningObjective === '' ||
    $safetyNotes === '' || $cluesRaw === '' || $tasksRaw === '' ||
    $questionPrompt === '' || $optA === '' || $optB === '' ||
    $optC === '' || $optD === '' || $comprehensionPrompt === ''
) {
    json_response([
        'ok'         => false,
        'message'    => 'Seluruh kolom wajib konfigurasi misi harus diisi.',
        'csrf_token' => csrf_token(),
    ], 422);
}

// Parse clues per baris "[Label]: Teks"
$clueLines = preg_split('/\r\n|\r|\n/', $cluesRaw) ?: [];
$parsedClues = [];
$clueIdx = 1;
foreach ($clueLines as $line) {
    $clean = trim($line);
    if ($clean === '') {
        continue;
    }
    if (preg_match('/^\[([^\]]+)\]:\s*(.+)$/', $clean, $m) === 1) {
        $lbl = mb_substr(trim($m[1]), 0, 100);
        $txt = trim($m[2]);
    } else {
        $lbl = 'Petunjuk ' . $clueIdx;
        $txt = $clean;
    }
    if ($txt !== '') {
        $parsedClues[] = ['urutan' => $clueIdx, 'label' => $lbl, 'text' => $txt];
        $clueIdx++;
    }
}

// Parse tasks per baris
$taskLines = preg_split('/\r\n|\r|\n/', $tasksRaw) ?: [];
$parsedTasks = [];
$taskIdx = 1;
foreach ($taskLines as $line) {
    $clean = preg_replace('/^\d+[\.\)]\s*/', '', trim($line)) ?? '';
    $clean = trim($clean);
    if ($clean !== '') {
        $parsedTasks[] = ['urutan' => $taskIdx, 'text' => $clean];
        $taskIdx++;
    }
}

if (empty($parsedClues) || empty($parsedTasks)) {
    json_response([
        'ok'         => false,
        'message'    => 'Minimal harus terdapat 1 petunjuk dan 1 langkah tugas lapangan.',
        'csrf_token' => csrf_token(),
    ], 422);
}

try {
    $pdo = sibaca_db();

    $stmtExist = $pdo->prepare('SELECT id, level_number, badge_id, status_publikasi FROM quests WHERE id = :qid LIMIT 1');
    $stmtExist->execute([':qid' => $questId]);
    $questRow = $stmtExist->fetch();

    if ($questRow === false) {
        json_response([
            'ok'         => false,
            'message'    => 'Data misi tidak ditemukan.',
            'csrf_token' => csrf_token(),
        ], 404);
    }

    $pdo->beginTransaction();

    $stmtUpdQuest = $pdo->prepare(
        'UPDATE quests
         SET title = :title,
             location = :loc,
             learning_objective = :obj,
             difficulty = :diff,
             estimated_minutes = :mins,
             equipment = :equip,
             question_prompt = :qprompt,
             comprehension_prompt = :cprompt,
             reward_xp = :xp,
             safety_notes = :safety,
             status_publikasi = :pub,
             updated_by = :uby
         WHERE id = :qid'
    );
    $stmtUpdQuest->execute([
        ':title'   => $title,
        ':loc'     => $location,
        ':obj'     => $learningObjective,
        ':diff'    => $difficulty,
        ':mins'    => $estimatedMinutes,
        ':equip'   => $equipment !== '' ? $equipment : 'Buku catatan detektif',
        ':qprompt' => $questionPrompt,
        ':cprompt' => $comprehensionPrompt,
        ':xp'      => $rewardXp,
        ':safety'  => $safetyNotes,
        ':pub'     => $statusPublikasi,
        ':uby'     => $actorId,
        ':qid'     => $questId,
    ]);

    // Update badge name jika ada badge_id
    if ($questRow['badge_id'] !== null && $badgeName !== '') {
        $stmtUpdBadge = $pdo->prepare('UPDATE badges SET nama_lencana = :bname WHERE id = :bid');
        $stmtUpdBadge->execute([
            ':bname' => $badgeName,
            ':bid'   => (int) $questRow['badge_id'],
        ]);
    }

    // Replace clues
    $pdo->prepare('DELETE FROM quest_clues WHERE quest_id = :qid')->execute([':qid' => $questId]);
    $stmtInsClue = $pdo->prepare(
        'INSERT INTO quest_clues (quest_id, urutan, label, teks_petunjuk) VALUES (:qid, :urutan, :label, :teks)'
    );
    foreach ($parsedClues as $cl) {
        $stmtInsClue->execute([
            ':qid'    => $questId,
            ':urutan' => $cl['urutan'],
            ':label'  => $cl['label'],
            ':teks'   => $cl['text'],
        ]);
    }

    // Replace tasks
    $pdo->prepare('DELETE FROM quest_tasks WHERE quest_id = :qid')->execute([':qid' => $questId]);
    $stmtInsTask = $pdo->prepare(
        'INSERT INTO quest_tasks (quest_id, urutan, deskripsi_tugas) VALUES (:qid, :urutan, :desc)'
    );
    foreach ($parsedTasks as $tk) {
        $stmtInsTask->execute([
            ':qid'    => $questId,
            ':urutan' => $tk['urutan'],
            ':desc'   => $tk['text'],
        ]);
    }

    // Update options secara non-destruktif agar foreign key di quest_submissions tetap utuh
    $optionsData = [
        'A' => $optA,
        'B' => $optB,
        'C' => $optC,
        'D' => $optD,
    ];
    $stmtUpdOpt = $pdo->prepare(
        'INSERT INTO quest_options (quest_id, kode_opsi, teks_opsi, is_correct)
         VALUES (:qid, :kode, :teks, :correct)
         ON DUPLICATE KEY UPDATE
           teks_opsi = :teks_upd,
           is_correct = :correct_upd'
    );
    foreach ($optionsData as $kode => $teks) {
        $isRight = ($kode === $correctOption) ? 1 : 0;
        $stmtUpdOpt->execute([
            ':qid'         => $questId,
            ':kode'        => $kode,
            ':teks'        => $teks,
            ':correct'     => $isRight,
            ':teks_upd'    => $teks,
            ':correct_upd' => $isRight,
        ]);
    }

    // Replace hints
    $pdo->prepare('DELETE FROM quest_hints WHERE quest_id = :qid')->execute([':qid' => $questId]);
    $hintsList = array_values(array_filter([$hint1, $hint2], static fn(string $h): bool => $h !== ''));
    $stmtInsHint = $pdo->prepare(
        'INSERT INTO quest_hints (quest_id, urutan, teks_hint) VALUES (:qid, :urutan, :teks)'
    );
    foreach ($hintsList as $idx => $hText) {
        $stmtInsHint->execute([
            ':qid'    => $questId,
            ':urutan' => $idx + 1,
            ':teks'   => $hText,
        ]);
    }

    $actionType = ($questRow['status_publikasi'] !== $statusPublikasi && $statusPublikasi === 'dipublikasikan')
        ? 'publish'
        : 'update';
    sibaca_audit_log(
        $pdo,
        $actorId,
        'quests',
        $questId,
        $actionType,
        'Memperbarui misi Level ' . (int) $questRow['level_number'] . ': ' . $title
    );

    $pdo->commit();

    $payload = sibaca_get_game_payload($pdo, $actorId, true);

    json_response([
        'ok'           => true,
        'quest_id'     => $questId,
        'summary'      => $payload['summary'],
        'quests'       => $payload['quests'],
        'badges'       => $payload['badges'],
        'evidence_log' => $payload['evidence_log'],
        'csrf_token'   => csrf_token(),
        'message'      => "Konfigurasi Misi Level {$questRow['level_number']} ({$title}) berhasil disimpan ke database.",
    ], 200);
} catch (Throwable $e) {
    if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('[SIBACA Action Quest Manage] ' . $e->getMessage());
    json_response([
        'ok'         => false,
        'message'    => 'Gagal menyimpan konfigurasi misi ke basis data.',
        'csrf_token' => csrf_token(),
    ], 500);
}
