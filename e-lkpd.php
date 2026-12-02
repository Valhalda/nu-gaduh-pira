<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$actor = require_role(['siswa', 'guru', 'admin']);
$activeNav = 'e-lkpd';
$flash = get_flash();
$userId = (int) $actor['id'];

try {
    $pdo = sibaca_db();
    $stmt = $pdo->prepare(
        "SELECT l.id, l.kode_lkpd, l.material_id, l.judul_lkpd, l.topik,
                l.tipe_pengerjaan, l.estimasi_menit, l.tujuan_pembelajaran, l.skor_maks,
                m.judul_materi,
                ls.id AS submission_id,
                ls.status_pengerjaan,
                ls.skor,
                ls.submitted_at,
                ls.graded_at
         FROM lkpd l
         LEFT JOIN materials m ON m.id = l.material_id
         LEFT JOIN lkpd_submissions ls
           ON ls.id = (
               SELECT s2.id
               FROM lkpd_submissions s2
               WHERE s2.lkpd_id = l.id AND s2.user_id = :uid
               ORDER BY s2.id DESC
               LIMIT 1
           )
         WHERE l.status_publikasi = 'dipublikasikan'
         ORDER BY l.id ASC"
    );
    $stmt->execute([':uid' => $userId]);
    $lkpdList = $stmt->fetchAll();
} catch (Throwable $e) {
    error_log('[SIBACA E-LKPD Page] ' . $e->getMessage());
    render_error_page(500, 'Gangguan Memuat E-LKPD', 'Daftar E-LKPD belum dapat dimuat dari basis data.', base_url('dashboard.php'));
}

$totalLkpd = count($lkpdList);
$submittedCount = 0;
$gradedCount = 0;
$draftCount = 0;

foreach ($lkpdList as $item) {
    $hasRow = ($item['submission_id'] !== null);
    $st = $hasRow ? (string) $item['status_pengerjaan'] : 'tersedia';
    if ($st === 'dinilai') {
        $submittedCount++;
        $gradedCount++;
    } elseif ($st === 'terkumpul') {
        $submittedCount++;
    } elseif ($hasRow && $st === 'belum_dikerjakan') {
        $draftCount++;
    }
}

