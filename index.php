<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$activeNav = 'index';
$flash = get_flash();
$user = current_user();
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>SIBACA - Sistem Informasi Baca dan Pemahaman</title>
  <meta name="description" content="Platform pembelajaran literasi membaca dan pemahaman teks informasi interaktif untuk siswa dengan metode SQ3R.">
  <meta property="og:title" content="SIBACA - Sistem Informasi Baca dan Pemahaman">
  <meta property="og:description" content="Baca, Pahami, Temukan! Jelajahi dunia pengetahuan melalui teks informasi dengan metode membaca SQ3R interaktif.">
  <meta property="og:type" content="website">

  <!-- Bootstrap 5 CSS -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <!-- Bootstrap Icons -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <!-- Custom SIBACA CSS -->
  <link rel="stylesheet" href="<?= e(asset_url('assets/css/style.css')) ?>">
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
        <div class="alert <?= e($alertClass) ?> border-0 rounded-4 shadow-sm mb-4" role="alert">
          <strong><?= e($flash['title']) ?>:</strong> <?= e($flash['message']) ?>
        </div>
      <?php endif; ?>

      <!-- Hero Banner -->
      <section class="hero-banner-container" aria-labelledby="heroHeading">
        <div class="row align-items-center g-4">
          <div class="col-lg-7">
            <h1 id="heroHeading" class="hero-title">
              Selamat Datang di
              <span class="hero-brand-highlight">SIBACA</span>
            </h1>
            <p class="hero-subtitle">Baca, Pahami, Temukan!</p>
            <p class="hero-desc">
              Yuk, jelajahi dunia pengetahuan melalui teks informasi dan tingkatkan kemampuan membaca pemahamanmu!
            </p>
            <div class="d-flex flex-wrap gap-3 align-items-center">
              <a href="<?= e(base_url('materi.php')) ?>" class="btn-sibaca-yellow text-decoration-none" id="btnHeroMulai">
                <span>Mulai Belajar</span>
                <i class="bi bi-arrow-right-short fs-4"></i>
              </a>
              <a href="<?= e(base_url('sq3r.php')) ?>" class="btn-sibaca-outline text-decoration-none">
                <i class="bi bi-lightbulb me-1"></i>
                <span>Metode SQ3R</span>
              </a>
              <?php if ($user !== null): ?>
                <a href="<?= e(role_home_url((string) $user['role'])) ?>" class="btn-sibaca-outline text-decoration-none">
                  <i class="bi bi-grid-1x2-fill me-1"></i>
                  <span>Ke Dashboard</span>
                </a>
              <?php endif; ?>
            </div>
          </div>

          <div class="col-lg-5">
            <div class="hero-illustration-wrapper">
              <div class="speech-bubble">
                <i class="bi bi-chat-quote-fill me-1 text-warning"></i>
                Membaca adalah jendela dunia!
              </div>
              <img src="<?= e(asset_url('assets/images/hero-reading.jpg')) ?>" alt="Ilustrasi siswa ceria sedang membaca buku di bukit hijau" class="hero-illustration-img">
            </div>
          </div>
        </div>
      </section>

      <!-- 6 Feature Cards Grid -->
      <section aria-labelledby="fiturHeading" class="mb-5">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
          <h2 id="fiturHeading" class="fs-4 fw-bold text-navy mb-0">Menu Pembelajaran</h2>
          <span class="badge bg-white text-secondary border px-3 py-2 rounded-pill fw-semibold">
            <i class="bi bi-mortarboard-fill text-primary me-1"></i> Literasi Teks Informasi
          </span>
        </div>

        <div class="row g-3 row-cols-1 row-cols-sm-2 row-cols-md-3 row-cols-lg-6">
          <!-- 1. Materi -->
          <div class="col">
            <a href="<?= e(base_url('materi.php')) ?>" class="feature-card card-theme-blue">
              <div>
                <div class="feature-icon-badge">
                  <i class="bi bi-book-half"></i>
                </div>
                <h3 class="feature-card-title">Materi</h3>
                <p class="feature-card-desc">Kenali teks informasi dengan mudah.</p>
              </div>
              <div class="feature-card-arrow">
                <i class="bi bi-arrow-right"></i>
              </div>
            </a>
          </div>

          <!-- 2. SQ3R -->
          <div class="col">
            <a href="<?= e(base_url('sq3r.php')) ?>" class="feature-card card-theme-green">
              <div>
                <div class="feature-icon-badge">
                  <i class="bi bi-lightbulb"></i>
                </div>
                <h3 class="feature-card-title">SQ3R</h3>
                <p class="feature-card-desc">Ikuti langkah-langkah membaca yang sistematis.</p>
              </div>
              <div class="feature-card-arrow">
                <i class="bi bi-arrow-right"></i>
              </div>
            </a>
          </div>

          <!-- 3. E-LKPD -->
          <div class="col">
            <a href="<?= e(base_url('e-lkpd.php')) ?>" class="feature-card card-theme-pink">
              <div>
                <div class="feature-icon-badge">
                  <i class="bi bi-journal-check"></i>
                </div>
                <h3 class="feature-card-title">E-LKPD</h3>
                <p class="feature-card-desc">Kerjakan tugas interaktif bersama kelompok.</p>
              </div>
              <div class="feature-card-arrow">
                <i class="bi bi-arrow-right"></i>
              </div>
            </a>
          </div>

          <!-- 4. Latihan -->
          <div class="col">
            <a href="<?= e(base_url('latihan.php')) ?>" class="feature-card card-theme-mint">
              <div>
                <div class="feature-icon-badge">
                  <i class="bi bi-check2-square"></i>
                </div>
                <h3 class="feature-card-title">Latihan</h3>
                <p class="feature-card-desc">Uji pemahamanmu dengan soal menarik.</p>
              </div>
              <div class="feature-card-arrow">
                <i class="bi bi-arrow-right"></i>
              </div>
            </a>
          </div>

          <!-- 5. Game -->
          <div class="col">
            <a href="<?= e(base_url('game.php')) ?>" class="feature-card card-theme-purple">
              <div>
                <div class="feature-icon-badge">
                  <i class="bi bi-controller"></i>
                </div>
                <h3 class="feature-card-title">Game</h3>
                <p class="feature-card-desc">Belajar sambil bermain lebih seru!</p>
              </div>
              <div class="feature-card-arrow">
                <i class="bi bi-arrow-right"></i>
              </div>
            </a>
          </div>

          <!-- 6. Evaluasi -->
          <div class="col">
            <a href="<?= e(base_url('evaluasi.php')) ?>" class="feature-card card-theme-orange">
              <div>
                <div class="feature-icon-badge">
                  <i class="bi bi-star"></i>
                </div>
                <h3 class="feature-card-title">Evaluasi</h3>
                <p class="feature-card-desc">Tunjukkan kemampuan terbaikmu!</p>
              </div>
              <div class="feature-card-arrow">
                <i class="bi bi-arrow-right"></i>
              </div>
            </a>
          </div>
        </div>
      </section>

      <!-- Quick Info / Motivation Strip -->
      <section class="sibaca-card py-3 px-4 d-flex align-items-center justify-content-between flex-wrap gap-3">
        <div class="d-flex align-items-center gap-3">
          <div class="rounded-circle p-2 bg-warning-subtle text-warning fs-3">
            <i class="bi bi-stars"></i>
          </div>
          <div>
            <h2 class="fs-6 fw-bold text-navy mb-0">Tahukah Kamu?</h2>
            <p class="small text-muted mb-0">Membaca 15 menit setiap hari membantu daya ingat dan kosakata meningkat hingga 50%!</p>
          </div>
        </div>
        <div>
          <a href="<?= e(base_url('aktivitas-sq3r.php')) ?>" class="btn btn-sm btn-sibaca-primary">
            <i class="bi bi-play-circle-fill me-1"></i> Langsung ke Aktivitas SQ3R
          </a>
        </div>
      </section>

    </div>
  </main>

  <?php require __DIR__ . '/includes/footer.php'; ?>

  <!-- Bootstrap 5 Bundle JS -->
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <!-- SIBACA Core JS -->
  <script src="<?= e(asset_url('assets/js/main.js')) ?>"></script>
</body>
</html>
