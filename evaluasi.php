<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/evaluation_service.php';

$actor = require_role(['siswa', 'guru', 'admin']);
$activeNav = 'evaluasi';
$flash = get_flash();
$userId = (int) $actor['id'];

$rawEvalId = filter_input(INPUT_GET, 'eval_id', FILTER_VALIDATE_INT) ?: 0;
$rawKode = trim((string) ($_GET['kode'] ?? ''));
$rawSessionId = filter_input(INPUT_GET, 'session_id', FILTER_VALIDATE_INT) ?: 0;

$allEvaluations = [];
$activeEval = null;
$activeSession = null;
$questions = [];
$savedAnswers = [];
$evalHistory = [];
$autoClosedIds = [];

try {
    $pdo = sibaca_db();

    // Tutup otomatis sesi berlangsung milik user yang batas waktunya sudah lewat di server MySQL
    $autoClosedIds = sibaca_auto_close_expired_sessions($pdo, $userId);

    // Jika parameter session_id diberikan secara eksplisit, verifikasi kepemilikan & statusnya
    $requestedSessionEvalId = 0;
    if ($rawSessionId > 0) {
        $stmtReqSes = $pdo->prepare(
            'SELECT id, evaluation_id, user_id, status_sesi
             FROM evaluation_sessions
             WHERE id = :sid
             LIMIT 1'
        );
        $stmtReqSes->execute([':sid' => $rawSessionId]);
        $reqSesRow = $stmtReqSes->fetch();

        if ($reqSesRow === false) {
            render_error_page(
                404,
                'Sesi Evaluasi Tidak Ditemukan',
                'Sesi evaluasi yang diminta tidak ditemukan di basis data.',
                base_url('evaluasi.php')
            );
        }

        if ((int) $reqSesRow['user_id'] !== $userId) {
            render_error_page(
                403,
                'Akses Ditolak',
                'Kamu tidak memiliki izin untuk mengakses sesi evaluasi milik pengguna lain.',
                base_url('evaluasi.php')
            );
        }

        if (in_array((string) $reqSesRow['status_sesi'], ['selesai', 'waktu_habis'], true)) {
            set_flash(
                (string) $reqSesRow['status_sesi'] === 'waktu_habis' ? 'warning' : 'info',
                'Sesi Evaluasi Telah Selesai',
                'Sesi tersebut sudah dikumpulkan. Menampilkan laporan hasil evaluasimu.'
            );
            redirect('hasil-evaluasi.php?session_id=' . $rawSessionId);
        }

        $requestedSessionEvalId = (int) $reqSesRow['evaluation_id'];
    }

    // Ambil seluruh evaluasi dipublikasikan beserta ringkasan progres user
    $stmtList = $pdo->prepare(
        "SELECT e.id, e.kode_evaluasi, e.material_id, e.judul_evaluasi, e.tipe_evaluasi,
                e.judul_bacaan, e.teks_stimulus, e.durasi_menit, e.kkm,
                m.judul_materi,
                (SELECT COUNT(*) FROM evaluation_questions eq WHERE eq.evaluation_id = e.id) AS total_soal,
                (SELECT COUNT(*) FROM evaluation_sessions es1
                 WHERE es1.evaluation_id = e.id AND es1.user_id = :uid1 AND es1.status_sesi IN ('selesai', 'waktu_habis')) AS finished_count,
                (SELECT MAX(es2.skor_akhir) FROM evaluation_sessions es2
                 WHERE es2.evaluation_id = e.id AND es2.user_id = :uid2 AND es2.status_sesi IN ('selesai', 'waktu_habis')) AS best_score,
                (SELECT es3.id FROM evaluation_sessions es3
                 WHERE es3.evaluation_id = e.id AND es3.user_id = :uid3 AND es3.status_sesi = 'berlangsung'
                 ORDER BY es3.id DESC LIMIT 1) AS active_session_id
         FROM evaluations e
         LEFT JOIN materials m ON m.id = e.material_id
         WHERE e.status_publikasi = 'dipublikasikan'
         ORDER BY e.id ASC"
    );
    $stmtList->execute([
        ':uid1' => $userId,
        ':uid2' => $userId,
        ':uid3' => $userId,
    ]);
    $allEvaluations = $stmtList->fetchAll();

    if (!empty($allEvaluations)) {
        if ($requestedSessionEvalId > 0) {
            foreach ($allEvaluations as $ev) {
                if ((int) $ev['id'] === $requestedSessionEvalId) {
                    $activeEval = $ev;
                    break;
                }
            }
        } elseif ($rawEvalId > 0) {
            foreach ($allEvaluations as $ev) {
                if ((int) $ev['id'] === $rawEvalId) {
                    $activeEval = $ev;
                    break;
                }
            }
            if ($activeEval === null) {
                render_error_page(
                    404,
                    'Evaluasi Tidak Ditemukan',
                    'Paket evaluasi yang diminta tidak ditemukan atau belum dipublikasikan.',
                    base_url('evaluasi.php')
                );
            }
        } elseif ($rawKode !== '') {
            foreach ($allEvaluations as $ev) {
                if ((string) $ev['kode_evaluasi'] === $rawKode) {
                    $activeEval = $ev;
                    break;
                }
            }
            if ($activeEval === null) {
                render_error_page(
                    404,
                    'Evaluasi Tidak Ditemukan',
                    'Kode evaluasi yang diminta tidak ditemukan atau belum dipublikasikan.',
                    base_url('evaluasi.php')
                );
            }
        } else {
            $activeEval = $allEvaluations[0];
        }
    }

    if ($activeEval !== null) {
        $activeEvalId = (int) $activeEval['id'];

        // Cek apakah user memiliki sesi yang sedang berlangsung untuk evaluasi terpilih
        $stmtActive = $pdo->prepare(
            "SELECT id, evaluation_id, user_id, status_sesi, started_at, expires_at,
                    GREATEST(0, TIMESTAMPDIFF(SECOND, NOW(), expires_at)) AS remaining_seconds
             FROM evaluation_sessions
             WHERE evaluation_id = :eid AND user_id = :uid AND status_sesi = 'berlangsung'
             ORDER BY id DESC
             LIMIT 1"
        );
        $stmtActive->execute([
            ':eid' => $activeEvalId,
            ':uid' => $userId,
        ]);
        $activeRow = $stmtActive->fetch();

        if ($activeRow !== false && (int) $activeRow['remaining_seconds'] > 0) {
            $activeSession = $activeRow;
            $qData = sibaca_get_active_evaluation_questions($pdo, $activeEvalId, (int) $activeSession['id']);
            $questions = $qData['questions'];
            $savedAnswers = $qData['saved_answers'];
        }

        // Ambil riwayat sesi evaluasi yang telah selesai milik user
        $stmtHistory = $pdo->prepare(
            "SELECT es.id, es.evaluation_id, es.status_sesi, es.started_at, es.submitted_at, es.timed_out,
                    es.jumlah_benar_pg, es.total_soal_pg, es.skor_akhir, es.kategori_nilai, es.predikat, es.status_tuntas,
                    e.judul_evaluasi
             FROM evaluation_sessions es
             INNER JOIN evaluations e ON e.id = es.evaluation_id
             WHERE es.user_id = :uid AND es.status_sesi IN ('selesai', 'waktu_habis')
             ORDER BY es.submitted_at DESC, es.id DESC
             LIMIT 15"
        );
        $stmtHistory->execute([':uid' => $userId]);
        $evalHistory = $stmtHistory->fetchAll();
    }
} catch (Throwable $e) {
    error_log('[SIBACA Evaluasi Page] ' . $e->getMessage());
    $flash = [
        'type'    => 'danger',
        'title'   => 'Gangguan Koneksi Basis Data',
        'message' => 'Tidak dapat memuat data evaluasi dari MySQL saat ini.',
    ];
}

