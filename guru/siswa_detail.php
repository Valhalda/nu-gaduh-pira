<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_once dirname(__DIR__) . '/includes/teacher_dashboard_service.php';

// 1. Wajib role guru atau admin
$actor = require_role(['guru', 'admin']);
$flash = get_flash();
$studentId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: 0;

try {
    $pdo = sibaca_db();
    // 2. Guard ketat: Guru A tidak boleh mengakses siswa kelas Guru B (403 Forbidden)
    $studentRow = require_student_scope($pdo, (int) $studentId);
    $detail = sibaca_get_student_monitoring_detail($pdo, $studentRow);
} catch (Throwable $e) {
    error_log('[SIBACA Guru Student Detail] ' . $e->getMessage());
    render_error_page(500, 'Gangguan Memuat Detail Siswa', 'Detail progres siswa gagal dimuat.', base_url('guru/index.php'));
}

$student = $detail['student'];
$mp = $detail['module_progress'];
$qs = $detail['quest_summary'];
$badges = $detail['badges'];
$materials = $detail['materials'];
$sq3rList = $detail['sq3r_submissions'];
$lkpdList = $detail['lkpd_list'];
$practiceList = $detail['practice_attempts'];
$questRows = $detail['quest_rows'];
$questSubs = $detail['quest_submissions'];
$evalSessions = $detail['evaluation_sessions'];
$evalEssaysBySes = $detail['eval_essays_by_ses'];
$reflections = $detail['reflections'];
$xpLogs = $detail['xp_logs'];

$constraintLabels = sibaca_reflection_constraint_labels();
$feelingLabels = [
    'sangat_paham' => 'Sangat Paham',
    'cukup_paham'  => 'Cukup Paham',
    'kurang_paham' => 'Perlu Bimbingan',
];

