<?php
declare(strict_types=1);
/** Variabel: $pageTitle, $pageSubtitle, $stats, $quickLinks. */
$user = current_user();
$roleNames = ['admin' => 'Administrator', 'guru' => 'Guru / Pendidik', 'siswa' => 'Siswa'];
?>
<!DOCTYPE html><html lang="id"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($pageTitle) ?> - SIBACA</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
<link rel="stylesheet" href="/assets/css/style.css">
</head><body class="bg-light">
<nav class="navbar navbar-expand-lg navbar-sibaca bg-white shadow-sm"><div class="container">
<a class="navbar-brand" href="/SIBACA/index.html"><img src="/assets/images/logo-sibaca.svg" alt="SIBACA" width="130" height="39"></a>
<div class="d-flex align-items-center gap-3"><span class="small text-secondary d-none d-sm-inline"><?= e($roleNames[$user['role']] ?? 'Pengguna') ?> · <?= e($user['nama_lengkap']) ?></span>
<form action="/SIBACA/auth/logout.php" method="post" class="m-0"><input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>"><button class="btn btn-sm btn-outline-danger rounded-pill" type="submit"><i class="bi bi-box-arrow-right me-1"></i>Keluar</button></form></div>
</div></nav>
<main class="container py-4 py-lg-5">
<div class="mb-4"><p class="text-primary fw-semibold small mb-1">DASHBOARD SIBACA</p><h1 class="h3 fw-bold text-navy mb-1"><?= e($pageTitle) ?></h1><p class="text-secondary mb-0"><?= e($pageSubtitle) ?></p></div>
<div class="row g-3 mb-4">
<?php foreach ($stats as $stat): ?><div class="col-12 col-sm-6 col-xl-3"><div class="sibaca-card h-100 p-3"><div class="d-flex align-items-center gap-3"><div class="rounded-3 bg-primary-subtle text-primary p-3 fs-4"><i class="bi <?= e($stat['icon']) ?>"></i></div><div><div class="small text-secondary"><?= e($stat['label']) ?></div><div class="h4 fw-bold text-navy mb-0"><?= e((string) $stat['value']) ?></div></div></div></div></div><?php endforeach; ?>
</div>
<section class="sibaca-card p-4"><h2 class="h5 fw-bold text-navy mb-3">Akses Cepat</h2><div class="row g-3">
<?php foreach ($quickLinks as $link): ?><div class="col-12 col-md-6 col-lg-4"><a href="<?= e($link['url']) ?>" class="d-flex align-items-center gap-3 p-3 rounded-3 border text-decoration-none h-100"><i class="bi <?= e($link['icon']) ?> fs-3 text-primary"></i><span><span class="d-block fw-bold text-navy"><?= e($link['title']) ?></span><small class="text-secondary"><?= e($link['description']) ?></small></span><i class="bi bi-arrow-right ms-auto text-secondary"></i></a></div><?php endforeach; ?>
</div></section>
<div class="mt-4 text-center small text-secondary">SIBACA · Baca, Pahami, Temukan!</div>
</main><script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script><script src="/assets/js/main.js"></script></body></html>
