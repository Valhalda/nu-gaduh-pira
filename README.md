# SIBACA - Sistem Informasi Baca dan Pemahaman

SIBACA (Sistem Informasi Baca dan Pemahaman) adalah platform pembelajaran web interaktif yang dirancang khusus untuk meningkatkan kemampuan literasi membaca dan pemahaman teks informasi bagi siswa (jenjang SD/SMP / Kurikulum Merdeka) menggunakan metode membaca sistematis **SQ3R** (*Survey, Question, Read, Recite, Review*).

---

## 📁 Struktur Direktori Proyek

Proyek ini menggunakan arsitektur modular murni (**HTML5, CSS3, Bootstrap 5, dan Vanilla JavaScript**) tanpa ketergantungan frontend framework berat seperti React atau Vue:

```text
SIBACA/
├── index.html               # Halaman Beranda (Hero, Sambutan & 6 Menu Fitur Utama)
├── materi.html              # Halaman Daftar 4 Modul Materi Teks Informasi
├── detail-materi.html       # Pembelajaran Mendalam (Pengertian, Struktur, Ciri Bahasa, Contoh)
├── sq3r.html                # Panduan Alur dan Konsep 5 Tahap SQ3R
├── aktivitas-sq3r.html      # Wizard Interaktif 5 Tahap SQ3R (Survey -> Review)
├── e-lkpd.html              # Daftar Lembar Kerja Peserta Didik Elektronik (Mandiri & Kelompok)
├── detail-lkpd.html         # Lembar Pengerjaan Tugas E-LKPD Interaktif
├── latihan.html             # Kuis Latihan Pemahaman Interaktif & Pembahasan Langsung
├── game.html                # Game Edukatif (Detektif Fakta vs Opini & Susun Misi SQ3R)
├── evaluasi.html            # Ujian Evaluasi Akhir Pemahaman dengan Timer Countdown
├── hasil-evaluasi.html      # Rapor Hasil Evaluasi & Analisis Kemampuan Kompetensi
├── refleksi.html            # Lembar Refleksi Pembelajaran Mandiri Siswa
├── login.html               # Halaman Masuk Akun Siswa dan Guru
├── README.md                # Dokumentasi & Panduan Integrasi Masa Depan
├── assets/
│   ├── css/
│   │   └── style.css        # Desain kustom: Poppins + Nunito, palet warna ramah anak
│   ├── js/
│   │   ├── main.js          # Core utilities: TTS (Web Speech), Chime (Web Audio), Toasts
│   │   └── sq3r-activity.js # Logika 5 langkah SQ3R wizard, validasi, dan draft caching
│   └── images/
│       ├── logo-sibaca.svg         # Logo vektor SIBACA dengan ikon buku terbuka
│       ├── hero-reading.jpg        # Ilustrasi anak membaca buku di bukit hijau
│       ├── water-conservation.jpg  # Ilustrasi teks bacaan penghematan air bumi
│       ├── trophy.jpg              # Ilustrasi piala penghargaan emas siswa
│       ├── mascot.jpg              # Maskot ramah siswa berseragam sekolah
│       └── books-stack.jpg         # Ilustrasi tumpukan buku warna-warni & pensil
```

---

## 🎨 Gaya Visual & Desain UI/UX

Desain antarmuka dibuat ramah anak (*friendly Indonesian literacy-learning platform*):
- **Warna Utama**:
  - Latar Belakang: Biru langit lembut (`#eaf4fd` / `#f4f9fe`) dengan gradien halus.
  - Kartu & Kontainer: Putih bersih (`#ffffff`) dengan sudut melengkung besar (`border-radius: 16px - 24px`) dan bayangan lembut (*subtle soft shadow*).
  - Aksen Tombol: Biru primer (`#1976d2`), Kuning keemasan cerah (`#f59e0b`), dan Hijau toska (`#10b981`).
  - Kartu Pastel Fitur: Variasi warna ceria (Biru muda, Hijau pastel, Merah muda pastel, Ungu pastel, dan Oranye pastel).
- **Tipografi**:
  - Judul: **Poppins** (500, 600, 700, 800) untuk kejelasan visual yang modern dan bersahabat.
  - Teks Isi: **Nunito** (400, 600, 700) untuk kenyamanan membaca jarak jauh bagi siswa.

---

## ⚙️ Fitur Interaktif Frontend

1. **Aktivitas 5 Langkah SQ3R (`aktivitas-sq3r.html`)**:
   - Indikator tahapan visual interaktif yang mencerminkan status *Current*, *Completed*, dan *Pending*.
   - Validasi formulir pada tiap langkah:
     - **Survey**: Memilih prediksi isi bacaan (radio button).
     - **Question**: Menuliskan pertanyaan investigasi awal (text input).
     - **Read**: Membaca teks terstruktur lengkap dengan tombol *Dengarkan Teks* (TTS) dan *Perbesar Teks*.
     - **Recite**: Menuliskan gagasan utama dan menceritakan kembali isi teks (textarea).
     - **Review**: Menguji pemahaman gagasan utama dan menyusun kesimpulan akhir.
   - Peringatan ramah anak menggunakan *Toast* dan suara nada keberhasilan (*synthesized audio chime*) via Web Audio API.

