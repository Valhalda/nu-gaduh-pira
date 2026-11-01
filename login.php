<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';

if (current_user() !== null) {
    redirect(dashboard_path((string) current_user()['role']));
}
$flash = get_flash();
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Masuk Akun - SIBACA</title>
  <meta name="description" content="Masuk ke portal SIBACA untuk admin, guru, dan siswa.">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body class="d-flex flex-column min-vh-100 justify-content-between">
<header class="py-3 bg-white border-bottom shadow-sm">
  <div class="container d-flex justify-content-between align-items-center">
    <a href="/SIBACA/index.html"><img src="/assets/images/logo-sibaca.svg" alt="SIBACA Logo" width="140" height="42"></a>
    <a href="/SIBACA/index.html" class="btn btn-sm btn-outline-secondary rounded-pill px-3"><i class="bi bi-house me-1"></i>Ke Beranda</a>
  </div>
</header>
<main class="flex-grow-1 py-5 d-flex align-items-center">
 <div class="container"><div class="row justify-content-center"><div class="col-lg-10 col-xl-9">
  <div class="sibaca-card p-0 overflow-hidden shadow-lg border-0"><div class="row g-0">
   <section class="col-md-5 p-4 p-lg-5 text-white d-flex flex-column justify-content-between text-center" style="background:linear-gradient(135deg,#0284c7 0%,#0369a1 100%)">
    <div><div class="mb-3"><img src="/assets/images/mascot.jpg" alt="Maskot SIBACA" class="rounded-circle border border-3 border-white shadow-sm" width="90" height="90"></div>
     <h1 class="h4 fw-bold text-white mb-2">Selamat Datang di SIBACA!</h1>
     <p class="small text-white-50 mb-0">Sistem Informasi Baca dan Pemahaman. Petualangan literasi teks informasi dengan metode 5 Langkah SQ3R.</p></div>
    <div class="mt-4"><i class="bi bi-book-half display-4 text-warning"></i><p class="small text-white mt-2 mb-0">Baca, Pahami, Temukan!</p></div>
   </section>
   <section class="col-md-7 p-4 p-lg-5 bg-white">
    <div class="mb-4"><h2 class="h4 fw-bold text-navy mb-1">Masuk ke Ruang Belajar</h2><p class="text-secondary small mb-0">Pilih jenis akun, lalu masukkan identitas dan kata sandi.</p></div>
    <?php if ($flash): ?><div class="alert alert-<?= e($flash['type'] === 'success' ? 'success' : 'danger') ?> py-2" role="alert"><?= e($flash['message']) ?></div><?php endif; ?>
    <form id="formLogin" action="/SIBACA/auth/login.php" method="post">
     <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
     <div class="btn-group w-100 mb-3" role="group" aria-label="Pilih peran">
      <input type="radio" class="btn-check" name="role" id="roleSiswa" value="siswa" checked><label class="btn btn-outline-primary py-2 fw-bold small" for="roleSiswa"><i class="bi bi-person-badge me-1"></i>Siswa</label>
      <input type="radio" class="btn-check" name="role" id="roleGuru" value="guru"><label class="btn btn-outline-primary py-2 fw-bold small" for="roleGuru"><i class="bi bi-mortarboard me-1"></i>Guru</label>
      <input type="radio" class="btn-check" name="role" id="roleAdmin" value="admin"><label class="btn btn-outline-primary py-2 fw-bold small" for="roleAdmin"><i class="bi bi-shield-lock me-1"></i>Admin</label>
     </div>
     <div class="mb-3"><label for="identifier" id="identifierLabel" class="form-label-sibaca small">NISN:</label>
      <div class="input-group"><span class="input-group-text bg-light border-end-0 text-muted"><i class="bi bi-person"></i></span>
       <input type="text" class="form-control form-control-sibaca border-start-0" id="identifier" name="identifier" placeholder="Masukkan 10 digit NISN" autocomplete="username" required maxlength="50"></div></div>
     <div class="mb-3"><div class="d-flex justify-content-between align-items-center mb-1"><label for="password" class="form-label-sibaca small mb-0">Kata Sandi:</label></div>
      <div class="input-group"><span class="input-group-text bg-light border-end-0 text-muted"><i class="bi bi-lock"></i></span>
       <input type="password" class="form-control form-control-sibaca border-start-0" id="password" name="password" placeholder="Masukkan kata sandi" autocomplete="current-password" required>
       <button class="btn btn-outline-secondary border-start-0" type="button" id="togglePasswordBtn" aria-label="Tampilkan sandi"><i class="bi bi-eye"></i></button></div></div>
     <button type="submit" id="btnSubmitLogin" class="btn btn-sibaca-yellow w-100 py-3 fw-bold fs-6 justify-content-center"><span>Masuk Sekarang</span><i class="bi bi-arrow-right-short fs-4"></i></button>
     <p class="text-center mt-3 mb-0"><small class="text-muted">Belum memiliki akun? Hubungi administrator sekolah atau guru.</small></p>
    </form>
   </section>
  </div></div>
 </div></div></div>
</main>
<footer class="py-3 bg-white border-top text-center small text-muted"><div class="container">&copy; <?= date('Y') ?> SIBACA. Sistem Informasi Baca dan Pemahaman.</div></footer>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="/assets/js/main.js"></script>
<script>
const label = document.getElementById('identifierLabel');
const identifier = document.getElementById('identifier');
document.querySelectorAll('input[name="role"]').forEach(input => input.addEventListener('change', () => {
  const student = input.value === 'siswa';
  if (input.checked) {
    label.textContent = student ? 'NISN:' : 'Nama Pengguna:';
    identifier.placeholder = student ? 'Masukkan 10 digit NISN' : 'Masukkan username';
    identifier.inputMode = student ? 'numeric' : 'text';
  }
}));
document.getElementById('togglePasswordBtn').addEventListener('click', function () {
  const field = document.getElementById('password');
  const show = field.type === 'password';
  field.type = show ? 'text' : 'password';
  this.innerHTML = show ? '<i class="bi bi-eye-slash"></i>' : '<i class="bi bi-eye"></i>';
});
</script>
</body></html>
