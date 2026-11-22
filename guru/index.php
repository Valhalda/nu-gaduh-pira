<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/bootstrap.php';

// Guard ketat: Siswa yang mencoba mengetik URL /SIBACA/guru/index.php langsung diblokir (403)
$user = require_role(['guru', 'admin']);
$flash = get_flash();

$classes = [];
$students = [];

try {
    $pdo = sibaca_db();

    if ($user['role'] === 'admin') {
        $stmtClasses = $pdo->query(
            "SELECT c.id, c.kode_kelas, c.nama_kelas, c.tingkat, c.tahun_ajaran, u.nama_lengkap AS nama_wali
             FROM classes c
             LEFT JOIN users u ON u.id = c.wali_guru_id
             WHERE c.is_active = 1
             ORDER BY c.nama_kelas ASC"
        );
        $classes = $stmtClasses->fetchAll();

        $stmtStudents = $pdo->query(
            "SELECT s.id, s.username, s.nama_lengkap, s.xp_total, c.id AS class_id, c.nama_kelas
             FROM users s
             INNER JOIN class_enrollments ce ON ce.user_id = s.id AND ce.peran_kelas = 'siswa'
             INNER JOIN classes c ON c.id = ce.class_id AND c.is_active = 1
             WHERE s.role = 'siswa' AND s.is_active = 1
             ORDER BY c.nama_kelas ASC, s.nama_lengkap ASC"
        );
        $students = $stmtStudents->fetchAll();
    } else {
        $guruId = (int) $user['id'];

        $stmtClasses = $pdo->prepare(
            "SELECT DISTINCT c.id, c.kode_kelas, c.nama_kelas, c.tingkat, c.tahun_ajaran
             FROM classes c
             LEFT JOIN class_enrollments ce
                ON ce.class_id = c.id
               AND ce.user_id = :guru_enroll_id
               AND ce.peran_kelas = 'guru_pengampu'
             WHERE c.is_active = 1
               AND (c.wali_guru_id = :guru_wali_id OR ce.user_id IS NOT NULL)
             ORDER BY c.nama_kelas ASC"
        );
        $stmtClasses->execute([
            ':guru_enroll_id' => $guruId,
            ':guru_wali_id'   => $guruId,
        ]);
        $classes = $stmtClasses->fetchAll();

        $stmtStudents = $pdo->prepare(
            "SELECT DISTINCT s.id, s.username, s.nama_lengkap, s.xp_total, c.id AS class_id, c.nama_kelas
             FROM users s
             INNER JOIN class_enrollments ce_s
                ON ce_s.user_id = s.id
               AND ce_s.peran_kelas = 'siswa'
             INNER JOIN classes c
                ON c.id = ce_s.class_id
               AND c.is_active = 1
             LEFT JOIN class_enrollments ce_g
                ON ce_g.class_id = c.id
               AND ce_g.user_id = :guru_enroll_id
               AND ce_g.peran_kelas = 'guru_pengampu'
             WHERE s.role = 'siswa'
               AND s.is_active = 1
               AND (c.wali_guru_id = :guru_wali_id OR ce_g.user_id IS NOT NULL)
             ORDER BY c.nama_kelas ASC, s.nama_lengkap ASC"
        );
        $stmtStudents->execute([
            ':guru_enroll_id' => $guruId,
            ':guru_wali_id'   => $guruId,
        ]);
        $students = $stmtStudents->fetchAll();
    }
} catch (Throwable $e) {
    error_log('[SIBACA Guru Panel] ' . $e->getMessage());
    render_error_page(500, 'Gangguan Memuat Data Kelas', 'Data kelas guru belum dapat dimuat saat ini.', base_url('login.php'));
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Panel Guru - SIBACA</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <link rel="stylesheet" href="<?= e(asset_url('assets/css/style.css')) ?>">
</head>
<body class="d-flex flex-column min-vh-100">

  <nav class="navbar navbar-expand-lg navbar-sibaca" aria-label="Navigasi Panel Guru">
    <div class="container">
      <a class="navbar-brand navbar-brand-sibaca" href="<?= e(base_url('guru/index.php')) ?>">
        <img src="<?= e(asset_url('assets/images/logo-sibaca.svg')) ?>" alt="SIBACA Logo" width="140" height="42">
      </a>

      <div class="d-flex align-items-center gap-2 flex-wrap">
        <a href="<?= e(base_url('dashboard.php')) ?>" class="btn btn-sm btn-outline-primary rounded-pill px-3">
          <i class="bi bi-eye me-1"></i> Pratinjau Siswa
        </a>
        <?php if ($user['role'] === 'admin'): ?>
          <a href="<?= e(base_url('admin/index.php')) ?>" class="btn btn-sm btn-outline-dark rounded-pill px-3">
            <i class="bi bi-shield-lock-fill me-1"></i> Panel Admin
          </a>
        <?php endif; ?>
        <form action="<?= e(base_url('actions/auth_logout.php')) ?>" method="post" class="d-inline">
          <?= csrf_field() ?>
          <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill px-3">
            <i class="bi bi-box-arrow-right me-1"></i> Keluar
          </button>
        </form>
      </div>
    </div>
  </nav>

  <main class="flex-grow-1 py-4">
    <div class="container">
      <?php if ($flash !== null): ?>
        <div class="alert alert-<?= e($flash['type']) ?> border-0 rounded-4 shadow-sm mb-4" role="alert">
          <strong><?= e($flash['title']) ?>:</strong> <?= e($flash['message']) ?>
        </div>
      <?php endif; ?>

      <div class="sibaca-header-card mb-4">
        <div>
          <span class="badge bg-dark text-white rounded-pill px-3 py-1 mb-2">
            Panel Pendidik Terproteksi (<?= e(strtoupper($user['role'])) ?>)
          </span>
          <h1 class="h3 fw-bold text-navy mb-1">Selamat Datang, <?= e($user['nama_lengkap']) ?></h1>
          <p class="small text-secondary mb-0">
            Menampilkan hanya kelas dan siswa yang berada di bawah tanggung jawab Bapak/Ibu Guru.
          </p>
        </div>
      </div>

      <div class="row g-4">
        <div class="col-lg-4">
          <div class="sibaca-card p-4 h-100">
            <h2 class="h6 fw-bold text-navy mb-3"><i class="bi bi-building text-primary me-2"></i>Kelas Binaan</h2>
            <?php if (empty($classes)): ?>
              <p class="small text-muted mb-0">Belum ada kelas binaan yang ditugaskan.</p>
            <?php else: ?>
              <ul class="list-group list-group-flush">
                <?php foreach ($classes as $cls): ?>
                  <li class="list-group-item px-0">
                    <div class="fw-bold text-navy small"><?= e($cls['nama_kelas']) ?></div>
                    <div class="small text-muted">
                      Kode: <?= e($cls['kode_kelas']) ?> &middot; <?= e($cls['tahun_ajaran']) ?>
                    </div>
                  </li>
                <?php endforeach; ?>
              </ul>
            <?php endif; ?>
          </div>
        </div>

        <div class="col-lg-8">
          <div class="sibaca-card p-4 h-100">
            <h2 class="h6 fw-bold text-navy mb-3"><i class="bi bi-people-fill text-success me-2"></i>Daftar Siswa Kelas Binaan</h2>
            <?php if (empty($students)): ?>
              <p class="small text-muted mb-0">Belum ada siswa terdaftar di kelas binaan Anda.</p>
            <?php else: ?>
              <div class="table-responsive">
                <table class="table table-hover align-middle small mb-0">
                  <thead class="table-light">
                    <tr>
                      <th>NISN</th>
                      <th>Nama Lengkap</th>
                      <th>Kelas</th>
                      <th>XP</th>
                      <th class="text-end">Aksi</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php foreach ($students as $st): ?>
                      <tr>
                        <td class="font-monospace"><?= e($st['username']) ?></td>
                        <td class="fw-semibold text-navy"><?= e($st['nama_lengkap']) ?></td>
                        <td><span class="badge bg-primary-subtle text-primary rounded-pill"><?= e($st['nama_kelas']) ?></span></td>
                        <td><?= (int) $st['xp_total'] ?> XP</td>
                        <td class="text-end">
                          <a href="<?= e(base_url('guru/siswa_detail.php?id=' . (int) $st['id'])) ?>" class="btn btn-sm btn-outline-primary rounded-pill px-3">
                            Lihat Progres
                          </a>
                        </td>
                      </tr>
                    <?php endforeach; ?>
                  </tbody>
                </table>
              </div>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </div>
  </main>

  <footer class="footer-sibaca" role="contentinfo">
    <div class="container text-center small text-muted">
      &copy; 2026 SIBACA. Panel Guru Terproteksi.
    </div>
  </footer>
</body>
</html>
