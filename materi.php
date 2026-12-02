<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$actor = require_login();
$activeNav = 'materi';
$flash = get_flash();
$userId = (int) $actor['id'];

try {
    $pdo = sibaca_db();
    $stmt = $pdo->prepare(
        "SELECT m.id, m.kode_materi, m.urutan_topik, m.judul_materi, m.kategori,
                m.deskripsi_singkat, m.estimasi_menit, m.badge_color,
                COALESCE(mp.status, 'belum_mulai') AS progress_status,
                COALESCE(mp.persen_baca, 0) AS persen_baca,
                COALESCE(mp.mini_quiz_passed, 0) AS mini_quiz_passed,
                mp.completed_at
         FROM materials m
         LEFT JOIN material_progress mp
           ON mp.material_id = m.id AND mp.user_id = :uid
         WHERE m.status_publikasi = 'dipublikasikan'
         ORDER BY m.urutan_topik ASC, m.id ASC"
    );
    $stmt->execute([':uid' => $userId]);
    $materials = $stmt->fetchAll();
} catch (Throwable $e) {
    error_log('[SIBACA Materi Page] ' . $e->getMessage());
    render_error_page(500, 'Gangguan Memuat Materi', 'Daftar materi pembelajaran belum dapat dimuat dari basis data.', base_url('dashboard.php'));
}

$totalMaterials = count($materials);
$completedCount = 0;
$firstActionableId = null;

foreach ($materials as $mat) {
    if ($mat['progress_status'] === 'selesai') {
        $completedCount++;
    } elseif ($firstActionableId === null) {
        $firstActionableId = (int) $mat['id'];
    }
}
if ($firstActionableId === null && $totalMaterials > 0) {
    $firstActionableId = (int) $materials[0]['id'];
}

$progressPct = $totalMaterials > 0 ? (int) min(100, round(($completedCount / $totalMaterials) * 100)) : 0;

