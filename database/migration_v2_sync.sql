-- ============================================================================
-- SIBACA - Migrasi SQL Aman (Tahap 2: Sinkronisasi Aset & Konsistensi)
-- Menjaga seluruh data yang sudah ada di database db_sibaca tetap utuh.
-- ============================================================================

USE `db_sibaca`;

-- Perbaiki path ilustrasi SQ3R agar sesuai dengan file gambar nyata di assets/images/
UPDATE `sq3r_activities`
SET `gambar_ilustrasi` = 'assets/images/water-conservation.jpg'
WHERE `kode_aktivitas` = 'sq3r_01'
  AND (`gambar_ilustrasi` = 'assets/images/sq3r-water.jpg' OR `gambar_ilustrasi` IS NULL OR `gambar_ilustrasi` = '');
