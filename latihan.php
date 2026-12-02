<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$actor = require_role(['siswa', 'guru', 'admin']);
$activeNav = 'latihan';
$flash = get_flash();
$userId = (int) $actor['id'];

$rawSetId = trim((string) ($_GET['set_id'] ?? ''));
$rawKode = trim((string) ($_GET['kode'] ?? ''));
$isNewMode = (($_GET['mode'] ?? '') === 'new');
$rawAttemptId = !$isNewMode ? (filter_input(INPUT_GET, 'attempt_id', FILTER_VALIDATE_INT) ?: 0) : 0;

$allSets = [];
$activeSet = null;
$activeSetId = 0;
$questions = [];
$optionsByQuestion = [];
$reviewAttempt = null;
$reviewAnswersByQid = [];
$attemptHistory = [];
$attemptToken = null;
$isReviewMode = false;

try {
    $pdo = sibaca_db();

    $stmtAllSets = $pdo->prepare(
        "SELECT ps.id, ps.kode_paket, ps.material_id, ps.judul_paket, ps.deskripsi,
                m.judul_materi,
                (SELECT COUNT(*) FROM practice_questions pq WHERE pq.practice_set_id = ps.id) AS total_soal,
                (SELECT COUNT(*) FROM practice_attempts pa WHERE pa.practice_set_id = ps.id AND pa.user_id = :uid1) AS attempt_count,
                (SELECT MAX(pa2.skor_persen) FROM practice_attempts pa2 WHERE pa2.practice_set_id = ps.id AND pa2.user_id = :uid2) AS best_score
         FROM practice_sets ps
         LEFT JOIN materials m ON m.id = ps.material_id
         WHERE ps.status_publikasi = 'dipublikasikan'
         ORDER BY ps.id ASC"
    );
    $stmtAllSets->execute([
        ':uid1' => $userId,
        ':uid2' => $userId,
    ]);
    $allSets = $stmtAllSets->fetchAll();

    if ($rawAttemptId > 0) {
        $stmtAttempt = $pdo->prepare(
            "SELECT pa.id, pa.practice_set_id, pa.user_id, pa.jumlah_benar, pa.total_soal,
                    pa.skor_persen, pa.submitted_at
             FROM practice_attempts pa
             WHERE pa.id = :aid
             LIMIT 1"
        );
        $stmtAttempt->execute([':aid' => $rawAttemptId]);
        $attemptRow = $stmtAttempt->fetch();

        if ($attemptRow === false) {
            render_error_page(
                404,
                'Riwayat Latihan Tidak Ditemukan',
                'Hasil pengerjaan latihan yang diminta tidak ditemukan di basis data.',
                base_url('latihan.php')
            );
        }

        if ((int) $attemptRow['user_id'] !== $userId) {
            render_error_page(
                403,
                'Akses Ditolak',
                'Kamu hanya diperbolehkan melihat riwayat hasil latihan milikmu sendiri.',
                base_url('latihan.php')
            );
        }

        $reviewAttempt = $attemptRow;
        $isReviewMode = true;
    }

    if (!empty($allSets)) {
        if ($reviewAttempt !== null) {
            $targetSetId = (int) $reviewAttempt['practice_set_id'];
            foreach ($allSets as $s) {
                if ((int) $s['id'] === $targetSetId) {
                    $activeSet = $s;
                    break;
                }
            }
            if ($activeSet === null) {
                render_error_page(
                    404,
                    'Paket Latihan Tidak Tersedia',
                    'Paket latihan untuk riwayat tersebut belum dipublikasikan.',
                    base_url('latihan.php')
                );
            }
        } elseif ($rawSetId !== '') {
            if (!ctype_digit($rawSetId) || (int) $rawSetId <= 0) {
                render_error_page(
                    404,
                    'Paket Latihan Tidak Ditemukan',
                    'Identitas paket latihan yang dipilih tidak valid.',
                    base_url('latihan.php')
                );
            }
            $requestedSetId = (int) $rawSetId;
            foreach ($allSets as $s) {
                if ((int) $s['id'] === $requestedSetId) {
                    $activeSet = $s;
                    break;
                }
            }
            if ($activeSet === null) {
                render_error_page(
                    404,
                    'Paket Latihan Tidak Ditemukan',
                    'Paket latihan yang diminta tidak ditemukan atau belum dipublikasikan.',
                    base_url('latihan.php')
                );
            }
        } elseif ($rawKode !== '') {
            foreach ($allSets as $s) {
                if ((string) $s['kode_paket'] === $rawKode) {
                    $activeSet = $s;
                    break;
                }
            }
            if ($activeSet === null) {
                render_error_page(
                    404,
                    'Paket Latihan Tidak Ditemukan',
                    'Kode paket latihan yang diminta tidak ditemukan.',
                    base_url('latihan.php')
                );
            }
        } else {
            $activeSet = $allSets[0];
        }

        $activeSetId = (int) $activeSet['id'];

        // PENTING: Hanya ambil kolom pembahasan ketika halaman sedang dalam mode review attempt selesai
        if ($isReviewMode) {
            $stmtQuestions = $pdo->prepare(
                'SELECT id, urutan, kategori, teks_kutipan, pertanyaan, bobot_poin, pembahasan
                 FROM practice_questions
                 WHERE practice_set_id = :sid
                 ORDER BY urutan ASC, id ASC'
            );
        } else {
            $stmtQuestions = $pdo->prepare(
                'SELECT id, urutan, kategori, teks_kutipan, pertanyaan, bobot_poin
                 FROM practice_questions
                 WHERE practice_set_id = :sid
                 ORDER BY urutan ASC, id ASC'
            );
        }
        $stmtQuestions->execute([':sid' => $activeSetId]);
        $questions = $stmtQuestions->fetchAll();

        if (!empty($questions)) {
            $qIds = array_map(static fn(array $q): int => (int) $q['id'], $questions);
            $placeholders = implode(',', array_fill(0, count($qIds), '?'));
            // PENTING: Jangan pernah mengambil kolom is_correct di halaman latihan siswa
            $stmtOptions = $pdo->prepare(
                "SELECT id, question_id, kode_opsi, teks_opsi
                 FROM practice_options
                 WHERE question_id IN ({$placeholders})
                 ORDER BY question_id ASC, FIELD(kode_opsi, 'A', 'B', 'C', 'D')"
            );
            $stmtOptions->execute($qIds);
            foreach ($stmtOptions->fetchAll() as $opt) {
                $optionsByQuestion[(int) $opt['question_id']][] = $opt;
            }
        }

        if ($isReviewMode && $reviewAttempt !== null) {
            $stmtRevAns = $pdo->prepare(
                'SELECT question_id, selected_option_id, kode_opsi_dipilih, is_correct
                 FROM practice_answers
                 WHERE attempt_id = :aid'
            );
            $stmtRevAns->execute([':aid' => (int) $reviewAttempt['id']]);
            foreach ($stmtRevAns->fetchAll() as $ra) {
                $reviewAnswersByQid[(int) $ra['question_id']] = $ra;
            }
        } elseif (!empty($questions)) {
            if (!isset($_SESSION['_sibaca_practice_tokens']) || !is_array($_SESSION['_sibaca_practice_tokens'])) {
                $_SESSION['_sibaca_practice_tokens'] = [];
            }
            if (count($_SESSION['_sibaca_practice_tokens']) > 12) {
                $_SESSION['_sibaca_practice_tokens'] = array_slice($_SESSION['_sibaca_practice_tokens'], -8, null, true);
            }
            $attemptToken = bin2hex(random_bytes(16));
            $_SESSION['_sibaca_practice_tokens'][$attemptToken] = [
                'user_id'         => $userId,
                'practice_set_id' => $activeSetId,
                'started_at'      => time(),
                'consumed'        => false,
            ];
        }

        $stmtHistory = $pdo->prepare(
            'SELECT id, jumlah_benar, total_soal, skor_persen, submitted_at
             FROM practice_attempts
             WHERE practice_set_id = :sid AND user_id = :uid
             ORDER BY submitted_at DESC, id DESC
             LIMIT 15'
        );
        $stmtHistory->execute([
            ':sid' => $activeSetId,
            ':uid' => $userId,
        ]);
        $attemptHistory = $stmtHistory->fetchAll();
    }
} catch (Throwable $e) {
    error_log('[SIBACA Latihan] ' . $e->getMessage());
    render_error_page(
        500,
        'Gangguan Memuat Latihan',
        'Soal latihan belum dapat dimuat dari basis data. Silakan coba beberapa saat lagi.',
        base_url('dashboard.php')
    );
}

