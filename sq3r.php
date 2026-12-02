<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$activeNav = 'sq3r';
$flash = get_flash();
$user = current_user();

$sq3rStatusSummary = null;
if ($user !== null) {
    try {
        $pdo = sibaca_db();
        $stmtSq = $pdo->prepare(
            "SELECT
               SUM(IF(status = 'selesai', 1, 0)) AS completed_count,
               SUM(IF(status = 'draft', 1, 0)) AS draft_count
             FROM sq3r_submissions
             WHERE user_id = :uid"
        );
        $stmtSq->execute([':uid' => (int) $user['id']]);
        $row = $stmtSq->fetch();
        if ($row !== false) {
            $sq3rStatusSummary = [
                'completed' => (int) ($row['completed_count'] ?? 0),
                'draft'     => (int) ($row['draft_count'] ?? 0),
            ];
        }
    } catch (Throwable $e) {
        error_log('[SIBACA SQ3R Guide] ' . $e->getMessage());
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Pembelajaran SQ3R - SIBACA</title>
  <meta name="description" content="Ikuti 5 langkah mudah metode SQ3R (Survey, Question, Read, Recite, Review) untuk memahami teks informasi dengan lebih baik.">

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

      <!-- Breadcrumbs -->
      <nav aria-label="breadcrumb">
        <ol class="breadcrumb breadcrumb-sibaca">
          <li class="breadcrumb-item"><a href="<?= e(base_url('index.php')) ?>">Beranda</a></li>
          <li class="breadcrumb-item active" aria-current="page">SQ3R</li>
        </ol>
      </nav>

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

      <!-- SQ3R Header Card -->
      <div class="sibaca-header-card position-relative overflow-hidden mb-4">
        <div class="d-flex align-items-start align-items-sm-center flex-column flex-sm-row gap-3 gap-sm-4">
          <div class="sibaca-header-card-icon" style="background: #e0f2fe; color: #0284c7;">
            <i class="bi bi-journal-text"></i>
          </div>
          <div>
            <h1 class="h2 fw-bold text-navy mb-1">Pembelajaran SQ3R</h1>
            <p class="text-secondary mb-0" style="max-width: 580px;">
              Ikuti 5 langkah mudah untuk memahami teks informasi dengan lebih baik!
            </p>
          </div>
        </div>

        <div class="bg-warning-subtle p-2 px-3 rounded-4 border border-warning-subtle small fw-bold text-warning-emphasis">
          <i class="bi bi-stars text-warning me-1"></i>
          Satu langkah demi langkah, menuju pemahaman yang lebih dalam!
        </div>
      </div>

      <!-- 5 Steps Pipeline Cards -->
      <div class="sq3r-pipeline">
        <!-- 1. Survey -->
        <div class="sq3r-step-item">
          <div class="sq3r-step-circle bg-info-subtle text-info">
            <i class="bi bi-search"></i>
          </div>
          <h2 class="sq3r-step-title text-navy">1. Survey</h2>
          <p class="sq3r-step-desc">Kenali teks sebelum membaca.</p>
        </div>

        <div class="sq3r-arrow-divider">
          <i class="bi bi-arrow-right"></i>
        </div>

        <!-- 2. Question -->
        <div class="sq3r-step-item">
          <div class="sq3r-step-circle bg-success-subtle text-success">
            <i class="bi bi-question-lg"></i>
          </div>
          <h2 class="sq3r-step-title text-navy">2. Question</h2>
          <p class="sq3r-step-desc">Buat pertanyaan tentang teks.</p>
        </div>

        <div class="sq3r-arrow-divider">
          <i class="bi bi-arrow-right"></i>
        </div>

        <!-- 3. Read -->
        <div class="sq3r-step-item">
          <div class="sq3r-step-circle bg-warning-subtle text-warning">
            <i class="bi bi-book-half"></i>
          </div>
          <h2 class="sq3r-step-title text-navy">3. Read</h2>
          <p class="sq3r-step-desc">Baca teks dengan teliti.</p>
        </div>

        <div class="sq3r-arrow-divider">
          <i class="bi bi-arrow-right"></i>
        </div>

        <!-- 4. Recite -->
        <div class="sq3r-step-item">
          <div class="sq3r-step-circle bg-primary-subtle text-primary" style="background-color: #ede9fe !important; color: #8b5cf6 !important;">
            <i class="bi bi-chat-left-dots-fill"></i>
          </div>
          <h2 class="sq3r-step-title text-navy">4. Recite</h2>
          <p class="sq3r-step-desc">Ceritakan kembali isi teks.</p>
        </div>

        <div class="sq3r-arrow-divider">
          <i class="bi bi-arrow-right"></i>
        </div>

        <!-- 5. Review -->
        <div class="sq3r-step-item">
          <div class="sq3r-step-circle bg-danger-subtle text-danger" style="background-color: #ffe4e6 !important; color: #f43f5e !important;">
            <i class="bi bi-arrow-repeat"></i>
          </div>
          <h2 class="sq3r-step-title text-navy">5. Review</h2>
          <p class="sq3r-step-desc">Periksa kembali dan simpulkan.</p>
        </div>
      </div>

      <!-- Action Area: Big CTA Button & Mascot Greeting -->
      <div class="text-center my-5 position-relative">
        <a href="<?= e(base_url('aktivitas-sq3r.php')) ?>" class="btn-sibaca-yellow fs-5 px-5 py-3 shadow-lg text-decoration-none">
          <span>
            <?php if ($sq3rStatusSummary !== null && $sq3rStatusSummary['draft'] > 0): ?>
              Lanjutkan Aktivitas SQ3R
            <?php else: ?>
              Mulai Pembelajaran SQ3R
            <?php endif; ?>
          </span>
          <i class="bi bi-arrow-right-short fs-3"></i>
        </a>

        <!-- Floating Mascot encouragement -->
        <div class="d-inline-flex align-items-center gap-2 bg-white px-3 py-2 rounded-pill shadow-sm border mt-3 ms-md-4">
          <span class="fw-bold text-navy small">
            <?php if ($sq3rStatusSummary !== null && $sq3rStatusSummary['completed'] > 0): ?>
              <?= $sq3rStatusSummary['completed'] ?> aktivitas SQ3R tuntas!
            <?php else: ?>
              Kamu pasti bisa!
            <?php endif; ?>
          </span>
          <img src="<?= e(asset_url('assets/images/mascot.jpg')) ?>" alt="Mascot Siswa SIBACA" width="36" height="36" class="rounded-circle border">
        </div>
      </div>

      <!-- Detailed Explanation Card -->
      <div class="sibaca-card mt-4">
        <div class="d-flex align-items-center gap-3 mb-4">
          <i class="bi bi-journal-medical text-primary fs-3"></i>
          <div>
            <h2 class="h5 fw-bold text-navy mb-0">Mengapa Kita Menggunakan Metode SQ3R?</h2>
            <span class="small text-muted">Metode membaca terbukti yang dirancang oleh Francis P. Robinson</span>
          </div>
        </div>

        <div class="row g-4">
          <div class="col-md-6">
            <div class="p-3 bg-light rounded-4 h-100">
              <h3 class="fs-6 fw-bold text-navy mb-2"><i class="bi bi-check-circle-fill text-success me-2"></i>Bukan Sekadar Membaca Cepat</h3>
              <p class="small text-secondary mb-0">
                Seringkali kita membaca buku tetapi beberapa menit kemudian kita lupa apa yang kita baca. Dengan SQ3R, otak kita diajak untuk aktif bertanya, mencari jawaban, dan menyusun intisari bacaan secara mandiri.
              </p>
            </div>
          </div>
          <div class="col-md-6">
            <div class="p-3 bg-light rounded-4 h-100">
              <h3 class="fs-6 fw-bold text-navy mb-2"><i class="bi bi-trophy-fill text-warning me-2"></i>Hasil Pemahaman Lebih Tahan Lama</h3>
              <p class="small text-secondary mb-0">
                Langkah <em>Recite</em> (menceritakan kembali) dan <em>Review</em> (mengulang dan menyimpulkan) mengunci informasi ke dalam memori jangka panjang, membuat nilai evaluasimu semakin memuaskan!
              </p>
            </div>
          </div>
        </div>
      </div>

    </div>
  </main>

  <?php require __DIR__ . '/includes/footer.php'; ?>

  <!-- Bootstrap 5 Bundle JS -->
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <!-- SIBACA Core JS -->
  <script src="<?= e(asset_url('assets/js/main.js')) ?>"></script>
</body>
</html>
