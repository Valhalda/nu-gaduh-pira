<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$actor = require_login();
$activeNav = 'materi';
$flash = get_flash();
$userId = (int) $actor['id'];

$requestedId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: 0;
$requestedTopik = filter_input(INPUT_GET, 'topik', FILTER_VALIDATE_INT) ?: 0;

try {
    $pdo = sibaca_db();

    // Ambil seluruh daftar materi aktif untuk sidebar & navigasi prev/next
    $stmtAll = $pdo->prepare(
        "SELECT m.id, m.kode_materi, m.urutan_topik, m.judul_materi, m.badge_color,
                COALESCE(mp.status, 'belum_mulai') AS progress_status
         FROM materials m
         LEFT JOIN material_progress mp
           ON mp.material_id = m.id AND mp.user_id = :uid
         WHERE m.status_publikasi = 'dipublikasikan'
         ORDER BY m.urutan_topik ASC, m.id ASC"
    );
    $stmtAll->execute([':uid' => $userId]);
    $allMaterials = $stmtAll->fetchAll();

    if (empty($allMaterials)) {
        render_error_page(404, 'Materi Belum Tersedia', 'Belum ada materi pembelajaran yang dipublikasikan saat ini.', base_url('materi.php'));
    }

    $targetId = 0;
    if ($requestedId > 0) {
        $targetId = $requestedId;
    } elseif ($requestedTopik > 0) {
        foreach ($allMaterials as $row) {
            if ((int) $row['urutan_topik'] === $requestedTopik) {
                $targetId = (int) $row['id'];
                break;
            }
        }
        if ($targetId === 0) {
            render_error_page(404, 'Topik Tidak Ditemukan', 'Topik materi yang diminta tidak ditemukan.', base_url('materi.php'));
        }
    } else {
        $targetId = (int) $allMaterials[0]['id'];
    }

    $stmtMat = $pdo->prepare(
        "SELECT id, kode_materi, urutan_topik, judul_materi, kategori,
                deskripsi_singkat, isi_materi, estimasi_menit, badge_color,
                cek_pertanyaan, cek_opsi_a, cek_opsi_b, cek_opsi_c, cek_kunci_opsi
         FROM materials
         WHERE id = :mid AND status_publikasi = 'dipublikasikan'
         LIMIT 1"
    );
    $stmtMat->execute([':mid' => $targetId]);
    $material = $stmtMat->fetch();

    if ($material === false) {
        render_error_page(404, 'Materi Tidak Ditemukan', 'Materi yang kamu cari tidak ditemukan atau sudah diarsipkan.', base_url('materi.php'));
    }

    // Catat akses awal siswa pada material_progress tanpa menduplikasi atau menurunkan status 'selesai'
    $stmtTouch = $pdo->prepare(
        "INSERT INTO material_progress (user_id, material_id, status, persen_baca, last_accessed_at)
         VALUES (:uid, :mid, 'sedang_dibaca', 50, NOW())
         ON DUPLICATE KEY UPDATE
           last_accessed_at = NOW(),
           status = IF(status = 'belum_mulai', 'sedang_dibaca', status),
           persen_baca = GREATEST(persen_baca, 50)"
    );
    $stmtTouch->execute([
        ':uid' => $userId,
        ':mid' => (int) $material['id'],
    ]);

    // Ambil progres terbaru milik user terautentikasi
    $stmtProg = $pdo->prepare(
        'SELECT status, persen_baca, mini_quiz_answer, mini_quiz_passed, last_accessed_at, completed_at
         FROM material_progress
         WHERE user_id = :uid AND material_id = :mid
         LIMIT 1'
    );
    $stmtProg->execute([
        ':uid' => $userId,
        ':mid' => (int) $material['id'],
    ]);
    $progress = $stmtProg->fetch() ?: [
        'status'           => 'sedang_dibaca',
        'persen_baca'      => 50,
        'mini_quiz_answer' => null,
        'mini_quiz_passed' => 0,
        'completed_at'     => null,
    ];

    // Refresh status item aktif di array sidebar jika baru dibuka
    foreach ($allMaterials as &$itemRef) {
        if ((int) $itemRef['id'] === (int) $material['id']) {
            $itemRef['progress_status'] = $progress['status'];
        }
    }
    unset($itemRef);
} catch (Throwable $e) {
    error_log('[SIBACA Detail Materi] ' . $e->getMessage());
    render_error_page(500, 'Gangguan Memuat Detail Materi', 'Detail materi belum dapat dimuat dari basis data.', base_url('materi.php'));
}

