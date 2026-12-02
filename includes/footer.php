<?php
declare(strict_types=1);

/**
 * Komponen Footer & Injeksi Konteks Auth JS Bersama SIBACA
 */

$footerUser = current_user();
$authUserPayload = $footerUser !== null ? [
    'id'              => (int) $footerUser['id'],
    'username'        => (string) $footerUser['username'],
    'nama_lengkap'    => (string) $footerUser['nama_lengkap'],
    'role'            => (string) $footerUser['role'],
    'preferensi_font' => (string) ($footerUser['preferensi_font'] ?? 'normal'),
    'xp_total'        => (int) ($footerUser['xp_total'] ?? 0),
] : null;
$authUserJson = json_encode($authUserPayload, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE);
?>
  <!-- Shared Footer -->
  <footer class="footer-sibaca" role="contentinfo">
    <div class="container">
      <div class="row g-4 mb-4">
        <div class="col-lg-4 col-md-6">
          <div class="d-flex align-items-center gap-2 mb-2">
            <img src="<?= e(asset_url('assets/images/logo-sibaca.svg')) ?>" alt="Logo SIBACA" width="130" height="38">
          </div>
          <p class="small text-muted mb-3">
            <strong>SIBACA (Sistem Informasi Baca dan Pemahaman)</strong> adalah media pembelajaran digital ramah anak untuk melatih pemahaman membaca teks informasi berbasis metode SQ3R.
          </p>
          <div class="d-flex gap-2">
            <span class="badge bg-primary-subtle text-primary border rounded-pill px-3 py-1 small">Kurikulum Merdeka</span>
            <span class="badge bg-success-subtle text-success border rounded-pill px-3 py-1 small">Fase C SD / SMP</span>
          </div>
        </div>

        <div class="col-lg-2 col-md-6">
          <h2 class="h6 footer-heading">Jelajahi</h2>
          <ul class="footer-links">
            <li><a href="<?= e(base_url('index.php')) ?>">Beranda</a></li>
            <li><a href="<?= e(base_url('materi.php')) ?>">Materi Belajar</a></li>
            <li><a href="<?= e(base_url('sq3r.php')) ?>">Metode SQ3R</a></li>
            <li><a href="<?= e(base_url('e-lkpd.php')) ?>">E-LKPD</a></li>
          </ul>
        </div>

        <div class="col-lg-2 col-md-6">
          <h2 class="h6 footer-heading">Aktivitas</h2>
          <ul class="footer-links">
            <li><a href="<?= e(base_url('aktivitas-sq3r.php')) ?>">Misi SQ3R</a></li>
            <li><a href="<?= e(base_url('latihan.php')) ?>">Latihan Soal</a></li>
            <li><a href="<?= e(base_url('game.php')) ?>">Game Literasi</a></li>
            <li><a href="<?= e(base_url('evaluasi.php')) ?>">Evaluasi Akhir</a></li>
          </ul>
        </div>

        <div class="col-lg-4 col-md-6">
          <h2 class="h6 footer-heading">Akun & Masukan</h2>
          <ul class="footer-links mb-3">
            <li><a href="<?= e(base_url('refleksi.php')) ?>"><i class="bi bi-chat-heart me-1"></i> Lembar Refleksi Pembelajaran</a></li>
            <li><a href="<?= e(base_url('hasil-evaluasi.php')) ?>"><i class="bi bi-trophy me-1"></i> Hasil & Analisis Nilai</a></li>
            <li>
              <?php if ($footerUser !== null): ?>
                <a href="<?= e(role_home_url((string) $footerUser['role'])) ?>"><i class="bi bi-grid-1x2-fill me-1"></i> Dashboard <?= e(ucfirst((string) $footerUser['role'])) ?></a>
              <?php else: ?>
                <a href="<?= e(base_url('login.php')) ?>"><i class="bi bi-person-circle me-1"></i> Masuk Siswa / Guru</a>
              <?php endif; ?>
            </li>
          </ul>
          <p class="small text-muted mb-0">
            <i class="bi bi-stars text-warning me-1"></i> Belajar membaca jadi seru dengan metode SQ3R dan petualangan detektif sekolah!
          </p>
        </div>
      </div>

      <div class="pt-3 border-top d-flex justify-content-between align-items-center flex-wrap gap-2 small text-muted">
        <div>&copy; 2026 SIBACA. Sistem Informasi Baca dan Pemahaman. Hak Cipta Dilindungi.</div>
        <div>Dibuat dengan ramah anak, mudah diakses, dan interaktif.</div>
      </div>
    </div>
  </footer>

  <script>
    window.SIBACA_AUTH_USER = <?= $authUserJson ?>;
    window.SIBACA_CSRF_TOKEN = <?= json_encode(csrf_token(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
  </script>
