-- =========================================================
-- SIBACA - Database inti
-- Kompatibilitas: MySQL 8+ dan MariaDB modern
-- Jalankan melalui phpMyAdmin atau MySQL CLI.
-- =========================================================

CREATE DATABASE IF NOT EXISTS sibaca
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE sibaca;

-- ---------------------------------------------------------
-- Tabel kelas
-- ---------------------------------------------------------
CREATE TABLE IF NOT EXISTS kelas (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    nama_kelas VARCHAR(50) NOT NULL,
    tahun_ajaran VARCHAR(20) NOT NULL,
    keterangan VARCHAR(255) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_kelas_tahun (nama_kelas, tahun_ajaran)
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------
-- Tabel users
-- Siswa login menggunakan NISN.
-- Guru dan admin login menggunakan username.
-- Password wajib disimpan sebagai hash dari password_hash().
-- Tidak ada akun/password default yang dibuat oleh SQL ini.
-- ---------------------------------------------------------
CREATE TABLE IF NOT EXISTS users (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    nisn VARCHAR(20) NULL,
    username VARCHAR(50) NULL,
    nama_lengkap VARCHAR(120) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('admin', 'guru', 'siswa') NOT NULL DEFAULT 'siswa',
    kelas_id BIGINT UNSIGNED NULL,
    status ENUM('aktif', 'nonaktif') NOT NULL DEFAULT 'aktif',
    last_login_at DATETIME NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_users_nisn (nisn),
    UNIQUE KEY uq_users_username (username),
    KEY idx_users_role_status (role, status),
    KEY idx_users_kelas (kelas_id),
    CONSTRAINT fk_users_kelas
        FOREIGN KEY (kelas_id) REFERENCES kelas(id)
        ON UPDATE CASCADE
        ON DELETE SET NULL
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------
-- Tabel materi
-- Disiapkan agar materi dapat dikelola guru/admin dari DB.
-- Konten frontend yang sekarang masih berupa data statis
-- dapat dimigrasikan secara bertahap pada tahap integrasi.
-- ---------------------------------------------------------
CREATE TABLE IF NOT EXISTS materi (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    judul VARCHAR(180) NOT NULL,
    slug VARCHAR(200) NOT NULL,
    deskripsi TEXT NULL,
    konten LONGTEXT NULL,
    status ENUM('draft', 'terbit', 'arsip') NOT NULL DEFAULT 'draft',
    dibuat_oleh BIGINT UNSIGNED NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_materi_slug (slug),
    KEY idx_materi_status (status),
    CONSTRAINT fk_materi_pembuat
        FOREIGN KEY (dibuat_oleh) REFERENCES users(id)
        ON UPDATE CASCADE
        ON DELETE SET NULL
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------
-- Tabel aktivitas_sq3r
-- Menyimpan jawaban Survey, Question, Read, Recite, Review.
-- Setiap penyimpanan dapat menjadi satu percobaan aktivitas.
-- ---------------------------------------------------------
CREATE TABLE IF NOT EXISTS aktivitas_sq3r (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id BIGINT UNSIGNED NOT NULL,
    materi_id BIGINT UNSIGNED NULL,
    jawaban_survey TEXT NULL,
    jawaban_question TEXT NULL,
    catatan_read TEXT NULL,
    jawaban_recite TEXT NULL,
    jawaban_review TEXT NULL,
    status ENUM('draft', 'dikumpulkan', 'dinilai') NOT NULL DEFAULT 'draft',
    nilai DECIMAL(5,2) NULL,
    umpan_balik TEXT NULL,
    dikumpulkan_at DATETIME NULL,
    dinilai_oleh BIGINT UNSIGNED NULL,
    dinilai_at DATETIME NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_sq3r_user (user_id),
    KEY idx_sq3r_materi (materi_id),
    KEY idx_sq3r_status (status),
    KEY idx_sq3r_penilai (dinilai_oleh),
    CONSTRAINT fk_sq3r_user
        FOREIGN KEY (user_id) REFERENCES users(id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,
    CONSTRAINT fk_sq3r_materi
        FOREIGN KEY (materi_id) REFERENCES materi(id)
        ON UPDATE CASCADE
        ON DELETE SET NULL,
    CONSTRAINT fk_sq3r_penilai
        FOREIGN KEY (dinilai_oleh) REFERENCES users(id)
        ON UPDATE CASCADE
        ON DELETE SET NULL
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;

-- Selesai. Buat akun admin melalui proses PHP CLI yang aman
-- pada tahap autentikasi; jangan menyimpan password plaintext
-- atau menggunakan akun demo pada database produksi.
