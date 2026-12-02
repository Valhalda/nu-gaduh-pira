<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

require_guest();

$flash = get_flash();
$oldUsername = old('username', '');
$oldRole = old('role_user', 'siswa');
clear_old_input();
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Masuk Akun Belajar - SIBACA</title>
  <meta name="description" content="Masuk ke portal pembelajaran SIBACA untuk siswa, guru, dan administrator.">

  <!-- Bootstrap 5 CSS -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <!-- Bootstrap Icons -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <!-- Custom SIBACA CSS -->
  <link rel="stylesheet" href="<?= e(asset_url('assets/css/style.css')) ?>">
</head>
<body class="d-flex flex-column min-vh-100 justify-content-between">

  <!-- Simple Brand Navbar -->
  <header class="py-3 bg-white border-bottom shadow-sm">
    <div class="container d-flex justify-content-between align-items-center">
      <a href="<?= e(base_url('index.php')) ?>" class="d-inline-flex align-items-center">
        <img src="<?= e(asset_url('assets/images/logo-sibaca.svg')) ?>" alt="SIBACA Logo" width="140" height="42">
      </a>
      <a href="<?= e(base_url('index.php')) ?>" class="btn btn-sm btn-outline-secondary rounded-pill px-3">
        <i class="bi bi-house me-1"></i> Ke Beranda
      </a>
    </div>
  </header>

  <!-- Login Main Content -->
  <main class="flex-grow-1 py-5 d-flex align-items-center">
    <div class="container">
      <div class="row justify-content-center">
        <div class="col-lg-10 col-xl-9">
          <div class="sibaca-card p-0 overflow-hidden shadow-lg border-0">
            <div class="row g-0">

              <!-- Left Visual Panel -->
              <div class="col-md-5 p-4 p-lg-5 text-white d-flex flex-column justify-content-between text-center" style="background: linear-gradient(135deg, #0284c7 0%, #0369a1 100%);">
                <div>
                  <div class="mb-3">
                    <img src="<?= e(asset_url('assets/images/mascot.jpg')) ?>" alt="Maskot Siswa SIBACA" class="rounded-circle border border-3 border-white shadow-sm" width="90" height="90">
                  </div>
                  <h1 class="h4 fw-bold text-white mb-2">Selamat Datang di SIBACA!</h1>
                  <p class="small text-white mb-0" style="opacity: 0.92;">
                    Sistem Informasi Baca dan Pemahaman. Petualangan literasi teks informasi dengan metode 5 Langkah SQ3R.
                  </p>
                </div>

                <div class="p-3 bg-white bg-opacity-10 rounded-4 text-start mt-4">
                  <div class="small fw-bold text-warning mb-1"><i class="bi bi-shield-check me-1"></i> Portal Akun Terverifikasi</div>
                  <p class="small text-white mb-2" style="font-size: 0.8rem;">
                    Gunakan NISN atau nama pengguna yang terdaftar di kelasmu. Pilih peran akun sesuai tugasmu di sekolah.
                  </p>
                  <button type="button" id="btnPrefillUsername" class="btn btn-sm btn-warning w-100 rounded-pill fw-bold text-dark">
                    Isi NISN Siswa Contoh
                  </button>
                </div>
              </div>

              <!-- Right Form Panel -->
              <div class="col-md-7 p-4 p-lg-5 bg-white">
                <div class="mb-3">
                  <h2 class="h4 fw-bold text-navy mb-1">Masuk ke Ruang Belajar</h2>
                  <p class="text-secondary small mb-0">Pilih peran akun lalu masukkan NISN/username dan kata sandimu.</p>
                </div>

                <?php if ($flash !== null): ?>
                  <?php
                    $alertClass = match ($flash['type']) {
                        'success' => 'alert-success',
                        'warning' => 'alert-warning',
                        'danger'  => 'alert-danger',
                        default   => 'alert-info',
                    };
                  ?>
                  <div class="alert <?= e($alertClass) ?> border-0 rounded-4 py-2 px-3 small mb-3" role="alert">
                    <strong><?= e($flash['title']) ?>:</strong> <?= e($flash['message']) ?>
                  </div>
                <?php endif; ?>

                <!-- Form Login PHP Native -->
                <form id="formLoginPhp" action="<?= e(base_url('actions/auth_login.php')) ?>" method="post" novalidate>
                  <?= csrf_field() ?>

                  <!-- Role Selector (Siswa / Guru / Admin) -->
                  <div class="btn-group w-100 mb-3" role="group" aria-label="Pilih Peran Akun">
                    <input type="radio" class="btn-check" name="role_user" id="roleSiswa" value="siswa" <?= $oldRole === 'siswa' ? 'checked' : '' ?>>
                    <label class="btn btn-outline-primary py-2 fw-bold small d-inline-flex align-items-center justify-content-center" style="min-height: 44px;" for="roleSiswa">
                      <i class="bi bi-person-badge me-1"></i> Siswa
                    </label>

                    <input type="radio" class="btn-check" name="role_user" id="roleGuru" value="guru" <?= $oldRole === 'guru' ? 'checked' : '' ?>>
                    <label class="btn btn-outline-primary py-2 fw-bold small d-inline-flex align-items-center justify-content-center" style="min-height: 44px;" for="roleGuru">
                      <i class="bi bi-mortarboard me-1"></i> Guru
                    </label>

                    <input type="radio" class="btn-check" name="role_user" id="roleAdmin" value="admin" <?= $oldRole === 'admin' ? 'checked' : '' ?>>
                    <label class="btn btn-outline-primary py-2 fw-bold small d-inline-flex align-items-center justify-content-center" style="min-height: 44px;" for="roleAdmin">
                      <i class="bi bi-gear me-1"></i> Admin
                    </label>
                  </div>

                  <!-- Username / NISN -->
                  <div class="mb-3">
                    <label for="username" class="form-label-sibaca small">
                      NISN / Nama Pengguna:
                    </label>
                    <div class="input-group has-validation">
                      <span class="input-group-text bg-light border-end-0 text-muted"><i class="bi bi-person"></i></span>
                      <input type="text" class="form-control form-control-sibaca border-start-0" id="username" name="username" value="<?= e($oldUsername) ?>" placeholder="Contoh: 0098472311 atau guru_sibaca" autocomplete="username" required>
                      <div class="invalid-feedback">NISN atau nama pengguna wajib diisi.</div>
                    </div>
                  </div>

                  <!-- Password -->
                  <div class="mb-4">
                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-1 mb-1">
                      <label for="password" class="form-label-sibaca small mb-0">Kata Sandi:</label>
                      <span class="small text-muted">Lupa sandi? Hubungi guru/admin</span>
                    </div>
                    <div class="input-group has-validation">
                      <span class="input-group-text bg-light border-end-0 text-muted"><i class="bi bi-lock"></i></span>
                      <input type="password" class="form-control form-control-sibaca border-start-0" id="password" name="password" placeholder="Masukkan kata sandi" autocomplete="current-password" required>
                      <button class="btn btn-outline-secondary border-start-0" type="button" id="togglePasswordBtn" aria-label="Tampilkan sandi" aria-pressed="false" style="min-width: 44px;">
                        <i class="bi bi-eye"></i>
                      </button>
                      <div class="invalid-feedback">Kata sandi wajib diisi.</div>
                    </div>
                  </div>

                  <button type="submit" id="btnSubmitLogin" class="btn btn-sibaca-yellow w-100 py-3 fw-bold fs-6 justify-content-center">
                    <span>Masuk Sekarang</span>
                    <i class="bi bi-arrow-right-short fs-4"></i>
                  </button>

                  <div class="text-center mt-3">
                    <small class="text-muted">
                      Belum memiliki akun? Hubungi guru wali kelas atau administrator sekolah.
                    </small>
                  </div>
                </form>

              </div>

            </div>
          </div>
        </div>
      </div>
    </div>
  </main>

  <!-- Simple Footer -->
  <footer class="py-3 bg-white border-top text-center small text-muted">
    <div class="container">
      &copy; 2026 SIBACA. Sistem Informasi Baca dan Pemahaman.
    </div>
  </footer>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script>
    (function () {
      const formLogin = document.getElementById('formLoginPhp');
      const usernameInput = document.getElementById('username');
      const passwordInput = document.getElementById('password');
      const togglePasswordBtn = document.getElementById('togglePasswordBtn');
      const btnPrefillUsername = document.getElementById('btnPrefillUsername');

      const btnSubmitLogin = document.getElementById('btnSubmitLogin');

      btnPrefillUsername?.addEventListener('click', () => {
        if (usernameInput) usernameInput.value = '0098472311';
        const roleSiswa = document.getElementById('roleSiswa');
        if (roleSiswa) roleSiswa.checked = true;
        passwordInput?.focus();
      });

      togglePasswordBtn?.addEventListener('click', () => {
        if (!passwordInput) return;
        const isPass = passwordInput.getAttribute('type') === 'password';
        passwordInput.setAttribute('type', isPass ? 'text' : 'password');
        togglePasswordBtn.setAttribute('aria-pressed', isPass ? 'true' : 'false');
        togglePasswordBtn.setAttribute('aria-label', isPass ? 'Sembunyikan sandi' : 'Tampilkan sandi');
        togglePasswordBtn.innerHTML = isPass ? '<i class="bi bi-eye-slash"></i>' : '<i class="bi bi-eye"></i>';
      });

      formLogin?.addEventListener('submit', (e) => {
        if (!formLogin.checkValidity()) {
          e.preventDefault();
          e.stopPropagation();
          formLogin.classList.add('was-validated');
          formLogin.querySelector(':invalid')?.focus();
          return;
        }
        if (btnSubmitLogin) {
          btnSubmitLogin.disabled = true;
          btnSubmitLogin.innerHTML = '<span class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span><span>Memproses Masuk...</span>';
        }
      });
    })();
  </script>
</body>
</html>
