<?php
declare(strict_types=1);

/**
 * Layanan Monitoring Dashboard Guru, Detail Perkembangan Siswa, Penilaian, & Ekspor CSV SIBACA
 * - Ketat terhadap hak akses kelas: Guru hanya dapat memantau & menilai siswa di kelas tanggung jawabnya.
 * - Administrator dapat memantau lintas kelas.
 * - Seluruh statistik, progres, perhatian siswa, & data grafik dihitung langsung dari MySQL (tanpa N+1 query).
 */

require_once __DIR__ . '/student_dashboard_service.php';
require_once __DIR__ . '/evaluation_service.php';

/**
 * Parse dan validasi parameter filter laporan monitoring di sisi server.
 *
 * @param array<string, mixed> $source
 * @return array{
 *   class_id: int,
 *   q: string,
 *   date_from: string,
 *   date_to: string,
 *   completion_status: string,
 *   eval_status: string
 * }
 */
function sibaca_parse_monitoring_filters(array $source): array
{
    $classId = filter_var($source['class_id'] ?? 0, FILTER_VALIDATE_INT) ?: 0;
    if ($classId < 0) {
        $classId = 0;
    }

    $q = trim((string) ($source['q'] ?? ''));
    if (mb_strlen($q) > 80) {
        $q = mb_substr($q, 0, 80);
    }

    $parseDate = static function (mixed $raw): string {
        $str = trim((string) $raw);
        if ($str === '' || preg_match('/^\d{4}-\d{2}-\d{2}$/', $str) !== 1) {
            return '';
        }
        $dt = DateTimeImmutable::createFromFormat('Y-m-d', $str);
        return ($dt !== false && $dt->format('Y-m-d') === $str) ? $str : '';
    };

    $dateFrom = $parseDate($source['date_from'] ?? '');
    $dateTo = $parseDate($source['date_to'] ?? '');
    if ($dateFrom !== '' && $dateTo !== '' && $dateFrom > $dateTo) {
        [$dateFrom, $dateTo] = [$dateTo, $dateFrom];
    }

    $completionStatus = trim((string) ($source['completion_status'] ?? 'all'));
    if (!in_array($completionStatus, ['all', 'completed', 'in_progress', 'not_started'], true)) {
        $completionStatus = 'all';
    }

    $evalStatus = trim((string) ($source['eval_status'] ?? 'all'));
    if (!in_array($evalStatus, ['all', 'tuntas', 'belum_tuntas', 'belum_ujian', 'perlu_nilai_uraian'], true)) {
        $evalStatus = 'all';
    }

    return [
        'class_id'          => $classId,
        'q'                 => $q,
        'date_from'         => $dateFrom,
        'date_to'           => $dateTo,
        'completion_status' => $completionStatus,
        'eval_status'       => $evalStatus,
    ];
}

/**
 * Bangun klausa tanggal SQL dengan placeholder positional ? dan array parameter waktu.
 *
 * @return array{sql: string, params: string[]}
 */
function sibaca_build_date_clause(string $columnExpr, string $dateFrom, string $dateTo): array
{
    $clauses = [];
    $params = [];
    if ($dateFrom !== '') {
        $clauses[] = "{$columnExpr} >= ?";
        $params[] = $dateFrom . ' 00:00:00';
    }
    if ($dateTo !== '') {
        $clauses[] = "{$columnExpr} <= ?";
        $params[] = $dateTo . ' 23:59:59';
    }
    if (empty($clauses)) {
        return ['sql' => '', 'params' => []];
    }
    return ['sql' => ' AND ' . implode(' AND ', $clauses), 'params' => $params];
}

/**
 * Escape karakter wildcard LIKE SQL.
 */
function sibaca_escape_like(string $term): string
{
    return str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $term);
}

/**
 * Sanitasi nilai sel CSV agar aman dari formula injection (Excel/Sheets).
 */
function sibaca_csv_safe_cell(mixed $value): string
{
    $str = (string) ($value ?? '');
    if ($str !== '' && preg_match('/^[=+\-@\t\r]/', $str) === 1) {
        return "'" . $str;
    }
    return $str;
}

/**
 * Ambil daftar kelas yang diizinkan untuk aktor (Guru terbatas kelas binaan, Admin seluruh kelas aktif).
 *
 * @return array<int, array<string, mixed>>
 */
function sibaca_get_scoped_classes(PDO $pdo, array $actor): array
{
    if (($actor['role'] ?? '') === 'admin') {
        $stmt = $pdo->query(
            "SELECT c.id, c.kode_kelas, c.nama_kelas, c.tingkat, c.tahun_ajaran,
                    c.wali_guru_id, u.nama_lengkap AS nama_wali
             FROM classes c
             LEFT JOIN users u ON u.id = c.wali_guru_id
             WHERE c.is_active = 1
             ORDER BY c.nama_kelas ASC"
        );
        return $stmt->fetchAll();
    }

    $guruId = (int) ($actor['id'] ?? 0);
    $stmt = $pdo->prepare(
        "SELECT DISTINCT c.id, c.kode_kelas, c.nama_kelas, c.tingkat, c.tahun_ajaran,
                c.wali_guru_id, u.nama_lengkap AS nama_wali
         FROM classes c
         LEFT JOIN users u ON u.id = c.wali_guru_id
         LEFT JOIN class_enrollments ce
            ON ce.class_id = c.id
           AND ce.user_id = :guru_enroll_id
           AND ce.peran_kelas = 'guru_pengampu'
         WHERE c.is_active = 1
           AND (c.wali_guru_id = :guru_wali_id OR ce.user_id IS NOT NULL)
         ORDER BY c.nama_kelas ASC"
    );
    $stmt->execute([
        ':guru_enroll_id' => $guruId,
        ':guru_wali_id'   => $guruId,
    ]);
    return $stmt->fetchAll();
}

/**
 * Ambil seluruh data monitoring kelas/guru (KPI, antrean penilaian, grafik, siswa perlu perhatian, dan daftar siswa terfilter).
 *
 * @param array<string, mixed> $filters
 * @return array<string, mixed>
 */
