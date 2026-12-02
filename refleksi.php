<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/evaluation_service.php';

$actor = require_role(['siswa', 'guru', 'admin']);
$activeNav = 'refleksi';
$flash = get_flash();
$userId = (int) $actor['id'];

$editId = filter_input(INPUT_GET, 'edit_id', FILTER_VALIDATE_INT) ?: 0;
$editReflection = null;
$className = 'Kelas SIBACA';
$reflections = [];

$constraintLabels = sibaca_reflection_constraint_labels();
$feelingLabels = [
    'sangat_paham' => 'Sangat Paham',
    'cukup_paham'  => 'Cukup Paham',
    'kurang_paham' => 'Perlu Bimbingan',
];

try {
    $pdo = sibaca_db();

    // Ambil nama kelas utama siswa
    $stmtKelas = $pdo->prepare(
        "SELECT c.nama_kelas
         FROM class_enrollments ce
         INNER JOIN classes c ON c.id = ce.class_id AND c.is_active = 1
         WHERE ce.user_id = :uid AND ce.peran_kelas = 'siswa'
         ORDER BY ce.is_primary DESC, ce.id ASC
         LIMIT 1"
    );
    $stmtKelas->execute([':uid' => $userId]);
    $kelasVal = $stmtKelas->fetchColumn();
    if ($kelasVal !== false) {
        $className = (string) $kelasVal;
    }

    // Jika sedang membuka mode edit (?edit_id=...), validasi kepemilikan ketat
    if ($editId > 0) {
        $stmtEdit = $pdo->prepare(
            'SELECT r.*, c.nama_kelas
             FROM reflections r
             LEFT JOIN classes c ON c.id = r.class_id
             WHERE r.id = :rid
             LIMIT 1'
        );
        $stmtEdit->execute([':rid' => $editId]);
        $editRow = $stmtEdit->fetch();

        if ($editRow === false) {
            render_error_page(
                404,
                'Refleksi Tidak Ditemukan',
                'Catatan refleksi yang ingin diubah tidak ditemukan di basis data.',
                base_url('refleksi.php')
            );
        }

        if ((int) $editRow['user_id'] !== $userId) {
            render_error_page(
                403,
                'Akses Ditolak',
                'Kamu hanya diperbolehkan mengedit catatan refleksi milikmu sendiri.',
                base_url('refleksi.php')
            );
        }

        $editReflection = $editRow;
    }

    // Ambil seluruh riwayat refleksi milik pengguna yang sedang login
    $stmtList = $pdo->prepare(
        'SELECT r.*, c.nama_kelas
         FROM reflections r
         LEFT JOIN classes c ON c.id = r.class_id
         WHERE r.user_id = :uid
         ORDER BY r.created_at DESC, r.id DESC
         LIMIT 50'
    );
    $stmtList->execute([':uid' => $userId]);
    $reflections = $stmtList->fetchAll();
} catch (Throwable $e) {
    error_log('[SIBACA Refleksi Page] ' . $e->getMessage());
    $flash = [
        'type'    => 'danger',
        'title'   => 'Gangguan Koneksi Basis Data',
        'message' => 'Gagal memuat data refleksi dari MySQL.',
    ];
}

$selectedTopik = $editReflection !== null
    ? (string) $editReflection['topik_refleksi']
    : 'Refleksi Pembelajaran Teks Informasi & SQ3R';
$selectedTingkat = $editReflection !== null
    ? (string) $editReflection['tingkat_pemahaman']
    : 'sangat_paham';
$selectedKendala = $editReflection !== null
    ? (string) $editReflection['kendala_kategori']
    : '';
$selectedPengalaman = $editReflection !== null
    ? (string) $editReflection['hal_dipahami']
    : '';
$selectedKendalaDetail = $editReflection !== null
    ? (string) ($editReflection['kendala_detail'] ?? '')
    : '';
$selectedPesan = $editReflection !== null
    ? (string) ($editReflection['rencana_perbaikan'] ?? '')
    : '';

