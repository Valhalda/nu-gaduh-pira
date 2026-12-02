<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$actor = require_login();
$activeNav = 'sq3r';
$flash = get_flash();
$userId = (int) $actor['id'];

$requestedActivityId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: 0;

$safeImagePath = static function (?string $path): string {
    $clean = sanitize_relative_path($path);
    if ($clean === null || !str_starts_with($clean, 'assets/images/')) {
        return 'assets/images/water-conservation.jpg';
    }
    return $clean;
};

try {
    $pdo = sibaca_db();

    // Ambil seluruh aktivitas SQ3R dipublikasikan beserta materi terkait & progres siswa
    $stmtAll = $pdo->prepare(
        "SELECT a.id, a.kode_aktivitas, a.material_id, a.judul_bacaan, a.teks_bacaan,
                a.gambar_ilustrasi, a.opsi_survey_json, a.opsi_review_json,
                m.judul_materi, m.kategori AS materi_kategori, m.deskripsi_singkat AS materi_deskripsi,
                COALESCE(mp.status, 'belum_mulai') AS materi_status,
                ss.id AS submission_id,
                COALESCE(ss.status, 'belum_mulai') AS submission_status,
                COALESCE(ss.tahap_terakhir, 1) AS tahap_terakhir,
                ss.submitted_at,
                ss.updated_at
         FROM sq3r_activities a
         LEFT JOIN materials m ON m.id = a.material_id
         LEFT JOIN material_progress mp ON mp.material_id = m.id AND mp.user_id = :uid_mp
         LEFT JOIN sq3r_submissions ss
           ON ss.id = (
               SELECT s2.id
               FROM sq3r_submissions s2
               WHERE s2.sq3r_activity_id = a.id AND s2.user_id = :uid_ss
               ORDER BY s2.id DESC
               LIMIT 1
           )
         WHERE a.status_publikasi = 'dipublikasikan'
         ORDER BY a.id ASC"
    );
    $stmtAll->execute([
        ':uid_mp' => $userId,
        ':uid_ss' => $userId,
    ]);
    $activities = $stmtAll->fetchAll();

    if (empty($activities)) {
        render_error_page(404, 'Aktivitas SQ3R Belum Tersedia', 'Belum ada bacaan aktivitas SQ3R yang dipublikasikan oleh guru.', base_url('sq3r.php'));
    }

    $activeActivity = null;
    if ($requestedActivityId > 0) {
        foreach ($activities as $actRow) {
            if ((int) $actRow['id'] === $requestedActivityId) {
                $activeActivity = $actRow;
                break;
            }
        }
        if ($activeActivity === null) {
            render_error_page(404, 'Aktivitas Tidak Ditemukan', 'Aktivitas SQ3R yang diminta tidak ditemukan atau belum dipublikasikan.', base_url('aktivitas-sq3r.php'));
        }
    } else {
        $activeActivity = $activities[0];
    }

    $stmtSub = $pdo->prepare(
        'SELECT id, sq3r_activity_id, user_id, judul_teks, tahap_terakhir,
                jawaban_survey, catatan_survey, pertanyaan_1, pertanyaan_2,
                kata_kunci, read_note, gagasan_utama, informasi_penting,
                penjelasan_siswa, jawaban_review_1, kesimpulan, status,
                submitted_at, updated_at
         FROM sq3r_submissions
         WHERE user_id = :uid AND sq3r_activity_id = :aid
         ORDER BY id DESC
         LIMIT 1'
    );
    $stmtSub->execute([
        ':uid' => $userId,
        ':aid' => (int) $activeActivity['id'],
    ]);
    $submission = $stmtSub->fetch() ?: null;
} catch (Throwable $e) {
    error_log('[SIBACA Aktivitas SQ3R] ' . $e->getMessage());
    render_error_page(500, 'Gangguan Memuat Aktivitas SQ3R', 'Aktivitas SQ3R belum dapat dimuat dari basis data.', base_url('sq3r.php'));
}

$isSubmitted = ($submission !== null && $submission['status'] === 'selesai');
$initialStep = $submission !== null ? max(1, min(5, (int) $submission['tahap_terakhir'])) : 1;
if ($isSubmitted) {
    $initialStep = 1; // Mulai dari langkah 1 saat meninjau jawaban yang sudah selesai
}

