<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/bootstrap.php';

// 1. Pastikan hanya guru atau admin yang boleh membuka halaman ini
$actor = require_role(['guru', 'admin']);

// 2. Ambil ID siswa dari query parameter dan validasi scope kepemilikan kelas guru
$studentId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: 0;

try {
    $pdo = sibaca_db();
    // Jika Guru A mencoba ?id=<siswa_kelas_guru_B>, middleware otomatis melempar 403 Forbidden
    $student = require_student_scope($pdo, (int) $studentId);

    $stmtProgress = $pdo->prepare(
        "SELECT q.level_number, q.title, q.location,
                COALESCE(sqp.status, IF(q.level_number = 1, 'available', 'locked')) AS status_level,
                COALESCE(sqp.xp_awarded, 0) AS xp_awarded,
                sqp.completed_at
         FROM quests q
         LEFT JOIN student_quest_progress sqp
           ON sqp.quest_id = q.id
          AND sqp.user_id = :student_id
         ORDER BY q.level_number ASC"
    );
    $stmtProgress->execute([':student_id' => (int) $student['id']]);
    $questRows = $stmtProgress->fetchAll();
} catch (Throwable $e) {
    error_log('[SIBACA Guru Student Detail] ' . $e->getMessage());
    render_error_page(500, 'Gangguan Memuat Detail Siswa', 'Detail progres siswa gagal dimuat.', base_url('guru/index.php'));
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Progres Siswa - Panel Guru SIBACA</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <link rel="stylesheet" href="<?= e(asset_url('assets/css/style.css')) ?>">
</head>
<body class="d-flex flex-column min-vh-100">

  <nav class="navbar navbar-expand-lg navbar-sibaca" aria-label="Navigasi Detail Siswa">
    <div class="container">
      <a class="navbar-brand navbar-brand-sibaca" href="<?= e(base_url('guru/index.php')) ?>">
        <img src="<?= e(asset_url('assets/images/logo-sibaca.svg')) ?>" alt="SIBACA Logo" width="140" height="42">
      </a>
      <a href="<?= e(base_url('guru/index.php')) ?>" class="btn btn-sm btn-outline-secondary rounded-pill px-3">
        <i class="bi bi-arrow-left me-1"></i> Kembali ke Daftar Siswa
      </a>
    </div>
  </nav>

  <main class="flex-grow-1 py-4">
    <div class="container">
      <div class="sibaca-card p-4 mb-4">
        <span class="badge bg-success-subtle text-success rounded-pill px-3 py-1 mb-2">
          Akses Terverifikasi untuk Wali/Pengampu Kelas
        </span>
        <h1 class="h4 fw-bold text-navy mb-1"><?= e($student['nama_lengkap']) ?></h1>
        <p class="small text-secondary mb-0">
          NISN: <strong class="font-monospace"><?= e($student['username']) ?></strong> &middot;
          Total XP: <strong><?= (int) $student['xp_total'] ?> XP</strong> &middot;
          Diakses oleh: <strong><?= e($actor['nama_lengkap']) ?></strong>
        </p>
      </div>

      <div class="sibaca-card p-4">
        <h2 class="h6 fw-bold text-navy mb-3">Progres Petualangan 10 Level</h2>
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
                  <td><?= e($q['title']) ?></td>
                  <td><?= e($q['location']) ?></td>
                  <td><span class="badge bg-light text-dark border"><?= e($q['status_level']) ?></span></td>
                  <td><?= (int) $q['xp_awarded'] ?> XP</td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </main>

</body>
</html>