// Cari materi sebelumnya dan berikutnya untuk navigasi bawah
$prevMaterial = null;
$nextMaterial = null;
foreach ($allMaterials as $idx => $row) {
    if ((int) $row['id'] === (int) $material['id']) {
        if ($idx > 0) {
            $prevMaterial = $allMaterials[$idx - 1];
        }
        if ($idx + 1 < count($allMaterials)) {
            $nextMaterial = $allMaterials[$idx + 1];
        }
        break;
    }
}

$isCompleted = ($progress['status'] === 'selesai');
$hasMiniQuiz = !empty($material['cek_pertanyaan']) && !empty($material['cek_opsi_a']) && !empty($material['cek_opsi_b']) && !empty($material['cek_opsi_c']) && !empty($material['cek_kunci_opsi']);

$circleStyle = match (strtolower((string) ($material['badge_color'] ?? 'blue'))) {
    'green'  => ['class' => 'bg-info text-white', 'style' => 'width: 52px; height: 52px;'],
    'purple' => ['class' => 'bg-primary text-white', 'style' => 'width: 52px; height: 52px; background-color: #8b5cf6 !important;'],
    'orange' => ['class' => 'bg-success text-white', 'style' => 'width: 52px; height: 52px;'],
    default  => ['class' => 'bg-primary text-white', 'style' => 'width: 52px; height: 52px;'],
};

$illustrationPath = match ((int) $material['urutan_topik']) {
    1       => 'assets/images/hero-reading.jpg',
    2       => 'assets/images/water-conservation.jpg',
    3       => 'assets/images/books-stack.jpg',
    4       => 'assets/images/water-conservation.jpg',
    default => 'assets/images/books-stack.jpg',
};

