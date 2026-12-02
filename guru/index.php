<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_once dirname(__DIR__) . '/includes/teacher_dashboard_service.php';

// Guard ketat: Siswa yang mencoba membuka /SIBACA/guru/index.php langsung diblokir (403)
$user = require_role(['guru', 'admin']);
$flash = get_flash();

try {
    $pdo = sibaca_db();
    $data = sibaca_get_teacher_dashboard_data($pdo, $user, $_GET);

    if (!empty($data['forbidden_class'])) {
        render_error_page(
            403,
            'Akses Kelas Ditolak',
            (string) ($data['message'] ?? 'Bapak/Ibu Guru tidak memiliki izin untuk melihat data kelas lain.'),
            base_url('guru/index.php')
        );
    }
} catch (Throwable $e) {
    error_log('[SIBACA Guru Monitoring] ' . $e->getMessage());
    render_error_page(500, 'Gangguan Memuat Data Kelas', 'Dashboard monitoring kelas belum dapat dimuat saat ini.', base_url('login.php'));
}

$filters = $data['filters'];
$classes = $data['classes'];
$totals = $data['totals'];
$kpis = $data['kpis'];
$attentionStudents = $data['attention_students'];
$pendingGrading = $data['pending_grading'];
$students = $data['students'];

$exportQuery = array_filter([
    'class_id'          => $filters['class_id'] > 0 ? $filters['class_id'] : null,
    'q'                 => $filters['q'] !== '' ? $filters['q'] : null,
    'date_from'         => $filters['date_from'] !== '' ? $filters['date_from'] : null,
    'date_to'           => $filters['date_to'] !== '' ? $filters['date_to'] : null,
    'completion_status' => $filters['completion_status'] !== 'all' ? $filters['completion_status'] : null,
    'eval_status'       => $filters['eval_status'] !== 'all' ? $filters['eval_status'] : null,
    'export'            => 'csv',
], static fn($v): bool => $v !== null);