$getTopicStyle = static function (array $mat): array {
    $color = strtolower((string) ($mat['badge_color'] ?? 'blue'));
    $order = (int) ($mat['urutan_topik'] ?? 1);

    $icon = match ($order) {
        1       => 'bi-globe-americas',
        2       => 'bi-diagram-3-fill',
        3       => 'bi-chat-quote-fill',
        4       => 'bi-image-alt',
        default => 'bi-journal-richtext',
    };

    return match ($color) {
        'green' => [
            'badge_class' => 'bg-info text-white',
            'box_class'   => 'bg-info-subtle text-info border-info',
            'box_style'   => '',
            'icon_style'  => '',
            'icon'        => $icon,
        ],
        'purple' => [
            'badge_class' => 'bg-primary text-white',
            'box_class'   => 'bg-purple-subtle text-primary border-primary',
            'box_style'   => 'background: #ede9fe;',
            'icon_style'  => 'color: #8b5cf6;',
            'icon'        => $icon,
        ],
        'orange' => [
            'badge_class' => 'bg-success text-white',
            'box_class'   => 'bg-success-subtle text-success border-success',
            'box_style'   => '',
            'icon_style'  => '',
            'icon'        => $icon,
        ],
        default => [
            'badge_class' => '',
            'box_class'   => 'bg-primary-subtle text-primary border-primary',
            'box_style'   => '',
            'icon_style'  => '',
            'icon'        => $icon,
        ],
    };
};
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Materi Teks Informasi - SIBACA</title>
  <meta name="description" content="Pelajari konsep dasar teks informasi, struktur, ciri-ciri bahasa, dan contoh-contohnya di SIBACA.">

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
          <li class="breadcrumb-item active" aria-current="page">Materi</li>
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

      <!-- Materi Header Card -->
      <div class="sibaca-header-card position-relative overflow-hidden mb-4">
        <div class="d-flex align-items-start align-items-sm-center flex-column flex-sm-row gap-3 gap-sm-4">
          <div class="sibaca-header-card-icon">
            <i class="bi bi-journal-bookmark-fill"></i>
          </div>
          <div>
            <h1 class="h2 fw-bold text-navy mb-1">Materi</h1>
            <p class="text-secondary mb-0" style="max-width: 580px;">
              Pelajari konsep dasar teks informasi dan temukan contoh-contohnya dalam kehidupan sehari-hari.
            </p>
          </div>
        </div>

        <div class="d-flex align-items-center gap-3 bg-warning-subtle p-2 px-3 rounded-4 border border-warning-subtle mt-2 mt-md-0">
          <img src="<?= e(asset_url('assets/images/books-stack.jpg')) ?>" alt="Buku bertumpuk" style="width: 50px; height: 50px; object-fit: contain;">
          <div class="small fw-bold text-warning-emphasis" style="max-width: 200px; line-height: 1.3;">
            Membaca teks informasi membuat kita lebih tahu tentang dunia!
          </div>
        </div>
      </div>

      <!-- Progress Summary Bar -->
      <div class="sibaca-card p-3 p-md-4 mb-4">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
          <div class="d-flex align-items-center gap-2">
            <span class="badge bg-primary-subtle text-primary rounded-pill px-3 py-2 fw-bold">
              <i class="bi bi-graph-up-arrow me-1"></i> Progres Belajar Materi
            </span>
            <span class="small fw-semibold text-secondary">
              <?= $completedCount ?> dari <?= $totalMaterials ?> topik selesai dibaca
            </span>
          </div>
          <span class="fw-bold text-navy fs-6"><?= $progressPct ?>%</span>
        </div>
        <div class="progress rounded-pill bg-light border" style="height: 12px;" role="progressbar" aria-label="Persentase progres materi" aria-valuenow="<?= $progressPct ?>" aria-valuemin="0" aria-valuemax="100">
          <div class="progress-bar bg-success rounded-pill" style="width: <?= $progressPct ?>%;"></div>
        </div>
      </div>

      <!-- Search & Filter Bar -->
      <div class="row align-items-center mb-4 g-3">
        <div class="col-md-7">
          <div class="input-group">
            <span class="input-group-text bg-white border-end-0 rounded-start-pill ps-3 text-muted">
              <i class="bi bi-search"></i>
            </span>
            <input type="search" id="inputSearchMateri" class="form-control border-start-0 rounded-end-pill py-2" placeholder="Cari materi pembelajaran (contoh: struktur, ciri bahasa, pengertian)..." aria-label="Cari materi">
          </div>
        </div>
        <div class="col-md-5 text-md-end">
          <span class="badge bg-white text-muted border px-3 py-2 rounded-pill small">
            Menampilkan <strong id="materiCount" class="text-primary"><?= $totalMaterials ?></strong> topik pembelajaran
          </span>
        </div>
      </div>

      <?php if ($totalMaterials === 0): ?>
        <div class="sibaca-card text-center py-5 mb-4">
          <i class="bi bi-journal-x text-muted display-4 mb-3 d-block"></i>
          <h2 class="h5 fw-bold text-navy">Belum Ada Materi Dipublikasikan</h2>
          <p class="text-secondary small mb-0">Materi pembelajaran akan segera tersedia setelah dipublikasikan oleh guru.</p>
        </div>
      <?php else: ?>
        <!-- Lesson Cards -->
        <div class="row g-4 row-cols-1 row-cols-md-2 row-cols-lg-4 mb-4" id="materiGrid">
          <?php foreach ($materials as $mat): ?>
            <?php
              $matId = (int) $mat['id'];
              $style = $getTopicStyle($mat);
              $status = (string) $mat['progress_status'];
              $isDone = ($status === 'selesai');
              $isReading = ($status === 'sedang_dibaca');
              $isFeatured = ($firstActionableId === $matId);
              $searchKeywords = mb_strtolower(
                  trim((string) $mat['judul_materi'] . ' ' . (string) $mat['kategori'] . ' ' . (string) $mat['deskripsi_singkat'])
              );
              $ctaLabel = $isDone ? 'Baca Lagi' : ($isReading ? 'Lanjutkan' : 'Mulai');
              $btnClass = $isFeatured ? 'btn-sibaca-primary' : 'btn-sibaca-outline';
            ?>
            <div class="col materi-item" data-title="<?= e($searchKeywords) ?>">
              <div class="lesson-card<?= $isFeatured ? ' active-card' : '' ?>">
                <span class="lesson-badge-number<?= $style['badge_class'] !== '' ? ' ' . e($style['badge_class']) : '' ?>">
                  <?= (int) $mat['urutan_topik'] ?>
                </span>
                <div class="lesson-card-illustration">
                  <div class="icon-placeholder <?= e($style['box_class']) ?>"<?= $style['box_style'] !== '' ? ' style="' . e($style['box_style']) . '"' : '' ?>>
                    <i class="bi <?= e($style['icon']) ?>"<?= $style['icon_style'] !== '' ? ' style="' . e($style['icon_style']) . '"' : '' ?>></i>
                  </div>
                </div>

                <div class="d-flex flex-wrap gap-1 mb-2">
                  <?php if ($isDone): ?>
                    <span class="materi-done-tag badge bg-success-subtle text-success border border-success-subtle rounded-pill">
                      <i class="bi bi-check-circle-fill me-1"></i>Sudah Dibaca
                    </span>
                  <?php elseif ($isReading): ?>
                    <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle rounded-pill">
                      <i class="bi bi-book-half me-1"></i>Sedang Dibaca
                    </span>
                  <?php else: ?>
                    <span class="badge bg-light text-secondary border rounded-pill">
                      <i class="bi bi-circle me-1"></i>Belum Mulai
                    </span>
                  <?php endif; ?>
                  <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill">
                    <i class="bi bi-clock me-1"></i><?= (int) $mat['estimasi_menit'] ?> mnt
                  </span>
                </div>

                <div class="small fw-bold text-primary mb-1"><?= e($mat['kategori']) ?></div>
                <h2 class="h5 fw-bold text-navy mb-2"><?= e($mat['judul_materi']) ?></h2>
                <p class="small text-secondary mb-4 flex-grow-1">
                  <?= e($mat['deskripsi_singkat']) ?>
                </p>
                <a href="<?= e(base_url('detail-materi.php?id=' . $matId)) ?>" class="<?= e($btnClass) ?> w-100 text-decoration-none">
                  <span><?= e($ctaLabel) ?></span>
                  <i class="bi bi-arrow-right"></i>
                </a>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

      <!-- Empty State Search Result -->
      <div id="materiEmptyState" class="sibaca-card text-center py-5 d-none mb-4">
        <i class="bi bi-search text-muted display-4 mb-3 d-block"></i>
        <h2 class="h5 fw-bold text-navy">Materi Tidak Ditemukan</h2>
        <p class="text-secondary small">Coba cari dengan kata kunci lain seperti "struktur", "pengertian", atau "ciri bahasa".</p>
        <button type="button" id="btnResetSearchMateri" class="btn btn-sm btn-outline-primary rounded-pill px-3">
          Tampilkan Semua Topik
        </button>
      </div>

      <!-- Bottom Tip Strip -->
      <div class="d-flex align-items-center justify-content-between flex-wrap gap-3 p-3 px-4 bg-warning-subtle border border-warning rounded-4 shadow-sm">
        <div class="d-flex align-items-center gap-2 text-warning-emphasis fw-bold">
          <i class="bi bi-star-fill text-warning fs-5"></i>
          <span>Jangan lupa baca dengan teliti, ya!</span>
        </div>
        <a href="<?= e(base_url('sq3r.php')) ?>" class="btn btn-sm btn-sibaca-yellow py-1 px-3">
          Lanjut ke SQ3R <i class="bi bi-arrow-right ms-1"></i>
        </a>
      </div>

    </div>
  </main>

  <?php require __DIR__ . '/includes/footer.php'; ?>

  <!-- Bootstrap 5 Bundle JS -->
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <!-- SIBACA Core JS -->
  <script src="<?= e(asset_url('assets/js/main.js')) ?>"></script>
  <script>
    (function () {
      const searchInput = document.getElementById('inputSearchMateri');
      const countEl = document.getElementById('materiCount');
      const emptyEl = document.getElementById('materiEmptyState');
      const resetBtn = document.getElementById('btnResetSearchMateri');

      if (searchInput) {
        searchInput.addEventListener('input', function (e) {
          const q = (e.target.value || '').toLowerCase().trim();
          const items = document.querySelectorAll('.materi-item');
          let visible = 0;
          items.forEach(el => {
            const text = (el.getAttribute('data-title') || '').toLowerCase();
            if (!q || text.includes(q)) {
              el.classList.remove('d-none');
              visible++;
            } else {
              el.classList.add('d-none');
            }
          });
          if (countEl) countEl.textContent = String(visible);
          if (emptyEl) {
            if (visible === 0 && items.length > 0) {
              emptyEl.classList.remove('d-none');
            } else {
              emptyEl.classList.add('d-none');
            }
          }
        });
      }

      resetBtn?.addEventListener('click', () => {
        if (searchInput) {
          searchInput.value = '';
          searchInput.dispatchEvent(new Event('input'));
        }
      });
    })();
  </script>
</body>
</html>