function sibaca_get_teacher_dashboard_data(PDO $pdo, array $actor, array $filters = []): array
{
    $parsedFilters = sibaca_parse_monitoring_filters($filters);
    $allowedClasses = sibaca_get_scoped_classes($pdo, $actor);
    $allowedClassIds = array_map(static fn(array $c): int => (int) $c['id'], $allowedClasses);

    // Validasi ketat parameter class_id terhadap daftar kelas yang diizinkan
    if ($parsedFilters['class_id'] > 0 && !in_array($parsedFilters['class_id'], $allowedClassIds, true)) {
        return [
            'forbidden_class' => true,
            'message'         => 'Kamu tidak memiliki izin untuk mengakses data kelas lain.',
        ];
    }

    $targetClassIds = $parsedFilters['class_id'] > 0 ? [$parsedFilters['class_id']] : $allowedClassIds;

    // Hitung total konten pembelajaran dipublikasikan sebagai penyebut persentase penyelesaian
    $totalMateriPub = (int) $pdo->query("SELECT COUNT(*) FROM materials WHERE status_publikasi = 'dipublikasikan'")->fetchColumn();
    $totalLkpdPub   = (int) $pdo->query("SELECT COUNT(*) FROM lkpd WHERE status_publikasi = 'dipublikasikan'")->fetchColumn();
    $totalSq3rPub   = (int) $pdo->query("SELECT COUNT(*) FROM sq3r_activities WHERE status_publikasi = 'dipublikasikan'")->fetchColumn();
    $totalQuestPub  = (int) $pdo->query("SELECT COUNT(*) FROM quests WHERE status_publikasi = 'dipublikasikan'")->fetchColumn();

    $emptyPayload = [
        'forbidden_class' => false,
        'filters'         => $parsedFilters,
        'classes'         => $allowedClasses,
        'totals'          => [
            'materi_pub' => $totalMateriPub,
            'lkpd_pub'   => $totalLkpdPub,
            'sq3r_pub'   => $totalSq3rPub,
            'quest_pub'  => $totalQuestPub,
        ],
        'kpis' => [
            'total_students'        => 0,
            'active_students'       => 0,
            'active_pct'            => 0,
            'avg_practice_score'    => null,
            'avg_eval_score'        => null,
            'materi_completion_pct' => 0,
            'lkpd_completion_pct'   => 0,
            'sq3r_completion_pct'   => 0,
            'sq3r_done_count'       => 0,
            'quest_completion_pct'  => 0,
            'quest_completed_total' => 0,
            'total_xp'              => 0,
            'avg_xp'                => 0,
            'attention_count'       => 0,
            'pending_grade_count'   => 0,
        ],
        'attention_students' => [],
        'pending_grading'    => [
            'lkpd' => [],
            'eval' => [],
        ],
        'students' => [],
        'charts'   => [
            'module_completion'     => [
                'labels' => ['Materi', 'SQ3R', 'E-LKPD', 'Misi Game'],
                'values' => [0, 0, 0, 0],
            ],
            'score_comparison'      => [
                'labels'   => [],
                'practice' => [],
                'eval'     => [],
            ],
            'score_trend'           => [
                'labels'   => [],
                'practice' => [],
                'eval'     => [],
            ],
            'quest_levels'          => [
                'labels' => [],
                'counts' => [],
            ],
            'eval_distribution'     => [
                'tuntas'       => 0,
                'belum_tuntas' => 0,
                'belum_ujian'  => 0,
            ],
        ],
    ];

    if (empty($targetClassIds)) {
        return $emptyPayload;
    }

    $classPlaceholders = implode(',', array_fill(0, count($targetClassIds), '?'));
    $studentSql = "SELECT s.id, s.username, s.nama_lengkap, s.xp_total, s.streak_hari,
                          s.last_login_at, c.id AS class_id, c.kode_kelas, c.nama_kelas
                   FROM users s
                   INNER JOIN class_enrollments ce
                      ON ce.user_id = s.id AND ce.peran_kelas = 'siswa'
                   INNER JOIN classes c
                      ON c.id = ce.class_id AND c.is_active = 1
                   WHERE s.role = 'siswa'
                     AND s.is_active = 1
                     AND c.id IN ({$classPlaceholders})";
    $studentParams = $targetClassIds;

    if ($parsedFilters['q'] !== '') {
        $like = '%' . sibaca_escape_like($parsedFilters['q']) . '%';
        $studentSql .= ' AND (s.nama_lengkap LIKE ? OR s.username LIKE ?)';
        $studentParams[] = $like;
        $studentParams[] = $like;
    }

    $studentSql .= ' ORDER BY s.id ASC, ce.is_primary DESC, c.nama_kelas ASC, s.nama_lengkap ASC';
    $stmtStudents = $pdo->prepare($studentSql);
    $stmtStudents->execute($studentParams);
    $rawStudents = $stmtStudents->fetchAll();

    if (empty($rawStudents)) {
        return $emptyPayload;
    }

    // Deduplikasi jika seorang siswa punya enrollment ganda, prioritaskan kelas utama (is_primary DESC)
    $studentsMap = [];
    foreach ($rawStudents as $rs) {
        $sid = (int) $rs['id'];
        if (!isset($studentsMap[$sid])) {
            $studentsMap[$sid] = $rs;
        }
    }
    uasort($studentsMap, static function (array $a, array $b): int {
        $clsCmp = strcasecmp((string) $a['nama_kelas'], (string) $b['nama_kelas']);
        if ($clsCmp !== 0) {
            return $clsCmp;
        }
        return strcasecmp((string) $a['nama_lengkap'], (string) $b['nama_lengkap']);
    });

    $studentIds = array_keys($studentsMap);
    $stuPlaceholders = implode(',', array_fill(0, count($studentIds), '?'));
    $df = $parsedFilters['date_from'];
    $dt = $parsedFilters['date_to'];

    // 1. Agregasi Materi per Siswa
    $matDate = sibaca_build_date_clause('COALESCE(mp.completed_at, mp.last_accessed_at)', $df, $dt);
    $stmtMat = $pdo->prepare(
        "SELECT mp.user_id,
                SUM(IF(mp.status = 'selesai', 1, 0)) AS done_count,
                SUM(IF(mp.status = 'sedang_dibaca', 1, 0)) AS reading_count,
                MAX(COALESCE(mp.completed_at, mp.last_accessed_at)) AS last_at
         FROM material_progress mp
         INNER JOIN materials m ON m.id = mp.material_id AND m.status_publikasi = 'dipublikasikan'
         WHERE mp.user_id IN ({$stuPlaceholders}){$matDate['sql']}
         GROUP BY mp.user_id"
    );
    $stmtMat->execute(array_merge($studentIds, $matDate['params']));
    $matByUid = [];
    foreach ($stmtMat->fetchAll() as $row) {
        $matByUid[(int) $row['user_id']] = $row;
    }

    // 2. Agregasi SQ3R per Siswa
    $sqDate = sibaca_build_date_clause('COALESCE(ss.submitted_at, ss.updated_at)', $df, $dt);
    $stmtSq = $pdo->prepare(
        "SELECT ss.user_id,
                COUNT(DISTINCT IF(ss.status = 'selesai', ss.sq3r_activity_id, NULL)) AS done_count,
                SUM(IF(ss.status = 'draft', 1, 0)) AS draft_count,
                MAX(ss.tahap_terakhir) AS max_tahap,
                MAX(COALESCE(ss.submitted_at, ss.updated_at)) AS last_at
         FROM sq3r_submissions ss
         INNER JOIN sq3r_activities sa ON sa.id = ss.sq3r_activity_id AND sa.status_publikasi = 'dipublikasikan'
         WHERE ss.user_id IN ({$stuPlaceholders}){$sqDate['sql']}
         GROUP BY ss.user_id"
    );
    $stmtSq->execute(array_merge($studentIds, $sqDate['params']));
    $sqByUid = [];
    foreach ($stmtSq->fetchAll() as $row) {
        $sqByUid[(int) $row['user_id']] = $row;
    }

    // 3. Agregasi E-LKPD per Siswa + antrean penilaian LKPD
    $lkDate = sibaca_build_date_clause('ls.submitted_at', $df, $dt);
    $stmtLk = $pdo->prepare(
        "SELECT ls.user_id,
                COUNT(DISTINCT IF(ls.status_pengerjaan IN ('terkumpul', 'dinilai'), ls.lkpd_id, NULL)) AS submitted_count,
                COUNT(DISTINCT IF(ls.status_pengerjaan = 'dinilai', ls.lkpd_id, NULL)) AS graded_count,
                SUM(IF(ls.status_pengerjaan = 'terkumpul', 1, 0)) AS pending_grade_count,
                AVG(IF(ls.skor IS NOT NULL, ls.skor, NULL)) AS avg_skor,
                MAX(ls.submitted_at) AS last_at
         FROM lkpd_submissions ls
         INNER JOIN lkpd l ON l.id = ls.lkpd_id AND l.status_publikasi = 'dipublikasikan'
         WHERE ls.user_id IN ({$stuPlaceholders}){$lkDate['sql']}
         GROUP BY ls.user_id"
    );
    $stmtLk->execute(array_merge($studentIds, $lkDate['params']));
    $lkByUid = [];
    foreach ($stmtLk->fetchAll() as $row) {
        $lkByUid[(int) $row['user_id']] = $row;
    }

    // 4. Agregasi Latihan Soal per Siswa
    $prDate = sibaca_build_date_clause('pa.submitted_at', $df, $dt);
    $stmtPr = $pdo->prepare(
        "SELECT pa.user_id,
                COUNT(*) AS attempt_count,
                AVG(pa.skor_persen) AS avg_skor,
                MAX(pa.skor_persen) AS best_skor,
                MAX(pa.submitted_at) AS last_at
         FROM practice_attempts pa
         WHERE pa.user_id IN ({$stuPlaceholders}){$prDate['sql']}
         GROUP BY pa.user_id"
    );
    $stmtPr->execute(array_merge($studentIds, $prDate['params']));
    $prByUid = [];
    foreach ($stmtPr->fetchAll() as $row) {
        $prByUid[(int) $row['user_id']] = $row;
    }

    // 5. Agregasi Evaluasi Sumatif per Siswa (sesi selesai/waktu_habis) + ambil status sesi terbaru
    $evDate = sibaca_build_date_clause('es.submitted_at', $df, $dt);
    $stmtEv = $pdo->prepare(
        "SELECT es.id, es.user_id, es.evaluation_id, es.status_sesi, es.submitted_at,
                es.skor_pg, es.skor_uraian, es.skor_akhir, es.kategori_nilai, es.predikat,
                es.status_tuntas, e.judul_evaluasi,
                (SELECT COUNT(*) FROM evaluation_questions eq WHERE eq.evaluation_id = es.evaluation_id AND eq.tipe_soal = 'uraian') AS has_uraian_count
         FROM evaluation_sessions es
         INNER JOIN evaluations e ON e.id = es.evaluation_id
         WHERE es.user_id IN ({$stuPlaceholders})
           AND es.status_sesi IN ('selesai', 'waktu_habis'){$evDate['sql']}
         ORDER BY es.submitted_at DESC, es.id DESC"
    );
    $stmtEv->execute(array_merge($studentIds, $evDate['params']));
    $evByUid = [];
    $allFinishedEvalRows = $stmtEv->fetchAll();
    foreach ($allFinishedEvalRows as $er) {
        $uid = (int) $er['user_id'];
        if (!isset($evByUid[$uid])) {
            $evByUid[$uid] = [
                'count'              => 0,
                'sum_skor'           => 0.0,
                'best_skor'          => 0.0,
                'latest'             => $er,
                'pending_essay_cnt'  => 0,
            ];
        }
        $skor = (float) $er['skor_akhir'];
        $evByUid[$uid]['count']++;
        $evByUid[$uid]['sum_skor'] += $skor;
        if ($skor > $evByUid[$uid]['best_skor']) {
            $evByUid[$uid]['best_skor'] = $skor;
        }
        if ($er['skor_uraian'] === null && (int) $er['has_uraian_count'] > 0) {
            $evByUid[$uid]['pending_essay_cnt']++;
        }
    }

    // 6. Agregasi Game Petualangan 10 Level per Siswa
    $quDate = sibaca_build_date_clause('COALESCE(sqp.completed_at, sqp.started_at)', $df, $dt);
    $stmtQu = $pdo->prepare(
        "SELECT sqp.user_id,
                SUM(IF(sqp.status = 'completed', 1, 0)) AS completed_count,
                SUM(IF(sqp.status IN ('in_progress', 'submitted'), 1, 0)) AS active_count,
                MAX(COALESCE(sqp.completed_at, sqp.started_at)) AS last_at
         FROM student_quest_progress sqp
         INNER JOIN quests q ON q.id = sqp.quest_id AND q.status_publikasi = 'dipublikasikan'
         WHERE sqp.user_id IN ({$stuPlaceholders}){$quDate['sql']}
         GROUP BY sqp.user_id"
    );
    $stmtQu->execute(array_merge($studentIds, $quDate['params']));
    $quByUid = [];
    foreach ($stmtQu->fetchAll() as $row) {
        $quByUid[(int) $row['user_id']] = $row;
    }

    // 7. Agregasi Lencana & Refleksi
    $stmtBadges = $pdo->prepare(
        "SELECT user_id, COUNT(*) AS badge_count
         FROM user_badges
         WHERE user_id IN ({$stuPlaceholders})
         GROUP BY user_id"
    );
    $stmtBadges->execute($studentIds);
    $badgesByUid = [];
    foreach ($stmtBadges->fetchAll() as $row) {
        $badgesByUid[(int) $row['user_id']] = (int) $row['badge_count'];
    }

    $rfDate = sibaca_build_date_clause('created_at', $df, $dt);
    $stmtRefl = $pdo->prepare(
        "SELECT user_id, COUNT(*) AS refl_count, MAX(created_at) AS last_at
         FROM reflections
         WHERE user_id IN ({$stuPlaceholders}){$rfDate['sql']}
         GROUP BY user_id"
    );
    $stmtRefl->execute(array_merge($studentIds, $rfDate['params']));
    $reflByUid = [];
    foreach ($stmtRefl->fetchAll() as $row) {
        $reflByUid[(int) $row['user_id']] = $row;
    }

    // Susun profil pemantauan lengkap tiap siswa + terapkan filter status penyelesaian & evaluasi
    $monitoredStudents = [];
    $activeThresholdTs = strtotime('-14 days');
    $hasDateFilter = ($df !== '' || $dt !== '');

    foreach ($studentsMap as $sid => $st) {
        $mat = $matByUid[$sid] ?? null;
        $sq  = $sqByUid[$sid] ?? null;
        $lk  = $lkByUid[$sid] ?? null;
        $pr  = $prByUid[$sid] ?? null;
        $ev  = $evByUid[$sid] ?? null;
        $qu  = $quByUid[$sid] ?? null;
        $rf  = $reflByUid[$sid] ?? null;

        $matDone = $mat !== null ? (int) $mat['done_count'] : 0;
        $matReading = $mat !== null ? (int) $mat['reading_count'] : 0;
        $matPct = $totalMateriPub > 0 ? (int) min(100, round(($matDone / $totalMateriPub) * 100)) : 0;

        $sqDone = $sq !== null ? (int) $sq['done_count'] : 0;
        $sqDraft = $sq !== null ? (int) $sq['draft_count'] : 0;
        $sqMaxTahap = $sq !== null ? (int) $sq['max_tahap'] : 0;
        if ($sqDone > 0) {
            $sqPct = $totalSq3rPub > 0 ? (int) min(100, round(($sqDone / $totalSq3rPub) * 100)) : 100;
        } elseif ($sqDraft > 0) {
            $draftPct = (int) min(95, round(($sqMaxTahap / 5) * 100));
            $sqPct = $totalSq3rPub > 1 ? (int) min(95, round($draftPct / $totalSq3rPub)) : $draftPct;
        } else {
            $sqPct = 0;
        }

        $lkSub = $lk !== null ? (int) $lk['submitted_count'] : 0;
        $lkGraded = $lk !== null ? (int) $lk['graded_count'] : 0;
        $lkPending = $lk !== null ? (int) $lk['pending_grade_count'] : 0;
        $lkAvg = ($lk !== null && $lk['avg_skor'] !== null) ? round((float) $lk['avg_skor'], 1) : null;
        $lkPct = $totalLkpdPub > 0 ? (int) min(100, round(($lkSub / $totalLkpdPub) * 100)) : 0;

        $prAttempts = $pr !== null ? (int) $pr['attempt_count'] : 0;
        $prAvg = ($pr !== null && $pr['avg_skor'] !== null) ? round((float) $pr['avg_skor'], 1) : null;
        $prBest = ($pr !== null && $pr['best_skor'] !== null) ? round((float) $pr['best_skor'], 1) : null;

        $evCount = $ev !== null ? (int) $ev['count'] : 0;
        $evAvg = ($ev !== null && $ev['count'] > 0) ? round($ev['sum_skor'] / $ev['count'], 1) : null;
        $evLatestRow = $ev !== null ? $ev['latest'] : null;
        $evLatestScore = $evLatestRow !== null ? round((float) $evLatestRow['skor_akhir'], 1) : null;
        $evLatestTuntas = $evLatestRow !== null ? ((int) $evLatestRow['status_tuntas'] === 1) : null;
        $evLatestPredikat = $evLatestRow !== null ? (string) ($evLatestRow['predikat'] ?? '-') : null;
        $evPendingEssay = $ev !== null ? (int) $ev['pending_essay_cnt'] : 0;

        $quDone = $qu !== null ? (int) $qu['completed_count'] : 0;
        $quActive = $qu !== null ? (int) $qu['active_count'] : 0;
        $quPct = $totalQuestPub > 0 ? (int) min(100, round(($quDone / $totalQuestPub) * 100)) : 0;
        $rank = sibaca_compute_detective_rank($quDone);

        $badgeCount = $badgesByUid[$sid] ?? 0;
        $reflCount = $rf !== null ? (int) $rf['refl_count'] : 0;

        // Kumpulkan timestamp aktivitas terbaru di semua modul
        $timestamps = array_filter([
            $mat['last_at'] ?? null,
            $sq['last_at'] ?? null,
            $lk['last_at'] ?? null,
            $pr['last_at'] ?? null,
            $evLatestRow['submitted_at'] ?? null,
            $qu['last_at'] ?? null,
            $rf['last_at'] ?? null,
        ], static fn($v): bool => $v !== null && trim((string) $v) !== '');

        $lastActivityAt = null;
        if (!empty($timestamps)) {
            rsort($timestamps);
            $lastActivityAt = (string) $timestamps[0];
        }

        // Indikator aktif: memiliki aktivitas pada rentang tanggal filter, atau aktivitas/login dalam 14 hari terakhir
        $isActive = false;
        if ($hasDateFilter) {
            $isActive = !empty($timestamps);
        } else {
            $checkTs = $lastActivityAt !== null ? strtotime($lastActivityAt) : ($st['last_login_at'] ? strtotime((string) $st['last_login_at']) : false);
            $isActive = ($checkTs !== false && $checkTs >= $activeThresholdTs);
        }

        // Status penyelesaian keseluruhan siswa
        $avgCompletion = (int) round(($matPct + $sqPct + $lkPct + $quPct) / 4);
        $hasAnyProgress = ($matDone > 0 || $matReading > 0 || $sqDone > 0 || $sqDraft > 0 || $lkSub > 0 || $prAttempts > 0 || $evCount > 0 || $quDone > 0 || $quActive > 0);
        if ($matPct >= 100 && $lkPct >= 100 && $sqPct >= 100 && $evCount > 0) {
            $completionState = 'completed';
            $completionLabel = 'Selesai';
        } elseif ($hasAnyProgress) {
            $completionState = 'in_progress';
            $completionLabel = 'Berjalan';
        } else {
            $completionState = 'not_started';
            $completionLabel = 'Belum Mulai';
        }

        // Identifikasi siswa yang perlu perhatian guru
        $attentionReasons = [];
        if (!$isActive) {
            $attentionReasons[] = 'Belum ada aktivitas belajar terbaru';
        }
        if ($evLatestTuntas === false) {
            $attentionReasons[] = 'Evaluasi belum tuntas (Skor ' . (int) round((float) $evLatestScore) . ')';
        }
        if ($prAvg !== null && $prAvg < 70.0) {
            $attentionReasons[] = 'Rata-rata latihan < 70 (' . (int) round($prAvg) . ')';
        }
        if ($matDone === 0 && $lkSub === 0 && $evCount === 0) {
            $attentionReasons[] = 'Belum mengerjakan materi & LKPD';
        } elseif ($evCount === 0 && ($matDone > 0 || $lkSub > 0)) {
            $attentionReasons[] = 'Belum mengerjakan Evaluasi Akhir';
        }
        $needsAttention = !empty($attentionReasons);

        // Terapkan filter completion_status
        if ($parsedFilters['completion_status'] !== 'all' && $completionState !== $parsedFilters['completion_status']) {
            continue;
        }

        // Terapkan filter eval_status
        if ($parsedFilters['eval_status'] === 'tuntas' && $evLatestTuntas !== true) {
            continue;
        }
        if ($parsedFilters['eval_status'] === 'belum_tuntas' && $evLatestTuntas !== false) {
            continue;
        }
        if ($parsedFilters['eval_status'] === 'belum_ujian' && $evCount > 0) {
            continue;
        }
        if ($parsedFilters['eval_status'] === 'perlu_nilai_uraian' && $evPendingEssay === 0) {
            continue;
        }

        $monitoredStudents[] = [
            'id'                   => $sid,
            'username'             => (string) $st['username'],
            'nama_lengkap'         => (string) $st['nama_lengkap'],
            'class_id'             => (int) $st['class_id'],
            'kode_kelas'           => (string) $st['kode_kelas'],
            'nama_kelas'           => (string) $st['nama_kelas'],
            'xp_total'             => (int) $st['xp_total'],
            'streak_hari'          => (int) $st['streak_hari'],
            'rank_name'            => $rank['name'],
            'rank_tier'            => $rank['tier'],
            'is_active'            => $isActive,
            'last_login_at'        => $st['last_login_at'],
            'last_activity_at'     => $lastActivityAt,
            'last_activity_rel'    => sibaca_relative_time($lastActivityAt),
            'materi_done'          => $matDone,
            'materi_pct'           => $matPct,
            'sq3r_done'            => $sqDone,
            'sq3r_pct'             => $sqPct,
            'lkpd_submitted'       => $lkSub,
            'lkpd_graded'          => $lkGraded,
            'lkpd_pending'         => $lkPending,
            'lkpd_avg_skor'        => $lkAvg,
            'lkpd_pct'             => $lkPct,
            'practice_attempts'    => $prAttempts,
            'practice_avg'         => $prAvg,
            'practice_best'        => $prBest,
            'eval_count'           => $evCount,
            'eval_avg'             => $evAvg,
            'eval_latest_score'    => $evLatestScore,
            'eval_latest_tuntas'   => $evLatestTuntas,
            'eval_latest_predikat' => $evLatestPredikat,
            'eval_pending_essay'   => $evPendingEssay,
            'quest_done'           => $quDone,
            'quest_pct'            => $quPct,
            'badge_count'          => $badgeCount,
            'reflection_count'     => $reflCount,
            'overall_pct'          => $avgCompletion,
            'completion_state'     => $completionState,
            'completion_label'     => $completionLabel,
            'needs_attention'      => $needsAttention,
            'attention_reasons'    => $attentionReasons,
        ];
    }

    // Hitung KPI dari daftar siswa terfilter
    $totalStudents = count($monitoredStudents);
    $activeCount = 0;
    $sumXp = 0;
    $sumMatPct = 0;
    $sumLkpdPct = 0;
    $sumSq3rPct = 0;
    $sq3rDoneStudents = 0;
    $sumQuestPct = 0;
    $questDoneTotal = 0;
    $practiceScores = [];
    $evalScores = [];
    $attentionList = [];
    $evalDist = ['tuntas' => 0, 'belum_tuntas' => 0, 'belum_ujian' => 0];

    foreach ($monitoredStudents as $ms) {
        if ($ms['is_active']) {
            $activeCount++;
        }
        $sumXp += $ms['xp_total'];
        $sumMatPct += $ms['materi_pct'];
        $sumLkpdPct += $ms['lkpd_pct'];
        $sumSq3rPct += $ms['sq3r_pct'];
        if ($ms['sq3r_done'] > 0) {
            $sq3rDoneStudents++;
        }
        $sumQuestPct += $ms['quest_pct'];
        $questDoneTotal += $ms['quest_done'];

        if ($ms['practice_avg'] !== null) {
            $practiceScores[] = $ms['practice_avg'];
        }
        if ($ms['eval_latest_score'] !== null) {
            $evalScores[] = $ms['eval_latest_score'];
            if ($ms['eval_latest_tuntas']) {
                $evalDist['tuntas']++;
            } else {
                $evalDist['belum_tuntas']++;
            }
        } else {
            $evalDist['belum_ujian']++;
        }

        if ($ms['needs_attention']) {
            $attentionList[] = $ms;
        }
    }

    // Antrean LKPD dan Uraian Evaluasi yang menunggu penilaian guru (terbatas pada studentIds hasil filter)
    $filteredStudentIds = array_map(static fn(array $s): int => (int) $s['id'], $monitoredStudents);
    $pendingLkpdList = [];
    $pendingEvalList = [];
    $pendingLkpdTotal = 0;
    $pendingEvalTotal = 0;

    if (!empty($filteredStudentIds)) {
        $fPlace = implode(',', array_fill(0, count($filteredStudentIds), '?'));

        $stmtPendingLkpdCnt = $pdo->prepare(
            "SELECT COUNT(*)
             FROM lkpd_submissions ls
             WHERE ls.user_id IN ({$fPlace})
               AND ls.status_pengerjaan = 'terkumpul'"
        );
        $stmtPendingLkpdCnt->execute($filteredStudentIds);
        $pendingLkpdTotal = (int) $stmtPendingLkpdCnt->fetchColumn();

        $stmtPendingLkpd = $pdo->prepare(
            "SELECT ls.id AS submission_id, ls.user_id, ls.submitted_at, ls.nama_pengirim,
                    l.judul_lkpd, u.nama_lengkap, c.nama_kelas
             FROM lkpd_submissions ls
             INNER JOIN lkpd l ON l.id = ls.lkpd_id
             INNER JOIN users u ON u.id = ls.user_id
             LEFT JOIN classes c ON c.id = ls.class_id
             WHERE ls.user_id IN ({$fPlace})
               AND ls.status_pengerjaan = 'terkumpul'
             ORDER BY ls.submitted_at ASC
             LIMIT 12"
        );
        $stmtPendingLkpd->execute($filteredStudentIds);
        $pendingLkpdList = $stmtPendingLkpd->fetchAll();

        $stmtPendingEvalCnt = $pdo->prepare(
            "SELECT COUNT(*)
             FROM evaluation_sessions es
             WHERE es.user_id IN ({$fPlace})
               AND es.status_sesi IN ('selesai', 'waktu_habis')
               AND es.skor_uraian IS NULL
               AND EXISTS (
                   SELECT 1
                   FROM evaluation_questions eq
                   WHERE eq.evaluation_id = es.evaluation_id
                     AND eq.tipe_soal = 'uraian'
               )"
        );
        $stmtPendingEvalCnt->execute($filteredStudentIds);
        $pendingEvalTotal = (int) $stmtPendingEvalCnt->fetchColumn();

        $stmtPendingEval = $pdo->prepare(
            "SELECT es.id AS session_id, es.user_id, es.submitted_at, es.skor_pg,
                    e.judul_evaluasi, u.nama_lengkap
             FROM evaluation_sessions es
             INNER JOIN evaluations e ON e.id = es.evaluation_id
             INNER JOIN users u ON u.id = es.user_id
             WHERE es.user_id IN ({$fPlace})
               AND es.status_sesi IN ('selesai', 'waktu_habis')
               AND es.skor_uraian IS NULL
               AND EXISTS (
                   SELECT 1
                   FROM evaluation_questions eq
                   WHERE eq.evaluation_id = es.evaluation_id
                     AND eq.tipe_soal = 'uraian'
               )
             ORDER BY es.submitted_at ASC
             LIMIT 12"
        );
        $stmtPendingEval->execute($filteredStudentIds);
        $pendingEvalList = $stmtPendingEval->fetchAll();
    }

    // Data Grafik
    // A. Perbandingan Nilai Latihan vs Evaluasi per Siswa (maksimal 12 siswa pertama)
    $compLabels = [];
    $compPractice = [];
    $compEval = [];
    foreach (array_slice($monitoredStudents, 0, 12) as $ms) {
        $firstName = explode(' ', trim($ms['nama_lengkap']))[0] ?: $ms['nama_lengkap'];
        $compLabels[] = $firstName;
        $compPractice[] = $ms['practice_avg'] !== null ? round($ms['practice_avg'], 1) : 0;
        $compEval[] = $ms['eval_latest_score'] !== null ? round($ms['eval_latest_score'], 1) : 0;
    }

    // B. Tren Perkembangan Nilai (berdasarkan tanggal submit Latihan & Evaluasi)
    $trendPracticeByDay = [];
    $trendEvalByDay = [];
    if (!empty($filteredStudentIds)) {
        $fPlace = implode(',', array_fill(0, count($filteredStudentIds), '?'));
        $stmtTrendPr = $pdo->prepare(
            "SELECT DATE(pa.submitted_at) AS tgl, ROUND(AVG(pa.skor_persen), 1) AS avg_val
             FROM practice_attempts pa
             WHERE pa.user_id IN ({$fPlace}){$prDate['sql']}
             GROUP BY DATE(pa.submitted_at)
             ORDER BY tgl ASC
             LIMIT 14"
        );
        $stmtTrendPr->execute(array_merge($filteredStudentIds, $prDate['params']));
        foreach ($stmtTrendPr->fetchAll() as $tr) {
            $trendPracticeByDay[(string) $tr['tgl']] = (float) $tr['avg_val'];
        }

        $stmtTrendEv = $pdo->prepare(
            "SELECT DATE(es.submitted_at) AS tgl, ROUND(AVG(es.skor_akhir), 1) AS avg_val
             FROM evaluation_sessions es
             WHERE es.user_id IN ({$fPlace})
               AND es.status_sesi IN ('selesai', 'waktu_habis'){$evDate['sql']}
             GROUP BY DATE(es.submitted_at)
             ORDER BY tgl ASC
             LIMIT 14"
        );
        $stmtTrendEv->execute(array_merge($filteredStudentIds, $evDate['params']));
        foreach ($stmtTrendEv->fetchAll() as $te) {
            $trendEvalByDay[(string) $te['tgl']] = (float) $te['avg_val'];
        }
    }
    $allTrendDates = array_values(array_unique(array_merge(array_keys($trendPracticeByDay), array_keys($trendEvalByDay))));
    sort($allTrendDates);
    $trendLabels = [];
    $trendPracticeVals = [];
    $trendEvalVals = [];
    foreach ($allTrendDates as $dStr) {
        $ts = strtotime($dStr);
        $trendLabels[] = $ts !== false ? date('d M', $ts) : $dStr;
        $trendPracticeVals[] = $trendPracticeByDay[$dStr] ?? null;
        $trendEvalVals[] = $trendEvalByDay[$dStr] ?? null;
    }

    // C. Grafik Aktivitas Game per Level 1-10
    $questLevelLabels = [];
    $questLevelCounts = [];
    $stmtAllQ = $pdo->query("SELECT id, level_number FROM quests WHERE status_publikasi = 'dipublikasikan' ORDER BY level_number ASC");
    $pubQuests = $stmtAllQ->fetchAll();
    $questCompletedByQid = [];
    if (!empty($filteredStudentIds) && !empty($pubQuests)) {
        $fPlace = implode(',', array_fill(0, count($filteredStudentIds), '?'));
        $stmtQL = $pdo->prepare(
            "SELECT quest_id, COUNT(*) AS cnt
             FROM student_quest_progress
             WHERE user_id IN ({$fPlace}) AND status = 'completed'
             GROUP BY quest_id"
        );
        $stmtQL->execute($filteredStudentIds);
        foreach ($stmtQL->fetchAll() as $ql) {
            $questCompletedByQid[(int) $ql['quest_id']] = (int) $ql['cnt'];
        }
    }
    foreach ($pubQuests as $pq) {
        $questLevelLabels[] = 'Lv ' . (int) $pq['level_number'];
        $questLevelCounts[] = $questCompletedByQid[(int) $pq['id']] ?? 0;
    }

    $materiCompletionPct = $totalStudents > 0 ? (int) round($sumMatPct / $totalStudents) : 0;
    $lkpdCompletionPct   = $totalStudents > 0 ? (int) round($sumLkpdPct / $totalStudents) : 0;
    $sq3rCompletionPct   = $totalStudents > 0 ? (int) round($sumSq3rPct / $totalStudents) : 0;
    $questCompletionPct  = $totalStudents > 0 ? (int) round($sumQuestPct / $totalStudents) : 0;

    return [
        'forbidden_class' => false,
        'filters'         => $parsedFilters,
        'classes'         => $allowedClasses,
        'totals'          => [
            'materi_pub' => $totalMateriPub,
            'lkpd_pub'   => $totalLkpdPub,
            'sq3r_pub'   => $totalSq3rPub,
            'quest_pub'  => $totalQuestPub,
        ],
        'kpis' => [
            'total_students'        => $totalStudents,
            'active_students'       => $activeCount,
            'active_pct'            => $totalStudents > 0 ? (int) round(($activeCount / $totalStudents) * 100) : 0,
            'avg_practice_score'    => !empty($practiceScores) ? round(array_sum($practiceScores) / count($practiceScores), 1) : null,
            'avg_eval_score'        => !empty($evalScores) ? round(array_sum($evalScores) / count($evalScores), 1) : null,
            'materi_completion_pct' => $materiCompletionPct,
            'lkpd_completion_pct'   => $lkpdCompletionPct,
            'sq3r_completion_pct'   => $sq3rCompletionPct,
            'sq3r_done_count'       => $sq3rDoneStudents,
            'quest_completion_pct'  => $questCompletionPct,
            'quest_completed_total' => $questDoneTotal,
            'total_xp'              => $sumXp,
            'avg_xp'                => $totalStudents > 0 ? (int) round($sumXp / $totalStudents) : 0,
            'attention_count'       => count($attentionList),
            'pending_grade_count'   => $pendingLkpdTotal + $pendingEvalTotal,
        ],
        'attention_students' => $attentionList,
        'pending_grading'    => [
            'lkpd' => $pendingLkpdList,
            'eval' => $pendingEvalList,
        ],
        'students' => $monitoredStudents,
        'charts'   => [
            'module_completion' => [
                'labels' => ['Materi', 'SQ3R', 'E-LKPD', 'Misi Game'],
                'values' => [$materiCompletionPct, $sq3rCompletionPct, $lkpdCompletionPct, $questCompletionPct],
            ],
            'score_comparison' => [
                'labels'   => $compLabels,
                'practice' => $compPractice,
                'eval'     => $compEval,
            ],
            'score_trend' => [
                'labels'   => $trendLabels,
                'practice' => $trendPracticeVals,
                'eval'     => $trendEvalVals,
            ],
            'quest_levels' => [
                'labels' => $questLevelLabels,
                'counts' => $questLevelCounts,
            ],
            'eval_distribution' => $evalDist,
        ],
    ];
}

