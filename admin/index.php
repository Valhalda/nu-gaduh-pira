<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_once dirname(__DIR__) . '/includes/admin_dashboard_service.php';

// Guard ketat: Siswa dan Guru biasa yang mencoba membuka /SIBACA/admin/index.php langsung diblokir (403)
$user = require_role(['admin']);
$flash = get_flash();

try {
    $pdo = sibaca_db();
    $data = sibaca_get_admin_dashboard_data($pdo, $user, $_GET);
    if (!empty($data['forbidden'])) {
        render_error_page(403, 'Akses Ditolak', (string) ($data['message'] ?? 'Halaman ini khusus Administrator.'), base_url('login.php'));
    }
} catch (Throwable $e) {
    error_log('[SIBACA Admin Panel] ' . $e->getMessage());
    render_error_page(500, 'Gangguan Panel Admin', 'Ringkasan data sistem gagal dimuat dari basis data.', base_url('login.php'));
}

$filters = $data['filters'];
$classes = $data['classes'];
$kpis = $data['kpis'];
$actBreak = $data['activity_breakdown'];
$gameUsage = $data['game_usage'];
$classBreakdown = $data['class_breakdown'];
$students = $data['students'];
$usersList = $data['users'];
$auditLogs = $data['audit_logs'];

$exportQuery = array_filter([
    'class_id'          => $filters['class_id'] > 0 ? $filters['class_id'] : null,
    'q'                 => $filters['q'] !== '' ? $filters['q'] : null,
    'date_from'         => $filters['date_from'] !== '' ? $filters['date_from'] : null,
    'date_to'           => $filters['date_to'] !== '' ? $filters['date_to'] : null,
    'completion_status' => $filters['completion_status'] !== 'all' ? $filters['completion_status'] : null,
    'eval_status'       => $filters['eval_status'] !== 'all' ? $filters['eval_status'] : null,
    'export'            => 'csv',
], static fn($v): bool => $v !== null);

