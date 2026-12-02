<?php
declare(strict_types=1);

/**
 * Endpoint API Monitoring Administrator (GET)
 * - Wajib login & role 'admin' (siswa dan guru biasa diblokir 403)
 * - Mengembalikan statistik sistem menyeluruh, perbandingan antar kelas, & ekspor CSV lintas kelas
 */

require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_once dirname(__DIR__) . '/includes/admin_dashboard_service.php';

$actor = require_role(['admin']);

try {
    $pdo = sibaca_db();
    $data = sibaca_get_admin_dashboard_data($pdo, $actor, $_GET);

    if (!empty($data['forbidden'])) {
        json_response([
            'ok'      => false,
            'error'   => 'forbidden',
            'message' => (string) ($data['message'] ?? 'Akses ditolak.'),
        ], 403);
    }

    if (($_GET['export'] ?? '') === 'csv') {
        $filename = 'laporan-sistem-sibaca-admin-' . date('Ymd-His') . '.csv';
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

        $out = fopen('php://output', 'w');
        if ($out !== false) {
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, [
                'NISN',
                'Nama Siswa',
                'Kelas',
                'Status Aktif',
                'Total XP',
                'Pangkat Detektif',
                'Materi (%)',
                'SQ3R (%)',
                'LKPD (%)',
                'Rata-rata Latihan',
                'Nilai Evaluasi Terbaru',
                'Status Evaluasi',
                'Misi Game Selesai',
                'Lencana',
                'Status Penyelesaian',
                'Aktivitas Terakhir',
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
    error_log('[SIBACA API Admin Dashboard] ' . $e->getMessage());
    json_response([
        'ok'      => false,
        'error'   => 'server_error',
        'message' => 'Gagal memuat statistik sistem dari basis data.',
    ], 500);
}