/**
 * Ambil rincian lengkap seluruh modul untuk halaman detail siswa (guru/siswa_detail.php).
 * WAJIB menerima siswa yang sudah lolos verifikasi require_student_scope().
 *
 * @return array<string, mixed>
 */
function sibaca_get_student_monitoring_detail(PDO $pdo, array $student): array
{
    $studentId = (int) $student['id'];
    $dashStats = get_student_dashboard_stats($pdo, $studentId);

    // 1. Seluruh Materi beserta status belajar siswa
    $stmtMaterials = $pdo->prepare(
        "SELECT m.id, m.urutan_topik, m.judul_materi, m.kategori, m.estimasi_menit,
                COALESCE(mp.status, 'belum_mulai') AS progress_status,
                COALESCE(mp.persen_baca, 0) AS persen_baca,
                mp.mini_quiz_passed, mp.last_accessed_at, mp.completed_at
         FROM materials m
         LEFT JOIN material_progress mp
           ON mp.material_id = m.id AND mp.user_id = :uid
         WHERE m.status_publikasi = 'dipublikasikan'
         ORDER BY m.urutan_topik ASC, m.id ASC"
    );
    $stmtMaterials->execute([':uid' => $studentId]);
    $materials = $stmtMaterials->fetchAll();

    // 2. Riwayat Aktivitas SQ3R
    $stmtSq3r = $pdo->prepare(
        "SELECT ss.*, sa.judul_bacaan
         FROM sq3r_submissions ss
         LEFT JOIN sq3r_activities sa ON sa.id = ss.sq3r_activity_id
         WHERE ss.user_id = :uid
         ORDER BY ss.updated_at DESC, ss.id DESC"
    );
    $stmtSq3r->execute([':uid' => $studentId]);
    $sq3rList = $stmtSq3r->fetchAll();

    // 3. Riwayat E-LKPD + status & nilai guru
    $stmtLkpd = $pdo->prepare(
        "SELECT l.id AS lkpd_id, l.kode_lkpd, l.judul_lkpd, l.topik, l.tipe_pengerjaan, l.skor_maks,
                l.label_q1, l.label_q2, l.label_q3,
                ls.id AS submission_id, ls.nama_pengirim, ls.anggota_kelompok,
                ls.gagasan_utama, ls.informasi_penting, ls.jawaban_lkpd, ls.catatan_lkpd,
                COALESCE(ls.status_pengerjaan, 'belum_dikerjakan') AS status_pengerjaan,
                ls.skor, ls.umpan_balik_guru, ls.submitted_at, ls.graded_at,
                grader.nama_lengkap AS grader_nama
         FROM lkpd l
         LEFT JOIN lkpd_submissions ls
           ON ls.lkpd_id = l.id AND ls.user_id = :uid
         LEFT JOIN users grader ON grader.id = ls.graded_by
         WHERE l.status_publikasi = 'dipublikasikan'
         ORDER BY l.id ASC"
    );
    $stmtLkpd->execute([':uid' => $studentId]);
    $lkpdList = $stmtLkpd->fetchAll();

    // 4. Riwayat Latihan Soal
    $stmtPractice = $pdo->prepare(
        "SELECT pa.id, pa.practice_set_id, pa.jumlah_benar, pa.total_soal, pa.skor_persen, pa.submitted_at,
                ps.judul_paket, ps.kode_paket
         FROM practice_attempts pa
         INNER JOIN practice_sets ps ON ps.id = pa.practice_set_id
         WHERE pa.user_id = :uid
         ORDER BY pa.submitted_at DESC, pa.id DESC
         LIMIT 30"
    );
    $stmtPractice->execute([':uid' => $studentId]);
    $practiceList = $stmtPractice->fetchAll();

    // 5. Progres Misi Game 10 Level + Riwayat Pengumpulan Laporan Detektif
    $stmtQuests = $pdo->prepare(
        "SELECT q.id, q.level_number, q.title, q.location, q.difficulty, q.reward_xp,
                COALESCE(sqp.status, IF(q.level_number = 1, 'available', 'locked')) AS status_level,
                COALESCE(sqp.attempts_count, 0) AS attempts_count,
                COALESCE(sqp.xp_awarded, 0) AS xp_awarded,
                sqp.started_at, sqp.completed_at
         FROM quests q
         LEFT JOIN student_quest_progress sqp
           ON sqp.quest_id = q.id AND sqp.user_id = :uid
         WHERE q.status_publikasi = 'dipublikasikan'
         ORDER BY q.level_number ASC"
    );
    $stmtQuests->execute([':uid' => $studentId]);
    $questRows = $stmtQuests->fetchAll();

    $stmtQuestSubs = $pdo->prepare(
        "SELECT qs.id, qs.quest_id, qs.attempt_number, qs.jawaban_quest, qs.hasil_pengamatan,
                qs.jawaban_pemahaman, qs.kesimpulan_siswa, qs.is_correct, qs.status_transisi, qs.submitted_at,
                q.level_number, q.title AS quest_title
         FROM quest_submissions qs
         INNER JOIN quests q ON q.id = qs.quest_id
         WHERE qs.user_id = :uid
         ORDER BY qs.submitted_at DESC, qs.id DESC
         LIMIT 20"
    );
    $stmtQuestSubs->execute([':uid' => $studentId]);
    $questSubmissions = $stmtQuestSubs->fetchAll();

    // 6. Riwayat Evaluasi Sumatif & Jawaban Uraian (untuk diperiksa/dinilai guru)
    $stmtEvalSessions = $pdo->prepare(
        "SELECT es.*, e.judul_evaluasi, e.kkm, e.durasi_menit
         FROM evaluation_sessions es
         INNER JOIN evaluations e ON e.id = es.evaluation_id
         WHERE es.user_id = :uid
         ORDER BY es.started_at DESC, es.id DESC
         LIMIT 20"
    );
    $stmtEvalSessions->execute([':uid' => $studentId]);
    $evalSessions = $stmtEvalSessions->fetchAll();

    $evalEssaysBySession = [];
    if (!empty($evalSessions)) {
        $sesIds = array_map(static fn(array $r): int => (int) $r['id'], $evalSessions);
        $sPlace = implode(',', array_fill(0, count($sesIds), '?'));
        $stmtEssays = $pdo->prepare(
            "SELECT ea.session_id, ea.question_id, ea.jawaban_uraian, ea.poin_diperoleh,
                    eq.urutan, eq.pertanyaan, eq.bobot_skor, eq.rubrik_uraian
             FROM evaluation_answers ea
             INNER JOIN evaluation_questions eq ON eq.id = ea.question_id
             WHERE ea.session_id IN ({$sPlace}) AND eq.tipe_soal = 'uraian'
             ORDER BY eq.urutan ASC"
        );
        $stmtEssays->execute($sesIds);
        foreach ($stmtEssays->fetchAll() as $er) {
            $evalEssaysBySession[(int) $er['session_id']][] = $er;
        }
    }

    // 7. Riwayat Refleksi Siswa
    $stmtRefl = $pdo->prepare(
        "SELECT r.*, c.nama_kelas
         FROM reflections r
         LEFT JOIN classes c ON c.id = r.class_id
         WHERE r.user_id = :uid
         ORDER BY r.created_at DESC, r.id DESC
         LIMIT 30"
    );
    $stmtRefl->execute([':uid' => $studentId]);
    $reflections = $stmtRefl->fetchAll();

    // 8. Riwayat XP
    $stmtXp = $pdo->prepare(
        "SELECT source_type, xp_amount, keterangan, created_at
         FROM xp_transactions
         WHERE user_id = :uid
         ORDER BY created_at DESC, id DESC
         LIMIT 25"
    );
    $stmtXp->execute([':uid' => $studentId]);
    $xpLogs = $stmtXp->fetchAll();

    // 9. Data Grafik Perkembangan Nilai Siswa (kronologis)
    $scoreTimeline = [];
    foreach (array_reverse($practiceList) as $pa) {
        $ts = strtotime((string) $pa['submitted_at']);
        $scoreTimeline[] = [
            'label'    => ($ts !== false ? date('d M', $ts) : '-') . ' (Lat)',
            'practice' => round((float) $pa['skor_persen'], 1),
            'eval'     => null,
        ];
    }
    foreach (array_reverse($evalSessions) as $es) {
        if (!in_array((string) $es['status_sesi'], ['selesai', 'waktu_habis'], true)) {
            continue;
        }
        $ts = !empty($es['submitted_at']) ? strtotime((string) $es['submitted_at']) : false;
        $scoreTimeline[] = [
            'label'    => ($ts !== false ? date('d M', $ts) : '-') . ' (Eval)',
            'practice' => null,
            'eval'     => round((float) $es['skor_akhir'], 1),
        ];
    }

    return [
        'student'              => $dashStats['user'],
        'module_progress'      => $dashStats['module_progress'],
        'quest_summary'        => $dashStats['quest_summary'],
        'badges'               => $dashStats['badges'],
        'materials'            => $materials,
        'sq3r_submissions'     => $sq3rList,
        'lkpd_list'            => $lkpdList,
        'practice_attempts'    => $practiceList,
        'quest_rows'           => $questRows,
        'quest_submissions'    => $questSubmissions,
        'evaluation_sessions'  => $evalSessions,
        'eval_essays_by_ses'   => $evalEssaysBySession,
        'reflections'          => $reflections,
        'xp_logs'              => $xpLogs,
        'score_timeline_chart' => [
            'labels'   => array_column($scoreTimeline, 'label'),
            'practice' => array_column($scoreTimeline, 'practice'),
            'eval'     => array_column($scoreTimeline, 'eval'),
        ],
    ];
}
