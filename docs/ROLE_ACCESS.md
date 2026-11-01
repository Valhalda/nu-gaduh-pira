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

## Catatan integrasi frontend

Form lama pada `login.html` masih perlu diubah:
- Ganti `action="#"` menjadi `/SIBACA/auth/login.php`.
- Tambahkan input hidden `_csrf` yang diisi token session.
- Ubah nama field identitas menjadi `identifier`.
- Hapus fungsi pengisian kredensial demo dan data login demo.
- Pertahankan pemilihan role, tetapi jangan mengandalkan role dari browser sebagai sumber otorisasi.

Halaman dashboard dan manajemen pengguna berbasis PHP akan ditambahkan pada tahap integrasi UI berikutnya.
