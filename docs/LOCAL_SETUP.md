# Menjalankan SIBACA secara lokal (Laragon)

## Persyaratan

- Laragon dengan Apache, PHP 8.2+ dan MySQL/MariaDB.
- Ekstensi PHP `pdo_mysql` aktif.
- Browser dan editor kode.

## Struktur tahap awal

```text
SIBACA/
├── assets/                 # Frontend lama
├── config/
│   └── database.php        # Koneksi PDO
├── database/
│   └── sibaca.sql          # Skema database inti
├── docs/
│   └── LOCAL_SETUP.md
├── index.html              # Halaman frontend lama (sementara)
└── ...
```

## Instalasi

1. Salin/clone repository ke `C:\laragon\www\SIBACA`.
2. Jalankan Laragon, lalu aktifkan Apache dan MySQL.
3. Buka phpMyAdmin melalui menu Laragon.
4. Import file `database/sibaca.sql`. File ini membuat database `sibaca` beserta tabel `kelas`, `users`, `materi`, dan `aktivitas_sq3r`.
5. Periksa pengaturan koneksi pada `config/database.php`.

Default koneksi untuk Laragon standar:

- Host: `127.0.0.1`
- Port: `3306`
- Database: `sibaca`
- Username: `root`
- Password: kosong

Jika konfigurasi MySQL lokal berbeda, atur environment variables berikut pada konfigurasi Apache/PHP atau ubah nilai default lokal di file koneksi:

- `SIBACA_DB_HOST`
- `SIBACA_DB_PORT`
- `SIBACA_DB_NAME`
- `SIBACA_DB_USER`
- `SIBACA_DB_PASS`

6. Akses halaman login melalui `http://localhost/SIBACA/login.php`. Halaman utama statis tetap tersedia di `http://localhost/SIBACA/`.
7. Buat akun admin pertama dari terminal Laragon pada direktori proyek: `php bin/create-admin.php`. Ikuti prompt untuk username, nama lengkap, dan password admin.
8. Login sebagai admin, lalu siapkan data kelas pada tabel `kelas` melalui phpMyAdmin sebelum membuat akun siswa. Admin dapat membuat akun guru dan siswa; guru dapat membuat akun siswa.

## Catatan keamanan

- SQL ini tidak membuat akun admin dengan password bawaan.
- Jangan menyimpan password asli di tabel; gunakan `password_hash()` pada proses pembuatan akun.
- Akun siswa dibuat oleh admin/guru sesuai keputusan proyek. NISN menjadi identitas login siswa.
- Akun guru/admin menggunakan username.
- Jangan membuka file konfigurasi yang berisi kredensial ke publik.
- Jangan menjalankan PHP dengan membuka file melalui `file://`; gunakan Apache melalui localhost.

## Pemeriksaan koneksi

Uji login dan dashboard melalui Apache setelah database diimpor dan akun admin dibuat. Pastikan PHP memiliki ekstensi `pdo_mysql`. Jangan menaruh pesan error PDO lengkap pada halaman yang dapat diakses umum; detail error cukup dicatat ke PHP error log.
