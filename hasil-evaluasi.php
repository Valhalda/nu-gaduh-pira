<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/evaluation_service.php';

$actor = require_role(['siswa', 'guru', 'admin']);
$activeNav = 'evaluasi';
$flash = get_flash();
$userId = (int) $actor['id'];

$requestedStudentId = filter_input(INPUT_GET, 'student_id', FILTER_VALIDATE_INT) ?: 0;
$sessionIdParam = filter_input(INPUT_GET, 'session_id', FILTER_VALIDATE_INT) ?: 0;
$evalIdParam = filter_input(INPUT_GET, 'eval_id', FILTER_VALIDATE_INT) ?: 0;

$resultData = null;
$recentSessions = [];
$targetUserId = $userId;

try {
    $pdo = sibaca_db();

    if ($requestedStudentId > 0 && $requestedStudentId !== $userId) {
        $scopedStudent = require_student_scope($pdo, $requestedStudentId);
        $targetUserId = (int) $scopedStudent['id'];
    }

    // Pastikan sesi kedaluwarsa milik target user tertutup dan dinilai otomatis terlebih dahulu
    sibaca_auto_close_expired_sessions($pdo, $targetUserId);

    if ($sessionIdParam > 0) {
        $candidate = sibaca_get_completed_evaluation_result($pdo, $sessionIdParam);
        if ($candidate === null) {
            render_error_page(
                404,
                'Hasil Evaluasi Tidak Ditemukan',
                'Data sesi evaluasi yang diminta tidak ditemukan di basis data.',
                base_url('hasil-evaluasi.php')
            );
        }

        $sesRow = $candidate['session'];
        $ownerId = (int) $sesRow['user_id'];

        if ($ownerId !== $userId) {
            if ($actor['role'] === 'siswa') {
                render_error_page(
                    403,
                    'Akses Ditolak',
                    'Kamu hanya diperbolehkan melihat laporan hasil evaluasimu sendiri.',
                    base_url('hasil-evaluasi.php')
                );
            }
            $scopedOwner = require_student_scope($pdo, $ownerId);
            $targetUserId = (int) $scopedOwner['id'];
        } else {
            $targetUserId = $ownerId;
        }

        if (!empty($candidate['incomplete'])) {
            render_error_page(
                403,
                'Evaluasi Belum Selesai',
                'Hasil evaluasi, analisis kompetensi, dan rincian kunci jawaban baru dapat dibuka setelah kamu mengumpulkan sesi evaluasi ini.',
                base_url('evaluasi.php?eval_id=' . (int) $sesRow['evaluation_id'] . '&session_id=' . (int) $sesRow['id'])
            );
        }

        $resultData = $candidate;
    } else {
        // Ambil sesi terakhir yang sudah selesai milik target user
        $sqlLatest = "SELECT id
                      FROM evaluation_sessions
                      WHERE user_id = :uid AND status_sesi IN ('selesai', 'waktu_habis')";
        $paramsLatest = [':uid' => $targetUserId];
        if ($evalIdParam > 0) {
            $sqlLatest .= ' AND evaluation_id = :eid';
            $paramsLatest[':eid'] = $evalIdParam;
        }
        $sqlLatest .= ' ORDER BY submitted_at DESC, id DESC LIMIT 1';

        $stmtLatest = $pdo->prepare($sqlLatest);
        $stmtLatest->execute($paramsLatest);
        $latestId = $stmtLatest->fetchColumn();

        if ($latestId !== false) {
            $candidate = sibaca_get_completed_evaluation_result($pdo, (int) $latestId);
            if ($candidate !== null && empty($candidate['incomplete'])) {
                $resultData = $candidate;
            }
        }
    }

    // Ambil daftar riwayat sesi selesai milik target user untuk navigasi cepat
    $stmtRecent = $pdo->prepare(
        "SELECT es.id, es.evaluation_id, es.submitted_at, es.skor_akhir, es.predikat, es.status_tuntas, es.timed_out,
                e.judul_evaluasi
         FROM evaluation_sessions es
         INNER JOIN evaluations e ON e.id = es.evaluation_id
         WHERE es.user_id = :uid AND es.status_sesi IN ('selesai', 'waktu_habis')
         ORDER BY es.submitted_at DESC, es.id DESC
         LIMIT 10"
    );
    $stmtRecent->execute([':uid' => $targetUserId]);
    $recentSessions = $stmtRecent->fetchAll();
} catch (Throwable $e) {
    error_log('[SIBACA Hasil Evaluasi] ' . $e->getMessage());
    $flash = [
        'type'    => 'danger',
        'title'   => 'Gangguan Koneksi Basis Data',
        'message' => 'Gagal memuat laporan hasil evaluasi dari MySQL.',
    ];
}

