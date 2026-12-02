<?php
declare(strict_types=1);

/**
 * Layanan Monitoring Sistem Keseluruhan (Khusus Administrator SIBACA)
 * - Menghitung statistik keseluruhan sistem (pengguna, konten, kelas, aktivitas belajar, game, evaluasi)
 * - Membandingkan capaian antar kelas secara real-time dari MySQL
 * - Menyediakan log audit aktivitas guru/admin dan direktori akun terfilter
 */

require_once __DIR__ . '/teacher_dashboard_service.php';

/**
 * Ambil seluruh statistik & laporan sistem untuk Dashboard Admin.
 *
 * @param array<string, mixed> $filters
 * @return array<string, mixed>
 */
function sibaca_get_admin_dashboard_data(PDO $pdo, array $actor, array $filters = []): array
{
    if (($actor['role'] ?? '') !== 'admin') {
        return [
            'forbidden' => true,
            'message'   => 'Hanya Administrator yang berhak mengakses statistik keseluruhan sistem.',
        ];
    }

    $parsedFilters = sibaca_parse_monitoring_filters($filters);

    // 1. Statistik Pengguna & Konten Global
    $userCountsRow = $pdo->query(
        "SELECT
            COUNT(*) AS total_users,
            SUM(IF(is_active = 1, 1, 0)) AS active_users,
            SUM(IF(role = 'siswa' AND is_active = 1, 1, 0)) AS total_students,
            SUM(IF(role = 'guru' AND is_active = 1, 1, 0)) AS total_teachers,
            SUM(IF(role = 'admin' AND is_active = 1, 1, 0)) AS total_admins
         FROM users"
    )->fetch() ?: [];

    $totalClasses     = (int) $pdo->query('SELECT COUNT(*) FROM classes WHERE is_active = 1')->fetchColumn();
    $totalMaterials   = (int) $pdo->query("SELECT COUNT(*) FROM materials WHERE status_publikasi = 'dipublikasikan'")->fetchColumn();
    $totalMaterialsAll= (int) $pdo->query('SELECT COUNT(*) FROM materials')->fetchColumn();
    $totalLkpd        = (int) $pdo->query("SELECT COUNT(*) FROM lkpd WHERE status_publikasi = 'dipublikasikan'")->fetchColumn();
    $totalPractice    = (int) $pdo->query("SELECT COUNT(*) FROM practice_sets WHERE status_publikasi = 'dipublikasikan'")->fetchColumn();
    $totalEvaluations = (int) $pdo->query("SELECT COUNT(*) FROM evaluations WHERE status_publikasi = 'dipublikasikan'")->fetchColumn();
    $totalQuests      = (int) $pdo->query("SELECT COUNT(*) FROM quests WHERE status_publikasi = 'dipublikasikan'")->fetchColumn();

    // 2. Total Aktivitas Pembelajaran Lintas Modul (dengan dukungan filter rentang tanggal)
    $df = $parsedFilters['date_from'];
    $dt = $parsedFilters['date_to'];

    $countWithDate = static function (string $table, string $dateCol, string $extraWhere = '') use ($pdo, $df, $dt): int {
        $dc = sibaca_build_date_clause($dateCol, $df, $dt);
        $whereParts = [];
        if ($extraWhere !== '') {
            $whereParts[] = $extraWhere;
        }
        $sql = "SELECT COUNT(*) FROM {$table} WHERE " . (empty($whereParts) ? '1=1' : implode(' AND ', $whereParts)) . $dc['sql'];
        $stmt = $pdo->prepare($sql);
        $stmt->execute($dc['params']);
        return (int) $stmt->fetchColumn();
    };

    $actMateriDone  = $countWithDate('material_progress', 'COALESCE(completed_at, last_accessed_at)', "status = 'selesai'");
    $actSq3rDone    = $countWithDate('sq3r_submissions', 'COALESCE(submitted_at, updated_at)', "status = 'selesai'");
    $actLkpdSub     = $countWithDate('lkpd_submissions', 'submitted_at', "status_pengerjaan IN ('terkumpul', 'dinilai')");
    $actPractice    = $countWithDate('practice_attempts', 'submitted_at');
    $actEvalDone    = $countWithDate('evaluation_sessions', 'submitted_at', "status_sesi IN ('selesai', 'waktu_habis')");
    $actQuestSub    = $countWithDate('quest_submissions', 'submitted_at');
    $actReflections = $countWithDate('reflections', 'created_at');

    $totalLearningActivities = $actMateriDone + $actSq3rDone + $actLkpdSub + $actPractice + $actEvalDone + $actQuestSub + $actReflections;

    // 3. Statistik Penggunaan Fitur Game Global (selaras dengan filter rentang tanggal)
    $gameDate = sibaca_build_date_clause('COALESCE(completed_at, started_at)', $df, $dt);
    $stmtGameStats = $pdo->prepare(
        "SELECT
            COUNT(DISTINCT IF(status IN ('in_progress', 'submitted', 'completed'), user_id, NULL)) AS active_players,
            SUM(IF(status = 'completed', 1, 0)) AS completed_quests_total
         FROM student_quest_progress
         WHERE 1=1{$gameDate['sql']}"
    );
    $stmtGameStats->execute($gameDate['params']);
    $gameRow = $stmtGameStats->fetch() ?: [];

    $badgeDate = sibaca_build_date_clause('earned_at', $df, $dt);
    $stmtBadgeTotal = $pdo->prepare("SELECT COUNT(*) FROM user_badges WHERE 1=1{$badgeDate['sql']}");
    $stmtBadgeTotal->execute($badgeDate['params']);
    $totalBadgesEarned = (int) $stmtBadgeTotal->fetchColumn();

    // 4. Data Monitoring Siswa Lintas Kelas (memakai service terpusat yang sudah terfilter)
    $teacherStyleData = sibaca_get_teacher_dashboard_data($pdo, $actor, $parsedFilters);
    $allStudentsData = $parsedFilters['class_id'] === 0 && $parsedFilters['q'] === '' && $parsedFilters['completion_status'] === 'all' && $parsedFilters['eval_status'] === 'all'
        ? $teacherStyleData
        : sibaca_get_teacher_dashboard_data($pdo, $actor, ['date_from' => $df, 'date_to' => $dt]);

    // 5. Ringkasan Perbandingan Antar Kelas (100% dari data siswa per kelas)
    $classBreakdownMap = [];
    foreach ($allStudentsData['classes'] as $cls) {
        $cid = (int) $cls['id'];
        $classBreakdownMap[$cid] = [
            'id'              => $cid,
            'kode_kelas'      => (string) $cls['kode_kelas'],
            'nama_kelas'      => (string) $cls['nama_kelas'],
            'nama_wali'       => (string) ($cls['nama_wali'] ?? 'Belum ditetapkan'),
            'student_count'   => 0,
            'active_count'    => 0,
            'sum_materi_pct'  => 0,
            'sum_lkpd_pct'    => 0,
            'sum_sq3r_pct'    => 0,
            'sum_quest_pct'   => 0,
            'practice_scores' => [],
            'eval_scores'     => [],
            'total_xp'        => 0,
        ];
    }
    foreach ($allStudentsData['students'] as $st) {
        $cid = (int) $st['class_id'];
        if (!isset($classBreakdownMap[$cid])) {
            continue;
        }
        $classBreakdownMap[$cid]['student_count']++;
        if ($st['is_active']) {
            $classBreakdownMap[$cid]['active_count']++;
        }
        $classBreakdownMap[$cid]['sum_materi_pct'] += $st['materi_pct'];
        $classBreakdownMap[$cid]['sum_lkpd_pct'] += $st['lkpd_pct'];
        $classBreakdownMap[$cid]['sum_sq3r_pct'] += $st['sq3r_pct'];
        $classBreakdownMap[$cid]['sum_quest_pct'] += $st['quest_pct'];
        $classBreakdownMap[$cid]['total_xp'] += $st['xp_total'];
        if ($st['practice_avg'] !== null) {
            $classBreakdownMap[$cid]['practice_scores'][] = $st['practice_avg'];
        }
        if ($st['eval_latest_score'] !== null) {
            $classBreakdownMap[$cid]['eval_scores'][] = $st['eval_latest_score'];
        }
    }

    $classBreakdown = [];
    $chartClassLabels = [];
    $chartClassEval = [];
    $chartClassPractice = [];
    $chartClassMateri = [];
    foreach ($classBreakdownMap as $cb) {
        $cnt = $cb['student_count'];
        $avgMat = $cnt > 0 ? (int) round($cb['sum_materi_pct'] / $cnt) : 0;
        $avgLkpd = $cnt > 0 ? (int) round($cb['sum_lkpd_pct'] / $cnt) : 0;
        $avgSq3r = $cnt > 0 ? (int) round($cb['sum_sq3r_pct'] / $cnt) : 0;
        $avgQuest = $cnt > 0 ? (int) round($cb['sum_quest_pct'] / $cnt) : 0;
        $avgPr = !empty($cb['practice_scores']) ? round(array_sum($cb['practice_scores']) / count($cb['practice_scores']), 1) : 0.0;
        $avgEv = !empty($cb['eval_scores']) ? round(array_sum($cb['eval_scores']) / count($cb['eval_scores']), 1) : 0.0;

        $classBreakdown[] = [
            'id'            => $cb['id'],
            'kode_kelas'    => $cb['kode_kelas'],
            'nama_kelas'    => $cb['nama_kelas'],
            'nama_wali'     => $cb['nama_wali'],
            'student_count' => $cnt,
            'active_count'  => $cb['active_count'],
            'avg_materi'    => $avgMat,
            'avg_lkpd'      => $avgLkpd,
            'avg_sq3r'      => $avgSq3r,
            'avg_quest'     => $avgQuest,
            'avg_practice'  => $avgPr,
            'avg_eval'      => $avgEv,
            'total_xp'      => $cb['total_xp'],
        ];

        $chartClassLabels[] = $cb['nama_kelas'];
        $chartClassEval[] = $avgEv;
        $chartClassPractice[] = $avgPr;
        $chartClassMateri[] = $avgMat;
    }

    // 6. Direktori Pengguna Sistem
    $userSql = "SELECT u.id, u.username, u.nama_lengkap, u.role, u.xp_total, u.is_active, u.last_login_at,
                       (
                           SELECT c.nama_kelas
                           FROM class_enrollments ce
                           INNER JOIN classes c ON c.id = ce.class_id AND c.is_active = 1
                           WHERE ce.user_id = u.id AND ce.peran_kelas = 'siswa'
                           ORDER BY ce.is_primary DESC, ce.id ASC
                           LIMIT 1
                       ) AS nama_kelas
                FROM users u
                WHERE 1=1";
    $userParams = [];
    if ($parsedFilters['q'] !== '') {
        $like = '%' . sibaca_escape_like($parsedFilters['q']) . '%';
        $userSql .= ' AND (u.nama_lengkap LIKE ? OR u.username LIKE ?)';
        $userParams[] = $like;
        $userParams[] = $like;
    }
    $userSql .= " ORDER BY FIELD(u.role, 'admin', 'guru', 'siswa'), u.nama_lengkap ASC LIMIT 100";
    $stmtUsers = $pdo->prepare($userSql);
    $stmtUsers->execute($userParams);
    $usersList = $stmtUsers->fetchAll();

    // 7. Log Audit Konten & Penilaian Terbaru
    $stmtAudit = $pdo->query(
        "SELECT cal.id, cal.entity_type, cal.entity_id, cal.action_type, cal.summary, cal.created_at,
                u.nama_lengkap AS actor_name, u.role AS actor_role
         FROM content_audit_logs cal
         LEFT JOIN users u ON u.id = cal.actor_user_id
         ORDER BY cal.created_at DESC, cal.id DESC
         LIMIT 15"
    );
    $auditLogs = $stmtAudit->fetchAll();

    $overallCompletionPct = (int) round(
        ($teacherStyleData['kpis']['materi_completion_pct']
        + $teacherStyleData['kpis']['sq3r_completion_pct']
        + $teacherStyleData['kpis']['lkpd_completion_pct']
        + $teacherStyleData['kpis']['quest_completion_pct']) / 4
    );

    return [
        'forbidden' => false,
        'filters'   => $parsedFilters,
        'classes'   => $teacherStyleData['classes'],
        'kpis'      => [
            'total_users'               => (int) ($userCountsRow['total_users'] ?? 0),
            'active_users'              => (int) ($userCountsRow['active_users'] ?? 0),
            'total_students'            => (int) ($userCountsRow['total_students'] ?? 0),
            'total_teachers'            => (int) ($userCountsRow['total_teachers'] ?? 0),
            'total_admins'              => (int) ($userCountsRow['total_admins'] ?? 0),
            'total_classes'             => $totalClasses,
            'total_materials'           => $totalMaterials,
            'total_materials_all'       => $totalMaterialsAll,
            'total_lkpd'                => $totalLkpd,
            'total_practice_sets'       => $totalPractice,
            'total_evaluations'         => $totalEvaluations,
            'total_quests'              => $totalQuests,
            'total_learning_activities' => $totalLearningActivities,
            'overall_completion_pct'    => $overallCompletionPct,
            'avg_practice_score'        => $teacherStyleData['kpis']['avg_practice_score'],
            'avg_evaluation_score'      => $teacherStyleData['kpis']['avg_eval_score'],
            'filtered_students_count'   => $teacherStyleData['kpis']['total_students'],
            'filtered_active_students'  => $teacherStyleData['kpis']['active_students'],
            'materi_completion_pct'     => $teacherStyleData['kpis']['materi_completion_pct'],
            'lkpd_completion_pct'       => $teacherStyleData['kpis']['lkpd_completion_pct'],
            'sq3r_completion_pct'       => $teacherStyleData['kpis']['sq3r_completion_pct'],
            'quest_completion_pct'      => $teacherStyleData['kpis']['quest_completion_pct'],
        ],
        'activity_breakdown' => [
            'materi_done'  => $actMateriDone,
            'sq3r_done'    => $actSq3rDone,
            'lkpd_sub'     => $actLkpdSub,
            'practice'     => $actPractice,
            'eval_done'    => $actEvalDone,
            'quest_sub'    => $actQuestSub,
            'reflections'  => $actReflections,
        ],
        'game_usage' => [
            'active_players'         => (int) ($gameRow['active_players'] ?? 0),
            'completed_quests_total' => (int) ($gameRow['completed_quests_total'] ?? 0),
            'submissions_total'      => $actQuestSub,
            'badges_earned_total'    => $totalBadgesEarned,
            'avg_quest_pct'          => $allStudentsData['kpis']['quest_completion_pct'],
        ],
        'class_breakdown' => $classBreakdown,
        'students'        => $teacherStyleData['students'],
        'attention_list'  => $teacherStyleData['attention_students'],
        'users'           => $usersList,
        'audit_logs'      => $auditLogs,
        'charts'          => [
            'class_comparison' => [
                'labels'   => $chartClassLabels,
                'eval'     => $chartClassEval,
                'practice' => $chartClassPractice,
                'materi'   => $chartClassMateri,
            ],
            'module_completion' => $teacherStyleData['charts']['module_completion'],
            'score_trend'       => $teacherStyleData['charts']['score_trend'],
            'quest_levels'      => $teacherStyleData['charts']['quest_levels'],
            'eval_distribution' => $teacherStyleData['charts']['eval_distribution'],
        ],
    ];
}