$totalSoal = count($questions);
$pageTitle = $activeSet !== null ? ($activeSet['judul_paket'] . ' - Latihan Soal SIBACA') : 'Latihan Soal Pemahaman - SIBACA';

$reviewScore = 0;
$reviewFeedback = '';
$reviewCorrectCount = 0;
$reviewTotalCount = $totalSoal;
if ($isReviewMode && $reviewAttempt !== null) {
    $reviewScore = (int) round((float) $reviewAttempt['skor_persen']);
    $reviewCorrectCount = (int) $reviewAttempt['jumlah_benar'];
    $reviewTotalCount = max(1, (int) $reviewAttempt['total_soal']);
    if ($reviewScore >= 80) {
        $reviewFeedback = 'Luar biasa! Pemahamanmu terhadap teks informasi sangat mendalam.';
    } elseif ($reviewScore >= 60) {
        $reviewFeedback = 'Bagus! Kamu sudah memahami konsep dasar dengan baik.';
    } else {
        $reviewFeedback = 'Terus semangat! Kamu bisa membaca ulang materi dan pembahasan di bawah.';
    }
}

$practiceClientConfig = json_encode([
    'setId'        => $activeSetId,
    'totalSoal'    => $totalSoal,
    'isReviewMode' => $isReviewMode,
    'submitUrl'    => base_url('actions/practice_submit.php'),
    'startUrl'     => base_url('actions/practice_start.php'),
    'latihanUrl'   => base_url('latihan.php?set_id=' . $activeSetId),
], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE);
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($pageTitle) ?></title>
  <meta name="description" content="Uji pemahamanmu tentang teks informasi dengan latihan soal interaktif, pembahasan lengkap, dan penilaian mandiri.">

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
          <li class="breadcrumb-item active" aria-current="page">Latihan Soal</li>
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

      <?php if ($activeSet === null): ?>
        <div class="sibaca-card p-5 text-center">
          <div class="fs-1 text-muted mb-2"><i class="bi bi-journal-check"></i></div>
          <h1 class="h4 fw-bold text-navy mb-2">Latihan Soal Belum Tersedia</h1>
          <p class="text-secondary small mb-4">Saat ini belum ada paket latihan yang dipublikasikan oleh guru.</p>
          <a href="<?= e(base_url('materi.php')) ?>" class="btn btn-sibaca-primary px-4">
            <i class="bi bi-book-half me-1"></i> Kembali ke Materi
          </a>
        </div>
      <?php else: ?>

        <!-- Header Card -->
        <div class="sibaca-header-card position-relative overflow-hidden mb-4">
          <div class="d-flex align-items-start align-items-sm-center flex-column flex-sm-row gap-3 gap-sm-4">
            <div class="sibaca-header-card-icon" style="background: #dcfce7; color: #059669;">
              <i class="bi bi-check2-square"></i>
            </div>
            <div>
              <h1 class="h2 fw-bold text-navy mb-1"><?= e($activeSet['judul_paket']) ?></h1>
              <p class="text-secondary mb-2" style="max-width: 580px;">
                <?= e($activeSet['deskripsi'] ?: 'Uji pemahaman membaca teks informasi dengan soal kuis interaktif. Dapatkan pembahasan langsung untuk mengukur kesiapan belajarmu!') ?>
              </p>
              <div class="d-flex flex-wrap align-items-center gap-2">
                <?php if (!empty($activeSet['material_id']) && !empty($activeSet['judul_materi'])): ?>
                  <a href="<?= e(base_url('detail-materi.php?id=' . (int) $activeSet['material_id'])) ?>" class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-3 py-1 text-decoration-none fw-semibold">
                    <i class="bi bi-book-half me-1"></i> Materi: <?= e($activeSet['judul_materi']) ?>
                  </a>
                <?php endif; ?>
                <?php if ((int) $activeSet['attempt_count'] > 0): ?>
                  <span id="practiceBestBadge" class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-3 py-1 fw-semibold">
                    <i class="bi bi-trophy-fill me-1"></i> Skor Terbaik: <?= (int) round((float) $activeSet['best_score']) ?> / 100 (<?= (int) $activeSet['attempt_count'] ?>x dikerjakan)
                  </span>
                <?php else: ?>
                  <span id="practiceBestBadge" class="badge bg-light text-secondary border rounded-pill px-3 py-1 fw-semibold">
                    <i class="bi bi-hourglass-split me-1"></i> Belum Dikerjakan
                  </span>
                <?php endif; ?>
              </div>
            </div>
          </div>

          <div class="mascot-tip-pill mt-0">
            <img src="<?= e(asset_url('assets/images/mascot.jpg')) ?>" alt="Maskot SIBACA" width="44" height="44">
            <div class="small fw-semibold text-navy">
              <span class="d-block"><?= $totalSoal ?> Soal Pilihan Ganda</span>
              <span class="text-muted fw-normal">Baca pelan-pelan, lalu cek pembahasannya!</span>
            </div>
          </div>
        </div>

        <?php if (count($allSets) > 1): ?>
          <div class="d-flex flex-wrap align-items-center gap-2 mb-4" aria-label="Pilih Paket Latihan">
            <span class="small fw-bold text-navy me-1"><i class="bi bi-collection me-1 text-primary"></i> Paket Latihan:</span>
            <?php foreach ($allSets as $pset): ?>
              <?php $isCurrentSet = ((int) $pset['id'] === $activeSetId); ?>
              <a href="<?= e(base_url('latihan.php?set_id=' . (int) $pset['id'])) ?>"
                 class="btn btn-sm rounded-pill px-3 <?= $isCurrentSet ? 'btn-primary fw-bold' : 'btn-outline-primary bg-white' ?>">
                <?= e($pset['judul_paket']) ?>
                <span class="badge <?= $isCurrentSet ? 'bg-white text-primary' : 'bg-primary-subtle text-primary' ?> ms-1 rounded-pill">
                  <?= (int) $pset['total_soal'] ?> Soal
                </span>
              </a>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>

        <!-- Score Banner (Hidden during fresh attempt, visible after submit or in review mode) -->
        <div id="quizResultBanner" class="sibaca-card p-4 mb-4 text-center<?= $isReviewMode ? '' : ' d-none' ?>">
          <div class="d-flex justify-content-center mb-2">
            <img src="<?= e(asset_url('assets/images/trophy.jpg')) ?>" alt="Trophy" style="width: 80px; height: 80px; object-fit: contain;">
          </div>
          <h2 class="h4 fw-bold text-navy mb-1" id="quizScoreText">
            <?= $isReviewMode ? 'Skor Kamu: ' . $reviewScore . ' / 100' : 'Skor Kamu: 0 / 100' ?>
          </h2>
          <p class="small fw-semibold text-primary mb-1" id="quizCorrectSummary">
            <?= $isReviewMode ? ($reviewCorrectCount . ' dari ' . $reviewTotalCount . ' soal dijawab benar') : '' ?>
          </p>
          <p class="text-muted small mb-3" id="quizFeedbackText">
            <?= $isReviewMode ? e($reviewFeedback) : '' ?>
          </p>
          <div class="d-flex justify-content-center flex-wrap gap-2">
            <button type="button" id="btnResetLatihan" class="btn btn-sm btn-outline-secondary rounded-pill px-3">
              <i class="bi bi-arrow-repeat me-1"></i> Ulangi Latihan
            </button>
            <a href="<?= e(base_url('game.php')) ?>" class="btn btn-sm btn-sibaca-yellow">
              Lanjut ke Game Edukasi <i class="bi bi-arrow-right ms-1"></i>
            </a>
          </div>
        </div>

        <?php if ($totalSoal === 0): ?>
          <div class="sibaca-card p-4 text-center mb-4">
            <p class="text-secondary mb-0">Belum ada soal aktif pada paket latihan ini.</p>
          </div>
        <?php else: ?>
          <!-- Quiz Form -->
          <form id="formLatihanSoal" action="<?= e(base_url('actions/practice_submit.php')) ?>" method="post" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="practice_set_id" value="<?= $activeSetId ?>">
            <input type="hidden" name="attempt_token" id="attemptTokenInput" value="<?= e($attemptToken ?? '') ?>">

            <?php foreach ($questions as $idx => $q): ?>
              <?php
                $qid = (int) $q['id'];
                $nomor = $idx + 1;
                $opts = $optionsByQuestion[$qid] ?? [];
                $ans = $reviewAnswersByQid[$qid] ?? null;
                $selectedOptId = ($ans !== null && $ans['selected_option_id'] !== null) ? (int) $ans['selected_option_id'] : 0;
                $isAnsCorrect = ($ans !== null && (int) $ans['is_correct'] === 1);
                $boxStyle = '';
                if ($isReviewMode) {
                    $boxStyle = $isAnsCorrect
                        ? 'border-color: #10b981; background-color: #f0fdf4;'
                        : 'border-color: #f59e0b; background-color: #fffbeb;';
                }
              ?>
              <article class="sibaca-card p-4 mb-3 question-box" data-question-id="<?= $qid ?>"<?= $boxStyle !== '' ? ' style="' . e($boxStyle) . '"' : '' ?>>
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
                  <div class="d-flex align-items-center gap-2">
                    <span class="badge bg-primary-subtle text-primary fw-bold">Soal <?= $nomor ?> dari <?= $totalSoal ?></span>
                    <span class="badge bg-light text-secondary border fw-normal"><?= e($q['kategori']) ?></span>
                  </div>
                  <span class="small text-muted">Bobot: <?= (int) $q['bobot_poin'] ?> poin</span>
                </div>

                <?php if (!empty($q['teks_kutipan'])): ?>
                  <p class="small fw-semibold text-muted mb-2">Bacalah kutipan berikut:</p>
                  <blockquote class="p-3 bg-light rounded-3 small text-secondary mb-3 fst-italic">
                    "<?= e($q['teks_kutipan']) ?>"
                  </blockquote>
                <?php endif; ?>

                <h2 class="h6 fw-bold text-navy mb-3">
                  <?= e($q['pertanyaan']) ?>
                </h2>

                <div class="d-flex flex-column gap-2 mb-3">
                  <?php foreach ($opts as $opt): ?>
                    <?php
                      $optId = (int) $opt['id'];
                      $kode = (string) $opt['kode_opsi'];
                      $inputId = 'lat_q' . $qid . '_' . $kode;
                      $isChecked = ($isReviewMode && $selectedOptId === $optId);
                    ?>
                    <label class="choice-card-option" for="<?= e($inputId) ?>">
                      <input type="radio"
                             name="answers[<?= $qid ?>]"
                             id="<?= e($inputId) ?>"
                             value="<?= $optId ?>"
                             <?= $isChecked ? 'checked' : '' ?>
                             <?= $isReviewMode ? 'disabled' : 'required' ?>>
                      <span class="choice-card-body py-2">
                        <span class="choice-radio-indicator"></span>
                        <span><?= e($kode) ?>. <?= e($opt['teks_opsi']) ?></span>
                      </span>
                    </label>
                  <?php endforeach; ?>
                </div>

                <?php if ($isReviewMode): ?>
                  <div class="explanation-box p-3 bg-light rounded-3 small">
                    <div class="mb-1">
                      <?php if ($isAnsCorrect): ?>
                        <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill me-1">
                          <i class="bi bi-check-circle-fill me-1"></i> Jawaban Benar
                        </span>
                      <?php elseif ($selectedOptId > 0): ?>
                        <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle rounded-pill me-1">
                          <i class="bi bi-exclamation-circle-fill me-1"></i> Jawaban Belum Tepat
                        </span>
                      <?php else: ?>
                        <span class="badge bg-secondary-subtle text-secondary border rounded-pill me-1">
                          <i class="bi bi-dash-circle me-1"></i> Tidak Dijawab
                        </span>
                      <?php endif; ?>
                    </div>
                    <strong><i class="bi bi-lightbulb-fill text-warning me-1"></i> Pembahasan:</strong>
                    <?= e($q['pembahasan']) ?>
                  </div>
                <?php endif; ?>
              </article>
            <?php endforeach; ?>

            <!-- Submit Button -->
            <div id="submitLatihanWrap" class="text-center pb-4<?= $isReviewMode ? ' d-none' : '' ?>">
              <button type="submit" id="btnSubmitLatihan" class="btn btn-sibaca-yellow px-4 px-sm-5 py-3 fs-6 w-100 w-sm-auto">
                <i class="bi bi-check2-circle me-2"></i> Periksa Jawaban &amp; Lihat Skor
              </button>
            </div>
          </form>
        <?php endif; ?>

        <!-- Riwayat Pengerjaan Latihan -->
        <section id="riwayatLatihanCard" class="sibaca-card p-4 mt-2 mb-4" aria-labelledby="riwayatHeading">
          <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
            <div>
              <h2 class="h5 fw-bold text-navy mb-0" id="riwayatHeading">
                <i class="bi bi-clock-history text-primary me-2"></i>Riwayat Pengerjaan Latihan
              </h2>
              <p class="small text-muted mb-0">Catatan skor dan pembahasan dari setiap percobaan latihan yang telah kamu selesaikan.</p>
            </div>
            <?php if ($isReviewMode): ?>
              <a href="<?= e(base_url('latihan.php?set_id=' . $activeSetId . '&mode=new')) ?>" class="btn btn-sm btn-sibaca-primary px-3">
                <i class="bi bi-play-fill me-1"></i> Kerjakan Ulang Sekarang
              </a>
            <?php endif; ?>
          </div>

          <div id="riwayatEmptyState" class="text-center py-3 text-muted small<?= !empty($attemptHistory) ? ' d-none' : '' ?>">
            Belum ada riwayat pengerjaan untuk paket latihan ini. Selesaikan soal di atas untuk melihat riwayat skor kamu!
          </div>

          <div id="riwayatTableWrap" class="table-responsive<?= empty($attemptHistory) ? ' d-none' : '' ?>">
            <table class="table table-hover align-middle mb-0 small">
              <thead class="table-light">
                <tr>
                  <th scope="col">Tanggal &amp; Waktu</th>
                  <th scope="col" class="text-center">Jawaban Benar</th>
                  <th scope="col" class="text-center">Skor</th>
                  <th scope="col" class="text-end">Pembahasan</th>
                </tr>
              </thead>
              <tbody id="riwayatLatihanBody">
                <?php foreach ($attemptHistory as $hist): ?>
                  <?php
                    $histId = (int) $hist['id'];
                    $histScore = (int) round((float) $hist['skor_persen']);
                    $isCurrentReview = ($reviewAttempt !== null && (int) $reviewAttempt['id'] === $histId);
                    $ts = strtotime((string) $hist['submitted_at']);
                    $formattedDate = $ts !== false ? date('d M Y, H:i', $ts) : (string) $hist['submitted_at'];
                    $scoreBadgeClass = $histScore >= 80
                        ? 'bg-success-subtle text-success border-success-subtle'
                        : ($histScore >= 60 ? 'bg-primary-subtle text-primary border-primary-subtle' : 'bg-warning-subtle text-warning-emphasis border-warning-subtle');
                  ?>
                  <tr class="<?= $isCurrentReview ? 'table-primary bg-opacity-25' : '' ?>" data-attempt-id="<?= $histId ?>">
                    <td class="fw-semibold text-navy">
                      <?= e($formattedDate) ?>
                      <?php if ($isCurrentReview): ?>
                        <span class="badge bg-primary ms-1">Sedang Dibuka</span>
                      <?php endif; ?>
                    </td>
                    <td class="text-center"><?= (int) $hist['jumlah_benar'] ?> / <?= (int) $hist['total_soal'] ?></td>
                    <td class="text-center">
                      <span class="badge <?= e($scoreBadgeClass) ?> border rounded-pill px-3 py-1 fw-bold">
                        <?= $histScore ?> / 100
                      </span>
                    </td>
                    <td class="text-end">
                      <a href="<?= e(base_url('latihan.php?set_id=' . $activeSetId . '&attempt_id=' . $histId)) ?>"
                         class="btn btn-sm <?= $isCurrentReview ? 'btn-primary disabled' : 'btn-outline-primary rounded-pill px-3' ?>">
                        <i class="bi bi-eye me-1"></i> <?= $isCurrentReview ? 'Ditampilkan' : 'Lihat Pembahasan' ?>
                      </a>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </section>

      <?php endif; ?>

    </div>
  </main>

  <?php require __DIR__ . '/includes/footer.php'; ?>

  <!-- Bootstrap 5 Bundle JS -->
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <!-- SIBACA Core JS -->
  <script src="<?= e(asset_url('assets/js/main.js')) ?>"></script>
  <script>
    (function () {
      const config = <?= $practiceClientConfig ?>;
      const form = document.getElementById('formLatihanSoal');
      const resultBanner = document.getElementById('quizResultBanner');
      const scoreText = document.getElementById('quizScoreText');
      const correctSummary = document.getElementById('quizCorrectSummary');
      const feedbackText = document.getElementById('quizFeedbackText');
      const btnSubmit = document.getElementById('btnSubmitLatihan');
      const submitWrap = document.getElementById('submitLatihanWrap');
      const btnReset = document.getElementById('btnResetLatihan');

      let isSubmitting = false;
      let isResetting = false;

      function getCsrfToken() {
        const csrfInput = form?.querySelector('input[name="csrf_token"]');
        return csrfInput?.value || window.SIBACA_CSRF_TOKEN || '';
      }

      function syncCsrfToken(nextToken) {
        if (!nextToken) return;
        window.SIBACA_CSRF_TOKEN = nextToken;
        document.querySelectorAll('input[name="csrf_token"]').forEach((el) => {
          el.value = nextToken;
        });
      }

      function buildExplanationElement(reviewItem) {
        const wrapper = document.createElement('div');
        wrapper.className = 'explanation-box p-3 bg-light rounded-3 small';

        const statusWrap = document.createElement('div');
        statusWrap.className = 'mb-1';

        const statusBadge = document.createElement('span');
        if (reviewItem.is_correct) {
          statusBadge.className = 'badge bg-success-subtle text-success border border-success-subtle rounded-pill me-1';
          statusBadge.innerHTML = '<i class="bi bi-check-circle-fill me-1"></i> ';
          statusBadge.appendChild(document.createTextNode('Jawaban Benar'));
        } else if (reviewItem.selected_option_id) {
          statusBadge.className = 'badge bg-warning-subtle text-warning-emphasis border border-warning-subtle rounded-pill me-1';
          statusBadge.innerHTML = '<i class="bi bi-exclamation-circle-fill me-1"></i> ';
          statusBadge.appendChild(document.createTextNode('Jawaban Belum Tepat'));
        } else {
          statusBadge.className = 'badge bg-secondary-subtle text-secondary border rounded-pill me-1';
          statusBadge.innerHTML = '<i class="bi bi-dash-circle me-1"></i> ';
          statusBadge.appendChild(document.createTextNode('Tidak Dijawab'));
        }
        statusWrap.appendChild(statusBadge);
        wrapper.appendChild(statusWrap);

        const strongLabel = document.createElement('strong');
        strongLabel.innerHTML = '<i class="bi bi-lightbulb-fill text-warning me-1"></i> Pembahasan: ';
        wrapper.appendChild(strongLabel);
        wrapper.appendChild(document.createTextNode(reviewItem.pembahasan || ''));

        return wrapper;
      }

      function prependHistoryRow(payload) {
        const emptyState = document.getElementById('riwayatEmptyState');
        const tableWrap = document.getElementById('riwayatTableWrap');
        const tbody = document.getElementById('riwayatLatihanBody');
        if (!tbody) return;

        if (emptyState) emptyState.classList.add('d-none');
        if (tableWrap) tableWrap.classList.remove('d-none');

        tbody.querySelectorAll('tr').forEach((tr) => {
          tr.classList.remove('table-primary', 'bg-opacity-25');
        });

        const tr = document.createElement('tr');
        tr.className = 'table-primary bg-opacity-25';
        tr.setAttribute('data-attempt-id', String(payload.attempt_id));

        const tdDate = document.createElement('td');
        tdDate.className = 'fw-semibold text-navy';
        tdDate.textContent = (payload.submitted_at || 'Baru saja') + ' ';
        const badgeNow = document.createElement('span');
        badgeNow.className = 'badge bg-primary ms-1';
        badgeNow.textContent = 'Sedang Dibuka';
        tdDate.appendChild(badgeNow);

        const tdCorrect = document.createElement('td');
        tdCorrect.className = 'text-center';
        tdCorrect.textContent = `${payload.jumlah_benar} / ${payload.total_soal}`;

        const tdScore = document.createElement('td');
        tdScore.className = 'text-center';
        const scoreBadge = document.createElement('span');
        const skor = Number(payload.skor_bulat || 0);
        const cls = skor >= 80
          ? 'bg-success-subtle text-success border-success-subtle'
          : (skor >= 60 ? 'bg-primary-subtle text-primary border-primary-subtle' : 'bg-warning-subtle text-warning-emphasis border-warning-subtle');
        scoreBadge.className = `badge ${cls} border rounded-pill px-3 py-1 fw-bold`;
        scoreBadge.textContent = `${skor} / 100`;
        tdScore.appendChild(scoreBadge);

        const tdAction = document.createElement('td');
        tdAction.className = 'text-end';
        const link = document.createElement('a');
        link.href = payload.attempt_url || config.latihanUrl;
        link.className = 'btn btn-sm btn-primary disabled';
        link.innerHTML = '<i class="bi bi-eye me-1"></i> ';
        link.appendChild(document.createTextNode('Ditampilkan'));
        tdAction.appendChild(link);

        tr.appendChild(tdDate);
        tr.appendChild(tdCorrect);
        tr.appendChild(tdScore);
        tr.appendChild(tdAction);
        tbody.prepend(tr);
      }

      form?.addEventListener('submit', async function (e) {
        e.preventDefault();
        if (config.isReviewMode || isSubmitting) return;

        const questions = document.querySelectorAll('.question-box');
        let firstUnanswered = null;

        questions.forEach((qBox) => {
          const qid = qBox.getAttribute('data-question-id');
          const selected = qBox.querySelector(`input[name="answers[${qid}]"]:checked`);
          if (!selected) {
            qBox.style.borderColor = '#f59e0b';
            qBox.style.backgroundColor = '#fffbeb';
            if (!firstUnanswered) firstUnanswered = qBox;
          } else {
            qBox.style.borderColor = '';
            qBox.style.backgroundColor = '';
          }
        });

        if (firstUnanswered) {
          firstUnanswered.scrollIntoView({ behavior: 'smooth', block: 'center' });
          firstUnanswered.querySelector('input[type="radio"]')?.focus({ preventScroll: true });
          window.SIBACA?.showSibacaToast?.(
            'Lengkapi Semua Soal',
            `Masih ada soal yang belum dijawab. Silakan pilih jawaban untuk semua ${config.totalSoal} soal.`,
            'warning'
          );
          return;
        }

        isSubmitting = true;
        const originalBtnHtml = btnSubmit ? btnSubmit.innerHTML : '';
        if (btnSubmit) {
          btnSubmit.disabled = true;
          btnSubmit.innerHTML = '<span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span> Memeriksa Jawaban...';
        }

        try {
          const formData = new FormData(form);
          const response = await fetch(config.submitUrl, {
            method: 'POST',
            headers: {
              'Accept': 'application/json',
              'X-CSRF-Token': getCsrfToken(),
              'X-Requested-With': 'XMLHttpRequest'
            },
            body: formData
          });

          const payload = await response.json().catch(() => null);
          if (payload && payload.csrf_token) {
            syncCsrfToken(payload.csrf_token);
          }

          if (!response.ok || !payload || !payload.ok) {
            const errMsg = (payload && payload.message) ? payload.message : 'Gagal mengirim jawaban latihan.';
            window.SIBACA?.showSibacaToast?.('Belum Tersimpan', errMsg, 'warning');
            if (btnSubmit) {
              btnSubmit.disabled = false;
              btnSubmit.innerHTML = originalBtnHtml;
            }
            isSubmitting = false;
            return;
          }

          const reviewMap = payload.review || {};
          questions.forEach((qBox) => {
            const qid = qBox.getAttribute('data-question-id');
            const rev = reviewMap[String(qid)];
            qBox.querySelectorAll('input[type="radio"]').forEach((inp) => {
              inp.disabled = true;
            });

            if (rev) {
              if (rev.is_correct) {
                qBox.style.borderColor = '#10b981';
                qBox.style.backgroundColor = '#f0fdf4';
              } else {
                qBox.style.borderColor = '#f59e0b';
                qBox.style.backgroundColor = '#fffbeb';
              }

              const existingExp = qBox.querySelector('.explanation-box');
              if (existingExp) existingExp.remove();
              qBox.appendChild(buildExplanationElement(rev));
            }
          });

          if (scoreText) scoreText.textContent = `Skor Kamu: ${payload.skor_bulat} / 100`;
          if (correctSummary) correctSummary.textContent = `${payload.jumlah_benar} dari ${payload.total_soal} soal dijawab benar`;
          if (feedbackText) feedbackText.textContent = payload.feedback || '';

          if (submitWrap) submitWrap.classList.add('d-none');
          if (resultBanner) {
            resultBanner.classList.remove('d-none');
            resultBanner.scrollIntoView({ behavior: 'smooth', block: 'center' });
          }

          if (payload.attempt_url && window.history && typeof window.history.replaceState === 'function') {
            window.history.replaceState(null, '', payload.attempt_url);
          }

          prependHistoryRow(payload);

          if (window.SIBACA_AUTH_USER && typeof payload.xp_total === 'number') {
            window.SIBACA_AUTH_USER.xp_total = payload.xp_total;
          }

          const xpNote = payload.xp_awarded > 0 ? ` (+${payload.xp_awarded} XP!)` : '';
          window.SIBACA?.playSuccessChime?.();
          window.SIBACA?.showSibacaToast?.(
            'Latihan Selesai',
            `Skor kamu: ${payload.skor_bulat} / 100${xpNote}. Simak pembahasannya!`,
            'success'
          );
        } catch (err) {
          window.SIBACA?.showSibacaToast?.('Gangguan Koneksi', 'Tidak dapat terhubung ke server. Periksa koneksi lalu coba lagi.', 'warning');
          if (btnSubmit) {
            btnSubmit.disabled = false;
            btnSubmit.innerHTML = originalBtnHtml;
          }
          isSubmitting = false;
        }
      });

      btnReset?.addEventListener('click', async function () {
        if (isResetting) return;
        isResetting = true;
        const origHtml = btnReset.innerHTML;
        btnReset.disabled = true;
        btnReset.innerHTML = '<span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span> Menyiapkan...';

        try {
          const body = new URLSearchParams();
          body.set('csrf_token', getCsrfToken());
          body.set('practice_set_id', String(config.setId));

          const response = await fetch(config.startUrl, {
            method: 'POST',
            headers: {
              'Accept': 'application/json',
              'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
              'X-CSRF-Token': getCsrfToken(),
              'X-Requested-With': 'XMLHttpRequest'
            },
            body: body.toString()
          });
          const payload = await response.json().catch(() => null);
          if (response.ok && payload && payload.ok && payload.redirect_url) {
            window.location.href = payload.redirect_url;
            return;
          }
          window.location.href = `${config.latihanUrl}&mode=new`;
        } catch (err) {
          btnReset.disabled = false;
          btnReset.innerHTML = origHtml;
          isResetting = false;
          window.location.href = `${config.latihanUrl}&mode=new`;
        }
      });
    })();
  </script>
</body>
</html>
