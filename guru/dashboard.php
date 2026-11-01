<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';
require_role(['guru']);
$studentCount = (int) db()->query("SELECT COUNT(*) FROM users WHERE role = 'siswa'")->fetchColumn();
$materialCount = (int) db()->query("SELECT COUNT(*) FROM materi WHERE status = 'terbit'")->fetchColumn();
$activityCount = (int) db()->query("SELECT COUNT(*) FROM aktivitas_sq3r WHERE status = 'dikumpulkan'")->fetchColumn();
$stats = [
 ['label'=>'Total Siswa','value'=>$studentCount,'icon'=>'bi-people'],
 ['label'=>'Materi Terbit','value'=>$materialCount,'icon'=>'bi-book-half'],
 ['label'=>'Aktivitas Menunggu','value'=>$activityCount,'icon'=>'bi-journal-check'],
];
$pageTitle = 'Dashboard Guru';
$pageSubtitle = 'Pantau aktivitas belajar dan kelola akun siswa.';
$quickLinks = [
 ['title'=>'Kelola Akun Siswa','description'=>'Buat akun untuk siswa','url'=>'/SIBACA/guru/users/index.php','icon'=>'bi-person-plus'],
 ['title'=>'Materi Pembelajaran','description'=>'Buka materi literasi SIBACA','url'=>'/SIBACA/materi.html','icon'=>'bi-book'],
 ['title'=>'Aktivitas SQ3R','description'=>'Lihat aktivitas membaca','url'=>'/SIBACA/aktivitas-sq3r.html','icon'=>'bi-journal-text'],
];
require __DIR__ . '/../includes/dashboard_view.php';
