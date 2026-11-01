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

  // ==========================================
  // SEED DATA DEFAULT UNTUK CRUD
  // ==========================================
  const INITIAL_MATERI = [
    {
      id: 1,
      judul: "Apa Itu Teks Informasi?",
      kategori: "Definisi & Konsep",
      deskripsi: "Mengenal teks yang memuat fakta nyata, tujuan edukatif, dan perbedaan dengan teks fiksi khayalan.",
      isi_materi: "Teks informasi adalah teks yang ditulis berdasarkan data, fakta empiris, dan peristiwa nyata yang benar-benar terjadi. Tujuannya adalah memberikan wawasan, pengetahuan baru, dan pemahaman ilmiah kepada pembaca tanpa adanya rekayasa fiktif.",
      estimasi_baca: "8 Menit",
      badge_color: "blue"
    },
    {
      id: 2,
      judul: "Struktur Teks Informasi: Mengapa Kita Harus Menghemat Air?",
      kategori: "Struktur Teks",
      deskripsi: "Membedah pernyataan umum, deretan penjelas kausalitas (sebab-akibat), dan interpretasi kesimpulan.",
      isi_materi: "Struktur teks informasi terdiri atas: 1) Pernyataan Umum (Pembuka topik pentingnya air), 2) Deretan Penjelas (Sebab kelangkaan air dan akibat pemborosan), dan 3) Interpretasi/Penutup (Ajakan nyata menghemat air di rumah dan sekolah).",
      estimasi_baca: "10 Menit",
      badge_color: "green"
    },
    {
      id: 3,
      judul: "Ciri-Ciri Kebahasaan Teks Informasi",
      kategori: "Kaidah Bahasa",
      deskripsi: "Mengidentifikasi kata denotatif, konjungsi kausalitas, istilah teknis sains, dan kalimat deklaratif fakta.",
      isi_materi: "Ciri bahasa teks informasi mencakup: penggunaan makna lugas (denotasi), kata hubung sebab-akibat (karena, sehingga, oleh sebab itu), istilah sains lingkungan (presipitasi, evaporasi, konservasi), dan verba aksi terukur.",
      estimasi_baca: "12 Menit",
      badge_color: "purple"
    },
    {
      id: 4,
      judul: "Contoh & Analisis Teks Konservasi Alam",
      kategori: "Analisis Kasus",
      deskripsi: "Membaca teks informasi faktual tentang reboisasi hutan sekolah dan menganalisis gagasan utamanya.",
      isi_materi: "Studi kasus reboisasi taman sekolah membuktikan bahwa penanaman pohon peneduh mampu menurunkan suhu lingkungan hingga 2 derajat Celsius dan menyerap air hujan secara optimal ke dalam tanah.",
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
      judul_lkpd: "LKPD 02: Membedakan Fakta dan Opini di Lingkungan Sekolah",
      topik: "Literasi Kritis",
      tujuan: "Siswa dapat membedakan kalimat fakta terverifikasi dan kalimat opini subjektif.",
      instruksi: "Tentukan 5 pernyataan pada poster kantin dan mading sekolah apakah termasuk fakta atau opini.",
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
    {
      id: 1,
      levelNumber: 1,
      title: "Benda yang Hilang",
      location: "Ruang Kelas",
      difficulty: "Mudah",
      rewardXP: 100,
      status: "completed"
    },
    {
      id: 2,
      levelNumber: 2,
      title: "Buku Misterius",
      location: "Perpustakaan",
      difficulty: "Mudah",
      rewardXP: 120,
      status: "completed"
    },
    {
      id: 3,
      levelNumber: 3,
      title: "Petunjuk Arah",
      location: "Koridor Mading",
      difficulty: "Sedang",
      rewardXP: 140,
      status: "completed"
    },
    {
      id: 4,
      levelNumber: 4,
      title: "Rahasia Taman",
      location: "Taman Botani Sekolah",
      difficulty: "Sedang",
      rewardXP: 160,
      status: "available"
    },
    {
      id: 5,
      levelNumber: 5,
      title: "Pesan Rahasia Kantin",
      location: "Kantin Sehat",
      difficulty: "Sedang",
      rewardXP: 180,
      status: "locked"
    }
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
      kategori: "Morfologi Botani",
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
  let activeDashboardView = 'overview'; // 'overview', 'materi', 'sq3r', 'elkpd', 'latihan', 'evaluasi', 'refleksi', 'game', 'prestasi', 'pengaturan'

  // Item deletion tracker
  let pendingDeleteAction = null;

  document.addEventListener('DOMContentLoaded', () => {
    initLocalStores();
    initViewRouter();
    initDashboardData();
    initTipRotator();
    initQuickSearch();
    initSettingsModal();
    initNotificationSystem();
    initAllCrudModules();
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

    activeDashboardView = viewName;
    window.location.hash = viewName === 'overview' ? '' : viewName;

    // Sembunyikan semua view section
    document.querySelectorAll('.dashboard-view-section').forEach(sec => {
      sec.classList.remove('active');
    });

    // Aktifkan view yang dituju
    const targetSection = document.getElementById(`viewSection_${viewName}`);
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
    if (offcanvasEl) {
      const bsOffcanvas = bootstrap.Offcanvas.getInstance(offcanvasEl);
      if (bsOffcanvas) bsOffcanvas.hide();
    }

    // Render ulang modul yang aktif
    refreshCurrentViewData(viewName);

    window.scrollTo({ top: 0, behavior: 'smooth' });
  };

  function refreshCurrentViewData(viewName) {
    switch (viewName) {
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
  // SINKRONISASI DATA DOKUMEN & DEMO
  // ==========================================
  function initDashboardData() {
    let totalXP = 380;
    let completedQuests = 4;
    let rankName = 'Detektif Penyelidik';

    try {
      const savedState = localStorage.getItem('sibaca_real_life_adventure_v2');
      if (savedState) {
        const parsed = JSON.parse(savedState);
        if (parsed && typeof parsed.totalXP === 'number' && parsed.totalXP > 0) {
          totalXP = parsed.totalXP;
        }

        if (parsed && parsed.levels) {
          let count = 0;
          for (let i = 1; i <= 10; i++) {
            if (parsed.levels[i]?.status === 'completed') count++;
          }
          if (count > 0) completedQuests = count;
        }
      }
    } catch (e) {
      console.warn('Menggunakan data dummy default untuk dashboard:', e);
    }

    if (completedQuests >= 10) {
      rankName = 'Master Detektif SIBACA';
    } else if (completedQuests >= 7) {
      rankName = 'Detektif Utama (Ahli)';
    } else if (completedQuests >= 4) {
      rankName = 'Detektif Penyelidik';
    } else if (completedQuests >= 1) {
      rankName = 'Detektif Pemula';
    }

    const savedName = localStorage.getItem('sibaca_student_name') || 'Rafi';
    updateStudentNameDisplay(savedName);

    const xpEl = document.getElementById('statTotalXP');
    if (xpEl) xpEl.textContent = `${totalXP} XP`;

    const questsEl = document.getElementById('statMisiSelesai');
    if (questsEl) questsEl.textContent = `${completedQuests} / 10 Misi`;

    const rankEl = document.getElementById('statLevelDetektif');
    if (rankEl) rankEl.textContent = rankName;

    const sidebarRank = document.getElementById('sidebarStudentRank');
    if (sidebarRank) sidebarRank.textContent = rankName;
  }

  function updateStudentNameDisplay(name) {
    const heroNameEl = document.getElementById('heroStudentName');
    if (heroNameEl) heroNameEl.textContent = name;

    const sidebarNameEl = document.getElementById('sidebarStudentName');
    if (sidebarNameEl) sidebarNameEl.textContent = name;

    const topbarNameEl = document.getElementById('topbarStudentName');
    if (topbarNameEl) topbarNameEl.textContent = `Halo, ${name}`;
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
              <span class="crud-category-badge ${item.badge_color || 'blue'}">${item.kategori}</span>
              <span class="small text-muted"><i class="bi bi-clock me-1"></i>${item.estimasi_baca}</span>
            </div>
            <h4 class="fs-6 fw-bold text-navy mb-2">${item.judul}</h4>
            <p class="small text-secondary mb-3">${item.deskripsi}</p>
          </div>
          <div class="d-flex align-items-center justify-content-between pt-2 border-top">
            <button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-3" onclick="openMateriDetail(${item.id})">
              <i class="bi bi-book-half me-1"></i> Baca Materi
            </button>
            <div class="d-flex gap-1">
              <button type="button" class="btn-action-icon edit" onclick="openMateriForm(${item.id})" title="Edit Materi">
                <i class="bi bi-pencil-fill"></i>
              </button>
              <button type="button" class="btn-action-icon delete" onclick="confirmDeleteItem('materi', ${item.id}, '${item.judul.replace(/'/g, "\\'")}')" title="Hapus Materi">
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
    const item = list.find(m => m.id === id);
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

    if (id) {
      const list = getStore('sibaca_crud_materi', INITIAL_MATERI);
      const item = list.find(m => m.id === id);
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
      item.judul_teks.toLowerCase().includes(search) || 
      item.survey_note.toLowerCase().includes(search)
    );

    container.innerHTML = '';
    if (filtered.length === 0) {
      container.innerHTML = `
        <div class="col-12">
          <div class="crud-empty-state">
            <div class="crud-empty-icon"><i class="bi bi-diagram-3"></i></div>
            <h4 class="h5 fw-bold text-navy">Belum Ada Catatan SQ3R</h4>
            <p class="small text-muted mb-3">Mulai buat lembar catatan langkah membaca SQ3R sekarang.</p>
            <button class="btn btn-sm btn-primary rounded-pill px-3" onclick="openSq3rForm()">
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
              <span class="small text-muted">${item.tanggal}</span>
            </div>
            <h4 class="fs-6 fw-bold text-navy mb-2">${item.judul_teks}</h4>
            <div class="p-2 bg-light rounded-3 small text-secondary mb-3">
              <strong>Question (Tanya):</strong> "${item.question_note}"
            </div>
          </div>
          <div class="d-flex align-items-center justify-content-between pt-2 border-top">
            <button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-3" onclick="openSq3rDetail(${item.id})">
              <i class="bi bi-eye me-1"></i> Lihat Rincian 5 Langkah
            </button>
            <div class="d-flex gap-1">
              <button type="button" class="btn-action-icon edit" onclick="openSq3rForm(${item.id})" title="Edit Catatan SQ3R">
                <i class="bi bi-pencil-fill"></i>
              </button>
              <button type="button" class="btn-action-icon delete" onclick="confirmDeleteItem('sq3r', ${item.id}, '${item.judul_teks.replace(/'/g, "\\'")}')" title="Hapus Catatan">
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
    const item = list.find(s => s.id === id);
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

    if (id) {
      const list = getStore('sibaca_crud_sq3r', INITIAL_SQ3R);
      const item = list.find(s => s.id === id);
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
      item.judul_lkpd.toLowerCase().includes(search) || 
      item.topik.toLowerCase().includes(search)
    );

    container.innerHTML = '';
    if (filtered.length === 0) {
      container.innerHTML = `
        <div class="col-12">
          <div class="crud-empty-state">
            <div class="crud-empty-icon"><i class="bi bi-journal-text"></i></div>
            <h4 class="h5 fw-bold text-navy">Tidak Ada LKPD Ditemukan</h4>
            <p class="small text-muted mb-3">Tambahkan tugas lembar kerja elektronik baru.</p>
            <button class="btn btn-sm btn-primary rounded-pill px-3" onclick="openElkpdForm()">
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
              <span class="crud-category-badge blue">${item.topik}</span>
              <span class="badge bg-light text-muted border rounded-pill">${item.status_pengerjaan}</span>
            </div>
            <h4 class="fs-6 fw-bold text-navy mb-2">${item.judul_lkpd}</h4>
            <p class="small text-secondary mb-3">${item.tujuan}</p>
          </div>
          <div class="d-flex align-items-center justify-content-between pt-2 border-top">
            <button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-3" onclick="openElkpdDetail(${item.id})">
              <i class="bi bi-pencil-square me-1"></i> Buka LKPD
            </button>
            <div class="d-flex gap-1">
              <button type="button" class="btn-action-icon edit" onclick="openElkpdForm(${item.id})" title="Edit E-LKPD">
                <i class="bi bi-pencil-fill"></i>
              </button>
              <button type="button" class="btn-action-icon delete" onclick="confirmDeleteItem('elkpd', ${item.id}, '${item.judul_lkpd.replace(/'/g, "\\'")}')" title="Hapus LKPD">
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
    const item = list.find(l => l.id === id);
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

    if (id) {
      const list = getStore('sibaca_crud_elkpd', INITIAL_ELKPD);
      const item = list.find(l => l.id === id);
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
      item.pertanyaan.toLowerCase().includes(search) || 
      item.kategori.toLowerCase().includes(search)
    );

    container.innerHTML = '';
    if (filtered.length === 0) {
      container.innerHTML = `
        <div class="col-12">
          <div class="crud-empty-state">
            <div class="crud-empty-icon"><i class="bi bi-patch-question"></i></div>
            <h4 class="h5 fw-bold text-navy">Bank Soal Kosong</h4>
            <p class="small text-muted mb-3">Buat butir soal pilihan ganda baru untuk menguji siswa.</p>
            <button class="btn btn-sm btn-primary rounded-pill px-3" onclick="openLatihanForm()">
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
              <span class="crud-category-badge green">${item.kategori}</span>
              <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill">Kunci: Opsi ${item.kunci_jawaban}</span>
            </div>
            <h4 class="fs-6 fw-bold text-navy mb-3">Soal ${index + 1}: ${item.pertanyaan}</h4>
            <div class="small text-muted mb-3">
              <div>A. ${item.opsi_a}</div>
              <div>B. ${item.opsi_b}</div>
              <div>C. ${item.opsi_c}</div>
              <div>D. ${item.opsi_d}</div>
            </div>
          </div>
          <div class="d-flex align-items-center justify-content-between pt-2 border-top">
            <button type="button" class="btn btn-sm btn-outline-success rounded-pill px-3" onclick="testLatihanQuestion(${item.id})">
              <i class="bi bi-play-fill me-1"></i> Coba Soal
            </button>
            <div class="d-flex gap-1">
              <button type="button" class="btn-action-icon edit" onclick="openLatihanForm(${item.id})" title="Edit Soal">
                <i class="bi bi-pencil-fill"></i>
              </button>
              <button type="button" class="btn-action-icon delete" onclick="confirmDeleteItem('latihan', ${item.id}, 'Soal Nomor ${index + 1}')" title="Hapus Soal">
                <i class="bi bi-trash-fill"></i>
              </button>
            </div>
          </div>
        </div>
      `;
      container.appendChild(col);
    });
  }

  window.testLatihanQuestion = function (id) {
    const list = getStore('sibaca_crud_latihan', INITIAL_LATIHAN);
    const item = list.find(q => q.id === id);
    if (!item) return;

    const answer = prompt(`LATIHAN INTERAKTIF SIBACA:\n\n${item.pertanyaan}\n\nA. ${item.opsi_a}\nB. ${item.opsi_b}\nC. ${item.opsi_c}\nD. ${item.opsi_d}\n\nKetik jawabanmu (A/B/C/D):`);
    if (!answer) return;

    if (answer.toUpperCase().trim() === item.kunci_jawaban.toUpperCase().trim()) {
      window.SIBACA?.playSuccessChime?.();
      window.SIBACA?.showSibacaToast('Jawaban Benar! 🏆', `Tepat sekali! ${item.pembahasan}`, 'success');
    } else {
      window.SIBACA?.showSibacaToast('Jawaban Belum Tepat', `Jawaban yang benar adalah ${item.kunci_jawaban}. Pembahasan: ${item.pembahasan}`, 'warning');
    }
  };

  window.openLatihanForm = function (id = null) {
    const form = document.getElementById('formLatihanCrud');
    form.reset();

    if (id) {
      const list = getStore('sibaca_crud_latihan', INITIAL_LATIHAN);
      const item = list.find(q => q.id === id);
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
      item.judul_evaluasi.toLowerCase().includes(search) || 
      item.tipe.toLowerCase().includes(search)
    );

    container.innerHTML = '';
    if (filtered.length === 0) {
      container.innerHTML = `
        <div class="col-12">
          <div class="crud-empty-state">
            <div class="crud-empty-icon"><i class="bi bi-clipboard2-check"></i></div>
            <h4 class="h5 fw-bold text-navy">Belum Ada Paket Evaluasi</h4>
            <p class="small text-muted mb-3">Buat paket tes evaluasi membaca baru.</p>
            <button class="btn btn-sm btn-primary rounded-pill px-3" onclick="openEvaluasiForm()">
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
              <span class="crud-category-badge purple">${item.tipe}</span>
              <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill">Skor: ${item.skor_tertinggi}/100</span>
            </div>
            <h4 class="fs-6 fw-bold text-navy mb-2">${item.judul_evaluasi}</h4>
            <div class="small text-muted mb-3">
              <i class="bi bi-list-check me-1"></i>${item.jumlah_soal} Butir Soal &bull; <i class="bi bi-stopwatch me-1"></i>${item.durasi_menit} Menit &bull; Status: <strong>${item.status_kelulusan}</strong>
            </div>
          </div>
          <div class="d-flex align-items-center justify-content-between pt-2 border-top">
            <a href="evaluasi.html" class="btn btn-sm btn-outline-primary rounded-pill px-3">
              <i class="bi bi-play-circle me-1"></i> Buka Evaluasi
            </a>
            <div class="d-flex gap-1">
              <button type="button" class="btn-action-icon edit" onclick="openEvaluasiForm(${item.id})" title="Edit Evaluasi">
                <i class="bi bi-pencil-fill"></i>
              </button>
              <button type="button" class="btn-action-icon delete" onclick="confirmDeleteItem('evaluasi', ${item.id}, '${item.judul_evaluasi.replace(/'/g, "\\'")}')" title="Hapus Evaluasi">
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

    if (id) {
      const list = getStore('sibaca_crud_evaluasi', INITIAL_EVALUASI);
      const item = list.find(e => e.id === id);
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
      item.topik_refleksi.toLowerCase().includes(search) || 
      item.hal_dipahami.toLowerCase().includes(search)
    );

    container.innerHTML = '';
    if (filtered.length === 0) {
      container.innerHTML = `
        <div class="col-12">
          <div class="crud-empty-state">
            <div class="crud-empty-icon"><i class="bi bi-emoji-smile"></i></div>
            <h4 class="h5 fw-bold text-navy">Jurnal Refleksi Kosong</h4>
            <p class="small text-muted mb-3">Tuliskan pengalaman belajarmu hari ini.</p>
            <button class="btn btn-sm btn-primary rounded-pill px-3" onclick="openRefleksiForm()">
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
                ${item.emotikon_perasaan}
              </span>
              <span class="small text-muted">${item.tanggal}</span>
            </div>
            <h4 class="fs-6 fw-bold text-navy mb-2">${item.topik_refleksi}</h4>
            <div class="p-2 bg-light rounded-3 small text-secondary mb-2">
              <strong>Paham:</strong> "${item.hal_dipahami}"
            </div>
            <div class="small text-muted mb-3">
              <i class="bi bi-star-fill text-warning me-1"></i>${item.tingkat_pemahaman}
            </div>
          </div>
          <div class="d-flex align-items-center justify-content-between pt-2 border-top">
            <button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-3" onclick="openRefleksiDetail(${item.id})">
              <i class="bi bi-journal-text me-1"></i> Baca Lengkap
            </button>
            <div class="d-flex gap-1">
              <button type="button" class="btn-action-icon edit" onclick="openRefleksiForm(${item.id})" title="Edit Refleksi">
                <i class="bi bi-pencil-fill"></i>
              </button>
              <button type="button" class="btn-action-icon delete" onclick="confirmDeleteItem('refleksi', ${item.id}, '${item.topik_refleksi.replace(/'/g, "\\'")}')" title="Hapus Refleksi">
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
    const item = list.find(r => r.id === id);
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

    if (id) {
      const list = getStore('sibaca_crud_refleksi', INITIAL_REFLEKSI);
      const item = list.find(r => r.id === id);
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
    const search = (filter || document.getElementById('gameSearchInput')?.value || '').toLowerCase();

    const filtered = list.filter(item => 
      item.title.toLowerCase().includes(search) || 
      item.location.toLowerCase().includes(search)
    );

    container.innerHTML = '';
    filtered.forEach(item => {
      let statusBadge = '<span class="badge bg-light text-muted border rounded-pill">Terkunci</span>';
      if (item.status === 'completed') statusBadge = '<span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill">Selesai 🏆</span>';
      else if (item.status === 'available') statusBadge = '<span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill">Tersedia</span>';
      else if (item.status === 'in_progress') statusBadge = '<span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle rounded-pill">Investigasi</span>';

      const col = document.createElement('div');
      col.className = 'col-lg-6 mb-3';
      col.innerHTML = `
        <div class="crud-item-card">
          <div>
            <div class="d-flex justify-content-between align-items-start mb-2">
              <span class="badge bg-primary text-white rounded-pill px-3 py-1">Level ${item.levelNumber}</span>
              ${statusBadge}
            </div>
            <h4 class="fs-6 fw-bold text-navy mb-2">${item.title}</h4>
            <div class="small text-muted mb-3">
              <i class="bi bi-geo-alt-fill text-danger me-1"></i>Lokasi: <strong>${item.location}</strong> &bull; Tingkat: ${item.difficulty} &bull; Hadiah: <strong>+${item.rewardXP} XP</strong>
            </div>
          </div>
          <div class="d-flex align-items-center justify-content-between pt-2 border-top">
            <a href="game.html" class="btn btn-sm btn-sibaca-yellow px-3 py-1">
              <span>Mainkan di Peta</span> <i class="bi bi-compass ms-1"></i>
            </a>
            <div class="d-flex gap-1">
              <button type="button" class="btn-action-icon edit" onclick="openGameForm(${item.id})" title="Edit Misi">
                <i class="bi bi-pencil-fill"></i>
              </button>
              <button type="button" class="btn-action-icon delete" onclick="confirmDeleteItem('game', ${item.id}, '${item.title.replace(/'/g, "\\'")}')" title="Hapus Misi">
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

    if (id) {
      const list = getStore('sibaca_crud_game', INITIAL_GAME);
      const item = list.find(g => g.id === id);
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
            <span class="badge ${isUnlocked ? 'bg-success-subtle text-success' : 'bg-light text-muted'} border rounded-pill small">${item.status}</span>
            <div class="dropdown">
              <button class="btn btn-sm btn-link text-muted p-0" type="button" data-bs-toggle="dropdown">
                <i class="bi bi-three-dots-vertical"></i>
              </button>
              <ul class="dropdown-menu dropdown-menu-end shadow-sm border small">
                <li><a class="dropdown-item" href="javascript:void(0)" onclick="openPrestasiForm(${item.id})"><i class="bi bi-pencil me-2"></i>Edit</a></li>
                <li><a class="dropdown-item text-danger" href="javascript:void(0)" onclick="confirmDeleteItem('prestasi', ${item.id}, '${item.nama_lencana.replace(/'/g, "\\'")}')"><i class="bi bi-trash me-2"></i>Hapus</a></li>
              </ul>
            </div>
          </div>
          <div class="badge-mini-icon-disc mx-auto mb-2" style="background-color: ${isUnlocked ? item.color : '#cbd5e1'}; width:50px; height:50px; font-size:1.5rem;">
            <i class="bi ${item.icon}"></i>
          </div>
          <h4 class="fs-6 fw-bold text-navy mb-1">${item.nama_lencana}</h4>
          <div class="small text-muted mb-2">${item.kategori}</div>
          <div class="small fw-bold text-primary mt-auto">+${item.xp_reward} XP</div>
        </div>
      `;
      container.appendChild(col);
    });
  }

  window.openPrestasiForm = function (id = null) {
    const form = document.getElementById('formPrestasiCrud');
    form.reset();

    if (id) {
      const list = getStore('sibaca_crud_prestasi', INITIAL_PRESTASI);
      const item = list.find(p => p.id === id);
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
        list = list.map(m => m.id === parseInt(id, 10) ? { ...m, judul, kategori, deskripsi, isi_materi, estimasi_baca } : m);
        window.SIBACA?.showSibacaToast('Materi Diperbarui', `Materi "${judul}" berhasil diubah.`, 'success');
      } else {
        const newId = Date.now();
        list.unshift({ id: newId, judul, kategori, deskripsi, isi_materi, estimasi_baca, badge_color: 'blue' });
        window.SIBACA?.showSibacaToast('Materi Ditambahkan', `Materi "${judul}" berhasil ditambahkan ke daftar.`, 'success');
      }
      setStore('sibaca_crud_materi', list);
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
        list = list.map(s => s.id === parseInt(id, 10) ? { ...s, judul_teks, survey_note, question_note, read_note, recite_note, review_note } : s);
        window.SIBACA?.showSibacaToast('SQ3R Diperbarui', `Catatan SQ3R "${judul_teks}" berhasil diperbarui.`, 'success');
      } else {
        const newId = Date.now();
        list.unshift({ id: newId, judul_teks, survey_note, question_note, read_note, recite_note, review_note, status: 'Selesai', tanggal: 'Hari Ini' });
        window.SIBACA?.showSibacaToast('SQ3R Ditambahkan', `Catatan SQ3R baru berhasil disimpan.`, 'success');
      }
      setStore('sibaca_crud_sq3r', list);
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
        list = list.map(l => l.id === parseInt(id, 10) ? { ...l, judul_lkpd, topik, tujuan, instruksi, status_pengerjaan } : l);
        window.SIBACA?.showSibacaToast('LKPD Diperbarui', `E-LKPD "${judul_lkpd}" berhasil disimpan.`, 'success');
      } else {
        const newId = Date.now();
        list.unshift({ id: newId, judul_lkpd, topik, tujuan, instruksi, skor_maks: 100, status_pengerjaan, tanggal: 'Hari Ini' });
        window.SIBACA?.showSibacaToast('LKPD Ditambahkan', `E-LKPD baru berhasil dibuat.`, 'success');
      }
      setStore('sibaca_crud_elkpd', list);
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
        list = list.map(q => q.id === parseInt(id, 10) ? { ...q, pertanyaan, kategori, opsi_a, opsi_b, opsi_c, opsi_d, kunci_jawaban, pembahasan } : q);
        window.SIBACA?.showSibacaToast('Soal Diperbarui', 'Butir soal berhasil diperbarui.', 'success');
      } else {
        const newId = Date.now();
        list.push({ id: newId, pertanyaan, kategori, opsi_a, opsi_b, opsi_c, opsi_d, kunci_jawaban, pembahasan });
        window.SIBACA?.showSibacaToast('Soal Ditambahkan', 'Butir soal baru berhasil ditambahkan ke bank soal.', 'success');
      }
      setStore('sibaca_crud_latihan', list);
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
        list = list.map(ev => ev.id === parseInt(id, 10) ? { ...ev, judul_evaluasi, tipe, jumlah_soal, durasi_menit, skor_tertinggi, status_kelulusan } : ev);
        window.SIBACA?.showSibacaToast('Evaluasi Diperbarui', `Paket evaluasi "${judul_evaluasi}" berhasil diperbarui.`, 'success');
      } else {
        const newId = Date.now();
        list.unshift({ id: newId, judul_evaluasi, tipe, jumlah_soal, durasi_menit, skor_tertinggi, status_kelulusan, tanggal: 'Hari Ini' });
        window.SIBACA?.showSibacaToast('Evaluasi Ditambahkan', `Paket evaluasi baru berhasil dibuat.`, 'success');
      }
      setStore('sibaca_crud_evaluasi', list);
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
        list = list.map(r => r.id === parseInt(id, 10) ? { ...r, topik_refleksi, emotikon_perasaan, tingkat_pemahaman, hal_dipahami, kendala_dihadapi, rencana_perbaikan } : r);
        window.SIBACA?.showSibacaToast('Refleksi Diperbarui', 'Catatan refleksi belajar berhasil disimpan.', 'success');
      } else {
        const newId = Date.now();
        list.unshift({ id: newId, topik_refleksi, emotikon_perasaan, tingkat_pemahaman, hal_dipahami, kendala_dihadapi, rencana_perbaikan, tanggal: 'Hari Ini' });
        window.SIBACA?.showSibacaToast('Refleksi Disimpan', 'Catatan refleksi harian berhasil ditambahkan.', 'success');
      }
      setStore('sibaca_crud_refleksi', list);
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
        list = list.map(g => g.id === parseInt(id, 10) ? { ...g, levelNumber, title, location, difficulty, rewardXP, status } : g);
        window.SIBACA?.showSibacaToast('Quest Diperbarui', `Misi Level ${levelNumber} berhasil diperbarui.`, 'success');
      } else {
        const newId = Date.now();
        list.push({ id: newId, levelNumber, title, location, difficulty, rewardXP, status });
        window.SIBACA?.showSibacaToast('Quest Ditambahkan', `Misi baru "${title}" berhasil ditambahkan.`, 'success');
      }
      setStore('sibaca_crud_game', list);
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
        list = list.map(p => p.id === parseInt(id, 10) ? { ...p, nama_lencana, kategori, xp_reward, icon, status } : p);
        window.SIBACA?.showSibacaToast('Prestasi Diperbarui', `Lencana "${nama_lencana}" berhasil diperbarui.`, 'success');
      } else {
        const newId = Date.now();
        list.push({ id: newId, nama_lencana, kategori, xp_reward, icon, color: '#2563eb', status, tanggal_raih: status === 'Terbuka' ? 'Hari Ini' : '-' });
        window.SIBACA?.showSibacaToast('Prestasi Ditambahkan', `Lencana baru berhasil dibuat.`, 'success');
      }
      setStore('sibaca_crud_prestasi', list);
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
  // DELETE CONFIRMATION HANDLER
  // ==========================================
  window.confirmDeleteItem = function (moduleKey, id, itemLabel) {
    pendingDeleteAction = { moduleKey, id };
    document.getElementById('deleteConfirmItemName').textContent = `"${itemLabel}"`;
    openDashboardModal('modalDeleteConfirm');
  };

  document.getElementById('btnExecuteDeleteConfirm')?.addEventListener('click', () => {
    if (!pendingDeleteAction) return;
    const { moduleKey, id } = pendingDeleteAction;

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
      list = list.filter(item => item.id !== id);
      setStore(sKey, list);
      refreshCurrentViewData(moduleKey);
      window.SIBACA?.showSibacaToast('Item Dihapus', 'Data berhasil dihapus dari daftar.', 'info');
    }

    closeModal('modalDeleteConfirm');
    pendingDeleteAction = null;
  });

  // Reset Semua Data Demo ke Default
  window.resetAllDashboardCrudData = function () {
    if (confirm('Apakah kamu yakin ingin mengembalikan seluruh data Materi, SQ3R, E-LKPD, Latihan, Evaluasi, Refleksi, dan Game ke data bawaan awal SIBACA?')) {
      localStorage.removeItem('sibaca_crud_materi');
      localStorage.removeItem('sibaca_crud_sq3r');
      localStorage.removeItem('sibaca_crud_elkpd');
      localStorage.removeItem('sibaca_crud_latihan');
      localStorage.removeItem('sibaca_crud_evaluasi');
      localStorage.removeItem('sibaca_crud_refleksi');
      localStorage.removeItem('sibaca_crud_game');
      localStorage.removeItem('sibaca_crud_prestasi');
      initLocalStores();
      refreshCurrentViewData(activeDashboardView);
      window.SIBACA?.showSibacaToast('Data Direset', 'Seluruh data demo berhasil dikembalikan ke standar awal.', 'success');
    }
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
  // MODAL PENGATURAN BELAJAR
  // ==========================================
  function initSettingsModal() {
    const settingsForm = document.getElementById('formSettingsStudent');
    if (!settingsForm) return;

    const currentName = localStorage.getItem('sibaca_student_name') || 'Rafi';
    const nameInput = document.getElementById('settingStudentNameInput');
    if (nameInput) nameInput.value = currentName;

    const currentFontSize = localStorage.getItem('sibaca_font_pref') || 'normal';
    const fontRadio = document.querySelector(`input[name="setting_font_size"][value="${currentFontSize}"]`);
    if (fontRadio) fontRadio.checked = true;

    settingsForm.addEventListener('submit', (e) => {
      e.preventDefault();
      
      if (nameInput && nameInput.value.trim()) {
        const newName = nameInput.value.trim();
        localStorage.setItem('sibaca_student_name', newName);
        updateStudentNameDisplay(newName);
      }

      const selectedFont = document.querySelector('input[name="setting_font_size"]:checked');
      if (selectedFont) {
        localStorage.setItem('sibaca_font_pref', selectedFont.value);
        applyFontSizePreference(selectedFont.value);
      }

      closeModal('modalPengaturanBelajar');
      window.SIBACA?.playSuccessChime?.();
      window.SIBACA?.showSibacaToast('Pengaturan Disimpan', 'Preferensi belajar siswa berhasil diperbarui.', 'success');
    });

    const btnTestVoice = document.getElementById('btnTestSpeechVoice');
    if (btnTestVoice) {
      btnTestVoice.addEventListener('click', () => {
        if ('speechSynthesis' in window) {
          window.speechSynthesis.cancel();
          const utterance = new SpeechSynthesisUtterance("Halo Detektif SIBACA! Suara panduan membaca teks informasi siap membantumu belajar.");
          utterance.lang = 'id-ID';
          utterance.rate = 0.95;
          window.speechSynthesis.speak(utterance);
        } else {
          window.SIBACA?.showSibacaToast('Peramban Tidak Mendukung', 'Fitur Text-to-Speech tidak didukung pada peramban ini.', 'warning');
        }
      });
    }
  }

  function applyFontSizePreference(size) {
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
