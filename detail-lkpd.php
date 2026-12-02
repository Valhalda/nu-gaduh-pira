<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$actor = require_role(['siswa', 'guru', 'admin']);
$activeNav = 'e-lkpd';
$flash = get_flash();
$userId = (int) $actor['id'];

$rawIdParam = trim((string) ($_GET['id'] ?? ''));
$rawKodeParam = trim((string) ($_GET['kode'] ?? ''));

try {
    $pdo = sibaca_db();

    if ($rawIdParam !== '' && ctype_digit($rawIdParam) && (int) $rawIdParam > 0) {
        $stmtLkpd = $pdo->prepare(
            "SELECT l.id, l.kode_lkpd, l.material_id, l.judul_lkpd, l.topik,
                    l.tipe_pengerjaan, l.estimasi_menit, l.tujuan_pembelajaran,
                    l.instruksi, l.judul_bacaan, l.teks_referensi, l.tips_siswa,
                    l.label_q1, l.label_q2, l.label_q3, l.skor_maks,
                    m.judul_materi
             FROM lkpd l
             LEFT JOIN materials m ON m.id = l.material_id
             WHERE l.id = :id AND l.status_publikasi = 'dipublikasikan'
             LIMIT 1"
        );
        $stmtLkpd->execute([':id' => (int) $rawIdParam]);
    } elseif ($rawIdParam !== '' || $rawKodeParam !== '') {
        $kodeLookup = $rawKodeParam !== '' ? $rawKodeParam : $rawIdParam;
        $stmtLkpd = $pdo->prepare(
            "SELECT l.id, l.kode_lkpd, l.material_id, l.judul_lkpd, l.topik,
                    l.tipe_pengerjaan, l.estimasi_menit, l.tujuan_pembelajaran,
                    l.instruksi, l.judul_bacaan, l.teks_referensi, l.tips_siswa,
                    l.label_q1, l.label_q2, l.label_q3, l.skor_maks,
                    m.judul_materi
             FROM lkpd l
             LEFT JOIN materials m ON m.id = l.material_id
             WHERE l.kode_lkpd = :kode AND l.status_publikasi = 'dipublikasikan'
             LIMIT 1"
        );
        $stmtLkpd->execute([':kode' => $kodeLookup]);
    } else {
        $stmtLkpd = $pdo->query(
            "SELECT l.id, l.kode_lkpd, l.material_id, l.judul_lkpd, l.topik,
                    l.tipe_pengerjaan, l.estimasi_menit, l.tujuan_pembelajaran,
                    l.instruksi, l.judul_bacaan, l.teks_referensi, l.tips_siswa,
                    l.label_q1, l.label_q2, l.label_q3, l.skor_maks,
                    m.judul_materi
             FROM lkpd l
             LEFT JOIN materials m ON m.id = l.material_id
             WHERE l.status_publikasi = 'dipublikasikan'
             ORDER BY l.id ASC
             LIMIT 1"
        );
    }

    $lkpd = $stmtLkpd->fetch();
    if ($lkpd === false) {
        render_error_page(404, 'E-LKPD Tidak Ditemukan', 'Lembar kerja elektronik yang diminta tidak ditemukan atau belum dipublikasikan.', base_url('e-lkpd.php'));
    }

    $lkpdId = (int) $lkpd['id'];

    // Ambil kelas utama siswa dari database untuk tampilan informatif
    $kelasNama = 'Kelas V-A';
    $stmtKelas = $pdo->prepare(
        "SELECT c.nama_kelas
         FROM class_enrollments ce
         INNER JOIN classes c ON c.id = ce.class_id AND c.is_active = 1
         WHERE ce.user_id = :uid AND ce.peran_kelas = 'siswa'
         ORDER BY ce.is_primary DESC, ce.id ASC
         LIMIT 1"
    );
    $stmtKelas->execute([':uid' => $userId]);
    $kelasRow = $stmtKelas->fetchColumn();
    if ($kelasRow !== false && $kelasRow !== '') {
        $kelasNama = (string) $kelasRow;
    } elseif ($actor['role'] === 'guru') {
        $kelasNama = 'Guru / Pendidik';
    } elseif ($actor['role'] === 'admin') {
        $kelasNama = 'Administrator';
    }

    // Ambil draft atau submission milik user terautentikasi
    $stmtSub = $pdo->prepare(
        'SELECT id, lkpd_id, user_id, class_id, nama_pengirim, anggota_kelompok,
                gagasan_utama, informasi_penting, jawaban_lkpd, catatan_lkpd,
                status_pengerjaan, skor, umpan_balik_guru, submitted_at, graded_at
         FROM lkpd_submissions
         WHERE user_id = :uid AND lkpd_id = :lid
         ORDER BY id DESC
         LIMIT 1'
    );
    $stmtSub->execute([
        ':uid' => $userId,
        ':lid' => $lkpdId,
    ]);
    $submission = $stmtSub->fetch() ?: null;
} catch (Throwable $e) {
    error_log('[SIBACA Detail LKPD] ' . $e->getMessage());
    render_error_page(500, 'Gangguan Memuat E-LKPD', 'Detail lembar kerja belum dapat dimuat dari basis data.', base_url('e-lkpd.php'));
}

