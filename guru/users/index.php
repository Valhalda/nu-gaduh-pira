<?php
declare(strict_types=1);
require_once __DIR__ . '/../../includes/bootstrap.php';
require_role(['guru']);
$flash = get_flash();
$classes = db()->query('SELECT id, nama_kelas, tahun_ajaran FROM kelas ORDER BY nama_kelas')->fetchAll();
?>
<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Buat Akun Siswa - SIBACA</title><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"><link rel="stylesheet" href="/assets/css/style.css"></head><body class="bg-light">
<nav class="navbar bg-white shadow-sm"><div class="container"><a href="/SIBACA/guru/dashboard.php"><img src="/assets/images/logo-sibaca.svg" width="130" alt="SIBACA"></a><a href="/SIBACA/guru/dashboard.php" class="btn btn-sm btn-outline-primary">Kembali ke Dashboard</a></div></nav>
<main class="container py-4"><h1 class="h3 fw-bold text-navy">Buat Akun Siswa</h1><p class="text-secondary">Guru hanya dapat membuat akun siswa.</p>
<?php if($flash): ?><div class="alert alert-<?= e($flash['type']==='success'?'success':'danger') ?>"><?= e($flash['message']) ?></div><?php endif; ?>
<div class="sibaca-card p-4"><form action="/SIBACA/users/create.php" method="post"><input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="role" value="siswa"><div class="row g-3">
<div class="col-md-6"><label class="form-label">Nama lengkap</label><input class="form-control" name="nama_lengkap" maxlength="120" required></div>
<div class="col-md-6"><label class="form-label">NISN (10 digit)</label><input class="form-control" name="nisn" inputmode="numeric" pattern="[0-9]{10}" maxlength="10" required></div>
<div class="col-md-6"><label class="form-label">Kelas</label><select class="form-select" name="kelas_id" required><option value="">Pilih kelas</option><?php foreach($classes as $class): ?><option value="<?= (int)$class['id'] ?>"><?= e($class['nama_kelas'].' - '.$class['tahun_ajaran']) ?></option><?php endforeach; ?></select><?php if(!$classes): ?><small class="text-danger">Belum ada data kelas. Tambahkan kelas terlebih dahulu.</small><?php endif; ?></div>
<div class="col-md-6"><label class="form-label">Password awal (minimal 8 karakter)</label><input type="password" class="form-control" name="password" minlength="8" autocomplete="new-password" required></div>
<div class="col-12"><button class="btn btn-primary" type="submit">Buat Akun Siswa</button></div></div></form></div></main></body></html>
