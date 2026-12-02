<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/student_dashboard_service.php';

$actor = require_login();
$flash = get_flash();

try {
    $pdo = sibaca_db();
    $stats = get_student_dashboard_stats($pdo, (int) $actor['id']);
} catch (Throwable $e) {
    error_log('[SIBACA Dashboard Page] ' . $e->getMessage());
    render_error_page(500, 'Gangguan Memuat Dashboard', 'Statistik dan progres belajar belum dapat dimuat dari basis data.', base_url('index.php'));
}

$u = $stats['user'];
$firstName = explode(' ', trim($u['nama_lengkap']))[0] ?: $u['nama_lengkap'];
$qs = $stats['quest_summary'];
$tq = $qs['today_quest'];
$cm = $stats['continue_material'];
$mp = $stats['module_progress'];
$badgesInfo = $stats['badges'];
$miniBadges = array_slice($badgesInfo['items'], 0, 4);
$activities = $stats['recent_activities'];
$notifications = $stats['notifications'];

$questStatusLabel = match ($tq['status'] ?? 'available') {
    'in_progress' => 'Sedang Diselidiki',
    'submitted'   => 'Laporan Terkirim',
    'completed'   => 'Selesai',
    'locked'      => 'Terkunci',
    default       => 'Tersedia',
};

$serverPayloadJson = json_encode($stats, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE);
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Dashboard Siswa - SIBACA (Sistem Informasi Baca dan Pemahaman)</title>
  <meta name="description" content="Dashboard utama siswa SIBACA terhubung ke database MySQL untuk statistik XP, pangkat detektif, progres belajar, lencana, dan aktivitas terkini.">

  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <link rel="stylesheet" href="<?= e(asset_url('assets/css/style.css')) ?>">
  <link rel="stylesheet" href="<?= e(asset_url('assets/css/dashboard.css')) ?>">
