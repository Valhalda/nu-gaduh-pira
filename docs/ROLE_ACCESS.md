# Aturan Role dan Pembuatan Akun SIBACA

## Role

| Role | Identitas login | Boleh membuat akun |
| --- | --- | --- |
| Admin | Username | Guru dan siswa |
| Guru | Username | Siswa |
| Siswa | NISN (10 digit) | Tidak boleh membuat akun |

Pembuatan akun admin tidak tersedia melalui formulir web. Admin pertama dibuat melalui CLI dengan `php bin/create-admin.php`. Script hanya berjalan dari terminal dan menolak membuat admin jika admin sudah ada.

## Endpoint inti

- `POST /SIBACA/auth/login.php`: autentikasi sesuai role yang dipilih pada form login.
- `POST /SIBACA/auth/logout.php`: logout dengan validasi CSRF.
- `POST /SIBACA/users/create.php`: pembuatan akun sesuai kewenangan pembuat.

## Field form login

Form login frontend perlu mengirim:

- `role`: `admin`, `guru`, atau `siswa`
- `identifier`: username untuk admin/guru atau NISN untuk siswa
- `password`
- `_csrf`: token dari session

Role yang dipilih di form hanya menentukan jenis identitas pencarian. Server tetap mencocokkan role akun dari database sehingga pengguna tidak dapat mengubah role akun hanya dengan mengganti input.

## Field form pembuatan akun

- `role`: guru atau siswa sesuai kewenangan pembuat.
- `nama_lengkap`: nama pemilik akun.
- `username`: wajib untuk guru.
- `nisn`: wajib 10 digit untuk siswa.
- `kelas_id`: wajib untuk siswa, opsional untuk guru.
- `password`: minimal 8 karakter.
- `_csrf`: token CSRF session.

## Halaman frontend PHP

- `login.php`: formulir login tiga role, token CSRF, dan identitas dinamis (NISN untuk siswa; username untuk admin/guru). Kredensial demo telah dihapus.
- `login.html`: pengalihan kompatibilitas menuju `login.php` untuk tautan lama.
- `admin/dashboard.php`, `guru/dashboard.php`, `siswa/dashboard.php`: dashboard terpisah dengan pemeriksaan role di sisi server.
- `admin/users/index.php`: admin membuat akun guru atau siswa.
- `guru/users/index.php`: guru hanya membuat akun siswa.
- Logout menggunakan form POST dengan token CSRF.

Semua halaman PHP memakai session dan helper bersama di folder `includes/`. Pastikan proyek ditempatkan pada `C:\\laragon\\www\\SIBACA` atau sesuaikan prefix `/SIBACA` pada URL jika nama folder berbeda.
