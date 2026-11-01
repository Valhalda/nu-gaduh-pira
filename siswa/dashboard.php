<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';
require_role(['siswa']);
$userId = (int) current_user()['id'];
$activity = db()->prepare('SELECT COUNT(*) FROM aktivitas_sq3r WHERE user_id = :id');
$activity->execute(['id' => $userId]);
$graded = db()->prepare("SELECT COUNT(*) FROM aktivitas_sq3r WHERE user_id = :id AND status = 'dinilai'");
$graded->execute(['id' => $userId]);
$materials = (int) db()->query("SELECT COUNT(*) FROM materi WHERE status = 'terbit'")->fetchColumn();
$stats = [
 ['label'=>'Materi Tersedia','value'=>$materials,'icon'=>'bi-book-half'],
 ['label'=>'Aktivitas Saya','value'=>(int)$activity->fetchColumn(),'icon'=>'bi-journal-text'],
 ['label'=>'Aktivitas Dinilai','value'=>(int)$graded->fetchColumn(),'icon'=>'bi-award'],
];
$pageTitle = 'Dashboard Siswa';
$pageSubtitle = 'Selamat belajar! Lanjutkan petualangan membaca dan pahami teks dengan metode SQ3R.';
$quickLinks = [
 ['title'=>'Mulai Membaca','description'=>'Jelajahi materi pembelajaran','url'=>'/SIBACA/materi.html','icon'=>'bi-book'],
 ['title'=>'Metode SQ3R','description'=>'Ikuti lima langkah membaca','url'=>'/SIBACA/sq3r.html','icon'=>'bi-lightbulb'],
 ['title'=>'Aktivitas Saya','description'=>'Lanjutkan latihan dan refleksi','url'=>'/SIBACA/aktivitas-sq3r.html','icon'=>'bi-journal-check'],
 ['title'=>'Evaluasi','description'=>'Uji pemahamanmu','url'=>'/SIBACA/evaluasi.html','icon'=>'bi-star'],
];
require __DIR__ . '/../includes/dashboard_view.php';
