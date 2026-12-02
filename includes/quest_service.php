<?php
declare(strict_types=1);

/**
 * Layanan Modul Game Real-Life Adventure SIBACA (10 Level Quest Sekolah)
 * - Mengelola pembacaan data quest, clue bertahap, tugas, opsi jawaban, progres siswa,
 *   lencana, jurnal bukti, dan sinkronisasi status progresi berurutan.
 * - Tidak pernah mengirimkan kunci jawaban (is_correct) atau hint rahasia ke akun siswa.
 */

require_once __DIR__ . '/student_dashboard_service.php';

/**
 * Pastikan baris progres siswa untuk quest yang dipublikasikan tersedia dan konsisten
 * secara berurutan (Level 1 / quest pertama terbuka bila belum ada progres).
 */
function sibaca_sync_quest_progression(PDO $pdo, int $userId, bool $includeDrafts = false): array
{
    $pubSql = $includeDrafts ? '1 = 1' : "q.status_publikasi = 'dipublikasikan'";

    $stmtQuests = $pdo->query(
        "SELECT q.*, b.kode_badge, b.nama_lencana, b.kategori AS badge_kategori,
                b.deskripsi AS badge_deskripsi, b.icon_class, b.warna_hex, b.xp_bonus
         FROM quests q
         LEFT JOIN badges b ON b.id = q.badge_id
         WHERE {$pubSql}
         ORDER BY q.level_number ASC, q.id ASC"
    );
    $quests = $stmtQuests->fetchAll();

    if (empty($quests)) {
        return [];
    }

    $stmtProg = $pdo->prepare(
        'SELECT * FROM student_quest_progress WHERE user_id = :uid'
    );
    $stmtProg->execute([':uid' => $userId]);
    $progByQuestId = [];
    foreach ($stmtProg->fetchAll() as $pRow) {
        $progByQuestId[(int) $pRow['quest_id']] = $pRow;
    }

    // Hitung status efektif per quest berurutan dan sinkronkan bila ada quest baru / belum diinisialisasi
    $prevCompleted = true;
    $stmtUpsert = $pdo->prepare(
        'INSERT IGNORE INTO student_quest_progress (user_id, quest_id, status, revealed_clues_count, attempts_count, xp_awarded)
         VALUES (:uid, :qid, :st, 1, 0, 0)'
    );

    foreach ($quests as $idx => $q) {
        $qid = (int) $q['id'];
        $existing = $progByQuestId[$qid] ?? null;

        if ($existing === null) {
            $initStatus = ($idx === 0 || $prevCompleted) ? 'available' : 'locked';
            $stmtUpsert->execute([
                ':uid' => $userId,
                ':qid' => $qid,
                ':st'  => $initStatus,
            ]);
            $insertedId = (int) $pdo->lastInsertId();
            $progByQuestId[$qid] = [
                'id'                   => $insertedId,
                'user_id'              => $userId,
                'quest_id'             => $qid,
                'status'               => $initStatus,
                'revealed_clues_count' => 1,
                'checklist_state_json' => null,
                'attempts_count'       => 0,
                'xp_awarded'           => 0,
                'started_at'           => null,
                'completed_at'         => null,
            ];
        } elseif ($existing['status'] === 'locked' && $prevCompleted) {
            $stmtUnlock = $pdo->prepare(
                "UPDATE student_quest_progress SET status = 'available' WHERE user_id = :uid AND quest_id = :qid AND status = 'locked'"
            );
            $stmtUnlock->execute([
                ':uid' => $userId,
                ':qid' => $qid,
            ]);
            $progByQuestId[$qid]['status'] = 'available';
        }

        $effectiveStatus = (string) ($progByQuestId[$qid]['status'] ?? 'locked');
        $prevCompleted = ($effectiveStatus === 'completed');
    }

    return [
        'quests'   => $quests,
        'progress' => $progByQuestId,
    ];
}

/**
 * Bangun payload lengkap aplikasi Game untuk user tertentu.
 * $includeTeacherFields HANYA boleh true jika aktor terverifikasi role 'guru' atau 'admin'.
 */
