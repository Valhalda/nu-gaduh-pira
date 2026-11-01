<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';
require_role(['admin']);
$stats = [];
foreach (['admin' => 'Administrator', 'guru' => 'Guru', 'siswa' => 'Siswa'] as $role => $label) {
    $stmt = db()->prepare('SELECT COUNT(*) FROM users WHERE role = :role');
    $stmt->execute(['role' => $role]);
    $stats[] = ['label' => 'Total ' . $label, 'value' => (int) $stmt->fetchColumn(), 'icon' => 'bi-people'];
}
$stats[] = ['label' => 'Kelas Terdaftar', 'value' => (int) db()->query('SELECT COUNT(*) FROM kelas')->fetchColumn(), 'icon' => 'bi-door-open'];
$pageTitle = 'Dashboard Administrator';
$pageSubtitle = 'Kelola akun pengguna dan pantau data utama SIBACA.';
$quickLinks = [
 ['title'=>'Kelola Pengguna','description'=>'Buat akun guru dan siswa','url'=>'/SIBACA/admin/users/index.php','icon'=>'bi-person-gear'],
 ['title'=>'Data Materi','description'=>'Lihat dan kelola materi bacaan','url'=>'/SIBACA/materi.html','icon'=>'bi-book'],
 ['title'=>'Beranda SIBACA','description'=>'Buka halaman utama aplikasi','url'=>'/SIBACA/index.html','icon'=>'bi-house'],
];
require __DIR__ . '/../includes/dashboard_view.php';