$defaultSurveyOptions = [
    'cara_membuat_air_bersih'  => 'Cara membuat air bersih',
    'pentingnya_menghemat_air' => 'Pentingnya menghemat air',
    'jenis_sumber_air'         => 'Jenis-jenis sumber air',
    'kegiatan_bermain_air'     => 'Kegiatan bermain dengan air',
];
$surveyOptions = json_decode((string) ($activeActivity['opsi_survey_json'] ?? ''), true);
if (!is_array($surveyOptions) || empty($surveyOptions)) {
    $surveyOptions = $defaultSurveyOptions;
}

$defaultReviewOptions = [
    'pentingnya_menghemat_air' => 'Pentingnya menghemat air',
    'cara_membuat_air_bersih'  => 'Cara membuat air bersih',
    'jenis_sumber_air'         => 'Jenis-jenis sumber air',
    'kegiatan_bermain_air'     => 'Kegiatan bermain dengan air',
];
$reviewOptions = json_decode((string) ($activeActivity['opsi_review_json'] ?? ''), true);
if (!is_array($reviewOptions) || empty($reviewOptions)) {
    $reviewOptions = $defaultReviewOptions;
}

$activeIllustration = $safeImagePath($activeActivity['gambar_ilustrasi'] ?? null);
$rawPassage = str_replace(["\r\n", "\r"], "\n", trim((string) $activeActivity['teks_bacaan']));
$passageParagraphs = array_values(array_filter(array_map('trim', preg_split('/\n+/', $rawPassage) ?: [])));

$disabledAttr = $isSubmitted ? ' disabled' : '';
$readonlyAttr = $isSubmitted ? ' readonly' : '';