$csvExportUrl = base_url('api/admin_dashboard.php?' . http_build_query($exportQuery));
$chartsJson = json_encode($data['charts'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE);
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Dashboard Monitoring Administrator - SIBACA</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <link rel="stylesheet" href="<?= e(asset_url('assets/css/style.css')) ?>">
</head>
<body class="d-flex flex-column min-vh-100">

  <nav class="navbar navbar-expand-lg navbar-sibaca d-print-none" aria-label="Navigasi Panel Admin">
    <div class="container flex-wrap gap-2">
      <a class="navbar-brand navbar-brand-sibaca" href="<?= e(base_url('admin/index.php')) ?>">
        <img src="<?= e(asset_url('assets/images/logo-sibaca.svg')) ?>" alt="SIBACA Logo" width="140" height="42">
      </a>
      <div class="d-flex align-items-center gap-2 flex-wrap">
        <a href="<?= e(base_url('guru/index.php')) ?>" class="btn btn-sm btn-outline-primary rounded-pill px-3">
          <i class="bi bi-mortarboard-fill me-1"></i> Dashboard Guru
        </a>
        <a href="<?= e(base_url('dashboard.php')) ?>" class="btn btn-sm btn-outline-secondary rounded-pill px-3">
          <i class="bi bi-grid me-1"></i> Ruang Siswa
        </a>
        <form action="<?= e(base_url('actions/auth_logout.php')) ?>" method="post" class="d-inline m-0">
          <?= csrf_field() ?>
          <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill px-3">
            <i class="bi bi-box-arrow-right me-1"></i> Keluar
          </button>
        </form>
      </div>
    </div>
  </nav>

  <main class="flex-grow-1 py-4">
    <div class="container">
      <?php if ($flash !== null): ?>
        <div class="alert alert-<?= e((string) ($flash['type'] ?? 'info')) ?> border-0 rounded-4 shadow-sm mb-4" role="alert">
          <strong><?= e((string) ($flash['title'] ?? 'Info')) ?>:</strong> <?= e((string) ($flash['message'] ?? '')) ?>
        </div>
      <?php endif; ?>

      <!-- Header Card -->
      <div class="sibaca-header-card mb-4">
        <div class="d-flex align-items-center gap-3 flex-wrap">
          <div class="sibaca-header-card-icon" style="background: #fee2e2; color: #dc2626;">
            <i class="bi bi-shield-lock-fill"></i>
          </div>
          <div>
            <span class="badge bg-danger text-white rounded-pill px-3 py-1 mb-2">Khusus Administrator Sekolah</span>
            <h1 class="h3 fw-bold text-navy mb-1">Dashboard Monitoring Sistem SIBACA</h1>
            <p class="small text-secondary mb-0">
              Masuk sebagai <strong><?= e((string) $user['nama_lengkap']) ?></strong> (<?= e((string) $user['username']) ?>) &middot; Monitoring lintas kelas, konten, aktivitas belajar, dan hasil evaluasi.
            </p>
          </div>
        </div>
        <div class="d-flex gap-2 flex-wrap d-print-none">
          <a href="<?= e($csvExportUrl) ?>" class="btn btn-sm btn-success rounded-pill px-3">
            <i class="bi bi-filetype-csv me-1"></i> Ekspor CSV Sistem
          </a>
          <button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-3" data-action="print-report">
            <i class="bi bi-printer me-1"></i> Cetak Laporan
          </button>
        </div>
      </div>

      <!-- 12 KPI Global Sistem -->
      <div class="row g-3 mb-4">
        <div class="col-6 col-md-4 col-xl-2">
          <div class="sibaca-card p-3 h-100 mb-0">
            <div class="small text-muted">1. Total Pengguna</div>
            <div class="fs-3 fw-bold text-navy"><?= (int) $kpis['total_users'] ?></div>
            <div class="small text-secondary"><?= (int) $kpis['active_users'] ?> akun aktif</div>
          </div>
        </div>
        <div class="col-6 col-md-4 col-xl-2">
          <div class="sibaca-card p-3 h-100 mb-0">
            <div class="small text-muted">2. Total Siswa</div>
            <div class="fs-3 fw-bold text-primary"><?= (int) $kpis['total_students'] ?></div>
            <div class="small text-secondary"><?= (int) $kpis['filtered_active_students'] ?> aktif belajar</div>
          </div>
        </div>
        <div class="col-6 col-md-4 col-xl-2">
          <div class="sibaca-card p-3 h-100 mb-0">
            <div class="small text-muted">3. Total Guru</div>
            <div class="fs-3 fw-bold text-info"><?= (int) $kpis['total_teachers'] ?></div>
            <div class="small text-secondary"><?= (int) $kpis['total_admins'] ?> admin sistem</div>
          </div>
        </div>
        <div class="col-6 col-md-4 col-xl-2">
          <div class="sibaca-card p-3 h-100 mb-0">
            <div class="small text-muted">4. Total Kelas</div>
            <div class="fs-3 fw-bold text-navy"><?= (int) $kpis['total_classes'] ?></div>
            <div class="small text-secondary">Kelas aktif</div>
          </div>
        </div>
        <div class="col-6 col-md-4 col-xl-2">
          <div class="sibaca-card p-3 h-100 mb-0">
            <div class="small text-muted">5. Jumlah Materi</div>
            <div class="fs-3 fw-bold text-success"><?= (int) $kpis['total_materials'] ?></div>
            <div class="small text-secondary">Topik dipublikasikan</div>
          </div>
        </div>
        <div class="col-6 col-md-4 col-xl-2">
          <div class="sibaca-card p-3 h-100 mb-0">
            <div class="small text-muted">6. Jumlah LKPD</div>
            <div class="fs-3 fw-bold text-success"><?= (int) $kpis['total_lkpd'] ?></div>
            <div class="small text-secondary">E-LKPD aktif</div>
          </div>
        </div>
        <div class="col-6 col-md-4 col-xl-2">
          <div class="sibaca-card p-3 h-100 mb-0">
            <div class="small text-muted">7. Jumlah Latihan</div>
            <div class="fs-3 fw-bold text-primary"><?= (int) $kpis['total_practice_sets'] ?></div>
            <div class="small text-secondary">Paket soal latihan</div>
          </div>
        </div>
        <div class="col-6 col-md-4 col-xl-2">
          <div class="sibaca-card p-3 h-100 mb-0">
            <div class="small text-muted">8. Jumlah Evaluasi</div>
            <div class="fs-3 fw-bold text-warning-emphasis"><?= (int) $kpis['total_evaluations'] ?></div>
            <div class="small text-secondary">Evaluasi sumatif</div>
          </div>
        </div>
        <div class="col-6 col-md-4 col-xl-2">
          <div class="sibaca-card p-3 h-100 mb-0">
            <div class="small text-muted">9. Aktivitas Siswa</div>
            <div class="fs-3 fw-bold text-navy"><?= (int) $kpis['total_learning_activities'] ?></div>
            <div class="small text-secondary">Total rekaman aktivitas</div>
          </div>
        </div>
        <div class="col-6 col-md-4 col-xl-2">
          <div class="sibaca-card p-3 h-100 mb-0">
            <div class="small text-muted">10. Penyelesaian</div>
            <div class="fs-3 fw-bold text-info"><?= (int) $kpis['overall_completion_pct'] ?>%</div>
            <div class="small text-secondary">Rata-rata 4 modul</div>
          </div>
        </div>
        <div class="col-6 col-md-4 col-xl-2">
          <div class="sibaca-card p-3 h-100 mb-0">
            <div class="small text-muted">11. Rata-rata Evaluasi</div>
            <div class="fs-3 fw-bold text-success">
              <?= $kpis['avg_evaluation_score'] !== null ? number_format((float) $kpis['avg_evaluation_score'], 1) : '-' ?>
            </div>
            <div class="small text-secondary">
              Latihan: <?= $kpis['avg_practice_score'] !== null ? number_format((float) $kpis['avg_practice_score'], 1) : '-' ?>
            </div>
          </div>
        </div>
        <div class="col-6 col-md-4 col-xl-2">
          <div class="sibaca-card p-3 h-100 mb-0">
            <div class="small text-muted">12. Statistik Game</div>
            <div class="fs-3 fw-bold" style="color: #7c3aed;"><?= (int) $gameUsage['completed_quests_total'] ?></div>
            <div class="small text-secondary">
              <?= (int) $gameUsage['active_players'] ?> pemain &bull; <?= (int) $gameUsage['badges_earned_total'] ?> lencana
            </div>
          </div>
        </div>
      </div>

      <!-- Filter Lintas Kelas -->
      <div class="sibaca-card p-4 mb-4 d-print-none">
        <h2 class="h6 fw-bold text-navy mb-3"><i class="bi bi-funnel-fill text-danger me-2"></i>Filter Laporan Lintas Kelas &amp; Rentang Waktu</h2>
        <form action="<?= e(base_url('admin/index.php')) ?>" method="get" class="row g-3 align-items-end">
          <div class="col-md-3 col-sm-6">
            <label for="adminClassId" class="form-label small fw-semibold text-navy mb-1">Kelas</label>
            <select id="adminClassId" name="class_id" class="form-select form-select-sm rounded-3">
              <option value="0">Seluruh Kelas (<?= count($classes) ?>)</option>
              <?php foreach ($classes as $cls): ?>
                <option value="<?= (int) $cls['id'] ?>" <?= (int) $filters['class_id'] === (int) $cls['id'] ? 'selected' : '' ?>>
                  <?= e((string) $cls['nama_kelas']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-3 col-sm-6">
            <label for="adminQuery" class="form-label small fw-semibold text-navy mb-1">Nama / Username</label>
            <input type="text" id="adminQuery" name="q" class="form-control form-control-sm rounded-3" value="<?= e($filters['q']) ?>" placeholder="Cari siswa atau pengguna...">
          </div>
          <div class="col-md-2 col-6">
            <label for="adminDateFrom" class="form-label small fw-semibold text-navy mb-1">Dari Tanggal</label>
            <input type="date" id="adminDateFrom" name="date_from" class="form-control form-control-sm rounded-3" value="<?= e($filters['date_from']) ?>">
          </div>
          <div class="col-md-2 col-6">
            <label for="adminDateTo" class="form-label small fw-semibold text-navy mb-1">Sampai Tanggal</label>
            <input type="date" id="adminDateTo" name="date_to" class="form-control form-control-sm rounded-3" value="<?= e($filters['date_to']) ?>">
          </div>
          <div class="col-md-2 col-sm-6">
            <label for="adminCompletion" class="form-label small fw-semibold text-navy mb-1">Status Belajar</label>
            <select id="adminCompletion" name="completion_status" class="form-select form-select-sm rounded-3">
              <option value="all" <?= $filters['completion_status'] === 'all' ? 'selected' : '' ?>>Semua Status</option>
              <option value="completed" <?= $filters['completion_status'] === 'completed' ? 'selected' : '' ?>>Selesai Semua</option>
              <option value="in_progress" <?= $filters['completion_status'] === 'in_progress' ? 'selected' : '' ?>>Sedang Berjalan</option>
              <option value="not_started" <?= $filters['completion_status'] === 'not_started' ? 'selected' : '' ?>>Belum Mulai</option>
            </select>
          </div>
          <div class="col-md-3 col-sm-6">
            <label for="adminEval" class="form-label small fw-semibold text-navy mb-1">Hasil Evaluasi</label>
            <select id="adminEval" name="eval_status" class="form-select form-select-sm rounded-3">
              <option value="all" <?= $filters['eval_status'] === 'all' ? 'selected' : '' ?>>Semua Hasil Evaluasi</option>
              <option value="tuntas" <?= $filters['eval_status'] === 'tuntas' ? 'selected' : '' ?>>Tuntas KKM</option>
              <option value="belum_tuntas" <?= $filters['eval_status'] === 'belum_tuntas' ? 'selected' : '' ?>>Perlu Penguatan</option>
              <option value="belum_ujian" <?= $filters['eval_status'] === 'belum_ujian' ? 'selected' : '' ?>>Belum Ujian</option>
              <option value="perlu_nilai_uraian" <?= $filters['eval_status'] === 'perlu_nilai_uraian' ? 'selected' : '' ?>>Uraian Menunggu Nilai</option>
            </select>
          </div>
          <div class="col-md-9 d-flex gap-2 flex-wrap justify-content-md-end">
            <a href="<?= e(base_url('admin/index.php')) ?>" class="btn btn-sm btn-outline-secondary rounded-pill px-3">
              <i class="bi bi-arrow-counterclockwise me-1"></i> Reset
            </a>
            <button type="submit" class="btn btn-sm btn-sibaca-primary px-4">
              <i class="bi bi-search me-1"></i> Terapkan Filter Sistem
            </button>
          </div>
        </form>
      </div>

      <!-- Visualisasi Data Sistem -->
      <div class="row g-4 mb-4">
        <div class="col-lg-6">
          <div class="sibaca-card p-4 h-100 mb-0">
            <h2 class="h6 fw-bold text-navy mb-3"><i class="bi bi-building-check text-primary me-2"></i>Perbandingan Capaian Antar Kelas</h2>
            <div id="chartClassComparison"></div>
          </div>
        </div>
        <div class="col-lg-6">
          <div class="sibaca-card p-4 h-100 mb-0">
            <h2 class="h6 fw-bold text-navy mb-3"><i class="bi bi-graph-up-arrow text-success me-2"></i>Tren Perkembangan Nilai Sistem</h2>
            <div id="chartScoreTrend"></div>
          </div>
        </div>
        <div class="col-lg-4">
          <div class="sibaca-card p-4 h-100 mb-0">
            <h2 class="h6 fw-bold text-navy mb-3"><i class="bi bi-check2-all text-info me-2"></i>Statistik Penyelesaian Modul</h2>
            <div id="chartModuleCompletion"></div>
          </div>
        </div>
        <div class="col-lg-4">
          <div class="sibaca-card p-4 h-100 mb-0">
            <h2 class="h6 fw-bold text-navy mb-3"><i class="bi bi-pie-chart-fill text-warning me-2"></i>Ketuntasan Evaluasi Sumatif</h2>
            <div id="chartEvalDistribution"></div>
          </div>
        </div>
        <div class="col-lg-4">
          <div class="sibaca-card p-4 h-100 mb-0">
            <h2 class="h6 fw-bold text-navy mb-3"><i class="bi bi-compass-fill me-2" style="color: #8b5cf6;"></i>Penggunaan Fitur Game per Level</h2>
            <div id="chartQuestLevels"></div>
          </div>
        </div>
      </div>

      <!-- Ringkasan Aktivitas Pembelajaran & Perbandingan Kelas -->
      <div class="row g-4 mb-4">
        <div class="col-lg-4">
          <div class="sibaca-card p-4 h-100 mb-0">
            <h2 class="h6 fw-bold text-navy mb-3"><i class="bi bi-activity text-danger me-2"></i>Rincian Aktivitas Siswa</h2>
            <ul class="list-group list-group-flush small">
              <li class="list-group-item px-0 d-flex justify-content-between"><span>Materi Diselesaikan</span><strong><?= (int) $actBreak['materi_done'] ?></strong></li>
              <li class="list-group-item px-0 d-flex justify-content-between"><span>Aktivitas SQ3R Tuntas</span><strong><?= (int) $actBreak['sq3r_done'] ?></strong></li>
              <li class="list-group-item px-0 d-flex justify-content-between"><span>E-LKPD Terkumpul / Dinilai</span><strong><?= (int) $actBreak['lkpd_sub'] ?></strong></li>
              <li class="list-group-item px-0 d-flex justify-content-between"><span>Pengerjaan Latihan</span><strong><?= (int) $actBreak['practice'] ?></strong></li>
              <li class="list-group-item px-0 d-flex justify-content-between"><span>Sesi Evaluasi Selesai</span><strong><?= (int) $actBreak['eval_done'] ?></strong></li>
              <li class="list-group-item px-0 d-flex justify-content-between"><span>Laporan Misi Game</span><strong><?= (int) $actBreak['quest_sub'] ?></strong></li>
              <li class="list-group-item px-0 d-flex justify-content-between"><span>Jurnal Refleksi Siswa</span><strong><?= (int) $actBreak['reflections'] ?></strong></li>
            </ul>
          </div>
        </div>

        <div class="col-lg-8">
          <div class="sibaca-card p-4 h-100 mb-0">
            <h2 class="h6 fw-bold text-navy mb-3"><i class="bi bi-table text-primary me-2"></i>Statistik Ringkas per Kelas</h2>
            <div class="table-responsive">
              <table class="table table-sm align-middle small mb-0">
                <thead class="table-light">
                  <tr>
                    <th>Kelas</th>
                    <th>Wali Kelas</th>
                    <th>Siswa (Aktif)</th>
                    <th>Materi</th>
                    <th>LKPD</th>
                    <th>Game</th>
                    <th>Rata Latihan</th>
                    <th>Rata Evaluasi</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($classBreakdown as $cb): ?>
                    <tr>
                      <td class="fw-bold text-navy"><?= e($cb['nama_kelas']) ?></td>
                      <td class="text-muted"><?= e($cb['nama_wali']) ?></td>
                      <td><?= (int) $cb['student_count'] ?> (<?= (int) $cb['active_count'] ?>)</td>
                      <td><?= (int) $cb['avg_materi'] ?>%</td>
                      <td><?= (int) $cb['avg_lkpd'] ?>%</td>
                      <td><?= (int) $cb['avg_quest'] ?>%</td>
                      <td><?= number_format((float) $cb['avg_practice'], 1) ?></td>
                      <td class="fw-bold text-primary"><?= number_format((float) $cb['avg_eval'], 1) ?></td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          </div>
        </div>
      </div>

      <!-- Monitoring Siswa Lintas Kelas -->
      <div class="sibaca-card p-4 mb-4">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
          <h2 class="h6 fw-bold text-navy mb-0"><i class="bi bi-people-fill text-success me-2"></i>Monitoring Progres Siswa Lintas Kelas</h2>
          <span class="small text-muted"><?= count($students) ?> siswa sesuai filter</span>
        </div>
        <?php if (empty($students)): ?>
          <p class="small text-muted mb-0">Tidak ada siswa yang sesuai dengan kriteria filter.</p>
        <?php else: ?>
          <div class="table-responsive">
            <table class="table table-hover align-middle small mb-0">
              <thead class="table-light">
                <tr>
                  <th>Siswa / NISN</th>
                  <th>Kelas</th>
                  <th>XP</th>
                  <th>Materi</th>
                  <th>SQ3R</th>
                  <th>LKPD</th>
                  <th>Latihan</th>
                  <th>Evaluasi</th>
                  <th>Game</th>
                  <th class="text-end d-print-none">Detail</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($students as $st): ?>
                  <tr>
                    <td>
                      <div class="fw-bold text-navy"><?= e($st['nama_lengkap']) ?></div>
                      <div class="text-muted font-monospace" style="font-size: 0.78rem;"><?= e($st['username']) ?></div>
                    </td>
                    <td><span class="badge bg-primary-subtle text-primary rounded-pill"><?= e($st['nama_kelas']) ?></span></td>
                    <td class="fw-semibold"><?= (int) $st['xp_total'] ?> XP</td>
                    <td><?= (int) $st['materi_pct'] ?>%</td>
                    <td><?= (int) $st['sq3r_pct'] ?>%</td>
                    <td><?= (int) $st['lkpd_pct'] ?>%</td>
                    <td><?= $st['practice_avg'] !== null ? number_format((float) $st['practice_avg'], 1) : '-' ?></td>
                    <td class="fw-bold <?= $st['eval_latest_tuntas'] ? 'text-success' : 'text-secondary' ?>">
                      <?= $st['eval_latest_score'] !== null ? ((int) round((float) $st['eval_latest_score']) . '/100') : '-' ?>
                    </td>
                    <td><?= (int) $st['quest_done'] ?> misi</td>
                    <td class="text-end d-print-none">
                      <a href="<?= e(base_url('guru/siswa_detail.php?id=' . (int) $st['id'])) ?>" class="btn btn-sm btn-outline-primary rounded-pill px-3">
                        Rincian
                      </a>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </div>

      <!-- Direktori Pengguna & Log Audit Aktivitas -->
      <div class="row g-4">
        <div class="col-lg-7">
          <div class="sibaca-card p-4 h-100 mb-0">
            <h2 class="h6 fw-bold text-navy mb-3"><i class="bi bi-person-lines-fill text-primary me-2"></i>Daftar Akun Pengguna Sistem</h2>
            <div class="table-responsive">
              <table class="table table-hover align-middle small mb-0">
                <thead class="table-light">
                  <tr>
                    <th>Username / NISN</th>
                    <th>Nama Lengkap</th>
                    <th>Peran</th>
                    <th>Kelas</th>
                    <th>Status</th>
                    <th>Login Terakhir</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($usersList as $u): ?>
                    <tr>
                      <td class="font-monospace"><?= e((string) $u['username']) ?></td>
                      <td class="fw-semibold text-navy"><?= e((string) $u['nama_lengkap']) ?></td>
                      <td><span class="badge bg-primary-subtle text-primary rounded-pill"><?= e((string) $u['role']) ?></span></td>
                      <td class="text-muted"><?= e((string) ($u['nama_kelas'] ?? '-')) ?></td>
                      <td>
                        <?php if ((int) $u['is_active'] === 1): ?>
                          <span class="badge bg-success-subtle text-success">Aktif</span>
                        <?php else: ?>
                          <span class="badge bg-secondary-subtle text-secondary">Nonaktif</span>
                        <?php endif; ?>
                      </td>
                      <td class="text-muted"><?= e((string) ($u['last_login_at'] ?? 'Belum pernah')) ?></td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          </div>
        </div>

        <div class="col-lg-5">
          <div class="sibaca-card p-4 h-100 mb-0">
            <h2 class="h6 fw-bold text-navy mb-3"><i class="bi bi-journal-check text-danger me-2"></i>Log Audit Konten &amp; Penilaian</h2>
            <?php if (empty($auditLogs)): ?>
              <p class="small text-muted mb-0">Belum ada aktivitas audit yang tercatat.</p>
            <?php else: ?>
              <ul class="list-group list-group-flush small">
                <?php foreach ($auditLogs as $log): ?>
                  <li class="list-group-item px-0">
                    <div class="d-flex justify-content-between">
                      <span class="badge bg-light text-navy border"><?= e((string) $log['entity_type']) ?> &middot; <?= e((string) $log['action_type']) ?></span>
                      <span class="text-muted" style="font-size: 0.75rem;"><?= e((string) $log['created_at']) ?></span>
                    </div>
                    <div class="text-secondary mt-1"><?= e((string) $log['summary']) ?></div>
                    <div class="text-muted" style="font-size: 0.75rem;">Oleh: <?= e((string) ($log['actor_name'] ?? 'Sistem')) ?></div>
                  </li>
                <?php endforeach; ?>
              </ul>
            <?php endif; ?>
          </div>
        </div>
      </div>

    </div>
  </main>

  <?php require dirname(__DIR__) . '/includes/footer.php'; ?>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script src="<?= e(asset_url('assets/js/main.js')) ?>"></script>
  <script>
    window.SIBACA_MONITORING_DATA = <?= $chartsJson ?>;
  </script>
  <script src="<?= e(asset_url('assets/js/monitoring_charts.js')) ?>"></script>
  <script src="<?= e(asset_url('assets/js/monitoring_dashboard.js')) ?>"></script>
</body>
</html>