$isKelompok = ($lkpd['tipe_pengerjaan'] === 'kelompok');
$hasSubmission = ($submission !== null);
$subStatus = $hasSubmission ? (string) $submission['status_pengerjaan'] : 'tersedia';
$isSubmitted = in_array($subStatus, ['terkumpul', 'dinilai'], true);
$isGraded = ($subStatus === 'dinilai');
$isDraft = ($hasSubmission && $subStatus === 'belum_dikerjakan');

$defaultNamaPengirim = $isKelompok
    ? 'Kelompok ' . (explode(' ', trim((string) $actor['nama_lengkap']))[0] ?: (string) $actor['nama_lengkap'])
    : (string) $actor['nama_lengkap'];

$valNamaPengirim     = $hasSubmission && trim((string) $submission['nama_pengirim']) !== '' ? (string) $submission['nama_pengirim'] : $defaultNamaPengirim;
$valAnggotaKelompok  = $hasSubmission ? (string) ($submission['anggota_kelompok'] ?? '') : '';
$valGagasanUtama     = $hasSubmission ? (string) ($submission['gagasan_utama'] ?? '') : '';
$valInformasiPenting = $hasSubmission ? (string) ($submission['informasi_penting'] ?? '') : '';
$valJawabanLkpd      = $hasSubmission ? (string) ($submission['jawaban_lkpd'] ?? '') : '';
$valCatatanLkpd      = $hasSubmission ? (string) ($submission['catatan_lkpd'] ?? '') : '';

$readonlyAttr = $isSubmitted ? ' readonly' : '';

$rawPassage = str_replace(["\r\n", "\r"], "\n", trim((string) $lkpd['teks_referensi']));
$passageParagraphs = array_values(array_filter(array_map('trim', preg_split('/\n+/', $rawPassage) ?: [])));

