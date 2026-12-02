<?php
declare(strict_types=1);

/**
 * Layanan Statistik & Progres Dashboard Siswa SIBACA (Modul 1 - Phase 5)
 * Seluruh data diambil langsung dari MySQL via PDO prepared statements
 * berdasarkan user_id terverifikasi dari session (tanpa kunci jawaban).
 */

/**
 * Format timestamp SQL menjadi waktu relatif ramah anak (Bahasa Indonesia).
 */
function sibaca_relative_time(?string $datetime): string
{
    if ($datetime === null || trim($datetime) === '') {
        return '-';
    }
    $ts = strtotime($datetime);
    if ($ts === false) {
        return '-';
    }

    $diff = time() - $ts;
    if ($diff < 60) {
        return 'Baru saja';
    }
    if ($diff < 3600) {
        $mins = (int) floor($diff / 60);
        return $mins . ' menit yang lalu';
    }
    if ($diff < 86400) {
        $hours = (int) floor($diff / 3600);
        return $hours . ' jam yang lalu';
    }
    if ($diff < 604800) {
        $days = (int) floor($diff / 86400);
        return $days . ' hari yang lalu';
    }

    return date('d M Y, H:i', $ts);
}

/**
 * Hitung pangkat detektif berdasarkan jumlah misi selesai.
 *
 * @return array{name: string, tier: int}
 */
function sibaca_compute_detective_rank(int $completedQuests): array
{
    if ($completedQuests >= 10) {
        return ['name' => 'Master Detektif SIBACA', 'tier' => 5];
    }
    if ($completedQuests >= 7) {
        return ['name' => 'Detektif Utama (Ahli)', 'tier' => 4];
    }
    if ($completedQuests >= 4) {
        return ['name' => 'Detektif Madya', 'tier' => 3];
    }
    if ($completedQuests >= 1) {
        return ['name' => 'Detektif Penyelidik', 'tier' => 2];
    }
    return ['name' => 'Detektif Pemula', 'tier' => 1];
}

/**
 * Ambil statistik, progres modul, lencana, dan riwayat aktivitas terbaru siswa dari MySQL.
 */