$isExamActive = ($activeEval !== null && $activeSession !== null);
$remainingSeconds = $isExamActive ? max(0, (int) $activeSession['remaining_seconds']) : ($activeEval !== null ? ((int) $activeEval['durasi_menit'] * 60) : 1200);
$initTimerText = sprintf('%02d:%02d', intdiv($remainingSeconds, 60), $remainingSeconds % 60);

// Siapkan paragraf bacaan stimulus yang rapi & aman dari HTML injection
$stimulusParagraphs = [];
if ($activeEval !== null && trim((string) $activeEval['teks_stimulus']) !== '') {
    $rawStimulus = trim((string) $activeEval['teks_stimulus']);
    $splitByTag = preg_split('/(?=\[Paragraf\s*\d+\])/i', $rawStimulus, -1, PREG_SPLIT_NO_EMPTY);
    if (is_array($splitByTag) && count($splitByTag) > 1) {
        $stimulusParagraphs = array_values(array_filter(array_map('trim', $splitByTag), static fn(string $p): bool => $p !== ''));
    } else {
        $splitByLine = preg_split('/\r?\n+/', $rawStimulus, -1, PREG_SPLIT_NO_EMPTY);
        $stimulusParagraphs = is_array($splitByLine) ? array_values(array_filter(array_map('trim', $splitByLine), static fn(string $p): bool => $p !== '')) : [$rawStimulus];
    }
}

