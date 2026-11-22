<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/bootstrap.php';

// Guard ketat: Siswa dan Guru yang mencoba membuka /SIBACA/admin/index.php langsung diblokir (403)
$user = require_role(['admin']);
$flash = get_flash();

$counts = ['users' => 0, 'classes' => 0, 'materials' => 0, 'quests' => 0];
$usersList = [];

try {
    $pdo = sibaca_db();
    $counts['users']     = (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
    $counts['classes']   = (int) $pdo->query('SELECT COUNT(*) FROM classes')->fetchColumn();
    $counts['materials'] = (int) $pdo->query('SELECT COUNT(*) FROM materials')->fetchColumn();
    $counts['quests']    = (int) $pdo->query('SELECT COUNT(*) FROM quests')->fetchColumn();

    $stmtUsers = $pdo->query(
        'SELECT id, username, nama_lengkap, role, xp_total, is_active, last_login_at
         FROM users
         ORDER BY FIELD(role, "admin", "guru", "siswa"), nama_lengkap ASC'
    );
    $usersList = $stmtUsers->fetchAll();
} catch (Throwable $e) {
    error_log('[SIBACA Admin Panel] ' . $e->getMessage());
    render_error_page(500, 'Gangguan Panel Admin', 'Ringkasan data sekolah gagal dimuat.', base_url('login.php'));
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Panel Administrator - SIBACA</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <link rel="stylesheet" href="<?= e(asset_url('assets/css/style.css')) ?>">
</head>
<body class="d-flex flex-column min-vh-100">

  <nav class="navbar navbar-expand-lg navbar-sibaca" aria-label="Navigasi Panel Admin">
    <div class="container">
      <a class="navbar-brand navbar-brand-sibaca" href="<?= e(base_url('admin/index.php')) ?>">
        <img src="<?= e(asset_url('assets/images/logo-sibaca.svg')) ?>" alt="SIBACA Logo" width="140" height="42">
      </a>
      <div class="d-flex align-items-center gap-2 flex-wrap">
        <a href="<?= e(base_url('guru/index.php')) ?>" class="btn btn-sm btn-outline-primary rounded-pill px-3">
          <i class="bi bi-mortarboard-fill me-1"></i> Panel Guru
        </a>
        <a href="<?= e(base_url('dashboard.php')) ?>" class="btn btn-sm btn-outline-secondary rounded-pill px-3">
          <i class="bi bi-grid me-1"></i> Ruang Siswa
        </a>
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
          <span class="badge bg-danger text-white rounded-pill px-3 py-1 mb-2">Khusus Administrator</span>
          <h1 class="h3 fw-bold text-navy mb-1">Panel Administrator SIBACA</h1>
          <p class="small text-secondary mb-0">Masuk sebagai <strong><?= e($user['nama_lengkap']) ?></strong> (<?= e($user['username']) ?>).</p>
        </div>
      </div>

      <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
          <div class="sibaca-card p-3 text-center">
            <div class="small text-muted">Total Akun</div>
            <div class="fs-3 fw-bold text-navy"><?= $counts['users'] ?></div>
          </div>
        </div>
        <div class="col-6 col-md-3">
          <div class="sibaca-card p-3 text-center">
            <div class="small text-muted">Kelas Aktif</div>
            <div class="fs-3 fw-bold text-primary"><?= $counts['classes'] ?></div>
          </div>
        </div>
        <div class="col-6 col-md-3">
          <div class="sibaca-card p-3 text-center">
            <div class="small text-muted">Materi Bacaan</div>
            <div class="fs-3 fw-bold text-success"><?= $counts['materials'] ?></div>
          </div>
        </div>
        <div class="col-6 col-md-3">
          <div class="sibaca-card p-3 text-center">
            <div class="small text-muted">Quest Game</div>
            <div class="fs-3 fw-bold text-warning"><?= $counts['quests'] ?></div>
          </div>
        </div>
      </div>

      <div class="sibaca-card p-4">
        <h2 class="h6 fw-bold text-navy mb-3">Daftar Akun Pengguna Terdaftar</h2>
        <div class="table-responsive">
          <table class="table table-hover align-middle small mb-0">
            <thead class="table-light">
              <tr>
                <th>ID</th>
                <th>Username / NISN</th>
                <th>Nama Lengkap</th>
                <th>Peran</th>
                <th>Status</th>
                <th>Login Terakhir</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($usersList as $u): ?>
                <tr>
                  <td>#<?= (int) $u['id'] ?></td>
                  <td class="font-monospace"><?= e($u['username']) ?></td>
                  <td class="fw-semibold text-navy"><?= e($u['nama_lengkap']) ?></td>
                  <td><span class="badge bg-primary-subtle text-primary rounded-pill"><?= e($u['role']) ?></span></td>
                  <td>
                    <?php if ((int) $u['is_active'] === 1): ?>
                      <span class="badge bg-success-subtle text-success">Aktif</span>
                    <?php else: ?>
                      <span class="badge bg-secondary-subtle text-secondary">Nonaktif</span>
                    <?php endif; ?>
                  </td>
                  <td class="text-muted"><?= e($u['last_login_at'] ?? 'Belum pernah') ?></td>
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