</head>
<body class="dashboard-body">

  <div class="dashboard-wrapper">

    <!-- ==============================================================
         1. SIDEBAR NAVIGASI (DESKTOP)
         ============================================================== -->
    <aside class="dashboard-sidebar" aria-label="Navigasi Utama Siswa">
      <div class="sidebar-header">
        <a href="<?= e(base_url('dashboard.php')) ?>" class="sidebar-brand">
          <img src="<?= e(asset_url('assets/images/logo-sibaca.svg')) ?>" alt="SIBACA Logo" width="130" height="38">
          <span class="sidebar-brand-sub"><?= e(strtoupper($u['role'])) ?></span>
        </a>
      </div>

      <div class="sidebar-user-card">
        <img src="<?= e(asset_url('assets/images/mascot.jpg')) ?>" alt="Foto Siswa" class="sidebar-user-avatar" width="44" height="44">
        <div class="sidebar-user-info">
          <div class="sidebar-user-name" id="sidebarStudentName"><?= e($u['nama_lengkap']) ?></div>
          <div class="sidebar-user-rank">
            <i class="bi bi-patch-check-fill text-primary"></i>
            <span id="sidebarStudentRank"><?= e($u['rank_name']) ?></span>
          </div>
          <div class="small text-muted" style="font-size: 0.72rem;"><?= e($u['kelas_nama']) ?></div>
        </div>
      </div>

      <div class="sidebar-nav-container">
        <div class="sidebar-section-title">Menu Utama</div>
        <ul class="sidebar-nav-list">
          <li class="sidebar-nav-item">
            <a href="<?= e(base_url('dashboard.php')) ?>" class="sidebar-nav-link active">
              <i class="bi bi-grid-1x2-fill"></i>
              <span>Dashboard</span>
            </a>
          </li>
          <li class="sidebar-nav-item">
            <a href="<?= e(base_url('materi.php')) ?>" class="sidebar-nav-link">
              <i class="bi bi-book-half"></i>
              <span>Materi Belajar</span>
            </a>
          </li>
          <li class="sidebar-nav-item">
            <a href="<?= e(base_url('sq3r.php')) ?>" class="sidebar-nav-link">
              <i class="bi bi-diagram-3-fill"></i>
              <span>Metode SQ3R</span>
            </a>
          </li>
          <li class="sidebar-nav-item">
            <a href="<?= e(base_url('e-lkpd.php')) ?>" class="sidebar-nav-link">
              <i class="bi bi-journal-text"></i>
              <span>E-LKPD</span>
            </a>
          </li>
          <li class="sidebar-nav-item">
            <a href="<?= e(base_url('latihan.php')) ?>" class="sidebar-nav-link">
              <i class="bi bi-pencil-square"></i>
              <span>Latihan</span>
            </a>
          </li>
          <li class="sidebar-nav-item">
            <a href="<?= e(base_url('evaluasi.php')) ?>" class="sidebar-nav-link">
              <i class="bi bi-clipboard2-check-fill"></i>
              <span>Evaluasi</span>
            </a>
          </li>
          <li class="sidebar-nav-item">
            <a href="<?= e(base_url('refleksi.php')) ?>" class="sidebar-nav-link">
              <i class="bi bi-emoji-smile-fill"></i>
              <span>Refleksi</span>
            </a>
          </li>
        </ul>

        <div class="sidebar-section-title">Petualangan & Capaian</div>
        <ul class="sidebar-nav-list">
          <li class="sidebar-nav-item">
            <a href="<?= e(base_url('game.php')) ?>" class="sidebar-nav-link">
              <i class="bi bi-compass-fill text-warning"></i>
              <span>Game Petualangan</span>
              <span class="sidebar-nav-badge bg-warning text-dark">10 Level</span>
            </a>
          </li>
          <li class="sidebar-nav-item">
            <button type="button" class="sidebar-nav-link w-100 border-0 bg-transparent text-start" onclick="openDashboardModal('modalPrestasiSaya')">
              <i class="bi bi-award-fill text-success"></i>
              <span>Prestasi Saya</span>
            </button>
          </li>
          <li class="sidebar-nav-item">
            <a href="<?= e(base_url('index.php')) ?>" class="sidebar-nav-link">
              <i class="bi bi-house-door-fill"></i>
              <span>Beranda SIBACA</span>
            </a>
          </li>
        </ul>

        <?php if ($u['role'] === 'guru' || $u['role'] === 'admin'): ?>
          <div class="sidebar-section-title">Akses Pendidik</div>
          <ul class="sidebar-nav-list">
            <li class="sidebar-nav-item">
              <a href="<?= e(base_url('guru/index.php')) ?>" class="sidebar-nav-link">
                <i class="bi bi-mortarboard-fill text-primary"></i>
                <span>Panel Guru</span>
              </a>
            </li>
            <?php if ($u['role'] === 'admin'): ?>
              <li class="sidebar-nav-item">
                <a href="<?= e(base_url('admin/index.php')) ?>" class="sidebar-nav-link">
                  <i class="bi bi-shield-lock-fill text-danger"></i>
                  <span>Panel Admin</span>
                </a>
              </li>
            <?php endif; ?>
          </ul>
        <?php endif; ?>
      </div>

      <div class="sidebar-footer">
        <form action="<?= e(base_url('actions/auth_logout.php')) ?>" method="post" class="m-0">
          <?= csrf_field() ?>
          <button type="submit" class="sidebar-footer-btn w-100 border-0 bg-transparent text-start">
            <i class="bi bi-box-arrow-right"></i>
            <span>Keluar Akun</span>
          </button>
        </form>
      </div>
    </aside>

    <!-- ==============================================================
         2. MAIN DASHBOARD AREA
         ============================================================== -->
    <div class="dashboard-main">

      <header class="dashboard-topbar">
        <div class="d-flex align-items-center gap-3">
          <button class="btn btn-sm btn-light border d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#sidebarMobileOffcanvas" aria-controls="sidebarMobileOffcanvas" aria-label="Buka Menu Sidebar">
            <i class="bi bi-list fs-5"></i>
          </button>

          <nav aria-label="breadcrumb">
            <div class="topbar-breadcrumb">
              <span class="d-none d-sm-inline">SIBACA</span>
              <span class="d-none d-sm-inline">/</span>
              <span class="crumb-active" id="topbarActiveBreadcrumb">Ringkasan Dashboard</span>
            </div>
          </nav>
        </div>

        <div class="topbar-search-box">
          <i class="bi bi-search topbar-search-icon"></i>
          <input type="text" class="topbar-search-input" id="topbarSearchInput" placeholder="Cari materi, SQ3R, kuis, misi..." aria-label="Cari modul">
        </div>

        <div class="topbar-actions">
          <button type="button" class="topbar-icon-btn" onclick="openDashboardModal('modalNotifikasiBelajar')" aria-label="Notifikasi Belajar" title="Notifikasi Belajar">
            <i class="bi bi-bell"></i>
            <?php if (!empty($notifications)): ?>
              <span class="topbar-notif-dot" id="topbarNotifBadge"></span>
            <?php endif; ?>
          </button>

          <div class="dropdown">
            <button type="button" class="topbar-user-pill" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Menu Akun Siswa">
              <img src="<?= e(asset_url('assets/images/mascot.jpg')) ?>" alt="Foto Siswa" class="topbar-avatar" width="32" height="32">
              <span class="small fw-bold text-navy d-none d-md-inline" id="topbarStudentName">Halo, <?= e($firstName) ?></span>
              <i class="bi bi-chevron-down small text-muted"></i>
            </button>
            <ul class="dropdown-menu dropdown-menu-end shadow-sm border rounded-4 p-2" style="width: 240px; max-width: calc(100vw - 2rem);">
              <li>
                <span class="dropdown-item-text small text-muted" id="topbarStudentRoleLabel">
                  <?= e($u['kelas_nama']) ?> &middot; <?= e(strtoupper($u['role'])) ?>
                </span>
              </li>
              <li><hr class="dropdown-divider"></li>
              <li>
                <button type="button" class="dropdown-item rounded-3 small fw-semibold" onclick="openDashboardModal('modalPrestasiSaya')">
                  <i class="bi bi-award me-2 text-warning"></i>Prestasi & Lencana
                </button>
              </li>
              <li>
                <a class="dropdown-item rounded-3 small fw-semibold" href="<?= e(base_url('hasil-evaluasi.php')) ?>">
                  <i class="bi bi-clipboard-data me-2 text-primary"></i>Laporan Rapor Belajar
                </a>
              </li>
              <li>
                <a class="dropdown-item rounded-3 small fw-semibold" href="<?= e(base_url('index.php')) ?>">
                  <i class="bi bi-house-door me-2 text-secondary"></i>Beranda Utama SIBACA
                </a>
              </li>
              <li><hr class="dropdown-divider"></li>
              <li>
                <form action="<?= e(base_url('actions/auth_logout.php')) ?>" method="post" class="m-0">
                  <?= csrf_field() ?>
                  <button type="submit" class="dropdown-item rounded-3 small text-danger fw-semibold">
                    <i class="bi bi-box-arrow-right me-2"></i>Keluar Akun
                  </button>
                </form>
              </li>
            </ul>
          </div>
        </div>
      </header>

      <main class="dashboard-content">
        <?php if ($flash !== null): ?>
          <div class="alert alert-<?= e($flash['type']) ?> border-0 rounded-4 shadow-sm mb-4" role="alert">
            <strong><?= e($flash['title']) ?>:</strong> <?= e($flash['message']) ?>
          </div>
        <?php endif; ?>

        <section id="viewSection_overview" class="dashboard-view-section active" aria-labelledby="heroMainHeading">

          <!-- Welcome Hero -->
          <div class="dash-welcome-hero">
            <div class="row align-items-center">
              <div class="col-lg-8 col-md-7">
                <div class="hero-text-content">
                  <div class="hero-badge-tag">
                    <i class="bi bi-stars text-warning"></i>
                    <span>Portal Literasi &middot; <?= e($u['kelas_nama']) ?></span>
                  </div>

                  <h1 class="hero-heading" id="heroMainHeading">
                    Halo, <span id="heroStudentName"><?= e($firstName) ?></span>! Siap Melanjutkan Petualangan Hari Ini?
                  </h1>

                  <p class="hero-description">
                    Buka buku catatan detektifmu, teliti bukti penting dalam teks informasi, dan pecahkan misteri membaca di lingkungan sekolahmu dengan cerdas!
                  </p>

                  <div class="hero-action-buttons">
                    <a href="<?= e(base_url($cm ? $cm['url'] : 'materi.php')) ?>" class="btn-hero-primary">
                      <i class="bi bi-play-circle-fill"></i>
                      <span>Lanjutkan Belajar</span>
                    </a>
                    <a href="<?= e(base_url('game.php')) ?>" class="btn-hero-secondary">
                      <i class="bi bi-compass-fill text-warning"></i>
                      <span>Mulai Petualangan</span>
                    </a>
                  </div>
                </div>
              </div>

              <div class="col-lg-4 col-md-5">
                <div class="hero-illustration-wrapper">
                  <img src="<?= e(asset_url('assets/images/dashboard-detective.jpg')) ?>" alt="Ilustrasi Detektif Cilik Membaca" class="hero-detective-img" width="220" height="220">
                </div>
              </div>
            </div>
          </div>

          <!-- 4 Stats Cards (MySQL Real Data) -->
          <div class="row g-3 mb-4">
            <div class="col-xl-3 col-sm-6">
              <div class="stat-card">
                <div class="stat-icon-disc" style="background-color: var(--dash-reward-light); color: var(--dash-reward-dark);">
                  <i class="bi bi-star-fill"></i>
                </div>
                <div class="stat-content">
                  <div class="stat-label">Total Poin (XP)</div>
                  <div class="stat-value" id="statTotalXP"><?= (int) $u['xp_total'] ?> XP</div>
                  <div class="stat-note text-success" id="statXpWeekNote"><i class="bi bi-arrow-up-short"></i>+<?= (int) $u['xp_this_week'] ?> XP minggu ini</div>
                </div>
              </div>
            </div>

            <div class="col-xl-3 col-sm-6">
              <div class="stat-card">
                <div class="stat-icon-disc" style="background-color: var(--dash-primary-light); color: var(--dash-primary);">
                  <i class="bi bi-shield-check"></i>
                </div>
                <div class="stat-content">
                  <div class="stat-label">Pangkat Detektif</div>
                  <div class="stat-value fs-6 mt-1 mb-1" id="statLevelDetektif"><?= e($u['rank_name']) ?></div>
                  <div class="stat-note text-muted" id="statRankNote"><i class="bi bi-award"></i>Tingkat <?= (int) $u['rank_tier'] ?> dari 5</div>
                </div>
              </div>
            </div>

            <div class="col-xl-3 col-sm-6">
              <div class="stat-card">
                <div class="stat-icon-disc" style="background-color: var(--dash-success-light); color: var(--dash-success);">
                  <i class="bi bi-compass-fill"></i>
                </div>
                <div class="stat-content">
                  <div class="stat-label">Misi Selesai</div>
                  <div class="stat-value" id="statMisiSelesai"><?= (int) $qs['completed_quests'] ?> / <?= (int) $qs['total_quests'] ?> Misi</div>
                  <div class="stat-note text-muted" id="statMisiNote"><i class="bi bi-geo-alt"></i><?= (int) $qs['completion_pct'] ?>% Lokasi Sekolah</div>
                </div>
              </div>
            </div>

            <div class="col-xl-3 col-sm-6">
              <div class="stat-card">
                <div class="stat-icon-disc" style="background-color: var(--dash-orange-light); color: var(--dash-orange);">
                  <i class="bi bi-fire"></i>
                </div>
                <div class="stat-content">
                  <div class="stat-label">Streak Belajar</div>
                  <div class="stat-value" id="statStreakBelajar"><?= (int) $u['streak_hari'] ?> Hari</div>
                  <div class="stat-note text-orange" id="statStreakNote"><i class="bi bi-calendar-check"></i>Konsisten membaca</div>
                </div>
              </div>
            </div>
          </div>

          <!-- Lanjutkan Belajar & Misi Detektif Hari Ini -->
          <div class="row g-4 mb-4">
            <div class="col-lg-6">
              <div class="continue-card">
                <div>
                  <div class="d-flex justify-content-between align-items-center mb-1">
                    <span class="continue-card-tag"><i class="bi bi-bookmark-fill"></i> Terakhir Dipelajari</span>
                    <span class="small text-muted" id="continueMateriCategory"><?= e($cm['kategori'] ?? 'Materi Literasi') ?></span>
                  </div>

                  <h2 class="continue-title" id="continueMateriTitle"><?= e($cm['judul'] ?? 'Materi Teks Informasi') ?></h2>
                  <p class="continue-desc" id="continueMateriDesc"><?= e($cm['deskripsi'] ?? 'Baca teks informasi dengan cermat sebelum mengerjakan latihan.') ?></p>

                  <div class="continue-progress-wrap">
                    <div class="continue-progress-meta">
                      <span class="text-navy"><i class="bi bi-check2-circle text-primary me-1"></i>Progres Membaca</span>
                      <span class="text-primary fw-bold" id="continueMateriPctText"><?= (int) ($cm['persen_baca'] ?? 0) ?>% Selesai</span>
                    </div>
                    <div class="continue-progress-bar">
                      <div class="continue-progress-fill" id="continueMateriProgressFill" style="width: <?= (int) ($cm['persen_baca'] ?? 0) ?>%;"></div>
                    </div>
                    <div class="small text-muted mt-2" id="continueMateriSubNote" style="font-size: 0.78rem;">
                      <i class="bi bi-journal-check me-1"></i>
                      <?php if (($cm['status'] ?? '') === 'selesai'): ?>
                        Topik ini sudah selesai kamu pelajari
                      <?php elseif (($cm['status'] ?? '') === 'sedang_dibaca'): ?>
                        Sedang dibaca &middot; Lanjutkan sampai tuntas
                      <?php else: ?>
                        Topik #<?= (int) ($cm['urutan_topik'] ?? 1) ?> siap dipelajari
                      <?php endif; ?>
                    </div>
                  </div>
                </div>

                <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 pt-2 border-top">
                  <a href="<?= e(base_url($cm['url'] ?? 'materi.php')) ?>" id="continueMateriLink" class="btn btn-sibaca-primary px-4 py-2">
                    <i class="bi bi-book-half me-1"></i> Lanjutkan Membaca
                  </a>
                  <a href="<?= e(base_url('materi.php')) ?>" class="btn btn-outline-secondary rounded-pill px-3 py-2 small">
                    Daftar Semua Materi
                  </a>
                </div>
              </div>
            </div>

            <div class="col-lg-6">
              <div class="quest-hero-card">
                <div>
                  <div class="d-flex justify-content-between align-items-center mb-1">
                    <span class="quest-badge-tag"><i class="bi bi-search"></i> Misi Detektif Hari Ini</span>
                    <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill small" id="todayQuestStatusBadge"><?= e($questStatusLabel) ?></span>
                  </div>

                  <h2 class="quest-title" id="todayQuestTitle">
                    Level <?= (int) ($tq['level_number'] ?? 1) ?>: <?= e($tq['title'] ?? 'Benda yang Hilang') ?>
                  </h2>
                  <p class="quest-desc" id="todayQuestDesc"><?= e($tq['description'] ?? 'Baca petunjuknya dan pecahkan misi detektif di sekolah!') ?></p>

                  <div class="quest-specs-grid">
                    <div class="quest-spec-item"><i class="bi bi-geo-alt-fill"></i><span>Lokasi: <strong id="todayQuestLocation"><?= e($tq['location'] ?? 'Ruang Kelas') ?></strong></span></div>
                    <div class="quest-spec-item"><i class="bi bi-bar-chart-fill"></i><span>Tingkat: <strong id="todayQuestDifficulty"><?= e($tq['difficulty'] ?? 'Mudah') ?></strong></span></div>
                    <div class="quest-spec-item"><i class="bi bi-clock-history"></i><span>Waktu: <strong id="todayQuestMinutes"><?= (int) ($tq['estimated_minutes'] ?? 10) ?> Menit</strong></span></div>
                    <div class="quest-spec-item"><i class="bi bi-award-fill"></i><span>Hadiah: <strong id="todayQuestXP">+<?= (int) ($tq['reward_xp'] ?? 100) ?> XP</strong></span></div>
                  </div>

                  <div class="quest-map-mini-preview" style="background-image: url('<?= e(asset_url('assets/images/school-adventure-map.jpg')) ?>');">
                    <div class="quest-map-mini-overlay">
                      <div class="d-flex align-items-center gap-2">
                        <div class="quest-map-pin-pulse" id="todayQuestPinNum"><?= (int) ($tq['level_number'] ?? 1) ?></div>
                        <div class="small fw-bold" id="todayQuestPinLabel">Pos Investigasi: <?= e($tq['location'] ?? 'Ruang Kelas') ?></div>
                      </div>
                      <span class="badge bg-dark bg-opacity-75 small">Peta Sekolah</span>
                    </div>
                  </div>
                </div>

                <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 pt-2 border-top">
                  <a href="<?= e(base_url('game.php')) ?>" class="btn btn-sibaca-yellow px-4 py-2">
                    <span>Buka Misi & Peta Petualangan</span>
                    <i class="bi bi-arrow-right ms-1"></i>
                  </a>
                  <a href="<?= e(base_url('sq3r.php')) ?>" class="btn btn-outline-secondary rounded-pill px-3 py-2 small">
                    Panduan SQ3R
                  </a>
                </div>
              </div>
            </div>
          </div>

          <!-- Progres Belajar 5 Modul, Prestasi & Lencana, Aktivitas Terakhir, & Tips -->
          <div class="row g-4">
            <div class="col-lg-4 col-md-6">
              <div class="dash-card h-100">
                <div class="dash-card-header">
                  <div>
                    <h3 class="dash-card-title"><i class="bi bi-graph-up-arrow text-primary"></i><span>Progres Belajar</span></h3>
                    <div class="dash-card-subtitle">Capaian modul membaca SIBACA</div>
                  </div>
                </div>

                <div class="progress-module-row">
                  <div class="progress-module-info">
                    <div class="progress-module-icon" style="background-color: #dbeafe; color: #1e40af;"><i class="bi bi-book"></i></div>
                    <div><div class="text-navy">Materi Bacaan</div><div class="small text-muted" id="progMateriMeta"><?= e($mp['materi']['meta']) ?></div></div>
                  </div>
                  <div class="progress-module-bar-wrap text-end">
                    <span class="small fw-bold text-navy" id="progMateriPct"><?= (int) $mp['materi']['pct'] ?>%</span>
                    <div class="progress-tiny-bar"><div class="bg-primary h-100" id="progMateriBar" style="width: <?= (int) $mp['materi']['pct'] ?>%;"></div></div>
                  </div>
                </div>

                <div class="progress-module-row">
                  <div class="progress-module-info">
                    <div class="progress-module-icon" style="background-color: #ede9fe; color: #6d28d9;"><i class="bi bi-diagram-3"></i></div>
                    <div><div class="text-navy">Metode SQ3R</div><div class="small text-muted" id="progSq3rMeta"><?= e($mp['sq3r']['meta']) ?></div></div>
                  </div>
                  <div class="progress-module-bar-wrap text-end">
                    <span class="small fw-bold text-navy" id="progSq3rPct"><?= (int) $mp['sq3r']['pct'] ?>%</span>
                    <div class="progress-tiny-bar"><div class="bg-purple h-100" id="progSq3rBar" style="width: <?= (int) $mp['sq3r']['pct'] ?>%; background-color: #8b5cf6;"></div></div>
                  </div>
                </div>

                <div class="progress-module-row">
                  <div class="progress-module-info">
                    <div class="progress-module-icon" style="background-color: #fef3c7; color: #b45309;"><i class="bi bi-journal-text"></i></div>
                    <div><div class="text-navy">E-LKPD Mandiri</div><div class="small text-muted" id="progElkpdMeta"><?= e($mp['elkpd']['meta']) ?></div></div>
                  </div>
                  <div class="progress-module-bar-wrap text-end">
                    <span class="small fw-bold text-navy" id="progElkpdPct"><?= (int) $mp['elkpd']['pct'] ?>%</span>
                    <div class="progress-tiny-bar"><div class="bg-warning h-100" id="progElkpdBar" style="width: <?= (int) $mp['elkpd']['pct'] ?>%;"></div></div>
                  </div>
                </div>

                <div class="progress-module-row">
                  <div class="progress-module-info">
                    <div class="progress-module-icon" style="background-color: #dcfce7; color: #15803d;"><i class="bi bi-pencil"></i></div>
                    <div><div class="text-navy">Latihan Soal</div><div class="small text-muted" id="progLatihanMeta"><?= e($mp['latihan']['meta']) ?></div></div>
                  </div>
                  <div class="progress-module-bar-wrap text-end">
                    <span class="small fw-bold text-navy" id="progLatihanPct"><?= (int) $mp['latihan']['pct'] ?>%</span>
                    <div class="progress-tiny-bar"><div class="bg-success h-100" id="progLatihanBar" style="width: <?= (int) $mp['latihan']['pct'] ?>%;"></div></div>
                  </div>
                </div>

                <div class="progress-module-row">
                  <div class="progress-module-info">
                    <div class="progress-module-icon" style="background-color: #ffe4e6; color: #be123c;"><i class="bi bi-clipboard2-check"></i></div>
                    <div><div class="text-navy">Evaluasi Akhir</div><div class="small text-muted" id="progEvaluasiMeta"><?= e($mp['evaluasi']['meta']) ?></div></div>
                  </div>
                  <div class="progress-module-bar-wrap text-end">
                    <span class="small fw-bold text-navy" id="progEvaluasiPct"><?= (int) $mp['evaluasi']['pct'] ?>%</span>
                    <div class="progress-tiny-bar"><div class="bg-danger h-100" id="progEvaluasiBar" style="width: <?= (int) $mp['evaluasi']['pct'] ?>%;"></div></div>
                  </div>
                </div>

                <div class="pt-3 border-top mt-3 text-center">
                  <a href="<?= e(base_url('evaluasi.php')) ?>" class="btn btn-sm btn-outline-primary rounded-pill px-3 w-100">
                    <i class="bi bi-file-earmark-bar-graph me-1"></i> Buka Evaluasi & Analisis Skor
                  </a>
                </div>
              </div>
            </div>

            <div class="col-lg-4 col-md-6">
              <div class="dash-card h-100 d-flex flex-column justify-content-between">
                <div>
                  <div class="dash-card-header">
                    <div>
                      <h3 class="dash-card-title"><i class="bi bi-award-fill text-warning"></i><span>Prestasi & Lencana</span></h3>
                      <div class="dash-card-subtitle"><?= (int) $badgesInfo['unlocked_count'] ?> dari <?= (int) $badgesInfo['total_count'] ?> lencana terbuka</div>
                    </div>
                  </div>

                  <div class="row g-2 mb-3" id="overviewBadgesGrid">
                    <?php foreach ($miniBadges as $b): ?>
                      <?php $unlocked = !empty($b['is_unlocked']); ?>
                      <div class="col-6">
                        <div class="badge-mini-card <?= $unlocked ? 'unlocked' : 'locked' ?>">
                          <div class="badge-mini-icon-disc" style="background-color: <?= $unlocked ? e($b['warna_hex']) : '#cbd5e1' ?>;">
                            <i class="bi <?= $unlocked ? e($b['icon_class']) : 'bi-lock-fill' ?>"></i>
                          </div>
                          <div class="badge-mini-title"><?= e($b['nama_lencana']) ?></div>
                          <div class="badge-mini-desc"><?= e($b['kategori']) ?></div>
                        </div>
                      </div>
                    <?php endforeach; ?>
                  </div>
                </div>

                <div class="pt-2 border-top text-center">
                  <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-3 w-100" onclick="openDashboardModal('modalPrestasiSaya')">
                    <i class="bi bi-trophy me-1"></i> Lihat Semua Lencana
                  </button>
                </div>
              </div>
            </div>

            <div class="col-lg-4 col-md-12">
              <div class="d-flex flex-column gap-3 h-100">
                <div class="dash-card flex-grow-1">
                  <div class="dash-card-header mb-3">
                    <div>
                      <h3 class="dash-card-title"><i class="bi bi-clock-history text-primary"></i><span>Aktivitas Terakhir</span></h3>
                      <div class="dash-card-subtitle">Riwayat belajar terkini dari database</div>
                    </div>
                  </div>

                  <div class="timeline-list" id="overviewTimelineList">
                    <?php if (empty($activities)): ?>
                      <div class="p-3 bg-light rounded-4 border text-center small text-muted">
                        Belum ada aktivitas belajar tercatat untuk akun ini. Yuk mulai baca Materi atau pecahkan Misi Level 1!
                      </div>
                    <?php else: ?>
                      <?php foreach ($activities as $act): ?>
                        <div class="timeline-item">
                          <div class="timeline-dot <?= e($act['dot_type']) ?>"></div>
                          <div class="timeline-text"><?= e($act['text']) ?></div>
                          <div class="timeline-time"><?= e($act['relative_time']) ?></div>
                        </div>
                      <?php endforeach; ?>
                    <?php endif; ?>
                  </div>
                </div>

                <div class="tip-card">
                  <div class="tip-icon-header">
                    <span class="tip-badge" id="tipBadgeTag"><i class="bi bi-search"></i> Tips SQ3R: Survey</span>
                    <button type="button" class="btn-tip-cycle" id="btnCycleTip" title="Tampilkan tips literasi lainnya">
                      <i class="bi bi-arrow-repeat me-1"></i> Ganti Tips
                    </button>
                  </div>
                  <div class="tip-content-text" id="tipContentText">
                    "Sebelum membaca seluruh teks, lihat judul, gambar, dan subjudulnya terlebih dahulu. Ini membantu otakmu memprediksi isi informasi!"
                  </div>
                  <div class="small text-muted" style="font-size: 0.75rem;">
                    <i class="bi bi-lightbulb-fill text-warning me-1"></i> Saran membaca efektif siswa.
                  </div>
                </div>
              </div>
            </div>
          </div>

        </section>
      </main>
    </div>
  </div>

  <!-- Mobile Offcanvas Sidebar -->
  <div class="offcanvas offcanvas-start" tabindex="-1" id="sidebarMobileOffcanvas" aria-labelledby="sidebarMobileOffcanvasLabel">
    <div class="offcanvas-header border-bottom">
      <div class="d-flex align-items-center gap-2" id="sidebarMobileOffcanvasLabel">
        <img src="<?= e(asset_url('assets/images/logo-sibaca.svg')) ?>" alt="SIBACA Logo" width="120" height="34">
        <span class="sidebar-brand-sub"><?= e(strtoupper($u['role'])) ?></span>
      </div>
      <button type="button" class="btn-close shadow-none" data-bs-dismiss="offcanvas" aria-label="Tutup"></button>
    </div>
    <div class="offcanvas-body p-0 d-flex flex-column justify-content-between">
      <div>
        <div class="sidebar-user-card m-3">
          <img src="<?= e(asset_url('assets/images/mascot.jpg')) ?>" alt="Foto Siswa" class="sidebar-user-avatar" width="40" height="40">
          <div class="sidebar-user-info">
            <div class="sidebar-user-name" id="mobileSidebarStudentName"><?= e($u['nama_lengkap']) ?></div>
            <div class="sidebar-user-rank">
              <i class="bi bi-patch-check-fill text-primary"></i>
              <span id="mobileSidebarStudentRank"><?= e($u['rank_name']) ?></span>
            </div>
          </div>
        </div>
        <div class="px-3 pb-3">
          <ul class="sidebar-nav-list">
            <li class="sidebar-nav-item"><a href="<?= e(base_url('dashboard.php')) ?>" class="sidebar-nav-link active"><i class="bi bi-grid-1x2-fill"></i><span>Dashboard</span></a></li>
            <li class="sidebar-nav-item"><a href="<?= e(base_url('materi.php')) ?>" class="sidebar-nav-link"><i class="bi bi-book-half"></i><span>Materi Belajar</span></a></li>
            <li class="sidebar-nav-item"><a href="<?= e(base_url('sq3r.php')) ?>" class="sidebar-nav-link"><i class="bi bi-diagram-3-fill"></i><span>Metode SQ3R</span></a></li>
            <li class="sidebar-nav-item"><a href="<?= e(base_url('e-lkpd.php')) ?>" class="sidebar-nav-link"><i class="bi bi-journal-text"></i><span>E-LKPD</span></a></li>
            <li class="sidebar-nav-item"><a href="<?= e(base_url('latihan.php')) ?>" class="sidebar-nav-link"><i class="bi bi-pencil-square"></i><span>Latihan</span></a></li>
            <li class="sidebar-nav-item"><a href="<?= e(base_url('evaluasi.php')) ?>" class="sidebar-nav-link"><i class="bi bi-clipboard2-check-fill"></i><span>Evaluasi</span></a></li>
            <li class="sidebar-nav-item"><a href="<?= e(base_url('refleksi.php')) ?>" class="sidebar-nav-link"><i class="bi bi-emoji-smile-fill"></i><span>Refleksi</span></a></li>
            <li class="sidebar-nav-item"><a href="<?= e(base_url('game.php')) ?>" class="sidebar-nav-link"><i class="bi bi-compass-fill text-warning"></i><span>Game Petualangan</span></a></li>
          </ul>
        </div>
      </div>
      <div class="p-3 border-top">
        <form action="<?= e(base_url('actions/auth_logout.php')) ?>" method="post" class="m-0">
          <?= csrf_field() ?>
          <button type="submit" class="btn btn-outline-danger w-100 rounded-pill">
            <i class="bi bi-box-arrow-right me-1"></i> Keluar Akun
          </button>
        </form>
      </div>
    </div>
  </div>

  <!-- Modal Prestasi Saya -->
  <div class="modal fade" id="modalPrestasiSaya" tabindex="-1" aria-labelledby="modalPrestasiTitle" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
      <div class="modal-content rounded-4 border-0 shadow">
        <div class="modal-header border-bottom-0 pb-0">
          <div>
            <span class="badge bg-warning-subtle text-warning-emphasis border border-warning rounded-pill px-3 py-1 small fw-bold mb-1">Portofolio Detektif Literasi</span>
            <h3 class="h4 fw-bold text-navy mb-0" id="modalPrestasiTitle">Prestasi & Gelar Keahlian</h3>
          </div>
          <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal" aria-label="Tutup"></button>
        </div>
        <div class="modal-body p-4">
          <div class="p-4 rounded-4 mb-4 text-center border" style="background: linear-gradient(135deg, #fffbeb 0%, #ffffff 100%); border-color: #fde68a !important;">
            <div class="p-2 bg-warning-subtle text-warning-emphasis rounded-circle d-inline-flex mb-2 fs-1"><i class="bi bi-trophy-fill text-warning"></i></div>
            <h4 class="h5 fw-bold text-navy mb-1" id="modalPrestasiRank">Pangkat Siswa: <?= e($u['rank_name']) ?></h4>
            <div class="d-flex justify-content-center gap-3 flex-wrap small mt-3">
              <span class="badge bg-primary text-white px-3 py-2 rounded-pill" id="modalPrestasiXP">Total: <?= (int) $u['xp_total'] ?> XP</span>
              <span class="badge bg-success text-white px-3 py-2 rounded-pill" id="modalPrestasiBadgesCount"><?= (int) $badgesInfo['unlocked_count'] ?> Lencana Terverifikasi</span>
              <span class="badge bg-info text-dark px-3 py-2 rounded-pill" id="modalPrestasiMisiCount"><?= (int) $qs['completed_quests'] ?> Misi Selesai</span>
            </div>
          </div>
          <h5 class="fs-6 fw-bold text-navy mb-3"><i class="bi bi-award me-1 text-primary"></i>Daftar Lencana Sekolah:</h5>
          <div class="row g-3 mb-3" id="modalPrestasiBadgesList"></div>
        </div>
        <div class="modal-footer border-top-0 pt-0 pb-4 px-4 d-flex justify-content-between flex-wrap gap-2">
          <button type="button" class="btn btn-outline-secondary rounded-pill px-4" data-bs-dismiss="modal">Tutup</button>
          <a href="<?= e(base_url('game.php')) ?>" class="btn btn-sibaca-yellow px-4 py-2"><span>Buka Seluruh 10 Misi di Peta</span><i class="bi bi-arrow-right ms-1"></i></a>
        </div>
      </div>
    </div>
  </div>

  <!-- Modal Notifikasi Belajar -->
  <div class="modal fade" id="modalNotifikasiBelajar" tabindex="-1" aria-labelledby="modalNotifTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
      <div class="modal-content rounded-4 border-0 shadow">
        <div class="modal-header border-bottom-0 pb-0">
          <div>
            <span class="badge bg-info-subtle text-info-emphasis border rounded-pill px-3 py-1 small fw-bold mb-1">Pemberitahuan Belajar</span>
            <h3 class="h4 fw-bold text-navy mb-0" id="modalNotifTitle">Notifikasi Siswa</h3>
          </div>
          <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal" aria-label="Tutup"></button>
        </div>
        <div class="modal-body p-4">
          <div class="list-group list-group-flush mb-3" id="modalNotifList">
            <?php if (empty($notifications)): ?>
              <div class="text-center small text-muted py-3">Belum ada pemberitahuan baru saat ini.</div>
            <?php else: ?>
              <?php foreach ($notifications as $n): ?>
                <div class="list-group-item px-0 py-3 border-bottom notif-list-item unread">
                  <div class="d-flex align-items-start gap-3">
                    <div class="p-2 <?= e($n['bg_class']) ?> rounded-circle fs-5 flex-shrink-0"><i class="bi <?= e($n['icon']) ?>"></i></div>
                    <div>
                      <div class="fw-bold text-navy small"><?= e($n['title']) ?></div>
                      <div class="small text-secondary"><?= e($n['message']) ?></div>
                      <div class="small text-muted mt-1" style="font-size: 0.72rem;"><?= e($n['time_label']) ?></div>
                    </div>
                  </div>
                </div>
              <?php endforeach; ?>
            <?php endif; ?>
          </div>
        </div>
        <div class="modal-footer border-top-0 pt-0 pb-4 px-4 d-flex justify-content-between flex-wrap gap-2">
          <button type="button" class="btn btn-outline-secondary rounded-pill px-3" data-bs-dismiss="modal">Tutup</button>
          <button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-3" id="btnMarkAllNotificationsRead">
            <i class="bi bi-check2-all me-1"></i> Tandai Sudah Dibaca
          </button>
        </div>
      </div>
    </div>
  </div>

  <script>
    window.SIBACA_SERVER_DASHBOARD = <?= $serverPayloadJson ?>;
    window.SIBACA_AUTH_USER = <?= json_encode($u, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?>;
    window.SIBACA_CSRF_TOKEN = <?= json_encode(csrf_token(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
  </script>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script src="<?= e(asset_url('assets/js/main.js')) ?>"></script>
  <script src="<?= e(asset_url('assets/js/dashboard.js')) ?>"></script>
</body>
</html>