$rawContent = str_replace(["\r\n", "\r"], "\n", trim((string) $material['isi_materi']));
$paragraphs = array_values(array_filter(array_map('trim', preg_split('/\n+/', $rawContent) ?: [])));
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($material['judul_materi']) ?> - SIBACA</title>
  <meta name="description" content="<?= e($material['deskripsi_singkat']) ?>">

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
          <li class="breadcrumb-item"><a href="<?= e(base_url('materi.php')) ?>">Materi</a></li>
          <li class="breadcrumb-item active" aria-current="page" id="breadcrumbCurrentTopic"><?= e($material['judul_materi']) ?></li>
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

      <div class="row g-4">
        <!-- Sidebar Navigation for Topics -->
        <div class="col-lg-3">
          <div class="sibaca-card p-3 sticky-lg-top" style="top: 85px; z-index: 10;">
            <h2 class="fs-6 fw-bold text-navy mb-3 px-2">Daftar Modul Belajar</h2>
            <div class="list-group list-group-flush gap-1">
              <?php foreach ($allMaterials as $sideItem): ?>
                <?php
                  $sideId = (int) $sideItem['id'];
                  $isActiveSide = ($sideId === (int) $material['id']);
                  $isSideDone = ($sideItem['progress_status'] === 'selesai');
                ?>
                <a
                  href="<?= e(base_url('detail-materi.php?id=' . $sideId)) ?>"
                  id="tabTopic<?= (int) $sideItem['urutan_topik'] ?>"
                  data-sidebar-material-id="<?= $sideId ?>"
                  class="list-group-item list-group-item-action<?= $isActiveSide ? ' active' : '' ?> rounded-3 py-2 px-3 fw-semibold small d-flex align-items-center justify-content-between text-decoration-none"
                >
                  <span class="d-flex align-items-center gap-2">
                    <span class="badge <?= $isActiveSide ? 'bg-white text-primary' : 'bg-light text-secondary' ?>">
                      <?= (int) $sideItem['urutan_topik'] ?>
                    </span>
                    <span><?= e($sideItem['judul_materi']) ?></span>
                  </span>
                  <?php if ($isSideDone): ?>
                    <i class="bi bi-check-circle-fill <?= $isActiveSide ? 'text-white' : 'text-success' ?>" title="Sudah selesai dibaca"></i>
                  <?php else: ?>
                    <i class="bi bi-chevron-right"></i>
                  <?php endif; ?>
                </a>
              <?php endforeach; ?>
            </div>

            <hr class="my-3">

            <div class="p-2 bg-light rounded-3 text-center">
              <p class="small text-muted mb-2">Sudah selesai membaca materi?</p>
              <a href="<?= e(base_url('sq3r.php')) ?>" class="btn btn-sm btn-sibaca-yellow w-100 justify-content-center">
                Mulai SQ3R <i class="bi bi-arrow-right ms-1"></i>
              </a>
            </div>
          </div>
        </div>

        <!-- Main Content Area -->
        <div class="col-lg-9">

          <!-- Reading Toolbar -->
          <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
            <div class="d-flex align-items-center gap-2 flex-wrap">
              <span class="badge bg-primary-subtle text-primary border px-3 py-2 rounded-pill fw-bold">
                <i class="bi bi-book me-1"></i> <?= e($material['kategori']) ?>
              </span>
              <span class="badge bg-white text-secondary border px-3 py-2 rounded-pill fw-semibold">
                <i class="bi bi-clock me-1 text-primary"></i> <?= (int) $material['estimasi_menit'] ?> menit baca
              </span>
              <span id="materialStatusBadge" class="badge <?= $isCompleted ? 'bg-success-subtle text-success border border-success-subtle' : 'bg-warning-subtle text-warning-emphasis border border-warning-subtle' ?> px-3 py-2 rounded-pill fw-bold">
                <i class="bi <?= $isCompleted ? 'bi-check-circle-fill' : 'bi-book-half' ?> me-1"></i>
                <?= $isCompleted ? 'Selesai Dibaca' : 'Sedang Dibaca' ?>
              </span>
            </div>

            <div class="d-flex gap-2">
              <button type="button" id="btnDetailTts" class="btn btn-sm btn-light border rounded-pill px-3 shadow-none" data-action="tts-read" data-target="#readingDetailContent">
                <i class="bi bi-volume-up-fill me-1"></i> Dengarkan Teks
              </button>
              <button type="button" id="btnDetailFont" class="btn btn-sm btn-light border rounded-pill px-3 shadow-none" data-action="toggle-font-size" data-target="#readingDetailContent">
                <i class="bi bi-zoom-in me-1"></i> Perbesar Teks
              </button>
            </div>
          </div>

          <!-- Dynamic Topic Card -->
          <div class="sibaca-card p-4 p-md-5 animate-fade-in" id="topicDetailContainer">
            <article class="topic-section">
              <div class="d-flex align-items-center flex-wrap gap-3 mb-4">
                <div class="<?= e($circleStyle['class']) ?> rounded-circle d-flex align-items-center justify-content-center fw-bold fs-4 flex-shrink-0" style="<?= e($circleStyle['style']) ?>">
                  <?= (int) $material['urutan_topik'] ?>
                </div>
                <div>
                  <h1 class="h2 fw-bold text-navy mb-0"><?= e($material['judul_materi']) ?></h1>
                  <span class="text-muted small"><?= e($material['deskripsi_singkat']) ?></span>
                </div>
              </div>

              <div id="readingDetailContent" class="reading-text-panel mb-4">
                <div class="text-center mb-4">
                  <img
                    src="<?= e(asset_url($illustrationPath)) ?>"
                    alt="<?= e($material['judul_materi']) ?>"
                    class="img-fluid rounded-4 shadow-sm"
                    style="max-height: 240px; object-fit: cover;"
                  >
                </div>

                <?php foreach ($paragraphs as $para): ?>
                  <p class="mb-3"><?= nl2br(e($para)) ?></p>
                <?php endforeach; ?>

                <div class="alert alert-info rounded-4 border-0 p-3 mb-0 mt-4">
                  <i class="bi bi-lightbulb-fill text-warning me-2 fs-5"></i>
                  <strong>Ingat Siswa Hebat:</strong> Ketika membaca teks informasi, selalu tanyakan kepada dirimu: <em>"Fakta apa yang baru saja saya pelajari dari teks ini?"</em>
                </div>
              </div>

              <?php if ($hasMiniQuiz): ?>
                <!-- Quick Mini Quiz Form (Evaluated Server-Side) -->
                <div class="p-4 bg-light rounded-4 border">
                  <h2 class="fs-6 fw-bold text-navy mb-2">
                    <i class="bi bi-question-circle-fill text-primary me-2"></i>Cek Pemahaman Kilat:
                  </h2>
                  <p class="small text-muted mb-3"><?= e($material['cek_pertanyaan']) ?></p>

                  <?php if ($isCompleted): ?>
                    <div class="alert alert-success border-0 rounded-4 py-2 px-3 small mb-3">
                      <i class="bi bi-check-circle-fill me-1"></i>
                      <strong>Materi Sudah Selesai!</strong> Kamu sudah lulus cek pemahaman untuk topik ini.
                    </div>
                  <?php endif; ?>

                  <form id="formCekMateri" action="<?= e(base_url('actions/material_progress.php')) ?>" method="post" novalidate>
                    <?= csrf_field() ?>
                    <input type="hidden" name="material_id" value="<?= (int) $material['id'] ?>">
                    <input type="hidden" name="action_type" value="mini_quiz">

                    <?php
                      $options = [
                          'A' => (string) $material['cek_opsi_a'],
                          'B' => (string) $material['cek_opsi_b'],
                          'C' => (string) $material['cek_opsi_c'],
                      ];
                      $prevAnswer = strtoupper((string) ($progress['mini_quiz_answer'] ?? ''));
                    ?>
                    <?php foreach ($options as $kode => $teks): ?>
                      <div class="form-check mb-2">
                        <input
                          class="form-check-input"
                          type="radio"
                          name="jawaban_pemahaman"
                          id="optCek_<?= e($kode) ?>"
                          value="<?= e($kode) ?>"
                          <?= $prevAnswer === $kode ? 'checked' : '' ?>
                          required
                        >
                        <label class="form-check-label small" for="optCek_<?= e($kode) ?>">
                          <?= e($teks) ?>
                        </label>
                      </div>
                    <?php endforeach; ?>

                    <button type="submit" id="btnSubmitMiniQuiz" class="btn btn-sm btn-sibaca-primary mt-2">
                      <i class="bi bi-check-circle me-1"></i> Periksa &amp; Simpan Jawaban
                    </button>
                    <div id="feedbackCekMateri" class="mt-3 d-none" aria-live="polite"></div>
                  </form>
                </div>
              <?php else: ?>
                <!-- Reading Completion Card for Topics without Mini-Quiz -->
                <div class="p-4 bg-light rounded-4 border">
                  <div class="d-flex align-items-center justify-content-between flex-wrap gap-3">
                    <div>
                      <h2 class="fs-6 fw-bold text-navy mb-1">
                        <i class="bi bi-bookmark-check-fill text-success me-2"></i>Konfirmasi Penyelesaian Materi
                      </h2>
                      <p class="small text-muted mb-0">
                        Tandai materi ini selesai setelah kamu selesai membaca seluruh penjelasan di atas.
                      </p>
                    </div>
                    <form id="formCompleteMateri" action="<?= e(base_url('actions/material_progress.php')) ?>" method="post" class="m-0">
                      <?= csrf_field() ?>
                      <input type="hidden" name="material_id" value="<?= (int) $material['id'] ?>">
                      <input type="hidden" name="action_type" value="complete_reading">
                      <button
                        type="submit"
                        id="btnMarkMateriDone"
                        class="btn btn-sm <?= $isCompleted ? 'btn-success' : 'btn-sibaca-primary' ?> rounded-pill px-4"
                        <?= $isCompleted ? 'disabled' : '' ?>
                      >
                        <i class="bi <?= $isCompleted ? 'bi-check-circle-fill' : 'bi-check-circle' ?> me-1"></i>
                        <?= $isCompleted ? 'Sudah Selesai Dibaca' : 'Tandai Selesai Membaca (+20 XP)' ?>
                      </button>
                    </form>
                  </div>
                  <div id="feedbackCekMateri" class="mt-3 <?= $isCompleted ? '' : 'd-none' ?>" aria-live="polite">
                    <?php if ($isCompleted): ?>
                      <div class="alert alert-success border-0 rounded-4 py-2 px-3 small mb-0">
                        <i class="bi bi-check-circle-fill me-1"></i>
                        <strong>Materi Tuntas!</strong> Progres belajarmu untuk topik ini sudah tersimpan di akun SIBACA.
                      </div>
                    <?php endif; ?>
                  </div>
                </div>
              <?php endif; ?>

              <div class="d-flex justify-content-between align-items-center mt-4 flex-wrap gap-2">
                <?php if ($prevMaterial !== null): ?>
                  <a href="<?= e(base_url('detail-materi.php?id=' . (int) $prevMaterial['id'])) ?>" class="btn btn-outline-secondary rounded-pill px-4">
                    <i class="bi bi-arrow-left me-1"></i> Topik <?= (int) $prevMaterial['urutan_topik'] ?>
                  </a>
                <?php else: ?>
                  <a href="<?= e(base_url('materi.php')) ?>" class="btn btn-outline-secondary rounded-pill px-4">
                    <i class="bi bi-arrow-left me-1"></i> Kembali ke Menu
                  </a>
                <?php endif; ?>

                <?php if ($nextMaterial !== null): ?>
                  <a href="<?= e(base_url('detail-materi.php?id=' . (int) $nextMaterial['id'])) ?>" class="btn btn-sibaca-yellow">
                    Lanjut ke Topik <?= (int) $nextMaterial['urutan_topik'] ?> <i class="bi bi-arrow-right ms-1"></i>
                  </a>
                <?php else: ?>
                  <a href="<?= e(base_url('sq3r.php')) ?>" class="btn btn-sibaca-yellow px-4">
                    Mulai Metode SQ3R <i class="bi bi-arrow-right ms-1"></i>
                  </a>
                <?php endif; ?>
              </div>
            </article>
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
  <script>
    (function () {
      const materialId = <?= (int) $material['id'] ?>;
      const statusBadge = document.getElementById('materialStatusBadge');
      const feedbackBox = document.getElementById('feedbackCekMateri');

      function markCompletedUI() {
        if (statusBadge) {
          statusBadge.className = 'badge bg-success-subtle text-success border border-success-subtle px-3 py-2 rounded-pill fw-bold';
          statusBadge.innerHTML = '<i class="bi bi-check-circle-fill me-1"></i> Selesai Dibaca';
        }
        const sideItem = document.querySelector(`[data-sidebar-material-id="${materialId}"]`);
        if (sideItem) {
          const icon = sideItem.querySelector('i.bi');
          if (icon) {
            icon.className = sideItem.classList.contains('active')
              ? 'bi bi-check-circle-fill text-white'
              : 'bi bi-check-circle-fill text-success';
          }
        }
      }

      async function submitMaterialForm(form, submitBtn, defaultBtnHtml) {
        if (submitBtn) {
          submitBtn.disabled = true;
          submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>Menyimpan...';
        }

        try {
          const formData = new FormData(form);
          const response = await fetch(form.getAttribute('action') || 'actions/material_progress.php', {
            method: 'POST',
            headers: {
              'Accept': 'application/json',
              'X-Requested-With': 'XMLHttpRequest',
              'X-CSRF-Token': window.SIBACA_CSRF_TOKEN || ''
            },
            body: formData,
            credentials: 'same-origin'
          });

          const payload = await response.json();
          if (!response.ok || !payload.ok) {
            throw new Error(payload.message || 'Gagal menyimpan jawaban.');
          }

          if (payload.passed) {
            markCompletedUI();
            window.SIBACA?.playSuccessChime?.();
            if (feedbackBox) {
              feedbackBox.className = 'mt-3 alert alert-success border-0 rounded-4 py-2 px-3 small';
              feedbackBox.innerHTML = '<i class="bi bi-check-circle-fill me-1"></i> <strong>Berhasil!</strong> ' + window.SIBACA.escapeHtml(payload.message);
            }
            window.SIBACA?.showSibacaToast('Materi Selesai!', payload.message, 'success');

            if (submitBtn && form.id === 'formCompleteMateri') {
              submitBtn.className = 'btn btn-sm btn-success rounded-pill px-4';
              submitBtn.innerHTML = '<i class="bi bi-check-circle-fill me-1"></i> Sudah Selesai Dibaca';
              submitBtn.disabled = true;
              return;
            }
          } else {
            if (feedbackBox) {
              feedbackBox.className = 'mt-3 alert alert-warning border-0 rounded-4 py-2 px-3 small';
              feedbackBox.innerHTML = '<i class="bi bi-lightbulb-fill text-warning me-1"></i> ' + window.SIBACA.escapeHtml(payload.message);
            }
            window.SIBACA?.showSibacaToast('Coba Lagi', payload.message, 'warning');
          }
        } catch (err) {
          const msg = err && err.message ? err.message : 'Gagal terhubung ke server.';
          if (feedbackBox) {
            feedbackBox.className = 'mt-3 alert alert-danger border-0 rounded-4 py-2 px-3 small';
            feedbackBox.innerHTML = '<i class="bi bi-exclamation-triangle-fill me-1"></i> ' + window.SIBACA.escapeHtml(msg);
          }
          window.SIBACA?.showSibacaToast('Perhatian', msg, 'warning');
        } finally {
          if (submitBtn && !(form.id === 'formCompleteMateri' && submitBtn.disabled && submitBtn.classList.contains('btn-success'))) {
            submitBtn.disabled = false;
            submitBtn.innerHTML = defaultBtnHtml;
          }
        }
      }

      const formQuiz = document.getElementById('formCekMateri');
      if (formQuiz) {
        const btnQuiz = document.getElementById('btnSubmitMiniQuiz');
        const originalQuizHtml = btnQuiz ? btnQuiz.innerHTML : '';
        formQuiz.addEventListener('submit', (e) => {
          e.preventDefault();
          const checked = formQuiz.querySelector('input[name="jawaban_pemahaman"]:checked');
          if (!checked) {
            if (feedbackBox) {
              feedbackBox.className = 'mt-3 alert alert-warning border-0 rounded-4 py-2 px-3 small';
              feedbackBox.innerHTML = '<i class="bi bi-exclamation-circle me-1"></i> Silakan pilih salah satu jawaban terlebih dahulu ya!';
            }
            const firstOpt = formQuiz.querySelector('input[name="jawaban_pemahaman"]');
            firstOpt?.focus();
            feedbackBox?.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            return;
          }
          submitMaterialForm(formQuiz, btnQuiz, originalQuizHtml);
        });
      }

      const formComplete = document.getElementById('formCompleteMateri');
      if (formComplete) {
        const btnDone = document.getElementById('btnMarkMateriDone');
        const originalDoneHtml = btnDone ? btnDone.innerHTML : '';
        formComplete.addEventListener('submit', (e) => {
          e.preventDefault();
          if (btnDone && btnDone.disabled) return;
          submitMaterialForm(formComplete, btnDone, originalDoneHtml);
        });
      }
    })();
  </script>
</body>
</html>
