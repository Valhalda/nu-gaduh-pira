-- ============================================================================
-- SIBACA (Sistem Informasi Baca dan Pemahaman)
-- Skema Database MySQL (Phase 3 & Phase 4)
-- Engine: InnoDB | Charset: utf8mb4 | Collation: utf8mb4_unicode_ci
-- Target: XAMPP Apache + MySQL / phpMyAdmin (http://localhost/SIBACA/)
-- ============================================================================

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET time_zone = "+07:00";
SET NAMES utf8mb4;

CREATE DATABASE IF NOT EXISTS `db_sibaca`
  DEFAULT CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `db_sibaca`;

SET FOREIGN_KEY_CHECKS = 0;

-- ----------------------------------------------------------------------------
-- 1. AKUN PENGGUNA & KELAS
-- ----------------------------------------------------------------------------

CREATE TABLE IF NOT EXISTS `users` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `username` VARCHAR(50) NOT NULL,
  `nama_lengkap` VARCHAR(120) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `role` ENUM('siswa','guru','admin') NOT NULL DEFAULT 'siswa',
  `preferensi_font` ENUM('normal','large') NOT NULL DEFAULT 'normal',
  `xp_total` INT UNSIGNED NOT NULL DEFAULT 0,
  `streak_hari` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `last_login_at` DATETIME NULL DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_username` (`username`),
  KEY `idx_users_role_active` (`role`, `is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `classes` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `kode_kelas` VARCHAR(30) NOT NULL,
  `nama_kelas` VARCHAR(60) NOT NULL,
  `tingkat` VARCHAR(20) NOT NULL DEFAULT '5 SD',
  `tahun_ajaran` VARCHAR(20) NOT NULL,
  `wali_guru_id` BIGINT UNSIGNED NULL DEFAULT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_classes_kode` (`kode_kelas`),
  KEY `idx_classes_wali` (`wali_guru_id`),
  CONSTRAINT `fk_classes_wali_guru`
    FOREIGN KEY (`wali_guru_id`) REFERENCES `users` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `class_enrollments` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `class_id` INT UNSIGNED NOT NULL,
  `peran_kelas` ENUM('siswa','guru_pengampu') NOT NULL DEFAULT 'siswa',
  `is_primary` TINYINT(1) NOT NULL DEFAULT 1,
  `enrolled_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_user_class` (`user_id`, `class_id`),
  KEY `idx_enroll_class_role` (`class_id`, `peran_kelas`),
  CONSTRAINT `fk_enroll_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_enroll_class`
    FOREIGN KEY (`class_id`) REFERENCES `classes` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 2. MATERI & PROGRES MEMBACA
-- ----------------------------------------------------------------------------

CREATE TABLE IF NOT EXISTS `materials` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `kode_materi` VARCHAR(50) NOT NULL,
  `urutan_topik` TINYINT UNSIGNED NOT NULL DEFAULT 1,
  `judul_materi` VARCHAR(180) NOT NULL,
  `kategori` VARCHAR(80) NOT NULL,
  `deskripsi_singkat` TEXT NOT NULL,
  `isi_materi` LONGTEXT NOT NULL,
  `estimasi_menit` SMALLINT UNSIGNED NOT NULL DEFAULT 10,
  `badge_color` VARCHAR(30) NOT NULL DEFAULT 'blue',
  `cek_pertanyaan` VARCHAR(255) NULL DEFAULT NULL,
  `cek_opsi_a` VARCHAR(255) NULL DEFAULT NULL,
  `cek_opsi_b` VARCHAR(255) NULL DEFAULT NULL,
  `cek_opsi_c` VARCHAR(255) NULL DEFAULT NULL,
  `cek_kunci_opsi` ENUM('A','B','C') NULL DEFAULT NULL,
  `status_publikasi` ENUM('dipublikasikan','draf') NOT NULL DEFAULT 'dipublikasikan',
  `created_by` BIGINT UNSIGNED NULL DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_materials_kode` (`kode_materi`),
  KEY `idx_materials_pub_order` (`status_publikasi`, `urutan_topik`),
  CONSTRAINT `fk_materials_creator`
    FOREIGN KEY (`created_by`) REFERENCES `users` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `material_progress` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `material_id` INT UNSIGNED NOT NULL,
  `status` ENUM('belum_mulai','sedang_dibaca','selesai') NOT NULL DEFAULT 'belum_mulai',
  `persen_baca` TINYINT UNSIGNED NOT NULL DEFAULT 0,
  `mini_quiz_answer` CHAR(1) NULL DEFAULT NULL,
  `mini_quiz_passed` TINYINT(1) NOT NULL DEFAULT 0,
  `last_accessed_at` DATETIME NULL DEFAULT NULL,
  `completed_at` DATETIME NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_user_material` (`user_id`, `material_id`),
  CONSTRAINT `fk_matprog_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_matprog_material`
    FOREIGN KEY (`material_id`) REFERENCES `materials` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 3. AKTIVITAS SQ3R (5 TAHAP)
-- ----------------------------------------------------------------------------

CREATE TABLE IF NOT EXISTS `sq3r_activities` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `kode_aktivitas` VARCHAR(50) NOT NULL,
  `material_id` INT UNSIGNED NULL DEFAULT NULL,
  `judul_bacaan` VARCHAR(180) NOT NULL,
  `teks_bacaan` LONGTEXT NOT NULL,
  `gambar_ilustrasi` VARCHAR(255) NULL DEFAULT NULL,
  `opsi_survey_json` JSON NULL DEFAULT NULL,
  `kunci_survey` VARCHAR(80) NULL DEFAULT NULL,
  `opsi_review_json` JSON NULL DEFAULT NULL,
  `kunci_review` VARCHAR(80) NULL DEFAULT NULL,
  `status_publikasi` ENUM('dipublikasikan','draf') NOT NULL DEFAULT 'dipublikasikan',
  `created_by` BIGINT UNSIGNED NULL DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_sq3r_kode` (`kode_aktivitas`),
  CONSTRAINT `fk_sq3r_material`
    FOREIGN KEY (`material_id`) REFERENCES `materials` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_sq3r_creator`
    FOREIGN KEY (`created_by`) REFERENCES `users` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `sq3r_submissions` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `sq3r_activity_id` INT UNSIGNED NULL DEFAULT NULL,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `judul_teks` VARCHAR(180) NOT NULL,
  `tahap_terakhir` TINYINT UNSIGNED NOT NULL DEFAULT 1,
  `jawaban_survey` VARCHAR(120) NULL DEFAULT NULL,
  `catatan_survey` TEXT NULL DEFAULT NULL,
  `pertanyaan_1` VARCHAR(255) NULL DEFAULT NULL,
  `pertanyaan_2` VARCHAR(255) NULL DEFAULT NULL,
  `kata_kunci` VARCHAR(255) NULL DEFAULT NULL,
  `read_note` TEXT NULL DEFAULT NULL,
  `gagasan_utama` TEXT NULL DEFAULT NULL,
  `informasi_penting` TEXT NULL DEFAULT NULL,
  `penjelasan_siswa` TEXT NULL DEFAULT NULL,
  `jawaban_review_1` VARCHAR(120) NULL DEFAULT NULL,
  `kesimpulan` TEXT NULL DEFAULT NULL,
  `status` ENUM('draft','selesai') NOT NULL DEFAULT 'draft',
  `submitted_at` DATETIME NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_sq3r_user_act` (`user_id`, `sq3r_activity_id`, `status`),
  CONSTRAINT `fk_sq3rsub_activity`
    FOREIGN KEY (`sq3r_activity_id`) REFERENCES `sq3r_activities` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_sq3rsub_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 4. E-LKPD & SUBMISSION
-- ----------------------------------------------------------------------------

CREATE TABLE IF NOT EXISTS `lkpd` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `kode_lkpd` VARCHAR(40) NOT NULL,
  `material_id` INT UNSIGNED NULL DEFAULT NULL,
  `judul_lkpd` VARCHAR(180) NOT NULL,
  `topik` VARCHAR(120) NOT NULL,
  `tipe_pengerjaan` ENUM('mandiri','kelompok') NOT NULL DEFAULT 'mandiri',
  `estimasi_menit` SMALLINT UNSIGNED NOT NULL DEFAULT 25,
  `tujuan_pembelajaran` TEXT NOT NULL,
  `instruksi` TEXT NOT NULL,
  `judul_bacaan` VARCHAR(180) NOT NULL,
  `teks_referensi` LONGTEXT NOT NULL,
  `tips_siswa` TEXT NULL DEFAULT NULL,
  `label_q1` VARCHAR(255) NOT NULL,
  `label_q2` VARCHAR(255) NOT NULL,
  `label_q3` VARCHAR(255) NOT NULL,
  `skor_maks` SMALLINT UNSIGNED NOT NULL DEFAULT 100,
  `status_publikasi` ENUM('dipublikasikan','draf') NOT NULL DEFAULT 'dipublikasikan',
  `created_by` BIGINT UNSIGNED NULL DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_lkpd_kode` (`kode_lkpd`),
  CONSTRAINT `fk_lkpd_material`
    FOREIGN KEY (`material_id`) REFERENCES `materials` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_lkpd_creator`
    FOREIGN KEY (`created_by`) REFERENCES `users` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `lkpd_submissions` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `lkpd_id` INT UNSIGNED NOT NULL,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `class_id` INT UNSIGNED NULL DEFAULT NULL,
  `nama_pengirim` VARCHAR(120) NOT NULL,
  `anggota_kelompok` TEXT NULL DEFAULT NULL,
  `gagasan_utama` TEXT NOT NULL,
  `informasi_penting` TEXT NOT NULL,
  `jawaban_lkpd` TEXT NOT NULL,
  `catatan_lkpd` TEXT NULL DEFAULT NULL,
  `status_pengerjaan` ENUM('belum_dikerjakan','terkumpul','dinilai') NOT NULL DEFAULT 'terkumpul',
  `skor` TINYINT UNSIGNED NULL DEFAULT NULL,
  `umpan_balik_guru` TEXT NULL DEFAULT NULL,
  `graded_by` BIGINT UNSIGNED NULL DEFAULT NULL,
  `submitted_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `graded_at` DATETIME NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_lkpdsub_user` (`user_id`, `lkpd_id`),
  KEY `idx_lkpdsub_status_class` (`status_pengerjaan`, `class_id`),
  CONSTRAINT `fk_lkpdsub_lkpd`
    FOREIGN KEY (`lkpd_id`) REFERENCES `lkpd` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_lkpdsub_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_lkpdsub_class`
    FOREIGN KEY (`class_id`) REFERENCES `classes` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_lkpdsub_grader`
    FOREIGN KEY (`graded_by`) REFERENCES `users` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 5. LATIHAN SOAL
-- ----------------------------------------------------------------------------

CREATE TABLE IF NOT EXISTS `practice_sets` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `kode_paket` VARCHAR(50) NOT NULL,
  `material_id` INT UNSIGNED NULL DEFAULT NULL,
  `judul_paket` VARCHAR(160) NOT NULL,
  `deskripsi` TEXT NULL DEFAULT NULL,
  `status_publikasi` ENUM('dipublikasikan','draf') NOT NULL DEFAULT 'dipublikasikan',
  `created_by` BIGINT UNSIGNED NULL DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_pset_kode` (`kode_paket`),
  CONSTRAINT `fk_pset_material`
    FOREIGN KEY (`material_id`) REFERENCES `materials` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_pset_creator`
    FOREIGN KEY (`created_by`) REFERENCES `users` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `practice_questions` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `practice_set_id` INT UNSIGNED NOT NULL,
  `urutan` SMALLINT UNSIGNED NOT NULL,
  `kategori` VARCHAR(80) NOT NULL,
  `teks_kutipan` TEXT NULL DEFAULT NULL,
  `pertanyaan` TEXT NOT NULL,
  `bobot_poin` TINYINT UNSIGNED NOT NULL DEFAULT 20,
  `pembahasan` TEXT NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_pq_set_order` (`practice_set_id`, `urutan`),
  CONSTRAINT `fk_pq_set`
    FOREIGN KEY (`practice_set_id`) REFERENCES `practice_sets` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `practice_options` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `question_id` BIGINT UNSIGNED NOT NULL,
  `kode_opsi` ENUM('A','B','C','D') NOT NULL,
  `teks_opsi` VARCHAR(300) NOT NULL,
  `is_correct` TINYINT(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_pq_option` (`question_id`, `kode_opsi`),
  CONSTRAINT `fk_popt_question`
    FOREIGN KEY (`question_id`) REFERENCES `practice_questions` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `practice_attempts` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `practice_set_id` INT UNSIGNED NOT NULL,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `jumlah_benar` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  `total_soal` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  `skor_persen` DECIMAL(5,2) NOT NULL DEFAULT 0.00,
  `submitted_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_pa_user_set` (`user_id`, `practice_set_id`, `submitted_at`),
  CONSTRAINT `fk_pa_set`
    FOREIGN KEY (`practice_set_id`) REFERENCES `practice_sets` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_pa_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `practice_answers` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `attempt_id` BIGINT UNSIGNED NOT NULL,
  `question_id` BIGINT UNSIGNED NOT NULL,
  `selected_option_id` BIGINT UNSIGNED NULL DEFAULT NULL,
  `kode_opsi_dipilih` ENUM('A','B','C','D') NULL DEFAULT NULL,
  `is_correct` TINYINT(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_attempt_question` (`attempt_id`, `question_id`),
  CONSTRAINT `fk_pans_attempt`
    FOREIGN KEY (`attempt_id`) REFERENCES `practice_attempts` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_pans_question`
    FOREIGN KEY (`question_id`) REFERENCES `practice_questions` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_pans_option`
    FOREIGN KEY (`selected_option_id`) REFERENCES `practice_options` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 6. EVALUASI, TIMER SERVER, & HASIL
-- ----------------------------------------------------------------------------

CREATE TABLE IF NOT EXISTS `evaluations` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `kode_evaluasi` VARCHAR(50) NOT NULL,
  `material_id` INT UNSIGNED NULL DEFAULT NULL,
  `judul_evaluasi` VARCHAR(180) NOT NULL,
  `tipe_evaluasi` VARCHAR(80) NOT NULL DEFAULT 'Pilihan Ganda & Uraian',
  `judul_bacaan` VARCHAR(180) NOT NULL,
  `teks_stimulus` LONGTEXT NOT NULL,
  `durasi_menit` SMALLINT UNSIGNED NOT NULL DEFAULT 20,
  `kkm` TINYINT UNSIGNED NOT NULL DEFAULT 70,
  `status_publikasi` ENUM('dipublikasikan','draf') NOT NULL DEFAULT 'dipublikasikan',
  `created_by` BIGINT UNSIGNED NULL DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_eval_kode` (`kode_evaluasi`),
  CONSTRAINT `fk_eval_material`
    FOREIGN KEY (`material_id`) REFERENCES `materials` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_eval_creator`
    FOREIGN KEY (`created_by`) REFERENCES `users` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `evaluation_questions` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `evaluation_id` INT UNSIGNED NOT NULL,
  `urutan` SMALLINT UNSIGNED NOT NULL,
  `tipe_soal` ENUM('pilihan_ganda','uraian') NOT NULL DEFAULT 'pilihan_ganda',
  `kompetensi` ENUM('gagasan_pokok','fakta_data','sebab_akibat','kesimpulan') NOT NULL,
  `pertanyaan` TEXT NOT NULL,
  `bobot_skor` DECIMAL(5,2) NOT NULL DEFAULT 25.00,
  `rubrik_uraian` TEXT NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_eq_eval_order` (`evaluation_id`, `urutan`),
  CONSTRAINT `fk_eq_eval`
    FOREIGN KEY (`evaluation_id`) REFERENCES `evaluations` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `evaluation_options` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `question_id` BIGINT UNSIGNED NOT NULL,
  `kode_opsi` ENUM('A','B','C','D') NOT NULL,
  `teks_opsi` VARCHAR(300) NOT NULL,
  `is_correct` TINYINT(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_eq_option` (`question_id`, `kode_opsi`),
  CONSTRAINT `fk_eopt_question`
    FOREIGN KEY (`question_id`) REFERENCES `evaluation_questions` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `evaluation_sessions` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `evaluation_id` INT UNSIGNED NOT NULL,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `status_sesi` ENUM('berlangsung','selesai','waktu_habis') NOT NULL DEFAULT 'berlangsung',
  `started_at` DATETIME NOT NULL,
  `expires_at` DATETIME NOT NULL,
  `submitted_at` DATETIME NULL DEFAULT NULL,
  `timed_out` TINYINT(1) NOT NULL DEFAULT 0,
  `jumlah_benar_pg` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  `total_soal_pg` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  `skor_pg` DECIMAL(5,2) NOT NULL DEFAULT 0.00,
  `skor_uraian` DECIMAL(5,2) NULL DEFAULT NULL,
  `skor_akhir` DECIMAL(5,2) NOT NULL DEFAULT 0.00,
  `kategori_nilai` CHAR(1) NULL DEFAULT NULL,
  `predikat` VARCHAR(60) NULL DEFAULT NULL,
  `status_tuntas` TINYINT(1) NOT NULL DEFAULT 0,
  `umpan_balik_guru` TEXT NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_eval_ses_user` (`user_id`, `evaluation_id`, `status_sesi`),
  CONSTRAINT `fk_es_eval`
    FOREIGN KEY (`evaluation_id`) REFERENCES `evaluations` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_es_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `evaluation_answers` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `session_id` BIGINT UNSIGNED NOT NULL,
  `question_id` BIGINT UNSIGNED NOT NULL,
  `selected_option_id` BIGINT UNSIGNED NULL DEFAULT NULL,
  `kode_opsi_dipilih` ENUM('A','B','C','D') NULL DEFAULT NULL,
  `jawaban_uraian` TEXT NULL DEFAULT NULL,
  `is_correct` TINYINT(1) NULL DEFAULT NULL,
  `poin_diperoleh` DECIMAL(5,2) NOT NULL DEFAULT 0.00,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_eval_ses_question` (`session_id`, `question_id`),
  CONSTRAINT `fk_ea_session`
    FOREIGN KEY (`session_id`) REFERENCES `evaluation_sessions` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_ea_question`
    FOREIGN KEY (`question_id`) REFERENCES `evaluation_questions` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_ea_option`
    FOREIGN KEY (`selected_option_id`) REFERENCES `evaluation_options` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 7. REFLEKSI SISWA
-- ----------------------------------------------------------------------------

CREATE TABLE IF NOT EXISTS `reflections` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `class_id` INT UNSIGNED NULL DEFAULT NULL,
  `topik_refleksi` VARCHAR(180) NOT NULL DEFAULT 'Refleksi Pembelajaran Teks Informasi & SQ3R',
  `emotikon_perasaan` VARCHAR(60) NOT NULL,
  `tingkat_pemahaman` ENUM('sangat_paham','cukup_paham','kurang_paham') NOT NULL,
  `kendala_kategori` VARCHAR(80) NOT NULL,
  `hal_dipahami` TEXT NOT NULL,
  `kendala_detail` TEXT NULL DEFAULT NULL,
  `rencana_perbaikan` TEXT NULL DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_reflections_user` (`user_id`, `created_at`),
  CONSTRAINT `fk_refl_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_refl_class`
    FOREIGN KEY (`class_id`) REFERENCES `classes` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 8. GAME 10 LEVEL, LENCANA, XP, & AUDIT GURU
-- ----------------------------------------------------------------------------

CREATE TABLE IF NOT EXISTS `badges` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `kode_badge` VARCHAR(40) NOT NULL,
  `nama_lencana` VARCHAR(140) NOT NULL,
  `kategori` VARCHAR(80) NOT NULL,
  `deskripsi` TEXT NOT NULL,
  `icon_class` VARCHAR(60) NOT NULL DEFAULT 'bi-award-fill',
  `warna_hex` CHAR(7) NOT NULL DEFAULT '#0284c7',
  `xp_bonus` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  `created_by` BIGINT UNSIGNED NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_badges_kode` (`kode_badge`),
  CONSTRAINT `fk_badges_creator`
    FOREIGN KEY (`created_by`) REFERENCES `users` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `quests` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `level_number` TINYINT UNSIGNED NOT NULL,
  `quest_code` VARCHAR(40) NOT NULL,
  `title` VARCHAR(140) NOT NULL,
  `location` VARCHAR(120) NOT NULL,
  `description` TEXT NOT NULL,
  `learning_objective` TEXT NOT NULL,
  `difficulty` ENUM('Mudah','Sedang','Menantang','Tinggi','Master') NOT NULL DEFAULT 'Mudah',
  `estimated_minutes` SMALLINT UNSIGNED NOT NULL DEFAULT 10,
  `equipment` VARCHAR(255) NOT NULL,
  `question_prompt` TEXT NOT NULL,
  `comprehension_prompt` TEXT NOT NULL,
  `reward_xp` SMALLINT UNSIGNED NOT NULL DEFAULT 100,
  `badge_id` INT UNSIGNED NULL DEFAULT NULL,
  `pass_criteria` TEXT NOT NULL,
  `safety_notes` TEXT NOT NULL,
  `map_x` DECIMAL(5,2) NOT NULL DEFAULT 50.00,
  `map_y` DECIMAL(5,2) NOT NULL DEFAULT 50.00,
  `status_publikasi` ENUM('dipublikasikan','draf') NOT NULL DEFAULT 'dipublikasikan',
  `updated_by` BIGINT UNSIGNED NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_quest_level` (`level_number`),
  UNIQUE KEY `uq_quest_code` (`quest_code`),
  CONSTRAINT `fk_quests_badge`
    FOREIGN KEY (`badge_id`) REFERENCES `badges` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_quests_updater`
    FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `quest_clues` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `quest_id` INT UNSIGNED NOT NULL,
  `urutan` TINYINT UNSIGNED NOT NULL,
  `label` VARCHAR(100) NOT NULL,
  `teks_petunjuk` TEXT NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_clue_order` (`quest_id`, `urutan`),
  CONSTRAINT `fk_qclues_quest`
    FOREIGN KEY (`quest_id`) REFERENCES `quests` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `quest_tasks` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `quest_id` INT UNSIGNED NOT NULL,
  `urutan` TINYINT UNSIGNED NOT NULL,
  `deskripsi_tugas` TEXT NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_task_order` (`quest_id`, `urutan`),
  CONSTRAINT `fk_qtasks_quest`
    FOREIGN KEY (`quest_id`) REFERENCES `quests` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `quest_options` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `quest_id` INT UNSIGNED NOT NULL,
  `kode_opsi` ENUM('A','B','C','D') NOT NULL,
  `teks_opsi` VARCHAR(255) NOT NULL,
  `is_correct` TINYINT(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_qopt` (`quest_id`, `kode_opsi`),
  CONSTRAINT `fk_qopts_quest`
    FOREIGN KEY (`quest_id`) REFERENCES `quests` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `quest_hints` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `quest_id` INT UNSIGNED NOT NULL,
  `urutan` TINYINT UNSIGNED NOT NULL,
  `teks_hint` TEXT NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_hint_order` (`quest_id`, `urutan`),
  CONSTRAINT `fk_qhints_quest`
    FOREIGN KEY (`quest_id`) REFERENCES `quests` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `student_quest_progress` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `quest_id` INT UNSIGNED NOT NULL,
  `status` ENUM('locked','available','in_progress','submitted','completed') NOT NULL DEFAULT 'locked',
  `revealed_clues_count` TINYINT UNSIGNED NOT NULL DEFAULT 1,
  `checklist_state_json` JSON NULL DEFAULT NULL,
  `attempts_count` INT UNSIGNED NOT NULL DEFAULT 0,
  `xp_awarded` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  `started_at` DATETIME NULL DEFAULT NULL,
  `completed_at` DATETIME NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_student_quest` (`user_id`, `quest_id`),
  KEY `idx_sqp_user_status` (`user_id`, `status`),
  CONSTRAINT `fk_sqp_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_sqp_quest`
    FOREIGN KEY (`quest_id`) REFERENCES `quests` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `quest_submissions` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `progress_id` BIGINT UNSIGNED NOT NULL,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `quest_id` INT UNSIGNED NOT NULL,
  `attempt_number` INT UNSIGNED NOT NULL DEFAULT 1,
  `tahap_quest` VARCHAR(50) NOT NULL DEFAULT 'laporan_temuan',
  `hasil_pengamatan` TEXT NOT NULL,
  `selected_option_id` BIGINT UNSIGNED NULL DEFAULT NULL,
  `jawaban_quest` ENUM('A','B','C','D') NOT NULL,
  `jawaban_pemahaman` TEXT NOT NULL,
  `kesimpulan_siswa` TEXT NOT NULL,
  `catatan_siswa` TEXT NULL DEFAULT NULL,
  `is_correct` TINYINT(1) NOT NULL DEFAULT 0,
  `status_transisi` ENUM('submitted','completed','revisi') NOT NULL DEFAULT 'submitted',
  `submitted_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_qsub_user_quest` (`user_id`, `quest_id`, `submitted_at`),
  CONSTRAINT `fk_qsub_progress`
    FOREIGN KEY (`progress_id`) REFERENCES `student_quest_progress` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_qsub_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_qsub_quest`
    FOREIGN KEY (`quest_id`) REFERENCES `quests` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_qsub_option`
    FOREIGN KEY (`selected_option_id`) REFERENCES `quest_options` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `user_badges` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `badge_id` INT UNSIGNED NOT NULL,
  `quest_id` INT UNSIGNED NULL DEFAULT NULL,
  `earned_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_user_badge` (`user_id`, `badge_id`),
  CONSTRAINT `fk_ub_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_ub_badge`
    FOREIGN KEY (`badge_id`) REFERENCES `badges` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_ub_quest`
    FOREIGN KEY (`quest_id`) REFERENCES `quests` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `xp_transactions` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `source_type` ENUM('quest','badge','materi','sq3r','lkpd','latihan','evaluasi','bonus_guru') NOT NULL,
  `source_id` BIGINT UNSIGNED NOT NULL,
  `xp_amount` INT NOT NULL,
  `keterangan` VARCHAR(200) NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_xp_once` (`user_id`, `source_type`, `source_id`),
  CONSTRAINT `fk_xp_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `content_audit_logs` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `actor_user_id` BIGINT UNSIGNED NULL DEFAULT NULL,
  `entity_type` ENUM('materials','sq3r_activities','lkpd','practice_sets','evaluations','quests','badges') NOT NULL,
  `entity_id` BIGINT UNSIGNED NOT NULL,
  `action_type` ENUM('create','update','publish','archive','grade') NOT NULL,
  `summary` VARCHAR(255) NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_audit_entity` (`entity_type`, `entity_id`),
  KEY `idx_audit_actor` (`actor_user_id`, `created_at`),
  CONSTRAINT `fk_audit_actor`
    FOREIGN KEY (`actor_user_id`) REFERENCES `users` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- DATA AWAL PENGUJIAN LOKAL (AMAN DENGAN PASSWORD HASH BCRYPT)
-- Catatan pengujian lokal (XAMPP):
--   Siswa V-A : username = 0098472311 | sandi = Siswa@Sibaca26
--   Siswa V-B : username = 0098472312 | sandi = Siswa@Sibaca26
--   Guru V-A  : username = guru_sibaca | sandi = Guru@Sibaca26
--   Guru V-B  : username = guru_vb     | sandi = Guru@Sibaca26
--   Admin     : username = admin_sibaca| sandi = Admin@Sibaca26
-- ============================================================================

INSERT IGNORE INTO `users` (`id`, `username`, `nama_lengkap`, `password_hash`, `role`, `preferensi_font`, `xp_total`, `streak_hari`, `is_active`) VALUES
(1, '0098472311', 'Rafi Muhamad', '$2y$10$icxP9I400YZ5yzAa3/MQl.e9eqHQjyuQTyn7UJZTuKcK6rePY72gW', 'siswa', 'normal', 0, 1, 1),
(2, '0098472312', 'Siti Aminah', '$2y$10$RTJMSYLSWw0Np/qMaC24LOl/VtUhDuCrdzuR8izqYR4z52zogKc/a', 'siswa', 'normal', 0, 1, 1),
(3, 'guru_sibaca', 'Ibu Sari Wahyuni, S.Pd.', '$2y$10$u6ncSrFkckk8vjWw8Sz2pujvd3NVPqCtssUJKs1VPZYSEONvN.Tee', 'guru', 'normal', 0, 0, 1),
(4, 'guru_vb', 'Bapak Budi Santoso, S.Pd.', '$2y$10$O254glB/juhuE8t4jNxHVOcfzU8TtxT/mzBGkkCxYFMM7pF57IZTC', 'guru', 'normal', 0, 0, 1),
(5, 'admin_sibaca', 'Administrator SIBACA', '$2y$10$HIAwuUlvp/FfAE9sVwGl..Nmsy89YuhaNzH4aCShEpfqseQNr7lla', 'admin', 'normal', 0, 0, 1);

INSERT IGNORE INTO `classes` (`id`, `kode_kelas`, `nama_kelas`, `tingkat`, `tahun_ajaran`, `wali_guru_id`, `is_active`) VALUES
(1, 'V-A-2025', 'Kelas V-A', '5 SD', '2025/2026', 3, 1),
(2, 'V-B-2025', 'Kelas V-B', '5 SD', '2025/2026', 4, 1);

INSERT IGNORE INTO `class_enrollments` (`id`, `user_id`, `class_id`, `peran_kelas`, `is_primary`) VALUES
(1, 1, 1, 'siswa', 1),
(2, 2, 2, 'siswa', 1);

INSERT IGNORE INTO `materials` (`id`, `kode_materi`, `urutan_topik`, `judul_materi`, `kategori`, `deskripsi_singkat`, `isi_materi`, `estimasi_menit`, `badge_color`, `cek_pertanyaan`, `cek_opsi_a`, `cek_opsi_b`, `cek_opsi_c`, `cek_kunci_opsi`, `status_publikasi`, `created_by`) VALUES
(1, 'teks_informasi_1', 1, 'Apa Itu Teks Informasi?', 'Definisi & Konsep', 'Mengenal teks yang berisi fakta nyata dan membedakannya dengan cerita khayalan.', 'Teks informasi adalah teks yang ditulis berdasarkan fakta nyata, data yang dapat dibuktikan, dan peristiwa yang benar-benar terjadi di dunia nyata.', 8, 'blue', 'Pilihlah pernyataan yang paling tepat mengenai teks informasi:', 'Teks informasi berisi cerita khayalan putri raja dan naga terbang.', 'Teks informasi berisi fakta nyata, data, dan peristiwa sebenarnya untuk menambah wawasan.', 'Teks informasi hanya boleh dibaca oleh ilmuwan laboratorium.', 'B', 'dipublikasikan', 3),
(2, 'teks_informasi_2', 2, 'Struktur Teks Informasi: Mengapa Kita Harus Menghemat Air?', 'Struktur Teks', 'Mengenal bagian pembuka, penjelasan sebab-akibat, dan kesimpulan teks hemat air.', 'Struktur teks informasi terdiri atas Pembuka (Pernyataan Umum), Bagian Isi (Rangkaian Penjelasan & Fakta Penting), dan Bagian Penutup (Simpulan / Rekomendasi).', 10, 'green', NULL, NULL, NULL, NULL, NULL, 'dipublikasikan', 3),
(3, 'teks_informasi_3', 3, 'Ciri-Ciri Bahasa Teks Informasi', 'Kaidah Bahasa', 'Mengenali kata arti sebenarnya (denotatif), kata hubung sebab-akibat, istilah ilmu, dan kalimat berita.', 'Ciri bahasa teks informasi mencakup kata makna sebenarnya (denotatif), konjungsi sebab-akibat (karena, sehingga), istilah pengetahuan, dan kalimat fakta.', 12, 'purple', NULL, NULL, NULL, NULL, NULL, 'dipublikasikan', 3),
(4, 'teks_informasi_4', 4, 'Contoh & Analisis Teks Pelestarian Alam', 'Analisis Kasus', 'Membaca teks nyata tentang menanam pohon di sekolah dan menemukan ide pokoknya.', 'Kegiatan menanam pohon peneduh di taman sekolah membantu udara menjadi lebih sejuk serta membantu tanah menyerap air hujan dengan lebih baik.', 15, 'orange', NULL, NULL, NULL, NULL, NULL, 'dipublikasikan', 3);

INSERT IGNORE INTO `sq3r_activities` (`id`, `kode_aktivitas`, `material_id`, `judul_bacaan`, `teks_bacaan`, `gambar_ilustrasi`, `opsi_survey_json`, `kunci_survey`, `opsi_review_json`, `kunci_review`, `status_publikasi`, `created_by`) VALUES
(1, 'sq3r_01', 2, 'Mengapa Kita Harus Menghemat Air?', 'Air adalah salah satu sumber daya alam yang sangat penting bagi kehidupan manusia. Tubuh kita membutuhkan air untuk tetap sehat, serta air juga digunakan untuk pertanian, industri, dan kegiatan sehari-hari lainnya. Jika air digunakan secara berlebihan, maka ketersediaan air bersih dapat berkurang. Oleh karena itu, kita perlu menghemat air mulai dari hal kecil, seperti menutup keran saat tidak digunakan.', 'assets/images/water-conservation.jpg', JSON_OBJECT('cara_membuat_air_bersih','Cara membuat air bersih','pentingnya_menghemat_air','Pentingnya menghemat air','jenis_sumber_air','Jenis-jenis sumber air','kegiatan_bermain_air','Kegiatan bermain dengan air'), 'pentingnya_menghemat_air', JSON_OBJECT('pentingnya_menghemat_air','Pentingnya menghemat air','cara_membuat_air_bersih','Cara membuat air bersih','jenis_sumber_air','Jenis-jenis sumber air','kegiatan_bermain_air','Kegiatan bermain dengan air'), 'pentingnya_menghemat_air', 'dipublikasikan', 3);

INSERT IGNORE INTO `lkpd` (`id`, `kode_lkpd`, `material_id`, `judul_lkpd`, `topik`, `tipe_pengerjaan`, `estimasi_menit`, `tujuan_pembelajaran`, `instruksi`, `judul_bacaan`, `teks_referensi`, `tips_siswa`, `label_q1`, `label_q2`, `label_q3`, `skor_maks`, `status_publikasi`, `created_by`) VALUES
(1, 'lkpd-01', 2, 'LKPD 1: Konservasi Air Bersih di Sekolah', 'Teks Eksplanasi Sains', 'kelompok', 25, 'Siswa mampu menemukan gagasan pokok, fakta angka, dan merumuskan solusi hemat air bersama kelompok.', 'Bacalah teks dengan cermat, diskusikan bersama kelompok, dan lengkapi ketiga pertanyaan analisis.', 'Konservasi Air Bersih di Lingkungan Sekolah', 'Sekolah adalah tempat bagi ratusan siswa dan guru beraktivitas setiap hari. Satu tetesan keran bocor dapat membuang hingga 20 liter air bersih per hari. Jika ada 5 keran bocor, ratusan liter air terbuang sia-sia setiap minggu.', 'Carilah data angka dan gagasan utama dari tiap paragraf.', '1. Apa gagasan pokok dari paragraf kedua bacaan?', '2. Sebutkan fakta berupa angka (data) yang kamu temukan dalam teks!', '3. Menurut kelompokmu, apa 3 langkah nyata yang bisa dilakukan siswa di sekolah agar tidak boros air?', 100, 'dipublikasikan', 3),
(2, 'lkpd-02', 1, 'LKPD 2: Pengolahan Sampah Plastik', 'Membaca Teliti', 'mandiri', 20, 'Siswa mampu menemukan informasi tersurat mengenai lama penguraian plastik dan prinsip 3R.', 'Bacalah teks eksplanasi secara mandiri, catat data penting, lalu jawab seluruh pertanyaan.', 'Pengolahan Sampah Plastik dan Daur Ulang', 'Sampah plastik membutuhkan waktu sangat lama untuk terurai secara alami di tanah, yakni antara 100 hingga 500 tahun. Solusi efektif yang dapat diterapkan siswa adalah prinsip 3R: Reduce, Reuse, dan Recycle.', 'Perhatikan lama waktu penguraian plastik dan prinsip 3R.', '1. Mengapa sampah plastik dapat mencemari lingkungan dalam jangka waktu sangat lama?', '2. Berapa lama perkiraan waktu penguraian plastik yang tertulis dalam teks?', '3. Sebutkan 3 contoh penerapan prinsip 3R yang dapat kamu lakukan di rumah!', 100, 'dipublikasikan', 3),
(3, 'lkpd-03', 3, 'LKPD 3: Mengenal Energi Terbarukan', 'Perbandingan Fakta', 'kelompok', 30, 'Siswa mampu membandingkan kelebihan panel surya dan pembangkit listrik tenaga bayu.', 'Bandingkan sumber energi surya dan angin pada bacaan bersama kelompokmu.', 'Energi Terbarukan: Panel Surya dan Kincir Angin', 'Panel surya cocok dipasang di daerah tropis yang kaya sinar matahari, sedangkan turbin angin efektif di wilayah pesisir atau perbukitan berangin kencang.', 'Catat perbedaan cara kerja dan tantangan antara panel surya dan turbin angin.', '1. Mengapa energi terbarukan diperlukan untuk menggantikan bahan bakar fosil?', '2. Sebutkan kelebihan panel surya dan wilayah yang cocok untuk turbin angin berdasarkan teks!', '3. Diskusikan: energi terbarukan apa yang paling cocok dikembangkan di daerah tempat tinggalmu dan mengapa?', 100, 'dipublikasikan', 3),
(4, 'lkpd-04', 4, 'LKPD 4: Kekayaan Hayati Indonesia', 'Observasi Satwa Nusantara', 'mandiri', 20, 'Siswa mampu menemukan ide pokok dan data faktual tentang pelestarian komodo dan orangutan.', 'Bacalah teks observasi satwa langka dengan cermat dan temukan ide pokok tiap paragraf.', 'Pelestarian Satwa Langka Nusantara', 'Komodo adalah kadal terbesar di dunia dengan panjang mencapai 3 meter dan berat lebih dari 70 kilogram. Orangutan berperan penting menyebarkan biji buah-buahan di hutan hujan tropis.', 'Temukan ukuran tubuh komodo, peran orangutan, dan cara pelestariannya.', '1. Apa ide pokok yang disampaikan pada paragraf ketiga bacaan?', '2. Sebutkan data ukuran panjang dan berat komodo yang terdapat dalam teks!', '3. Mengapa orangutan disebut berperan penting bagi kelestarian hutan hujan tropis?', 100, 'dipublikasikan', 3);

INSERT IGNORE INTO `practice_sets` (`id`, `kode_paket`, `material_id`, `judul_paket`, `deskripsi`, `status_publikasi`, `created_by`) VALUES
(1, 'paket_latihan_01', 1, 'Latihan Pemahaman Teks Informasi', 'Paket latihan 5 soal pilihan ganda untuk menguji pemahaman teks informasi dan fakta.', 'dipublikasikan', 3);

INSERT IGNORE INTO `practice_questions` (`id`, `practice_set_id`, `urutan`, `kategori`, `teks_kutipan`, `pertanyaan`, `bobot_poin`, `pembahasan`) VALUES
(1, 1, 1, 'Definisi Teks Informasi', NULL, 'Teks yang ditulis berdasarkan fakta, data yang nyata, dan peristiwa yang benar-benar terjadi disebut ...', 20, 'Teks informasi ditulis berdasarkan fakta nyata dan peristiwa yang sungguh terjadi untuk memberi wawasan bagi pembaca.'),
(2, 1, 2, 'Gagasan Utama', 'Air adalah salah satu sumber daya alam yang sangat penting bagi kehidupan manusia. Tubuh kita membutuhkan air untuk tetap sehat, serta air juga digunakan untuk pertanian dan industri.', 'Gagasan utama dari kutipan paragraf di atas adalah ...', 20, 'Kalimat utama terletak di awal paragraf (deduktif), yaitu pentingnya air bagi kehidupan manusia.'),
(3, 1, 3, 'Fakta vs Opini', NULL, 'Di antara kalimat berikut, manakah yang merupakan kalimat fakta dalam teks informasi?', 20, 'Kalimat dengan angka terukur (20 liter air per hari) adalah fakta yang dapat dibuktikan.'),
(4, 1, 4, 'Metode SQ3R', NULL, 'Dalam metode SQ3R, langkah menyusun pertanyaan pemandu 5W+1H dilakukan pada tahap ...', 20, 'Tahap Question (Q) membantu pembaca merumuskan pertanyaan sebelum membaca detail teks.'),
(5, 1, 5, 'Struktur Teks', NULL, 'Bagian teks informasi yang berisi ringkasan pokok bacaan atau ajakan bijak kepada pembaca disebut ...', 20, 'Bagian penutup (simpulan) merangkum inti bacaan dan pesan tindak lanjut bagi pembaca.');

INSERT IGNORE INTO `practice_options` (`id`, `question_id`, `kode_opsi`, `teks_opsi`, `is_correct`) VALUES
(1, 1, 'A', 'Teks fabel atau dongeng khayalan', 0),
(2, 1, 'B', 'Teks informasi (faktual/nonfiksi)', 1),
(3, 1, 'C', 'Teks puisi kiasan romantis', 0),
(4, 2, 'A', 'Pertanian memerlukan teknologi modern', 0),
(5, 2, 'B', 'Manusia bisa hidup tanpa memerlukan air', 0),
(6, 2, 'C', 'Air adalah sumber daya alam yang sangat penting bagi kehidupan manusia', 1),
(7, 3, 'A', 'Satu tetesan keran bocor dapat membuang hingga 20 liter air bersih per hari.', 1),
(8, 3, 'B', 'Menurut saya, semua orang pasti suka bermain air di sungai yang jernih.', 0),
(9, 3, 'C', 'Air di pegunungan terasa sangat ajaib bagaikan minuman dari negeri dongeng.', 0),
(10, 4, 'A', 'Survey (Meninjau)', 0),
(11, 4, 'B', 'Question (Bertanya)', 1),
(12, 4, 'C', 'Recite (Menceritakan)', 0),
(13, 5, 'A', 'Pernyataan umum pembuka', 0),
(14, 5, 'B', 'Deretan penjelas sebab-akibat', 0),
(15, 5, 'C', 'Bagian penutup atau simpulan', 1);

INSERT IGNORE INTO `evaluations` (`id`, `kode_evaluasi`, `material_id`, `judul_evaluasi`, `tipe_evaluasi`, `judul_bacaan`, `teks_stimulus`, `durasi_menit`, `kkm`, `status_publikasi`, `created_by`) VALUES
(1, 'eval_akhir_01', 2, 'Evaluasi Akhir Literasi: Siklus Air', 'Pilihan Ganda & Uraian', 'Siklus Air dan Kelangsungan Makhluk Hidup', '[Paragraf 1] Air di permukaan bumi mengalami perputaran alami secara terus-menerus yang dikenal sebagai siklus hidrologi. [Paragraf 2] Pengembunan membentuk awan (kondensasi), lalu jatuh sebagai hujan (presipitasi) dan meresap ke tanah (infiltrasi). [Paragraf 3] Proporsi air tawar layak konsumsi kurang dari 3%, dan penebangan hutan liar menghambat infiltrasi sehingga memicu banjir serta kekeringan.', 20, 70, 'dipublikasikan', 3);

INSERT IGNORE INTO `evaluation_questions` (`id`, `evaluation_id`, `urutan`, `tipe_soal`, `kompetensi`, `pertanyaan`, `bobot_skor`, `rubrik_uraian`) VALUES
(1, 1, 1, 'pilihan_ganda', 'gagasan_pokok', '1. Gagasan utama yang terdapat pada paragraf pertama adalah ...', 20.00, NULL),
(2, 1, 2, 'pilihan_ganda', 'fakta_data', '2. Peristiwa jatuhnya butiran air awan ke bumi dalam bentuk hujan disebut ...', 20.00, NULL),
(3, 1, 3, 'pilihan_ganda', 'fakta_data', '3. Berdasarkan teks di atas, berapa proporsi air tawar layak konsumsi di bumi?', 20.00, NULL),
(4, 1, 4, 'pilihan_ganda', 'sebab_akibat', '4. Mengapa penebangan hutan liar dapat memicu terjadinya kekeringan saat kemarau?', 20.00, NULL),
(5, 1, 5, 'uraian', 'kesimpulan', '5. Tuliskan kesimpulan menyeluruh dari teks bacaan dengan kalimatmu sendiri!', 20.00, 'Memuat siklus hidrologi, keterbatasan air tawar <3%, dan ajakan menjaga kelestarian hutan.');

INSERT IGNORE INTO `evaluation_options` (`id`, `question_id`, `kode_opsi`, `teks_opsi`, `is_correct`) VALUES
(1, 1, 'A', 'Tanaman layu akibat kekurangan sinar matahari', 0),
(2, 1, 'B', 'Air di bumi mengalami perputaran alami secara terus menerus (siklus air)', 1),
(3, 1, 'C', 'Danau di pegunungan sangat dalam dan berbahaya', 0),
(4, 1, 'D', 'Angin bertiup kencang menuju daratan', 0),
(5, 2, 'A', 'Evaporasi', 0),
(6, 2, 'B', 'Transpirasi', 0),
(7, 2, 'C', 'Presipitasi', 1),
(8, 2, 'D', 'Infiltrasi buatan', 0),
(9, 3, 'A', 'Lebih dari 90%', 0),
(10, 3, 'B', 'Kurang dari 3%', 1),
(11, 3, 'C', 'Tepat 50%', 0),
(12, 4, 'A', 'Karena menghambat peresapan (infiltrasi) air hujan ke dalam tanah', 1),
(13, 4, 'B', 'Karena hewan liar meminum seluruh persediaan air', 0),
(14, 4, 'C', 'Karena matahari berhenti bersinar di hutan gundul', 0);

INSERT IGNORE INTO `badges` (`id`, `kode_badge`, `nama_lencana`, `kategori`, `deskripsi`, `icon_class`, `warna_hex`, `xp_bonus`, `created_by`) VALUES
(1, 'badge_1', 'Detektif Pemula: Mata Elang', 'Investigasi Kelas', 'Berhasil menemukan ciri benda dari bacaan dan mencocokkannya di kelas.', 'bi-eye-fill', '#0284c7', 0, 3),
(2, 'badge_2', 'Detektif Pustaka: Pemburu Kata', 'Eksplorasi Pustaka', 'Berhasil menemukan buku pengetahuan di perpustakaan memakai kata kunci.', 'bi-book-half', '#10b981', 0, 3),
(3, 'badge_3', 'Navigasi Ulung Koridor', 'Navigasi Teks', 'Berhasil mengikuti petunjuk arah berurutan dan membaca pesan di mading.', 'bi-compass-fill', '#8b5cf6', 0, 3),
(4, 'badge_4', 'Sahabat Alam: Pengamat Teliti', 'Observasi Taman', 'Berhasil mencocokkan ciri tumbuhan di bacaan dengan tanaman nyata di taman.', 'bi-flower1', '#16a34a', 0, 3),
(5, 'badge_5', 'Dekoder Rahasia Kantin', 'Literasi Gizi', 'Berhasil membaca informasi poster gizi seimbang dan menyimpulkan makanan sehat.', 'bi-cup-hot-fill', '#ea580c', 0, 3),
(6, 'badge_6', 'Detektif Siaga Medis', 'Klasifikasi UKS', 'Berhasil mengenali dan mengelompokkan alat pertolongan pertama di ruang UKS.', 'bi-bandaid-fill', '#ef4444', 0, 3),
(7, 'badge_7', 'Pencari Jejak Tangkas', 'Prosedur Olahraga', 'Berhasil menyusun urutan area lapangan dan memahami fungsi garis batas keselamatan.', 'bi-trophy-fill', '#f59e0b', 0, 3),
(8, 'badge_8', 'Detektif Sains Cilik', 'Eksperimen IPA', 'Berhasil memahami urutan langkah percobaan sains dan aturan keselamatannya.', 'bi-radioactive', '#06b6d4', 0, 3),
(9, 'badge_9', 'Penyelidik Arsip Sejarah', 'Verifikasi Fakta', 'Berhasil memeriksa fakta nyata dari papan dan dokumen resmi di sekolah.', 'bi-hourglass-split', '#d97706', 0, 3),
(10, 'badge_10', 'MASTER DETEKTIF SIBACA (Piala Emas)', 'Puncak Literasi', 'Gelar tertinggi: Berhasil menuntaskan seluruh 10 Misi Detektif Literasi di sekolah.', 'bi-award-fill', '#eab308', 0, 3);

INSERT IGNORE INTO `quests` (`id`, `level_number`, `quest_code`, `title`, `location`, `description`, `learning_objective`, `difficulty`, `estimated_minutes`, `equipment`, `question_prompt`, `comprehension_prompt`, `reward_xp`, `badge_id`, `pass_criteria`, `safety_notes`, `map_x`, `map_y`, `status_publikasi`, `updated_by`) VALUES
(1, 1, 'quest_lvl_1', 'Benda yang Hilang', 'Ruang Kelas', 'Ada satu benda kecil di kelas yang membantu kita merapikan tulisan pensil. Ayo baca petunjuknya dan temukan benda yang cocok di kelas!', 'Menemukan ciri benda dari bacaan, lalu mencocokkannya dengan benda nyata di kelas.', 'Mudah', 10, 'Buku catatan detektif, Pensil', 'Berdasarkan petunjuk teks dan pengamatanmu di kelas, benda apakah yang sedang dicari?', 'Tuliskan 2 ciri benda dari teks petunjuk yang membuktikan benda itu penghapus:', 100, 1, 'Memilih jawaban B (Penghapus) serta menuliskan hasil pengamatan dan ciri benda.', 'Berjalanlah pelan di kelas dan minta izin guru. Jangan berlari, memanjat kursi, atau mengambil barang teman tanpa izin.', 18.00, 38.00, 'dipublikasikan', 3),
(2, 2, 'quest_lvl_2', 'Buku Misterius', 'Perpustakaan', 'Ada buku pengetahuan alam tentang air dan bumi di perpustakaan. Ayo temukan bukunya di rak sains dan catat 1 fakta menarik di dalamnya!', 'Mencari buku pengetahuan nyata di rak perpustakaan memakai kata kunci judul.', 'Mudah', 15, 'Kartu perpustakaan, Buku catatan detektif', 'Berdasarkan kategori buku di perpustakaan, buku ensiklopedia sains tentang air termasuk jenis bacaan apa?', 'Tuliskan judul buku pengetahuan yang kamu temukan dan 1 fakta penting di dalamnya:', 120, 2, 'Memilih jawaban C (Buku nonfiksi faktual) dan mencatat fakta dari buku yang dibaca.', 'Minta izin petugas perpustakaan, berbicara pelan, jangan berlari, dan jangan memanjat rak buku tinggi.', 42.00, 22.00, 'dipublikasikan', 3),
(3, 3, 'quest_lvl_3', 'Petunjuk Arah', 'Koridor', 'Ikuti petunjuk jalan dari depan pintu kelas menuju papan mading sekolah. Baca poster yang ada di sana dan temukan pesan ajakannya!', 'Membaca dan mengikuti petunjuk arah berurutan untuk menemukan pesan di papan mading.', 'Sedang', 12, 'Buku catatan detektif', 'Berdasarkan instruksi yang kamu ikuti, di manakah letak papan mading dan apa ciri kalimat slogan informasinya?', 'Tuliskan kalimat ajakan atau pesan poster yang kamu baca langsung di papan mading:', 140, 3, 'Memilih jawaban A dan menuliskan kalimat ajakan yang dilihat di papan mading.', 'Minta izin guru, berjalan pelan di sisi kiri koridor, dan jangan masuk ke gudang atau area terlarang.', 30.00, 55.00, 'dipublikasikan', 3),
(4, 4, 'quest_lvl_4', 'Rahasia Taman', 'Taman Sekolah', 'Amati satu tanaman di taman sekolah dari jalan setapak. Cocokkan bentuk daun, warna bunga, dan papan namanya dengan bacaan!', 'Membandingkan ciri tumbuhan pada teks bacaan dengan tanaman nyata di taman sekolah.', 'Sedang', 15, 'Buku catatan detektif', 'Saat mengamati tanaman di taman sekolah, apa bukti nyata yang membenarkan teks bahwa tanaman tersebut merupakan makhluk hidup yang bermanfaat?', 'Tuliskan nama tanaman yang kamu amati beserta bentuk daunnya (misalnya rata atau bergerigi):', 160, 4, 'Memilih jawaban B serta mencatat nama tanaman dan bentuk daunnya.', 'Berjalanlah di jalan setapak saja. Jangan memetik bunga/daun, jangan menginjak rumput berpagar, dan hindari tanaman berduri.', 58.00, 18.00, 'dipublikasikan', 3),
(5, 5, 'quest_lvl_5', 'Pesan Rahasia Kantin', 'Kantin', 'Cari poster Isi Piringku atau daftar makanan sehat di area depan kantin. Gabungkan info sayur, buah, dan lauk agar tubuh tetap kuat!', 'Menggabungkan beberapa informasi makanan sehat dari poster untuk membuat kesimpulan.', 'Sedang', 15, 'Buku catatan detektif', 'Berdasarkan pedoman gizi seimbang di kantin sekolah, porsi sayur dan buah yang ideal adalah ...', 'Sebutkan 3 jenis makanan sehat yang kamu lihat informasinya di area kantin:', 180, 5, 'Memilih jawaban C dan menuliskan 3 contoh makanan sehat di kantin.', 'Amati di area makan kantin saja dengan izin guru. Jangan masuk ke dapur atau menyentuh kompor, panci panas, dan pisau.', 78.00, 35.00, 'dipublikasikan', 3),
(6, 6, 'quest_lvl_6', 'Kasus Kotak P3K', 'Ruang UKS', 'Dengan izin guru atau petugas UKS, lihat daftar isi kotak P3K yang menempel di dinding. Kelompokkan alat untuk menutup dan membersihkan luka!', 'Membedakan dan mengelompokkan alat pertolongan pertama pada luka dari daftar isi P3K.', 'Sedang', 15, 'Buku catatan detektif', 'Manakah di bawah ini yang merupakan perlengkapan standar pembalut luka pada kotak P3K UKS?', 'Jelaskan dengan bahasamu sendiri mengapa kassa penutup luka harus bersih (steril) dan terbungkus rapat:', 200, 6, 'Memilih jawaban B dan menjelaskan alasan pentingnya memakai kassa yang bersih (steril).', 'Wajib ditemani guru atau petugas UKS! Jangan membuka lemari obat, meminum obat, atau menyentuh gunting dan alat medis tajam.', 72.00, 76.00, 'dipublikasikan', 3),
(7, 7, 'quest_lvl_7', 'Jejak di Lapangan', 'Lapangan', 'Amati garis-garis di lapangan sekolah dari tepi lapangan yang teduh. Temukan urutan lintasan olahraga dari garis awal sampai garis finis!', 'Mengurutkan bagian lapangan olahraga (awal, lintasan, dan akhir) agar kegiatan olahraga aman.', 'Menantang', 20, 'Buku catatan detektif, Topi jika terik', 'Mengapa garis batas lintasan di lapangan olahraga sekolah dibuat dengan warna kontras (putih/kuning)?', 'Tuliskan 3 penanda atau bagian lapangan olahraga yang kamu amati langsung:', 220, 7, 'Memilih jawaban A dan mencatat 3 penanda atau bagian di lapangan olahraga.', 'Tetap berdiri di pinggir lapangan yang teduh bila ada kelas lain berolahraga. Pakailah sepatu tertutup dan jangan berlari di tengah permainan.', 55.00, 56.00, 'dipublikasikan', 3),
(8, 8, 'quest_lvl_8', 'Eksperimen Rahasia', 'Laboratorium', 'Masuk ke ruang IPA atau pojok sains bersama guru. Baca poster tata tertib keselamatan dan urutan langkah percobaan siklus air mini!', 'Membaca urutan langkah percobaan sains dan memahami aturan keselamatan sebelum mencoba.', 'Menantang', 20, 'Buku catatan detektif, Didampingi Guru', 'Menurut teks prosedur keselamatan laboratorium IPA, apa yang wajib dilakukan sebelum memulai eksperimen?', 'Tuliskan 3 aturan keselamatan saat belajar di ruang IPA atau pojok sains:', 250, 8, 'Memilih jawaban D dan menuliskan 3 aturan keselamatan belajar sains.', 'WAJIB DIDAMPINGI GURU! Dilarang menyentuh alat kaca, menyalakan api/kompor, atau mencicipi cairan apa pun di ruang sains.', 86.00, 64.00, 'dipublikasikan', 3),
(9, 9, 'quest_lvl_9', 'Arsip yang Terlupakan', 'Arsip Sejarah', 'Amati papan visi-misi atau prasasti peresmian sekolah di lobi bersama izin guru. Temukan catatan tahun atau tulisan resmi sekolah!', 'Membedakan fakta dari catatan resmi sekolah dengan cerita yang belum pasti kebenarannya.', 'Tinggi', 20, 'Buku catatan detektif', 'Informasi angka tahun yang terukir pada batu prasasti peresmian gedung sekolah termasuk ke dalam sumber informasi ...', 'Tuliskan 1 kalimat visi sekolah atau tahun penting yang kamu baca pada papan resmi di lobi:', 280, 9, 'Memilih jawaban C dan mencatat kalimat visi atau angka tahun dari papan resmi sekolah.', 'Minta izin guru saat ke lobi. Dilarang menyentuh kaca lemari piala atau mencoret papan sekolah.', 38.00, 72.00, 'dipublikasikan', 3),
(10, 10, 'quest_lvl_10', 'Misteri Besar SIBACA', 'Seluruh Titik Sekolah', 'Misi terakhir! Lihat kembali catatanmu dari Level 1 sampai 9. Temukan rahasia mengapa membaca dan mengamati hal nyata membuat kita makin pintar!', 'Menyimpulkan hubungan antara membaca bacaan dengan mengamati hal nyata di sekitar kita.', 'Master', 25, 'Catatan Bukti Level 1-9, Lencana Detektif', 'Berdasarkan seluruh 10 misi penyelidikan di sekolah, apa kesimpulan utama tentang hubungan antara membaca teks informasi dan mengamati dunia nyata?', 'Tuliskan pesan atau pengalaman serumu: bagaimana menjadi detektif SIBACA membantumu lebih paham saat membaca?', 350, 10, 'Memilih jawaban A dan menuliskan pengalaman kesimpulan belajarmu.', 'Rayakan keberhasilanmu dengan tertib, ucapkan terima kasih kepada guru pendamping dan teman-temanmu!', 50.00, 44.00, 'dipublikasikan', 3);

INSERT IGNORE INTO `quest_clues` (`quest_id`, `urutan`, `label`, `teks_petunjuk`) VALUES
(1, 1, 'Petunjuk 1 · Ukuran & Warna', 'Benda ini kecil dan berwarna biru (atau dibungkus kertas biru).'),
(1, 2, 'Petunjuk 2 · Kegunaan', 'Digunakan untuk menghapus tulisan pensil di buku tulis.'),
(1, 3, 'Petunjuk 3 · Tempat Simpan', 'Biasanya disimpan rapi di dalam kotak pensil atau di atas meja belajar.'),
(2, 1, 'Petunjuk 1 · Letak Rak', 'Buku ada di rak buku pengetahuan alam / sains (nomor 500).'),
(2, 2, 'Petunjuk 2 · Gambar Sampul', 'Sampulnya berwarna biru atau hijau dengan gambar air, sungai, atau bumi.'),
(2, 3, 'Petunjuk 3 · Kata Judul', 'Judul bukunya memuat kata Air, Bumi, atau Lingkungan.'),
(3, 1, 'Petunjuk 1 · Langkah Awal', 'Berdiri di depan pintu kelas, lalu berjalan tertib di sisi kiri koridor.'),
(3, 2, 'Petunjuk 2 · Lokasi Mading', 'Cari papan mading utama yang menempel di dinding tengah koridor.'),
(3, 3, 'Petunjuk 3 · Isi Poster', 'Baca poster kebersihan atau gemar membaca, lalu catat kalimat ajakannya.'),
(4, 1, 'Petunjuk 1 · Ciri Daun', 'Daunnya berwarna hijau segar dengan garis tulang daun yang jelas.'),
(4, 2, 'Petunjuk 2 · Papan Nama', 'Di dekat pot atau tanahnya terdapat papan kecil bertuliskan nama tanaman.'),
(4, 3, 'Petunjuk 3 · Manfaat Tanaman', 'Tanaman hijau membuat udara sekolah terasa sejuk karena menghasilkan oksigen.'),
(5, 1, 'Petunjuk 1 · Letak Poster', 'Poster Isi Piringku atau daftar menu sehat terpasang di dinding ruang makan kantin.'),
(5, 2, 'Petunjuk 2 · Sayur & Buah', 'Sayur dan buah mengisi setengah (1/2) piring untuk memberi vitamin dan serat.'),
(5, 3, 'Petunjuk 3 · Nasi & Lauk', 'Setengah piring lainnya berisi makanan pokok (nasi/jagung) dan lauk berprotein.'),
(6, 1, 'Petunjuk 1 · Ciri Kotak', 'Kotak berwarna putih dengan tanda palang merah atau hijau di dinding UKS.'),
(6, 2, 'Petunjuk 2 · Penutup Luka', 'Di dalamnya ada kassa steril, plester luka, dan perban gulung.'),
(6, 3, 'Petunjuk 3 · Pembersih Luka', 'Tersedia juga cairan pembersih luka (antiseptik) dan kapas bersih.'),
(7, 1, 'Petunjuk 1 · Garis Awal', 'Ada garis awal atau area tepi tempat siswa berbaris untuk pemanasan.'),
(7, 2, 'Petunjuk 2 · Garis Jalur', 'Garis putih atau kuning di lantai lapangan memisahkan jalur gerak siswa.'),
(7, 3, 'Petunjuk 3 · Area Akhir', 'Garis finis atau area teduh menjadi tempat berhenti dan beristirahat.'),
(8, 1, 'Petunjuk 1 · Poster Aturan', 'Poster aturan di dinding mengingatkan: ikuti arahan guru dan jangan menyentuh alat atau cairan tanpa izin.'),
(8, 2, 'Petunjuk 2 · Langkah Percobaan', 'Urutan gambar siklus air: 1. Siapkan mangkuk, 2. Isi air hangat oleh guru, 3. Tutup plastik, 4. Taruh es batu di atasnya.'),
(8, 3, 'Petunjuk 3 · Hal yang Terjadi', 'Uap air naik lalu berubah menjadi titik-titik air di bawah plastik, seperti terjadinya awan dan hujan.'),
(9, 1, 'Petunjuk 1 · Papan Peresmian', 'Di lobi sekolah ada papan batu atau plakat yang mencatat tahun berdirinya gedung sekolah.'),
(9, 2, 'Petunjuk 2 · Papan Visi Sekolah', 'Ada papan tulisan Visi & Misi yang berisi harapan baik bagi siswa sekolah.'),
(9, 3, 'Petunjuk 3 · Lemari Prestasi', 'Di dekat lobi terdapat lemari piala dan piagam prestasi sekolah.'),
(10, 1, 'Petunjuk 1 · Kekuatan Membaca', 'Bacaan memberi kita petunjuk, aturan, dan pengetahuan baru sebelum bertindak.'),
(10, 2, 'Petunjuk 2 · Pengamatan Nyata', 'Melihat langsung di lingkungan sekitar membantu kita membuktikan isi bacaan itu benar.'),
(10, 3, 'Petunjuk 3 · Kebiasaan Baik', 'Menggabungkan membaca dan mengamati membuat kita menjadi pelajar yang teliti dan bijak.');

INSERT IGNORE INTO `quest_tasks` (`quest_id`, `urutan`, `deskripsi_tugas`) VALUES
(1, 1, 'Minta izin guru sebelum memeriksa area meja belajar di kelas.'),
(1, 2, 'Cari benda kecil berwarna biru yang terbuat dari karet lentur.'),
(1, 3, 'Pastikan benda itu bisa menghapus goresan pensil.'),
(1, 4, 'Amati saja dengan matamu, jangan mengambil barang teman tanpa izin.'),
(1, 5, 'Kembali ke layar SIBACA untuk mengisi Laporan Detektif.'),
(2, 1, 'Masuk ke perpustakaan dengan tenang dan sapa petugas perpustakaan dengan sopan.'),
(2, 2, 'Pergi ke rak buku pengetahuan alam atau sains dengan izin petugas.'),
(2, 3, 'Cari buku bersampul air atau bumi tanpa menarik buku dengan kasar.'),
(2, 4, 'Buka halaman depan, lalu catat judul dan 1 fakta penting yang kamu baca.'),
(2, 5, 'Kembalikan buku ke tempat semula dengan rapi, lalu kembali ke layar.'),
(3, 1, 'Minta izin guru sebelum keluar ke koridor sekolah.'),
(3, 2, 'Berjalan tenang di sisi kiri koridor agar tidak bertabrakan.'),
(3, 3, 'Temukan papan mading sekolah dan baca poster yang terpajang.'),
(3, 4, 'Catat 1 kalimat ajakan yang tertulis di mading tanpa melepas posternya.'),
(3, 5, 'Kembali ke kelas untuk mengisi Laporan Detektif.'),
(4, 1, 'Pergi ke taman sekolah bersama guru atau atas izin guru melalui jalan setapak.'),
(4, 2, 'Pilih 1 tanaman yang memiliki papan nama jelas.'),
(4, 3, 'Amati bentuk daun dan bunganya dari dekat tanpa memetik atau mencabutnya.'),
(4, 4, 'Periksa apakah daunnya terasa tebal, tipis, halus, atau bergerigi saat dilihat.'),
(4, 5, 'Catat nama tanaman dan kembali ke kelas.'),
(5, 1, 'Minta izin guru untuk menuju area depan kantin pada jam yang diizinkan.'),
(5, 2, 'Cari poster makanan bergizi seimbang atau papan menu sehat.'),
(5, 3, 'Baca bagian porsi sayur, buah, makanan pokok, dan lauk.'),
(5, 4, 'Pikirkan mengapa tubuh kita membutuhkan serat dari sayur dan buah setiap hari.'),
(5, 5, 'Catat 3 contoh makanan sehat, lalu kembali ke layar.'),
(6, 1, 'Ucapkan salam dan minta izin kepada guru atau petugas UKS.'),
(6, 2, 'Baca daftar isi kotak P3K yang tertempel atau mintalah petugas menunjukkannya.'),
(6, 3, 'Pilih nama alat yang dipakai untuk menutup luka luar.'),
(6, 4, 'Catat 3 nama perlengkapan P3K yang kamu lihat.'),
(6, 5, 'Ucapkan terima kasih dengan sopan, lalu kembali ke kelas.'),
(7, 1, 'Minta izin guru dan berdirilah di tepi lapangan yang aman dan teduh.'),
(7, 2, 'Amati garis putih atau kuning yang ada di lapangan sekolah.'),
(7, 3, 'Catat 3 penanda penting yang kamu lihat (misalnya garis awal, jalur, atau gawang/ring).'),
(7, 4, 'Pikirkan bagaimana garis itu membantu anak-anak bermain dengan tertib.'),
(7, 5, 'Kembali ke kelas untuk menuliskan Laporan Detektif.'),
(8, 1, 'Masuk ruang IPA atau pojok sains HANYA bersama guru pendamping.'),
(8, 2, 'Baca poster aturan keselamatan yang ada di dinding ruangan.'),
(8, 3, 'Amati gambar atau bagan langkah percobaan sains yang dipajang guru.'),
(8, 4, 'Catat 3 aturan keselamatan penting sebelum melakukan percobaan.'),
(8, 5, 'Jangan menyentuh botol cairan atau gelas kaca, lalu kembali ke kelas.'),
(9, 1, 'Minta izin guru, lalu berjalan tenang ke area lobi sekolah.'),
(9, 2, 'Temukan papan visi-misi atau plakat peresmian sekolah.'),
(9, 3, 'Catat 1 kalimat visi sekolah atau angka tahun penting yang tertulis resmi.'),
(9, 4, 'Bandingkan: mengapa tulisan di plakat resmi lebih terpercaya daripada tebakan teman?'),
(9, 5, 'Kembali ke kelas untuk menuliskan Laporan Detektif.'),
(10, 1, 'Buka kembali tab Jurnal Bukti atau catatanmu dari Level 1 sampai 9.'),
(10, 2, 'Pastikan 9 lencana detektif sebelumnya sudah terkumpul.'),
(10, 3, 'Ingat lagi bagaimana cara membaca SQ3R membantumu memahami setiap petunjuk misi.'),
(10, 4, 'Tulis kesimpulan paling penting dari seluruh petualangan membaca ini.'),
(10, 5, 'Kirim laporan terakhir untuk meraih Piala Emas Master Detektif!');

INSERT IGNORE INTO `quest_options` (`quest_id`, `kode_opsi`, `teks_opsi`, `is_correct`) VALUES
(1, 'A', 'Penggaris plastik panjang 30 cm', 0),
(1, 'B', 'Penghapus pensil karet berwarna biru', 1),
(1, 'C', 'Gunting kertas berujung tumpul', 0),
(1, 'D', 'Botol lem cair berwarna bening', 0),
(2, 'A', 'Buku fiksi cerita dongeng khayalan', 0),
(2, 'B', 'Buku komik lelucon fiktif', 0),
(2, 'C', 'Buku nonfiksi faktual yang memuat ilmu pengetahuan nyata', 1),
(2, 'D', 'Buku kumpulan dongeng putri duyung', 0),
(3, 'A', 'Di koridor utama dengan kalimat ajakan yang singkat, jelas, dan mengajak tertib', 1),
(3, 'B', 'Tersembunyi di dalam gudang gelap yang terkunci rapat', 0),
(3, 'C', 'Di atas genteng sekolah tanpa ada tulisan', 0),
(3, 'D', 'Di kolam ikan belakang sekolah', 0),
(4, 'A', 'Terbuat dari bahan plastik buatan pabrik', 0),
(4, 'B', 'Memiliki daun hijau segar berklorofil yang melakukan fotosintesis menghasilkan oksigen', 1),
(4, 'C', 'Bisa berjalan mengelilingi tiang bendera sendiri', 0),
(4, 'D', 'Tidak memerlukan air dan sinar matahari sama sekali', 0),
(5, 'A', 'Hanya 5% dari seluruh piring makan', 0),
(5, 'B', 'Tidak perlu ada sayur sama sekali', 0),
(5, 'C', 'Sekitar setengah (1/2) porsi piring makan bersama buah-buahan', 1),
(5, 'D', 'Seluruh piring harus diisi saus dan garam berlebih', 0),
(6, 'A', 'Selotip kertas dan lem kayu', 0),
(6, 'B', 'Kassa steril, plester luka, dan perban elastis', 1),
(6, 'C', 'Kuas lukis dan cat air', 0),
(6, 'D', 'Penggaris besi dan pensil warna', 0),
(7, 'A', 'Agar terlihat jelas oleh pelari sehingga tertib pada jalurnya dan tidak bertabrakan', 1),
(7, 'B', 'Hanya untuk dekorasi agar lapangan terlihat seperti pesta', 0),
(7, 'C', 'Supaya burung tidak hinggap di rumput lapangan', 0),
(7, 'D', 'Tidak memiliki fungsi apa pun bagi keselamatan', 0),
(8, 'A', 'Langsung mencampur semua bahan tanpa membaca instruksi', 0),
(8, 'B', 'Makan dan minum sambil berlari di dalam ruangan', 0),
(8, 'C', 'Menyalakan api pembakar tanpa izin guru', 0),
(8, 'D', 'Mendengarkan instruksi guru, memakai pelindung, dan memeriksa alat yang akan digunakan', 1),
(9, 'A', 'Kabar burung yang belum tentu kebenarannya', 0),
(9, 'B', 'Cerita khayalan karangan dongeng fiksi', 0),
(9, 'C', 'Dokumen fakta primer autentik yang membuktikan sejarah resmi berdirinya sekolah', 1),
(9, 'D', 'Opini pribadi seseorang yang bisa berubah-ubah', 0),
(10, 'A', 'Membaca teks informasi memberi kita panduan ilmu, sedangkan pengamatan nyata membuktikan kebenaran fakta tersebut di kehidupan sehari-hari', 1),
(10, 'B', 'Membaca hanya membuang-buang waktu dan tidak ada gunanya bagi dunia nyata', 0),
(10, 'C', 'Dunia nyata tidak ada hubungannya dengan ilmu pengetahuan apa pun', 0),
(10, 'D', 'Kita hanya boleh percaya pada cerita khayalan tanpa perlu membuktikan fakta', 0);

INSERT IGNORE INTO `quest_hints` (`quest_id`, `urutan`, `teks_hint`) VALUES
(1, 1, 'Petunjuk Tambahan: Ingat kegunaannya! Benda ini dipakai untuk membersihkan tulisan pensil, bukan untuk mengukur atau menggunting.'),
(1, 2, 'Petunjuk Tambahan: Bahannya dari karet lentur dan ukurannya kecil, pas digenggam tangan.'),
(2, 1, 'Petunjuk Tambahan: Buku pengetahuan (nonfiksi) berisi fakta nyata dan ilmu pengetahuan, bukan cerita khayalan.'),
(2, 2, 'Petunjuk Tambahan: Rak sains menyimpan buku tentang alam yang dilengkapi daftar isi dan fakta.'),
(3, 1, 'Petunjuk Tambahan: Papan mading selalu dipasang di dinding koridor yang terang agar mudah dibaca semua siswa.'),
(3, 2, 'Petunjuk Tambahan: Kalimat slogan berisi ajakan singkat supaya siswa melakukan kebiasaan baik.'),
(4, 1, 'Petunjuk Tambahan: Tanaman hijau punya zat hijau daun (klorofil) untuk membuat makanan dengan bantuan cahaya matahari.'),
(4, 2, 'Petunjuk Tambahan: Detektif yang baik cukup mengamati dengan mata dan catatan tanpa merusak tanaman.'),
(5, 1, 'Petunjuk Tambahan: Aturan Isi Piringku menganjurkan porsi sayur dan buah sama banyaknya dengan nasi dan lauk.'),
(5, 2, 'Petunjuk Tambahan: Vitamin dan serat dari sayur serta buah membantu tubuh tetap bugar dan tidak mudah sakit.'),
(6, 1, 'Petunjuk Tambahan: Alat pembalut luka dibuat khusus dan bersih supaya kuman tidak masuk ke kulit yang luka.'),
(6, 2, 'Petunjuk Tambahan: Plester dan kassa bersih membantu melindungi luka agar cepat sembuh.'),
(7, 1, 'Petunjuk Tambahan: Garis lapangan dibuat terang supaya siswa mudah melihat batas jalurnya saat berlari.'),
(7, 2, 'Petunjuk Tambahan: Warna garis yang mencolok membantu menjaga keselamatan agar teman tidak saling bertabrakan.'),
(8, 1, 'Petunjuk Tambahan: Sebelum memulai percobaan apa pun, keselamatan diri dan arahan guru adalah yang paling utama.'),
(8, 2, 'Petunjuk Tambahan: Mengikuti langkah dari nomor 1 secara urut membuat percobaan berhasil dan aman.'),
(9, 1, 'Petunjuk Tambahan: Papan peresmian dibuat dan ditandatangani secara resmi saat gedung dibuka, jadi isinya adalah bukti fakta nyata.'),
(9, 2, 'Petunjuk Tambahan: Bukti resmi tertulis jauh lebih bisa dipercaya daripada kabar yang hanya katanya-katanya.'),
(10, 1, 'Petunjuk Tambahan: Bacaan memberi tahu ilmunya, dan pengamatan langsung membuktikan kebenarannya di sekitar kita.'),
(10, 2, 'Petunjuk Tambahan: Membaca dengan teliti dan membuktikannya membuat kita jadi anak yang hebat dan kritis.');

INSERT IGNORE INTO `student_quest_progress` (`user_id`, `quest_id`, `status`, `revealed_clues_count`, `attempts_count`, `xp_awarded`) VALUES
(1, 1, 'available', 1, 0, 0),
(1, 2, 'locked', 1, 0, 0),
(1, 3, 'locked', 1, 0, 0),
(1, 4, 'locked', 1, 0, 0),
(1, 5, 'locked', 1, 0, 0),
(1, 6, 'locked', 1, 0, 0),
(1, 7, 'locked', 1, 0, 0),
(1, 8, 'locked', 1, 0, 0),
(1, 9, 'locked', 1, 0, 0),
(1, 10, 'locked', 1, 0, 0),
(2, 1, 'available', 1, 0, 0),
(2, 2, 'locked', 1, 0, 0),
(2, 3, 'locked', 1, 0, 0),
(2, 4, 'locked', 1, 0, 0),
(2, 5, 'locked', 1, 0, 0),
(2, 6, 'locked', 1, 0, 0),
(2, 7, 'locked', 1, 0, 0),
(2, 8, 'locked', 1, 0, 0),
(2, 9, 'locked', 1, 0, 0),
(2, 10, 'locked', 1, 0, 0);

SET FOREIGN_KEY_CHECKS = 1;