$reflectionConfigJson = json_encode([
    'baseUrl' => base_url('refleksi.php'),
    'saveUrl' => base_url('actions/reflection_save.php'),
    'editId'  => $editReflection !== null ? (int) $editReflection['id'] : 0,
], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE);
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Refleksi Pembelajaran Siswa - SIBACA</title>
  <meta name="description" content="Lembar refleksi diri siswa setelah mempelajari teks informasi dan metode SQ3R di SIBACA.">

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
          <li class="breadcrumb-item active" aria-current="page">Refleksi Belajar</li>
        </ol>
      </nav>

      <?php if ($flash !== null): ?>
        <div class="alert alert-<?= e((string) ($flash['type'] ?? 'info')) ?> border-0 shadow-sm rounded-4 mb-4" role="alert">
          <strong class="d-block"><?= e((string) ($flash['title'] ?? 'Pemberitahuan')) ?></strong>
          <span class="small"><?= e((string) ($flash['message'] ?? '')) ?></span>
        </div>
      <?php endif; ?>

      <!-- Header Card -->
      <div class="sibaca-header-card position-relative overflow-hidden mb-4">
        <div class="d-flex align-items-start align-items-sm-center flex-column flex-sm-row gap-3 gap-sm-4">
          <div class="sibaca-header-card-icon" style="background: #e0f2fe; color: #0284c7;">
            <i class="bi bi-chat-heart-fill"></i>
          </div>
          <div>
            <h1 class="h2 fw-bold text-navy mb-1">Lembar Refleksi Belajar</h1>
            <p class="text-secondary mb-0" style="max-width: 580px;">
              Bagikan perasaan, pemahaman baru, dan kendala yang kamu rasakan selama belajar membaca teks informasi dengan metode SQ3R.
            </p>
          </div>
        </div>

        <div class="bg-warning-subtle p-2 px-3 rounded-4 border border-warning-subtle small fw-bold text-warning-emphasis">
          <i class="bi bi-emoji-smile-fill text-warning me-1"></i>
          Refleksi membantu kita menjadi pembelajar mandiri!
        </div>
      </div>

      <!-- Reflection Form -->
      <div class="row justify-content-center">
        <div class="col-lg-9">
          <form id="formRefleksi" action="<?= e(base_url('actions/reflection_save.php')) ?>" method="post" novalidate class="sibaca-card p-4 p-md-5 mb-4">
            <?= csrf_field() ?>
            <input type="hidden" name="reflection_id" value="<?= $editReflection !== null ? (int) $editReflection['id'] : 0 ?>">

            <?php if ($editReflection !== null): ?>
              <div class="alert alert-info border-0 rounded-4 small d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
                <span><i class="bi bi-pencil-square me-1"></i> Sedang memperbarui catatan refleksi yang dipilih.</span>
                <a href="<?= e(base_url('refleksi.php')) ?>" class="btn btn-sm btn-outline-secondary rounded-pill px-3">Batal Edit</a>
              </div>
            <?php endif; ?>

            <div class="row g-3 mb-4">
              <div class="col-md-6">
                <label for="username_refleksi" class="form-label-sibaca">Nama Siswa:</label>
                <input type="text" class="form-control form-control-sibaca bg-light" id="username_refleksi" value="<?= e((string) $actor['nama_lengkap']) ?>" readonly>
              </div>
              <div class="col-md-6">
                <label for="kelas_refleksi" class="form-label-sibaca">Kelas:</label>
                <input type="text" class="form-control form-control-sibaca bg-light" id="kelas_refleksi" value="<?= e($className) ?>" readonly>
              </div>
            </div>

            <div class="mb-4">
              <label for="topik_refleksi" class="form-label-sibaca">Topik Pembelajaran:</label>
              <input type="text" class="form-control form-control-sibaca" id="topik_refleksi" name="topik_refleksi" maxlength="180" value="<?= e($selectedTopik) ?>" required>
              <div class="invalid-feedback">Topik pembelajaran wajib diisi.</div>
            </div>

            <!-- Question 1: Tingkat Pemahaman -->
            <fieldset class="mb-4">
              <legend class="form-label-sibaca mb-2 d-block">
                1. Bagaimana tingkat pemahamanmu terhadap materi teks informasi setelah menggunakan SIBACA?
              </legend>

              <div class="row g-2">
                <div class="col-md-4">
                  <label class="choice-card-option" for="tingkat_sangat_paham">
                    <input type="radio" name="tingkat_pemahaman" id="tingkat_sangat_paham" value="sangat_paham" required <?= $selectedTingkat === 'sangat_paham' ? 'checked' : '' ?>>
                    <span class="choice-card-body p-3 text-center d-flex flex-column align-items-center">
                      <span class="fs-2 mb-1">😃</span>
                      <strong class="text-navy small">Sangat Paham</strong>
                      <span class="text-muted small">Mengerti seluruh konsep &amp; langkah SQ3R</span>
                    </span>
                  </label>
                </div>
                <div class="col-md-4">
                  <label class="choice-card-option" for="tingkat_cukup_paham">
                    <input type="radio" name="tingkat_pemahaman" id="tingkat_cukup_paham" value="cukup_paham" <?= $selectedTingkat === 'cukup_paham' ? 'checked' : '' ?>>
                    <span class="choice-card-body p-3 text-center d-flex flex-column align-items-center">
                      <span class="fs-2 mb-1">🙂</span>
                      <strong class="text-navy small">Cukup Paham</strong>
                      <span class="text-muted small">Paham sebagian besar, butuh latihan lagi</span>
                    </span>
                  </label>
                </div>
                <div class="col-md-4">
                  <label class="choice-card-option" for="tingkat_kurang_paham">
                    <input type="radio" name="tingkat_pemahaman" id="tingkat_kurang_paham" value="kurang_paham" <?= $selectedTingkat === 'kurang_paham' ? 'checked' : '' ?>>
                    <span class="choice-card-body p-3 text-center d-flex flex-column align-items-center">
                      <span class="fs-2 mb-1">🤔</span>
                      <strong class="text-navy small">Perlu Bimbingan</strong>
                      <span class="text-muted small">Masih bingung di beberapa bagian</span>
                    </span>
                  </label>
                </div>
              </div>
            </fieldset>

            <!-- Question 2: Kesulitan Belajar -->
            <div class="mb-4">
              <label for="kesulitan_belajar" class="form-label-sibaca">
                2. Apa bagian yang paling menantang atau sulit bagimu selama membaca teks informasi?
              </label>
              <select class="form-select form-control-sibaca" id="kesulitan_belajar" name="kesulitan_belajar" required>
                <option value="" disabled <?= $selectedKendala === '' ? 'selected' : '' ?>>Pilih kendala yang kamu temui...</option>
                <?php foreach ($constraintLabels as $kVal => $kLabel): ?>
                  <option value="<?= e($kVal) ?>" <?= $selectedKendala === $kVal ? 'selected' : '' ?>>
                    <?= e($kLabel) ?>
                  </option>
                <?php endforeach; ?>
              </select>
              <div class="invalid-feedback">Pilih salah satu kendala belajar yang kamu temui.</div>
            </div>

            <!-- Optional Detail Kendala -->
            <div class="mb-4">
              <label for="kendala_detail" class="form-label-sibaca">
                Catatan Tambahan Kendala (Opsional):
              </label>
              <input type="text" class="form-control form-control-sibaca" id="kendala_detail" name="kendala_detail" maxlength="2000" value="<?= e($selectedKendalaDetail) ?>" placeholder="Misalnya: istilah 'kondensasi' atau menentukan kalimat utama paragraf...">
            </div>

            <!-- Question 3: Pengalaman Belajar SQ3R -->
            <div class="mb-4">
              <label for="pengalaman_belajar" class="form-label-sibaca">
                3. Tahap mana dari metode SQ3R (Survey, Question, Read, Recite, Review) yang paling membantumu? Mengapa?
              </label>
              <textarea class="form-control form-control-sibaca" id="pengalaman_belajar" name="pengalaman_belajar" rows="3" minlength="5" placeholder="Contoh: Tahap Question sangat membantu saya karena membuat saya penasaran mencari jawaban saat mulai membaca..." required><?= e($selectedPengalaman) ?></textarea>
              <div class="invalid-feedback">Ceritakan pengalaman belajarmu minimal 5 karakter.</div>
            </div>

            <!-- Question 4: Pesan & Saran Siswa -->
            <div class="mb-4">
              <label for="pesan_siswa" class="form-label-sibaca">
                4. Tuliskan pesan, kesan, atau ide untuk guru dan pembelajaran berikutnya:
              </label>
              <textarea class="form-control form-control-sibaca" id="pesan_siswa" name="pesan_siswa" rows="3" placeholder="Tuliskan saran atau pesanmu dengan sopan..."><?= e($selectedPesan) ?></textarea>
            </div>

            <div class="mascot-tip-pill mb-4">
              <img src="<?= e(asset_url('assets/images/mascot.jpg')) ?>" alt="Maskot SIBACA">
              <div>
                <strong>Jawabanmu jujur dan hebat!</strong> Guru senang membaca cerita belajarmu hari ini.
              </div>
            </div>

            <div class="d-flex justify-content-between align-items-center pt-3 border-top flex-wrap gap-2">
              <a href="<?= e(base_url($editReflection !== null ? 'refleksi.php' : 'index.php')) ?>" class="btn btn-outline-secondary rounded-pill px-4">Batal</a>
              <button type="submit" id="btnSubmitRefleksi" class="btn btn-sibaca-yellow px-4 px-sm-5 py-2 w-100 w-sm-auto">
                <span><?= $editReflection !== null ? 'Simpan Perubahan Refleksi' : 'Kirim Refleksi Saya' ?></span>
                <i class="bi bi-send-fill ms-2"></i>
              </button>
            </div>
          </form>

          <!-- Reflection History Card -->
          <section id="reflectionHistorySection" class="sibaca-card p-4 p-md-5">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
              <h2 class="h5 fw-bold text-navy mb-0">
                <i class="bi bi-journal-bookmark-fill text-primary me-2"></i>Catatan Refleksimu di SIBACA
              </h2>
              <span id="reflectionHistoryCount" class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-3 py-1 fw-semibold">
                <?= count($reflections) ?> Catatan
              </span>
            </div>

            <div id="reflectionHistoryEmpty" class="text-center py-4 text-muted small<?= empty($reflections) ? '' : ' d-none' ?>">
              <i class="bi bi-chat-square-text fs-2 d-block mb-2 text-secondary"></i>
              Belum ada catatan refleksi yang tersimpan. Tulis refleksi pertamamu pada formulir di atas!
            </div>

            <div id="reflectionHistoryList">
              <?php foreach ($reflections as $r): ?>
                <?php
                  $tPem = (string) $r['tingkat_pemahaman'];
                  $kKat = (string) $r['kendala_kategori'];
                  $rTs = strtotime((string) $r['created_at']);
                  $rDate = $rTs !== false ? date('d M Y, H:i', $rTs) : (string) $r['created_at'];
                  $badgeColor = match ($tPem) {
                      'sangat_paham' => 'bg-success-subtle text-success border-success-subtle',
                      'cukup_paham'  => 'bg-primary-subtle text-primary border-primary-subtle',
                      default        => 'bg-warning-subtle text-warning-emphasis border-warning-subtle',
                  };
                ?>
                <div class="p-3 p-md-4 bg-light rounded-4 border mb-3" data-reflection-id="<?= (int) $r['id'] ?>">
                  <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-2">
                    <div class="d-flex align-items-center gap-2">
                      <span class="fs-3 lh-1"><?= e((string) $r['emotikon_perasaan']) ?></span>
                      <div>
                        <h3 class="h6 fw-bold text-navy mb-0"><?= e((string) $r['topik_refleksi']) ?></h3>
                        <div class="small text-muted">
                          <i class="bi bi-calendar3 me-1"></i><?= e($rDate) ?>
                          <?php if (!empty($r['nama_kelas'])): ?>
                            &bull; <?= e((string) $r['nama_kelas']) ?>
                          <?php endif; ?>
                        </div>
                      </div>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                      <span class="badge <?= $badgeColor ?> border rounded-pill px-3 py-1 fw-semibold">
                        <?= e($feelingLabels[$tPem] ?? $tPem) ?>
                      </span>
                      <a href="<?= e(base_url('refleksi.php?edit_id=' . (int) $r['id'])) ?>" class="btn btn-sm btn-outline-primary rounded-pill px-3">
                        <i class="bi bi-pencil-square me-1"></i> Edit
                      </a>
                    </div>
                  </div>
                  <div class="small text-secondary mb-1">
                    <strong class="text-navy">Tantangan Belajar:</strong> <?= e($constraintLabels[$kKat] ?? $kKat) ?>
                    <?php if (!empty($r['kendala_detail'])): ?>
                      (<?= e((string) $r['kendala_detail']) ?>)
                    <?php endif; ?>
                  </div>
                  <div class="small text-secondary mb-1">
                    <strong class="text-navy">Pengalaman SQ3R / Pemahaman:</strong> <?= e((string) $r['hal_dipahami']) ?>
                  </div>
                  <?php if (!empty($r['rencana_perbaikan'])): ?>
                    <div class="small text-secondary mb-0">
                      <strong class="text-navy">Pesan &amp; Rencana Belajar:</strong> <?= e((string) $r['rencana_perbaikan']) ?>
                    </div>
                  <?php endif; ?>
                </div>
              <?php endforeach; ?>
            </div>
          </section>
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
    window.SIBACA_REFLECTION_CONFIG = <?= $reflectionConfigJson ?>;
  </script>
  <script src="<?= e(asset_url('assets/js/refleksi.js')) ?>"></script>
</body>
</html>