2. **Text-to-Speech (TTS) Ramah Siswa**:
   - Menggunakan Web Speech API bahasa Indonesia (`id-ID`) dengan kecepatan ritme ramah anak (0.95x) untuk membantu siswa berkebutuhan khusus atau yang sedang melatih pelafalan.

3. **Latihan Soal dengan Pembahasan Otomatis (`latihan.html`)**:
   - Menghitung skor secara otomatis (0 - 100).
   - Menampilkan kotak pembahasan ilmiah (*explanation*) pada setiap butir soal.

4. **Game Edukasi Literasi (`game.html`)**:
   - **Game 1**: Detektif Fakta vs Opini (kartu interaktif dengan skor bintang).
   - **Game 2**: Susun 5 Misi SQ3R secara tepat ke dalam slot urutan.

5. **Evaluasi dengan Timer Real-Time (`evaluasi.html` & `hasil-evaluasi.html`)**:
   - Timer hitung mundur 20 menit dengan peringatan otomatis.
   - Halaman rapor dengan visualisasi persentase kompetensi membaca dan fungsi cetak rapor (`window.print()`).

---

## 🔌 Petunjuk Integrasi Backend Masa Depan (PHP & MySQL)

Semua form kontrol HTML pada setiap halaman telah dilengkapi atribut `name` dan `id` yang semantik dan stabil. Tidak ada penggunaan data fiktif database atau penipuan simpan:

### Daftar Atribut Input untuk PHP `$_POST`:
- **Akun & Sesi**:
  - `username` : NISN atau nama pengguna siswa/guru.
  - `password` : Kata sandi akun.
  - `role_user`: Peran akun (`siswa` atau `guru`).
- **Aktivitas SQ3R (`aktivitas-sq3r.html`)**:
  - `aktivitas_id` : ID referensi sesi SQ3R (`sq3r_01`).
  - `materi_id` : ID materi teks bacaan (`teks_info_air`).
  - `tahap_sq3r` : Posisi tahap saat ini (1 sampai 5).
  - `jawaban_survey` : Pilihan radio survei awal bacaan.
  - `catatan_survey` : Catatan awal siswa.
  - `pertanyaan_1`, `pertanyaan_2` : Pertanyaan investigasi bacaan.
  - `kata_kunci` : Kata kunci penting yang ditemukan.
  - `gagasan_utama` : Ide pokok hasil tahap Recite.
  - `informasi_penting` : Fakta-fakta penting temuan siswa.
  - `penjelasan_siswa` : Cerita kembali dengan kata-kata sendiri.
  - `jawaban_review_1` : Pilihan ganda pengujian review.
  - `kesimpulan` : Simpulan akhir bacaan siswa.
- **E-LKPD (`detail-lkpd.html`)**:
  - `lkpd_id`, `nama_siswa`, `kelas`, `anggota_kelompok`, `jawaban_lkpd`, `catatan_lkpd`.
- **Evaluasi (`evaluasi.html`)**:
  - `evaluasi_id`, `jawaban_evaluasi_1` s/d `jawaban_evaluasi_4`, `penjelasan_siswa`.
- **Refleksi Pembelajaran (`refleksi.html`)**:
  - `tingkat_pemahaman` (`sangat_paham`, `cukup_paham`, `kurang_paham`).
  - `kesulitan_belajar`, `pengalaman_belajar`, `pesan_siswa`.

### Langkah Konversi ke PHP:
1. Ganti ekstensi file `.html` menjadi `.php` jika ingin menyisipkan skrip server.
2. Buat file `config/database.php` yang menghubungkan PDO MySQL.
3. Ubah atribut `action="#"` pada tag `<form>` menjadi file pengendali (misal `action="proses_sq3r.php"` atau `action="proses_lkpd.php"`).
4. Buat tabel MySQL terkait:
   - `users` (id, username, password_hash, nama, role, kelas, created_at)
   - `materi` (id, judul, kategori, isi_teks, created_at)
   - `aktivitas_sq3r` (id, user_id, materi_id, jawaban_survey, pertanyaan_1, gagasan_utama, kesimpulan, skor, created_at)
   - `lkpd_submissions` (id, lkpd_id, user_id, anggota, jawaban, nilai, catatan_guru)
   - `evaluasi_results` (id, user_id, evaluasi_id, skor, detail_jawaban, created_at)
   - `refleksi_siswa` (id, user_id, tingkat_pemahaman, kesulitan, pesan, created_at)

---

## 🚀 Menjalankan Proyek Secara Lokal

1. **Prasyarat**: Node.js v18+ atau web server apa pun (Live Server / Apache / Nginx).
2. Jalankan server pengembangan:
   ```bash
   npm run dev
   ```
3. Buka browser pada alamat:
   ```text
   http://localhost:3000
   ```
   Seluruh navigasi antar-halaman bekerja secara presisi (contoh: klik *Mulai Belajar*, *Materi*, *SQ3R*, *Aktivitas*, *E-LKPD*, *Latihan*, *Game*, *Evaluasi*, *Refleksi*, atau *Masuk*).
