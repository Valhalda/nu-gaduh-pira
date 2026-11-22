<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$user = require_login();
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Konfirmasi Keluar - SIBACA</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <link rel="stylesheet" href="<?= e(asset_url('assets/css/style.css')) ?>">
</head>
<body class="d-flex flex-column min-vh-100 justify-content-center align-items-center bg-light p-3">
  <main class="sibaca-card p-4 p-md-5 text-center shadow-lg border-0" style="max-width: 480px; width: 100%;">
    <div class="mb-3">
      <img src="<?= e(asset_url('assets/images/mascot.jpg')) ?>" alt="Maskot SIBACA" class="rounded-circle border border-3 border-primary shadow-sm" width="76" height="76">
    </div>
    <h1 class="h4 fw-bold text-navy mb-2">Keluar dari Akun SIBACA?</h1>
    <p class="text-secondary small mb-4">
      Kamu sedang masuk sebagai <strong><?= e($user['nama_lengkap']) ?></strong> (<?= e(strtoupper($user['role'])) ?>).
      Tekan tombol di bawah untuk mengakhiri sesi dengan aman.
    </p>

    <form action="<?= e(base_url('actions/auth_logout.php')) ?>" method="post" class="d-flex justify-content-center gap-2 flex-wrap">
      <?= csrf_field() ?>
      <a href="<?= e(role_home_url($user['role'])) ?>" class="btn btn-outline-secondary rounded-pill px-4">
        Batal
      </a>
      <button type="submit" class="btn btn-danger rounded-pill px-4 fw-bold">
        <i class="bi bi-box-arrow-right me-1"></i> Keluar Sekarang
      </button>
    </form>
  </main>
</body>
</html>