$speechSummaryText = '';
$submittedLabel = '-';
if ($resultData !== null) {
    $ses = $resultData['session'];
    $subTs = !empty($ses['submitted_at']) ? strtotime((string) $ses['submitted_at']) : false;
    $submittedLabel = ($subTs !== false ? date('d M Y, H:i', $subTs) . ' WIB' : '-')
        . ((int) $ses['timed_out'] === 1 ? ' (Waktu Habis)' : '');
    $scoreLabelText = 'skor evaluasi pilihan gandamu adalah ' . $resultData['skor_bulat'] . ' dari 100';
    if ($resultData['skor_uraian'] !== null) {
        $scoreLabelText = 'skor akhir evaluasimu adalah ' . $resultData['skor_bulat'] . ' dari 100';
    } elseif (!empty($resultData['uraian_items'])) {
        $scoreLabelText = 'skor sementara pilihan gandamu adalah ' . $resultData['skor_bulat'] . ' dari 100 sambil menunggu penilaian uraian oleh guru';
    }
    $speechSummaryText = sprintf(
        'Halo %s. Pada %s, %s, dengan predikat %s. %s',
        (string) $ses['student_nama'],
        (string) $ses['judul_evaluasi'],
        $scoreLabelText,
        (string) ($ses['predikat'] ?: 'Selesai'),
        $resultData['feedback_text']
    );
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Hasil Evaluasi Literasi - SIBACA</title>
  <meta name="description" content="Laporan hasil evaluasi kemampuan membaca pemahaman teks informasi, analisis kompetensi, dan rincian jawaban siswa.">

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
          <li class="breadcrumb-item"><a href="<?= e(base_url('evaluasi.php')) ?>">Evaluasi</a></li>
          <li class="breadcrumb-item active" aria-current="page">Hasil &amp; Rapor</li>
        </ol>
      </nav>

      <?php if ($flash !== null): ?>
        <div class="alert alert-<?= e((string) ($flash['type'] ?? 'info')) ?> border-0 shadow-sm rounded-4 mb-4" role="alert">
          <strong class="d-block"><?= e((string) ($flash['title'] ?? 'Pemberitahuan')) ?></strong>
          <span class="small"><?= e((string) ($flash['message'] ?? '')) ?></span>
        </div>
      <?php endif; ?>

      <?php if ($resultData === null): ?>
        <!-- Empty State if no evaluation submitted yet -->
        <div id="evalEmptyState" class="sibaca-card p-5 text-center mb-4">
          <div class="mb-3">
            <img src="<?= e(asset_url('assets/images/mascot.jpg')) ?>" alt="Mascot SIBACA" class="rounded-circle border shadow-sm" width="96" height="96">
          </div>
          <h1 class="h3 fw-bold text-navy mb-2">Belum Ada Hasil Evaluasi</h1>
          <p class="text-secondary small mx-auto mb-4" style="max-width: 520px;">
            Kamu belum mengerjakan Evaluasi Akhir Literasi pada akun ini. Yuk, kerjakan soal evaluasi terlebih dahulu untuk melihat skor dan analisis kompetensimu!
          </p>
          <div class="d-flex justify-content-center gap-2 flex-wrap">
            <a href="<?= e(base_url('evaluasi.php')) ?>" class="btn btn-sibaca-yellow px-4 py-2">
              <i class="bi bi-pencil-square me-1"></i> Mulai Evaluasi Sekarang
            </a>
            <a href="<?= e(base_url('dashboard.php')) ?>" class="btn btn-outline-secondary rounded-pill px-4 py-2">
              Ke Dashboard Siswa
            </a>
          </div>
        </div>
      <?php else: ?>
        <?php
          $ses = $resultData['session'];
          $bars = $resultData['competency_bars'];
          $tuntas = $resultData['status_tuntas'];
          $predikat = (string) ($ses['predikat'] ?: '-');
          $kategori = (string) ($ses['kategori_nilai'] ?: '-');

          $barGagasan = $bars['gagasan_pokok'] ?? ['pct' => 0, 'correct' => 0, 'count' => 0];
          $barFakta   = $bars['fakta_data'] ?? ['pct' => 0, 'correct' => 0, 'count' => 0];
          $barSebab   = $bars['sebab_akibat'] ?? ['pct' => 0, 'correct' => 0, 'count' => 0];

          $pctColor = static function (int $pct): string {
              if ($pct >= 70) return 'text-success';
              if ($pct >= 50) return 'text-warning-emphasis';
              return 'text-danger';
          };
        ?>

        <!-- Main Result Card -->
        <div id="evalResultCard" class="sibaca-card p-4 p-md-5 mb-4 position-relative overflow-hidden">
          <div class="row g-4 align-items-center">
            <!-- Left Trophy & Final Score -->
            <div class="col-lg-5 text-center border-end-lg">
              <div class="mb-3">
                <img src="<?= e(asset_url('assets/images/trophy.jpg')) ?>" alt="Piala Capaian Siswa" class="img-fluid" style="width: 150px; height: 150px; object-fit: contain;">
              </div>
              <span id="evalStatusBadge" class="badge rounded-pill px-3 py-1 fw-bold fs-6 mb-2 border <?= $tuntas ? 'bg-success-subtle text-success border-success-subtle' : 'bg-warning-subtle text-warning-emphasis border-warning-subtle' ?>">
                <i class="bi <?= $tuntas ? 'bi-patch-check-fill' : 'bi-exclamation-triangle-fill' ?> me-1"></i>
                <?= $tuntas ? 'Tuntas' : 'Perlu Penguatan' ?> (<?= e($predikat) ?>)
              </span>
              <div class="display-3 fw-bold text-navy my-1 font-heading" id="displayScore">
                <?= (int) $resultData['skor_bulat'] ?><span class="fs-4 text-muted">/100</span>
              </div>
              <p class="text-secondary small mb-3" id="evalScoreSubtitle">
                Benar <?= (int) $resultData['benar_pg'] ?> dari <?= (int) $resultData['total_pg'] ?> soal Pilihan Ganda
                (<?= (int) $resultData['salah_pg'] ?> salah)
                <?php if (!empty($resultData['uraian_items'])): ?>
                  + <?= count($resultData['uraian_items']) ?> Uraian
                <?php endif; ?>
                <?php if ($resultData['skor_uraian'] !== null): ?>
                  &bull; PG <?= (int) round((float) $resultData['skor_pg']) ?>, Uraian <?= (int) round((float) $resultData['skor_uraian']) ?>
                <?php endif; ?>
              </p>
              <div class="d-inline-flex gap-2 flex-wrap justify-content-center">
                <span id="evalCategoryBadge" class="badge bg-primary text-white rounded-pill px-3 py-1">Kategori: <?= e($kategori) ?></span>
                <span id="evalPredicateBadge" class="badge bg-warning text-dark rounded-pill px-3 py-1">Predikat: <?= e($predikat) ?></span>
                <span class="badge bg-light text-secondary border rounded-pill px-3 py-1">KKM: <?= (int) $ses['kkm'] ?></span>
              </div>
            </div>

            <!-- Right Student Info & Breakdown -->
            <div class="col-lg-7 ps-lg-4">
              <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
                <div>
                  <span class="badge bg-primary-subtle text-primary rounded-pill px-3 py-1 mb-2">
                    <?= e((string) $ses['judul_evaluasi']) ?>
                  </span>
                  <h1 class="h3 fw-bold text-navy mb-1" id="studentDisplayName"><?= e((string) $ses['student_nama']) ?></h1>
                  <p class="small text-muted mb-0">
                    NISN: <span id="studentDisplayNisn"><?= e((string) $ses['student_username']) ?></span>
                    &bull; Kelas: <span><?= e((string) $resultData['student_kelas']) ?></span><br>
                    Selesai pada: <span id="evalTime"><?= e($submittedLabel) ?></span>
                  </p>
                </div>
                <div class="d-flex flex-wrap gap-2 d-print-none">
                  <button type="button" id="btnReadEvalResult" class="btn btn-sm btn-light border rounded-pill px-3">
                    <i class="bi bi-volume-up-fill me-1 text-primary"></i> Bacakan Hasil &amp; Saran
                  </button>
                  <button type="button" id="btnPrintEval" class="btn btn-sm btn-outline-primary rounded-pill px-3">
                    <i class="bi bi-printer me-1"></i> Cetak Rapor
                  </button>
                </div>
              </div>

              <hr class="my-3">

              <h2 class="fs-6 fw-bold text-navy mb-3"><i class="bi bi-bar-chart-line-fill text-primary me-2"></i>Analisis Kompetensi Membaca:</h2>

              <!-- Bar 1 -->
              <div class="mb-3">
                <div class="d-flex justify-content-between small fw-semibold mb-1">
                  <span>1. Menemukan Gagasan Pokok &amp; Ide Utama</span>
                  <span id="compLabel1" class="<?= e($pctColor((int) $barGagasan['pct'])) ?>"><?= (int) $barGagasan['pct'] ?>%</span>
                </div>
                <div class="progress rounded-pill" style="height: 10px;">
                  <div id="compBar1" class="progress-bar bg-success rounded-pill" role="progressbar" style="width: <?= (int) $barGagasan['pct'] ?>%"></div>
                </div>
              </div>

              <!-- Bar 2 -->
              <div class="mb-3">
                <div class="d-flex justify-content-between small fw-semibold mb-1">
                  <span>2. Mengidentifikasi Fakta &amp; Data Kuantitatif</span>
                  <span id="compLabel2" class="<?= e($pctColor((int) $barFakta['pct'])) ?>"><?= (int) $barFakta['pct'] ?>%</span>
                </div>
                <div class="progress rounded-pill" style="height: 10px;">
                  <div id="compBar2" class="progress-bar bg-primary rounded-pill" role="progressbar" style="width: <?= (int) $barFakta['pct'] ?>%"></div>
                </div>
              </div>

              <!-- Bar 3 -->
              <div class="mb-3">
                <div class="d-flex justify-content-between small fw-semibold mb-1">
                  <span>3. Memahami Hubungan Sebab-Akibat</span>
                  <span id="compLabel3" class="<?= e($pctColor((int) $barSebab['pct'])) ?>"><?= (int) $barSebab['pct'] ?>%</span>
                </div>
                <div class="progress rounded-pill" style="height: 10px;">
                  <div id="compBar3" class="progress-bar bg-info rounded-pill" role="progressbar" style="width: <?= (int) $barSebab['pct'] ?>%"></div>
                </div>
              </div>

              <!-- Bar 4: Uraian -->
              <?php foreach ($resultData['uraian_items'] as $uItem): ?>
                <?php
                  $hasEssay = trim((string) $uItem['jawaban_uraian']) !== '';
                  $hasEssayScore = $resultData['skor_uraian'] !== null;
                ?>
                <div class="mb-3">
                  <div class="d-flex justify-content-between small fw-semibold mb-1">
                    <span>4. Menyimpulkan Bacaan Sendiri (Soal <?= (int) $uItem['urutan'] ?> Uraian)</span>
                    <span id="compLabel4" class="<?= $hasEssayScore ? 'text-success' : 'text-warning-emphasis' ?>">
                      <?php if ($hasEssayScore): ?>
                        Nilai Uraian: <?= (int) round((float) $resultData['skor_uraian']) ?>/100
                      <?php elseif ($hasEssay): ?>
                        Terkirim (Menunggu Nilai Guru)
                      <?php else: ?>
                        Kosong (Tidak Diisi)
                      <?php endif; ?>
                    </span>
                  </div>
                  <div class="p-2 bg-light rounded-3 border small text-secondary" id="evalUraianPreview">
                    <?= $hasEssay ? ('&ldquo;' . e((string) $uItem['jawaban_uraian']) . '&rdquo;') : 'Siswa belum menuliskan kesimpulan uraian.' ?>
                  </div>
                </div>
              <?php endforeach; ?>

              <!-- Teacher / Auto Feedback Card -->
              <div class="p-3 bg-light rounded-4 border mt-4">
                <div class="d-flex align-items-center gap-2 mb-1">
                  <i class="bi bi-chat-heart-fill text-danger"></i>
                  <strong class="small text-navy">
                    <?= !empty($ses['umpan_balik_guru']) ? 'Catatan Umpan Balik Guru:' : 'Catatan Umpan Balik Otomatis:' ?>
                  </strong>
                </div>
                <p class="small text-secondary mb-0" id="evalTeacherFeedback">
                  <?= e((string) $resultData['feedback_text']) ?>
                </p>
              </div>
            </div>
          </div>
        </div>

        <!-- Post-Submission Answer Review -->
        <?php if (!empty($resultData['review_items'])): ?>
          <div class="sibaca-card p-4 mb-4">
            <h2 class="h5 fw-bold text-navy mb-3">
              <i class="bi bi-list-check text-primary me-2"></i>Rincian Jawaban &amp; Kunci Acuan
            </h2>
            <div class="d-flex flex-column gap-3">
              <?php foreach ($resultData['review_items'] as $rev): ?>
                <?php
                  $isUraian = ((string) $rev['tipe_soal'] === 'uraian');
                  $isCorrect = ($rev['is_correct'] === true);
                  $chosenCode = $rev['kode_opsi_dipilih'];
                  $chosenText = null;
                  foreach ($rev['options'] as $op) {
                      if ((int) $op['id'] === (int) ($rev['selected_option_id'] ?? 0)) {
                          $chosenText = (string) $op['teks_opsi'];
                          break;
                      }
                  }
                ?>
                <div class="p-3 bg-light rounded-4 border">
                  <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
                    <span class="badge bg-white text-navy border rounded-pill px-3 py-1 fw-semibold">
                      Soal <?= (int) $rev['urutan'] ?> &middot; <?= e((string) $rev['kompetensi_label']) ?>
                    </span>
                    <?php if ($isUraian): ?>
                      <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle rounded-pill px-3 py-1">
                        Soal Uraian
                      </span>
                    <?php elseif ($isCorrect): ?>
                      <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-3 py-1">
                        <i class="bi bi-check-circle-fill me-1"></i> Benar
                      </span>
                    <?php else: ?>
                      <span class="badge bg-danger-subtle text-danger border border-danger-subtle rounded-pill px-3 py-1">
                        <i class="bi bi-x-circle-fill me-1"></i> Perlu Perbaikan
                      </span>
                    <?php endif; ?>
                  </div>

                  <p class="small fw-bold text-navy mb-2"><?= e((string) $rev['pertanyaan']) ?></p>

                  <?php if ($isUraian): ?>
                    <div class="small text-secondary mb-2">
                      <strong>Jawabanmu:</strong>
                      <?= trim((string) ($rev['jawaban_uraian'] ?? '')) !== '' ? e((string) $rev['jawaban_uraian']) : '<em class="text-muted">Tidak diisi</em>' ?>
                    </div>
                    <?php if (!empty($rev['rubrik_uraian'])): ?>
                      <div class="small text-success-emphasis bg-success-subtle p-2 rounded-3">
                        <strong>Rubrik Acuan Penilaian:</strong> <?= e((string) $rev['rubrik_uraian']) ?>
                      </div>
                    <?php endif; ?>
                  <?php else: ?>
                    <div class="small text-secondary mb-1">
                      <strong>Jawabanmu:</strong>
                      <?php if ($chosenCode !== null && $chosenText !== null): ?>
                        <?= e((string) $chosenCode) ?>. <?= e($chosenText) ?>
                      <?php else: ?>
                        <em class="text-muted">Belum dijawab</em>
                      <?php endif; ?>
                    </div>
                    <?php if (!$isCorrect && !empty($rev['correct_option'])): ?>
                      <div class="small text-success fw-semibold">
                        <strong>Kunci Jawaban Tepat:</strong>
                        <?= e((string) $rev['correct_option']['kode_opsi']) ?>. <?= e((string) $rev['correct_option']['teks_opsi']) ?>
                      </div>
                    <?php endif; ?>
                  <?php endif; ?>
                </div>
              <?php endforeach; ?>
            </div>
          </div>
        <?php endif; ?>

        <!-- Recent Finished Sessions Switcher -->
        <?php if (count($recentSessions) > 1): ?>
          <div class="sibaca-card p-4 mb-4">
            <h2 class="h6 fw-bold text-navy mb-3"><i class="bi bi-clock-history text-primary me-2"></i>Riwayat Percobaan Evaluasi Lainnya</h2>
            <div class="d-flex flex-wrap gap-2">
              <?php foreach ($recentSessions as $rs): ?>
                <?php
                  $isCurrent = ((int) $rs['id'] === (int) $ses['id']);
                  $rsTs = !empty($rs['submitted_at']) ? strtotime((string) $rs['submitted_at']) : false;
                  $rsDate = $rsTs !== false ? date('d M H:i', $rsTs) : '-';
                ?>
                <a href="<?= e(base_url('hasil-evaluasi.php?session_id=' . (int) $rs['id'] . ($targetUserId !== $userId ? '&student_id=' . $targetUserId : ''))) ?>"
                   class="btn btn-sm rounded-pill px-3 <?= $isCurrent ? 'btn-primary fw-semibold' : 'btn-outline-secondary' ?>">
                  <?= e($rsDate) ?> &bull; Skor <?= (int) round((float) $rs['skor_akhir']) ?>
                </a>
              <?php endforeach; ?>
            </div>
          </div>
        <?php endif; ?>

      <?php endif; ?>

      <!-- Actions Bottom Strip -->
      <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 d-print-none">
        <a href="<?= e(base_url('index.php')) ?>" class="btn btn-outline-secondary rounded-pill px-4">
          <i class="bi bi-house-door me-1"></i> Kembali ke Beranda
        </a>
        <div class="d-flex flex-wrap gap-2">
          <a href="<?= e(base_url('evaluasi.php' . ($resultData !== null ? '?eval_id=' . (int) $resultData['session']['evaluation_id'] : ''))) ?>" id="btnRetryEval" class="btn btn-outline-primary rounded-pill px-3">
            <i class="bi bi-arrow-repeat me-1"></i> Coba Evaluasi Lagi
          </a>
          <a href="<?= e(base_url('refleksi.php')) ?>" class="btn btn-sibaca-yellow px-4">
            <span>Isi Lembar Refleksi</span>
            <i class="bi bi-arrow-right ms-1"></i>
          </a>
        </div>
      </div>

    </div>
  </main>

  <?php require __DIR__ . '/includes/footer.php'; ?>

  <!-- Bootstrap 5 Bundle JS -->
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <!-- SIBACA Core JS -->
  <script src="<?= e(asset_url('assets/js/main.js')) ?>"></script>
  <?php if ($resultData !== null): ?>
  <script>
    (function () {
      const btnPrint = document.getElementById('btnPrintEval');
      const btnReadEval = document.getElementById('btnReadEvalResult');
      const resultCard = document.getElementById('evalResultCard');
      const speechSummary = <?= json_encode($speechSummaryText, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?>;

      btnPrint?.addEventListener('click', () => window.print());
      btnReadEval?.addEventListener('click', () => {
        window.SIBACA?.speakText?.(speechSummary, btnReadEval, resultCard);
      });
    })();
  </script>
  <?php endif; ?>
</body>
</html>