$lkpdClientState = json_encode([
    'lkpdId'      => $lkpdId,
    'isLocked'    => $isSubmitted,
    'saveUrl'     => base_url('actions/lkpd_save.php'),
    'redirectUrl' => base_url('e-lkpd.php'),
], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE);
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($lkpd['judul_lkpd']) ?> - E-LKPD SIBACA</title>
  <meta name="description" content="<?= e($lkpd['tujuan_pembelajaran']) ?>">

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
          <li class="breadcrumb-item"><a href="<?= e(base_url('e-lkpd.php')) ?>">E-LKPD</a></li>
          <li class="breadcrumb-item active" aria-current="page" id="lkpdBreadcrumbTitle"><?= e($lkpd['judul_lkpd']) ?></li>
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

      <div class="sibaca-header-card p-4 mb-4">
        <div>
          <div class="d-flex align-items-center flex-wrap gap-2 mb-2">
            <?php if ($isKelompok): ?>
              <span id="lkpdTypeBadge" class="badge bg-danger-subtle text-danger border border-danger-subtle rounded-pill px-3 py-1 fw-bold">
                <i class="bi bi-people-fill me-1"></i> Lembar Kerja Kelompok
              </span>
            <?php else: ?>
              <span id="lkpdTypeBadge" class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-3 py-1 fw-bold">
                <i class="bi bi-person-fill me-1"></i> Lembar Kerja Mandiri
              </span>
            <?php endif; ?>

            <span class="badge bg-white text-secondary border rounded-pill px-3 py-1 fw-semibold">
              <i class="bi bi-clock me-1 text-primary"></i> <?= (int) $lkpd['estimasi_menit'] ?> Menit
            </span>
            <span class="badge bg-white text-secondary border rounded-pill px-3 py-1 fw-semibold">
              <i class="bi bi-award me-1 text-warning"></i> Skor Maks <?= (int) $lkpd['skor_maks'] ?>
            </span>

            <span id="lkpdSaveStatus" class="badge <?= $isGraded ? 'bg-success text-white' : ($isSubmitted ? 'bg-primary-subtle text-primary border border-primary-subtle' : ($isDraft ? 'bg-warning-subtle text-warning-emphasis border border-warning-subtle' : 'bg-white text-secondary border')) ?> rounded-pill px-3 py-1 fw-semibold">
              <?php if ($isGraded): ?>
                <i class="bi bi-patch-check-fill me-1"></i> Sudah Dinilai (<?= $submission['skor'] !== null ? (int) $submission['skor'] : '-' ?>)
              <?php elseif ($isSubmitted): ?>
                <i class="bi bi-lock-fill me-1"></i> Terkumpul (Hanya Baca)
              <?php elseif ($isDraft): ?>
                <i class="bi bi-cloud-check-fill me-1"></i> Draft tersimpan di server
              <?php else: ?>
                <i class="bi bi-cloud-upload me-1"></i> Tersimpan otomatis ke server
              <?php endif; ?>
            </span>
          </div>

          <h1 class="h3 fw-bold text-navy mb-1" id="lkpdMainTitle"><?= e($lkpd['judul_lkpd']) ?></h1>
          <p class="text-secondary small mb-1" id="lkpdSubtitle"><strong>Petunjuk:</strong> <?= e($lkpd['instruksi']) ?></p>
          <p class="text-muted small mb-0"><strong>Tujuan:</strong> <?= e($lkpd['tujuan_pembelajaran']) ?></p>
        </div>

        <a href="<?= e(base_url('e-lkpd.php')) ?>" class="btn btn-sm btn-outline-secondary rounded-pill px-3 flex-shrink-0">
          <i class="bi bi-arrow-left me-1"></i> Kembali ke Daftar
        </a>
      </div>

      <?php if ($isSubmitted): ?>
        <div class="alert <?= $isGraded ? 'alert-success' : 'alert-primary' ?> border-0 rounded-4 shadow-sm p-3 p-md-4 mb-4">
          <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
            <div class="d-flex align-items-start gap-3">
              <i class="bi <?= $isGraded ? 'bi-patch-check-fill text-success' : 'bi-send-check-fill text-primary' ?> fs-2"></i>
              <div>
                <strong class="d-block">
                  <?= $isGraded ? 'Lembar Kerja Ini Sudah Dinilai Guru!' : 'Lembar Kerja Ini Sudah Dikumpulkan!' ?>
                </strong>
                <span class="small d-block">
                  <?php if (!empty($submission['submitted_at']) && ($subTs = strtotime((string) $submission['submitted_at'])) !== false): ?>
                    Dikumpulkan pada <?= e(date('d M Y, H:i', $subTs)) ?>.
                  <?php endif; ?>
                  <?php if ($isGraded): ?>
                    Nilai yang diperoleh: <strong><?= $submission['skor'] !== null ? (int) $submission['skor'] : 0 ?> / <?= (int) $lkpd['skor_maks'] ?></strong>.
                  <?php else: ?>
                    Jawabanmu sedang menunggu pemeriksaan guru dan ditampilkan dalam mode baca-saja.
                  <?php endif; ?>
                </span>
                <?php if ($isGraded && !empty($submission['umpan_balik_guru'])): ?>
                  <div class="mt-2 p-2 px-3 bg-white bg-opacity-75 rounded-3 small text-navy">
                    <strong>Catatan Guru:</strong> <?= e($submission['umpan_balik_guru']) ?>
                  </div>
                <?php endif; ?>
              </div>
            </div>
            <a href="<?= e(base_url('e-lkpd.php')) ?>" class="btn btn-sm <?= $isGraded ? 'btn-success' : 'btn-primary' ?> rounded-pill px-4 fw-bold">
              Kembali ke Daftar E-LKPD
            </a>
          </div>
        </div>
      <?php endif; ?>

      <!-- Form Submission Container -->
      <form id="formDetailLkpd" action="<?= e(base_url('actions/lkpd_save.php')) ?>" method="post" data-redirect="<?= e(base_url('e-lkpd.php')) ?>" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" id="hiddenLkpdId" name="lkpd_id" value="<?= $lkpdId ?>">
        <input type="hidden" name="kode_lkpd" value="<?= e($lkpd['kode_lkpd']) ?>">
        <input type="hidden" name="mode" id="hiddenLkpdMode" value="submit">

        <div class="row g-4">
          <!-- Left Column: Reading Material -->
          <div class="col-lg-6">
            <div class="sibaca-card p-4 h-100">
              <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                <h2 class="fs-6 fw-bold text-navy mb-0"><i class="bi bi-book-half text-primary me-2"></i>Teks Bacaan Referensi</h2>
                <div class="d-flex gap-2">
                  <button type="button" class="btn btn-sm btn-light border rounded-pill px-2 shadow-none" data-action="tts-read" data-target="#readingLkpdText">
                    <i class="bi bi-volume-up-fill me-1"></i> Dengar
                  </button>
                  <button type="button" class="btn btn-sm btn-light border rounded-pill px-2 shadow-none" data-action="toggle-font-size" data-target="#readingLkpdText">
                    <i class="bi bi-zoom-in me-1"></i> Zoom
                  </button>
                </div>
              </div>

              <?php if (!empty($lkpd['judul_materi']) && $lkpd['material_id'] !== null): ?>
                <div class="mb-3">
                  <a href="<?= e(base_url('detail-materi.php?id=' . (int) $lkpd['material_id'])) ?>" class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-3 py-2 text-decoration-none">
                    <i class="bi bi-journal-bookmark me-1"></i> Materi Terkait: <?= e($lkpd['judul_materi']) ?>
                  </a>
                </div>
              <?php endif; ?>

              <div id="readingLkpdText" class="reading-text-panel bg-light p-3 rounded-4 mb-3" style="max-height: 480px; overflow-y: auto;">
                <h3 class="h6 fw-bold text-primary mb-2" id="lkpdPassageTitle"><?= e($lkpd['judul_bacaan']) ?></h3>
                <div id="lkpdPassageBody">
                  <?php $totalPara = count($passageParagraphs); ?>
                  <?php foreach ($passageParagraphs as $pIdx => $pText): ?>
                    <p class="small text-secondary<?= $pIdx === $totalPara - 1 ? ' mb-0' : '' ?>"><?= nl2br(e($pText)) ?></p>
                  <?php endforeach; ?>
                </div>
              </div>

              <?php if (!empty($lkpd['tips_siswa'])): ?>
                <div class="p-3 bg-warning-subtle rounded-3 border border-warning-subtle small text-warning-emphasis" id="lkpdPassageTip">
                  <i class="bi bi-lightbulb-fill text-warning me-1"></i>
                  <strong>Tugasmu:</strong> <?= e($lkpd['tips_siswa']) ?>
                </div>
              <?php endif; ?>
            </div>
          </div>

          <!-- Right Column: Form Questions -->
          <div class="col-lg-6">
            <div class="sibaca-card p-4">
              <h2 class="fs-6 fw-bold text-navy mb-3"><i class="bi bi-pencil-fill text-danger me-2"></i>Lembar Jawaban Siswa</h2>

              <!-- Identity section -->
              <div class="row g-2 mb-3 p-3 bg-light rounded-4">
                <div class="col-md-6">
                  <label for="nama_kelompok" class="form-label-sibaca small" id="labelNamaSiswaLkpd">
                    <?= $isKelompok ? 'Nama Kelompok / Siswa:' : 'Nama Lengkap Siswa:' ?>
                  </label>
                  <input
                    type="text"
                    class="form-control form-control-sibaca form-control-sm"
                    id="nama_kelompok"
                    name="nama_pengirim"
                    value="<?= e($valNamaPengirim) ?>"
                    placeholder="<?= $isKelompok ? 'Kelompok Bintang 5' : 'Nama lengkap siswa' ?>"
                    required<?= $readonlyAttr ?>
                  >
                  <div class="invalid-feedback">Nama pengirim atau kelompok wajib diisi.</div>
                </div>
                <div class="col-md-6">
                  <label for="kelas_siswa" class="form-label-sibaca small">Kelas:</label>
                  <input
                    type="text"
                    class="form-control form-control-sibaca form-control-sm bg-white"
                    id="kelas_siswa"
                    value="<?= e($kelasNama) ?>"
                    readonly
                  >
                </div>
                <?php if ($isKelompok): ?>
                  <div class="col-12 mt-2" id="anggotaKelompokWrapper">
                    <label for="anggota_kelompok" class="form-label-sibaca small">Nama Anggota (pisahkan dengan koma):</label>
                    <input
                      type="text"
                      class="form-control form-control-sibaca form-control-sm"
                      id="anggota_kelompok"
                      name="anggota_kelompok"
                      value="<?= e($valAnggotaKelompok) ?>"
                      placeholder="Budi, Siti, Edo, Lani"<?= $readonlyAttr ?>
                    >
                  </div>
                <?php endif; ?>
              </div>

              <!-- Question 1: Gagasan Utama -->
              <div class="mb-3">
                <label for="gagasan_utama_lkpd" class="form-label-sibaca" id="labelLkpdQ1">
                  <?= e($lkpd['label_q1']) ?>
                </label>
                <textarea
                  class="form-control form-control-sibaca"
                  id="gagasan_utama_lkpd"
                  name="gagasan_utama"
                  rows="2"
                  placeholder="Tuliskan jawabanmu di sini..."
                  required<?= $readonlyAttr ?>
                ><?= e($valGagasanUtama) ?></textarea>
                <div class="invalid-feedback">Tuliskan gagasan utama terlebih dahulu.</div>
              </div>

              <!-- Question 2: Informasi Penting / Data Fakta -->
              <div class="mb-3">
                <label for="informasi_penting_lkpd" class="form-label-sibaca" id="labelLkpdQ2">
                  <?= e($lkpd['label_q2']) ?>
                </label>
                <textarea
                  class="form-control form-control-sibaca"
                  id="informasi_penting_lkpd"
                  name="informasi_penting"
                  rows="2"
                  placeholder="Tuliskan fakta atau data penting dari teks..."
                  required<?= $readonlyAttr ?>
                ><?= e($valInformasiPenting) ?></textarea>
                <div class="invalid-feedback">Tuliskan informasi penting dari teks bacaan.</div>
              </div>

              <!-- Question 3: Solusi / Jawaban LKPD -->
              <div class="mb-3">
                <label for="jawaban_lkpd" class="form-label-sibaca" id="labelLkpdQ3">
                  <?= e($lkpd['label_q3']) ?>
                </label>
                <textarea
                  class="form-control form-control-sibaca"
                  id="jawaban_lkpd"
                  name="jawaban_lkpd"
                  rows="3"
                  placeholder="Tuliskan analisis atau jawaban lengkapmu..."
                  required<?= $readonlyAttr ?>
                ><?= e($valJawabanLkpd) ?></textarea>
                <div class="invalid-feedback">Tuliskan jawaban analisis lengkapmu di bagian ini.</div>
              </div>

              <!-- Catatan Diskusi LKPD -->
              <div class="mb-4">
                <label for="catatan_lkpd" class="form-label-sibaca small">
                  Catatan Diskusi / Pertanyaan Tambahan (Opsional):
                </label>
                <input
                  type="text"
                  class="form-control form-control-sibaca"
                  id="catatan_lkpd"
                  name="catatan_lkpd"
                  value="<?= e($valCatatanLkpd) ?>"
                  placeholder="Tuliskan jika ada kendala saat diskusi..."<?= $readonlyAttr ?>
                >
              </div>

              <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 pt-3 border-top">
                <a href="<?= e(base_url('e-lkpd.php')) ?>" class="btn btn-outline-secondary rounded-pill px-3">
                  <?= $isSubmitted ? 'Kembali ke Daftar' : 'Batal' ?>
                </a>

                <?php if (!$isSubmitted): ?>
                  <div class="d-flex align-items-center flex-wrap gap-2">
                    <button type="button" id="btnSaveDraftLkpd" class="btn btn-outline-primary rounded-pill px-3">
                      <i class="bi bi-cloud-arrow-up me-1"></i> Simpan Draft
                    </button>
                    <button type="submit" id="btnSubmitLkpd" class="btn btn-sibaca-yellow">
                      <span>Kirim Lembar Kerja</span>
                      <i class="bi bi-send-check-fill ms-1"></i>
                    </button>
                  </div>
                <?php else: ?>
                  <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-3 py-2 fw-bold">
                    <i class="bi bi-check-circle-fill me-1"></i> Sudah Dikumpulkan
                  </span>
                <?php endif; ?>
              </div>

            </div>
          </div>
        </div>
      </form>

    </div>
  </main>

  <?php if (!$isSubmitted): ?>
    <div class="modal fade" id="lkpdConfirmModal" tabindex="-1" aria-labelledby="lkpdConfirmTitle" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content rounded-4 border-0 shadow">
          <div class="modal-header border-bottom-0 pb-0">
            <h2 class="modal-title h5 fw-bold text-navy" id="lkpdConfirmTitle">
              <i class="bi bi-send-check-fill text-primary me-2"></i>Kirim Lembar Kerja?
            </h2>
            <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal" aria-label="Tutup"></button>
          </div>
          <div class="modal-body small text-secondary">
            Setelah dikirim, lembar kerja E-LKPD ini akan masuk ke daftar penilaian guru dan ditampilkan dalam mode baca-saja. Pastikan semua jawaban sudah diperiksa dengan teliti.
          </div>
          <div class="modal-footer border-top-0 pt-0 flex-wrap gap-2">
            <button type="button" class="btn btn-outline-secondary rounded-pill px-4" data-bs-dismiss="modal">Periksa Lagi</button>
            <button type="button" class="btn btn-sibaca-yellow px-4" id="btnConfirmLkpdSubmit">
              <i class="bi bi-check2-circle me-1"></i> Ya, Kirim Sekarang
            </button>
          </div>
        </div>
      </div>
    </div>
  <?php endif; ?>

  <?php require __DIR__ . '/includes/footer.php'; ?>

  <script>
    window.SIBACA_LKPD_STATE = <?= $lkpdClientState ?>;
  </script>
  <!-- Bootstrap 5 Bundle JS -->
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <!-- SIBACA Core JS -->
  <script src="<?= e(asset_url('assets/js/main.js')) ?>"></script>
  <script>
    (function () {
      const state = window.SIBACA_LKPD_STATE || {};
      const isLocked = Boolean(state.isLocked);
      const saveUrl = state.saveUrl || 'actions/lkpd_save.php';
      const defaultRedirect = state.redirectUrl || 'e-lkpd.php';

      const form = document.getElementById('formDetailLkpd');
      const hiddenMode = document.getElementById('hiddenLkpdMode');
      const saveStatusEl = document.getElementById('lkpdSaveStatus');
      const btnDraft = document.getElementById('btnSaveDraftLkpd');
      const btnSubmit = document.getElementById('btnSubmitLkpd');

      if (!form || isLocked) return;

      let isSubmitting = false;
      let isDraftSaving = false;
      let pendingDraft = false;
      let draftTimer = null;

      function updateStatusBadge(type, text) {
        if (!saveStatusEl) return;
        const safeText = window.SIBACA?.escapeHtml(text) || text;
        if (type === 'saving') {
          saveStatusEl.className = 'badge bg-warning-subtle text-warning-emphasis border border-warning-subtle rounded-pill px-3 py-1 fw-semibold';
          saveStatusEl.innerHTML = '<i class="bi bi-arrow-repeat me-1"></i> ' + safeText;
        } else if (type === 'saved') {
          saveStatusEl.className = 'badge bg-info-subtle text-info-emphasis border border-info-subtle rounded-pill px-3 py-1 fw-semibold';
          saveStatusEl.innerHTML = '<i class="bi bi-cloud-check-fill me-1"></i> ' + safeText;
        } else if (type === 'error') {
          saveStatusEl.className = 'badge bg-danger-subtle text-danger border border-danger-subtle rounded-pill px-3 py-1 fw-semibold';
          saveStatusEl.innerHTML = '<i class="bi bi-exclamation-triangle-fill me-1"></i> ' + safeText;
        } else if (type === 'submitted') {
          saveStatusEl.className = 'badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-3 py-1 fw-semibold';
          saveStatusEl.innerHTML = '<i class="bi bi-lock-fill me-1"></i> ' + safeText;
        }
      }

      async function saveDraftToServer(showToast = false) {
        if (isSubmitting || isLocked) return;
        if (isDraftSaving) {
          pendingDraft = true;
          return;
        }

        isDraftSaving = true;
        updateStatusBadge('saving', 'Menyimpan draft...');
        const origDraftHtml = btnDraft ? btnDraft.innerHTML : '';
        if (showToast && btnDraft) {
          btnDraft.disabled = true;
          btnDraft.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Menyimpan...';
        }

        try {
          const formData = new FormData(form);
          formData.set('mode', 'draft');

          const response = await fetch(saveUrl, {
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
            throw new Error(payload.message || 'Gagal menyimpan draft E-LKPD.');
          }

          const timeLabel = payload.saved_at_label ? ` (${payload.saved_at_label})` : '';
          updateStatusBadge('saved', 'Draft tersimpan' + timeLabel);
          if (showToast) {
            window.SIBACA?.showSibacaToast('Draft Tersimpan', 'Jawaban sementaramu berhasil disimpan ke server.', 'info');
          }
        } catch (err) {
          updateStatusBadge('error', 'Gagal simpan draft');
          if (showToast) {
            window.SIBACA?.showSibacaToast('Gagal Simpan Draft', err?.message || 'Periksa koneksi internet lalu coba lagi.', 'warning');
          }
        } finally {
          isDraftSaving = false;
          if (showToast && btnDraft) {
            btnDraft.disabled = false;
            btnDraft.innerHTML = origDraftHtml;
          }
          if (pendingDraft && !isSubmitting) {
            pendingDraft = false;
            saveDraftToServer(false);
          }
        }
      }

      function scheduleAutoDraft() {
        if (isSubmitting || isLocked) return;
        if (draftTimer) clearTimeout(draftTimer);
        draftTimer = setTimeout(() => {
          saveDraftToServer(false);
        }, 900);
      }

      form.addEventListener('input', scheduleAutoDraft);
      form.addEventListener('change', scheduleAutoDraft);

      btnDraft?.addEventListener('click', (e) => {
        e.preventDefault();
        if (draftTimer) clearTimeout(draftTimer);
        saveDraftToServer(true);
      });

      const confirmModalEl = document.getElementById('lkpdConfirmModal');
      const confirmBtnEl = document.getElementById('btnConfirmLkpdSubmit');
      const confirmModal = (confirmModalEl && typeof bootstrap !== 'undefined')
        ? new bootstrap.Modal(confirmModalEl)
        : null;

      async function executeFinalSubmit() {
        if (isSubmitting || isLocked) return;

        if (draftTimer) {
          clearTimeout(draftTimer);
          draftTimer = null;
        }

        isSubmitting = true;
        if (hiddenMode) hiddenMode.value = 'submit';

        const origSubmitHtml = btnSubmit ? btnSubmit.innerHTML : '';
        if (btnSubmit) {
          btnSubmit.disabled = true;
          btnSubmit.innerHTML = '<span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>Mengirim...';
        }
        if (btnDraft) btnDraft.disabled = true;

        try {
          const formData = new FormData(form);
          formData.set('mode', 'submit');

          const response = await fetch(saveUrl, {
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
            throw new Error(payload.message || 'Gagal mengirim E-LKPD ke server.');
          }

          updateStatusBadge('submitted', 'Terkumpul');
          window.SIBACA?.playSuccessChime?.();
          window.SIBACA?.showSibacaToast('E-LKPD Terkumpul!', payload.message || 'Lembar kerja berhasil disimpan.', 'success');

          const target = payload.redirect_url || form.getAttribute('data-redirect') || defaultRedirect;
          setTimeout(() => {
            window.location.href = target;
          }, 1000);
        } catch (err) {
          isSubmitting = false;
          if (btnSubmit) {
            btnSubmit.disabled = false;
            btnSubmit.innerHTML = origSubmitHtml;
          }
          if (btnDraft) btnDraft.disabled = false;
          updateStatusBadge('error', 'Gagal mengirim');
          window.SIBACA?.showSibacaToast('Gagal Mengirim', err?.message || 'Terjadi gangguan jaringan saat mengirim lembar kerja.', 'warning');
        }
      }

      form.addEventListener('submit', (e) => {
        e.preventDefault();
        if (isSubmitting || isLocked) return;

        if (!form.checkValidity()) {
          form.classList.add('was-validated');
          const firstInvalid = form.querySelector(':invalid');
          firstInvalid?.scrollIntoView({ behavior: 'smooth', block: 'center' });
          firstInvalid?.focus({ preventScroll: true });
          window.SIBACA?.showSibacaToast('Isi Semua Bagian', 'Mohon lengkapi identitas dan seluruh pertanyaan E-LKPD terlebih dahulu.', 'warning');
          return;
        }

        if (confirmModal) {
          confirmModal.show();
        } else {
          executeFinalSubmit();
        }
      });

      confirmBtnEl?.addEventListener('click', () => {
        confirmModal?.hide();
        executeFinalSubmit();
      });
    })();
  </script>
</body>
</html>