function get_student_dashboard_stats(PDO $pdo, int $userId): array
{
    // 1. Profil dasar & kelas aktif
    $stmtUser = $pdo->prepare(
        'SELECT id, username, nama_lengkap, role, preferensi_font, xp_total, streak_hari
         FROM users
         WHERE id = :uid
         LIMIT 1'
    );
    $stmtUser->execute([':uid' => $userId]);
    $userRow = $stmtUser->fetch();

    if ($userRow === false) {
        throw new RuntimeException('Data akun tidak ditemukan.');
    }

    $kelasNama = 'Belum Terdaftar Kelas';
    $tahunAjaran = '';
    $stmtKelas = $pdo->prepare(
        "SELECT c.nama_kelas, c.tahun_ajaran
         FROM class_enrollments ce
         INNER JOIN classes c ON c.id = ce.class_id AND c.is_active = 1
         WHERE ce.user_id = :uid AND ce.peran_kelas = 'siswa'
         ORDER BY ce.is_primary DESC, ce.id ASC
         LIMIT 1"
    );
    $stmtKelas->execute([':uid' => $userId]);
    $kelasRow = $stmtKelas->fetch();
    if ($kelasRow !== false) {
        $kelasNama = (string) $kelasRow['nama_kelas'];
        $tahunAjaran = (string) $kelasRow['tahun_ajaran'];
    } elseif ($userRow['role'] === 'guru') {
        $kelasNama = 'Pendidik / Guru';
    } elseif ($userRow['role'] === 'admin') {
        $kelasNama = 'Administrator Sekolah';
    }

    // 2. XP dalam 7 hari terakhir (dari ledger xp_transactions)
    $stmtXpWeek = $pdo->prepare(
        'SELECT COALESCE(SUM(xp_amount), 0)
         FROM xp_transactions
         WHERE user_id = :uid
           AND created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)'
    );
    $stmtXpWeek->execute([':uid' => $userId]);
    $xpThisWeek = (int) $stmtXpWeek->fetchColumn();

    // 3. Progres Quest 10 Level & Misi Hari Ini (tanpa mengirim kunci jawaban/options)
    $stmtTotalQuests = $pdo->query(
        "SELECT COUNT(*) FROM quests WHERE status_publikasi = 'dipublikasikan'"
    );
    $totalQuests = max(1, (int) $stmtTotalQuests->fetchColumn());

    $stmtDoneQuests = $pdo->prepare(
        "SELECT COUNT(*)
         FROM student_quest_progress sqp
         INNER JOIN quests q ON q.id = sqp.quest_id AND q.status_publikasi = 'dipublikasikan'
         WHERE sqp.user_id = :uid AND sqp.status = 'completed'"
    );
    $stmtDoneQuests->execute([':uid' => $userId]);
    $completedQuests = (int) $stmtDoneQuests->fetchColumn();
    $questPct = (int) min(100, round(($completedQuests / $totalQuests) * 100));
    $rank = sibaca_compute_detective_rank($completedQuests);

    $stmtTodayQuest = $pdo->prepare(
        "SELECT q.id, q.level_number, q.quest_code, q.title, q.location, q.description,
                q.difficulty, q.estimated_minutes, q.reward_xp,
                COALESCE(sqp.status, IF(q.level_number = 1, 'available', 'locked')) AS student_status
         FROM quests q
         LEFT JOIN student_quest_progress sqp
           ON sqp.quest_id = q.id AND sqp.user_id = :uid
         WHERE q.status_publikasi = 'dipublikasikan'
         ORDER BY
           CASE COALESCE(sqp.status, IF(q.level_number = 1, 'available', 'locked'))
             WHEN 'in_progress' THEN 1
             WHEN 'available' THEN 2
             WHEN 'submitted' THEN 3
             WHEN 'locked' THEN 4
             ELSE 5
           END ASC,
           q.level_number ASC
         LIMIT 1"
    );
    $stmtTodayQuest->execute([':uid' => $userId]);
    $todayQuestRow = $stmtTodayQuest->fetch();
    $todayQuest = $todayQuestRow !== false ? [
        'id'                => (int) $todayQuestRow['id'],
        'level_number'      => (int) $todayQuestRow['level_number'],
        'quest_code'        => (string) $todayQuestRow['quest_code'],
        'title'             => (string) $todayQuestRow['title'],
        'location'          => (string) $todayQuestRow['location'],
        'description'       => (string) $todayQuestRow['description'],
        'difficulty'        => (string) $todayQuestRow['difficulty'],
        'estimated_minutes' => (int) $todayQuestRow['estimated_minutes'],
        'reward_xp'         => (int) $todayQuestRow['reward_xp'],
        'status'            => (string) $todayQuestRow['student_status'],
    ] : null;

    // 4. Materi & "Terakhir Dipelajari"
    $stmtTotalMat = $pdo->query(
        "SELECT COUNT(*) FROM materials WHERE status_publikasi = 'dipublikasikan'"
    );
    $totalMateri = max(1, (int) $stmtTotalMat->fetchColumn());

    $stmtDoneMat = $pdo->prepare(
        "SELECT COUNT(*)
         FROM material_progress mp
         INNER JOIN materials m ON m.id = mp.material_id AND m.status_publikasi = 'dipublikasikan'
         WHERE mp.user_id = :uid AND mp.status = 'selesai'"
    );
    $stmtDoneMat->execute([':uid' => $userId]);
    $completedMateri = (int) $stmtDoneMat->fetchColumn();
    $materiPct = (int) min(100, round(($completedMateri / $totalMateri) * 100));

    $stmtContinueMat = $pdo->prepare(
        "SELECT m.id, m.urutan_topik, m.judul_materi, m.kategori, m.deskripsi_singkat,
                COALESCE(mp.status, 'belum_mulai') AS progress_status,
                COALESCE(mp.persen_baca, 0) AS persen_baca
         FROM materials m
         LEFT JOIN material_progress mp
           ON mp.material_id = m.id AND mp.user_id = :uid
         WHERE m.status_publikasi = 'dipublikasikan'
         ORDER BY
           CASE COALESCE(mp.status, 'belum_mulai')
             WHEN 'sedang_dibaca' THEN 1
             WHEN 'belum_mulai' THEN 2
             ELSE 3
           END ASC,
           mp.last_accessed_at DESC,
           m.urutan_topik ASC
         LIMIT 1"
    );
    $stmtContinueMat->execute([':uid' => $userId]);
    $contMatRow = $stmtContinueMat->fetch();
    $continueMaterial = $contMatRow !== false ? [
        'id'           => (int) $contMatRow['id'],
        'urutan_topik' => (int) $contMatRow['urutan_topik'],
        'judul'        => (string) $contMatRow['judul_materi'],
        'kategori'     => (string) $contMatRow['kategori'],
        'deskripsi'    => (string) $contMatRow['deskripsi_singkat'],
        'status'       => (string) $contMatRow['progress_status'],
        'persen_baca'  => (int) $contMatRow['persen_baca'],
        'url'          => 'detail-materi.php?id=' . (int) $contMatRow['id'],
    ] : null;

    // 5. Progres SQ3R
    $stmtSq3r = $pdo->prepare(
        "SELECT id, judul_teks, tahap_terakhir, jawaban_survey, pertanyaan_1, kata_kunci,
                gagasan_utama, kesimpulan, status, updated_at
         FROM sq3r_submissions
         WHERE user_id = :uid
         ORDER BY updated_at DESC
         LIMIT 1"
    );
    $stmtSq3r->execute([':uid' => $userId]);
    $sq3rRow = $stmtSq3r->fetch();

    $stmtTotalSq3r = $pdo->query(
        "SELECT COUNT(*) FROM sq3r_activities WHERE status_publikasi = 'dipublikasikan'"
    );
    $totalSq3r = max(1, (int) $stmtTotalSq3r->fetchColumn());

    $stmtSq3rCount = $pdo->prepare(
        "SELECT COUNT(DISTINCT ss.sq3r_activity_id)
         FROM sq3r_submissions ss
         INNER JOIN sq3r_activities sa ON sa.id = ss.sq3r_activity_id AND sa.status_publikasi = 'dipublikasikan'
         WHERE ss.user_id = :uid AND ss.status = 'selesai'"
    );
    $stmtSq3rCount->execute([':uid' => $userId]);
    $sq3rCompletedCount = (int) $stmtSq3rCount->fetchColumn();

    if ($sq3rCompletedCount > 0) {
        $sq3rPct = (int) min(100, round(($sq3rCompletedCount / $totalSq3r) * 100));
        $sq3rMeta = $totalSq3r > 1
            ? ($sq3rCompletedCount . ' dari ' . $totalSq3r . ' aktivitas SQ3R tuntas')
            : ($sq3rCompletedCount . ' aktivitas SQ3R tuntas');
    } elseif ($sq3rRow !== false) {
        $filledSteps = 0;
        if (!empty($sq3rRow['jawaban_survey'])) $filledSteps++;
        if (!empty($sq3rRow['pertanyaan_1'])) $filledSteps++;
        if (!empty($sq3rRow['kata_kunci'])) $filledSteps++;
        if (!empty($sq3rRow['gagasan_utama'])) $filledSteps++;
        if (!empty($sq3rRow['kesimpulan'])) $filledSteps++;
        $stepsDone = max((int) $sq3rRow['tahap_terakhir'], $filledSteps);
        $stepsDone = min(5, max(0, $stepsDone));
        $sq3rPct = (int) round(($stepsDone / 5) * 100);
        if ($totalSq3r > 1) {
            $sq3rPct = (int) min(95, round($sq3rPct / $totalSq3r));
        }
        $sq3rMeta = $stepsDone . ' dari 5 langkah draft';
    } else {
        $sq3rPct = 0;
        $sq3rMeta = 'Belum dikerjakan';
    }

    // 6. Progres E-LKPD
    $stmtTotalLkpd = $pdo->query(
        "SELECT COUNT(*) FROM lkpd WHERE status_publikasi = 'dipublikasikan'"
    );
    $totalLkpd = max(1, (int) $stmtTotalLkpd->fetchColumn());

    $stmtDoneLkpd = $pdo->prepare(
        "SELECT COUNT(DISTINCT ls.lkpd_id)
         FROM lkpd_submissions ls
         INNER JOIN lkpd l ON l.id = ls.lkpd_id AND l.status_publikasi = 'dipublikasikan'
         WHERE ls.user_id = :uid AND ls.status_pengerjaan IN ('terkumpul', 'dinilai')"
    );
    $stmtDoneLkpd->execute([':uid' => $userId]);
    $submittedLkpd = (int) $stmtDoneLkpd->fetchColumn();
    $lkpdPct = (int) min(100, round(($submittedLkpd / $totalLkpd) * 100));

    // 7. Progres Latihan Soal
    $stmtLatihan = $pdo->prepare(
        'SELECT jumlah_benar, total_soal, skor_persen, submitted_at
         FROM practice_attempts
         WHERE user_id = :uid
         ORDER BY submitted_at DESC
         LIMIT 1'
    );
    $stmtLatihan->execute([':uid' => $userId]);
    $latihanRow = $stmtLatihan->fetch();

    if ($latihanRow !== false) {
        $latihanPct = (int) min(100, max(0, round((float) $latihanRow['skor_persen'])));
        $latihanMeta = (int) $latihanRow['jumlah_benar'] . ' dari ' . (int) $latihanRow['total_soal'] . ' soal benar';
    } else {
        $latihanPct = 0;
        $latihanMeta = 'Belum dikerjakan';
    }

    // 8. Progres Evaluasi Akhir
    $stmtEval = $pdo->prepare(
        "SELECT skor_akhir, predikat, kategori_nilai, status_tuntas, submitted_at
         FROM evaluation_sessions
         WHERE user_id = :uid AND status_sesi IN ('selesai', 'waktu_habis')
         ORDER BY submitted_at DESC
         LIMIT 1"
    );
    $stmtEval->execute([':uid' => $userId]);
    $evalRow = $stmtEval->fetch();

    if ($evalRow !== false) {
        $evalScore = (int) min(100, max(0, round((float) $evalRow['skor_akhir'])));
        $evalPredikat = (string) ($evalRow['predikat'] ?: 'Selesai');
        $evalMeta = 'Skor: ' . $evalScore . ' / 100 (' . $evalPredikat . ')';
    } else {
        $evalScore = 0;
        $evalMeta = 'Belum dikerjakan';
    }

    // 9. Prestasi & Lencana (badges + user_badges)
    $stmtBadges = $pdo->prepare(
        "SELECT b.id, b.kode_badge, b.nama_lencana, b.kategori, b.deskripsi,
                b.icon_class, b.warna_hex, b.xp_bonus,
                IF(ub.id IS NOT NULL, 1, 0) AS is_unlocked,
                ub.earned_at
         FROM badges b
         LEFT JOIN user_badges ub
           ON ub.badge_id = b.id AND ub.user_id = :uid
         ORDER BY is_unlocked DESC, ub.earned_at DESC, b.id ASC"
    );
    $stmtBadges->execute([':uid' => $userId]);
    $badgeRows = $stmtBadges->fetchAll();

    $badges = [];
    $unlockedBadgesCount = 0;
    foreach ($badgeRows as $b) {
        $unlocked = (int) $b['is_unlocked'] === 1;
        if ($unlocked) {
            $unlockedBadgesCount++;
        }
        $badges[] = [
            'id'           => (int) $b['id'],
            'kode_badge'   => (string) $b['kode_badge'],
            'nama_lencana' => (string) $b['nama_lencana'],
            'kategori'     => (string) $b['kategori'],
            'deskripsi'    => (string) $b['deskripsi'],
            'icon_class'   => (string) $b['icon_class'],
            'warna_hex'    => (string) $b['warna_hex'],
            'xp_bonus'     => (int) $b['xp_bonus'],
            'is_unlocked'  => $unlocked,
            'earned_at'    => $b['earned_at'] ? sibaca_relative_time((string) $b['earned_at']) : null,
        ];
    }

    // 10. Aktivitas Terakhir (hanya riwayat nyata milik user_id terkait)
    $stmtActivities = $pdo->prepare(
        "SELECT dot_type, activity_text, event_at FROM (
            SELECT 'success' AS dot_type,
                   CONCAT(IF(mp.status = 'selesai', 'Menyelesaikan materi: ', 'Membaca materi: '), m.judul_materi) AS activity_text,
                   COALESCE(mp.completed_at, mp.last_accessed_at) AS event_at
            FROM material_progress mp
            INNER JOIN materials m ON m.id = mp.material_id
            WHERE mp.user_id = :uid1 AND COALESCE(mp.completed_at, mp.last_accessed_at) IS NOT NULL

            UNION ALL

            SELECT 'purple' AS dot_type,
                   CONCAT(IF(ss.status = 'selesai', 'Menuntaskan SQ3R: ', 'Menyimpan draft SQ3R: '), ss.judul_teks) AS activity_text,
                   COALESCE(ss.submitted_at, ss.updated_at) AS event_at
            FROM sq3r_submissions ss
            WHERE ss.user_id = :uid2

            UNION ALL

            SELECT 'info' AS dot_type,
                   CONCAT('Mengumpulkan ', l.judul_lkpd, IF(ls.skor IS NOT NULL, CONCAT(' (Nilai: ', ls.skor, ')'), '')) AS activity_text,
                   ls.submitted_at AS event_at
            FROM lkpd_submissions ls
            INNER JOIN lkpd l ON l.id = ls.lkpd_id
            WHERE ls.user_id = :uid3
              AND ls.status_pengerjaan IN ('terkumpul', 'dinilai')

            UNION ALL

            SELECT 'primary' AS dot_type,
                   CONCAT('Mengerjakan Latihan Soal (Skor: ', ROUND(pa.skor_persen), '/100)') AS activity_text,
                   pa.submitted_at AS event_at
            FROM practice_attempts pa
            WHERE pa.user_id = :uid4

            UNION ALL

            SELECT 'success' AS dot_type,
                   CONCAT('Menyelesaikan Evaluasi Akhir (Skor: ', ROUND(es.skor_akhir), '/100)') AS activity_text,
                   es.submitted_at AS event_at
            FROM evaluation_sessions es
            WHERE es.user_id = :uid5 AND es.submitted_at IS NOT NULL

            UNION ALL

            SELECT 'purple' AS dot_type,
                   CONCAT('Mengirim Laporan Detektif Level ', q.level_number, ': ', q.title) AS activity_text,
                   qs.submitted_at AS event_at
            FROM quest_submissions qs
            INNER JOIN quests q ON q.id = qs.quest_id
            WHERE qs.user_id = :uid6

            UNION ALL

            SELECT 'reward' AS dot_type,
                   CONCAT('Meraih Lencana: ', b.nama_lencana) AS activity_text,
                   ub.earned_at AS event_at
            FROM user_badges ub
            INNER JOIN badges b ON b.id = ub.badge_id
            WHERE ub.user_id = :uid7

            UNION ALL

            SELECT 'info' AS dot_type,
                   CONCAT('Mengisi Jurnal Refleksi: ', r.topik_refleksi) AS activity_text,
                   r.created_at AS event_at
            FROM reflections r
            WHERE r.user_id = :uid8
         ) AS combined_activities
         ORDER BY event_at DESC
         LIMIT 5"
    );
    $stmtActivities->execute([
        ':uid1' => $userId,
        ':uid2' => $userId,
        ':uid3' => $userId,
        ':uid4' => $userId,
        ':uid5' => $userId,
        ':uid6' => $userId,
        ':uid7' => $userId,
        ':uid8' => $userId,
    ]);
    $actRows = $stmtActivities->fetchAll();

    $recentActivities = [];
    foreach ($actRows as $act) {
        $recentActivities[] = [
            'dot_type'      => (string) $act['dot_type'],
            'text'          => (string) $act['activity_text'],
            'event_at'      => (string) $act['event_at'],
            'relative_time' => sibaca_relative_time((string) $act['event_at']),
        ];
    }

    // 11. Notifikasi belajar nyata berbasis status database siswa
    $notifications = [];
    foreach ($badges as $b) {
        if ($b['is_unlocked']) {
            $notifications[] = [
                'icon'       => 'bi-star-fill',
                'bg_class'   => 'bg-warning-subtle text-warning-emphasis',
                'title'      => 'Lencana Diraih!',
                'message'    => 'Selamat! Lencana ' . $b['nama_lencana'] . ' sudah masuk ke koleksimu.',
                'time_label' => $b['earned_at'] ?? 'Baru saja',
            ];
            break;
        }
    }
    if ($continueMaterial !== null) {
        $notifications[] = [
            'icon'       => 'bi-book-half',
            'bg_class'   => 'bg-primary-subtle text-primary',
            'title'      => $continueMaterial['status'] === 'selesai' ? 'Materi Telah Tuntas' : 'Materi Siap Dipelajari',
            'message'    => $continueMaterial['judul'] . ' menunggu untuk dipelajari.',
            'time_label' => 'Modul Materi',
        ];
    }
    if ($todayQuest !== null && $todayQuest['status'] !== 'completed') {
        $notifications[] = [
            'icon'       => 'bi-compass-fill',
            'bg_class'   => 'bg-success-subtle text-success',
            'title'      => 'Misi Detektif Level ' . $todayQuest['level_number'],
            'message'    => $todayQuest['title'] . ' di ' . $todayQuest['location'] . ' siap diselidiki (+' . $todayQuest['reward_xp'] . ' XP).',
            'time_label' => 'Game Petualangan',
        ];
    }

    return [
        'user' => [
            'id'              => (int) $userRow['id'],
            'username'        => (string) $userRow['username'],
            'nama_lengkap'    => (string) $userRow['nama_lengkap'],
            'role'            => (string) $userRow['role'],
            'kelas_nama'      => $kelasNama,
            'tahun_ajaran'    => $tahunAjaran,
            'preferensi_font' => (string) $userRow['preferensi_font'],
            'xp_total'        => (int) $userRow['xp_total'],
            'xp_this_week'    => $xpThisWeek,
            'streak_hari'     => (int) $userRow['streak_hari'],
            'rank_name'       => $rank['name'],
            'rank_tier'       => $rank['tier'],
        ],
        'quest_summary' => [
            'completed_quests' => $completedQuests,
            'total_quests'     => $totalQuests,
            'completion_pct'   => $questPct,
            'today_quest'      => $todayQuest,
        ],
        'continue_material' => $continueMaterial,
        'module_progress' => [
            'materi' => [
                'completed' => $completedMateri,
                'total'     => $totalMateri,
                'pct'       => $materiPct,
                'meta'      => $completedMateri . ' dari ' . $totalMateri . ' topik',
            ],
            'sq3r' => [
                'completed_count' => $sq3rCompletedCount,
                'pct'             => $sq3rPct,
                'meta'            => $sq3rMeta,
            ],
            'elkpd' => [
                'submitted' => $submittedLkpd,
                'total'     => $totalLkpd,
                'pct'       => $lkpdPct,
                'meta'      => $submittedLkpd . ' dari ' . $totalLkpd . ' LKPD terkumpul',
            ],
            'latihan' => [
                'pct'  => $latihanPct,
                'meta' => $latihanMeta,
            ],
            'evaluasi' => [
                'score' => $evalScore,
                'pct'   => $evalScore,
                'meta'  => $evalMeta,
            ],
        ],
        'badges' => [
            'unlocked_count' => $unlockedBadgesCount,
            'total_count'    => count($badges),
            'items'          => $badges,
        ],
        'recent_activities' => $recentActivities,
        'notifications'     => $notifications,
    ];
}