$sq3rStateJson = json_encode([
    'activityId'  => (int) $activeActivity['id'],
    'initialStep' => $initialStep,
    'isSubmitted' => $isSubmitted,
    'saveUrl'     => base_url('actions/sq3r_save.php'),
    'redirectUrl' => base_url('e-lkpd.php'),
], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE);
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Aktivitas SQ3R Interaktif - <?= e($activeActivity['judul_bacaan']) ?> - SIBACA</title>
  <meta name="description" content="Lakukan 5 tahap membaca pemahaman SQ3R: Survey, Question, Read, Recite, dan Review secara langsung dan interaktif.">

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

      <!-- Daftar Aktivitas SQ3R dari Database -->
      <section class="sibaca-card p-3 p-md-4 mb-4" aria-label="Daftar Aktivitas SQ3R">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
          <div>
            <h2 class="h6 fw-bold text-navy mb-0">
              <i class="bi bi-collection-play-fill text-primary me-2"></i>Daftar Bacaan Aktivitas SQ3R
            </h2>
            <span class="small text-muted">Pilih teks bacaan untuk berlatih 5 tahap metode SQ3R</span>
          </div>
          <span class="badge bg-primary-subtle text-primary rounded-pill px-3 py-2 fw-bold">
            <?= count($activities) ?> Aktivitas Tersedia
          </span>
        </div>

        <div class="row g-3">
          <?php foreach ($activities as $actItem): ?>
            <?php
              $itemId = (int) $actItem['id'];
              $isSelected = ($itemId === (int) $activeActivity['id']);
              $st = (string) $actItem['submission_status'];
              $thumb = $safeImagePath($actItem['gambar_ilustrasi'] ?? null);
              $excerpt = mb_strimwidth(trim((string) $actItem['teks_bacaan']), 0, 115, '...');
            ?>
            <div class="col-md-6 col-lg-<?= count($activities) === 1 ? '12' : '6' ?>">
              <div class="p-3 rounded-4 border <?= $isSelected ? 'border-primary bg-primary-subtle bg-opacity-25' : 'bg-light' ?> d-flex align-items-center gap-3 flex-wrap flex-sm-nowrap h-100">
                <img
                  src="<?= e(asset_url($thumb)) ?>"
                  alt="<?= e($actItem['judul_bacaan']) ?>"
                  class="rounded-3 border flex-shrink-0"
                  style="width: 84px; height: 68px; object-fit: cover;"
                >
                <div class="flex-grow-1 min-w-0">
                  <div class="d-flex align-items-center flex-wrap gap-2 mb-1">
                    <?php if ($st === 'selesai'): ?>
                      <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill">
                        <i class="bi bi-check-circle-fill me-1"></i>Selesai
                      </span>
                    <?php elseif ($st === 'draft'): ?>
                      <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle rounded-pill">
                        <i class="bi bi-pencil-square me-1"></i>Draft (Tahap <?= (int) $actItem['tahap_terakhir'] ?>/5)
                      </span>
                    <?php else: ?>
                      <span class="badge bg-white text-secondary border rounded-pill">
                        <i class="bi bi-circle me-1"></i>Belum Mulai
                      </span>
                    <?php endif; ?>

                    <?php if (!empty($actItem['judul_materi'])): ?>
                      <a href="<?= e(base_url('detail-materi.php?id=' . (int) $actItem['material_id'])) ?>" class="badge bg-white text-primary border text-decoration-none rounded-pill">
                        <i class="bi bi-book me-1"></i><?= e($actItem['judul_materi']) ?>
                      </a>
                    <?php endif; ?>
                  </div>
                  <h3 class="fs-6 fw-bold text-navy mb-1"><?= e($actItem['judul_bacaan']) ?></h3>
                  <p class="small text-secondary mb-0"><?= e($excerpt) ?></p>
                </div>
                <div class="flex-shrink-0">
                  <?php if ($isSelected): ?>
                    <span class="badge bg-primary rounded-pill px-3 py-2 fw-semibold" aria-current="true">Sedang Dibuka</span>
                  <?php else: ?>
                    <a href="<?= e(base_url('aktivitas-sq3r.php?id=' . $itemId)) ?>" class="btn btn-sm btn-outline-primary rounded-pill px-3">
                      Buka
                    </a>
                  <?php endif; ?>
                </div>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      </section>

      <?php if ($isSubmitted): ?>
        <div class="alert alert-success border-0 rounded-4 shadow-sm p-3 p-md-4 mb-4 d-flex justify-content-between align-items-center flex-wrap gap-3">
          <div class="d-flex align-items-center gap-3">
            <i class="bi bi-patch-check-fill fs-2 text-success"></i>
            <div>
              <strong class="d-block">Aktivitas SQ3R Ini Sudah Dikumpulkan!</strong>
              <span class="small">
                Jawabanmu tersimpan permanen di basis data SIBACA
                <?php if (!empty($submission['submitted_at']) && ($subTs = strtotime((string) $submission['submitted_at'])) !== false): ?>
                  (dikumpulkan pada <?= e(date('d M Y, H:i', $subTs)) ?>)
                <?php endif; ?>.
                Kamu tetap dapat melihat kembali seluruh jawabanmu di bawah ini.
              </span>
            </div>
          </div>
          <a href="<?= e(base_url('e-lkpd.php')) ?>" class="btn btn-success rounded-pill px-4 fw-bold">
            Lanjut ke E-LKPD <i class="bi bi-arrow-right ms-1"></i>
          </a>
        </div>
      <?php endif; ?>

      <!-- Breadcrumbs & Top Navigation Bar -->
      <div class="d-flex justify-content-between align-items-center mb-2 flex-wrap gap-2">
        <a href="<?= e(base_url('sq3r.php')) ?>" class="text-secondary fw-semibold small text-decoration-none">
          <i class="bi bi-arrow-left me-1"></i> Kembali ke panduan SQ3R
        </a>
        <div class="d-flex align-items-center flex-wrap gap-2">
          <span id="sq3rSaveStatus" class="badge <?= $isSubmitted ? 'bg-success-subtle text-success' : ($submission !== null ? 'bg-info-subtle text-info-emphasis' : 'bg-white text-secondary') ?> border px-3 py-2 rounded-pill small fw-semibold">
            <?php if ($isSubmitted): ?>
              <i class="bi bi-lock-fill me-1"></i> Terkumpul (Hanya Baca)
            <?php elseif ($submission !== null): ?>
              <i class="bi bi-cloud-check-fill me-1"></i> Draft tersimpan di server
            <?php else: ?>
              <i class="bi bi-cloud-upload me-1"></i> Tersimpan otomatis ke server
            <?php endif; ?>
          </span>
          <div class="badge bg-light text-primary border px-3 py-2 rounded-pill fw-bold fs-6" id="stepCounter">
            <?= (int) $initialStep ?>/5
          </div>
        </div>
      </div>

      <!-- Step Wizard Progress Bar (Connected Nodes) -->
      <nav class="step-wizard-bar" aria-label="Tahapan SQ3R">
        <div class="step-wizard-node active" data-step="1" id="stepNode1" role="button" tabindex="0" aria-label="Tahap 1: Survey">
          <div class="step-node-bubble">1</div>
          <span class="step-node-label">Survey</span>
        </div>
        <div class="step-wizard-node" data-step="2" id="stepNode2" role="button" tabindex="0" aria-label="Tahap 2: Question">
          <div class="step-node-bubble">2</div>
          <span class="step-node-label">Question</span>
        </div>
        <div class="step-wizard-node" data-step="3" id="stepNode3" role="button" tabindex="0" aria-label="Tahap 3: Read">
          <div class="step-node-bubble">3</div>
          <span class="step-node-label">Read</span>
        </div>
        <div class="step-wizard-node" data-step="4" id="stepNode4" role="button" tabindex="0" aria-label="Tahap 4: Recite">
          <div class="step-node-bubble">4</div>
          <span class="step-node-label">Recite</span>
        </div>
        <div class="step-wizard-node" data-step="5" id="stepNode5" role="button" tabindex="0" aria-label="Tahap 5: Review">
          <div class="step-node-bubble">5</div>
          <span class="step-node-label">Review</span>
        </div>
      </nav>

      <!-- Main Form Container for SQ3R Activity -->
      <div id="sq3rActivityCard">
      <form id="formSq3rAktivitas" action="<?= e(base_url('actions/sq3r_save.php')) ?>" method="post" data-redirect="<?= e(base_url('e-lkpd.php')) ?>" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="sq3r_activity_id" id="hiddenSq3rActivityId" value="<?= (int) $activeActivity['id'] ?>">
        <input type="hidden" name="kode_aktivitas" value="<?= e($activeActivity['kode_aktivitas']) ?>">
        <input type="hidden" name="judul_bacaan" value="<?= e($activeActivity['judul_bacaan']) ?>">
        <input type="hidden" name="tahap_sq3r" id="hiddenTahapSq3r" value="<?= (int) $initialStep ?>">
        <input type="hidden" name="mode" id="hiddenSq3rMode" value="submit">

        <!-- ==========================================
             PANEL 1: SURVEY
             ========================================== -->
        <section class="sq3r-step-panel sibaca-card" data-step="1" id="panelSurvey" aria-labelledby="surveyHeading">
          <div class="d-inline-block bg-primary text-white rounded-pill px-3 py-1 small fw-bold mb-2">
            Misi 1 – Survey
          </div>
          <h1 id="surveyHeading" class="h3 fw-bold text-navy mb-1">Ayo kenali teks sebelum membacanya!</h1>
          <p class="text-secondary small mb-4">
            Perhatikan judul dan gambar berikut. Menurutmu, teks ini akan membahas tentang apa?
          </p>

          <div class="row g-4 align-items-center">
            <!-- Left Illustrated Card -->
            <div class="col-lg-6">
              <div class="p-4 bg-light rounded-4 border text-center">
                <h2 class="h5 fw-bold text-navy mb-3"><?= e($activeActivity['judul_bacaan']) ?></h2>
                <div class="position-relative overflow-hidden rounded-4 border shadow-sm">
                  <img src="<?= e(asset_url($activeIllustration)) ?>" alt="<?= e($activeActivity['judul_bacaan']) ?>" class="img-fluid w-100" style="max-height: 280px; object-fit: cover;">
                </div>
                <div class="small text-muted mt-2 fst-italic">
                  <i class="bi bi-info-circle me-1"></i> Perhatikan judul dan gambar ilustrasi bacaan di atas.
                </div>
              </div>
            </div>

            <!-- Right Question Options -->
            <div class="col-lg-6">
              <div class="p-4 bg-white rounded-4 border shadow-none">
                <h2 class="h6 fw-bold text-primary mb-3">
                  <i class="bi bi-patch-question-fill me-1"></i> Pilih jawaban yang paling sesuai!
                </h2>

                <?php
                  $savedSurvey = (string) ($submission['jawaban_survey'] ?? '');
                  $sIdx = 0;
                ?>
                <?php foreach ($surveyOptions as $optKey => $optLabel): ?>
                  <?php $sIdx++; ?>
                  <label class="choice-card-option" for="surveyOpt<?= $sIdx ?>">
                    <input
                      type="radio"
                      name="jawaban_survey"
                      id="surveyOpt<?= $sIdx ?>"
                      value="<?= e((string) $optKey) ?>"
                      <?= $savedSurvey === (string) $optKey ? 'checked' : '' ?>
                      <?= $sIdx === 1 ? 'required' : '' ?><?= $disabledAttr ?>
                    >
                    <span class="choice-card-body">
                      <span class="choice-radio-indicator"></span>
                      <span><?= e((string) $optLabel) ?></span>
                    </span>
                  </label>
                <?php endforeach; ?>

                <!-- Additional survey note (optional) -->
                <div class="mt-3">
                  <label for="catatan_survey" class="form-label-sibaca small">Catatan Awalmu (Opsional):</label>
                  <input
                    type="text"
                    class="form-control form-control-sibaca"
                    id="catatan_survey"
                    name="catatan_survey"
                    value="<?= e((string) ($submission['catatan_survey'] ?? '')) ?>"
                    placeholder="Contoh: Saya menduga teks ini membahas penghematan keran air..."<?= $readonlyAttr ?>
                  >
                </div>

                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mt-4">
                  <?php if (!$isSubmitted): ?>
                    <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-3" data-action="save-draft">
                      <i class="bi bi-cloud-arrow-up me-1"></i> Simpan Draft
                    </button>
                  <?php else: ?>
                    <span></span>
                  <?php endif; ?>
                  <button type="button" class="btn-sibaca-primary" data-action="next-step" id="btnSurveyNext">
                    <span>Lanjut ke Question</span>
                    <i class="bi bi-arrow-right"></i>
                  </button>
                </div>
              </div>
            </div>
          </div>
        </section>

        <!-- ==========================================
             PANEL 2: QUESTION
             ========================================== -->
        <section class="sq3r-step-panel sibaca-card d-none" data-step="2" id="panelQuestion" aria-labelledby="questionHeading">
          <div class="d-inline-block bg-success text-white rounded-pill px-3 py-1 small fw-bold mb-2">
            Misi 2 – Question
          </div>
          <h1 id="questionHeading" class="h3 fw-bold text-navy mb-1">Apa yang ingin kamu ketahui dari teks ini?</h1>
          <p class="text-secondary small mb-4">
            Tuliskan pertanyaan yang ingin kamu cari jawabannya saat membaca nanti!
          </p>

          <div class="row g-4">
            <div class="col-lg-8">
              <div class="p-4 bg-light rounded-4 border">

                <div class="mb-4">
                  <label for="pertanyaan_1" class="form-label-sibaca">
                    <span class="badge bg-primary me-2">1</span> Pertanyaan Pertama:
                  </label>
                  <input
                    type="text"
                    class="form-control form-control-sibaca"
                    id="pertanyaan_1"
                    name="pertanyaan_1"
                    value="<?= e((string) ($submission['pertanyaan_1'] ?? '')) ?>"
                    placeholder="Contoh: Mengapa kita harus menghemat air?"
                    required<?= $readonlyAttr ?>
                  >
                </div>

                <div class="mb-3">
                  <label for="pertanyaan_2" class="form-label-sibaca">
                    <span class="badge bg-primary me-2">2</span> Pertanyaan Kedua:
                  </label>
                  <input
                    type="text"
                    class="form-control form-control-sibaca"
                    id="pertanyaan_2"
                    name="pertanyaan_2"
                    value="<?= e((string) ($submission['pertanyaan_2'] ?? '')) ?>"
                    placeholder="Contoh: Apa akibat jika air digunakan secara berlebihan?"<?= $readonlyAttr ?>
                  >
                </div>

                <div class="mascot-tip-pill">
                  <img src="<?= e(asset_url('assets/images/mascot.jpg')) ?>" alt="Mascot Siswa">
                  <div>
                    <strong>Tips Cerdas:</strong> Pertanyaan yang baik akan membantumu lebih mudah memahami isi bacaan saat kamu mulai membaca!
                  </div>
                </div>

                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mt-4">
                  <button type="button" class="btn btn-outline-secondary rounded-pill px-4" data-action="prev-step">
                    <i class="bi bi-arrow-left me-1"></i> Kembali ke Survey
                  </button>
                  <div class="d-flex align-items-center gap-2">
                    <?php if (!$isSubmitted): ?>
                      <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-3" data-action="save-draft">
                        <i class="bi bi-cloud-arrow-up me-1"></i> Simpan Draft
                      </button>
                    <?php endif; ?>
                    <button type="button" class="btn-sibaca-primary" data-action="next-step" id="btnQuestionNext">
                      <span>Lanjut ke Read</span>
                      <i class="bi bi-arrow-right"></i>
                    </button>
                  </div>
                </div>

              </div>
            </div>

            <!-- Helpful Question Guide -->
            <div class="col-lg-4">
              <div class="sibaca-card p-4 border bg-white h-100">
                <h2 class="fs-6 fw-bold text-navy mb-3"><i class="bi bi-lightbulb-fill text-warning me-2"></i>Kata Tanya Bantuan (5W+1H):</h2>
                <ul class="list-unstyled small text-muted d-flex flex-column gap-2 mb-0">
                  <li class="p-2 bg-light rounded-3"><strong>Apa:</strong> Menanyakan fakta atau hal yang dibahas.</li>
                  <li class="p-2 bg-light rounded-3"><strong>Mengapa:</strong> Menanyakan alasan dan sebab-akibat penting.</li>
                  <li class="p-2 bg-light rounded-3"><strong>Bagaimana:</strong> Menanyakan cara atau langkah nyata.</li>
                  <li class="p-2 bg-light rounded-3"><strong>Siapa:</strong> Menanyakan pihak atau orang yang terlibat.</li>
                </ul>
              </div>
            </div>
          </div>
        </section>

        <!-- ==========================================
             PANEL 3: READ
             ========================================== -->
        <section class="sq3r-step-panel sibaca-card d-none" data-step="3" id="panelRead" aria-labelledby="readHeading">
          <div class="d-inline-block bg-warning text-dark rounded-pill px-3 py-1 small fw-bold mb-2">
            Misi 3 – Read
          </div>
          <h1 id="readHeading" class="h3 fw-bold text-navy mb-1">Baca teks berikut dengan teliti!</h1>
          <p class="text-secondary small mb-3">
            Gunakan matamu untuk membaca kalimat demi kalimat dan temukan jawaban dari pertanyaan yang telah kamu buat!
          </p>

          <!-- Reading Toolbar -->
          <div class="reading-toolbar mb-3">
            <button type="button" class="btn btn-sm btn-light border rounded-pill px-3 shadow-none" data-action="tts-read" data-target="#readingPassage">
              <i class="bi bi-volume-up-fill me-1"></i> Dengarkan teks
            </button>
            <button type="button" class="btn btn-sm btn-light border rounded-pill px-3 shadow-none" data-action="toggle-font-size" data-target="#readingPassage">
              <i class="bi bi-zoom-in me-1"></i> Perbesar teks
            </button>
          </div>

          <!-- Reading Passage -->
          <article class="reading-text-panel shadow-sm mb-4" id="readingPassage">
            <h2 class="h4 fw-bold text-navy text-center mb-4"><?= e($activeActivity['judul_bacaan']) ?></h2>
            <?php foreach ($passageParagraphs as $para): ?>
              <p><?= nl2br(e($para)) ?></p>
            <?php endforeach; ?>
          </article>

          <!-- Key terms highlight / Keyword finder -->
          <div class="mb-4 p-3 bg-light rounded-4 border">
            <label for="kata_kunci" class="form-label-sibaca small mb-1">
              <i class="bi bi-tags-fill text-primary me-1"></i> Kata Kunci Penting yang Kamu Temukan:
            </label>
            <input
              type="text"
              class="form-control form-control-sibaca"
              id="kata_kunci"
              name="kata_kunci"
              value="<?= e((string) ($submission['kata_kunci'] ?? '')) ?>"
              placeholder="Contoh: air bersih, menghemat air, keran, sumber daya alam"<?= $readonlyAttr ?>
            >
          </div>

          <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mt-4">
            <button type="button" class="btn btn-outline-secondary rounded-pill px-4" data-action="prev-step">
              <i class="bi bi-arrow-left me-1"></i> Kembali ke Question
            </button>
            <div class="d-flex align-items-center gap-2">
              <?php if (!$isSubmitted): ?>
                <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-3" data-action="save-draft">
                  <i class="bi bi-cloud-arrow-up me-1"></i> Simpan Draft
                </button>
              <?php endif; ?>
              <button type="button" class="btn-sibaca-primary" data-action="next-step" id="btnReadNext">
                <span>Lanjut ke Recite</span>
                <i class="bi bi-arrow-right"></i>
              </button>
            </div>
          </div>
        </section>

        <!-- ==========================================
             PANEL 4: RECITE
             ========================================== -->
        <section class="sq3r-step-panel sibaca-card d-none" data-step="4" id="panelRecite" aria-labelledby="reciteHeading">
          <div class="d-inline-block text-white rounded-pill px-3 py-1 small fw-bold mb-2" style="background-color: #8b5cf6;">
            Misi 4 – Recite
          </div>
          <h1 id="reciteHeading" class="h3 fw-bold text-navy mb-1">Sekarang, ceritakan kembali apa yang kamu pahami!</h1>
          <p class="text-secondary small mb-4">
            Tuliskan jawabanmu dengan bahasa sendiri tanpa perlu mencontek kata perkata secara persis.
          </p>

          <div class="p-4 bg-light rounded-4 border mb-4">
            <!-- Question 1 -->
            <div class="mb-4">
              <label for="gagasan_utama" class="form-label-sibaca">
                1. Apa gagasan utama dari teks tersebut?
              </label>
              <textarea
                class="form-control form-control-sibaca"
                id="gagasan_utama"
                name="gagasan_utama"
                rows="3"
                placeholder="Tulis jawaban di sini..."
                required<?= $readonlyAttr ?>
              ><?= e((string) ($submission['gagasan_utama'] ?? '')) ?></textarea>
            </div>

            <!-- Question 2 -->
            <div class="mb-4">
              <label for="informasi_penting" class="form-label-sibaca">
                2. Sebutkan 2 informasi penting yang kamu temukan!
              </label>
              <textarea
                class="form-control form-control-sibaca"
                id="informasi_penting"
                name="informasi_penting"
                rows="3"
                placeholder="Tulis jawaban di sini..."<?= $readonlyAttr ?>
              ><?= e((string) ($submission['informasi_penting'] ?? '')) ?></textarea>
            </div>

            <!-- Question 3 -->
            <div class="mb-3">
              <label for="penjelasan_siswa" class="form-label-sibaca">
                3. Jelaskan kembali isi teks dengan bahasamu sendiri!
              </label>
              <textarea
                class="form-control form-control-sibaca"
                id="penjelasan_siswa"
                name="penjelasan_siswa"
                rows="3"
                placeholder="Tulis jawaban di sini..."<?= $readonlyAttr ?>
              ><?= e((string) ($submission['penjelasan_siswa'] ?? '')) ?></textarea>
            </div>

            <!-- Mascot Pill Encouragement -->
            <div class="mascot-tip-pill">
              <img src="<?= e(asset_url('assets/images/mascot.jpg')) ?>" alt="Mascot Siswa">
              <div>
                <strong>Kamu hebat!</strong> Setiap jawabanmu adalah bentuk pemahaman yang berharga!
              </div>
            </div>
          </div>

          <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mt-4">
            <button type="button" class="btn btn-outline-secondary rounded-pill px-4" data-action="prev-step">
              <i class="bi bi-arrow-left me-1"></i> Kembali ke Read
            </button>
            <div class="d-flex align-items-center gap-2">
              <?php if (!$isSubmitted): ?>
                <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-3" data-action="save-draft">
                  <i class="bi bi-cloud-arrow-up me-1"></i> Simpan Draft
                </button>
              <?php endif; ?>
              <button type="button" class="btn-sibaca-primary" data-action="next-step" id="btnReciteNext">
                <span>Lanjut ke Review</span>
                <i class="bi bi-arrow-right"></i>
              </button>
            </div>
          </div>
        </section>

        <!-- ==========================================
             PANEL 5: REVIEW
             ========================================== -->
        <section class="sq3r-step-panel sibaca-card d-none" data-step="5" id="panelReview" aria-labelledby="reviewHeading">
          <div class="d-inline-block text-white rounded-pill px-3 py-1 small fw-bold mb-2" style="background-color: #f43f5e;">
            Misi 5 – Review
          </div>
          <h1 id="reviewHeading" class="h3 fw-bold text-navy mb-1">Yuk, periksa kembali pemahamanmu!</h1>
          <p class="text-secondary small mb-4">
            Jawab pertanyaan evaluasi kilat untuk memastikan semua pemahamanmu sudah kokoh.
          </p>

          <div class="row g-4 align-items-stretch">
            <!-- Left Review Form -->
            <div class="col-lg-7">
              <div class="p-4 bg-light rounded-4 border h-100 d-flex flex-column justify-content-between">
                <div>
                  <!-- Review Q1 -->
                  <div class="mb-4">
                    <label class="form-label-sibaca mb-2">1. Gagasan utama teks tersebut adalah ...</label>

                    <?php
                      $savedReview = (string) ($submission['jawaban_review_1'] ?? '');
                      $rIdx = 0;
                    ?>
                    <?php foreach ($reviewOptions as $optKey => $optLabel): ?>
                      <?php $rIdx++; ?>
                      <label class="choice-card-option" for="reviewOpt<?= $rIdx ?>">
                        <input
                          type="radio"
                          name="jawaban_review_1"
                          id="reviewOpt<?= $rIdx ?>"
                          value="<?= e((string) $optKey) ?>"
                          <?= $savedReview === (string) $optKey ? 'checked' : '' ?>
                          <?= $rIdx === 1 ? 'required' : '' ?><?= $disabledAttr ?>
                        >
                        <span class="choice-card-body py-2">
                          <span class="choice-radio-indicator"></span>
                          <span><?= e((string) $optLabel) ?></span>
                        </span>
                      </label>
                    <?php endforeach; ?>
                  </div>

                  <!-- Review Q2 -->
                  <div class="mb-3">
                    <label for="kesimpulan" class="form-label-sibaca">2. Tuliskan kesimpulan dari teks tersebut!</label>
                    <textarea
                      class="form-control form-control-sibaca"
                      id="kesimpulan"
                      name="kesimpulan"
                      rows="3"
                      placeholder="Tulis kesimpulanmu di sini..."
                      required<?= $readonlyAttr ?>
                    ><?= e((string) ($submission['kesimpulan'] ?? '')) ?></textarea>
                  </div>
                </div>

                <!-- Star tip badge -->
                <div class="p-3 bg-warning-subtle border border-warning rounded-4 d-flex align-items-center gap-2 text-warning-emphasis fw-bold small mt-3">
                  <i class="bi bi-star-fill text-warning fs-5"></i>
                  <span>Hebat! Kamu sudah menyelesaikan pembelajaran SQ3R!</span>
                </div>
              </div>
            </div>

            <!-- Right Completion Card -->
            <div class="col-lg-5">
              <div class="p-4 bg-white rounded-4 border text-center h-100 d-flex flex-column align-items-center justify-content-center shadow-sm">

                <div class="mb-3">
                  <img src="<?= e(asset_url('assets/images/trophy.jpg')) ?>" alt="Piala Prestasi Emas" class="img-fluid" style="width: 140px; height: 140px; object-fit: contain;">
                </div>

                <h2 class="h5 fw-bold text-navy mb-2">Kamu sudah sampai di tahap akhir SQ3R!</h2>
                <p class="text-secondary small mb-4">
                  Terus asah kemampuan membacamu, ya!
                </p>

                <?php if ($isSubmitted): ?>
                  <a href="<?= e(base_url('e-lkpd.php')) ?>" class="btn btn-success rounded-pill px-4 py-2 fw-bold text-white shadow-sm w-100" style="background-color: #10b981; border-color: #10b981;">
                    <span>Sudah Dikumpulkan &amp; Lanjut ke E-LKPD</span>
                    <i class="bi bi-arrow-right ms-2"></i>
                  </a>
                <?php else: ?>
                  <button type="submit" id="btnFinalFinish" class="btn btn-success rounded-pill px-4 py-2 fw-bold text-white shadow-sm w-100" style="background-color: #10b981; border-color: #10b981;">
                    <span>Selesai &amp; Lanjut ke E-LKPD</span>
                    <i class="bi bi-arrow-right ms-2"></i>
                  </button>
                <?php endif; ?>

                <div class="small text-muted mt-3">
                  <i class="bi bi-check2-circle text-success me-1"></i> Catatan SQ3R-mu tersimpan otomatis di akun belajarmu.
                </div>
              </div>
            </div>
          </div>

          <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mt-4">
            <button type="button" class="btn btn-outline-secondary rounded-pill px-4" data-action="prev-step">
              <i class="bi bi-arrow-left me-1"></i> Kembali ke Recite
            </button>
            <?php if (!$isSubmitted): ?>
              <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-3" data-action="save-draft">
                <i class="bi bi-cloud-arrow-up me-1"></i> Simpan Draft
              </button>
            <?php endif; ?>
          </div>
        </section>

      </form>
      </div>

      <!-- Bottom Breadcrumbs Reference -->
      <div class="mt-4 text-center small text-muted">
        <span>Beranda</span> &gt; <span>SQ3R</span> &gt; <strong class="text-navy">Aktivitas Membaca Pemahaman</strong>
      </div>

    </div>
  </main>

  <?php require __DIR__ . '/includes/footer.php'; ?>

  <script>
    window.SIBACA_SQ3R_STATE = <?= $sq3rStateJson ?>;
  </script>
  <!-- Bootstrap 5 Bundle JS -->
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <!-- SIBACA Core JS -->
  <script src="<?= e(asset_url('assets/js/main.js')) ?>"></script>
  <!-- SQ3R Interactive Wizard JS -->
  <script src="<?= e(asset_url('assets/js/sq3r-activity.js')) ?>"></script>
</body>
</html>
