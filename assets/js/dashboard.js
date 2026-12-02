/**
 * SIBACA - Student Main Dashboard
 * Vanilla JavaScript Engine with Full In-Dashboard CRUD Modules
 * 
 * Modul Terintegrasi:
 * 1. Overview Dashboard (Hero, Stats, Lanjutkan Belajar, Misi Detektif)
 * 2. Materi Belajar (CRUD)
 * 3. Metode SQ3R (CRUD)
 * 4. E-LKPD (CRUD)
 * 5. Latihan Soal (CRUD)
 * 6. Evaluasi Membaca (CRUD)
 * 7. Refleksi Diri (CRUD)
 * 8. Game Petualangan (CRUD)
 * 9. Prestasi & Lencana (CRUD)
 * 10. Pengaturan Belajar & Data Akun
 */

(function () {
  'use strict';

  function esc(val) {
    if (window.SIBACA?.escapeHtml) return window.SIBACA.escapeHtml(val);
    if (val === null || val === undefined) return '';
    return String(val)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  }

  // ==========================================
  // SEED DATA DEFAULT UNTUK CRUD
  // ==========================================
  const INITIAL_MATERI = [
    {
      id: 1,
      judul: "Apa Itu Teks Informasi?",
      kategori: "Definisi & Konsep",
      deskripsi: "Mengenal teks yang berisi fakta nyata dan membedakannya dengan cerita khayalan.",
      isi_materi: "Teks informasi adalah teks yang ditulis berdasarkan fakta nyata, data yang benar, dan kejadian sebenarnya. Tujuannya adalah menambah wawasan dan pengetahuan baru bagi pembaca.",
      estimasi_baca: "8 Menit",
      badge_color: "blue"
    },
    {
      id: 2,
      judul: "Struktur Teks Informasi: Mengapa Kita Harus Menghemat Air?",
      kategori: "Struktur Teks",
      deskripsi: "Mengenal bagian pembuka, penjelasan sebab-akibat, dan kesimpulan teks hemat air.",
      isi_materi: "Struktur teks informasi terdiri atas: 1) Pembuka (Pernyataan Umum tentang pentingnya air), 2) Bagian Isi (Penjelasan sebab kelangkaan air dan akibat pemborosan), dan 3) Penutup (Kesimpulan dan ajakan hemat air di rumah serta sekolah).",
      estimasi_baca: "10 Menit",
      badge_color: "green"
    },
    {
      id: 3,
      judul: "Ciri-Ciri Bahasa Teks Informasi",
      kategori: "Kaidah Bahasa",
      deskripsi: "Mengenali kata arti sebenarnya (denotatif), kata hubung sebab-akibat, istilah ilmu, dan kalimat berita.",
      isi_materi: "Ciri bahasa teks informasi mencakup: kata dengan arti sebenarnya, kata hubung sebab-akibat (karena, sehingga, oleh karena itu), istilah pengetahuan (konservasi, penguapan, hujan), dan kalimat pemberitahuan yang jelas.",
      estimasi_baca: "12 Menit",
      badge_color: "purple"
    },
    {
      id: 4,
      judul: "Contoh & Analisis Teks Pelestarian Alam",
      kategori: "Analisis Kasus",
      deskripsi: "Membaca teks nyata tentang menanam pohon di sekolah dan menemukan ide pokoknya.",
      isi_materi: "Kegiatan menanam pohon peneduh di taman sekolah membantu udara menjadi lebih sejuk serta membantu tanah menyerap air hujan dengan lebih baik.",
      estimasi_baca: "15 Menit",
      badge_color: "orange"
    }
  ];

  const INITIAL_SQ3R = [
    {
      id: 1,
      judul_teks: "Mengapa Kita Harus Menghemat Air?",
      survey_note: "Melihat judul, infografis tetesan air, dan 3 subjudul struktur konservasi air.",
      question_note: "Apa yang menyebabkan krisis air tawar di perkotaan dan bagaimana solusinya?",
      read_note: "Membaca perlahan sambil menandai kata kunci: siklus hidrologi, pemborosan, dan efisiensi air.",
      recite_note: "Menjelaskan dengan kata-kata sendiri: Air tawar di bumi terbatas, kita wajib mematikan keran setelah digunakan.",
      review_note: "Memeriksa kembali catatan: Gagasan utama ada di paragraf 1 dan kesimpulan ada di paragraf 4.",
      status: "Selesai",
      tanggal: "15 Okt 2026"
    },
    {
      id: 2,
      judul_teks: "Pola Makan Bergizi 'Isi Piringku' di Sekolah",
      survey_note: "Mengamati diagram piring sehat dan persentase sayur 50% serta lauk protein 25%.",
      question_note: "Mengapa tubuh siswa membutuhkan serat dan vitamin dari sayuran setiap hari?",
      read_note: "Menemukan informasi tersurat tentang daya tahan tubuh dan konsentrasi belajar.",
      recite_note: "Menceritakan kembali pentingnya sarapan sehat tanpa makanan berpengawet tinggi.",
      review_note: "Semua pertanyaan terjawab sesuai panduan gizi Kementerian Kesehatan.",
      status: "Selesai",
      tanggal: "12 Okt 2026"
    }
  ];

  const INITIAL_ELKPD = [
    {
      id: 1,
      judul_lkpd: "LKPD 01: Analisis Struktur Teks Eksplanasi Air",
      topik: "Teks Eksplanasi Sains",
      tujuan: "Siswa mampu menguraikan bagian pernyataan umum, deretan penjelas, dan simpulan teks.",
      instruksi: "Bacalah teks konservasi air, lalu isikan bagan struktur paragraf ke dalam formulir lembar kerja digital.",
      skor_maks: 100,
      status_pengerjaan: "Dinilai (95/100)",
      tanggal: "16 Okt 2026"
    },
    {
      id: 2,
      judul_lkpd: "LKPD 02: Membedakan Fakta dan Opini di Sekolah",
      topik: "Membaca Teliti",
      tujuan: "Siswa dapat membedakan kalimat fakta nyata dan kalimat pendapat pribadi.",
      instruksi: "Tentukan 5 kalimat pada poster kantin dan mading sekolah apakah termasuk fakta nyata atau pendapat.",
      skor_maks: 100,
      status_pengerjaan: "Terkumpul (Menunggu Review)",
      tanggal: "14 Okt 2026"
    },
    {
      id: 3,
      judul_lkpd: "LKPD 03: Prosedur Keselamatan Laboratorium IPA",
      topik: "Teks Prosedur",
      tujuan: "Menganalisis tata tertib keselamatan kerja ilmiah sebelum memulai eksperimen sains.",
      instruksi: "Tuliskan 4 langkah berurutan saat menggunakan peralatan kaca di ruang lab sekolah.",
      skor_maks: 100,
      status_pengerjaan: "Belum Dikerjakan",
      tanggal: "Draft"
    }
  ];

  const INITIAL_LATIHAN = [
    {
      id: 1,
      pertanyaan: "Bagian teks informasi yang berisi gambaran awal tentang apa yang akan dibahas disebut ...",
      kategori: "Struktur Teks",
      opsi_a: "Deretan penjelas",
      opsi_b: "Pernyataan umum (pembuka)",
      opsi_c: "Interpretasi kesimpulan",
      opsi_d: "Daftar pustaka",
      kunci_jawaban: "B",
      pembahasan: "Pernyataan umum berfungsi memperkenalkan topik permasalahan secara garis besar kepada pembaca."
    },
    {
      id: 2,
      pertanyaan: "Manakah di bawah ini yang merupakan ciri khas bahasa teks informasi fakta?",
      kategori: "Kaidah Bahasa",
      opsi_a: "Menggunakan kata kiasan dan bahasa puitis khayalan",
      opsi_b: "Memakai bahasa lugas (denotatif) dan istilah ilmiah terukur",
      opsi_c: "Mengandung dialog dongeng tokoh hewan",
      opsi_d: "Menceritakan ramalan masa depan tanpa data",
      kunci_jawaban: "B",
      pembahasan: "Teks informasi menggunakan makna denotasi atau makna sebenarnya yang jelas dan tidak bermakna ganda."
    },
    {
      id: 3,
      pertanyaan: "Dalam metode SQ3R, langkah merumuskan pertanyaan dengan kata kunci 5W+1H dilakukan pada tahap ...",
      kategori: "Metode SQ3R",
      opsi_a: "Survey (Meninjau)",
      opsi_b: "Question (Bertanya)",
      opsi_c: "Read (Membaca)",
      opsi_d: "Recite (Menceritakan)",
      kunci_jawaban: "B",
      pembahasan: "Tahap Question (Q) adalah langkah menyusun pertanyaan pemandu untuk menemukan informasi inti saat membaca."
    }
  ];

  const INITIAL_EVALUASI = [
    {
      id: 1,
      judul_evaluasi: "Evaluasi Akhir Modul 1: Pemahaman Teks Informasi",
      tipe: "Pilihan Ganda & Analisis Kasus",
      jumlah_soal: 10,
      durasi_menit: 30,
      skor_tertinggi: 88,
      status_kelulusan: "Lulus Kompeten",
      tanggal: "16 Okt 2026"
    },
    {
      id: 2,
      judul_evaluasi: "Kuis Tengah Bab: Metode SQ3R Terpadu",
      tipe: "Pilihan Ganda Cepat",
      jumlah_soal: 5,
      durasi_menit: 15,
      skor_tertinggi: 90,
      status_kelulusan: "Lulus Memuaskan",
      tanggal: "10 Okt 2026"
    }
  ];

  const INITIAL_REFLEKSI = [
    {
      id: 1,
      topik_refleksi: "Pembelajaran Struktur Teks & Investigasi Kelas",
      emotikon_perasaan: "😄 Senang & Bersemangat",
      tingkat_pemahaman: "Paham dengan Baik (Bintang 4)",
      hal_dipahami: "Saya jadi paham bahwa teks informasi memiliki bagian pembuka, isi sebab-akibat, dan kesimpulan. Saya juga bisa menemukan bukti nyata penghapus di kotak pensil.",
      kendala_dihadapi: "Awalnya sempat bingung membedakan antara deretan penjelas dengan simpulan pada teks panjang.",
      rencana_perbaikan: "Saya akan lebih sering menggunakan metode SQ3R untuk menandai kata kunci transisi di setiap paragraf.",
      tanggal: "16 Okt 2026"
    },
    {
      id: 2,
      topik_refleksi: "Aktivitas Membaca di Perpustakaan",
      emotikon_perasaan: "🤔 Penasaran & Tertantang",
      tingkat_pemahaman: "Cukup Paham (Bintang 3)",
      hal_dipahami: "Belajar cara mencari buku nonfiksi berdasarkan nomor indeks rak sains 500.",
      kendala_dihadapi: "Banyak pilihan buku tebal yang menarik sehingga waktu membaca terasa cepat habis.",
      rencana_perbaikan: "Membuat daftar pertanyaan sebelum masuk ke perpustakaan agar lebih fokus mencari fakta yang dibutuhkan.",
      tanggal: "13 Okt 2026"
    }
  ];

  const INITIAL_GAME = [
    { id: 1, levelNumber: 1, title: "Benda yang Hilang", location: "Ruang Kelas", difficulty: "Mudah", rewardXP: 100, status: "available" },
    { id: 2, levelNumber: 2, title: "Buku Misterius", location: "Perpustakaan", difficulty: "Mudah", rewardXP: 120, status: "locked" },
    { id: 3, levelNumber: 3, title: "Petunjuk Arah", location: "Koridor Mading", difficulty: "Sedang", rewardXP: 140, status: "locked" },
    { id: 4, levelNumber: 4, title: "Rahasia Taman", location: "Taman Sekolah", difficulty: "Sedang", rewardXP: 160, status: "locked" },
    { id: 5, levelNumber: 5, title: "Pesan Rahasia Kantin", location: "Kantin Sekolah", difficulty: "Sedang", rewardXP: 180, status: "locked" },
    { id: 6, levelNumber: 6, title: "Kasus Kotak P3K", location: "Ruang UKS", difficulty: "Menantang", rewardXP: 200, status: "locked" },
    { id: 7, levelNumber: 7, title: "Jejak di Lapangan", location: "Lapangan Sekolah", difficulty: "Menantang", rewardXP: 220, status: "locked" },
    { id: 8, levelNumber: 8, title: "Eksperimen Rahasia", location: "Laboratorium IPA", difficulty: "Tinggi", rewardXP: 250, status: "locked" },
    { id: 9, levelNumber: 9, title: "Arsip yang Terlupakan", location: "Ruang Arsip Sejarah", difficulty: "Tinggi", rewardXP: 280, status: "locked" },
    { id: 10, levelNumber: 10, title: "Misteri Besar SIBACA", location: "Puncak Literasi Sekolah", difficulty: "Master", rewardXP: 350, status: "locked" }
  ];

  const INITIAL_PRESTASI = [
    {
      id: 1,
      nama_lencana: "Detektif Pemula: Mata Elang",
      kategori: "Investigasi Kelas",
      xp_reward: 100,
      icon: "bi-eye-fill",
      color: "#2563eb",
      status: "Terbuka",
      tanggal_raih: "16 Okt 2026"
    },
    {
      id: 2,
      nama_lencana: "Pembaca Teliti: Pemburu Kata",
      kategori: "Eksplorasi Pustaka",
      xp_reward: 120,
      icon: "bi-book-half",
      color: "#10b981",
      status: "Terbuka",
      tanggal_raih: "14 Okt 2026"
    },
    {
      id: 3,
      nama_lencana: "Penjelajah Sekolah: Navigasi Ulung",
      kategori: "Rambu & Mading",
      xp_reward: 140,
      icon: "bi-compass-fill",
      color: "#8b5cf6",
      status: "Terbuka",
      tanggal_raih: "12 Okt 2026"
    },
    {
      id: 4,
      nama_lencana: "Sahabat Alam: Pengamat Teliti",
      kategori: "Pengamatan Tanaman",
      xp_reward: 160,
      icon: "bi-flower1",
      color: "#16a34a",
      status: "Terkunci",
      tanggal_raih: "-"
    }
  ];

  // Kumpulan Tips Harian Detektif Membaca
  const DAILY_TIPS = [
    {
      id: 1,
      tag: "Tips SQ3R: Survey",
      text: "Sebelum membaca seluruh teks, lihat judul, gambar, dan subjudulnya terlebih dahulu. Ini membantu otakmu memprediksi isi informasi!",
      icon: "bi-eye"
    },
    {
      id: 2,
      tag: "Tips Detektif: Kata Kunci",
      text: "Tandai kata kunci 5W+1H (Apa, Siapa, Kapan, Di mana, Mengapa, Bagaimana) pada teks bacaan sebelum menjawab pertanyaan pemahaman.",
      icon: "bi-search"
    },
    {
      id: 3,
      tag: "Tips Pemahaman: Fakta vs Opini",
      text: "Fakta adalah kenyataan yang dapat dibuktikan secara nyata di lingkungan sekolah, sedangkan opini adalah pendapat pribadi seseorang.",
      icon: "bi-patch-check"
    },
    {
      id: 4,
      tag: "Tips Investigasi Lapangan",
      text: "Amati objek nyata dengan tenang dan teliti di area yang diizinkan guru. Jangan terburu-buru mengambil kesimpulan sebelum bukti teks cocok!",
      icon: "bi-compass"
    },
    {
      id: 5,
      tag: "Tips Membaca Cermat",
      text: "Jika menemukan kalimat yang membingungkan, baca kembali kalimat sebelum dan sesudahnya untuk memahami konteks informasi secara utuh.",
      icon: "bi-book"
    }
  ];

  let currentTipIndex = 0;
  let activeDashboardView = 'overview';
  let activeTestLatihanItem = null;

  // Item deletion / reset tracker
  let pendingDeleteAction = null;

  let serverDashboardInFlight = null;

  document.addEventListener('DOMContentLoaded', () => {
    if (!window.SIBACA_SERVER_DASHBOARD) {
      initLocalStores();
    }
    initViewRouter();
    initTipRotator();
    initQuickSearch();
    initSettingsModal();
    initNotificationSystem();
    initAllCrudModules();
    initCrudDelegatedActions();
    initTestLatihanModal();
  });

  // ==========================================
  // LOCALSTORAGE MANAGEMENT UNTUK CRUD
  // ==========================================
  function initLocalStores() {
    ensureStore('sibaca_crud_materi', INITIAL_MATERI);
    ensureStore('sibaca_crud_sq3r', INITIAL_SQ3R);
    ensureStore('sibaca_crud_elkpd', INITIAL_ELKPD);
    ensureStore('sibaca_crud_latihan', INITIAL_LATIHAN);
    ensureStore('sibaca_crud_evaluasi', INITIAL_EVALUASI);
    ensureStore('sibaca_crud_refleksi', INITIAL_REFLEKSI);
    ensureStore('sibaca_crud_game', INITIAL_GAME);
    ensureStore('sibaca_crud_prestasi', INITIAL_PRESTASI);
  }

  function ensureStore(key, defaultData) {
    try {
      if (!localStorage.getItem(key)) {
        localStorage.setItem(key, JSON.stringify(defaultData));
      }
    } catch (e) {
      console.warn(`Gagal menginisialisasi penyimpanan ${key}:`, e);
    }
  }

  function getStore(key, fallback) {
    try {
      const data = localStorage.getItem(key);
      return data ? JSON.parse(data) : fallback;
    } catch (e) {
      return fallback;
    }
  }

  function setStore(key, data) {
    try {
      localStorage.setItem(key, JSON.stringify(data));
    } catch (e) {
      console.warn(`Gagal menyimpan ke ${key}:`, e);
    }
  }

  // ==========================================
  // VIEW ROUTER: SWITCHING IN-DASHBOARD TABS
  // ==========================================
  function initViewRouter() {
    // Check initial hash in URL (e.g. #materi, #sq3r)
    const initialHash = window.location.hash.replace('#', '');
    if (initialHash && document.getElementById(`viewSection_${initialHash}`)) {
      switchDashboardView(initialHash);
    } else {
      switchDashboardView('overview');
    }

    // Attach click listeners to all data-dash-view elements (sidebar, cards, etc.)
    document.querySelectorAll('[data-dash-view]').forEach(el => {
      el.addEventListener('click', (e) => {
        e.preventDefault();
        const targetView = el.getAttribute('data-dash-view');
        if (targetView) {
          switchDashboardView(targetView);
        }
      });
    });
  }

  window.switchDashboardView = function (viewName) {
    const validViews = ['overview', 'materi', 'sq3r', 'elkpd', 'latihan', 'evaluasi', 'refleksi', 'game', 'prestasi', 'pengaturan'];
    if (!validViews.includes(viewName)) viewName = 'overview';

    const targetSection = document.getElementById(`viewSection_${viewName}`);
    if (!targetSection && viewName !== 'overview') {
      if (window.SIBACA_SERVER_DASHBOARD) {
        const phpRoutes = {
          materi: 'materi.php',
          sq3r: 'sq3r.php',
          elkpd: 'e-lkpd.php',
          latihan: 'latihan.php',
          evaluasi: 'evaluasi.php',
          refleksi: 'refleksi.php',
          game: 'game.php'
        };
        if (viewName === 'prestasi' && typeof window.openDashboardModal === 'function') {
          window.openDashboardModal('modalPrestasiSaya');
          return;
        }
        if (phpRoutes[viewName]) {
          window.location.href = phpRoutes[viewName];
          return;
        }
        return;
      }
      window.location.href = `dashboard.html#${viewName}`;
      return;
    }

    activeDashboardView = viewName;
    if (viewName !== 'overview' || window.location.hash) {
      window.location.hash = viewName === 'overview' ? '' : viewName;
    }

    // Sembunyikan semua view section
    document.querySelectorAll('.dashboard-view-section').forEach(sec => {
      sec.classList.remove('active');
    });

    // Aktifkan view yang dituju
    if (targetSection) {
      targetSection.classList.add('active');
    }

    // Update active state di sidebar (desktop & mobile)
    document.querySelectorAll('.sidebar-nav-link').forEach(link => {
      if (link.getAttribute('data-dash-view') === viewName) {
        link.classList.add('active');
      } else {
        link.classList.remove('active');
      }
    });

    // Update Topbar Breadcrumb
    const breadcrumbCrumb = document.getElementById('topbarActiveBreadcrumb');
    if (breadcrumbCrumb) {
      const viewLabels = {
        overview: 'Ringkasan Dashboard',
        materi: 'Kelola Materi Belajar',
        sq3r: 'Metode SQ3R Terpadu',
        elkpd: 'Lembar Kerja E-LKPD',
        latihan: 'Bank Soal & Kuis Latihan',
        evaluasi: 'Paket Evaluasi Membaca',
        refleksi: 'Jurnal Refleksi Siswa',
        game: 'Petualangan Detektif Sekolah',
        prestasi: 'Koleksi Prestasi & Lencana',
        pengaturan: 'Pengaturan & Manajemen Data'
      };
      breadcrumbCrumb.textContent = viewLabels[viewName] || 'Dashboard Siswa';
    }

    // Tutup mobile offcanvas jika sedang terbuka
    const offcanvasEl = document.getElementById('sidebarMobileOffcanvas');
    if (offcanvasEl && typeof bootstrap !== 'undefined' && bootstrap.Offcanvas) {
      const bsOffcanvas = bootstrap.Offcanvas.getInstance(offcanvasEl);
      if (bsOffcanvas) bsOffcanvas.hide();
    }

    // Render ulang modul yang aktif
    refreshCurrentViewData(viewName);

    window.scrollTo({ top: 0, behavior: 'smooth' });
  };

  function refreshCurrentViewData(viewName) {
    switch (viewName) {
      case 'overview': initDashboardData(); break;
      case 'materi': renderMateriList(); break;
      case 'sq3r': renderSq3rList(); break;
      case 'elkpd': renderElkpdList(); break;
      case 'latihan': renderLatihanList(); break;
      case 'evaluasi': renderEvaluasiList(); break;
      case 'refleksi': renderRefleksiList(); break;
      case 'game': renderGameList(); break;
      case 'prestasi': renderPrestasiList(); break;
    }
  }

  // ==========================================
  // SINKRONISASI DATA DOKUMEN & DATABASE MYSQL
  // ==========================================
  function safeHexColor(val, fallback = '#2563eb') {
    return /^#[0-9a-fA-F]{3,8}$/.test(String(val || '').trim()) ? String(val).trim() : fallback;
  }

  function safeBiIcon(val, fallback = 'bi-award-fill') {
    return /^bi-[a-z0-9-]+$/i.test(String(val || '').trim()) ? String(val).trim() : fallback;
  }

  function safeBgClasses(val, fallback = 'bg-info-subtle text-info-emphasis') {
    return /^[a-z0-9\s-]+$/i.test(String(val || '').trim()) ? String(val).trim() : fallback;
  }

  function safeRelativeSibacaUrl(val, fallback = 'materi.php') {
    const raw = String(val || '').trim();
    if (/^(detail-materi|materi|sq3r|aktivitas-sq3r|e-lkpd|detail-lkpd|latihan|evaluasi|hasil-evaluasi|refleksi|game)\.(php|html)(\?[a-z0-9_=&-]+)?$/i.test(raw)) {
      return raw;
    }
    return fallback;
  }

  function formatQuestStatusLabel(status) {
    switch (status) {
      case 'in_progress': return 'Sedang Diselidiki';
      case 'submitted': return 'Laporan Terkirim';
      case 'completed': return 'Selesai';
      case 'locked': return 'Terkunci';
      default: return 'Tersedia';
    }
  }

  function applyServerDashboardData(data) {
    if (!data || typeof data !== 'object' || !data.user) return;

    const u = data.user;
    const qs = data.quest_summary || {};
    const tq = qs.today_quest || null;
    const cm = data.continue_material || null;
    const mp = data.module_progress || {};
    const badgesInfo = data.badges || { unlocked_count: 0, total_count: 0, items: [] };
    const activities = Array.isArray(data.recent_activities) ? data.recent_activities : [];
    const notifications = Array.isArray(data.notifications) ? data.notifications : [];

    // 1. Identitas & Role
    updateStudentNameDisplay(u.nama_lengkap || 'Siswa SIBACA');

    const topbarRoleEl = document.getElementById('topbarStudentRoleLabel');
    if (topbarRoleEl) {
      const kelasText = u.kelas_nama ? `${u.kelas_nama} · ` : '';
      topbarRoleEl.textContent = `${kelasText}${String(u.role || 'siswa').toUpperCase()}`;
    }

    if (u.preferensi_font && !localStorage.getItem('sibaca_font_pref')) {
      applyFontSizePreference(u.preferensi_font);
      const fontRadio = document.querySelector(`input[name="setting_font_size"][value="${u.preferensi_font}"]`);
      if (fontRadio) fontRadio.checked = true;
    }

    // 2. Kartu Statistik (Server-Authoritative)
    const xpTotal = Number(u.xp_total) || 0;
    const xpWeek = Number(u.xp_this_week) || 0;
    const streak = Number(u.streak_hari) || 0;
    const completedQuests = Number(qs.completed_quests) || 0;
    const totalQuests = Math.max(1, Number(qs.total_quests) || 10);
    const completionPct = Number(qs.completion_pct) || 0;
    const rankName = u.rank_name || 'Detektif Pemula';
    const rankTier = Number(u.rank_tier) || 1;

    const xpEl = document.getElementById('statTotalXP');
    if (xpEl) xpEl.textContent = `${xpTotal} XP`;

    const xpWeekEl = document.getElementById('statXpWeekNote');
    if (xpWeekEl) xpWeekEl.innerHTML = `<i class="bi bi-arrow-up-short"></i>+${xpWeek} XP minggu ini`;

    const rankEl = document.getElementById('statLevelDetektif');
    if (rankEl) rankEl.textContent = rankName;

    const rankNoteEl = document.getElementById('statRankNote');
    if (rankNoteEl) rankNoteEl.innerHTML = `<i class="bi bi-award"></i>Tingkat ${rankTier} dari 5`;

    const sidebarRank = document.getElementById('sidebarStudentRank');
    if (sidebarRank) sidebarRank.textContent = rankName;

    const mobileSidebarRank = document.getElementById('mobileSidebarStudentRank');
    if (mobileSidebarRank) mobileSidebarRank.textContent = rankName;

    const questsEl = document.getElementById('statMisiSelesai');
    if (questsEl) questsEl.textContent = `${completedQuests} / ${totalQuests} Misi`;

    const misiNoteEl = document.getElementById('statMisiNote');
    if (misiNoteEl) misiNoteEl.innerHTML = `<i class="bi bi-geo-alt"></i>${completionPct}% Lokasi Sekolah`;

    const streakEl = document.getElementById('statStreakBelajar');
    if (streakEl) streakEl.textContent = `${streak} Hari`;

    const streakNoteEl = document.getElementById('statStreakNote');
    if (streakNoteEl) {
      streakNoteEl.innerHTML = `<i class="bi bi-calendar-check"></i>${streak > 0 ? 'Konsisten membaca' : 'Mulai hari ini'}`;
    }

    // 3. Terakhir Dipelajari (Continue Material)
    if (cm) {
      const matUrl = safeRelativeSibacaUrl(cm.url, window.SIBACA_SERVER_DASHBOARD ? 'materi.php' : 'materi.html');
      const matPct = Math.max(0, Math.min(100, Number(cm.persen_baca) || 0));

      const catEl = document.getElementById('continueMateriCategory');
      if (catEl) catEl.textContent = cm.kategori || 'Materi Literasi';

      const titleEl = document.getElementById('continueMateriTitle');
      if (titleEl) titleEl.textContent = cm.judul || 'Materi Teks Informasi';

      const descEl = document.getElementById('continueMateriDesc');
      if (descEl) descEl.textContent = cm.deskripsi || '';

      const pctTextEl = document.getElementById('continueMateriPctText');
      if (pctTextEl) pctTextEl.textContent = `${matPct}% Selesai`;

      const fillEl = document.getElementById('continueMateriProgressFill');
      if (fillEl) fillEl.style.width = `${matPct}%`;

      const subNoteEl = document.getElementById('continueMateriSubNote');
      if (subNoteEl) {
        let noteText = `Topik #${Number(cm.urutan_topik) || 1} siap dipelajari`;
        if (cm.status === 'selesai') {
          noteText = 'Topik ini sudah selesai kamu pelajari';
        } else if (cm.status === 'sedang_dibaca') {
          noteText = 'Sedang dibaca · Lanjutkan sampai tuntas';
        }
        subNoteEl.innerHTML = `<i class="bi bi-journal-check me-1"></i>${esc(noteText)}`;
      }

      const linkEl = document.getElementById('continueMateriLink');
      if (linkEl) linkEl.setAttribute('href', matUrl);

      const heroContinueBtn = document.querySelector('#viewSection_overview .btn-hero-primary');
      if (heroContinueBtn) heroContinueBtn.setAttribute('href', matUrl);
    }

    // 4. Misi Detektif Hari Ini
    if (tq) {
      const lvlNum = Number(tq.level_number) || 1;
      const qStatusEl = document.getElementById('todayQuestStatusBadge');
      if (qStatusEl) qStatusEl.textContent = formatQuestStatusLabel(tq.status);

      const qTitleEl = document.getElementById('todayQuestTitle');
      if (qTitleEl) qTitleEl.textContent = `Level ${lvlNum}: ${tq.title || 'Misi Detektif'}`;

      const qDescEl = document.getElementById('todayQuestDesc');
      if (qDescEl) qDescEl.textContent = tq.description || '';

      const qLocEl = document.getElementById('todayQuestLocation');
      if (qLocEl) qLocEl.textContent = tq.location || 'Sekolah';

      const qDiffEl = document.getElementById('todayQuestDifficulty');
      if (qDiffEl) qDiffEl.textContent = tq.difficulty || 'Mudah';

      const qMinEl = document.getElementById('todayQuestMinutes');
      if (qMinEl) qMinEl.textContent = `${Number(tq.estimated_minutes) || 10} Menit`;

      const qXpEl = document.getElementById('todayQuestXP');
      if (qXpEl) qXpEl.textContent = `+${Number(tq.reward_xp) || 100} XP`;

      const qPinNumEl = document.getElementById('todayQuestPinNum');
      if (qPinNumEl) qPinNumEl.textContent = String(lvlNum);

      const qPinLabelEl = document.getElementById('todayQuestPinLabel');
      if (qPinLabelEl) qPinLabelEl.textContent = `Pos Investigasi: ${tq.location || 'Sekolah'}`;
    }

    // 5. Progres Belajar 5 Modul
    setProgressRow('Materi', mp.materi?.meta || '0 dari 4 topik', mp.materi?.pct || 0);
    setProgressRow('Sq3r', mp.sq3r?.meta || 'Belum dikerjakan', mp.sq3r?.pct || 0);
    setProgressRow('Elkpd', mp.elkpd?.meta || '0 dari 4 LKPD terkumpul', mp.elkpd?.pct || 0);
    setProgressRow('Latihan', mp.latihan?.meta || 'Belum dikerjakan', mp.latihan?.pct || 0);
    setProgressRow('Evaluasi', mp.evaluasi?.meta || 'Belum dikerjakan', mp.evaluasi?.pct || 0);

    // 6. Prestasi & Lencana (Overview Card & Modal)
    const badgeItems = Array.isArray(badgesInfo.items) ? badgesInfo.items : [];
    const unlockedCount = Number(badgesInfo.unlocked_count) || 0;
    const totalBadges = Number(badgesInfo.total_count) || badgeItems.length;

    const overviewBadgesGrid = document.getElementById('overviewBadgesGrid');
    if (overviewBadgesGrid && badgeItems.length > 0) {
      const miniBadges = badgeItems.slice(0, 4);
      const cardSubtitle = overviewBadgesGrid.closest('.dash-card')?.querySelector('.dash-card-subtitle');
      if (cardSubtitle) {
        cardSubtitle.textContent = `${unlockedCount} dari ${totalBadges} lencana terbuka`;
      }

      overviewBadgesGrid.innerHTML = miniBadges.map(b => {
        const unlocked = Boolean(b.is_unlocked);
        const bgColor = unlocked ? safeHexColor(b.warna_hex, '#2563eb') : '#cbd5e1';
        const iconCls = unlocked ? safeBiIcon(b.icon_class, 'bi-award-fill') : 'bi-lock-fill';
        return `
          <div class="col-6">
            <div class="badge-mini-card ${unlocked ? 'unlocked' : 'locked'}">
              <div class="badge-mini-icon-disc" style="background-color: ${esc(bgColor)};">
                <i class="bi ${esc(iconCls)}"></i>
              </div>
              <div class="badge-mini-title">${esc(b.nama_lencana)}</div>
              <div class="badge-mini-desc">${esc(b.kategori)}</div>
            </div>
          </div>
        `;
      }).join('');
    }

    const modalRankEl = document.getElementById('modalPrestasiRank');
    const modalXpEl = document.getElementById('modalPrestasiXP');
    const modalBadgesCountEl = document.getElementById('modalPrestasiBadgesCount');
    const modalMisiCountEl = document.getElementById('modalPrestasiMisiCount');
    const modalBadgesListEl = document.getElementById('modalPrestasiBadgesList');

    if (modalRankEl) modalRankEl.textContent = `Pangkat Siswa: ${rankName}`;
    if (modalXpEl) modalXpEl.textContent = `Total: ${xpTotal} XP`;
    if (modalBadgesCountEl) modalBadgesCountEl.textContent = `${unlockedCount} Lencana Terverifikasi`;
    if (modalMisiCountEl) modalMisiCountEl.textContent = `${completedQuests} Misi Selesai`;

    if (modalBadgesListEl) {
      if (badgeItems.length === 0) {
        modalBadgesListEl.innerHTML = `<div class="col-12"><div class="p-3 bg-light rounded-3 border text-center small text-muted">Belum ada data lencana tersedia.</div></div>`;
      } else {
        modalBadgesListEl.innerHTML = badgeItems.map(item => {
          const unlocked = Boolean(item.is_unlocked);
          const bgColor = unlocked ? safeHexColor(item.warna_hex, '#2563eb') : '#94a3b8';
          const iconCls = unlocked ? safeBiIcon(item.icon_class, 'bi-award-fill') : 'bi-lock-fill';
          const badgeChip = unlocked
            ? `<span class="badge bg-success-subtle text-success border border-success mt-1" style="font-size: 0.65rem;">+${Number(item.xp_bonus) || 0} XP Terbuka${item.earned_at ? ` · ${esc(item.earned_at)}` : ''}</span>`
            : `<span class="badge bg-light text-muted border mt-1" style="font-size: 0.65rem;">Terkunci · +${Number(item.xp_bonus) || 0} XP</span>`;
          return `
            <div class="col-md-6">
              <div class="p-3 bg-light rounded-3 border d-flex align-items-center gap-3 ${unlocked ? '' : 'opacity-75'}">
                <div class="stat-icon-disc flex-shrink-0" style="background: ${esc(bgColor)}; color: #fff; width: 44px; height: 44px; font-size: 1.2rem;"><i class="bi ${esc(iconCls)}"></i></div>
                <div>
                  <div class="fw-bold text-navy small">${esc(item.nama_lencana)}</div>
                  <div class="text-muted" style="font-size: 0.75rem;">${esc(item.kategori)}</div>
                  ${badgeChip}
                </div>
              </div>
            </div>
          `;
        }).join('');
      }
    }

    // 7. Aktivitas Terakhir (riwayat nyata dari MySQL)
    const timelineEl = document.getElementById('overviewTimelineList');
    if (timelineEl) {
      const allowedDots = new Set(['success', 'reward', 'purple', 'info', 'primary']);
      if (activities.length === 0) {
        timelineEl.innerHTML = `
          <div class="p-3 bg-light rounded-4 border text-center small text-muted">
            Belum ada aktivitas belajar tercatat untuk akun ini. Yuk mulai baca Materi atau pecahkan Misi Level 1!
          </div>
        `;
      } else {
        timelineEl.innerHTML = activities.map(act => {
          const dotType = allowedDots.has(act.dot_type) ? act.dot_type : '';
          return `
            <div class="timeline-item">
              <div class="timeline-dot ${esc(dotType)}"></div>
              <div class="timeline-text">${esc(act.text)}</div>
              <div class="timeline-time">${esc(act.relative_time)}</div>
            </div>
          `;
        }).join('');
      }
    }

    // 8. Notifikasi Belajar dari Server
    const notifBadgeEl = document.getElementById('topbarNotifBadge');
    if (notifBadgeEl) {
      notifBadgeEl.classList.toggle('d-none', notifications.length === 0);
    }

    const notifListEl = document.getElementById('modalNotifList');
    if (notifListEl) {
      if (notifications.length === 0) {
        notifListEl.innerHTML = `<div class="text-center small text-muted py-3">Belum ada pemberitahuan baru saat ini.</div>`;
      } else {
        notifListEl.innerHTML = notifications.map(n => {
          const iconCls = safeBiIcon(n.icon, 'bi-bell-fill');
          const bgCls = safeBgClasses(n.bg_class, 'bg-info-subtle text-info-emphasis');
          return `
            <div class="list-group-item px-0 py-3 border-bottom notif-list-item unread">
              <div class="d-flex align-items-start gap-3">
                <div class="p-2 ${esc(bgCls)} rounded-circle fs-5 flex-shrink-0"><i class="bi ${esc(iconCls)}"></i></div>
                <div>
                  <div class="fw-bold text-navy small">${esc(n.title)}</div>
                  <div class="small text-secondary">${esc(n.message)}</div>
                  <div class="small text-muted mt-1" style="font-size: 0.72rem;">${esc(n.time_label)}</div>
                </div>
              </div>
            </div>
          `;
        }).join('');
      }
    }
  }

  function fetchServerDashboardStats() {
    if (serverDashboardInFlight) return serverDashboardInFlight;

    serverDashboardInFlight = fetch('api/student_dashboard.php', {
      method: 'GET',
      credentials: 'same-origin',
      headers: { Accept: 'application/json' }
    })
      .then(async (res) => {
        if (res.status === 401) {
          window.location.href = 'login.php';
          return null;
        }
        const contentType = res.headers.get('content-type') || '';
        if (!res.ok || !contentType.includes('application/json')) {
          throw new Error(`HTTP_${res.status}`);
        }
        const payload = await res.json();
        if (!payload || !payload.ok || !payload.data) {
          throw new Error('INVALID_DASHBOARD_PAYLOAD');
        }
        window.SIBACA_SERVER_DASHBOARD = payload.data;
        applyServerDashboardData(payload.data);
        return payload.data;
      })
      .catch((err) => {
        // Fallback hanya untuk mode static preview (tanpa backend PHP/MySQL)
        if (!window.SIBACA_SERVER_DASHBOARD) {
          initLocalFallbackDashboardData();
        } else {
          console.warn('Gagal menyegarkan statistik dari server:', err);
        }
        return null;
      })
      .finally(() => {
        serverDashboardInFlight = null;
      });

    return serverDashboardInFlight;
  }

  function initDashboardData() {
    if (window.SIBACA_SERVER_DASHBOARD && window.SIBACA_SERVER_DASHBOARD.user) {
      applyServerDashboardData(window.SIBACA_SERVER_DASHBOARD);
      return;
    }
    fetchServerDashboardStats();
  }

  function initLocalFallbackDashboardData() {
    let totalXP = 0;
    let completedQuests = 0;
    let unlockedBadgeIds = [];
    let rankName = 'Detektif Pemula';
    let rankTier = 1;

    try {
      const savedState = localStorage.getItem('sibaca_real_life_adventure_v2');
      if (savedState) {
        const parsed = JSON.parse(savedState);
        if (parsed && typeof parsed.totalXP === 'number' && !isNaN(parsed.totalXP)) {
          totalXP = parsed.totalXP;
        }
        if (parsed && Array.isArray(parsed.badges)) {
          unlockedBadgeIds = parsed.badges;
        }
        if (parsed && parsed.levels) {
          for (let i = 1; i <= 10; i++) {
            if (parsed.levels[i]?.status === 'completed') completedQuests++;
          }
        }
      } else {
        const gameSeed = getStore('sibaca_crud_game', INITIAL_GAME);
        completedQuests = gameSeed.filter(g => g.status === 'completed').length;
        totalXP = gameSeed.filter(g => g.status === 'completed').reduce((sum, g) => sum + (Number(g.rewardXP) || 0), 0);
      }
    } catch (e) {
      console.warn('Gagal membaca progres game:', e);
    }

    if (completedQuests >= 10) {
      rankName = 'Master Detektif SIBACA';
      rankTier = 5;
    } else if (completedQuests >= 7) {
      rankName = 'Detektif Utama (Ahli)';
      rankTier = 4;
    } else if (completedQuests >= 4) {
      rankName = 'Detektif Madya';
      rankTier = 3;
    } else if (completedQuests >= 1) {
      rankName = 'Detektif Penyelidik';
      rankTier = 2;
    }

    const demoProfile = window.SIBACA?.getDemoProfile ? window.SIBACA.getDemoProfile() : null;
    const savedName = localStorage.getItem('sibaca_student_name') || demoProfile?.nama || 'Rafi Muhamad';
    updateStudentNameDisplay(savedName);

    const xpEl = document.getElementById('statTotalXP');
    if (xpEl) xpEl.textContent = `${totalXP} XP`;

    const questsEl = document.getElementById('statMisiSelesai');
    if (questsEl) questsEl.textContent = `${completedQuests} / 10 Misi`;

    const misiNoteEl = document.getElementById('statMisiNote');
    if (misiNoteEl) misiNoteEl.innerHTML = `<i class="bi bi-geo-alt"></i>${Math.round((completedQuests / 10) * 100)}% Lokasi Sekolah`;

    const rankEl = document.getElementById('statLevelDetektif');
    if (rankEl) rankEl.textContent = rankName;

    const rankNoteEl = document.getElementById('statRankNote');
    if (rankNoteEl) rankNoteEl.innerHTML = `<i class="bi bi-award"></i>Tingkat ${rankTier} dari 5`;

    const sidebarRank = document.getElementById('sidebarStudentRank');
    if (sidebarRank) sidebarRank.textContent = rankName;

    const mobileSidebarRank = document.getElementById('mobileSidebarStudentRank');
    if (mobileSidebarRank) mobileSidebarRank.textContent = rankName;

    syncOverviewProgressBars();
    updatePrestasiModal(totalXP, completedQuests, rankName, unlockedBadgeIds);
  }

  function syncOverviewProgressBars() {
    // 1. Materi Bacaan
    try {
      const materiProgress = getStore('sibaca_materi_progress', { completedTopics: [] });
      const totalMateri = Math.max(getStore('sibaca_crud_materi', INITIAL_MATERI).length, 4);
      const readCount = Array.isArray(materiProgress.completedTopics) ? materiProgress.completedTopics.length : 0;
      const pct = Math.min(100, Math.round((readCount / totalMateri) * 100));
      setProgressRow('Materi', `${readCount} dari ${totalMateri} topik`, pct);
    } catch (e) { /* ignore */ }

    // 2. Metode SQ3R
    try {
      const sq3rList = getStore('sibaca_crud_sq3r', INITIAL_SQ3R);
      const sq3rDraft = getStore('sibaca_sq3r_draft', null);
      const hasFinished = sq3rList.some(item => String(item.id) === 'sq3r-aktivitas-1');
      let sq3rPct = hasFinished ? 100 : 0;
      let sq3rMeta = hasFinished ? `${sq3rList.length} catatan tuntas` : 'Belum dikerjakan';
      if (!hasFinished && sq3rDraft) {
        let filled = 0;
        if (sq3rDraft.jawaban_survey) filled++;
        if (sq3rDraft.pertanyaan_1) filled++;
        if (sq3rDraft.kata_kunci) filled++;
        if (sq3rDraft.gagasan_utama) filled++;
        if (sq3rDraft.kesimpulan) filled++;
        sq3rPct = Math.round((filled / 5) * 100);
        sq3rMeta = filled > 0 ? `${filled} dari 5 langkah draft` : `${sq3rList.length} catatan tersimpan`;
      }
      setProgressRow('Sq3r', sq3rMeta, sq3rPct);
    } catch (e) { /* ignore */ }

    // 3. E-LKPD
    try {
      const elkpdList = getStore('sibaca_crud_elkpd', INITIAL_ELKPD);
      const totalElkpd = Math.max(elkpdList.length, 1);
      const doneElkpd = elkpdList.filter(item => !String(item.status_pengerjaan || '').toLowerCase().includes('belum')).length;
      const elkpdPct = Math.round((doneElkpd / totalElkpd) * 100);
      setProgressRow('Elkpd', `${doneElkpd} dari ${totalElkpd} LKPD terkumpul`, elkpdPct);
    } catch (e) { /* ignore */ }

    // 4. Latihan Soal
    try {
      const latihanHistory = getStore('sibaca_latihan_history', null);
      if (latihanHistory && typeof latihanHistory.percentage === 'number') {
        setProgressRow('Latihan', `${latihanHistory.correct} dari ${latihanHistory.total} soal benar`, latihanHistory.percentage);
      } else {
        setProgressRow('Latihan', 'Siap dikerjakan', 0);
      }
    } catch (e) { /* ignore */ }

    // 5. Evaluasi Akhir
    try {
      const lastEval = getStore('sibaca_last_eval', null);
      if (lastEval && typeof lastEval.score === 'number') {
        setProgressRow('Evaluasi', `Skor: ${lastEval.score} / 100 (${lastEval.predikat || 'Selesai'})`, lastEval.score);
      } else {
        setProgressRow('Evaluasi', 'Belum dikerjakan', 0);
      }
    } catch (e) { /* ignore */ }
  }

  function setProgressRow(key, metaText, pct) {
    const metaEl = document.getElementById(`prog${key}Meta`);
    const pctEl = document.getElementById(`prog${key}Pct`);
    const barEl = document.getElementById(`prog${key}Bar`);
    const safePct = Math.max(0, Math.min(100, Number(pct) || 0));
    if (metaEl) metaEl.textContent = metaText;
    if (pctEl) pctEl.textContent = `${safePct}%`;
    if (barEl) barEl.style.width = `${safePct}%`;
  }

  function updatePrestasiModal(totalXP, completedQuests, rankName, unlockedBadgeIds) {
    const rankEl = document.getElementById('modalPrestasiRank');
    const xpEl = document.getElementById('modalPrestasiXP');
    const badgesCountEl = document.getElementById('modalPrestasiBadgesCount');
    const misiCountEl = document.getElementById('modalPrestasiMisiCount');
    const listContainer = document.getElementById('modalPrestasiBadgesList');

    const prestasiList = getStore('sibaca_crud_prestasi', INITIAL_PRESTASI);
    const unlockedItems = prestasiList.filter(p => p.status === 'Terbuka');
    const totalBadgeCount = Math.max(unlockedBadgeIds.length, unlockedItems.length);

    if (rankEl) rankEl.textContent = `Pangkat Siswa: ${rankName}`;
    if (xpEl) xpEl.textContent = `Total: ${totalXP} XP`;
    if (badgesCountEl) badgesCountEl.textContent = `${totalBadgeCount} Lencana Terverifikasi`;
    if (misiCountEl) misiCountEl.textContent = `${completedQuests} Misi Selesai`;

    if (listContainer) {
      if (unlockedItems.length === 0) {
        listContainer.innerHTML = `<div class="col-12"><div class="p-3 bg-light rounded-3 border text-center small text-muted">Belum ada lencana terbuka. Selesaikan misi petualangan di menu Game!</div></div>`;
      } else {
        listContainer.innerHTML = unlockedItems.map(item => `
          <div class="col-md-6">
            <div class="p-3 bg-light rounded-3 border d-flex align-items-center gap-3">
              <div class="stat-icon-disc" style="background: ${safeHexColor(item.color, '#2563eb')}; color: #fff; width: 44px; height: 44px; font-size: 1.2rem;"><i class="bi ${safeBiIcon(item.icon, 'bi-award-fill')}"></i></div>
              <div>
                <div class="fw-bold text-navy small">${esc(item.nama_lencana)}</div>
                <div class="text-muted" style="font-size: 0.75rem;">${esc(item.kategori)}</div>
                <span class="badge bg-success-subtle text-success border border-success mt-1" style="font-size: 0.65rem;">+${esc(item.xp_reward)} XP Terbuka</span>
              </div>
            </div>
          </div>
        `).join('');
      }
    }
  }

  function updateStudentNameDisplay(name) {
    const cleanName = (name || 'Rafi Muhamad').trim();
    const firstName = cleanName.split(/\s+/)[0] || cleanName;

    const heroNameEl = document.getElementById('heroStudentName');
    if (heroNameEl) heroNameEl.textContent = firstName;

    const sidebarNameEl = document.getElementById('sidebarStudentName');
    if (sidebarNameEl) sidebarNameEl.textContent = cleanName;

    const mobileSidebarNameEl = document.getElementById('mobileSidebarStudentName');
    if (mobileSidebarNameEl) mobileSidebarNameEl.textContent = cleanName;

    const topbarNameEl = document.getElementById('topbarStudentName');
    if (topbarNameEl) topbarNameEl.textContent = `Halo, ${firstName}`;

    const nameInput = document.getElementById('settingStudentNameInput');
    if (nameInput && nameInput.value !== cleanName) nameInput.value = cleanName;

    const viewInput = document.getElementById('settingStudentNameViewInput');
    if (viewInput && viewInput.value !== cleanName) viewInput.value = cleanName;
  }

  // ==========================================
  // ROTASI TIPS DETEKTIF
  // ==========================================
  function initTipRotator() {
    renderTip(0);

    const cycleBtn = document.getElementById('btnCycleTip');
    if (cycleBtn) {
      cycleBtn.addEventListener('click', () => {
        currentTipIndex = (currentTipIndex + 1) % DAILY_TIPS.length;
        renderTip(currentTipIndex);
        window.SIBACA?.playSuccessChime?.();
      });
    }
  }

  function renderTip(index) {
    const tip = DAILY_TIPS[index];
    const badgeEl = document.getElementById('tipBadgeTag');
    const textEl = document.getElementById('tipContentText');

    if (badgeEl && textEl) {
      badgeEl.innerHTML = `<i class="bi ${tip.icon}"></i> ${tip.tag}`;
      textEl.textContent = `"${tip.text}"`;
    }
  }

  // ==========================================
  // PENCARIAN CEPAT GLOBAL
  // ==========================================
  function initQuickSearch() {
    const searchInput = document.getElementById('topbarSearchInput');
    if (!searchInput) return;

    searchInput.addEventListener('keydown', (e) => {
      if (e.key === 'Enter') {
        e.preventDefault();
        const query = searchInput.value.trim().toLowerCase();
        if (!query) return;

        if (query.includes('materi') || query.includes('teks')) {
          switchDashboardView('materi');
        } else if (query.includes('sq3r') || query.includes('survey')) {
          switchDashboardView('sq3r');
        } else if (query.includes('lkpd') || query.includes('lembar kerja')) {
          switchDashboardView('elkpd');
        } else if (query.includes('latihan') || query.includes('soal') || query.includes('kuis')) {
          switchDashboardView('latihan');
        } else if (query.includes('evaluasi') || query.includes('nilai') || query.includes('rapor')) {
          switchDashboardView('evaluasi');
        } else if (query.includes('refleksi') || query.includes('jurnal')) {
          switchDashboardView('refleksi');
        } else if (query.includes('game') || query.includes('detektif') || query.includes('misi')) {
          switchDashboardView('game');
        } else if (query.includes('prestasi') || query.includes('lencana') || query.includes('xp')) {
          switchDashboardView('prestasi');
        } else {
          switchDashboardView('materi');
        }

        window.SIBACA?.showSibacaToast('Pencarian SIBACA', `Membuka modul terkait kata kunci "${query}".`, 'info');
      }
    });
  }

  // ==========================================
  // CRUD 1: MATERI BELAJAR
  // ==========================================
  function renderMateriList(filter = '') {
    const container = document.getElementById('materiCardsContainer');
    if (!container) return;

    const list = getStore('sibaca_crud_materi', INITIAL_MATERI);
    const search = (filter || document.getElementById('materiSearchInput')?.value || '').toLowerCase();

    const filtered = list.filter(item => 
      item.judul.toLowerCase().includes(search) || 
      item.kategori.toLowerCase().includes(search) ||
      item.deskripsi.toLowerCase().includes(search)
    );

    container.innerHTML = '';
    if (filtered.length === 0) {
      container.innerHTML = `
        <div class="col-12">
          <div class="crud-empty-state">
            <div class="crud-empty-icon"><i class="bi bi-book"></i></div>
            <h4 class="h5 fw-bold text-navy">Tidak Ada Materi Ditemukan</h4>
            <p class="small text-muted mb-3">Coba ubah kata kunci pencarian atau tambahkan materi baru.</p>
            <button class="btn btn-sm btn-primary rounded-pill px-3" onclick="openMateriForm()">
              <i class="bi bi-plus-lg me-1"></i> Tambah Materi Baru
            </button>
          </div>
        </div>
      `;
      return;
    }

      filtered.forEach(item => {
      const col = document.createElement('div');
      col.className = 'col-lg-6 mb-3';
      col.innerHTML = `
        <div class="crud-item-card">
          <div>
            <div class="d-flex justify-content-between align-items-start mb-2">
              <span class="crud-category-badge ${esc(item.badge_color || 'blue')}">${esc(item.kategori)}</span>
              <span class="small text-muted"><i class="bi bi-clock me-1"></i>${esc(item.estimasi_baca)}</span>
            </div>
            <h4 class="fs-6 fw-bold text-navy mb-2">${esc(item.judul)}</h4>
            <p class="small text-secondary mb-3">${esc(item.deskripsi)}</p>
          </div>
          <div class="d-flex align-items-center justify-content-between pt-2 border-top">
            <button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-3" data-crud-action="detail" data-module="materi" data-id="${esc(item.id)}">
              <i class="bi bi-book-half me-1"></i> Baca Materi
            </button>
            <div class="d-flex gap-1">
              <button type="button" class="btn-action-icon edit" data-crud-action="edit" data-module="materi" data-id="${esc(item.id)}" title="Edit Materi">
                <i class="bi bi-pencil-fill"></i>
              </button>
              <button type="button" class="btn-action-icon delete" data-crud-action="delete" data-module="materi" data-id="${esc(item.id)}" data-label="${esc(item.judul)}" title="Hapus Materi">
                <i class="bi bi-trash-fill"></i>
              </button>
            </div>
          </div>
        </div>
      `;
      container.appendChild(col);
    });
  }

  window.openMateriDetail = function (id) {
    const list = getStore('sibaca_crud_materi', INITIAL_MATERI);
    const item = list.find(m => String(m.id) === String(id));
    if (!item) return;

    document.getElementById('materiDetailCategory').textContent = item.kategori;
    document.getElementById('materiDetailTitle').textContent = item.judul;
    document.getElementById('materiDetailContent').textContent = item.isi_materi;
    document.getElementById('materiDetailDesc').textContent = item.deskripsi;
    document.getElementById('materiDetailTime').textContent = item.estimasi_baca;

    openDashboardModal('modalMateriDetail');
  };

  window.openMateriForm = function (id = null) {
    const form = document.getElementById('formMateriCrud');
    form.reset();

    if (id !== null && id !== undefined) {
      const list = getStore('sibaca_crud_materi', INITIAL_MATERI);
      const item = list.find(m => String(m.id) === String(id));
      if (item) {
        document.getElementById('materi_id').value = item.id;
        document.getElementById('materi_judul').value = item.judul;
        document.getElementById('materi_kategori').value = item.kategori;
        document.getElementById('materi_deskripsi').value = item.deskripsi;
        document.getElementById('materi_isi').value = item.isi_materi;
        document.getElementById('materi_estimasi').value = item.estimasi_baca;
        document.getElementById('modalMateriFormTitle').textContent = 'Edit Materi Belajar';
      }
    } else {
      document.getElementById('materi_id').value = '';
      document.getElementById('modalMateriFormTitle').textContent = 'Tambah Materi Belajar Baru';
    }

    openDashboardModal('modalMateriForm');
  };

  // ==========================================
  // CRUD 2: METODE SQ3R
  // ==========================================
  function renderSq3rList(filter = '') {
    const container = document.getElementById('sq3rCardsContainer');
    if (!container) return;

    const list = getStore('sibaca_crud_sq3r', INITIAL_SQ3R);
    const search = (filter || document.getElementById('sq3rSearchInput')?.value || '').toLowerCase();

    const filtered = list.filter(item =>
      (item.judul_teks || '').toLowerCase().includes(search) ||
      (item.survey_note || '').toLowerCase().includes(search)
    );

    container.innerHTML = '';
    if (filtered.length === 0) {
      container.innerHTML = `
        <div class="col-12">
          <div class="crud-empty-state">
            <div class="crud-empty-icon"><i class="bi bi-diagram-3"></i></div>
            <h4 class="h5 fw-bold text-navy">Belum Ada Catatan SQ3R</h4>
            <p class="small text-muted mb-3">Mulai buat lembar catatan langkah membaca SQ3R sekarang.</p>
            <button type="button" class="btn btn-sm btn-primary rounded-pill px-3" onclick="openSq3rForm()">
              <i class="bi bi-plus-lg me-1"></i> Buat Catatan SQ3R Baru
            </button>
          </div>
        </div>
      `;
      return;
    }

    filtered.forEach(item => {
      const col = document.createElement('div');
      col.className = 'col-lg-6 mb-3';
      col.innerHTML = `
        <div class="crud-item-card">
          <div>
            <div class="d-flex justify-content-between align-items-start mb-2">
              <span class="badge bg-purple-subtle text-primary border rounded-pill" style="background:#ede9fe; color:#6d28d9;">
                <i class="bi bi-check2-circle me-1"></i>5 Langkah Tuntas
              </span>
              <span class="small text-muted">${esc(item.tanggal)}</span>
            </div>
            <h4 class="fs-6 fw-bold text-navy mb-2">${esc(item.judul_teks)}</h4>
            <div class="p-2 bg-light rounded-3 small text-secondary mb-3">
              <strong>Question (Tanya):</strong> "${esc(item.question_note)}"
            </div>
          </div>
          <div class="d-flex align-items-center justify-content-between pt-2 border-top">
            <button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-3" data-crud-action="detail" data-module="sq3r" data-id="${esc(item.id)}">
              <i class="bi bi-eye me-1"></i> Lihat Rincian 5 Langkah
            </button>
            <div class="d-flex gap-1">
              <button type="button" class="btn-action-icon edit" data-crud-action="edit" data-module="sq3r" data-id="${esc(item.id)}" title="Edit Catatan SQ3R">
                <i class="bi bi-pencil-fill"></i>
              </button>
              <button type="button" class="btn-action-icon delete" data-crud-action="delete" data-module="sq3r" data-id="${esc(item.id)}" data-label="${esc(item.judul_teks)}" title="Hapus Catatan">
                <i class="bi bi-trash-fill"></i>
              </button>
            </div>
          </div>
        </div>
      `;
      container.appendChild(col);
    });
  }

  window.openSq3rDetail = function (id) {
    const list = getStore('sibaca_crud_sq3r', INITIAL_SQ3R);
    const item = list.find(s => String(s.id) === String(id));
    if (!item) return;

    document.getElementById('sq3rDetailTitle').textContent = item.judul_teks;
    document.getElementById('sq3rDetailSurvey').textContent = item.survey_note;
    document.getElementById('sq3rDetailQuestion').textContent = item.question_note;
    document.getElementById('sq3rDetailRead').textContent = item.read_note;
    document.getElementById('sq3rDetailRecite').textContent = item.recite_note;
    document.getElementById('sq3rDetailReview').textContent = item.review_note;

    openDashboardModal('modalSq3rDetail');
  };

  window.openSq3rForm = function (id = null) {
    const form = document.getElementById('formSq3rCrud');
    form.reset();

    if (id !== null && id !== undefined) {
      const list = getStore('sibaca_crud_sq3r', INITIAL_SQ3R);
      const item = list.find(s => String(s.id) === String(id));
      if (item) {
        document.getElementById('sq3r_id').value = item.id;
        document.getElementById('sq3r_judul_teks').value = item.judul_teks;
        document.getElementById('sq3r_survey').value = item.survey_note;
        document.getElementById('sq3r_question').value = item.question_note;
        document.getElementById('sq3r_read').value = item.read_note;
        document.getElementById('sq3r_recite').value = item.recite_note;
        document.getElementById('sq3r_review').value = item.review_note;
        document.getElementById('modalSq3rFormTitle').textContent = 'Edit Catatan SQ3R';
      }
    } else {
      document.getElementById('sq3r_id').value = '';
      document.getElementById('modalSq3rFormTitle').textContent = 'Buat Catatan SQ3R Baru';
    }

    openDashboardModal('modalSq3rForm');
  };

  // ==========================================
  // CRUD 3: E-LKPD
  // ==========================================
  function renderElkpdList(filter = '') {
    const container = document.getElementById('elkpdCardsContainer');
    if (!container) return;

    const list = getStore('sibaca_crud_elkpd', INITIAL_ELKPD);
    const search = (filter || document.getElementById('elkpdSearchInput')?.value || '').toLowerCase();

    const filtered = list.filter(item =>
      (item.judul_lkpd || '').toLowerCase().includes(search) ||
      (item.topik || '').toLowerCase().includes(search)
    );

    container.innerHTML = '';
    if (filtered.length === 0) {
      container.innerHTML = `
        <div class="col-12">
          <div class="crud-empty-state">
            <div class="crud-empty-icon"><i class="bi bi-journal-text"></i></div>
            <h4 class="h5 fw-bold text-navy">Tidak Ada LKPD Ditemukan</h4>
            <p class="small text-muted mb-3">Tambahkan tugas lembar kerja elektronik baru.</p>
            <button type="button" class="btn btn-sm btn-primary rounded-pill px-3" onclick="openElkpdForm()">
              <i class="bi bi-plus-lg me-1"></i> Tambah E-LKPD Baru
            </button>
          </div>
        </div>
      `;
      return;
    }

    filtered.forEach(item => {
      const col = document.createElement('div');
      col.className = 'col-lg-6 mb-3';
      col.innerHTML = `
        <div class="crud-item-card">
          <div>
            <div class="d-flex justify-content-between align-items-start mb-2">
              <span class="crud-category-badge blue">${esc(item.topik)}</span>
              <span class="badge bg-light text-muted border rounded-pill">${esc(item.status_pengerjaan)}</span>
            </div>
            <h4 class="fs-6 fw-bold text-navy mb-2">${esc(item.judul_lkpd)}</h4>
            <p class="small text-secondary mb-3">${esc(item.tujuan)}</p>
          </div>
          <div class="d-flex align-items-center justify-content-between pt-2 border-top">
            <button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-3" data-crud-action="detail" data-module="elkpd" data-id="${esc(item.id)}">
              <i class="bi bi-pencil-square me-1"></i> Buka LKPD
            </button>
            <div class="d-flex gap-1">
              <button type="button" class="btn-action-icon edit" data-crud-action="edit" data-module="elkpd" data-id="${esc(item.id)}" title="Edit E-LKPD">
                <i class="bi bi-pencil-fill"></i>
              </button>
              <button type="button" class="btn-action-icon delete" data-crud-action="delete" data-module="elkpd" data-id="${esc(item.id)}" data-label="${esc(item.judul_lkpd)}" title="Hapus LKPD">
                <i class="bi bi-trash-fill"></i>
              </button>
            </div>
          </div>
        </div>
      `;
      container.appendChild(col);
    });
  }

  window.openElkpdDetail = function (id) {
    const list = getStore('sibaca_crud_elkpd', INITIAL_ELKPD);
    const item = list.find(l => String(l.id) === String(id));
    if (!item) return;

    document.getElementById('elkpdDetailTitle').textContent = item.judul_lkpd;
    document.getElementById('elkpdDetailTopic').textContent = item.topik;
    document.getElementById('elkpdDetailObjective').textContent = item.tujuan;
    document.getElementById('elkpdDetailInstructions').textContent = item.instruksi;
    document.getElementById('elkpdDetailStatus').textContent = item.status_pengerjaan;

    openDashboardModal('modalElkpdDetail');
  };

  window.openElkpdForm = function (id = null) {
    const form = document.getElementById('formElkpdCrud');
    form.reset();

    if (id !== null && id !== undefined) {
      const list = getStore('sibaca_crud_elkpd', INITIAL_ELKPD);
      const item = list.find(l => String(l.id) === String(id));
      if (item) {
        document.getElementById('elkpd_id').value = item.id;
        document.getElementById('elkpd_judul').value = item.judul_lkpd;
        document.getElementById('elkpd_topik').value = item.topik;
        document.getElementById('elkpd_tujuan').value = item.tujuan;
        document.getElementById('elkpd_instruksi').value = item.instruksi;
        document.getElementById('elkpd_status').value = item.status_pengerjaan;
        document.getElementById('modalElkpdFormTitle').textContent = 'Edit Lembar Kerja E-LKPD';
      }
    } else {
      document.getElementById('elkpd_id').value = '';
      document.getElementById('modalElkpdFormTitle').textContent = 'Tambah E-LKPD Baru';
    }

    openDashboardModal('modalElkpdForm');
  };

  // ==========================================
  // CRUD 4: LATIHAN SOAL & BANK KUIS
  // ==========================================
  function renderLatihanList(filter = '') {
    const container = document.getElementById('latihanCardsContainer');
    if (!container) return;

    const list = getStore('sibaca_crud_latihan', INITIAL_LATIHAN);
    const search = (filter || document.getElementById('latihanSearchInput')?.value || '').toLowerCase();

    const filtered = list.filter(item =>
      (item.pertanyaan || '').toLowerCase().includes(search) ||
      (item.kategori || '').toLowerCase().includes(search)
    );

    container.innerHTML = '';
    if (filtered.length === 0) {
      container.innerHTML = `
        <div class="col-12">
          <div class="crud-empty-state">
            <div class="crud-empty-icon"><i class="bi bi-patch-question"></i></div>
            <h4 class="h5 fw-bold text-navy">Bank Soal Kosong</h4>
            <p class="small text-muted mb-3">Buat butir soal pilihan ganda baru untuk menguji siswa.</p>
            <button type="button" class="btn btn-sm btn-primary rounded-pill px-3" onclick="openLatihanForm()">
              <i class="bi bi-plus-lg me-1"></i> Tambah Soal Baru
            </button>
          </div>
        </div>
      `;
      return;
    }

    filtered.forEach((item, index) => {
      const col = document.createElement('div');
      col.className = 'col-lg-6 mb-3';
      col.innerHTML = `
        <div class="crud-item-card">
          <div>
            <div class="d-flex justify-content-between align-items-start mb-2">
              <span class="crud-category-badge green">${esc(item.kategori)}</span>
              <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill">Kunci: Opsi ${esc(item.kunci_jawaban)}</span>
            </div>
            <h4 class="fs-6 fw-bold text-navy mb-3">Soal ${index + 1}: ${esc(item.pertanyaan)}</h4>
            <div class="small text-muted mb-3">
              <div>A. ${esc(item.opsi_a)}</div>
              <div>B. ${esc(item.opsi_b)}</div>
              <div>C. ${esc(item.opsi_c)}</div>
              <div>D. ${esc(item.opsi_d)}</div>
            </div>
          </div>
          <div class="d-flex align-items-center justify-content-between pt-2 border-top">
            <button type="button" class="btn btn-sm btn-outline-success rounded-pill px-3" data-crud-action="test" data-module="latihan" data-id="${esc(item.id)}">
              <i class="bi bi-play-fill me-1"></i> Coba Soal
            </button>
            <div class="d-flex gap-1">
              <button type="button" class="btn-action-icon edit" data-crud-action="edit" data-module="latihan" data-id="${esc(item.id)}" title="Edit Soal">
                <i class="bi bi-pencil-fill"></i>
              </button>
              <button type="button" class="btn-action-icon delete" data-crud-action="delete" data-module="latihan" data-id="${esc(item.id)}" data-label="Soal Nomor ${index + 1}" title="Hapus Soal">
                <i class="bi bi-trash-fill"></i>
              </button>
            </div>
          </div>
        </div>
      `;
      container.appendChild(col);
    });
  }

  function initTestLatihanModal() {
    const form = document.getElementById('formTestLatihan');
    if (!form) return;

    form.addEventListener('submit', (e) => {
      e.preventDefault();
      if (!activeTestLatihanItem) return;

      const selected = form.querySelector('input[name="test_latihan_choice"]:checked');
      const feedbackEl = document.getElementById('testLatihanFeedback');
      if (!selected) {
        window.SIBACA?.showSibacaToast('Pilih Jawaban', 'Silakan pilih salah satu opsi A, B, C, atau D terlebih dahulu.', 'warning');
        return;
      }

      const isCorrect = selected.value.toUpperCase() === String(activeTestLatihanItem.kunci_jawaban).toUpperCase();
      if (feedbackEl) {
        feedbackEl.classList.remove('d-none', 'alert-success', 'alert-warning');
        if (isCorrect) {
          feedbackEl.classList.add('alert-success');
          feedbackEl.innerHTML = `<strong><i class="bi bi-check-circle-fill me-1"></i>Jawaban Benar!</strong> ${esc(activeTestLatihanItem.pembahasan)}`;
          window.SIBACA?.playSuccessChime?.();
        } else {
          feedbackEl.classList.add('alert-warning');
          feedbackEl.innerHTML = `<strong><i class="bi bi-lightbulb-fill me-1"></i>Jawaban Belum Tepat.</strong> Kunci jawaban: <strong>${esc(activeTestLatihanItem.kunci_jawaban)}</strong>. ${esc(activeTestLatihanItem.pembahasan)}`;
        }
      }
    });
  }

  window.testLatihanQuestion = function (id) {
    const list = getStore('sibaca_crud_latihan', INITIAL_LATIHAN);
    const item = list.find(q => String(q.id) === String(id));
    if (!item) return;

    activeTestLatihanItem = item;
    document.getElementById('testLatihanCategory').textContent = item.kategori || 'Latihan Interaktif';
    document.getElementById('testLatihanQuestion').textContent = item.pertanyaan;

    const optionsEl = document.getElementById('testLatihanOptions');
    const feedbackEl = document.getElementById('testLatihanFeedback');
    if (feedbackEl) feedbackEl.classList.add('d-none');

    const choices = [
      { key: 'A', text: item.opsi_a },
      { key: 'B', text: item.opsi_b },
      { key: 'C', text: item.opsi_c },
      { key: 'D', text: item.opsi_d }
    ];

    optionsEl.innerHTML = choices.map(c => `
      <label class="choice-card-option mb-0" for="testChoice_${c.key}">
        <input type="radio" name="test_latihan_choice" id="testChoice_${c.key}" value="${c.key}">
        <span class="choice-card-body py-2 px-3">
          <span class="choice-radio-indicator"></span>
          <span><strong>${c.key}.</strong> ${esc(c.text)}</span>
        </span>
      </label>
    `).join('');

    openDashboardModal('modalTestLatihan');
  };

  window.openLatihanForm = function (id = null) {
    const form = document.getElementById('formLatihanCrud');
    form.reset();

    if (id !== null && id !== undefined) {
      const list = getStore('sibaca_crud_latihan', INITIAL_LATIHAN);
      const item = list.find(q => String(q.id) === String(id));
      if (item) {
        document.getElementById('latihan_id').value = item.id;
        document.getElementById('latihan_pertanyaan').value = item.pertanyaan;
        document.getElementById('latihan_kategori').value = item.kategori;
        document.getElementById('latihan_opsi_a').value = item.opsi_a;
        document.getElementById('latihan_opsi_b').value = item.opsi_b;
        document.getElementById('latihan_opsi_c').value = item.opsi_c;
        document.getElementById('latihan_opsi_d').value = item.opsi_d;
        document.getElementById('latihan_kunci').value = item.kunci_jawaban;
        document.getElementById('latihan_pembahasan').value = item.pembahasan;
        document.getElementById('modalLatihanFormTitle').textContent = 'Edit Soal Latihan';
      }
    } else {
      document.getElementById('latihan_id').value = '';
      document.getElementById('modalLatihanFormTitle').textContent = 'Tambah Soal Latihan Baru';
    }

    openDashboardModal('modalLatihanForm');
  };

  // ==========================================
  // CRUD 5: EVALUASI MEMBACA
  // ==========================================
  function renderEvaluasiList(filter = '') {
    const container = document.getElementById('evaluasiCardsContainer');
    if (!container) return;

    const list = getStore('sibaca_crud_evaluasi', INITIAL_EVALUASI);
    const search = (filter || document.getElementById('evaluasiSearchInput')?.value || '').toLowerCase();

    const filtered = list.filter(item =>
      (item.judul_evaluasi || '').toLowerCase().includes(search) ||
      (item.tipe || '').toLowerCase().includes(search)
    );

    container.innerHTML = '';
    if (filtered.length === 0) {
      container.innerHTML = `
        <div class="col-12">
          <div class="crud-empty-state">
            <div class="crud-empty-icon"><i class="bi bi-clipboard2-check"></i></div>
            <h4 class="h5 fw-bold text-navy">Belum Ada Paket Evaluasi</h4>
            <p class="small text-muted mb-3">Buat paket tes evaluasi membaca baru.</p>
            <button type="button" class="btn btn-sm btn-primary rounded-pill px-3" onclick="openEvaluasiForm()">
              <i class="bi bi-plus-lg me-1"></i> Tambah Paket Evaluasi
            </button>
          </div>
        </div>
      `;
      return;
    }

    filtered.forEach(item => {
      const col = document.createElement('div');
      col.className = 'col-lg-6 mb-3';
      col.innerHTML = `
        <div class="crud-item-card">
          <div>
            <div class="d-flex justify-content-between align-items-start mb-2">
              <span class="crud-category-badge purple">${esc(item.tipe)}</span>
              <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill">Skor: ${esc(item.skor_tertinggi)}/100</span>
            </div>
            <h4 class="fs-6 fw-bold text-navy mb-2">${esc(item.judul_evaluasi)}</h4>
            <div class="small text-muted mb-3">
              <i class="bi bi-list-check me-1"></i>${esc(item.jumlah_soal)} Butir Soal &bull; <i class="bi bi-stopwatch me-1"></i>${esc(item.durasi_menit)} Menit &bull; Status: <strong>${esc(item.status_kelulusan)}</strong>
            </div>
          </div>
          <div class="d-flex align-items-center justify-content-between pt-2 border-top">
            <a href="evaluasi.html" class="btn btn-sm btn-outline-primary rounded-pill px-3">
              <i class="bi bi-play-circle me-1"></i> Buka Evaluasi
            </a>
            <div class="d-flex gap-1">
              <button type="button" class="btn-action-icon edit" data-crud-action="edit" data-module="evaluasi" data-id="${esc(item.id)}" title="Edit Evaluasi">
                <i class="bi bi-pencil-fill"></i>
              </button>
              <button type="button" class="btn-action-icon delete" data-crud-action="delete" data-module="evaluasi" data-id="${esc(item.id)}" data-label="${esc(item.judul_evaluasi)}" title="Hapus Evaluasi">
                <i class="bi bi-trash-fill"></i>
              </button>
            </div>
          </div>
        </div>
      `;
      container.appendChild(col);
    });
  }

  window.openEvaluasiForm = function (id = null) {
    const form = document.getElementById('formEvaluasiCrud');
    form.reset();

    if (id !== null && id !== undefined) {
      const list = getStore('sibaca_crud_evaluasi', INITIAL_EVALUASI);
      const item = list.find(e => String(e.id) === String(id));
      if (item) {
        document.getElementById('evaluasi_id').value = item.id;
        document.getElementById('evaluasi_judul').value = item.judul_evaluasi;
        document.getElementById('evaluasi_tipe').value = item.tipe;
        document.getElementById('evaluasi_jumlah_soal').value = item.jumlah_soal;
        document.getElementById('evaluasi_durasi').value = item.durasi_menit;
        document.getElementById('evaluasi_skor').value = item.skor_tertinggi;
        document.getElementById('evaluasi_status').value = item.status_kelulusan;
        document.getElementById('modalEvaluasiFormTitle').textContent = 'Edit Paket Evaluasi';
      }
    } else {
      document.getElementById('evaluasi_id').value = '';
      document.getElementById('modalEvaluasiFormTitle').textContent = 'Tambah Paket Evaluasi Baru';
    }

    openDashboardModal('modalEvaluasiForm');
  };

  // ==========================================
  // CRUD 6: REFLEKSI DIRI SISWA
  // ==========================================
  function renderRefleksiList(filter = '') {
    const container = document.getElementById('refleksiCardsContainer');
    if (!container) return;

    const list = getStore('sibaca_crud_refleksi', INITIAL_REFLEKSI);
    const search = (filter || document.getElementById('refleksiSearchInput')?.value || '').toLowerCase();

    const filtered = list.filter(item =>
      (item.topik_refleksi || '').toLowerCase().includes(search) ||
      (item.hal_dipahami || '').toLowerCase().includes(search)
    );

    container.innerHTML = '';
    if (filtered.length === 0) {
      container.innerHTML = `
        <div class="col-12">
          <div class="crud-empty-state">
            <div class="crud-empty-icon"><i class="bi bi-emoji-smile"></i></div>
            <h4 class="h5 fw-bold text-navy">Jurnal Refleksi Kosong</h4>
            <p class="small text-muted mb-3">Tuliskan pengalaman belajarmu hari ini.</p>
            <button type="button" class="btn btn-sm btn-primary rounded-pill px-3" onclick="openRefleksiForm()">
              <i class="bi bi-plus-lg me-1"></i> Tulis Refleksi Baru
            </button>
          </div>
        </div>
      `;
      return;
    }

    filtered.forEach(item => {
      const col = document.createElement('div');
      col.className = 'col-lg-6 mb-3';
      col.innerHTML = `
        <div class="crud-item-card">
          <div>
            <div class="d-flex justify-content-between align-items-start mb-2">
              <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle rounded-pill">
                ${esc(item.emotikon_perasaan)}
              </span>
              <span class="small text-muted">${esc(item.tanggal)}</span>
            </div>
            <h4 class="fs-6 fw-bold text-navy mb-2">${esc(item.topik_refleksi)}</h4>
            <div class="p-2 bg-light rounded-3 small text-secondary mb-2">
              <strong>Paham:</strong> "${esc(item.hal_dipahami)}"
            </div>
            <div class="small text-muted mb-3">
              <i class="bi bi-star-fill text-warning me-1"></i>${esc(item.tingkat_pemahaman)}
            </div>
          </div>
          <div class="d-flex align-items-center justify-content-between pt-2 border-top">
            <button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-3" data-crud-action="detail" data-module="refleksi" data-id="${esc(item.id)}">
              <i class="bi bi-journal-text me-1"></i> Baca Lengkap
            </button>
            <div class="d-flex gap-1">
              <button type="button" class="btn-action-icon edit" data-crud-action="edit" data-module="refleksi" data-id="${esc(item.id)}" title="Edit Refleksi">
                <i class="bi bi-pencil-fill"></i>
              </button>
              <button type="button" class="btn-action-icon delete" data-crud-action="delete" data-module="refleksi" data-id="${esc(item.id)}" data-label="${esc(item.topik_refleksi)}" title="Hapus Refleksi">
                <i class="bi bi-trash-fill"></i>
              </button>
            </div>
          </div>
        </div>
      `;
      container.appendChild(col);
    });
  }

  window.openRefleksiDetail = function (id) {
    const list = getStore('sibaca_crud_refleksi', INITIAL_REFLEKSI);
    const item = list.find(r => String(r.id) === String(id));
    if (!item) return;

    document.getElementById('refleksiDetailTitle').textContent = item.topik_refleksi;
    document.getElementById('refleksiDetailFeeling').textContent = item.emotikon_perasaan;
    document.getElementById('refleksiDetailLevel').textContent = item.tingkat_pemahaman;
    document.getElementById('refleksiDetailUnderstood').textContent = item.hal_dipahami;
    document.getElementById('refleksiDetailObstacle').textContent = item.kendala_dihadapi;
    document.getElementById('refleksiDetailPlan').textContent = item.rencana_perbaikan;

    openDashboardModal('modalRefleksiDetail');
  };

  window.openRefleksiForm = function (id = null) {
    const form = document.getElementById('formRefleksiCrud');
    form.reset();

    if (id !== null && id !== undefined) {
      const list = getStore('sibaca_crud_refleksi', INITIAL_REFLEKSI);
      const item = list.find(r => String(r.id) === String(id));
      if (item) {
        document.getElementById('refleksi_id').value = item.id;
        document.getElementById('refleksi_topik').value = item.topik_refleksi;
        document.getElementById('refleksi_perasaan').value = item.emotikon_perasaan;
        document.getElementById('refleksi_pemahaman').value = item.tingkat_pemahaman;
        document.getElementById('refleksi_dipahami').value = item.hal_dipahami;
        document.getElementById('refleksi_kendala').value = item.kendala_dihadapi;
        document.getElementById('refleksi_rencana').value = item.rencana_perbaikan;
        document.getElementById('modalRefleksiFormTitle').textContent = 'Edit Catatan Refleksi';
      }
    } else {
      document.getElementById('refleksi_id').value = '';
      document.getElementById('modalRefleksiFormTitle').textContent = 'Tulis Refleksi Belajar Baru';
    }

    openDashboardModal('modalRefleksiForm');
  };

  // ==========================================
  // CRUD 7: GAME PETUALANGAN (QUEST SEKOLAH)
  // ==========================================
  function renderGameList(filter = '') {
    const container = document.getElementById('gameCardsContainer');
    if (!container) return;

    const list = getStore('sibaca_crud_game', INITIAL_GAME);
    const advState = getStore('sibaca_real_life_adventure_v2', null);
    const search = (filter || document.getElementById('gameSearchInput')?.value || '').toLowerCase();

    const filtered = list.filter(item =>
      (item.title || '').toLowerCase().includes(search) ||
      (item.location || '').toLowerCase().includes(search)
    );

    container.innerHTML = '';
    filtered.forEach(item => {
      const syncedStatus = advState?.levels?.[item.levelNumber]?.status || item.status;
      let statusBadge = '<span class="badge bg-light text-muted border rounded-pill">Terkunci</span>';
      if (syncedStatus === 'completed') statusBadge = '<span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill">Selesai 🏆</span>';
      else if (syncedStatus === 'submitted') statusBadge = '<span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill">Terkirim</span>';
      else if (syncedStatus === 'available') statusBadge = '<span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill">Tersedia</span>';
      else if (syncedStatus === 'in_progress') statusBadge = '<span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle rounded-pill">Investigasi</span>';

      const col = document.createElement('div');
      col.className = 'col-lg-6 mb-3';
      col.innerHTML = `
        <div class="crud-item-card">
          <div>
            <div class="d-flex justify-content-between align-items-start mb-2">
              <span class="badge bg-primary text-white rounded-pill px-3 py-1">Level ${esc(item.levelNumber)}</span>
              ${statusBadge}
            </div>
            <h4 class="fs-6 fw-bold text-navy mb-2">${esc(item.title)}</h4>
            <div class="small text-muted mb-3">
              <i class="bi bi-geo-alt-fill text-danger me-1"></i>Lokasi: <strong>${esc(item.location)}</strong> &bull; Tingkat: ${esc(item.difficulty)} &bull; Hadiah: <strong>+${esc(item.rewardXP)} XP</strong>
            </div>
          </div>
          <div class="d-flex align-items-center justify-content-between pt-2 border-top">
            <a href="game.html" class="btn btn-sm btn-sibaca-yellow px-3 py-1">
              <span>Mainkan di Peta</span> <i class="bi bi-compass ms-1"></i>
            </a>
            <div class="d-flex gap-1">
              <button type="button" class="btn-action-icon edit" data-crud-action="edit" data-module="game" data-id="${esc(item.id)}" title="Edit Misi">
                <i class="bi bi-pencil-fill"></i>
              </button>
              <button type="button" class="btn-action-icon delete" data-crud-action="delete" data-module="game" data-id="${esc(item.id)}" data-label="${esc(item.title)}" title="Hapus Misi">
                <i class="bi bi-trash-fill"></i>
              </button>
            </div>
          </div>
        </div>
      `;
      container.appendChild(col);
    });
  }

  window.openGameForm = function (id = null) {
    const form = document.getElementById('formGameCrud');
    form.reset();

    if (id !== null && id !== undefined) {
      const list = getStore('sibaca_crud_game', INITIAL_GAME);
      const item = list.find(g => String(g.id) === String(id));
      if (item) {
        document.getElementById('game_id').value = item.id;
        document.getElementById('game_level').value = item.levelNumber;
        document.getElementById('game_title').value = item.title;
        document.getElementById('game_location').value = item.location;
        document.getElementById('game_difficulty').value = item.difficulty;
        document.getElementById('game_xp').value = item.rewardXP;
        document.getElementById('game_status').value = item.status;
        document.getElementById('modalGameFormTitle').textContent = 'Edit Quest Petualangan';
      }
    } else {
      document.getElementById('game_id').value = '';
      document.getElementById('modalGameFormTitle').textContent = 'Tambah Quest Baru';
    }

    openDashboardModal('modalGameForm');
  };

  // ==========================================
  // CRUD 8: PRESTASI & LENCANA
  // ==========================================
  function renderPrestasiList() {
    const container = document.getElementById('prestasiCardsContainer');
    if (!container) return;

    const list = getStore('sibaca_crud_prestasi', INITIAL_PRESTASI);
    container.innerHTML = '';

    list.forEach(item => {
      const isUnlocked = item.status === 'Terbuka';
      const col = document.createElement('div');
      col.className = 'col-lg-3 col-md-6 mb-3';
      col.innerHTML = `
        <div class="crud-item-card text-center ${isUnlocked ? '' : 'opacity-75'}">
          <div class="d-flex justify-content-between align-items-center mb-2">
            <span class="badge ${isUnlocked ? 'bg-success-subtle text-success' : 'bg-light text-muted'} border rounded-pill small">${esc(item.status)}</span>
            <div class="dropdown">
              <button class="btn btn-sm btn-link text-muted p-0" type="button" data-bs-toggle="dropdown" aria-label="Menu aksi lencana">
                <i class="bi bi-three-dots-vertical"></i>
              </button>
              <ul class="dropdown-menu dropdown-menu-end shadow-sm border small">
                <li><button type="button" class="dropdown-item" data-crud-action="edit" data-module="prestasi" data-id="${esc(item.id)}"><i class="bi bi-pencil me-2"></i>Edit</button></li>
                <li><button type="button" class="dropdown-item text-danger" data-crud-action="delete" data-module="prestasi" data-id="${esc(item.id)}" data-label="${esc(item.nama_lencana)}"><i class="bi bi-trash me-2"></i>Hapus</button></li>
              </ul>
            </div>
          </div>
          <div class="badge-mini-icon-disc mx-auto mb-2" style="background-color: ${isUnlocked ? safeHexColor(item.color, '#2563eb') : '#cbd5e1'}; width:50px; height:50px; font-size:1.5rem;">
            <i class="bi ${safeBiIcon(item.icon, 'bi-award-fill')}"></i>
          </div>
          <h4 class="fs-6 fw-bold text-navy mb-1">${esc(item.nama_lencana)}</h4>
          <div class="small text-muted mb-2">${esc(item.kategori)}</div>
          <div class="small fw-bold text-primary mt-auto">+${esc(item.xp_reward)} XP</div>
        </div>
      `;
      container.appendChild(col);
    });
  }

  window.openPrestasiForm = function (id = null) {
    const form = document.getElementById('formPrestasiCrud');
    form.reset();

    if (id !== null && id !== undefined) {
      const list = getStore('sibaca_crud_prestasi', INITIAL_PRESTASI);
      const item = list.find(p => String(p.id) === String(id));
      if (item) {
        document.getElementById('prestasi_id').value = item.id;
        document.getElementById('prestasi_nama').value = item.nama_lencana;
        document.getElementById('prestasi_kategori').value = item.kategori;
        document.getElementById('prestasi_xp').value = item.xp_reward;
        document.getElementById('prestasi_icon').value = item.icon;
        document.getElementById('prestasi_status').value = item.status;
        document.getElementById('modalPrestasiFormTitle').textContent = 'Edit Data Lencana';
      }
    } else {
      document.getElementById('prestasi_id').value = '';
      document.getElementById('modalPrestasiFormTitle').textContent = 'Tambah Lencana Prestasi Baru';
    }

    openDashboardModal('modalPrestasiForm');
  };

  function initCrudDelegatedActions() {
    document.addEventListener('click', (e) => {
      const target = e.target.closest('[data-crud-action]');
      if (!target) return;

      const action = target.getAttribute('data-crud-action');
      const moduleKey = target.getAttribute('data-module');
      const id = target.getAttribute('data-id');
      const label = target.getAttribute('data-label') || 'Item';

      if (action === 'detail') {
        if (moduleKey === 'materi') window.openMateriDetail(id);
        else if (moduleKey === 'sq3r') window.openSq3rDetail(id);
        else if (moduleKey === 'elkpd') window.openElkpdDetail(id);
        else if (moduleKey === 'refleksi') window.openRefleksiDetail(id);
      } else if (action === 'test' && moduleKey === 'latihan') {
        window.testLatihanQuestion(id);
      } else if (action === 'edit') {
        if (moduleKey === 'materi') window.openMateriForm(id);
        else if (moduleKey === 'sq3r') window.openSq3rForm(id);
        else if (moduleKey === 'elkpd') window.openElkpdForm(id);
        else if (moduleKey === 'latihan') window.openLatihanForm(id);
        else if (moduleKey === 'evaluasi') window.openEvaluasiForm(id);
        else if (moduleKey === 'refleksi') window.openRefleksiForm(id);
        else if (moduleKey === 'game') window.openGameForm(id);
        else if (moduleKey === 'prestasi') window.openPrestasiForm(id);
      } else if (action === 'delete') {
        window.confirmDeleteItem(moduleKey, id, label);
      }
    });
  }

  // ==========================================
  // GENERAL FORM SUBMIT HANDLERS (SAVE / CREATE / UPDATE)
  // ==========================================
  function initAllCrudModules() {
    // 1. Submit Materi
    document.getElementById('formMateriCrud')?.addEventListener('submit', (e) => {
      e.preventDefault();
      const id = document.getElementById('materi_id').value;
      const judul = document.getElementById('materi_judul').value.trim();
      const kategori = document.getElementById('materi_kategori').value;
      const deskripsi = document.getElementById('materi_deskripsi').value.trim();
      const isi_materi = document.getElementById('materi_isi').value.trim();
      const estimasi_baca = document.getElementById('materi_estimasi').value.trim();

      let list = getStore('sibaca_crud_materi', INITIAL_MATERI);
      if (id) {
        list = list.map(m => String(m.id) === String(id) ? { ...m, judul, kategori, deskripsi, isi_materi, estimasi_baca } : m);
        window.SIBACA?.showSibacaToast('Materi Diperbarui', `Materi "${judul}" berhasil diubah.`, 'success');
      } else {
        const newId = Date.now();
        list.unshift({ id: newId, judul, kategori, deskripsi, isi_materi, estimasi_baca, badge_color: 'blue' });
        window.SIBACA?.showSibacaToast('Materi Ditambahkan', `Materi "${judul}" berhasil ditambahkan ke daftar.`, 'success');
      }
      setStore('sibaca_crud_materi', list);
      initDashboardData();
      renderMateriList();
      closeModal('modalMateriForm');
    });

    // 2. Submit SQ3R
    document.getElementById('formSq3rCrud')?.addEventListener('submit', (e) => {
      e.preventDefault();
      const id = document.getElementById('sq3r_id').value;
      const judul_teks = document.getElementById('sq3r_judul_teks').value.trim();
      const survey_note = document.getElementById('sq3r_survey').value.trim();
      const question_note = document.getElementById('sq3r_question').value.trim();
      const read_note = document.getElementById('sq3r_read').value.trim();
      const recite_note = document.getElementById('sq3r_recite').value.trim();
      const review_note = document.getElementById('sq3r_review').value.trim();

      let list = getStore('sibaca_crud_sq3r', INITIAL_SQ3R);
      if (id) {
        list = list.map(s => String(s.id) === String(id) ? { ...s, judul_teks, survey_note, question_note, read_note, recite_note, review_note } : s);
        window.SIBACA?.showSibacaToast('SQ3R Diperbarui', `Catatan SQ3R "${judul_teks}" berhasil diperbarui.`, 'success');
      } else {
        const newId = Date.now();
        list.unshift({ id: newId, judul_teks, survey_note, question_note, read_note, recite_note, review_note, status: 'Selesai', tanggal: 'Hari Ini' });
        window.SIBACA?.showSibacaToast('SQ3R Ditambahkan', `Catatan SQ3R baru berhasil disimpan.`, 'success');
      }
      setStore('sibaca_crud_sq3r', list);
      initDashboardData();
      renderSq3rList();
      closeModal('modalSq3rForm');
    });

    // 3. Submit E-LKPD
    document.getElementById('formElkpdCrud')?.addEventListener('submit', (e) => {
      e.preventDefault();
      const id = document.getElementById('elkpd_id').value;
      const judul_lkpd = document.getElementById('elkpd_judul').value.trim();
      const topik = document.getElementById('elkpd_topik').value.trim();
      const tujuan = document.getElementById('elkpd_tujuan').value.trim();
      const instruksi = document.getElementById('elkpd_instruksi').value.trim();
      const status_pengerjaan = document.getElementById('elkpd_status').value;

      let list = getStore('sibaca_crud_elkpd', INITIAL_ELKPD);
      if (id) {
        list = list.map(l => String(l.id) === String(id) ? { ...l, judul_lkpd, topik, tujuan, instruksi, status_pengerjaan } : l);
        window.SIBACA?.showSibacaToast('LKPD Diperbarui', `E-LKPD "${judul_lkpd}" berhasil disimpan.`, 'success');
      } else {
        const newId = Date.now();
        list.unshift({ id: newId, judul_lkpd, topik, tujuan, instruksi, skor_maks: 100, status_pengerjaan, tanggal: 'Hari Ini' });
        window.SIBACA?.showSibacaToast('LKPD Ditambahkan', `E-LKPD baru berhasil dibuat.`, 'success');
      }
      setStore('sibaca_crud_elkpd', list);
      initDashboardData();
      renderElkpdList();
      closeModal('modalElkpdForm');
    });

    // 4. Submit Latihan
    document.getElementById('formLatihanCrud')?.addEventListener('submit', (e) => {
      e.preventDefault();
      const id = document.getElementById('latihan_id').value;
      const pertanyaan = document.getElementById('latihan_pertanyaan').value.trim();
      const kategori = document.getElementById('latihan_kategori').value.trim();
      const opsi_a = document.getElementById('latihan_opsi_a').value.trim();
      const opsi_b = document.getElementById('latihan_opsi_b').value.trim();
      const opsi_c = document.getElementById('latihan_opsi_c').value.trim();
      const opsi_d = document.getElementById('latihan_opsi_d').value.trim();
      const kunci_jawaban = document.getElementById('latihan_kunci').value;
      const pembahasan = document.getElementById('latihan_pembahasan').value.trim();

      let list = getStore('sibaca_crud_latihan', INITIAL_LATIHAN);
      if (id) {
        list = list.map(q => String(q.id) === String(id) ? { ...q, pertanyaan, kategori, opsi_a, opsi_b, opsi_c, opsi_d, kunci_jawaban, pembahasan } : q);
        window.SIBACA?.showSibacaToast('Soal Diperbarui', 'Butir soal berhasil diperbarui.', 'success');
      } else {
        const newId = Date.now();
        list.push({ id: newId, pertanyaan, kategori, opsi_a, opsi_b, opsi_c, opsi_d, kunci_jawaban, pembahasan });
        window.SIBACA?.showSibacaToast('Soal Ditambahkan', 'Butir soal baru berhasil ditambahkan ke bank soal.', 'success');
      }
      setStore('sibaca_crud_latihan', list);
      initDashboardData();
      renderLatihanList();
      closeModal('modalLatihanForm');
    });

    // 5. Submit Evaluasi
    document.getElementById('formEvaluasiCrud')?.addEventListener('submit', (e) => {
      e.preventDefault();
      const id = document.getElementById('evaluasi_id').value;
      const judul_evaluasi = document.getElementById('evaluasi_judul').value.trim();
      const tipe = document.getElementById('evaluasi_tipe').value.trim();
      const jumlah_soal = parseInt(document.getElementById('evaluasi_jumlah_soal').value, 10) || 10;
      const durasi_menit = parseInt(document.getElementById('evaluasi_durasi').value, 10) || 30;
      const skor_tertinggi = parseInt(document.getElementById('evaluasi_skor').value, 10) || 0;
      const status_kelulusan = document.getElementById('evaluasi_status').value;

      let list = getStore('sibaca_crud_evaluasi', INITIAL_EVALUASI);
      if (id) {
        list = list.map(ev => String(ev.id) === String(id) ? { ...ev, judul_evaluasi, tipe, jumlah_soal, durasi_menit, skor_tertinggi, status_kelulusan } : ev);
        window.SIBACA?.showSibacaToast('Evaluasi Diperbarui', `Paket evaluasi "${judul_evaluasi}" berhasil diperbarui.`, 'success');
      } else {
        const newId = Date.now();
        list.unshift({ id: newId, judul_evaluasi, tipe, jumlah_soal, durasi_menit, skor_tertinggi, status_kelulusan, tanggal: 'Hari Ini' });
        window.SIBACA?.showSibacaToast('Evaluasi Ditambahkan', `Paket evaluasi baru berhasil dibuat.`, 'success');
      }
      setStore('sibaca_crud_evaluasi', list);
      initDashboardData();
      renderEvaluasiList();
      closeModal('modalEvaluasiForm');
    });

    // 6. Submit Refleksi
    document.getElementById('formRefleksiCrud')?.addEventListener('submit', (e) => {
      e.preventDefault();
      const id = document.getElementById('refleksi_id').value;
      const topik_refleksi = document.getElementById('refleksi_topik').value.trim();
      const emotikon_perasaan = document.getElementById('refleksi_perasaan').value;
      const tingkat_pemahaman = document.getElementById('refleksi_pemahaman').value;
      const hal_dipahami = document.getElementById('refleksi_dipahami').value.trim();
      const kendala_dihadapi = document.getElementById('refleksi_kendala').value.trim();
      const rencana_perbaikan = document.getElementById('refleksi_rencana').value.trim();

      let list = getStore('sibaca_crud_refleksi', INITIAL_REFLEKSI);
      if (id) {
        list = list.map(r => String(r.id) === String(id) ? { ...r, topik_refleksi, emotikon_perasaan, tingkat_pemahaman, hal_dipahami, kendala_dihadapi, rencana_perbaikan } : r);
        window.SIBACA?.showSibacaToast('Refleksi Diperbarui', 'Catatan refleksi belajar berhasil disimpan.', 'success');
      } else {
        const newId = Date.now();
        list.unshift({ id: newId, topik_refleksi, emotikon_perasaan, tingkat_pemahaman, hal_dipahami, kendala_dihadapi, rencana_perbaikan, tanggal: 'Hari Ini' });
        window.SIBACA?.showSibacaToast('Refleksi Disimpan', 'Catatan refleksi harian berhasil ditambahkan.', 'success');
      }
      setStore('sibaca_crud_refleksi', list);
      initDashboardData();
      renderRefleksiList();
      closeModal('modalRefleksiForm');
    });

    // 7. Submit Game Quest
    document.getElementById('formGameCrud')?.addEventListener('submit', (e) => {
      e.preventDefault();
      const id = document.getElementById('game_id').value;
      const levelNumber = parseInt(document.getElementById('game_level').value, 10) || 1;
      const title = document.getElementById('game_title').value.trim();
      const location = document.getElementById('game_location').value.trim();
      const difficulty = document.getElementById('game_difficulty').value;
      const rewardXP = parseInt(document.getElementById('game_xp').value, 10) || 100;
      const status = document.getElementById('game_status').value;

      let list = getStore('sibaca_crud_game', INITIAL_GAME);
      if (id) {
        list = list.map(g => String(g.id) === String(id) ? { ...g, levelNumber, title, location, difficulty, rewardXP, status } : g);
        window.SIBACA?.showSibacaToast('Quest Diperbarui', `Misi Level ${levelNumber} berhasil diperbarui.`, 'success');
      } else {
        const newId = Date.now();
        list.push({ id: newId, levelNumber, title, location, difficulty, rewardXP, status });
        window.SIBACA?.showSibacaToast('Quest Ditambahkan', `Misi baru "${title}" berhasil ditambahkan.`, 'success');
      }
      setStore('sibaca_crud_game', list);
      initDashboardData();
      renderGameList();
      closeModal('modalGameForm');
    });

    // 8. Submit Prestasi
    document.getElementById('formPrestasiCrud')?.addEventListener('submit', (e) => {
      e.preventDefault();
      const id = document.getElementById('prestasi_id').value;
      const nama_lencana = document.getElementById('prestasi_nama').value.trim();
      const kategori = document.getElementById('prestasi_kategori').value.trim();
      const xp_reward = parseInt(document.getElementById('prestasi_xp').value, 10) || 100;
      const icon = document.getElementById('prestasi_icon').value;
      const status = document.getElementById('prestasi_status').value;

      let list = getStore('sibaca_crud_prestasi', INITIAL_PRESTASI);
      if (id) {
        list = list.map(p => String(p.id) === String(id) ? { ...p, nama_lencana, kategori, xp_reward, icon, status } : p);
        window.SIBACA?.showSibacaToast('Prestasi Diperbarui', `Lencana "${nama_lencana}" berhasil diperbarui.`, 'success');
      } else {
        const newId = Date.now();
        list.push({ id: newId, nama_lencana, kategori, xp_reward, icon, color: '#2563eb', status, tanggal_raih: status === 'Terbuka' ? 'Hari Ini' : '-' });
        window.SIBACA?.showSibacaToast('Prestasi Ditambahkan', `Lencana baru berhasil dibuat.`, 'success');
      }
      setStore('sibaca_crud_prestasi', list);
      initDashboardData();
      renderPrestasiList();
      closeModal('modalPrestasiForm');
    });

    // Hook search inputs for instant filtering
    ['materi', 'sq3r', 'elkpd', 'latihan', 'evaluasi', 'refleksi', 'game'].forEach(mod => {
      document.getElementById(`${mod}SearchInput`)?.addEventListener('input', (e) => {
        refreshCurrentViewData(mod);
      });
    });
  }

  // ==========================================
  // DELETE & RESET CONFIRMATION HANDLER
  // ==========================================
  window.confirmDeleteItem = function (moduleKey, id, itemLabel) {
    pendingDeleteAction = { moduleKey, id };
    const titleEl = document.getElementById('modalDeleteConfirmTitle');
    const nameEl = document.getElementById('deleteConfirmItemName');
    const btnEl = document.getElementById('btnExecuteDeleteConfirm');
    if (titleEl) titleEl.textContent = 'Hapus Item Ini?';
    if (nameEl) nameEl.textContent = `"${itemLabel}"`;
    if (btnEl) btnEl.innerHTML = '<i class="bi bi-trash-fill me-1"></i> Ya, Hapus Data';
    openDashboardModal('modalDeleteConfirm');
  };

  document.getElementById('btnExecuteDeleteConfirm')?.addEventListener('click', () => {
    if (!pendingDeleteAction) return;
    const { moduleKey, id } = pendingDeleteAction;

    if (moduleKey === '__RESET_ALL__') {
      [
        'sibaca_crud_materi',
        'sibaca_crud_sq3r',
        'sibaca_crud_elkpd',
        'sibaca_crud_latihan',
        'sibaca_crud_evaluasi',
        'sibaca_crud_refleksi',
        'sibaca_crud_game',
        'sibaca_crud_prestasi'
      ].forEach(k => localStorage.removeItem(k));
      initLocalStores();
      initDashboardData();
      refreshCurrentViewData(activeDashboardView);
      window.SIBACA?.showSibacaToast('Data Direset', 'Seluruh data demo berhasil dikembalikan ke standar awal.', 'success');
      closeModal('modalDeleteConfirm');
      pendingDeleteAction = null;
      return;
    }

    const storeKeys = {
      materi: 'sibaca_crud_materi',
      sq3r: 'sibaca_crud_sq3r',
      elkpd: 'sibaca_crud_elkpd',
      latihan: 'sibaca_crud_latihan',
      evaluasi: 'sibaca_crud_evaluasi',
      refleksi: 'sibaca_crud_refleksi',
      game: 'sibaca_crud_game',
      prestasi: 'sibaca_crud_prestasi'
    };

    const sKey = storeKeys[moduleKey];
    if (sKey) {
      let list = getStore(sKey, []);
      list = list.filter(item => String(item.id) !== String(id));
      setStore(sKey, list);
      initDashboardData();
      refreshCurrentViewData(moduleKey);
      window.SIBACA?.showSibacaToast('Item Dihapus', 'Data berhasil dihapus dari daftar.', 'info');
    }

    closeModal('modalDeleteConfirm');
    pendingDeleteAction = null;
  });

  // Reset Semua Data Demo ke Default (via Modal Bootstrap, tanpa confirm())
  window.resetAllDashboardCrudData = function () {
    pendingDeleteAction = { moduleKey: '__RESET_ALL__', id: null };
    const titleEl = document.getElementById('modalDeleteConfirmTitle');
    const nameEl = document.getElementById('deleteConfirmItemName');
    const btnEl = document.getElementById('btnExecuteDeleteConfirm');
    if (titleEl) titleEl.textContent = 'Reset Seluruh Data CRUD?';
    if (nameEl) nameEl.textContent = 'seluruh Materi, SQ3R, E-LKPD, Latihan, Evaluasi, Refleksi, dan Game ke data bawaan SIBACA';
    if (btnEl) btnEl.innerHTML = '<i class="bi bi-arrow-counterclockwise me-1"></i> Ya, Reset Semua';
    openDashboardModal('modalDeleteConfirm');
  };

  // Export Data JSON Demo
  window.exportDashboardCrudData = function () {
    const backup = {
      materi: getStore('sibaca_crud_materi', []),
      sq3r: getStore('sibaca_crud_sq3r', []),
      elkpd: getStore('sibaca_crud_elkpd', []),
      latihan: getStore('sibaca_crud_latihan', []),
      evaluasi: getStore('sibaca_crud_evaluasi', []),
      refleksi: getStore('sibaca_crud_refleksi', []),
      game: getStore('sibaca_crud_game', []),
      prestasi: getStore('sibaca_crud_prestasi', [])
    };

    const blob = new Blob([JSON.stringify(backup, null, 2)], { type: 'application/json' });
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = `sibaca-backup-dashboard-${new Date().toISOString().slice(0, 10)}.json`;
    a.click();
    URL.revokeObjectURL(url);
    window.SIBACA?.showSibacaToast('Data Diekspor', 'File JSON cadangan berhasil diunduh.', 'success');
  };

  // ==========================================
  // MODAL & VIEW PENGATURAN BELAJAR
  // ==========================================
  function initSettingsModal() {
    const settingsForm = document.getElementById('formSettingsStudent');
    const settingsViewForm = document.getElementById('formSettingsStudentInView');
    const nameInput = document.getElementById('settingStudentNameInput');
    const viewNameInput = document.getElementById('settingStudentNameViewInput');

    const demoProfile = window.SIBACA?.getDemoProfile ? window.SIBACA.getDemoProfile() : null;
    const currentName = localStorage.getItem('sibaca_student_name') || demoProfile?.nama || 'Rafi Muhamad';
    if (nameInput) nameInput.value = currentName;
    if (viewNameInput) viewNameInput.value = currentName;

    // Two-way sync between settings modal input & settings view input
    if (nameInput && viewNameInput) {
      nameInput.addEventListener('input', () => { viewNameInput.value = nameInput.value; });
      viewNameInput.addEventListener('input', () => { nameInput.value = viewNameInput.value; });
    }

    const currentFontSize = localStorage.getItem('sibaca_font_pref') || 'normal';
    const fontRadio = document.querySelector(`input[name="setting_font_size"][value="${currentFontSize}"]`);
    if (fontRadio) fontRadio.checked = true;
    applyFontSizePreference(currentFontSize);

    function saveSettingsFromInputs(sourceNameValue, closeSettingsModal) {
      const newName = (sourceNameValue || '').trim();
      if (!newName) {
        window.SIBACA?.showSibacaToast('Nama Kosong', 'Silakan masukkan nama panggilan siswa terlebih dahulu.', 'warning');
        return;
      }

      if (window.SIBACA?.setDemoProfile) {
        window.SIBACA.setDemoProfile({ nama: newName });
      } else {
        localStorage.setItem('sibaca_student_name', newName);
      }
      updateStudentNameDisplay(newName);

      const selectedFont = document.querySelector('input[name="setting_font_size"]:checked');
      if (selectedFont) {
        localStorage.setItem('sibaca_font_pref', selectedFont.value);
        applyFontSizePreference(selectedFont.value);
      }

      if (closeSettingsModal) closeModal('modalPengaturanBelajar');
      window.SIBACA?.playSuccessChime?.();
      window.SIBACA?.showSibacaToast('Pengaturan Disimpan', 'Preferensi belajar siswa berhasil diperbarui.', 'success');
    }

    if (settingsForm) {
      settingsForm.addEventListener('submit', (e) => {
        e.preventDefault();
        saveSettingsFromInputs(nameInput?.value, true);
      });
    }

    if (settingsViewForm) {
      settingsViewForm.addEventListener('submit', (e) => {
        e.preventDefault();
        saveSettingsFromInputs(viewNameInput?.value, false);
      });
    }

    document.getElementById('btnViewFontNormal')?.addEventListener('click', () => {
      localStorage.setItem('sibaca_font_pref', 'normal');
      applyFontSizePreference('normal');
      const r = document.getElementById('fontNormal');
      if (r) r.checked = true;
      window.SIBACA?.showSibacaToast('Ukuran Font', 'Teks diatur ke ukuran Normal.', 'info');
    });

    document.getElementById('btnViewFontLarge')?.addEventListener('click', () => {
      localStorage.setItem('sibaca_font_pref', 'large');
      applyFontSizePreference('large');
      const r = document.getElementById('fontLarge');
      if (r) r.checked = true;
      window.SIBACA?.showSibacaToast('Ukuran Font', 'Teks diatur ke ukuran Lebih Besar.', 'info');
    });

    const btnTestVoice = document.getElementById('btnTestSpeechVoice');
    const btnViewTestVoice = document.getElementById('btnViewTestVoice');
    const triggerSpeechTest = (e) => {
      const text = 'Halo Detektif SIBACA! Suara panduan membaca teks informasi siap membantumu belajar.';
      const btn = e?.currentTarget || null;
      if (window.SIBACA?.speakText) {
        window.SIBACA.speakText(text, btn, null);
      } else if ('speechSynthesis' in window) {
        window.speechSynthesis.cancel();
        const utterance = new SpeechSynthesisUtterance(text);
        utterance.lang = 'id-ID';
        utterance.rate = 0.95;
        window.speechSynthesis.speak(utterance);
      } else {
        window.SIBACA?.showSibacaToast('Peramban Tidak Mendukung', 'Fitur Text-to-Speech tidak didukung pada peramban ini.', 'warning');
      }
    };
    btnTestVoice?.addEventListener('click', triggerSpeechTest);
    btnViewTestVoice?.addEventListener('click', triggerSpeechTest);
  }

  function applyFontSizePreference(size) {
    document.body.classList.toggle('font-large-body', size === 'large');
    if (size === 'large') {
      document.body.style.fontSize = '1.1rem';
    } else if (size === 'small') {
      document.body.style.fontSize = '0.95rem';
    } else {
      document.body.style.fontSize = '';
    }
  }

  // ==========================================
  // SISTEM NOTIFIKASI
  // ==========================================
  function initNotificationSystem() {
    const btnMarkRead = document.getElementById('btnMarkAllNotificationsRead');
    if (btnMarkRead) {
      btnMarkRead.addEventListener('click', () => {
        const notifBadge = document.getElementById('topbarNotifBadge');
        if (notifBadge) notifBadge.classList.add('d-none');

        const notifItems = document.querySelectorAll('.notif-list-item');
        notifItems.forEach(item => {
          item.classList.remove('unread');
          item.classList.add('read');
        });

        window.SIBACA?.showSibacaToast('Notifikasi', 'Semua pemberitahuan telah ditandai sudah dibaca.', 'info');
      });
    }
  }

  // Modal Helpers
  window.openDashboardModal = function (modalId) {
    const modalEl = document.getElementById(modalId);
    if (modalEl) {
      const modal = bootstrap.Modal.getOrCreateInstance(modalEl);
      modal.show();
    }
  };

  function closeModal(modalId) {
    const modalEl = document.getElementById(modalId);
    if (modalEl) {
      const modal = bootstrap.Modal.getInstance(modalEl);
      if (modal) modal.hide();
    }
  }

})();
