<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/quest_service.php';

$actor = require_role(['siswa', 'guru', 'admin']);
$activeNav = 'game';
$flash = get_flash();
$userId = (int) $actor['id'];
$isTeacherOrAdmin = in_array($actor['role'], ['guru', 'admin'], true);

$requestedTab = trim((string) ($_GET['tab'] ?? ''));
$requestedQuestId = filter_input(INPUT_GET, 'quest_id', FILTER_VALIDATE_INT) ?: 0;
$requestedLevel = filter_input(INPUT_GET, 'level', FILTER_VALIDATE_INT) ?: 0;

if ($requestedTab === 'teacher' && !$isTeacherOrAdmin) {
    render_error_page(
        403,
        'Akses Ditolak',
        'Halaman pengelolaan misi hanya dapat diakses oleh akun Guru atau Administrator.',
        base_url('game.php')
    );
}

try {
    $pdo = sibaca_db();
    $gamePayload = sibaca_get_game_payload($pdo, $userId, $isTeacherOrAdmin);
} catch (Throwable $e) {
    error_log('[SIBACA Game] ' . $e->getMessage());
    render_error_page(
        500,
        'Gangguan Memuat Petualangan',
        'Data misi petualangan belum dapat dimuat dari basis data. Silakan coba beberapa saat lagi.',
        base_url('dashboard.php')
    );
}

$summary = $gamePayload['summary'];
$questsList = $gamePayload['quests'];
$totalLevels = count($questsList);

$bootstrapJson = json_encode($gamePayload, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE);
$configJson = json_encode([
    'role'             => (string) $actor['role'],
    'isTeacherOrAdmin' => $isTeacherOrAdmin,
    'initialTab'       => $requestedTab,
    'initialQuestId'   => $requestedQuestId,
    'initialLevel'     => $requestedLevel,
    'endpoints'        => [
        'quests' => base_url('api/quests.php'),
        'start'  => base_url('actions/quest_start.php'),
        'hint'   => base_url('actions/quest_hint.php'),
        'submit' => base_url('actions/quest_submit.php'),
        'manage' => base_url('actions/quest_manage.php'),
    ],
], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE);
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>SIBACA Real-Life Adventure - Petualangan Detektif Literasi di Sekolah</title>
  <meta name="description" content="SIBACA Real-Life Adventure: Permainan detektif membaca berbasis dunia nyata di sekolah dengan 10 level quest, pengamatan bukti langsung, dan metode pemahaman teks.">
  <meta property="og:title" content="SIBACA Real-Life Adventure - Petualangan Detektif Literasi di Sekolah">
  <meta property="og:description" content="Petualangan membaca pemahaman teks informasi berbasis eksplorasi nyata di sekolah.">

  <!-- Bootstrap 5 CSS -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <!-- Bootstrap Icons -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <!-- SIBACA Core Stylesheet -->
  <link rel="stylesheet" href="<?= e(asset_url('assets/css/style.css')) ?>">
  <!-- Adventure Quest Stylesheet -->
  <link rel="stylesheet" href="<?= e(asset_url('assets/css/game.css')) ?>">