$studentChartsJson = json_encode([
    'score_trend' => $detail['score_timeline_chart'],
], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE);
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Detail Perkembangan Siswa: <?= e($student['nama_lengkap']) ?> - SIBACA</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <link rel="stylesheet" href="<?= e(asset_url('assets/css/style.css')) ?>">
</head>
<body class="d-flex flex-column min-vh-100">

  <nav class="navbar navbar-expand-lg navbar-sibaca d-print-none" aria-label="Navigasi Detail Siswa">
    <div class="container flex-wrap gap-2">
      <a class="navbar-brand navbar-brand-sibaca" href="<?= e(base_url('guru/index.php')) ?>">
        <img src="<?= e(asset_url('assets/images/logo-sibaca.svg')) ?>" alt="SIBACA Logo" width="140" height="42">
      </a>
      <div class="d-flex align-items-center gap-2 flex-wrap">
        <a href="<?= e(base_url('guru/index.php')) ?>" class="btn btn-sm btn-outline-secondary rounded-pill px-3">
          <i class="bi bi-arrow-left me-1"></i> Dashboard Guru
        </a>
        <?php if ($actor['role'] === 'admin'): ?>
          <a href="<?= e(base_url('admin/index.php')) ?>" class="btn btn-sm btn-outline-dark rounded-pill px-3">
            <i class="bi bi-shield-lock-fill me-1"></i> Dashboard Admin
          </a>
        <?php endif; ?>
        <button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-3" data-action="print-report">
          <i class="bi bi-printer me-1"></i> Cetak Laporan Siswa
        </button>
      </div>
    </div>
  </nav>

  <main class="flex-grow-1 py-4">
    <div class="container">
      <?php if ($flash !== null): ?>
        <div class="alert alert-<?= e((string) ($flash['type'] ?? 'info')) ?> border-0 rounded-4 shadow-sm mb-4" role="alert">
          <strong><?= e((string) ($flash['title'] ?? 'Pemberitahuan')) ?>:</strong> <?= e((string) ($flash['message'] ?? '')) ?>
        </div>
      <?php endif; ?>

      <!-- Student Profile Summary Card -->
      <div class="sibaca-header-card mb-4">
        <div class="d-flex align-items-center gap-3 flex-wrap">
          <img src="<?= e(asset_url('assets/images/mascot.jpg')) ?>" alt="Foto Profil Siswa" class="rounded-circle border shadow-sm" width="68" height="68">
          <div>
            <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-3 py-1 mb-2">
              <i class="bi bi-shield-check me-1"></i> Akses Terverifikasi &bull; <?= e($student['kelas_nama']) ?>
            </span>
            <h1 class="h3 fw-bold text-navy mb-1"><?= e($student['nama_lengkap']) ?></h1>
            <p class="small text-secondary mb-0">
              NISN: <strong class="font-monospace"><?= e($student['username']) ?></strong> &middot;
              Pangkat: <strong class="text-primary"><?= e($student['rank_name']) ?> (Tier <?= (int) $student['rank_tier'] ?>)</strong> &middot;
              Pemantau: <strong><?= e((string) $actor['nama_lengkap']) ?></strong>
            </p>
          </div>
        </div>

        <div class="d-flex gap-3 flex-wrap">
          <div class="bg-light border rounded-4 px-3 py-2 text-center">
            <div class="small text-muted">Total XP</div>
            <div class="fs-4 fw-bold text-warning-emphasis"><?= (int) $student['xp_total'] ?> XP</div>
          </div>
          <div class="bg-light border rounded-4 px-3 py-2 text-center">
            <div class="small text-muted">Misi Game</div>
            <div class="fs-4 fw-bold text-primary"><?= (int) $qs['completed_quests'] ?>/<?= (int) $qs['total_quests'] ?></div>
          </div>
          <div class="bg-light border rounded-4 px-3 py-2 text-center">
            <div class="small text-muted">Lencana</div>
            <div class="fs-4 fw-bold text-success"><?= (int) $badges['unlocked_count'] ?>/<?= (int) $badges['total_count'] ?></div>
          </div>
        </div>
      </div>

      <!-- Quick Jump Links -->
      <div class="d-flex flex-wrap gap-2 mb-4 d-print-none">
        <a href="#section-materi" class="btn btn-sm btn-light border rounded-pill px-3">Materi</a>
        <a href="#section-sq3r" class="btn btn-sm btn-light border rounded-pill px-3">Aktivitas SQ3R</a>
        <a href="#section-lkpd" class="btn btn-sm btn-light border rounded-pill px-3">E-LKPD &amp; Nilai</a>
        <a href="#section-latihan" class="btn btn-sm btn-light border rounded-pill px-3">Latihan Soal</a>
        <a href="#section-evaluasi" class="btn btn-sm btn-light border rounded-pill px-3">Evaluasi &amp; Uraian</a>
        <a href="#section-game" class="btn btn-sm btn-light border rounded-pill px-3">Game &amp; Lencana</a>
        <a href="#section-refleksi" class="btn btn-sm btn-light border rounded-pill px-3">Refleksi &amp; XP</a>
      </div>

      <!-- Ringkasan Modul + Grafik Perkembangan Nilai Siswa -->
      <div class="row g-4 mb-4">
        <div class="col-lg-5">
          <div class="sibaca-card p-4 h-100 mb-0">
            <h2 class="h6 fw-bold text-navy mb-3"><i class="bi bi-speedometer2 text-primary me-2"></i>Ringkasan Capaian Modul</h2>
            <div class="d-flex flex-column gap-3 small">
              <div>
                <div class="d-flex justify-content-between fw-semibold mb-1">
                  <span>Materi Bacaan</span>
                  <span><?= e($mp['materi']['meta']) ?> (<?= (int) $mp['materi']['pct'] ?>%)</span>
                </div>
                <div class="progress rounded-pill" style="height: 8px;"><div class="progress-bar bg-primary" style="width: <?= (int) $mp['materi']['pct'] ?>%"></div></div>
              </div>
              <div>
                <div class="d-flex justify-content-between fw-semibold mb-1">
                  <span>Aktivitas SQ3R</span>
                  <span><?= e($mp['sq3r']['meta']) ?> (<?= (int) $mp['sq3r']['pct'] ?>%)</span>
                </div>
                <div class="progress rounded-pill" style="height: 8px;"><div class="progress-bar" style="width: <?= (int) $mp['sq3r']['pct'] ?>%; background-color: #8b5cf6;"></div></div>
              </div>
              <div>
                <div class="d-flex justify-content-between fw-semibold mb-1">
                  <span>E-LKPD</span>
                  <span><?= e($mp['elkpd']['meta']) ?> (<?= (int) $mp['elkpd']['pct'] ?>%)</span>
                </div>
                <div class="progress rounded-pill" style="height: 8px;"><div class="progress-bar bg-success" style="width: <?= (int) $mp['elkpd']['pct'] ?>%"></div></div>
              </div>
              <div>
                <div class="d-flex justify-content-between fw-semibold mb-1">
                  <span>Latihan Terbaru</span>
                  <span><?= e($mp['latihan']['meta']) ?></span>
                </div>
                <div class="progress rounded-pill" style="height: 8px;"><div class="progress-bar bg-info" style="width: <?= (int) $mp['latihan']['pct'] ?>%"></div></div>
              </div>
              <div>
                <div class="d-flex justify-content-between fw-semibold mb-1">
                  <span>Evaluasi Sumatif Terbaru</span>
                  <span><?= e($mp['evaluasi']['meta']) ?></span>
                </div>
                <div class="progress rounded-pill" style="height: 8px;"><div class="progress-bar bg-warning" style="width: <?= (int) $mp['evaluasi']['pct'] ?>%"></div></div>
              </div>
            </div>
          </div>
        </div>

        <div class="col-lg-7">
          <div class="sibaca-card p-4 h-100 mb-0">
            <h2 class="h6 fw-bold text-navy mb-3"><i class="bi bi-graph-up-arrow text-success me-2"></i>Grafik Perkembangan Nilai Siswa</h2>
            <div id="chartScoreTrend"></div>
          </div>
        </div>
      </div>

      <!-- 1. Materi Belajar -->
      <section id="section-materi" class="sibaca-card p-4 mb-4">
        <h2 class="h6 fw-bold text-navy mb-3"><i class="bi bi-book-half text-primary me-2"></i>Materi Sudah &amp; Belum Diselesaikan</h2>
        <div class="table-responsive">
          <table class="table table-sm align-middle small mb-0">
            <thead class="table-light">
              <tr>
                <th>Topik</th>
                <th>Kategori</th>
                <th>Status</th>
                <th>Progres Baca</th>
                <th>Kuis Mini</th>
                <th>Terakhir Diakses</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($materials as $m): ?>
                <?php
                  $stMat = (string) $m['progress_status'];
                  $matBadge = match ($stMat) {
                      'selesai'       => '<span class="badge bg-success-subtle text-success">Selesai</span>',
                      'sedang_dibaca' => '<span class="badge bg-warning-subtle text-warning-emphasis">Sedang Dibaca</span>',
                      default         => '<span class="badge bg-light text-secondary border">Belum Mulai</span>',
                  };
                ?>
                <tr>
                  <td class="fw-semibold text-navy">#<?= (int) $m['urutan_topik'] ?>. <?= e((string) $m['judul_materi']) ?></td>
                  <td class="text-muted"><?= e((string) $m['kategori']) ?></td>
                  <td><?= $matBadge ?></td>
                  <td><?= (int) $m['persen_baca'] ?>%</td>
                  <td><?= $m['mini_quiz_passed'] ? '<span class="text-success fw-semibold">Lulus</span>' : '-' ?></td>
                  <td class="text-muted"><?= e($m['completed_at'] ?? $m['last_accessed_at'] ?? '-') ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </section>

      <!-- 2. Riwayat Aktivitas SQ3R -->
      <section id="section-sq3r" class="sibaca-card p-4 mb-4">
        <h2 class="h6 fw-bold text-navy mb-3"><i class="bi bi-diagram-3-fill text-purple me-2" style="color: #8b5cf6;"></i>Riwayat Aktivitas SQ3R</h2>
        <?php if (empty($sq3rList)): ?>
          <p class="small text-muted mb-0">Siswa belum memulai aktivitas SQ3R.</p>
        <?php else: ?>
          <div class="d-flex flex-column gap-3">
            <?php foreach ($sq3rList as $sq): ?>
              <div class="p-3 bg-light rounded-4 border small">
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
                  <strong class="text-navy"><?= e((string) ($sq['judul_bacaan'] ?: $sq['judul_teks'])) ?></strong>
                  <div>
                    <span class="badge <?= $sq['status'] === 'selesai' ? 'bg-success-subtle text-success' : 'bg-warning-subtle text-warning-emphasis' ?> rounded-pill px-3 py-1">
                      <?= $sq['status'] === 'selesai' ? 'Selesai (5/5)' : 'Draft (Tahap ' . (int) $sq['tahap_terakhir'] . '/5)' ?>
                    </span>
                    <span class="text-muted ms-2"><?= e((string) ($sq['submitted_at'] ?? $sq['updated_at'])) ?></span>
                  </div>
                </div>
                <div class="row g-2 text-secondary">
                  <div class="col-md-6"><strong>Pertanyaan (Question):</strong> <?= e((string) ($sq['pertanyaan_1'] ?: '-')) ?></div>
                  <div class="col-md-6"><strong>Kata Kunci (Read):</strong> <?= e((string) ($sq['kata_kunci'] ?: '-')) ?></div>
                  <div class="col-md-6"><strong>Gagasan Utama (Recite):</strong> <?= e((string) ($sq['gagasan_utama'] ?: '-')) ?></div>
                  <div class="col-md-6"><strong>Kesimpulan (Review):</strong> <?= e((string) ($sq['kesimpulan'] ?: '-')) ?></div>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </section>

      <!-- 3. Riwayat Pengumpulan & Penilaian E-LKPD -->
      <section id="section-lkpd" class="sibaca-card p-4 mb-4">
        <h2 class="h6 fw-bold text-navy mb-3"><i class="bi bi-journal-text text-success me-2"></i>Riwayat Pengumpulan &amp; Penilaian E-LKPD</h2>
        <div class="d-flex flex-column gap-3">
          <?php foreach ($lkpdList as $lk): ?>
            <?php $stLk = (string) $lk['status_pengerjaan']; ?>
            <div class="p-3 bg-light rounded-4 border small">
              <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
                <div>
                  <strong class="text-navy"><?= e((string) $lk['judul_lkpd']) ?></strong>
                  <span class="badge bg-white text-secondary border ms-1"><?= e(ucfirst((string) $lk['tipe_pengerjaan'])) ?></span>
                </div>
                <div>
                  <?php if ($stLk === 'dinilai'): ?>
                    <span class="badge bg-success-subtle text-success rounded-pill px-3 py-1">Dinilai: <?= (int) $lk['skor'] ?>/<?= (int) $lk['skor_maks'] ?></span>
                  <?php elseif ($stLk === 'terkumpul'): ?>
                    <span class="badge bg-warning-subtle text-warning-emphasis rounded-pill px-3 py-1">Terkumpul (Menunggu Nilai)</span>
                  <?php else: ?>
                    <span class="badge bg-secondary-subtle text-secondary rounded-pill px-3 py-1">Belum Dikumpulkan</span>
                  <?php endif; ?>
                </div>
              </div>

              <?php if (!empty($lk['submission_id']) && in_array($stLk, ['terkumpul', 'dinilai'], true)): ?>
                <div class="mb-2 text-secondary">
                  <div><strong>Pengirim:</strong> <?= e((string) $lk['nama_pengirim']) ?><?= !empty($lk['anggota_kelompok']) ? ' (Kelompok: ' . e((string) $lk['anggota_kelompok']) . ')' : '' ?> &middot; Dikumpulkan: <?= e((string) $lk['submitted_at']) ?></div>
                  <div class="mt-1"><strong>1. <?= e((string) $lk['label_q1']) ?></strong><br><?= e((string) $lk['gagasan_utama']) ?></div>
                  <div class="mt-1"><strong>2. <?= e((string) $lk['label_q2']) ?></strong><br><?= e((string) $lk['informasi_penting']) ?></div>
                  <div class="mt-1"><strong>3. <?= e((string) $lk['label_q3']) ?></strong><br><?= e((string) $lk['jawaban_lkpd']) ?></div>
                </div>

                <!-- Form Penilaian LKPD oleh Guru -->
                <form action="<?= e(base_url('actions/teacher_grade_save.php')) ?>" method="post" class="row g-2 align-items-end pt-2 border-top js-teacher-grade-form d-print-none">
                  <?= csrf_field() ?>
                  <input type="hidden" name="grade_type" value="lkpd_submission">
                  <input type="hidden" name="submission_id" value="<?= (int) $lk['submission_id'] ?>">
                  <input type="hidden" name="student_id" value="<?= (int) $student['id'] ?>">
                  <div class="col-sm-3">
                    <label for="lkpdSkor_<?= (int) $lk['submission_id'] ?>" class="form-label small fw-semibold text-navy mb-1">Skor LKPD (0&ndash;<?= (int) $lk['skor_maks'] ?>)</label>
                    <input type="number" id="lkpdSkor_<?= (int) $lk['submission_id'] ?>" name="skor" min="0" max="<?= (int) $lk['skor_maks'] ?>" class="form-control form-control-sm" value="<?= $lk['skor'] !== null ? (int) $lk['skor'] : '' ?>" required>
                  </div>
                  <div class="col-sm-6">
                    <label for="lkpdFb_<?= (int) $lk['submission_id'] ?>" class="form-label small fw-semibold text-navy mb-1">Umpan Balik Guru</label>
                    <input type="text" id="lkpdFb_<?= (int) $lk['submission_id'] ?>" name="umpan_balik_guru" maxlength="2000" class="form-control form-control-sm" value="<?= e((string) ($lk['umpan_balik_guru'] ?? '')) ?>" placeholder="Tulis masukan singkat untuk siswa...">
                  </div>
                  <div class="col-sm-3 text-sm-end">
                    <button type="submit" class="btn btn-sm btn-success rounded-pill px-3 w-100">
                      <i class="bi bi-check2-circle me-1"></i> Simpan Nilai LKPD
                    </button>
                  </div>
                </form>
              <?php endif; ?>
            </div>
          <?php endforeach; ?>
        </div>
      </section>

      <!-- 4. Riwayat Latihan Soal -->
      <section id="section-latihan" class="sibaca-card p-4 mb-4">
        <h2 class="h6 fw-bold text-navy mb-3"><i class="bi bi-pencil-square text-info me-2"></i>Riwayat Latihan Soal</h2>
        <?php if (empty($practiceList)): ?>
          <p class="small text-muted mb-0">Siswa belum mengerjakan latihan soal.</p>
        <?php else: ?>
          <div class="table-responsive">
            <table class="table table-sm align-middle small mb-0">
              <thead class="table-light">
                <tr>
                  <th>Paket Latihan</th>
                  <th>Benar / Total</th>
                  <th>Skor (%)</th>
                  <th>Waktu Submit</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($practiceList as $pa): ?>
                  <tr>
                    <td class="fw-semibold text-navy"><?= e((string) $pa['judul_paket']) ?></td>
                    <td><?= (int) $pa['jumlah_benar'] ?> / <?= (int) $pa['total_soal'] ?></td>
                    <td>
                      <span class="badge rounded-pill <?= (float) $pa['skor_persen'] >= 70 ? 'bg-success-subtle text-success' : 'bg-warning-subtle text-warning-emphasis' ?>">
                        <?= (int) round((float) $pa['skor_persen']) ?>/100
                      </span>
                    </td>
                    <td class="text-muted"><?= e((string) $pa['submitted_at']) ?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </section>

      <!-- 5. Riwayat Evaluasi Sumatif & Penilaian Jawaban Uraian -->
      <section id="section-evaluasi" class="sibaca-card p-4 mb-4">
        <h2 class="h6 fw-bold text-navy mb-3"><i class="bi bi-award-fill text-warning me-2"></i>Riwayat Evaluasi Sumatif &amp; Penilaian Uraian</h2>
        <?php if (empty($evalSessions)): ?>
          <p class="small text-muted mb-0">Siswa belum memiliki sesi evaluasi sumatif.</p>
        <?php else: ?>
          <div class="d-flex flex-column gap-3">
            <?php foreach ($evalSessions as $es): ?>
              <?php
                $sesId = (int) $es['id'];
                $isFinished = in_array((string) $es['status_sesi'], ['selesai', 'waktu_habis'], true);
                $essays = $evalEssaysBySes[$sesId] ?? [];
              ?>
              <div class="p-3 bg-light rounded-4 border small">
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
                  <div>
                    <strong class="text-navy"><?= e((string) $es['judul_evaluasi']) ?></strong>
                    <span class="text-muted ms-2"><?= e((string) ($es['submitted_at'] ?? $es['started_at'])) ?></span>
                  </div>
                  <div class="d-flex gap-2 align-items-center flex-wrap">
                    <?php if ($isFinished): ?>
                      <span class="badge bg-primary-subtle text-primary rounded-pill px-3 py-1">
                        PG: <?= (int) $es['jumlah_benar_pg'] ?>/<?= (int) $es['total_soal_pg'] ?> (<?= (int) round((float) $es['skor_pg']) ?>)
                      </span>
                      <span class="badge <?= (int) $es['status_tuntas'] === 1 ? 'bg-success text-white' : 'bg-warning text-dark' ?> rounded-pill px-3 py-1">
                        Skor Akhir: <?= (int) round((float) $es['skor_akhir']) ?>/100 (<?= e((string) ($es['predikat'] ?? '-')) ?>)
                      </span>
                      <a href="<?= e(base_url('hasil-evaluasi.php?session_id=' . $sesId . '&student_id=' . (int) $student['id'])) ?>" class="btn btn-sm btn-outline-primary rounded-pill px-3 d-print-none">
                        Buka Rapor
                      </a>
                    <?php else: ?>
                      <span class="badge bg-info-subtle text-info-emphasis rounded-pill px-3 py-1">Sedang Berlangsung</span>
                    <?php endif; ?>
                  </div>
                </div>

                <?php if ($isFinished && !empty($essays)): ?>
                  <?php foreach ($essays as $ey): ?>
                    <div class="p-2 bg-white rounded-3 border mb-2">
                      <div class="fw-semibold text-navy"><?= e((string) $ey['pertanyaan']) ?></div>
                      <div class="text-secondary mt-1">
                        <strong>Jawaban Siswa:</strong>
                        <?= trim((string) ($ey['jawaban_uraian'] ?? '')) !== '' ? e((string) $ey['jawaban_uraian']) : '<em class="text-muted">Tidak diisi</em>' ?>
                      </div>
                      <?php if (!empty($ey['rubrik_uraian'])): ?>
                        <div class="text-success mt-1"><strong>Rubrik Acuan:</strong> <?= e((string) $ey['rubrik_uraian']) ?></div>
                      <?php endif; ?>
                    </div>
                  <?php endforeach; ?>

                  <!-- Form Nilai Uraian & Umpan Balik Evaluasi -->
                  <form action="<?= e(base_url('actions/teacher_grade_save.php')) ?>" method="post" class="row g-2 align-items-end pt-2 border-top js-teacher-grade-form d-print-none">
                    <?= csrf_field() ?>
                    <input type="hidden" name="grade_type" value="evaluation_session">
                    <input type="hidden" name="session_id" value="<?= $sesId ?>">
                    <input type="hidden" name="student_id" value="<?= (int) $student['id'] ?>">
                    <div class="col-sm-3">
                      <label for="evalUraian_<?= $sesId ?>" class="form-label small fw-semibold text-navy mb-1">Nilai Uraian (0&ndash;100)</label>
                      <input type="number" id="evalUraian_<?= $sesId ?>" name="skor_uraian" min="0" max="100" step="1" class="form-control form-control-sm" value="<?= $es['skor_uraian'] !== null ? (int) round((float) $es['skor_uraian']) : '' ?>" required>
                    </div>
                    <div class="col-sm-6">
                      <label for="evalFb_<?= $sesId ?>" class="form-label small fw-semibold text-navy mb-1">Catatan Umpan Balik Guru</label>
                      <input type="text" id="evalFb_<?= $sesId ?>" name="umpan_balik_guru" maxlength="2000" class="form-control form-control-sm" value="<?= e((string) ($es['umpan_balik_guru'] ?? '')) ?>" placeholder="Tulis catatan evaluasi untuk siswa...">
                    </div>
                    <div class="col-sm-3 text-sm-end">
                      <button type="submit" class="btn btn-sm btn-primary rounded-pill px-3 w-100">
                        <i class="bi bi-check2-circle me-1"></i> Simpan Nilai Uraian
                      </button>
                    </div>
                  </form>
                <?php endif; ?>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </section>

      <!-- 6. Progres Misi Game & Lencana -->
      <section id="section-game" class="sibaca-card p-4 mb-4">
        <div class="row g-4">
          <div class="col-lg-7">
            <h2 class="h6 fw-bold text-navy mb-3"><i class="bi bi-compass-fill text-warning me-2"></i>Progres Misi Game 10 Level</h2>
            <div class="table-responsive">
              <table class="table table-sm align-middle small mb-0">
                <thead class="table-light">
                  <tr>
                    <th>Level</th>
                    <th>Judul Misi</th>
                    <th>Lokasi</th>
                    <th>Status</th>
                    <th>XP</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($questRows as $q): ?>
                    <tr>
                      <td class="fw-bold">#<?= (int) $q['level_number'] ?></td>
                      <td><?= e((string) $q['title']) ?></td>
                      <td><?= e((string) $q['location']) ?></td>
                      <td>
                        <span class="badge <?= $q['status_level'] === 'completed' ? 'bg-success-subtle text-success' : 'bg-light text-dark border' ?>">
                          <?= e((string) $q['status_level']) ?>
                        </span>
                      </td>
                      <td><?= (int) $q['xp_awarded'] ?> XP</td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          </div>

          <div class="col-lg-5">
            <h2 class="h6 fw-bold text-navy mb-3"><i class="bi bi-award text-success me-2"></i>Lencana Diperoleh (<?= (int) $badges['unlocked_count'] ?>/<?= (int) $badges['total_count'] ?>)</h2>
            <div class="d-flex flex-column gap-2 mb-3">
              <?php foreach ($badges['items'] as $b): ?>
                <div class="p-2 rounded-3 border d-flex align-items-center justify-content-between small <?= $b['is_unlocked'] ? 'bg-light' : 'opacity-75 bg-light' ?>">
                  <div class="d-flex align-items-center gap-2">
                    <i class="bi <?= e($b['icon_class']) ?> fs-5" style="color: <?= e($b['warna_hex']) ?>;"></i>
                    <div>
                      <div class="fw-semibold text-navy"><?= e($b['nama_lencana']) ?></div>
                      <div class="text-muted" style="font-size: 0.75rem;"><?= e($b['kategori']) ?></div>
                    </div>
                  </div>
                  <?php if ($b['is_unlocked']): ?>
                    <span class="badge bg-success-subtle text-success"><?= e($b['earned_at'] ?? 'Diraih') ?></span>
                  <?php else: ?>
                    <span class="badge bg-light text-muted border">Terkunci</span>
                  <?php endif; ?>
                </div>
              <?php endforeach; ?>
            </div>
          </div>
        </div>
      </section>

      <!-- 7. Refleksi Siswa & Riwayat XP -->
      <section id="section-refleksi" class="sibaca-card p-4 mb-0">
        <div class="row g-4">
          <div class="col-lg-7">
            <h2 class="h6 fw-bold text-navy mb-3"><i class="bi bi-chat-heart-fill text-info me-2"></i>Hasil Refleksi Siswa</h2>
            <?php if (empty($reflections)): ?>
              <p class="small text-muted mb-0">Siswa belum mengisi jurnal refleksi pembelajaran.</p>
            <?php else: ?>
              <div class="d-flex flex-column gap-2">
                <?php foreach ($reflections as $rf): ?>
                  <?php
                    $tPem = (string) $rf['tingkat_pemahaman'];
                    $kKat = (string) $rf['kendala_kategori'];
                  ?>
                  <div class="p-3 bg-light rounded-4 border small">
                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-1">
                      <strong class="text-navy"><?= e((string) $rf['emotikon_perasaan']) ?> <?= e((string) $rf['topik_refleksi']) ?></strong>
                      <span class="badge bg-white text-primary border rounded-pill"><?= e($feelingLabels[$tPem] ?? $tPem) ?></span>
                    </div>
                    <div class="text-secondary"><strong>Kendala:</strong> <?= e($constraintLabels[$kKat] ?? $kKat) ?></div>
                    <div class="text-secondary"><strong>Pemahaman SQ3R:</strong> <?= e((string) $rf['hal_dipahami']) ?></div>
                    <?php if (!empty($rf['rencana_perbaikan'])): ?>
                      <div class="text-secondary"><strong>Pesan Siswa:</strong> <?= e((string) $rf['rencana_perbaikan']) ?></div>
                    <?php endif; ?>
                  </div>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>
          </div>

          <div class="col-lg-5">
            <h2 class="h6 fw-bold text-navy mb-3"><i class="bi bi-lightning-charge-fill text-warning me-2"></i>Riwayat Perolehan XP</h2>
            <?php if (empty($xpLogs)): ?>
              <p class="small text-muted mb-0">Belum ada catatan XP.</p>
            <?php else: ?>
              <ul class="list-group list-group-flush small">
                <?php foreach ($xpLogs as $xp): ?>
                  <li class="list-group-item px-0 d-flex justify-content-between align-items-center">
                    <div>
                      <div class="fw-semibold text-navy"><?= e((string) $xp['keterangan']) ?></div>
                      <div class="text-muted" style="font-size: 0.75rem;"><?= e((string) $xp['created_at']) ?></div>
                    </div>
                    <span class="badge bg-warning-subtle text-warning-emphasis rounded-pill">+<?= (int) $xp['xp_amount'] ?> XP</span>
                  </li>
                <?php endforeach; ?>
              </ul>
            <?php endif; ?>
          </div>
        </div>
      </section>

    </div>
  </main>

  <?php require dirname(__DIR__) . '/includes/footer.php'; ?>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script src="<?= e(asset_url('assets/js/main.js')) ?>"></script>
  <script>
    window.SIBACA_MONITORING_DATA = <?= $studentChartsJson ?>;
  </script>
  <script src="<?= e(asset_url('assets/js/monitoring_charts.js')) ?>"></script>
  <script src="<?= e(asset_url('assets/js/monitoring_dashboard.js')) ?>"></script>
</body>
</html>
