<?php
declare(strict_types=1);

/**
 * Komponen Navbar Bersama SIBACA (.navbar-sibaca)
 * Variabel opsional sebelum include:
 * - string $activeNav ('index' | 'materi' | 'sq3r' | 'e-lkpd' | 'latihan' | 'game' | 'evaluasi' | 'refleksi')
 */

$navActive = $activeNav ?? '';
$navUser = current_user();
$navFirstName = 'Tamu';
$navRoleLabel = 'Belum Masuk';
$navHomeUrl = base_url('login.php');

if ($navUser !== null) {
    $parts = explode(' ', trim((string) $navUser['nama_lengkap']));
    $navFirstName = $parts[0] !== '' ? $parts[0] : (string) $navUser['nama_lengkap'];
    $navRoleLabel = match ($navUser['role']) {
        'admin' => 'Administrator',
        'guru'  => 'Guru / Pendidik',
        default => 'Siswa Aktif',
    };
    $navHomeUrl = role_home_url((string) $navUser['role']);
}

$navItems = [
    ['key' => 'index',    'label' => 'Beranda',  'href' => 'index.php'],
    ['key' => 'materi',   'label' => 'Materi',   'href' => 'materi.php'],
    ['key' => 'sq3r',     'label' => 'SQ3R',     'href' => 'sq3r.php'],
    ['key' => 'e-lkpd',   'label' => 'E-LKPD',   'href' => 'e-lkpd.php'],
    ['key' => 'latihan',  'label' => 'Latihan',  'href' => 'latihan.php'],
    ['key' => 'game',     'label' => 'Game',     'href' => 'game.php'],
    ['key' => 'evaluasi', 'label' => 'Evaluasi', 'href' => 'evaluasi.php'],
    ['key' => 'refleksi', 'label' => 'Refleksi', 'href' => 'refleksi.php'],
];
?>
  <!-- Header & Shared Navbar -->
  <nav class="navbar navbar-expand-lg navbar-sibaca" aria-label="Navigasi Utama SIBACA">
    <div class="container">
      <a class="navbar-brand navbar-brand-sibaca" href="<?= e(base_url('index.php')) ?>">
        <img src="<?= e(asset_url('assets/images/logo-sibaca.svg')) ?>" alt="SIBACA Logo" width="140" height="42">
      </a>

      <button class="navbar-toggler border-0 shadow-none" type="button" data-bs-toggle="collapse" data-bs-target="#navbarSibacaNav" aria-controls="navbarSibacaNav" aria-expanded="false" aria-label="Buka menu navigasi">
        <i class="bi bi-list fs-2 text-primary"></i>
      </button>

      <div class="collapse navbar-collapse" id="navbarSibacaNav">
        <ul class="navbar-nav mx-auto mb-2 mb-lg-0 gap-1">
          <?php foreach ($navItems as $item): ?>
            <?php $isActive = ($navActive === $item['key']); ?>
            <li class="nav-item">
              <a class="nav-link nav-link-sibaca<?= $isActive ? ' active' : '' ?>" <?= $isActive ? 'aria-current="page"' : '' ?> href="<?= e(base_url($item['href'])) ?>">
                <?= e($item['label']) ?>
              </a>
            </li>
          <?php endforeach; ?>
        </ul>

        <div class="d-flex align-items-center gap-3">
          <!-- Notification Bell Dropdown -->
          <div class="dropdown">
            <button class="notification-bell border-0" type="button" id="notifDropdown" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Notifikasi">
              <i class="bi bi-bell"></i>
              <span class="notification-badge" aria-hidden="true"></span>
            </button>
            <ul class="dropdown-menu dropdown-menu-lg-end shadow-sm border-0 rounded-4 p-3" aria-labelledby="notifDropdown" style="width: 280px; max-width: calc(100vw - 2rem);">
              <li class="fw-bold text-navy small mb-2">Pemberitahuan Belajar</li>
              <li class="small text-muted py-1 border-bottom">
                <i class="bi bi-check2-circle text-success me-1"></i> Selamat datang di SIBACA! Ayo mulai membaca teks informasi.
              </li>
              <li class="small text-muted py-1">
                <i class="bi bi-star-fill text-warning me-1"></i> Jangan lupa coba petualangan SQ3R hari ini!
              </li>
            </ul>
          </div>

          <!-- User Profile Dropdown -->
          <div class="dropdown">
            <button class="user-profile-badge border-0 dropdown-toggle" type="button" id="userMenuButton" data-bs-toggle="dropdown" aria-expanded="false">
              <img src="<?= e(asset_url('assets/images/mascot.jpg')) ?>" alt="Foto Profil Pengguna" width="32" height="32">
              <span><?= $navUser !== null ? 'Halo, ' . e($navFirstName) : 'Masuk Akun' ?></span>
            </button>
            <ul class="dropdown-menu dropdown-menu-lg-end shadow-sm border-0 rounded-4 p-2" aria-labelledby="userMenuButton" style="min-width: 230px; max-width: calc(100vw - 2rem);">
              <?php if ($navUser !== null): ?>
                <li>
                  <span class="dropdown-item-text small text-muted">
                    <strong><?= e($navUser['nama_lengkap']) ?></strong><br>
                    <span><?= e($navRoleLabel) ?> &middot; <?= (int) ($navUser['xp_total'] ?? 0) ?> XP</span>
                  </span>
                </li>
                <li><hr class="dropdown-divider"></li>
                <?php if ($navUser['role'] === 'admin'): ?>
                  <li><a class="dropdown-item rounded-3 small fw-bold text-danger" href="<?= e(base_url('admin/index.php')) ?>"><i class="bi bi-shield-lock-fill me-2"></i>Panel Administrator</a></li>
                <?php endif; ?>
                <?php if ($navUser['role'] === 'guru' || $navUser['role'] === 'admin'): ?>
                  <li><a class="dropdown-item rounded-3 small fw-bold text-primary" href="<?= e(base_url('guru/index.php')) ?>"><i class="bi bi-mortarboard-fill me-2"></i>Panel Guru</a></li>
                <?php endif; ?>
                <li><a class="dropdown-item rounded-3 small fw-bold text-primary" href="<?= e(base_url('dashboard.php')) ?>"><i class="bi bi-grid-1x2-fill me-2 text-primary"></i>Dashboard Siswa</a></li>
                <li><a class="dropdown-item rounded-3 small fw-semibold" href="<?= e(base_url('aktivitas-sq3r.php')) ?>"><i class="bi bi-journal-text me-2 text-primary"></i>Aktivitas SQ3R</a></li>
                <li><a class="dropdown-item rounded-3 small fw-semibold" href="<?= e(base_url('hasil-evaluasi.php')) ?>"><i class="bi bi-award me-2 text-warning"></i>Nilai & Rapor</a></li>
                <li><a class="dropdown-item rounded-3 small fw-semibold" href="<?= e(base_url('refleksi.php')) ?>"><i class="bi bi-emoji-smile me-2 text-info"></i>Refleksi Diri</a></li>
                <li><hr class="dropdown-divider"></li>
                <li>
                  <form action="<?= e(base_url('actions/auth_logout.php')) ?>" method="post" class="m-0">
                    <?= csrf_field() ?>
                    <button type="submit" class="dropdown-item rounded-3 small text-danger fw-semibold">
                      <i class="bi bi-box-arrow-right me-2"></i>Keluar Akun
                    </button>
                  </form>
                </li>
              <?php else: ?>
                <li><span class="dropdown-item-text small text-muted">Belum masuk ke akun belajar</span></li>
                <li><hr class="dropdown-divider"></li>
                <li><a class="dropdown-item rounded-3 small fw-bold text-primary" href="<?= e($navHomeUrl) ?>"><i class="bi bi-box-arrow-in-right me-2"></i>Masuk Siswa / Guru</a></li>
                <li><a class="dropdown-item rounded-3 small fw-semibold" href="<?= e(base_url('materi.php')) ?>"><i class="bi bi-book-half me-2 text-primary"></i>Jelajahi Materi</a></li>
                <li><a class="dropdown-item rounded-3 small fw-semibold" href="<?= e(base_url('sq3r.php')) ?>"><i class="bi bi-lightbulb me-2 text-success"></i>Panduan SQ3R</a></li>
              <?php endif; ?>
            </ul>
          </div>
        </div>
      </div>
    </div>
  </nav>