</head>
<body>

  <?php require __DIR__ . '/includes/navbar.php'; ?>

  <!-- Main Content -->
  <main class="flex-grow-1 py-4">
    <div class="container">

      <?php if ($flash !== null): ?>
        <?php
          $alertClass = match ($flash['type']) {
              'success' => 'alert-success',
              'warning' => 'alert-warning',
              'danger'  => 'alert-danger',
              default   => 'alert-info',
          };
        ?>
        <div class="alert <?= e($alertClass) ?> border-0 rounded-4 shadow-sm mb-3" role="alert">
          <strong><?= e($flash['title']) ?>:</strong> <?= e($flash['message']) ?>
        </div>
      <?php endif; ?>

      <!-- Breadcrumbs & Quick Navigation -->
      <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <nav aria-label="breadcrumb">
          <ol class="breadcrumb breadcrumb-sibaca mb-0">
            <li class="breadcrumb-item"><a href="<?= e(base_url('index.php')) ?>">Beranda</a></li>
            <li class="breadcrumb-item"><a href="<?= e(base_url('game.php')) ?>">Game</a></li>
            <li class="breadcrumb-item active" aria-current="page" id="breadcrumbActiveItem">Peta Petualangan</li>
          </ol>
        </nav>
        <div class="d-flex gap-2">
          <a href="<?= e(base_url('dashboard.php')) ?>" class="btn btn-sm btn-outline-primary rounded-pill px-3">
            <i class="bi bi-grid-1x2-fill me-1"></i> Dashboard
          </a>
          <a href="<?= e(base_url('index.php')) ?>" class="btn btn-sm btn-outline-secondary rounded-pill px-3">
            <i class="bi bi-house-door me-1"></i> Ke Beranda
          </a>
        </div>
      </div>

      <!-- Header Card SIBACA Real-Life Adventure -->
      <section class="sibaca-header-card position-relative overflow-hidden mb-3" aria-labelledby="adventureMainHeading">
        <div class="d-flex align-items-start align-items-sm-center flex-column flex-sm-row gap-3 gap-sm-4">
          <div class="sibaca-header-card-icon" style="background: #e0f2fe; color: #0284c7;">
            <i class="bi bi-compass-fill"></i>
          </div>
          <div>
            <div class="d-flex align-items-center gap-2 mb-1 flex-wrap">
              <span class="badge bg-primary text-white fw-bold rounded-pill px-3 py-1">SIBACA Real-Life Adventure</span>
              <span class="badge bg-warning-subtle text-warning-emphasis border border-warning rounded-pill px-3 py-1"><?= $totalLevels ?> Level Quest Sekolah</span>
              <span id="hudRankBadge" class="badge bg-primary-subtle text-primary border border-primary rounded-pill px-3 py-1"><?= e($summary['rank_name']) ?></span>
            </div>
            <h1 class="h2 fw-bold text-navy mb-1" id="adventureMainHeading">Petualangan Detektif Literasi di Sekolah</h1>
            <p class="text-secondary mb-0" style="max-width: 720px;">
              Ayo jadi detektif cilik! Baca petunjuknya, cari benda atau tulisan nyata di sekolah dengan izin guru, lalu jawab teka-teki dari Level 1 sampai <?= $totalLevels ?>!
            </p>
          </div>
        </div>
      </section>

      <!-- NAVIGATION TAB PILLS -->
      <section class="mb-3" aria-label="Navigasi Menu Game">
        <div class="game-nav-pills">
          <button type="button" class="game-tab-btn active" data-tab="map">
            <i class="bi bi-map-fill"></i>
            <span>Peta Petualangan</span>
          </button>
          <button type="button" class="game-tab-btn" data-tab="badges">
            <i class="bi bi-award-fill"></i>
            <span>Galeri Lencana <span id="tabBadgesCount" class="small">(<?= (int) $summary['unlocked_badges'] ?>/<?= (int) $summary['total_badges'] ?>)</span></span>
          </button>
          <button type="button" class="game-tab-btn" data-tab="evidence">
            <i class="bi bi-journal-check"></i>
            <span>Jurnal Bukti <span id="tabEvidenceCount" class="small">(<?= (int) $summary['evidence_count'] ?>)</span></span>
          </button>
          <?php if ($isTeacherOrAdmin): ?>
            <button type="button" class="game-tab-btn" data-tab="teacher">
              <i class="bi bi-person-workspace"></i>
              <span>Kelola Misi (Guru)</span>
            </button>
          <?php endif; ?>
        </div>
      </section>

      <!-- DETECTIVE HUD BAR (XP, Progress Bar, Legenda Status) -->
      <section class="detective-hud-card" aria-label="Status Progres Petualangan">
        <div class="row g-3 align-items-center">

          <!-- XP Counter -->
          <div class="col-lg-3 col-md-4 col-sm-6">
            <div class="hud-stat-pill">
              <div class="hud-stat-icon" style="background: #f59e0b;">
                <i class="bi bi-star-fill"></i>
              </div>
              <div>
                <span class="small text-muted d-block fw-semibold">Total Poin (XP)</span>
                <strong class="fs-5 text-navy font-heading" id="hudTotalXP"><?= (int) $summary['total_xp'] ?> XP</strong>
              </div>
            </div>
          </div>

          <!-- Progress Bar -->
          <div class="col-lg-4 col-md-4 col-sm-6">
            <div class="p-2 px-3 bg-light rounded-4 border">
              <div class="d-flex justify-content-between small fw-bold mb-1">
                <span class="text-navy"><i class="bi bi-flag-fill text-primary me-1"></i>Progres Level:</span>
                <span class="text-primary" id="hudProgressText"><?= (int) $summary['completed_count'] ?> / <?= (int) $summary['total_levels'] ?> Level Selesai (<?= (int) $summary['progress_pct'] ?>%)</span>
              </div>
              <div class="progress rounded-pill" style="height: 10px;">
                <div id="hudProgressBar" class="progress-bar bg-success rounded-pill" role="progressbar" style="width: <?= (int) $summary['progress_pct'] ?>%;" aria-valuenow="<?= (int) $summary['progress_pct'] ?>" aria-valuemin="0" aria-valuemax="100"></div>
              </div>
            </div>
          </div>

          <!-- Legenda Status (5 Status) -->
          <div class="col-lg-5 col-md-12 text-lg-end">
            <div class="map-legend-box justify-content-lg-end">
              <div class="legend-item" title="Level siap dimainkan">
                <span class="legend-dot" style="background: #0284c7;"></span>
                <span>Tersedia</span>
              </div>
              <div class="legend-item" title="Sedang dalam penyelidikan nyata">
                <span class="legend-dot" style="background: #f59e0b;"></span>
                <span>Investigasi</span>
              </div>
              <div class="legend-item" title="Laporan perlu diperiksa / coba lagi">
                <span class="legend-dot" style="background: #8b5cf6;"></span>
                <span>Terkirim</span>
              </div>
              <div class="legend-item" title="Tuntas & lencana diraih">
                <span class="legend-dot" style="background: #10b981;"></span>
                <span>Selesai</span>
              </div>
              <div class="legend-item" title="Selesaikan level sebelumnya">
                <span class="legend-dot" style="background: #94a3b8;"></span>
                <span>Terkunci</span>
              </div>
            </div>
          </div>

        </div>
      </section>

      <!-- ==============================================================
           VIEW 1: PETA PETUALANGAN & PANEL DAFTAR LEVEL
           ============================================================== -->
      <section id="gameMapSection" aria-labelledby="mapSectionHeading">
        <h2 id="mapSectionHeading" class="visually-hidden">Peta Sekolah dan Daftar Level</h2>

        <div class="row g-4">
          <!-- Left: Interactive School Map with 10 Markers -->
          <div class="col-xl-8 col-lg-7">
            <div class="d-md-none small text-primary fw-semibold mb-2">
              <i class="bi bi-arrows-expand-horizontal me-1"></i> Geser peta ke kiri atau kanan untuk melihat seluruh <?= $totalLevels ?> pos lokasi sekolah.
            </div>
            <div class="game-map-wrapper">
              <div class="game-map-canvas" id="adventureMapCanvas" style="background-image: url('<?= e(asset_url('assets/images/school-adventure-map.jpg')) ?>');">

                <!-- SVG Trail line connecting markers -->
                <svg class="map-trail-svg" viewBox="0 0 1000 562.5" preserveAspectRatio="none">
                  <path id="adventureTrailPath" class="map-trail-path" d="" />
                </svg>

                <!-- Location Name Tags across campus -->
                <div class="map-location-tag" style="left: 18%; top: 31%;">Ruang Kelas</div>
                <div class="map-location-tag" style="left: 42%; top: 15%;">Perpustakaan</div>
                <div class="map-location-tag" style="left: 30%; top: 48%;">Koridor Mading</div>
                <div class="map-location-tag" style="left: 58%; top: 11%;">Taman Botani</div>
                <div class="map-location-tag" style="left: 78%; top: 28%;">Kantin Sehat</div>
                <div class="map-location-tag" style="left: 72%; top: 83%;">Ruang UKS</div>
                <div class="map-location-tag" style="left: 55%; top: 63%;">Lapangan</div>
                <div class="map-location-tag" style="left: 86%; top: 57%;">Laboratorium</div>
                <div class="map-location-tag" style="left: 38%; top: 79%;">Arsip Sejarah</div>
                <div class="map-location-tag" style="left: 50%; top: 37%;">Misteri Puncak</div>

                <!-- Markers injected dynamically by game.js -->
              </div>
            </div>

            <!-- Map Instruction Banner -->
            <div class="p-3 bg-white rounded-4 border d-flex align-items-center gap-3">
              <div class="p-2 bg-primary-subtle text-primary rounded-circle fs-4">
                <i class="bi bi-info-circle-fill"></i>
              </div>
              <div class="small text-secondary">
                <strong class="text-navy">Cara Bermain:</strong> Ketuk pin biru bernomor di peta atau pilih misi di samping. Selesaikan satu misi untuk membuka misi berikutnya!
              </div>
            </div>
          </div>

          <!-- Right: Level Cards Scrollable List Container -->
          <div class="col-xl-4 col-lg-5">
            <div class="sibaca-card p-3 p-md-4 h-100 d-flex flex-column">
              <div class="d-flex justify-content-between align-items-center mb-3">
                <div class="d-flex align-items-center gap-2">
                  <i class="bi bi-journal-bookmark text-primary fs-5"></i>
                  <h3 class="fs-6 fw-bold text-navy mb-0">Daftar Misi Penyelidikan</h3>
                </div>
                <span class="badge bg-light text-muted border rounded-pill" id="levelListCountBadge"><?= $totalLevels ?> Level</span>
              </div>

              <!-- List rendered dynamically by game.js -->
              <div id="levelCardsListContainer" class="flex-grow-1 overflow-auto" style="max-height: 480px; padding-right: 4px;">
                <!-- Cards injected here -->
              </div>

              <div class="pt-3 border-top mt-3 small text-muted">
                <i class="bi bi-shield-check text-success me-1"></i>
                Setiap level membutuhkan membaca teks petunjuk dan mengamati bukti fisik di sekolah.
              </div>
            </div>
          </div>
        </div>
      </section>

      <!-- ==============================================================
           VIEW 2: MODE INVESTIGASI REAL-LIFE (DINAMIS UNTUK SETIAP LEVEL)
           ============================================================== -->
      <section id="investigationSection" class="d-none" aria-labelledby="invHeading">
        <div class="sibaca-card p-4 p-md-5">
          <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
            <div>
              <span class="badge bg-warning text-dark fw-bold rounded-pill px-3 py-1 mb-2" id="invLevelBadge">
                Mode Investigasi Lapangan: Level 1
              </span>
              <h2 class="h3 fw-bold text-navy mb-1" id="invHeading">Judul Quest</h2>
              <div class="small text-secondary">
                <i class="bi bi-geo-alt-fill text-danger me-1"></i>Lokasi Pengamatan: <strong id="invLocationText">Lokasi</strong> (Area yang Diizinkan Guru)
              </div>
            </div>

            <div class="d-flex gap-2 flex-wrap">
              <button type="button" class="btn btn-light border rounded-pill px-3" id="btnInvTts">
                <i class="bi bi-volume-up-fill text-primary me-1"></i> Bacakan Petunjuk
              </button>
              <button type="button" class="btn btn-outline-secondary rounded-pill px-3" onclick="backToMap()">
                <i class="bi bi-map-fill me-1"></i> Kembali ke Peta
              </button>
            </div>
          </div>

          <!-- Tujuan Misi Banner -->
          <div class="mission-goal-banner mb-3">
            <div class="d-flex align-items-start gap-2">
              <i class="bi bi-bullseye text-primary fs-5 mt-1 flex-shrink-0"></i>
              <div>
                <strong class="d-block small text-navy">Tujuan Misi:</strong>
                <span class="small" id="invMissionObjective">Menemukan ciri benda dari bacaan dan mencocokkannya di sekolah.</span>
              </div>
            </div>
          </div>

          <!-- Safety Warning Banner -->
          <div class="safety-warning-banner mb-4">
            <i class="bi bi-shield-exclamation fs-3 me-2"></i>
            <div class="small">
              <strong class="d-block mb-1">Aturan Keselamatan Detektif:</strong>
              <span id="invSafetyNotice">Berjalanlah pelan dan minta izin guru. Jangan mengambil barang teman tanpa izin atau masuk ke tempat berbahaya.</span>
            </div>
          </div>

          <div class="row g-4">
            <!-- Left: Clues Notebook (Petunjuk Bertahap) -->
            <div class="col-lg-6">
              <div class="detective-notebook h-100">
                <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-2 ps-3">
                  <div class="d-flex align-items-center gap-2">
                    <i class="bi bi-journal-bookmark-fill text-danger fs-5"></i>
                    <h3 class="fs-6 fw-bold text-navy mb-0">Petunjuk Bertahap Detektif</h3>
                  </div>
                  <span class="badge bg-warning-subtle text-warning-emphasis border border-warning rounded-pill small" id="invClueProgressBadge">1/3 Terbuka</span>
                </div>

                <div class="ps-3">
                  <p class="small text-muted mb-2">Baca petunjuk satu per satu. Buka petunjuk berikutnya bila perlu bantuan!</p>
                  <!-- Clues cards dynamically populated -->
                  <div id="invCluesList"></div>
                </div>
              </div>
            </div>

            <!-- Right: Real-Life Action Checklist -->
            <div class="col-lg-6">
              <div class="p-4 bg-light rounded-4 border h-100 d-flex flex-column justify-content-between">
                <div>
                  <div class="d-flex align-items-center gap-2 mb-2">
                    <i class="bi bi-check2-square text-success fs-5"></i>
                    <h3 class="fs-6 fw-bold text-navy mb-0">Langkah Penyelidikan di Sekolah</h3>
                  </div>
                  <p class="small text-secondary mb-3">
                    Ikuti langkah di bawah ini bersama izin guru, lalu centang kotak setelah selesai:
                  </p>

                  <!-- Dynamic Interactive Checklist -->
                  <div class="mb-4" id="invTasksChecklist">
                    <!-- Tasks checkboxes injected dynamically -->
                  </div>
                </div>

                <div class="pt-3 border-top text-center">
                  <p class="small text-muted mb-2">Sudah menemukan petunjuk nyata di sekolah?</p>
                  <button type="button" class="btn btn-sibaca-yellow w-100 py-3 fw-bold fs-6 justify-content-center" onclick="goToReportForm()">
                    <i class="bi bi-pencil-square me-2"></i> Saya Menemukan Petunjuk! Isi Laporan ➔
                  </button>
                </div>
              </div>
            </div>
          </div>
        </div>
      </section>

      <!-- ==============================================================
           VIEW 3: FORM LAPORAN DETEKTIF (DINAMIS UNTUK SETIAP LEVEL)
           ============================================================== -->
      <section id="reportSection" class="d-none" aria-labelledby="reportHeading">
        <div class="sibaca-card p-4 p-md-5">
          <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
            <div>
              <span class="badge bg-primary text-white rounded-pill px-3 py-1 mb-2" id="reportBadgeTitle">Formulir Bukti Detektif: Level 1</span>
              <h2 class="h3 fw-bold text-navy mb-0" id="reportHeading">Laporan Temuan: Benda yang Hilang</h2>
              <span class="small text-muted">Lokasi Bukti: <strong id="reportLocationName">Ruang Kelas</strong></span>
            </div>
            <button type="button" class="btn btn-outline-secondary rounded-pill px-3" onclick="goToInvestigation()">
              <i class="bi bi-arrow-left me-1"></i> Kembali ke Mode Investigasi
            </button>
          </div>

          <form id="formLaporanDetektif" action="<?= e(base_url('actions/quest_submit.php')) ?>" method="post" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="quest_id" id="report_quest_db_id" value="1">
            <input type="hidden" name="level_id" id="report_level_id" value="1">
            <input type="hidden" name="quest_code" id="report_quest_id" value="quest_lvl_1">
            <input type="hidden" name="tahap_quest" id="report_tahap_quest" value="laporan_temuan">

            <div class="row g-4">
              <!-- Left Column: Pertanyaan Bukti & Pilihan Jawaban -->
              <div class="col-lg-7">
                <div class="report-section-card">
                  <h3 class="fs-6 fw-bold text-navy mb-3">
                    <i class="bi bi-search text-primary me-2"></i>Bukti Pengamatan Nyata &amp; Identifikasi
                  </h3>

                  <!-- 1. Input Hasil Pengamatan -->
                  <div class="mb-4">
                    <label for="hasil_pengamatan" class="form-label-sibaca fw-bold">
                      1. Hasil Pengamatan Objek Nyata di Lokasi:
                    </label>
                    <input type="text" class="form-control form-control-sibaca" id="hasil_pengamatan" name="hasil_pengamatan" placeholder="Tuliskan nama objek, teks, atau ciri yang kamu amati langsung..." required>
                    <div class="invalid-feedback small">Silakan tuliskan hasil pengamatanmu secara langsung.</div>
                  </div>

                  <!-- 2. Dynamic Radio Options Identifikasi (jawaban_quest) -->
                  <div class="mb-4">
                    <label class="form-label-sibaca fw-bold mb-2 d-block" id="reportQuestionPrompt">
                      2. Berdasarkan petunjuk teks dan pengamatanmu, benda apakah yang sedang dicari?
                    </label>

                    <div class="d-flex flex-column gap-2" id="radioJawabanQuestGroup">
                      <!-- Injected dynamically by game.js -->
                    </div>
                    <div id="radioErrorFeedback" class="text-danger small mt-1 d-none">
                      Silakan pilih salah satu opsi jawaban di atas!
                    </div>
                  </div>

                  <!-- 3. Jawaban Pemahaman (Informasi Tersurat / Teks) -->
                  <div class="mb-3">
                    <label for="jawaban_pemahaman" class="form-label-sibaca fw-bold" id="reportComprehensionLabel">
                      3. Sebutkan informasi tersurat yang tertulis pada teks petunjuk yang membuktikan pilihanmu:
                    </label>
                    <textarea class="form-control form-control-sibaca" id="jawaban_pemahaman" name="jawaban_pemahaman" rows="2" placeholder="Tuliskan bukti kalimat atau fakta dari petunjuk..." required></textarea>
                    <div class="invalid-feedback small">Silakan tuliskan bukti kalimat atau ciri tersurat dari teks.</div>
                  </div>
                </div>
              </div>

              <!-- Right Column: Kesimpulan Siswa & Catatan -->
              <div class="col-lg-5">
                <div class="report-section-card h-100 d-flex flex-column justify-content-between">
                  <div>
                    <h3 class="fs-6 fw-bold text-navy mb-3">
                      <i class="bi bi-lightbulb-fill text-warning me-2"></i>Penalaran &amp; Kesimpulan Detektif
                    </h3>

                    <!-- 4. Kesimpulan Siswa -->
                    <div class="mb-4">
                      <label for="kesimpulan_siswa" class="form-label-sibaca fw-bold">
                        4. Kesimpulan Siswa: Mengapa bukti nyata ini cocok dengan teks petunjuk?
                      </label>
                      <textarea class="form-control form-control-sibaca" id="kesimpulan_siswa" name="kesimpulan_siswa" rows="3" placeholder="Jelaskan alasan hubungan antara teks bacaan dan temuan nyata..." required></textarea>
                      <div class="invalid-feedback small">Silakan tuliskan kesimpulan penalaranmu.</div>
                    </div>

                    <!-- 5. Catatan Siswa (Opsional) -->
                    <div class="mb-3">
                      <label for="catatan_siswa" class="form-label-sibaca small">
                        5. Catatan Tambahan Siswa (Opsional):
                      </label>
                      <input type="text" class="form-control form-control-sibaca" id="catatan_siswa" name="catatan_siswa" placeholder="Catatan kondisi lokasi, teman penyelidik, atau hal menarik...">
                    </div>
                  </div>

                  <div class="pt-3 border-top">
                    <button type="submit" id="btnSubmitReport" class="btn btn-sibaca-yellow w-100 py-3 fw-bold fs-6 justify-content-center">
                      <i class="bi bi-send-check-fill me-2"></i> Kirim Laporan Detektif ➔
                    </button>
                    <div class="small text-muted text-center mt-2" style="font-size: 0.78rem;">
                      <i class="bi bi-journal-check me-1 text-primary"></i> Laporanmu akan diverifikasi dan disimpan otomatis ke akun SIBACA.
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </form>
        </div>
      </section>

      <!-- ==============================================================
           VIEW 4: HASIL MISI & FEEDBACK ANALITIS
           ============================================================== -->
      <section id="resultSection" class="d-none" aria-labelledby="resultHeading">
        <div class="sibaca-card p-4 p-md-5 text-center mx-auto" style="max-width: 740px;">

          <!-- Result Icon Disc -->
          <div id="resultIconDisc" class="badge-icon-disc mx-auto mb-3" style="width: 80px; height: 80px; font-size: 2.5rem; background: #10b981;">
            <i class="bi bi-award-fill"></i>
          </div>

          <h2 id="resultHeading" class="h3 fw-bold text-navy mb-2">MISI LEVEL BERHASIL DIPECAHKAN!</h2>
          <p id="resultSubtitle" class="text-secondary small mb-4">
            Luar biasa! Kamu berhasil menghubungkan ciri teks dengan objek nyata di lingkungan sekolah.
          </p>

          <!-- Result Explanation -->
          <div id="resultExplanation" class="mb-3"></div>

          <!-- Reward Box (XP & Badge) -->
          <div id="resultRewardBox" class="mb-3"></div>

          <!-- Constructive Hint Box (Shown if Incorrect) -->
          <div id="resultHintBox" class="d-none mb-3"></div>

          <!-- Action Buttons -->
          <div id="resultActionButtons" class="d-flex justify-content-center gap-3 pt-3 border-top flex-wrap"></div>

          <!-- Friendly Note -->
          <div class="small text-muted mt-3" style="font-size: 0.8rem;">
            <i class="bi bi-shield-check text-success me-1"></i> Progres, XP, dan lencana detektifmu tersimpan otomatis di server SIBACA.
          </div>
        </div>
      </section>

      <!-- ==============================================================
           VIEW 5: GALERI LENCANA DETEKTIF SIBACA
           ============================================================== -->
      <section id="badgeGallerySection" class="d-none" aria-labelledby="badgesHeading">
        <div class="sibaca-card p-4 p-md-5 mb-4">
          <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
            <div>
              <span class="badge bg-warning text-dark fw-bold rounded-pill px-3 py-1 mb-1">
                Koleksi Prestasi Literasi
              </span>
              <h2 class="h3 fw-bold text-navy mb-1" id="badgesHeading">Galeri Lencana Detektif SIBACA</h2>
              <p class="small text-secondary mb-0">
                Setiap level yang kamu selesaikan memberikan lencana keahlian membaca dan poin XP!
              </p>
            </div>
            <button type="button" class="btn btn-outline-secondary rounded-pill px-3" onclick="switchGameTab('map')">
              <i class="bi bi-map me-1"></i> Kembali ke Peta
            </button>
          </div>

          <!-- Badges Grid -->
          <div class="row g-3" id="badgesGridContainer"></div>
        </div>
      </section>

      <!-- ==============================================================
           VIEW 6: JURNAL BUKTI PENYELIDIKAN SISWA
           ============================================================== -->
      <section id="evidenceJournalSection" class="d-none" aria-labelledby="evidenceHeading">
        <div class="sibaca-card p-4 p-md-5 mb-4">
          <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
            <div>
              <span class="badge bg-primary text-white rounded-pill px-3 py-1 mb-1">
                Portofolio Penyelidikan
              </span>
              <h2 class="h3 fw-bold text-navy mb-1" id="evidenceHeading">Jurnal Bukti Penyelidikan Sekolah</h2>
              <p class="small text-secondary mb-0">
                Daftar rekaman bukti nyata, catatan pengamatan, dan kesimpulan literasi yang telah kamu kirimkan.
              </p>
            </div>
            <button type="button" class="btn btn-outline-secondary rounded-pill px-3" onclick="switchGameTab('map')">
              <i class="bi bi-map me-1"></i> Kembali ke Peta
            </button>
          </div>

          <!-- Evidence List Container -->
          <div id="evidenceLogContainer"></div>

          <!-- Empty State -->
          <div id="evidenceEmptyState" class="text-center py-5">
            <div class="p-3 bg-light rounded-circle d-inline-flex mb-3">
              <i class="bi bi-folder2-open fs-1 text-muted"></i>
            </div>
            <h3 class="h5 fw-bold text-navy mb-1">Belum Ada Bukti yang Dikumpulkan</h3>
            <p class="small text-secondary mb-3" style="max-width: 480px; margin: 0 auto;">
              Mulailah dari Level 1, lakukan investigasi di sekolah, dan kirim laporan untuk mengisi lembar jurnal buktimu!
            </p>
            <button type="button" class="btn btn-sibaca-yellow px-4 py-2" onclick="switchGameTab('map')">
              <i class="bi bi-play-circle-fill me-1"></i> Mulai Penyelidikan di Peta
            </button>
          </div>
        </div>
      </section>

      <?php if ($isTeacherOrAdmin): ?>
        <!-- ==============================================================
             VIEW 7: PANEL GURU (KHUSUS AKUN GURU & ADMIN)
             ============================================================== -->
        <section id="teacherPanelSection" class="d-none" aria-labelledby="teacherHeading">
          <div class="teacher-panel-card mb-4">

            <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
              <div>
                <div class="d-flex align-items-center gap-2 mb-1">
                  <span class="badge bg-dark text-white rounded-pill px-3 py-1 fw-bold">Mode Guru &amp; Admin</span>
                  <span class="teacher-badge-tag"><i class="bi bi-gear-fill me-1"></i>Konfigurasi Quest &amp; Kurikulum</span>
                </div>
                <h2 class="h3 fw-bold text-navy mb-1" id="teacherHeading">Panel Pengaturan Quest Detektif Sekolah</h2>
                <p class="small text-secondary mb-0">
                  Guru dapat mengatur lokasi nyata di sekolah, petunjuk deskriptif, pertanyaan pemahaman teks, opsi pilihan, dan kunci acuan langsung ke database MySQL.
                </p>
              </div>

              <div class="d-flex gap-2">
                <button type="button" class="btn btn-outline-secondary rounded-pill px-3" onclick="switchGameTab('map')">
                  <i class="bi bi-eye me-1"></i> Lihat Peta Misi
                </button>
                <button type="button" class="btn btn-outline-danger rounded-pill px-3" onclick="reloadTeacherFormFromServer()">
                  <i class="bi bi-arrow-counterclockwise me-1"></i> Muat Ulang DB
                </button>
              </div>
            </div>

            <div class="p-3 bg-primary-subtle border border-primary-subtle rounded-4 mb-4 d-flex align-items-center gap-3">
              <i class="bi bi-database-check text-primary fs-3 flex-shrink-0"></i>
              <div class="small text-secondary">
                <strong class="text-navy d-block mb-1">Terhubung ke Basis Data MySQL SIBACA:</strong>
                Perubahan yang disimpan di panel ini akan langsung memperbarui misi, clue, tugas, opsi jawaban, hint, dan audit log untuk seluruh siswa. Panel ini hanya muncul untuk akun Guru dan Administrator.
              </div>
            </div>

            <!-- Form Pengaturan Guru -->
            <form id="formKelolaMisiGuru" action="<?= e(base_url('actions/quest_manage.php')) ?>" method="post" novalidate>
              <?= csrf_field() ?>

              <div class="p-3 bg-light rounded-4 border mb-4">
                <div class="row g-3 align-items-center">
                  <div class="col-md-4">
                    <label for="teacherLevelSelect" class="form-label-sibaca fw-bold mb-0">
                      <i class="bi bi-list-ol me-1 text-primary"></i>Pilih Level Quest untuk Diedit:
                    </label>
                  </div>
                  <div class="col-md-8">
                    <select class="form-select form-control-sibaca" id="teacherLevelSelect">
                      <?php foreach ($questsList as $qOpt): ?>
                        <option value="<?= (int) $qOpt['id'] ?>">
                          Level <?= (int) $qOpt['levelNumber'] ?>: <?= e($qOpt['title']) ?> (<?= e($qOpt['location']) ?>)
                        </option>
                      <?php endforeach; ?>
                    </select>
                  </div>
                </div>
              </div>

              <input type="hidden" name="quest_id" id="teacher_quest_id" value="<?= !empty($questsList) ? (int) $questsList[0]['id'] : 0 ?>">

              <div class="row g-4">
                <!-- Kolom Kiri: Metadata Quest & Lokasi -->
                <div class="col-lg-6">
                  <div class="p-4 bg-white rounded-4 border mb-3">
                    <h3 class="fs-6 fw-bold text-navy mb-3">
                      <i class="bi bi-geo-alt-fill text-danger me-2"></i>Informasi &amp; Lokasi Lapangan
                    </h3>

                    <div class="mb-3">
                      <label for="teacher_judul_quest" class="form-label-sibaca fw-bold">Judul Quest:</label>
                      <input type="text" class="form-control form-control-sibaca" id="teacher_judul_quest" name="judul_quest" required>
                    </div>

                    <div class="row g-2 mb-3">
                      <div class="col-md-7">
                        <label for="teacher_lokasi_quest" class="form-label-sibaca fw-bold">Lokasi Nyata di Sekolah:</label>
                        <input type="text" class="form-control form-control-sibaca" id="teacher_lokasi_quest" name="lokasi_quest" required>
                      </div>
                      <div class="col-md-5">
                        <label for="teacher_tingkat_kesulitan" class="form-label-sibaca fw-bold">Tingkat Kesulitan:</label>
                        <select class="form-select form-control-sibaca" id="teacher_tingkat_kesulitan" name="tingkat_kesulitan">
                          <option value="Mudah">Mudah</option>
                          <option value="Sedang">Sedang</option>
                          <option value="Menantang">Menantang</option>
                          <option value="Tinggi">Tinggi</option>
                          <option value="Master">Master</option>
                        </select>
                      </div>
                    </div>

                    <div class="row g-2 mb-3">
                      <div class="col-md-6">
                        <label for="teacher_estimasi_menit" class="form-label-sibaca fw-bold">Estimasi Waktu (Menit):</label>
                        <input type="number" class="form-control form-control-sibaca" id="teacher_estimasi_menit" name="estimasi_menit" min="5" max="120" required>
                      </div>
                      <div class="col-md-6">
                        <label for="teacher_reward_xp" class="form-label-sibaca fw-bold">Hadiah Poin (XP):</label>
                        <input type="number" class="form-control form-control-sibaca" id="teacher_reward_xp" name="reward_xp" min="50" max="1000" required>
                      </div>
                    </div>

                    <div class="mb-3">
                      <label for="teacher_tujuan_pembelajaran" class="form-label-sibaca fw-bold">Tujuan Pembelajaran Membaca:</label>
                      <textarea class="form-control form-control-sibaca" id="teacher_tujuan_pembelajaran" name="tujuan_pembelajaran" rows="2" required></textarea>
                    </div>

                    <div class="mb-3">
                      <label for="teacher_peralatan_dibutuhkan" class="form-label-sibaca fw-bold">Peralatan yang Dibutuhkan Siswa:</label>
                      <input type="text" class="form-control form-control-sibaca" id="teacher_peralatan_dibutuhkan" name="peralatan_dibutuhkan" placeholder="Buku catatan detektif, pensil...">
                    </div>

                    <div class="mb-3">
                      <label for="teacher_catatan_keselamatan" class="form-label-sibaca fw-bold">Instruksi Keselamatan Siswa:</label>
                      <textarea class="form-control form-control-sibaca" id="teacher_catatan_keselamatan" name="catatan_keselamatan" rows="2" required></textarea>
                    </div>
                  </div>

                  <!-- Petunjuk & Checklist Lapangan -->
                  <div class="p-4 bg-white rounded-4 border">
                    <h3 class="fs-6 fw-bold text-navy mb-3">
                      <i class="bi bi-card-checklist text-success me-2"></i>Petunjuk Teks &amp; Checklist Tugas Lapangan
                    </h3>

                    <div class="mb-3">
                      <label for="teacher_teks_petunjuk" class="form-label-sibaca fw-bold">Teks Petunjuk Deskriptif untuk Siswa:</label>
                      <textarea class="form-control form-control-sibaca" id="teacher_teks_petunjuk" name="teks_petunjuk" rows="3" placeholder="Tuliskan petunjuk ciri-ciri fisik atau teks yang harus dicari siswa di sekolah..." required></textarea>
                    </div>

                    <div class="mb-0">
                      <label for="teacher_daftar_tugas" class="form-label-sibaca fw-bold">Daftar Checklist Tugas (1 baris per langkah):</label>
                      <textarea class="form-control form-control-sibaca" id="teacher_daftar_tugas" name="daftar_tugas" rows="4" placeholder="Minta izin guru...&#10;Amati ciri benda...&#10;Kembali ke layar..." required></textarea>
                    </div>
                  </div>
                </div>

                <!-- Kolom Kanan: Soal Pemahaman, Kunci Jawaban, & Publikasi -->
                <div class="col-lg-6">
                  <div class="p-4 bg-white rounded-4 border mb-3">
                    <h3 class="fs-6 fw-bold text-navy mb-3">
                      <i class="bi bi-patch-question-fill text-primary me-2"></i>Soal Pemahaman Teks Informasi
                    </h3>

                    <div class="mb-3">
                      <label for="teacher_pertanyaan_quest" class="form-label-sibaca fw-bold">Pertanyaan Identifikasi Quest:</label>
                      <textarea class="form-control form-control-sibaca" id="teacher_pertanyaan_quest" name="pertanyaan_quest" rows="2" required></textarea>
                    </div>

                    <!-- 4 Opsi Jawaban -->
                    <div class="mb-3">
                      <div class="form-label-sibaca fw-bold mb-2">Opsi Pilihan Jawaban (A, B, C, D):</div>
                      <div class="input-group mb-2">
                        <span class="input-group-text fw-bold">A</span>
                        <input type="text" class="form-control" id="teacher_opsi_a" name="opsi_a" aria-label="Opsi A" required>
                      </div>
                      <div class="input-group mb-2">
                        <span class="input-group-text fw-bold">B</span>
                        <input type="text" class="form-control" id="teacher_opsi_b" name="opsi_b" aria-label="Opsi B" required>
                      </div>
                      <div class="input-group mb-2">
                        <span class="input-group-text fw-bold">C</span>
                        <input type="text" class="form-control" id="teacher_opsi_c" name="opsi_c" aria-label="Opsi C" required>
                      </div>
                      <div class="input-group mb-2">
                        <span class="input-group-text fw-bold">D</span>
                        <input type="text" class="form-control" id="teacher_opsi_d" name="opsi_d" aria-label="Opsi D" required>
                      </div>
                    </div>

                    <!-- Kunci Jawaban Acuan -->
                    <div class="mb-3">
                      <label for="teacher_kunci_jawaban_acuan" class="form-label-sibaca fw-bold text-success">
                        <i class="bi bi-key-fill me-1"></i>Kunci Jawaban Acuan Guru:
                      </label>
                      <select class="form-select form-control-sibaca border-success" id="teacher_kunci_jawaban_acuan" name="kunci_jawaban_acuan">
                        <option value="A">Opsi A</option>
                        <option value="B">Opsi B</option>
                        <option value="C">Opsi C</option>
                        <option value="D">Opsi D</option>
                      </select>
                    </div>

                    <div class="mb-0">
                      <label for="teacher_pertanyaan_pemahaman_esai" class="form-label-sibaca fw-bold">Instruksi Bukti Pemahaman Tersurat:</label>
                      <textarea class="form-control form-control-sibaca" id="teacher_pertanyaan_pemahaman_esai" name="pertanyaan_pemahaman_esai" rows="2" required></textarea>
                    </div>
                  </div>

                  <!-- Hints & Status Publikasi -->
                  <div class="p-4 bg-white rounded-4 border">
                    <h3 class="fs-6 fw-bold text-navy mb-3">
                      <i class="bi bi-lightbulb-fill text-warning me-2"></i>Petunjuk Bertahap (Hints) &amp; Status
                    </h3>

                    <div class="mb-2">
                      <label for="teacher_hint_1" class="form-label-sibaca small fw-bold">Hint Percobaan 1 (Bila Salah):</label>
                      <input type="text" class="form-control form-control-sibaca" id="teacher_hint_1" name="hint_1">
                    </div>

                    <div class="mb-3">
                      <label for="teacher_hint_2" class="form-label-sibaca small fw-bold">Hint Percobaan 2 (Bila Salah Lagi):</label>
                      <input type="text" class="form-control form-control-sibaca" id="teacher_hint_2" name="hint_2">
                    </div>

                    <div class="row g-2 mb-3">
                      <div class="col-md-6">
                        <label for="teacher_nama_lencana" class="form-label-sibaca fw-bold">Nama Lencana:</label>
                        <input type="text" class="form-control form-control-sibaca" id="teacher_nama_lencana" name="nama_lencana" required>
                      </div>
                      <div class="col-md-6">
                        <label for="teacher_status_publikasi" class="form-label-sibaca fw-bold">Status Publikasi:</label>
                        <select class="form-select form-control-sibaca" id="teacher_status_publikasi" name="status_publikasi">
                          <option value="dipublikasikan">Dipublikasikan (Aktif)</option>
                          <option value="draf">Draf (Hanya Guru)</option>
                        </select>
                      </div>
                    </div>

                    <div class="d-flex gap-2 pt-3 border-top flex-wrap">
                      <button type="submit" id="btnSaveTeacherQuest" class="btn btn-sibaca-yellow flex-grow-1 py-2 fw-bold">
                        <i class="bi bi-save me-1"></i> Simpan Konfigurasi Misi
                      </button>
                      <button type="button" class="btn btn-outline-primary px-3" onclick="previewQuestFromTeacher()">
                        <i class="bi bi-play-circle me-1"></i> Pratinjau
                      </button>
                    </div>
                  </div>
                </div>
              </div>
            </form>
          </div>
        </section>
      <?php endif; ?>

    </div>
  </main>

  <!-- ==============================================================
       MODAL DETAIL LEVEL
       ============================================================== -->
  <div class="modal fade" id="levelDetailModal" tabindex="-1" aria-labelledby="modalLevelTitle" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
      <div class="modal-content rounded-4 border-0 shadow-lg">

        <!-- Modal Header -->
        <div class="quest-modal-header d-flex justify-content-between align-items-center">
          <div>
            <span class="badge bg-primary text-white rounded-pill px-3 py-1 small fw-bold" id="modalLevelBadge">
              Level 1
            </span>
            <h3 class="h4 fw-bold text-navy mb-0 mt-1" id="modalLevelTitle">Benda yang Hilang</h3>
          </div>
          <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal" aria-label="Tutup"></button>
        </div>

        <!-- Modal Body -->
        <div class="quest-modal-body">

          <!-- Location, Status & TTS -->
          <div class="p-3 bg-light rounded-4 border mb-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div id="modalLevelLocation" class="fw-bold text-navy">
              <i class="bi bi-geo-alt-fill text-danger me-1"></i>Ruang Kelas
            </div>
            <div class="d-flex align-items-center gap-2 flex-wrap">
              <button type="button" class="btn btn-sm btn-light border rounded-pill px-3" id="btnModalQuestTts">
                <i class="bi bi-volume-up-fill text-primary me-1"></i> Dengarkan Misi
              </button>
              <div id="modalLevelStatusBadge">
                <span class="badge bg-primary-subtle text-primary border border-primary px-3 py-1 rounded-pill">Status: Tersedia</span>
              </div>
            </div>
          </div>

          <!-- Tujuan Misi -->
          <div class="mission-goal-banner mb-3">
            <strong class="text-navy small d-block mb-1">
              <i class="bi bi-bullseye text-primary me-1"></i>Tujuan Misi:
            </strong>
            <p class="small text-navy mb-0 fw-semibold" id="modalLevelObjective"></p>
          </div>

          <!-- Short Description -->
          <div class="mb-3">
            <h4 class="fs-6 fw-bold text-navy mb-1">
              <i class="bi bi-card-text text-primary me-2"></i>Cerita Misi:
            </h4>
            <p class="small text-secondary mb-0" id="modalLevelDescription" style="line-height: 1.65;"></p>
          </div>

          <!-- 3 Langkah Singkat Bermain -->
          <div class="p-3 bg-light rounded-4 border mb-3">
            <strong class="small text-navy d-block mb-2"><i class="bi bi-signpost-2-fill text-success me-1"></i>3 Langkah Misi:</strong>
            <div class="row g-2 small text-secondary">
              <div class="col-md-4"><span class="badge bg-primary rounded-pill me-1">1</span> Baca petunjuk</div>
              <div class="col-md-4"><span class="badge bg-warning text-dark rounded-pill me-1">2</span> Amati dengan izin guru</div>
              <div class="col-md-4"><span class="badge bg-success rounded-pill me-1">3</span> Isi laporan detektif</div>
            </div>
          </div>

          <!-- Clue Highlight Preview -->
          <div id="modalCluePreviewBox" class="p-3 bg-warning-subtle border border-warning rounded-4 mb-3 d-none">
            <strong class="small text-warning-emphasis d-block mb-1">
              <i class="bi bi-search me-1"></i>Petunjuk Pertama:
            </strong>
            <p class="small text-navy mb-0 fst-italic fw-bold" id="modalCluePreviewText"></p>
          </div>

          <!-- Specs & Equipment Info -->
          <div class="small text-muted py-2 px-3 bg-white rounded-3 border mb-3 d-flex justify-content-between flex-wrap gap-2">
            <span id="modalLevelSpecs">Estimasi: 10 Menit | Tingkat: Mudah | Hadiah: +100 XP</span>
            <span><i class="bi bi-tools me-1 text-primary"></i>Bawa: <strong id="modalLevelEquipment">Buku catatan</strong></span>
          </div>

          <!-- Safety Reminder -->
          <div class="safety-warning-banner mb-0 py-2 px-3" id="modalLevelSafety">
            <i class="bi bi-shield-check text-danger fs-5"></i>
            <span class="small"><strong>Aturan Keselamatan:</strong> Selalu minta izin guru, hanya mengamati tanpa mengambil barang orang lain, dan jauhi tempat berbahaya.</span>
          </div>

        </div>

        <!-- Modal Actions Footer -->
        <div class="modal-footer border-top-0 pt-0 pb-4 px-4 d-flex justify-content-between" id="modalActionButtons"></div>

      </div>
    </div>
  </div>

  <!-- Modal Konfirmasi Game -->
  <div class="modal fade" id="gameConfirmModal" tabindex="-1" aria-labelledby="gameConfirmTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
      <div class="modal-content rounded-4 border-0 shadow-lg">
        <div class="modal-header border-bottom-0 pb-0">
          <h3 class="h5 fw-bold text-navy mb-0" id="gameConfirmTitle">Konfirmasi</h3>
          <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal" aria-label="Tutup"></button>
        </div>
        <div class="modal-body py-3 text-secondary small" id="gameConfirmBody">
          Apakah kamu yakin ingin melanjutkan tindakan ini?
        </div>
        <div class="modal-footer border-top-0 pt-0">
          <button type="button" class="btn btn-outline-secondary rounded-pill px-4" data-bs-dismiss="modal">Batal</button>
          <button type="button" class="btn btn-danger rounded-pill px-4 fw-bold" id="btnGameConfirmProceed">Ya, Lanjutkan</button>
        </div>
      </div>
    </div>
  </div>

  <?php require __DIR__ . '/includes/footer.php'; ?>

  <script>
    window.SIBACA_GAME_BOOTSTRAP = <?= $bootstrapJson ?>;
    window.SIBACA_GAME_CONFIG = <?= $configJson ?>;
  </script>
  <!-- Bootstrap 5 Bundle JS -->
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <!-- SIBACA Core JS -->
  <script src="<?= e(asset_url('assets/js/main.js')) ?>"></script>
  <!-- Quest Engine JS (Server-Synced) -->
  <script src="<?= e(asset_url('assets/js/game.js')) ?>"></script>
</body>
</html>
