<?php
declare(strict_types=1);

/**
 * Endpoint API Monitoring Guru (GET)
 * - Wajib login & role 'guru' atau 'admin'
 * - Memvalidasi batas kelas binaan guru di server (403 jika mencoba mengakses class_id / student_id kelas lain)
 * - Mendukung format JSON serta ekspor laporan CSV (?export=csv)
 */

require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_once dirname(__DIR__) . '/includes/teacher_dashboard_service.php';

$actor = require_role(['guru', 'admin']);

try {
    $pdo = sibaca_db();
    $action = trim((string) ($_GET['action'] ?? 'summary'));

    if ($action === 'student_detail') {
        $studentId = filter_input(INPUT_GET, 'student_id', FILTER_VALIDATE_INT) ?: 0;
        $student = require_student_scope($pdo, $studentId);
        $detail = sibaca_get_student_monitoring_detail($pdo, $student);

        json_response([
            'ok'         => true,
            'csrf_token' => csrf_token(),
            'data'       => $detail,
        ], 200);
    }

    $data = sibaca_get_teacher_dashboard_data($pdo, $actor, $_GET);
    if (!empty($data['forbidden_class'])) {
        json_response([
            'ok'      => false,
            'error'   => 'forbidden',
            'message' => (string) ($data['message'] ?? 'Akses kelas ditolak.'),
        ], 403);
    }

    if (($_GET['export'] ?? '') === 'csv') {
        $filename = 'laporan-monitoring-guru-' . date('Ymd-His') . '.csv';
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

        $out = fopen('php://output', 'w');
        if ($out !== false) {
            // UTF-8 BOM agar terbaca rapi di Microsoft Excel
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, [
                'NISN',
                'Nama Siswa',
                'Kelas',
                'Status Aktif',
                'Total XP',
                'Pangkat Detektif',
                'Progres Materi (%)',
                'Progres SQ3R (%)',
                'Progres LKPD (%)',
                'Rata-rata Latihan',
                'Nilai Evaluasi Terbaru',
                'Status Ketuntasan Evaluasi',
                'Misi Game Selesai',
                'Lencana',
                'Status Penyelesaian',
                'Aktivitas Terakhir',
                'Catatan Perhatian',
            ]);

            foreach ($data['students'] as $st) {
                $tuntasLabel = $st['eval_latest_tuntas'] === null
                    ? 'Belum Ujian'
                    : ($st['eval_latest_tuntas'] ? 'Tuntas (' . $st['eval_latest_predikat'] . ')' : 'Perlu Penguatan');

                fputcsv($out, [
                    sibaca_csv_safe_cell($st['username']),
                    sibaca_csv_safe_cell($st['nama_lengkap']),
                    sibaca_csv_safe_cell($st['nama_kelas']),
                    $st['is_active'] ? 'Aktif' : 'Kurang Aktif',
                    (int) $st['xp_total'],
                    sibaca_csv_safe_cell($st['rank_name']),
                    (int) $st['materi_pct'],
                    (int) $st['sq3r_pct'],
                    (int) $st['lkpd_pct'],
                    $st['practice_avg'] !== null ? $st['practice_avg'] : '-',
                    $st['eval_latest_score'] !== null ? $st['eval_latest_score'] : '-',
                    sibaca_csv_safe_cell($tuntasLabel),
                    (int) $st['quest_done'],
                    (int) $st['badge_count'],
                    sibaca_csv_safe_cell($st['completion_label']),
                    sibaca_csv_safe_cell($st['last_activity_at'] ?? 'Belum ada'),
                    sibaca_csv_safe_cell(!empty($st['attention_reasons']) ? implode('; ', $st['attention_reasons']) : 'Baik'),
                ]);
            }
            fclose($out);
        }
        exit;
    }

    json_response([
        'ok'         => true,
        'csrf_token' => csrf_token(),
        'data'       => $data,
    ], 200);
} catch (Throwable $e) {
    error_log('[SIBACA API Teacher Dashboard] ' . $e->getMessage());
    json_response([
        'ok'      => false,
        'error'   => 'server_error',
        'message' => 'Gagal memuat data monitoring kelas dari basis data.',
    ], 500);
}