$evalConfigJson = json_encode([
    'sessionId'        => $isExamActive ? (int) $activeSession['id'] : 0,
    'evalId'           => $activeEval !== null ? (int) $activeEval['id'] : 0,
    'remainingSeconds' => $remainingSeconds,
    'totalSoal'        => count($questions),
    'submitUrl'        => base_url('actions/evaluation_submit.php'),
    'startUrl'         => base_url('actions/evaluation_start.php'),
    'resultUrl'        => $isExamActive ? base_url('hasil-evaluasi.php?session_id=' . (int) $activeSession['id']) : base_url('hasil-evaluasi.php'),
], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE);
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Evaluasi Akhir Pemahaman Membaca - SIBACA</title>
  <meta name="description" content="Uji kemampuan membaca pemahaman teks informasi dengan evaluasi terstruktur, pengatur waktu server, dan analisis hasil belajar.">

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
          <li class="breadcrumb-item active" aria-current="page">Evaluasi</li>
        </ol>
      </nav>

      <?php if ($flash !== null): ?>
        <div class="alert alert-<?= e((string) ($flash['type'] ?? 'info')) ?> border-0 shadow-sm rounded-4 mb-4" role="alert">
          <strong class="d-block"><?= e((string) ($flash['title'] ?? 'Pemberitahuan')) ?></strong>
          <span class="small"><?= e((string) ($flash['message'] ?? '')) ?></span>
        </div>
      <?php endif; ?>

      <?php if (!empty($autoClosedIds)): ?>
        <?php $lastClosedId = (int) end($autoClosedIds); ?>
        <div class="alert alert-warning border-0 shadow-sm rounded-4 mb-4 d-flex justify-content-between align-items-center flex-wrap gap-2" role="alert">
          <div>
            <strong class="d-block"><i class="bi bi-alarm-fill me-1"></i> Sesi Evaluasi Sebelumnya Telah Berakhir</strong>
            <span class="small">Batas waktu pengerjaan telah habis di server, sehingga jawabanmu yang tersimpan otomatis dinilai.</span>
          </div>
          <a href="<?= e(base_url('hasil-evaluasi.php?session_id=' . $lastClosedId)) ?>" class="btn btn-sm btn-warning fw-semibold rounded-pill px-3">
            <i class="bi bi-award me-1"></i> Lihat Hasil Otomatis
          </a>
        </div>
      <?php endif; ?>

      <!-- Header Card with Timer -->
      <div class="sibaca-header-card position-relative overflow-hidden mb-4">
        <div class="d-flex align-items-start align-items-sm-center flex-column flex-sm-row gap-3 gap-sm-4">
          <div class="sibaca-header-card-icon" style="background: #ffedd5; color: #ea580c;">
            <i class="bi bi-award-fill"></i>
          </div>
          <div>
            <h1 class="h2 fw-bold text-navy mb-1">
              <?= $activeEval !== null ? e((string) $activeEval['judul_evaluasi']) : 'Evaluasi Akhir Literasi' ?>
            </h1>
            <p class="text-secondary small mb-0" style="max-width: 540px;">
              Uji kemampuan membaca pemahaman teks informasi secara mandiri. Kerjakan soal dengan teliti sebelum waktu habis.
            </p>
          </div>
        </div>

        <!-- Timer Badge -->
        <div class="d-flex align-items-center gap-2 bg-light p-3 rounded-4 border shadow-sm">
          <i class="bi bi-alarm-fill fs-3 text-danger"></i>
          <div>
            <span class="small text-muted d-block fw-semibold">
              <?= $isExamActive ? 'Sisa Waktu Ujian' : 'Durasi Evaluasi' ?>
            </span>
            <span class="fs-4 fw-bold text-navy font-monospace" id="examTimer"><?= e($initTimerText) ?></span>
          </div>
        </div>
      </div>

      <?php if (count($allEvaluations) > 1 && !$isExamActive): ?>
        <div class="sibaca-card p-3 mb-4">
          <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
            <span class="small fw-bold text-navy"><i class="bi bi-collection-fill me-1 text-primary"></i> Pilih Paket Evaluasi:</span>
            <div class="d-flex flex-wrap gap-2">
              <?php foreach ($allEvaluations as $ev): ?>
                <?php $isSel = $activeEval !== null && (int) $ev['id'] === (int) $activeEval['id']; ?>
                <a href="<?= e(base_url('evaluasi.php?eval_id=' . (int) $ev['id'])) ?>"
                   class="btn btn-sm rounded-pill px-3 <?= $isSel ? 'btn-primary fw-semibold' : 'btn-outline-secondary' ?>">
                  <?= e((string) $ev['judul_evaluasi']) ?>
                  <?php if ($ev['best_score'] !== null): ?>
                    <span class="badge bg-light text-dark ms-1">Terbaik: <?= (int) round((float) $ev['best_score']) ?></span>
                  <?php endif; ?>
                </a>
              <?php endforeach; ?>
            </div>
          </div>
        </div>
      <?php endif; ?>

      <?php if ($activeEval === null): ?>
        <div class="sibaca-card p-5 text-center mb-4">
          <div class="fs-1 text-muted mb-2"><i class="bi bi-clipboard2-x"></i></div>
          <h2 class="h4 fw-bold text-navy mb-2">Evaluasi Belum Tersedia</h2>
          <p class="text-secondary small mb-4">Saat ini belum ada paket evaluasi sumatif yang dipublikasikan oleh guru.</p>
          <a href="<?= e(base_url('dashboard.php')) ?>" class="btn btn-sibaca-primary px-4">Kembali ke Dashboard</a>
        </div>
      <?php elseif (!$isExamActive): ?>
        <!-- Briefing / Start Evaluation Card -->
        <div class="row g-4 mb-4">
          <div class="col-lg-8">
            <div class="sibaca-card p-4 p-md-5 h-100">
              <div class="d-flex align-items-center gap-2 flex-wrap mb-3">
                <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-3 py-1 fw-semibold">
                  <i class="bi bi-journal-check me-1"></i> <?= e((string) $activeEval['tipe_evaluasi']) ?>
                </span>
                <?php if (!empty($activeEval['judul_materi'])): ?>
                  <span class="badge bg-light text-secondary border rounded-pill px-3 py-1">
                    Materi: <?= e((string) $activeEval['judul_materi']) ?>
                  </span>
                <?php endif; ?>
              </div>

              <h2 class="h4 fw-bold text-navy mb-2">Siap Memulai <?= e((string) $activeEval['judul_evaluasi']) ?>?</h2>
              <p class="text-secondary small mb-4">
                Bacaan utama pada evaluasi ini berjudul <strong><?= e((string) $activeEval['judul_bacaan']) ?></strong>.
                Begitu tombol mulai ditekan, penghitung waktu <strong><?= (int) $activeEval['durasi_menit'] ?> menit</strong> akan dicatat langsung oleh server dan berjalan otomatis.
              </p>

              <div class="row g-3 mb-4">
                <div class="col-sm-4">
                  <div class="p-3 bg-light rounded-4 border text-center">
                    <div class="small text-muted fw-semibold">Jumlah Soal</div>
                    <div class="fs-4 fw-bold text-navy"><?= (int) $activeEval['total_soal'] ?> Soal</div>
                  </div>
                </div>
                <div class="col-sm-4">
                  <div class="p-3 bg-light rounded-4 border text-center">
                    <div class="small text-muted fw-semibold">Batas Waktu</div>
                    <div class="fs-4 fw-bold text-navy"><?= (int) $activeEval['durasi_menit'] ?> Menit</div>
                  </div>
                </div>
                <div class="col-sm-4">
                  <div class="p-3 bg-light rounded-4 border text-center">
                    <div class="small text-muted fw-semibold">Target KKM</div>
                    <div class="fs-4 fw-bold text-success"><?= (int) $activeEval['kkm'] ?> / 100</div>
                  </div>
                </div>
              </div>

              <div class="p-3 bg-primary-subtle text-primary rounded-4 small mb-4">
                <strong class="d-block mb-1"><i class="bi bi-shield-check me-1"></i> Aturan Pengerjaan Evaluasi:</strong>
                <ul class="mb-0 ps-3">
                  <li>Jawabanmu tersimpan otomatis setiap kali memilih opsi atau mengetik uraian.</li>
                  <li>Jika waktu ujian habis, sistem akan langsung menyimpan dan menilai jawaban terakhirmu secara otomatis.</li>
                  <li>Skor pilihan ganda, rincian kompetensi, dan kunci acuan akan tampil di halaman hasil setelah dikumpulkan.</li>
                </ul>
              </div>

              <?php if ((int) $activeEval['total_soal'] > 0): ?>
                <form id="formStartEvaluasi" action="<?= e(base_url('actions/evaluation_start.php')) ?>" method="post" class="d-flex align-items-center justify-content-between flex-wrap gap-3">
                  <?= csrf_field() ?>
                  <input type="hidden" name="evaluation_id" value="<?= (int) $activeEval['id'] ?>">
                  <div class="small text-muted">
                    Peserta: <strong class="text-navy"><?= e((string) $actor['nama_lengkap']) ?></strong> (<?= e((string) $actor['username']) ?>)
                  </div>
                  <button type="submit" id="btnStartEvaluasi" class="btn btn-sibaca-yellow px-4 py-3 fs-6">
                    <i class="bi bi-play-circle-fill me-2"></i> Mulai Evaluasi &amp; Jalankan Timer
                  </button>
                </form>
              <?php else: ?>
                <div class="alert alert-warning rounded-4 mb-0 small">
                  Butir soal untuk evaluasi ini belum tersedia. Silakan hubungi guru pengampu.
                </div>
              <?php endif; ?>
            </div>
          </div>

          <div class="col-lg-4">
            <div class="sibaca-card p-4 h-100 d-flex flex-column justify-content-between">
              <div>
                <h3 class="h6 fw-bold text-navy mb-3"><i class="bi bi-stars text-warning me-1"></i> Rekap Pengerjaanmu</h3>
                <div class="d-flex justify-content-between align-items-center py-2 border-bottom small">
                  <span class="text-muted">Percobaan Selesai</span>
                  <strong class="text-navy"><?= (int) $activeEval['finished_count'] ?> kali</strong>
                </div>
                <div class="d-flex justify-content-between align-items-center py-2 border-bottom small">
                  <span class="text-muted">Nilai Terbaik</span>
                  <strong class="text-primary">
                    <?= $activeEval['best_score'] !== null ? ((int) round((float) $activeEval['best_score']) . ' / 100') : 'Belum ada' ?>
                  </strong>
                </div>
                <div class="d-flex justify-content-between align-items-center py-2 small">
                  <span class="text-muted">Bonus Penyelesaian</span>
                  <strong class="text-success">+50 XP</strong>
                </div>
              </div>

              <div class="mascot-tip-pill mt-4">
                <img src="<?= e(asset_url('assets/images/mascot.jpg')) ?>" alt="Maskot SIBACA">
                <div class="small">
                  Gunakan teknik membaca teliti SQ3R agar kamu menemukan gagasan pokok, data angka, dan hubungan sebab-akibat dengan tepat!
                </div>
              </div>
            </div>
          </div>
        </div>
      <?php else: ?>
        <!-- Active Evaluation Exam Form -->
        <form id="formEvaluasi" action="<?= e(base_url('actions/evaluation_submit.php')) ?>" method="post" novalidate>
          <?= csrf_field() ?>
          <input type="hidden" name="session_id" value="<?= (int) $activeSession['id'] ?>">
          <input type="hidden" name="evaluation_id" value="<?= (int) $activeEval['id'] ?>">
          <input type="hidden" name="mode" value="submit">

          <div class="row g-4">
            <!-- Left Column: Reading Stimulus -->
            <div class="col-lg-5">
              <div class="sibaca-card p-4 sticky-lg-top" style="top: 85px; z-index: 10;">
                <div class="d-flex justify-content-between align-items-center mb-3">
                  <span class="badge bg-warning-subtle text-warning-emphasis border rounded-pill px-3 py-1 fw-bold">
                    <i class="bi bi-file-text-fill me-1"></i> Teks Bacaan Soal
                  </span>
                  <div class="d-flex gap-1">
                    <button type="button" class="btn btn-sm btn-light border rounded-pill px-2 shadow-none" data-action="tts-read" data-target="#evalReadingContent">
                      <i class="bi bi-volume-up-fill me-1"></i> Dengar
                    </button>
                    <button type="button" class="btn btn-sm btn-light border rounded-pill px-2 shadow-none" data-action="toggle-font-size" data-target="#evalReadingContent">
                      <i class="bi bi-zoom-in me-1"></i> Zoom
                    </button>
                  </div>
                </div>

                <div id="evalReadingContent" class="reading-text-panel bg-light p-3 rounded-4" style="max-height: 480px; overflow-y: auto;">
                  <h2 class="h6 fw-bold text-navy mb-2"><?= e((string) $activeEval['judul_bacaan']) ?></h2>
                  <?php foreach ($stimulusParagraphs as $idx => $para): ?>
                    <?php
                      $escapedPara = e($para);
                      $formattedPara = preg_replace('/^(\[Paragraf\s*\d+\])/i', '<strong>$1</strong>', $escapedPara) ?? $escapedPara;
                      $isLast = ($idx === count($stimulusParagraphs) - 1);
                    ?>
                    <p class="small text-secondary<?= $isLast ? ' mb-0' : '' ?>"><?= $formattedPara ?></p>
                  <?php endforeach; ?>
                </div>

                <div class="mt-3 p-2 bg-primary-subtle text-primary rounded-3 small text-center fw-semibold">
                  <i class="bi bi-info-circle me-1"></i> Bacalah tiap paragraf dengan metode SQ3R untuk menjawab soal.
                </div>
              </div>
            </div>

            <!-- Right Column: Questions -->
            <div class="col-lg-7">
              <div class="d-flex flex-column gap-3">

                <!-- Student Profile Confirmation + Progress Bar Info -->
                <div class="sibaca-card p-3 mb-0">
                  <div class="row g-2 mb-2">
                    <div class="col-sm-6">
                      <label for="username_eval" class="form-label-sibaca small">Nama Peserta Didik:</label>
                      <input type="text" class="form-control form-control-sibaca form-control-sm bg-light" id="username_eval" value="<?= e((string) $actor['nama_lengkap']) ?>" readonly>
                    </div>
                    <div class="col-sm-6">
                      <label for="nisn_eval" class="form-label-sibaca small">NISN / Nomor Induk:</label>
                      <input type="text" class="form-control form-control-sibaca form-control-sm bg-light" id="nisn_eval" value="<?= e((string) $actor['username']) ?>" readonly>
                    </div>
                  </div>
                  <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 pt-2 border-top">
                    <span id="evalAnsweredProgress" class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-3 py-1 fw-semibold">
                      0 / <?= count($questions) ?> Soal Terisi
                    </span>
                    <span id="evalAutosaveStatus" class="small text-muted">
                      <i class="bi bi-cloud-check me-1"></i> Jawaban otomatis tersimpan ke akunmu
                    </span>
                  </div>
                </div>

                <?php foreach ($questions as $q): ?>
                  <?php
                    $qid = (int) $q['id'];
                    $urutan = (int) $q['urutan'];
                    $tipe = (string) $q['tipe_soal'];
                    $saved = $savedAnswers[$qid] ?? null;
                  ?>
                  <div class="sibaca-card p-4 mb-0 eval-question-card" data-question-id="<?= $qid ?>" data-question-type="<?= e($tipe) ?>">
                    <div class="d-flex justify-content-between mb-2">
                      <?php if ($tipe === 'uraian'): ?>
                        <span class="badge bg-success text-white rounded-pill px-3 py-1">Soal Uraian</span>
                      <?php else: ?>
                        <span class="badge bg-primary text-white rounded-pill px-3 py-1">Soal <?= $urutan ?></span>
                      <?php endif; ?>
                      <span class="small text-muted"><?= e((string) $q['kompetensi_label']) ?></span>
                    </div>

                    <?php if ($tipe === 'pilihan_ganda'): ?>
                      <h3 class="h6 fw-bold text-navy mb-3"><?= e((string) $q['pertanyaan']) ?></h3>
                      <div class="d-flex flex-column gap-2">
                        <?php foreach ($q['options'] as $optIdx => $opt): ?>
                          <?php
                            $optId = (int) $opt['id'];
                            $kodeOpsi = (string) $opt['kode_opsi'];
                            $inputId = 'ev_' . $qid . '_' . $kodeOpsi;
                            $isChecked = ($saved !== null && (int) ($saved['selected_option_id'] ?? 0) === $optId);
                          ?>
                          <label class="choice-card-option" for="<?= e($inputId) ?>">
                            <input type="radio"
                                   name="answers[<?= $qid ?>]"
                                   id="<?= e($inputId) ?>"
                                   value="<?= $optId ?>"
                                   <?= $optIdx === 0 ? 'required' : '' ?>
                                   <?= $isChecked ? 'checked' : '' ?>>
                            <span class="choice-card-body py-2">
                              <span class="choice-radio-indicator"></span>
                              <span><?= e($kodeOpsi) ?>. <?= e((string) $opt['teks_opsi']) ?></span>
                            </span>
                          </label>
                        <?php endforeach; ?>
                      </div>
                    <?php else: ?>
                      <label for="essay_<?= $qid ?>" class="form-label-sibaca">
                        <?= e((string) $q['pertanyaan']) ?>
                      </label>
                      <textarea class="form-control form-control-sibaca"
                                id="essay_<?= $qid ?>"
                                name="essays[<?= $qid ?>]"
                                rows="4"
                                placeholder="Tuliskan kesimpulan bacaan di sini..."
                                required><?= e((string) ($saved['jawaban_uraian'] ?? '')) ?></textarea>
                      <div class="invalid-feedback">Tuliskan jawaban uraianmu terlebih dahulu.</div>
                    <?php endif; ?>
                  </div>
                <?php endforeach; ?>

                <!-- Submit Button -->
                <div class="text-end pt-3">
                  <button type="submit" id="btnSubmitEvaluasi" class="btn btn-sibaca-yellow px-4 px-sm-5 py-3 fs-6 w-100 w-sm-auto">
                    <i class="bi bi-send-check-fill me-2"></i> Kumpulkan &amp; Selesaikan Evaluasi
                  </button>
                </div>

              </div>
            </div>
          </div>
        </form>

        <!-- Modal Konfirmasi Pengumpulan Evaluasi -->
        <div class="modal fade" id="evalConfirmModal" tabindex="-1" aria-labelledby="evalConfirmModalLabel" aria-hidden="true">
          <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content border-0 rounded-4 shadow-lg">
              <div class="modal-header border-0 pb-0">
                <h2 class="modal-title h5 fw-bold text-navy" id="evalConfirmModalLabel">
                  <i class="bi bi-check2-circle text-primary me-2"></i> Kumpulkan Evaluasi?
                </h2>
                <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal" aria-label="Tutup"></button>
              </div>
              <div class="modal-body">
                <p id="evalConfirmSummary" class="text-secondary small mb-0">
                  Pastikan semua soal telah diperiksa dengan teliti. Setelah dikumpulkan, jawaban tidak dapat diubah lagi.
                </p>
              </div>
              <div class="modal-footer border-0 pt-0">
                <button type="button" class="btn btn-outline-secondary rounded-pill px-4" data-bs-dismiss="modal">Periksa Lagi</button>
                <button type="button" id="btnConfirmEvalSubmit" class="btn btn-sibaca-yellow px-4">
                  <i class="bi bi-send-check-fill me-1"></i> Ya, Kumpulkan Sekarang
                </button>
              </div>
            </div>
          </div>
        </div>
      <?php endif; ?>

      <!-- Riwayat Hasil Evaluasi Siswa -->
      <?php if (!$isExamActive && !empty($evalHistory)): ?>
        <div class="sibaca-card p-4 mt-2">
          <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
            <h2 class="h5 fw-bold text-navy mb-0">
              <i class="bi bi-clock-history text-primary me-2"></i> Riwayat Hasil Evaluasimu
            </h2>
            <a href="<?= e(base_url('hasil-evaluasi.php')) ?>" class="btn btn-sm btn-outline-primary rounded-pill px-3">
              Buka Rapor Terbaru
            </a>
          </div>
          <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 small">
              <thead class="table-light">
                <tr>
                  <th>Evaluasi</th>
                  <th>Waktu Selesai</th>
                  <th>Benar PG</th>
                  <th>Skor</th>
                  <th>Status</th>
                  <th class="text-end">Aksi</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($evalHistory as $h): ?>
                  <?php
                    $subTs = !empty($h['submitted_at']) ? strtotime((string) $h['submitted_at']) : false;
                    $subLabel = $subTs !== false ? date('d M Y, H:i', $subTs) : '-';
                    $isTuntas = ((int) $h['status_tuntas'] === 1);
                  ?>
                  <tr>
                    <td class="fw-semibold text-navy">
                      <?= e((string) $h['judul_evaluasi']) ?>
                      <?php if ((int) $h['timed_out'] === 1): ?>
                        <span class="badge bg-warning-subtle text-warning-emphasis ms-1">Waktu Habis</span>
                      <?php endif; ?>
                    </td>
                    <td class="text-muted"><?= e($subLabel) ?> WIB</td>
                    <td><?= (int) $h['jumlah_benar_pg'] ?> / <?= (int) $h['total_soal_pg'] ?></td>
                    <td class="fw-bold text-navy"><?= (int) round((float) $h['skor_akhir']) ?>/100</td>
                    <td>
                      <span class="badge rounded-pill px-2 py-1 <?= $isTuntas ? 'bg-success-subtle text-success' : 'bg-warning-subtle text-warning-emphasis' ?>">
                        <?= $isTuntas ? 'Tuntas' : 'Perlu Penguatan' ?> (<?= e((string) ($h['predikat'] ?? '-')) ?>)
                      </span>
                    </td>
                    <td class="text-end">
                      <a href="<?= e(base_url('hasil-evaluasi.php?session_id=' . (int) $h['id'])) ?>" class="btn btn-sm btn-light border rounded-pill px-3">
                        <i class="bi bi-file-earmark-bar-graph me-1 text-primary"></i> Rincian
                      </a>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>
      <?php endif; ?>

    </div>
  </main>

  <?php require __DIR__ . '/includes/footer.php'; ?>

  <!-- Bootstrap 5 Bundle JS -->
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <!-- SIBACA Core JS -->
  <script src="<?= e(asset_url('assets/js/main.js')) ?>"></script>
  <script>
    window.SIBACA_EVAL_CONFIG = <?= $evalConfigJson ?>;
  </script>
  <script src="<?= e(asset_url('assets/js/evaluasi.js')) ?>"></script>
</body>
</html>