function sibaca_get_game_payload(PDO $pdo, int $userId, bool $includeTeacherFields = false): array
{
    $synced = sibaca_sync_quest_progression($pdo, $userId, $includeTeacherFields);
    $quests = $synced['quests'] ?? [];
    $progByQuestId = $synced['progress'] ?? [];

    $stmtUser = $pdo->prepare('SELECT id, xp_total FROM users WHERE id = :uid LIMIT 1');
    $stmtUser->execute([':uid' => $userId]);
    $userXpTotal = (int) ($stmtUser->fetchColumn() ?: 0);

    $questIds = array_map(static fn(array $q): int => (int) $q['id'], $quests);

    $cluesByQuest = [];
    $tasksByQuest = [];
    $optionsByQuest = [];
    $hintsByQuest = [];

    if (!empty($questIds)) {
        $placeholders = implode(',', array_fill(0, count($questIds), '?'));

        $stmtClues = $pdo->prepare(
            "SELECT id, quest_id, urutan, label, teks_petunjuk
             FROM quest_clues
             WHERE quest_id IN ({$placeholders})
             ORDER BY quest_id ASC, urutan ASC"
        );
        $stmtClues->execute($questIds);
        foreach ($stmtClues->fetchAll() as $cl) {
            $cluesByQuest[(int) $cl['quest_id']][] = $cl;
        }

        $stmtTasks = $pdo->prepare(
            "SELECT id, quest_id, urutan, deskripsi_tugas
             FROM quest_tasks
             WHERE quest_id IN ({$placeholders})
             ORDER BY quest_id ASC, urutan ASC"
        );
        $stmtTasks->execute($questIds);
        foreach ($stmtTasks->fetchAll() as $tk) {
            $tasksByQuest[(int) $tk['quest_id']][] = $tk;
        }

        $optCols = $includeTeacherFields
            ? 'id, quest_id, kode_opsi, teks_opsi, is_correct'
            : 'id, quest_id, kode_opsi, teks_opsi';
        $stmtOpts = $pdo->prepare(
            "SELECT {$optCols}
             FROM quest_options
             WHERE quest_id IN ({$placeholders})
             ORDER BY quest_id ASC, FIELD(kode_opsi, 'A', 'B', 'C', 'D')"
        );
        $stmtOpts->execute($questIds);
        foreach ($stmtOpts->fetchAll() as $op) {
            $optionsByQuest[(int) $op['quest_id']][] = $op;
        }

        if ($includeTeacherFields) {
            $stmtHints = $pdo->prepare(
                "SELECT id, quest_id, urutan, teks_hint
                 FROM quest_hints
                 WHERE quest_id IN ({$placeholders})
                 ORDER BY quest_id ASC, urutan ASC"
            );
            $stmtHints->execute($questIds);
            foreach ($stmtHints->fetchAll() as $ht) {
                $hintsByQuest[(int) $ht['quest_id']][] = $ht;
            }
        }
    }

    // Ambil submission terakhir tiap quest untuk prefill revisi / tinjau laporan
    $latestSubByQuest = [];
    $stmtLatestSubs = $pdo->prepare(
        "SELECT qs.id, qs.quest_id, qs.attempt_number, qs.hasil_pengamatan,
                qs.selected_option_id, qs.jawaban_quest, qs.jawaban_pemahaman,
                qs.kesimpulan_siswa, qs.catatan_siswa, qs.is_correct,
                qs.status_transisi, qs.submitted_at,
                qo.teks_opsi AS selected_option_text
         FROM quest_submissions qs
         LEFT JOIN quest_options qo ON qo.id = qs.selected_option_id
         WHERE qs.user_id = :uid
         ORDER BY qs.id DESC"
    );
    $stmtLatestSubs->execute([':uid' => $userId]);
    $allUserSubs = $stmtLatestSubs->fetchAll();

    foreach ($allUserSubs as $sub) {
        $sqid = (int) $sub['quest_id'];
        if (!isset($latestSubByQuest[$sqid])) {
            $latestSubByQuest[$sqid] = $sub;
        }
    }

    // Ambil lencana milik user
    $stmtUserBadges = $pdo->prepare(
        'SELECT badge_id, quest_id, earned_at FROM user_badges WHERE user_id = :uid'
    );
    $stmtUserBadges->execute([':uid' => $userId]);
    $earnedBadgesById = [];
    foreach ($stmtUserBadges->fetchAll() as $ub) {
        $earnedBadgesById[(int) $ub['badge_id']] = $ub;
    }

    // Ambil semua lencana dari database untuk Galeri Lencana
    $stmtAllBadges = $pdo->query(
        'SELECT id, kode_badge, nama_lencana, kategori, deskripsi, icon_class, warna_hex, xp_bonus
         FROM badges
         ORDER BY id ASC'
    );
    $allBadgeRows = $stmtAllBadges->fetchAll();

    $questItems = [];
    $completedCount = 0;

    foreach ($quests as $q) {
        $qid = (int) $q['id'];
        $prog = $progByQuestId[$qid] ?? null;
        $status = $prog !== null ? (string) $prog['status'] : 'locked';
        if ($status === 'completed') {
            $completedCount++;
        }

        $allClues = $cluesByQuest[$qid] ?? [];
        $totalClues = count($allClues);
        $revealedCount = $prog !== null ? max(1, (int) $prog['revealed_clues_count']) : 1;
        if ($totalClues > 0) {
            $revealedCount = min($revealedCount, $totalClues);
        } else {
            $revealedCount = 0;
        }

        // Untuk siswa: hanya kirim clue yang sudah dibuka oleh server (atau semua clue untuk guru)
        $visibleClues = [];
        foreach ($allClues as $idx => $cl) {
            if ($includeTeacherFields || $idx < $revealedCount) {
                $visibleClues[] = [
                    'id'     => (int) $cl['id'],
                    'urutan' => (int) $cl['urutan'],
                    'label'  => (string) $cl['label'],
                    'text'   => (string) $cl['teks_petunjuk'],
                ];
            }
        }

        $checklistState = [];
        if ($prog !== null && !empty($prog['checklist_state_json'])) {
            $decoded = json_decode((string) $prog['checklist_state_json'], true);
            if (is_array($decoded)) {
                $checklistState = array_values(array_unique(array_map('intval', $decoded)));
            }
        }

        $tasks = [];
        foreach ($tasksByQuest[$qid] ?? [] as $tk) {
            $taskOrder = (int) $tk['urutan'];
            $tasks[] = [
                'id'        => (int) $tk['id'],
                'urutan'    => $taskOrder,
                'text'      => (string) $tk['deskripsi_tugas'],
                'completed' => in_array($taskOrder, $checklistState, true) || in_array((int) $tk['id'], $checklistState, true),
            ];
        }

        $options = [];
        $teacherCorrectOption = null;
        foreach ($optionsByQuest[$qid] ?? [] as $op) {
            $optItem = [
                'id'    => (int) $op['id'],
                'value' => (string) $op['kode_opsi'],
                'text'  => (string) $op['teks_opsi'],
            ];
            if ($includeTeacherFields && isset($op['is_correct']) && (int) $op['is_correct'] === 1) {
                $teacherCorrectOption = (string) $op['kode_opsi'];
            }
            $options[] = $optItem;
        }

        $equipmentArr = array_values(array_filter(array_map('trim', explode(',', (string) $q['equipment']))));

        $latestSub = $latestSubByQuest[$qid] ?? null;
        $submissionPreview = null;
        if ($latestSub !== null) {
            $submissionPreview = [
                'id'                 => (int) $latestSub['id'],
                'attempt_number'     => (int) $latestSub['attempt_number'],
                'observation'        => (string) $latestSub['hasil_pengamatan'],
                'selected_option_id' => $latestSub['selected_option_id'] !== null ? (int) $latestSub['selected_option_id'] : null,
                'answer'             => (string) $latestSub['jawaban_quest'],
                'answer_text'        => (string) ($latestSub['selected_option_text'] ?? ''),
                'comprehension'      => (string) $latestSub['jawaban_pemahaman'],
                'conclusion'         => (string) $latestSub['kesimpulan_siswa'],
                'notes'              => (string) ($latestSub['catatan_siswa'] ?? ''),
                'is_correct'         => (int) $latestSub['is_correct'] === 1,
                'status_transisi'    => (string) $latestSub['status_transisi'],
                'submitted_at'       => (string) $latestSub['submitted_at'],
            ];
        }

        $badgeObj = null;
        if ($q['badge_id'] !== null) {
            $bid = (int) $q['badge_id'];
            $badgeObj = [
                'id'          => $bid,
                'kode_badge'  => (string) ($q['kode_badge'] ?? ('badge_' . $bid)),
                'name'        => (string) ($q['nama_lencana'] ?? 'Lencana Detektif'),
                'kategori'    => (string) ($q['badge_kategori'] ?? ''),
                'description' => (string) ($q['badge_deskripsi'] ?? ''),
                'icon'        => (string) ($q['icon_class'] ?? 'bi-award-fill'),
                'color'       => (string) ($q['warna_hex'] ?? '#0284c7'),
                'xp_bonus'    => (int) ($q['xp_bonus'] ?? 0),
                'unlocked'    => isset($earnedBadgesById[$bid]),
            ];
        }

        $item = [
            'id'                   => $qid,
            'levelNumber'          => (int) $q['level_number'],
            'questCode'            => (string) $q['quest_code'],
            'title'                => (string) $q['title'],
            'location'             => (string) $q['location'],
            'description'          => (string) $q['description'],
            'learningObjective'    => (string) $q['learning_objective'],
            'difficulty'           => (string) $q['difficulty'],
            'estimatedMinutes'     => (int) $q['estimated_minutes'],
            'equipment'            => $equipmentArr,
            'rewardXP'             => (int) $q['reward_xp'],
            'safetyNotes'          => (string) $q['safety_notes'],
            'passCriteria'         => ($status === 'completed' || $includeTeacherFields) ? (string) $q['pass_criteria'] : '',
            'statusPublikasi'      => (string) $q['status_publikasi'],
            'mapCoordinates'       => [
                'x' => (float) $q['map_x'],
                'y' => (float) $q['map_y'],
            ],
            'clues'                => $visibleClues,
            'totalClues'           => $totalClues,
            'revealedCluesCount'   => $revealedCount,
            'tasks'                => $tasks,
            'questions'            => [
                'prompt'              => (string) $q['question_prompt'],
                'options'             => $options,
                'comprehensionPrompt' => (string) $q['comprehension_prompt'],
            ],
            'badge'                => $badgeObj,
            'progress'             => [
                'status'               => $status,
                'attempts'             => $prog !== null ? (int) $prog['attempts_count'] : 0,
                'revealed_clues_count' => $revealedCount,
                'checklist_state'      => $checklistState,
                'xp_awarded'           => $prog !== null ? (int) $prog['xp_awarded'] : 0,
                'started_at'           => $prog['started_at'] ?? null,
                'completed_at'         => $prog['completed_at'] ?? null,
                'submission'           => $submissionPreview,
            ],
        ];

        // Jika status saat ini masih salah (submitted) setelah attempt gagal, sertakan hint terakhir yang sah
        if ($status === 'submitted' && $latestSub !== null && (int) $latestSub['is_correct'] === 0) {
            $attNum = max(1, (int) ($prog['attempts_count'] ?? 1));
            $stmtHint = $pdo->prepare(
                'SELECT teks_hint FROM quest_hints WHERE quest_id = :qid ORDER BY urutan ASC'
            );
            $stmtHint->execute([':qid' => $qid]);
            $hRows = $stmtHint->fetchAll(PDO::FETCH_COLUMN);
            if (!empty($hRows)) {
                $hIdx = min($attNum - 1, count($hRows) - 1);
                $item['lastHint'] = (string) $hRows[$hIdx];
            }
        }

        if ($includeTeacherFields) {
            $item['teacher'] = [
                'correctOption' => $teacherCorrectOption ?: 'A',
                'hints'         => array_map(static fn(array $h): string => (string) $h['teks_hint'], $hintsByQuest[$qid] ?? []),
                'passCriteria'  => (string) $q['pass_criteria'],
            ];
        }

        $questItems[] = $item;
    }

    // Susun Galeri Lencana
    $badgesGallery = [];
    $unlockedBadgeCount = 0;
    $questByBadgeId = [];
    foreach ($quests as $q) {
        if ($q['badge_id'] !== null) {
            $questByBadgeId[(int) $q['badge_id']] = $q;
        }
    }

    foreach ($allBadgeRows as $b) {
        $bid = (int) $b['id'];
        $isUnlocked = isset($earnedBadgesById[$bid]);
        if ($isUnlocked) {
            $unlockedBadgeCount++;
        }
        $linkedQuest = $questByBadgeId[$bid] ?? null;
        $badgesGallery[] = [
            'id'          => $bid,
            'kode_badge'  => (string) $b['kode_badge'],
            'name'        => (string) $b['nama_lencana'],
            'kategori'    => (string) $b['kategori'],
            'description' => (string) $b['deskripsi'],
            'icon'        => (string) $b['icon_class'],
            'color'       => (string) $b['warna_hex'],
            'xp_bonus'    => (int) $b['xp_bonus'],
            'reward_xp'   => $linkedQuest !== null ? (int) $linkedQuest['reward_xp'] : (int) $b['xp_bonus'],
            'levelNumber' => $linkedQuest !== null ? (int) $linkedQuest['level_number'] : $bid,
            'unlocked'    => $isUnlocked,
            'earned_at'   => $isUnlocked ? (string) $earnedBadgesById[$bid]['earned_at'] : null,
        ];
    }

    // Susun Jurnal Bukti Penyelidikan (riwayat pengumpulan misi nyata dari quest_submissions)
    $evidenceLog = [];
    $questMapById = [];
    foreach ($questItems as $qi) {
        $questMapById[$qi['id']] = $qi;
    }

    foreach ($allUserSubs as $sub) {
        $qid = (int) $sub['quest_id'];
        $qInfo = $questMapById[$qid] ?? null;
        if ($qInfo === null) {
            continue;
        }
        $ts = strtotime((string) $sub['submitted_at']);
        $evidenceLog[] = [
            'id'              => (int) $sub['id'],
            'questId'         => $qid,
            'levelNumber'     => (int) $qInfo['levelNumber'],
            'title'           => (string) $qInfo['title'],
            'location'        => (string) $qInfo['location'],
            'attemptNumber'   => (int) $sub['attempt_number'],
            'observation'     => (string) $sub['hasil_pengamatan'],
            'answer'          => (string) $sub['jawaban_quest'],
            'answerText'      => (string) ($sub['selected_option_text'] ?? ''),
            'comprehension'   => (string) $sub['jawaban_pemahaman'],
            'conclusion'      => (string) $sub['kesimpulan_siswa'],
            'notes'           => (string) ($sub['catatan_siswa'] ?? ''),
            'isCorrect'       => (int) $sub['is_correct'] === 1,
            'statusTransisi'  => (string) $sub['status_transisi'],
            'xpEarned'        => ((int) $sub['is_correct'] === 1) ? (int) $qInfo['rewardXP'] : 0,
            'badge'           => ((int) $sub['is_correct'] === 1) ? $qInfo['badge'] : null,
            'submittedAt'     => (string) $sub['submitted_at'],
            'dateString'      => $ts !== false ? date('d M Y, H:i', $ts) : (string) $sub['submitted_at'],
        ];
    }

    $totalLevels = count($questItems);
    $rank = sibaca_compute_detective_rank($completedCount);

    return [
        'summary' => [
            'total_xp'         => $userXpTotal,
            'completed_count'  => $completedCount,
            'total_levels'     => max(1, $totalLevels),
            'progress_pct'     => $totalLevels > 0 ? (int) min(100, round(($completedCount / $totalLevels) * 100)) : 0,
            'unlocked_badges'  => $unlockedBadgeCount,
            'total_badges'     => count($badgesGallery),
            'evidence_count'   => count($evidenceLog),
            'rank_name'        => $rank['name'],
            'rank_tier'        => $rank['tier'],
        ],
        'quests'       => $questItems,
        'badges'       => $badgesGallery,
        'evidence_log' => $evidenceLog,
    ];
}