$csvExportUrl = base_url('api/teacher_dashboard.php?' . http_build_query($exportQuery));
$chartsJson = json_encode($data['charts'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE);
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Dashboard Monitoring Guru - SIBACA</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <link rel="stylesheet" href="<?= e(asset_url('assets/css/style.css')) ?>">
</head>
<body class="d-flex flex-column min-vh-100">

  <nav class="navbar navbar-expand-lg navbar-sibaca d-print-none" aria-label="Navigasi Panel Guru">
    <div class="container flex-wrap gap-2">
      <a class="navbar-brand navbar-brand-sibaca" href="<?= e(base_url('guru/index.php')) ?>">
        <img src="<?= e(asset_url('assets/images/logo-sibaca.svg')) ?>" alt="SIBACA Logo" width="140" height="42">
      </a>

      <div class="d-flex align-items-center gap-2 flex-wrap">
        <a href="<?= e(base_url('dashboard.php')) ?>" class="btn btn-sm btn-outline-primary rounded-pill px-3">
          <i class="bi bi-eye me-1"></i> Ruang Siswa
        </a>
        <?php if ($user['role'] === 'admin'): ?>
          <a href="<?= e(base_url('admin/index.php')) ?>" class="btn btn-sm btn-outline-dark rounded-pill px-3">
            <i class="bi bi-shield-lock-fill me-1"></i> Dashboard Admin
          </a>
        <?php endif; ?>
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
          <div class="sibaca-header-card-icon" style="background: #dbeafe; color: #1d4ed8;">
            <i class="bi bi-mortarboard-fill"></i>
          </div>
          <div>
            <span class="badge bg-dark text-white rounded-pill px-3 py-1 mb-2">
              Dashboard Monitoring Guru (<?= e(strtoupper((string) $user['role'])) ?>)
            </span>
            <h1 class="h3 fw-bold text-navy mb-1">Selamat Datang, <?= e((string) $user['nama_lengkap']) ?></h1>
            <p class="small text-secondary mb-0">
              Pemantauan progres belajar, nilai latihan &amp; evaluasi, misi game, serta refleksi siswa pada kelas tanggung jawab Anda.
            </p>
          </div>
        </div>

        <div class="d-flex gap-2 flex-wrap d-print-none">
          <a href="<?= e($csvExportUrl) ?>" class="btn btn-sm btn-success rounded-pill px-3">
            <i class="bi bi-filetype-csv me-1"></i> Ekspor CSV
          </a>
          <button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-3" data-action="print-report">
            <i class="bi bi-printer me-1"></i> Cetak Laporan
          </button>
        </div>
      </div>

      <!-- Kelas Binaan Strip -->
      <div class="sibaca-card p-3 mb-4">
        <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
          <div class="small fw-bold text-navy">
            <i class="bi bi-building text-primary me-1"></i> Kelas Binaan Anda:
          </div>
          <div class="d-flex flex-wrap gap-2">
            <?php if (empty($classes)): ?>
              <span class="small text-muted">Belum ada kelas binaan yang ditugaskan.</span>
            <?php else: ?>
              <?php foreach ($classes as $cls): ?>
                <a href="<?= e(base_url('guru/index.php?class_id=' . (int) $cls['id'])) ?>"
                   class="badge rounded-pill px-3 py-2 text-decoration-none <?= (int) $filters['class_id'] === (int) $cls['id'] ? 'bg-primary text-white' : 'bg-light text-navy border' ?>">
                  <?= e((string) $cls['nama_kelas']) ?> (<?= e((string) $cls['tahun_ajaran']) ?>)
                </a>
              <?php endforeach; ?>
            <?php endif; ?>
          </div>
        </div>
      </div>

      <!-- Filter & Pencarian -->
      <div class="sibaca-card p-4 mb-4 d-print-none">
        <h2 class="h6 fw-bold text-navy mb-3"><i class="bi bi-funnel-fill text-primary me-2"></i>Filter &amp; Pencarian Laporan Kelas</h2>
        <form action="<?= e(base_url('guru/index.php')) ?>" method="get" class="row g-3 align-items-end">
          <div class="col-md-3 col-sm-6">
            <label for="filterClassId" class="form-label small fw-semibold text-navy mb-1">Kelas Binaan</label>
            <select id="filterClassId" name="class_id" class="form-select form-select-sm rounded-3">
              <option value="0">Semua Kelas Binaan (<?= count($classes) ?>)</option>
              <?php foreach ($classes as $cls): ?>
                <option value="<?= (int) $cls['id'] ?>" <?= (int) $filters['class_id'] === (int) $cls['id'] ? 'selected' : '' ?>>
                  <?= e((string) $cls['nama_kelas']) ?> (<?= e((string) $cls['kode_kelas']) ?>)
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-3 col-sm-6">
            <label for="filterQuery" class="form-label small fw-semibold text-navy mb-1">Nama / NISN Siswa</label>
            <input type="text" id="filterQuery" name="q" class="form-control form-control-sm rounded-3" value="<?= e($filters['q']) ?>" placeholder="Cari nama atau NISN...">
          </div>
          <div class="col-md-2 col-6">
            <label for="filterDateFrom" class="form-label small fw-semibold text-navy mb-1">Dari Tanggal</label>
            <input type="date" id="filterDateFrom" name="date_from" class="form-control form-control-sm rounded-3" value="<?= e($filters['date_from']) ?>">
          </div>
          <div class="col-md-2 col-6">
            <label for="filterDateTo" class="form-label small fw-semibold text-navy mb-1">Sampai Tanggal</label>
            <input type="date" id="filterDateTo" name="date_to" class="form-control form-control-sm rounded-3" value="<?= e($filters['date_to']) ?>">
          </div>
          <div class="col-md-2 col-sm-6">
            <label for="filterCompletion" class="form-label small fw-semibold text-navy mb-1">Status Belajar</label>
            <select id="filterCompletion" name="completion_status" class="form-select form-select-sm rounded-3">
              <option value="all" <?= $filters['completion_status'] === 'all' ? 'selected' : '' ?>>Semua Status</option>
              <option value="completed" <?= $filters['completion_status'] === 'completed' ? 'selected' : '' ?>>Selesai Semua</option>
              <option value="in_progress" <?= $filters['completion_status'] === 'in_progress' ? 'selected' : '' ?>>Sedang Berjalan</option>
              <option value="not_started" <?= $filters['completion_status'] === 'not_started' ? 'selected' : '' ?>>Belum Mulai</option>
            </select>
          </div>
          <div class="col-md-3 col-sm-6">
            <label for="filterEval" class="form-label small fw-semibold text-navy mb-1">Hasil Evaluasi</label>
            <select id="filterEval" name="eval_status" class="form-select form-select-sm rounded-3">
              <option value="all" <?= $filters['eval_status'] === 'all' ? 'selected' : '' ?>>Semua Hasil Evaluasi</option>
              <option value="tuntas" <?= $filters['eval_status'] === 'tuntas' ? 'selected' : '' ?>>Tuntas KKM</option>
              <option value="belum_tuntas" <?= $filters['eval_status'] === 'belum_tuntas' ? 'selected' : '' ?>>Perlu Penguatan (&lt; KKM)</option>
              <option value="belum_ujian" <?= $filters['eval_status'] === 'belum_ujian' ? 'selected' : '' ?>>Belum Mengerjakan Evaluasi</option>
              <option value="perlu_nilai_uraian" <?= $filters['eval_status'] === 'perlu_nilai_uraian' ? 'selected' : '' ?>>Uraian Menunggu Nilai</option>
            </select>
          </div>
          <div class="col-md-9 d-flex gap-2 flex-wrap justify-content-md-end">
            <a href="<?= e(base_url('guru/index.php')) ?>" class="btn btn-sm btn-outline-secondary rounded-pill px-3">
              <i class="bi bi-arrow-counterclockwise me-1"></i> Reset Filter
            </a>
            <button type="submit" class="btn btn-sm btn-sibaca-primary px-4">
              <i class="bi bi-search me-1"></i> Terapkan Filter
            </button>
          </div>
        </form>
      </div>

      <!-- 10 KPI Monitoring Kelas -->
      <div class="row g-3 mb-4">
        <div class="col-6 col-md-4 col-xl-2">
          <div class="sibaca-card p-3 h-100 mb-0">
            <div class="small text-muted mb-1">1. Jumlah Siswa</div>
            <div class="fs-3 fw-bold text-navy"><?= (int) $kpis['total_students'] ?></div>
            <div class="small text-secondary">Terdaftar di kelas binaan</div>
          </div>
        </div>
        <div class="col-6 col-md-4 col-xl-2">
          <div class="sibaca-card p-3 h-100 mb-0">
            <div class="small text-muted mb-1">2. Siswa Aktif</div>
            <div class="fs-3 fw-bold text-success"><?= (int) $kpis['active_students'] ?></div>
            <div class="small text-secondary"><?= (int) $kpis['active_pct'] ?>% aktif belajar</div>
          </div>
        </div>
        <div class="col-6 col-md-4 col-xl-2">
          <div class="sibaca-card p-3 h-100 mb-0">
            <div class="small text-muted mb-1">3. Rata-rata Latihan</div>
            <div class="fs-3 fw-bold text-primary">
              <?= $kpis['avg_practice_score'] !== null ? number_format((float) $kpis['avg_practice_score'], 1) : '-' ?>
            </div>
            <div class="small text-secondary">Skala 0&ndash;100</div>
          </div>
        </div>
        <div class="col-6 col-md-4 col-xl-2">
          <div class="sibaca-card p-3 h-100 mb-0">
            <div class="small text-muted mb-1">4. Rata-rata Evaluasi</div>
            <div class="fs-3 fw-bold text-indigo" style="color: #4f46e5;">
              <?= $kpis['avg_eval_score'] !== null ? number_format((float) $kpis['avg_eval_score'], 1) : '-' ?>
            </div>
            <div class="small text-secondary">Evaluasi Sumatif</div>
          </div>
        </div>
        <div class="col-6 col-md-4 col-xl-2">
          <div class="sibaca-card p-3 h-100 mb-0">
            <div class="small text-muted mb-1">5. Selesai Materi</div>
            <div class="fs-3 fw-bold text-info"><?= (int) $kpis['materi_completion_pct'] ?>%</div>
            <div class="small text-secondary">Dari <?= (int) $totals['materi_pub'] ?> topik</div>
          </div>
        </div>
        <div class="col-6 col-md-4 col-xl-2">
          <div class="sibaca-card p-3 h-100 mb-0">
            <div class="small text-muted mb-1">6. Selesai LKPD</div>
            <div class="fs-3 fw-bold text-success"><?= (int) $kpis['lkpd_completion_pct'] ?>%</div>
            <div class="small text-secondary">Dari <?= (int) $totals['lkpd_pub'] ?> E-LKPD</div>
          </div>
        </div>
        <div class="col-6 col-md-3">
          <div class="sibaca-card p-3 h-100 mb-0">
            <div class="small text-muted mb-1">7. Progres SQ3R</div>
            <div class="fs-4 fw-bold text-navy"><?= (int) $kpis['sq3r_completion_pct'] ?>%</div>
            <div class="small text-secondary"><?= (int) $kpis['sq3r_done_count'] ?> siswa tuntas SQ3R</div>
          </div>
        </div>
        <div class="col-6 col-md-3">
          <div class="sibaca-card p-3 h-100 mb-0">
            <div class="small text-muted mb-1">8. Progres Misi Game</div>
            <div class="fs-4 fw-bold" style="color: #7c3aed;"><?= (int) $kpis['quest_completion_pct'] ?>%</div>
            <div class="small text-secondary"><?= (int) $kpis['quest_completed_total'] ?> misi diselesaikan</div>
          </div>
        </div>
        <div class="col-6 col-md-3">
          <div class="sibaca-card p-3 h-100 mb-0">
            <div class="small text-muted mb-1">9. Total XP Siswa</div>
            <div class="fs-4 fw-bold text-warning-emphasis"><?= number_format((int) $kpis['total_xp']) ?> XP</div>
            <div class="small text-secondary">Rata-rata <?= (int) $kpis['avg_xp'] ?> XP / siswa</div>
          </div>
        </div>
        <div class="col-6 col-md-3">
          <div class="sibaca-card p-3 h-100 mb-0">
            <div class="small text-muted mb-1">10. Perlu Perhatian</div>
            <div class="fs-4 fw-bold <?= $kpis['attention_count'] > 0 ? 'text-danger' : 'text-success' ?>">
              <?= (int) $kpis['attention_count'] ?> Siswa
            </div>
            <div class="small text-secondary"><?= (int) $kpis['pending_grade_count'] ?> tugas menunggu nilai</div>
          </div>
        </div>
      </div>

      <!-- Visualisasi Data Kelas -->
      <div class="row g-4 mb-4">
        <div class="col-lg-6">
          <div class="sibaca-card p-4 h-100 mb-0">
            <h2 class="h6 fw-bold text-navy mb-3">
              <i class="bi bi-bar-chart-fill text-primary me-2"></i>Perbandingan Hasil Latihan &amp; Evaluasi Siswa
            </h2>
            <div id="chartScoreComparison"></div>
          </div>
        </div>
        <div class="col-lg-6">
          <div class="sibaca-card p-4 h-100 mb-0">
            <h2 class="h6 fw-bold text-navy mb-3">
              <i class="bi bi-graph-up-arrow text-success me-2"></i>Grafik Perkembangan Nilai Kelas
            </h2>
            <div id="chartScoreTrend"></div>
          </div>
        </div>
        <div class="col-lg-4">
          <div class="sibaca-card p-4 h-100 mb-0">
            <h2 class="h6 fw-bold text-navy mb-3">
              <i class="bi bi-check2-square text-info me-2"></i>Penyelesaian Materi, SQ3R, LKPD &amp; Game
            </h2>
            <div id="chartModuleCompletion"></div>
          </div>
        </div>
        <div class="col-lg-4">
          <div class="sibaca-card p-4 h-100 mb-0">
            <h2 class="h6 fw-bold text-navy mb-3">
              <i class="bi bi-pie-chart-fill text-warning me-2"></i>Distribusi Ketuntasan Evaluasi
            </h2>
            <div id="chartEvalDistribution"></div>
          </div>
        </div>
        <div class="col-lg-4">
          <div class="sibaca-card p-4 h-100 mb-0">
            <h2 class="h6 fw-bold text-navy mb-3">
              <i class="bi bi-compass-fill me-2" style="color: #8b5cf6;"></i>Aktivitas Game per Level (1&ndash;10)
            </h2>
            <div id="chartQuestLevels"></div>
          </div>
        </div>
      </div>

      <!-- Siswa Perlu Perhatian & Antrean Penilaian -->
      <div class="row g-4 mb-4">
        <div class="col-lg-6">
          <div class="sibaca-card p-4 h-100 mb-0">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
              <h2 class="h6 fw-bold text-navy mb-0">
                <i class="bi bi-exclamation-triangle-fill text-danger me-2"></i>Siswa Perlu Perhatian
              </h2>
              <span class="badge bg-danger-subtle text-danger rounded-pill px-3 py-1">
                <?= count($attentionStudents) ?> Siswa
              </span>
            </div>

            <?php if (empty($attentionStudents)): ?>
              <div class="p-3 bg-success-subtle text-success rounded-4 small">
                <i class="bi bi-check-circle-fill me-1"></i> Seluruh siswa pada filter ini aktif dan menunjukkan progres belajar yang baik.
              </div>
            <?php else: ?>
              <div class="d-flex flex-column gap-2">
                <?php foreach (array_slice($attentionStudents, 0, 8) as $att): ?>
                  <div class="p-3 bg-light rounded-4 border d-flex justify-content-between align-items-start gap-2 flex-wrap">
                    <div>
                      <div class="fw-bold text-navy small">
                        <?= e($att['nama_lengkap']) ?>
                        <span class="badge bg-white text-secondary border ms-1"><?= e($att['nama_kelas']) ?></span>
                      </div>
                      <div class="small text-danger mt-1">
                        <?= e(implode(' • ', $att['attention_reasons'])) ?>
                      </div>
                    </div>
                    <a href="<?= e(base_url('guru/siswa_detail.php?id=' . (int) $att['id'])) ?>" class="btn btn-sm btn-outline-danger rounded-pill px-3">
                      Tinjau
                    </a>
                  </div>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>
          </div>
        </div>

        <div class="col-lg-6">
          <div class="sibaca-card p-4 h-100 mb-0">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
              <h2 class="h6 fw-bold text-navy mb-0">
                <i class="bi bi-clipboard2-check text-primary me-2"></i>Antrean Penilaian Guru (LKPD &amp; Uraian Evaluasi)
              </h2>
              <span class="badge bg-warning-subtle text-warning-emphasis rounded-pill px-3 py-1">
                <?= count($pendingGrading['lkpd']) + count($pendingGrading['eval']) ?> Menunggu
              </span>
            </div>

            <?php if (empty($pendingGrading['lkpd']) && empty($pendingGrading['eval'])): ?>
              <div class="p-3 bg-light text-secondary rounded-4 border small">
                <i class="bi bi-inbox me-1"></i> Tidak ada pengumpulan LKPD atau jawaban uraian evaluasi yang menunggu penilaian.
              </div>
            <?php else: ?>
              <div class="d-flex flex-column gap-2">
                <?php foreach ($pendingGrading['eval'] as $pe): ?>
                  <div class="p-3 bg-light rounded-4 border d-flex justify-content-between align-items-center gap-2 flex-wrap">
                    <div class="small">
                      <span class="badge bg-primary-subtle text-primary me-1">Uraian Evaluasi</span>
                      <strong class="text-navy"><?= e((string) $pe['nama_lengkap']) ?></strong>
                      <div class="text-muted"><?= e((string) $pe['judul_evaluasi']) ?> &middot; Skor PG: <?= (int) round((float) $pe['skor_pg']) ?></div>
                    </div>
                    <a href="<?= e(base_url('guru/siswa_detail.php?id=' . (int) $pe['user_id'] . '#section-evaluasi')) ?>" class="btn btn-sm btn-primary rounded-pill px-3">
                      Nilai Uraian
                    </a>
                  </div>
                <?php endforeach; ?>

                <?php foreach ($pendingGrading['lkpd'] as $pl): ?>
                  <div class="p-3 bg-light rounded-4 border d-flex justify-content-between align-items-center gap-2 flex-wrap">
                    <div class="small">
                      <span class="badge bg-success-subtle text-success me-1">E-LKPD</span>
                      <strong class="text-navy"><?= e((string) $pl['nama_lengkap']) ?></strong>
                      <div class="text-muted"><?= e((string) $pl['judul_lkpd']) ?></div>
                    </div>
                    <a href="<?= e(base_url('guru/siswa_detail.php?id=' . (int) $pl['user_id'] . '#section-lkpd')) ?>" class="btn btn-sm btn-success rounded-pill px-3">
                      Nilai LKPD
                    </a>
                  </div>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>
          </div>
        </div>
      </div>

      <!-- Tabel Monitoring Lengkap Siswa Kelas Binaan -->
      <div class="sibaca-card p-4 mb-0">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
          <h2 class="h6 fw-bold text-navy mb-0">
            <i class="bi bi-people-fill text-success me-2"></i>Rekap Perkembangan Belajar Siswa
          </h2>
          <span class="small text-muted">Menampilkan <?= count($students) ?> siswa sesuai filter</span>
        </div>

        <?php if (empty($students)): ?>
          <p class="small text-muted mb-0">Tidak ada data siswa yang cocok dengan kriteria pencarian/filter saat ini.</p>
        <?php else: ?>
          <div class="table-responsive">
            <table class="table table-hover align-middle small mb-0">
              <thead class="table-light">
                <tr>
                  <th>Siswa / NISN</th>
                  <th>Kelas</th>
                  <th>XP &amp; Pangkat</th>
                  <th>Materi</th>
                  <th>SQ3R</th>
                  <th>LKPD</th>
                  <th>Latihan</th>
                  <th>Evaluasi</th>
                  <th>Game</th>
                  <th>Aktivitas Terakhir</th>
                  <th class="text-end d-print-none">Detail</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($students as $st): ?>
                  <tr>
                    <td>
                      <div class="fw-bold text-navy"><?= e($st['nama_lengkap']) ?></div>
                      <div class="text-muted font-monospace" style="font-size: 0.78rem;">
                        <?= e($st['username']) ?>
                        <?php if ($st['is_active']): ?>
                          <span class="badge bg-success-subtle text-success ms-1">Aktif</span>
                        <?php else: ?>
                          <span class="badge bg-secondary-subtle text-secondary ms-1">Pasif</span>
                        <?php endif; ?>
                      </div>
                    </td>
                    <td><span class="badge bg-primary-subtle text-primary rounded-pill"><?= e($st['nama_kelas']) ?></span></td>
                    <td>
                      <div class="fw-bold text-navy"><?= (int) $st['xp_total'] ?> XP</div>
                      <div class="text-muted" style="font-size: 0.75rem;"><?= e($st['rank_name']) ?></div>
                    </td>
                    <td>
                      <div class="fw-semibold"><?= (int) $st['materi_pct'] ?>%</div>
                      <div class="text-muted" style="font-size: 0.75rem;"><?= (int) $st['materi_done'] ?>/<?= (int) $totals['materi_pub'] ?></div>
                    </td>
                    <td>
                      <span class="badge rounded-pill <?= $st['sq3r_pct'] >= 100 ? 'bg-success-subtle text-success' : 'bg-light text-secondary border' ?>">
                        <?= (int) $st['sq3r_pct'] ?>%
                      </span>
                    </td>
                    <td>
                      <div><?= (int) $st['lkpd_submitted'] ?>/<?= (int) $totals['lkpd_pub'] ?> (<?= (int) $st['lkpd_pct'] ?>%)</div>
                      <?php if ($st['lkpd_pending'] > 0): ?>
                        <span class="badge bg-warning-subtle text-warning-emphasis"><?= (int) $st['lkpd_pending'] ?> perlu nilai</span>
                      <?php endif; ?>
                    </td>
                    <td>
                      <?= $st['practice_avg'] !== null ? ('<strong>' . number_format((float) $st['practice_avg'], 1) . '</strong> (' . (int) $st['practice_attempts'] . 'x)') : '<span class="text-muted">-</span>' ?>
                    </td>
                    <td>
                      <?php if ($st['eval_latest_score'] !== null): ?>
                        <div class="fw-bold <?= $st['eval_latest_tuntas'] ? 'text-success' : 'text-danger' ?>">
                          <?= (int) round((float) $st['eval_latest_score']) ?>/100
                        </div>
                        <div style="font-size: 0.74rem;" class="text-muted">
                          <?= $st['eval_latest_tuntas'] ? 'Tuntas' : 'Perlu Penguatan' ?>
                          <?php if ($st['eval_pending_essay'] > 0): ?>
                            &bull; <span class="text-warning-emphasis">Uraian blm dinilai</span>
                          <?php endif; ?>
                        </div>
                      <?php else: ?>
                        <span class="text-muted">Belum ujian</span>
                      <?php endif; ?>
                    </td>
                    <td>
                      <div class="fw-semibold"><?= (int) $st['quest_done'] ?>/<?= (int) $totals['quest_pub'] ?></div>
                      <div class="text-muted" style="font-size: 0.75rem;"><?= (int) $st['badge_count'] ?> lencana</div>
                    </td>
                    <td class="text-muted"><?= e($st['last_activity_rel']) ?></td>
                    <td class="text-end d-print-none">
                      <a href="<?= e(base_url('guru/siswa_detail.php?id=' . (int) $st['id'])) ?>" class="btn btn-sm btn-outline-primary rounded-pill px-3">
                        Detail
                      </a>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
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