$progressPct = $totalLkpd > 0 ? (int) min(100, round(($submittedCount / $totalLkpd) * 100)) : 0;
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>E-LKPD Interaktif - SIBACA</title>
  <meta name="description" content="Lembar Kerja Peserta Didik Elektronik (E-LKPD) interaktif untuk melatih pemahaman membaca teks informasi mandiri maupun kelompok.">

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
          <li class="breadcrumb-item active" aria-current="page">E-LKPD</li>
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

      <!-- Header Card -->
      <div class="sibaca-header-card position-relative overflow-hidden mb-4">
        <div class="d-flex align-items-start align-items-sm-center flex-column flex-sm-row gap-3 gap-sm-4">
          <div class="sibaca-header-card-icon" style="background: #ffe4e6; color: #f43f5e;">
            <i class="bi bi-journal-check"></i>
          </div>
          <div>
            <h1 class="h2 fw-bold text-navy mb-1">E-LKPD Interaktif</h1>
            <p class="text-secondary mb-0" style="max-width: 580px;">
              Lembar Kerja Peserta Didik Elektronik untuk menguji kemampuan menemukan ide pokok, analisis fakta, dan menyimpulkan teks secara kolaboratif.
            </p>
          </div>
        </div>

        <div class="mascot-tip-pill mt-0">
          <img src="<?= e(asset_url('assets/images/mascot.jpg')) ?>" alt="Maskot SIBACA" width="44" height="44">
          <div class="small fw-semibold text-navy">
            <span class="d-block">Mandiri atau Berkelompok</span>
            <span class="text-muted fw-normal">Ayo berdiskusi dan temukan fakta bacaan!</span>
          </div>
        </div>
      </div>

      <!-- Progress Summary Strip -->
      <div class="sibaca-card p-3 p-md-4 mb-4">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
          <div class="d-flex align-items-center flex-wrap gap-2">
            <span class="badge bg-danger-subtle text-danger rounded-pill px-3 py-2 fw-bold">
              <i class="bi bi-clipboard-check-fill me-1"></i> Progres E-LKPD
            </span>
            <span class="small fw-semibold text-secondary">
              <?= $submittedCount ?> dari <?= $totalLkpd ?> lembar kerja terkumpul
              <?php if ($gradedCount > 0): ?>
                &middot; <?= $gradedCount ?> sudah dinilai guru
              <?php endif; ?>
              <?php if ($draftCount > 0): ?>
                &middot; <?= $draftCount ?> draft tersimpan
              <?php endif; ?>
            </span>
          </div>
          <span class="fw-bold text-navy fs-6"><?= $progressPct ?>%</span>
        </div>
        <div class="progress rounded-pill bg-light border" style="height: 12px;" role="progressbar" aria-label="Persentase pengumpulan E-LKPD" aria-valuenow="<?= $progressPct ?>" aria-valuemin="0" aria-valuemax="100">
          <div class="progress-bar bg-primary rounded-pill" style="width: <?= $progressPct ?>%;"></div>
        </div>
      </div>

      <!-- Filter Controls -->
      <div class="row align-items-center mb-4 g-3">
        <div class="col-md-6">
          <div class="input-group">
            <span class="input-group-text bg-white border-end-0 rounded-start-pill ps-3 text-muted">
              <i class="bi bi-search"></i>
            </span>
            <input type="search" id="inputSearchLkpd" class="form-control border-start-0 rounded-end-pill py-2" placeholder="Cari E-LKPD berdasarkan judul atau topik..." aria-label="Cari LKPD">
          </div>
        </div>
        <div class="col-md-6 text-md-end d-flex justify-content-md-end align-items-center flex-wrap gap-2">
          <span class="badge bg-white text-muted border px-3 py-2 rounded-pill small">
            <strong id="lkpdVisibleCount" class="text-primary"><?= $totalLkpd ?></strong> LKPD
          </span>
          <div class="btn-group" role="group" aria-label="Filter Tipe LKPD">
            <button type="button" class="btn btn-sm btn-primary active rounded-start-pill px-3" data-filter="all">Semua</button>
            <button type="button" class="btn btn-sm btn-outline-primary px-3" data-filter="kelompok">Kelompok</button>
            <button type="button" class="btn btn-sm btn-outline-primary rounded-end-pill px-3" data-filter="mandiri">Mandiri</button>
          </div>
        </div>
      </div>

      <?php if ($totalLkpd === 0): ?>
        <div class="sibaca-card text-center py-5 mb-4">
          <i class="bi bi-journal-x text-muted display-4 mb-3 d-block"></i>
          <h2 class="h5 fw-bold text-navy">Belum Ada E-LKPD Dipublikasikan</h2>
          <p class="text-secondary small mb-0">Lembar kerja elektronik akan segera muncul setelah dipublikasikan oleh guru.</p>
        </div>
      <?php else: ?>
        <!-- LKPD Cards Grid -->
        <div class="row g-4" id="lkpdGrid">
          <?php foreach ($lkpdList as $item): ?>
            <?php
              $lkpdId = (int) $item['id'];
              $isKelompok = ($item['tipe_pengerjaan'] === 'kelompok');
              $hasSubmission = ($item['submission_id'] !== null);
              $subStatus = $hasSubmission ? (string) $item['status_pengerjaan'] : 'tersedia';
              $isSubmitted = in_array($subStatus, ['terkumpul', 'dinilai'], true);
              $isDraft = ($hasSubmission && $subStatus === 'belum_dikerjakan');

              $searchTokens = mb_strtolower(trim(
                  (string) $item['judul_lkpd'] . ' ' .
                  (string) $item['topik'] . ' ' .
                  (string) $item['tujuan_pembelajaran'] . ' ' .
                  (string) ($item['judul_materi'] ?? '')
              ));

              $ctaText = match (true) {
                  $isSubmitted => 'Lihat Jawaban',
                  $isDraft     => 'Lanjutkan Draft',
                  default      => 'Kerjakan Sekarang',
              };
            ?>
            <div class="col-md-6 lkpd-card-item" data-lkpd-id="<?= $lkpdId ?>" data-type="<?= e($item['tipe_pengerjaan']) ?>" data-title="<?= e($searchTokens) ?>">
              <div class="sibaca-card h-100 p-4 border d-flex flex-column justify-content-between">
                <div>
                  <div class="d-flex justify-content-between align-items-start mb-3 flex-wrap gap-2">
                    <?php if ($isKelompok): ?>
                      <span class="badge bg-danger-subtle text-danger border border-danger-subtle rounded-pill px-3 py-1 fw-bold">
                        <i class="bi bi-people-fill me-1"></i> Tugas Kelompok
                      </span>
                    <?php else: ?>
                      <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-3 py-1 fw-bold">
                        <i class="bi bi-person-fill me-1"></i> Tugas Mandiri
                      </span>
                    <?php endif; ?>

                    <div class="d-flex align-items-center gap-2 small text-muted">
                      <span><i class="bi bi-clock me-1"></i><?= (int) $item['estimasi_menit'] ?> Menit</span>
                      <span>&middot;</span>
                      <span><i class="bi bi-award me-1"></i>Maks <?= (int) $item['skor_maks'] ?></span>
                    </div>
                  </div>

                  <h2 class="h5 fw-bold text-navy mb-2"><?= e($item['judul_lkpd']) ?></h2>
                  <p class="small text-secondary mb-3">
                    <?= e($item['tujuan_pembelajaran']) ?>
                  </p>

                  <div class="p-2 bg-light rounded-3 small mb-3 text-muted d-flex flex-column gap-1">
                    <div>
                      <i class="bi bi-tags me-1 text-primary"></i> Topik: <?= e($item['topik']) ?>
                    </div>
                    <?php if (!empty($item['judul_materi']) && $item['material_id'] !== null): ?>
                      <div>
                        <i class="bi bi-book me-1 text-success"></i> Materi Terkait:
                        <a href="<?= e(base_url('detail-materi.php?id=' . (int) $item['material_id'])) ?>" class="fw-semibold text-decoration-none">
                          <?= e($item['judul_materi']) ?>
                        </a>
                      </div>
                    <?php endif; ?>
                  </div>
                </div>

                <div class="d-flex justify-content-between align-items-center pt-3 border-top flex-wrap gap-2">
                  <?php if ($subStatus === 'dinilai'): ?>
                    <span class="badge bg-success text-white small rounded-pill lkpd-status-badge px-3 py-2">
                      <i class="bi bi-patch-check-fill me-1"></i>Dinilai (Skor: <?= $item['skor'] !== null ? (int) $item['skor'] : '-' ?>)
                    </span>
                  <?php elseif ($subStatus === 'terkumpul'): ?>
                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle small rounded-pill lkpd-status-badge px-3 py-2">
                      <i class="bi bi-check-circle-fill me-1"></i>Terkumpul
                    </span>
                  <?php elseif ($isDraft): ?>
                    <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle small rounded-pill lkpd-status-badge px-3 py-2">
                      <i class="bi bi-pencil-square me-1"></i>Draft Tersimpan
                    </span>
                  <?php else: ?>
                    <span class="badge bg-success-subtle text-success small rounded-pill lkpd-status-badge px-3 py-2">
                      <i class="bi bi-circle me-1"></i>Tersedia
                    </span>
                  <?php endif; ?>

                  <a href="<?= e(base_url('detail-lkpd.php?id=' . $lkpdId)) ?>" class="btn btn-sm <?= $isSubmitted ? 'btn-outline-primary rounded-pill px-3' : 'btn-sibaca-primary' ?>">
                    <?= e($ctaText) ?> <i class="bi bi-arrow-right ms-1"></i>
                  </a>
                </div>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

      <!-- Empty State Search/Filter Result -->
      <div id="lkpdEmptyState" class="sibaca-card text-center py-5 d-none mt-4">
        <i class="bi bi-search text-muted display-4 mb-3 d-block"></i>
        <h2 class="h5 fw-bold text-navy">E-LKPD Tidak Ditemukan</h2>
        <p class="text-secondary small">Coba ubah kata kunci pencarian atau pilih filter "Semua".</p>
        <button type="button" id="btnResetSearchLkpd" class="btn btn-sm btn-outline-primary rounded-pill px-3">
          Tampilkan Semua E-LKPD
        </button>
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
      const searchInput = document.getElementById('inputSearchLkpd');
      const filterButtons = document.querySelectorAll('[data-filter]');
      const visibleCountEl = document.getElementById('lkpdVisibleCount');
      const emptyStateEl = document.getElementById('lkpdEmptyState');
      const resetBtn = document.getElementById('btnResetSearchLkpd');
      let activeFilter = 'all';

      function filterItems() {
        const q = (searchInput ? searchInput.value : '').toLowerCase().trim();
        const items = document.querySelectorAll('.lkpd-card-item');
        let visible = 0;

        items.forEach(item => {
          const type = item.getAttribute('data-type') || '';
          const text = (item.getAttribute('data-title') || '').toLowerCase();
          const matchesQuery = !q || text.includes(q);
          const matchesType = activeFilter === 'all' || type === activeFilter;

          if (matchesQuery && matchesType) {
            item.classList.remove('d-none');
            visible++;
          } else {
            item.classList.add('d-none');
          }
        });

        if (visibleCountEl) visibleCountEl.textContent = String(visible);
        if (emptyStateEl) {
          if (visible === 0 && items.length > 0) {
            emptyStateEl.classList.remove('d-none');
          } else {
            emptyStateEl.classList.add('d-none');
          }
        }
      }

      searchInput?.addEventListener('input', filterItems);

      filterButtons.forEach(btn => {
        btn.addEventListener('click', () => {
          filterButtons.forEach(b => {
            b.classList.remove('btn-primary', 'active');
            b.classList.add('btn-outline-primary');
          });
          btn.classList.add('btn-primary', 'active');
          btn.classList.remove('btn-outline-primary');
          activeFilter = btn.getAttribute('data-filter') || 'all';
          filterItems();
        });
      });

      resetBtn?.addEventListener('click', () => {
        if (searchInput) searchInput.value = '';
        activeFilter = 'all';
        filterButtons.forEach(b => {
          const isAll = b.getAttribute('data-filter') === 'all';
          b.classList.toggle('btn-primary', isAll);
          b.classList.toggle('active', isAll);
          b.classList.toggle('btn-outline-primary', !isAll);
        });
        filterItems();
      });
    })();
  </script>
</body>
</html>
