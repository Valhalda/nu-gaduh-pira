/**
 * SIBACA Real-Life Adventure
 * Complete Vanilla JavaScript Game Engine (Levels 1 - 10)
 * 
 * Mengelola:
 * 1. Manajemen State 10 Quest (locked, available, in_progress, submitted, completed)
 * 2. Prasyarat Progresi: Level N+1 terbuka hanya setelah Level N selesai
 * 3. Navigasi Tab: Peta Petualangan, Galeri Lencana, Jurnal Bukti, dan Panel Guru Demo
 * 4. Mode Investigasi Lapangan Dinamis dengan checklist dan catatan petunjuk
 * 5. Formulir Laporan Detektif Dinamis dengan name attributes standar untuk PHP Native & MySQL
 * 6. Evaluasi Jawaban, Petunjuk Bertahap, Analisis Bukti Tersurat/Tersirat, dan Hadiah XP/Lencana
 * 7. Galeri 10 Lencana & Jurnal Bukti Penyelidikan Siswa
 * 8. Simulasi Rancangan Form Guru (Kelola Misi, Kunci Jawaban, Petunjuk, & Publikasi)
 * 9. Reset Demo Aman dengan Konfirmasi
 * 10. Penyimpanan localStorage yang Aman (Error Handling, Validasi Skema, dan Fallback)
 */

(function () {
  'use strict';

  const STORAGE_KEY = 'sibaca_real_life_adventure_v2';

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

  function safeHexColor(val, fallback) {
    const raw = String(val || '').trim();
    return /^#[0-9a-fA-F]{3,8}$/.test(raw) ? raw : (fallback || '#0284c7');
  }

  function safeBiIcon(val, fallback) {
    const raw = String(val || '').trim();
    return /^bi-[a-z0-9-]+$/i.test(raw) ? raw : (fallback || 'bi-award-fill');
  }

  // State Default Awal
  const defaultState = {
    levels: {
      1: { status: 'available', attempts: 0, submittedAt: null, submissionData: null },
      2: { status: 'locked', attempts: 0, submittedAt: null, submissionData: null },
      3: { status: 'locked', attempts: 0, submittedAt: null, submissionData: null },
      4: { status: 'locked', attempts: 0, submittedAt: null, submissionData: null },
      5: { status: 'locked', attempts: 0, submittedAt: null, submissionData: null },
      6: { status: 'locked', attempts: 0, submittedAt: null, submissionData: null },
      7: { status: 'locked', attempts: 0, submittedAt: null, submissionData: null },
      8: { status: 'locked', attempts: 0, submittedAt: null, submissionData: null },
      9: { status: 'locked', attempts: 0, submittedAt: null, submissionData: null },
      10: { status: 'locked', attempts: 0, submittedAt: null, submissionData: null }
    },
    totalXP: 0,
    evidenceLog: [],
    badges: [],
    activeLevelId: 1,
    teacherOverrides: {}
  };

  let gameState = loadState();
  let currentActiveLevel = null;
  let activeTab = 'map'; // 'map', 'badges', 'evidence', 'teacher'
  const revealedCluesByLevel = {};

  // Inisialisasi saat dokumen siap
  document.addEventListener('DOMContentLoaded', () => {
    applyTeacherOverrides();
    initAdventureApp();
  });

  // ==========================================
  // PENYIMPANAN LOCALSTORAGE AMAN (ERROR-SAFE)
  // ==========================================
  function loadState() {
    try {
      const raw = localStorage.getItem(STORAGE_KEY);
      if (!raw) return JSON.parse(JSON.stringify(defaultState));

      const parsed = JSON.parse(raw);
      if (!parsed || typeof parsed !== 'object' || !parsed.levels) {
        return JSON.parse(JSON.stringify(defaultState));
      }

      // Pastikan seluruh 10 level memiliki objek status valid
      for (let i = 1; i <= 10; i++) {
        if (!parsed.levels[i] || !parsed.levels[i].status) {
          parsed.levels[i] = {
            status: i === 1 ? 'available' : 'locked',
            attempts: 0,
            submittedAt: null,
            submissionData: null
          };
        }
      }

      if (!Array.isArray(parsed.evidenceLog)) parsed.evidenceLog = [];
      if (!Array.isArray(parsed.badges)) parsed.badges = [];
      if (typeof parsed.totalXP !== 'number' || isNaN(parsed.totalXP)) parsed.totalXP = 0;
      if (!parsed.teacherOverrides || typeof parsed.teacherOverrides !== 'object') parsed.teacherOverrides = {};

      return parsed;
    } catch (err) {
      console.warn('Gagal memproses data sesi lokal (corrupted/disabled):', err);
      return JSON.parse(JSON.stringify(defaultState));
    }
  }

  function saveState() {
    try {
      localStorage.setItem(STORAGE_KEY, JSON.stringify(gameState));
    } catch (err) {
      console.warn('Gagal menyimpan status petualangan ke localStorage:', err);
    }
  }

  // Terapkan penyesuaian dari Guru (jika ada di demo storage)
  function applyTeacherOverrides() {
    if (!window.QUEST_LEVELS_DATA || !gameState.teacherOverrides) return;

    Object.keys(gameState.teacherOverrides).forEach(levelIdStr => {
      const lvlId = parseInt(levelIdStr, 10);
      const override = gameState.teacherOverrides[lvlId];
      const quest = window.QUEST_LEVELS_DATA.find(q => q.id === lvlId);

      if (quest && override) {
        if (override.title) quest.title = override.title;
        if (override.location) quest.location = override.location;
        if (override.description) quest.description = override.description;
        if (override.learningObjective) quest.learningObjective = override.learningObjective;
        if (override.difficulty) quest.difficulty = override.difficulty;
        if (override.estimatedMinutes) quest.estimatedMinutes = override.estimatedMinutes;
        if (override.safetyNotes) quest.safetyNotes = override.safetyNotes;
        if (override.rewardXP) quest.rewardXP = override.rewardXP;
        if (override.clues && Array.isArray(override.clues)) quest.clues = override.clues;
        if (override.tasks && Array.isArray(override.tasks)) quest.tasks = override.tasks;
        if (override.questions) quest.questions = override.questions;
        if (override.hints && Array.isArray(override.hints)) quest.hints = override.hints;
        if (override.badge && typeof override.badge === 'object') {
          quest.badge = { ...quest.badge, ...override.badge };
        }
        if (override.statusPublikasi) quest.statusPublikasi = override.statusPublikasi;
      }
    });
  }

  // ==========================================
  // INISIALISASI APLIKASI
  // ==========================================
  function initAdventureApp() {
    renderAll();
    setupTabNavigation();
    setupFormValidation();
    setupTeacherForm();
  }

  function renderAll() {
    renderHUD();
    renderMapMarkers();
    renderLevelCards();
    renderBadgeGallery();
    renderEvidenceJournal();
  }

  // ==========================================
  // SISTEM TAB NAVIGASI
  // ==========================================
  function setupTabNavigation() {
    const tabButtons = document.querySelectorAll('.game-tab-btn');
    tabButtons.forEach(btn => {
      btn.addEventListener('click', (e) => {
        const targetTab = btn.getAttribute('data-tab');
        if (targetTab) {
          switchGameTab(targetTab);
        }
      });
    });
  }

  window.switchGameTab = function (tabName) {
    window.SIBACA?.stopSpeech?.();
    activeTab = tabName;

    // Update active tab buttons
    document.querySelectorAll('.game-tab-btn').forEach(btn => {
      if (btn.getAttribute('data-tab') === tabName) {
        btn.classList.add('active');
      } else {
        btn.classList.remove('active');
      }
    });

    // Hide all main view sections
    const sections = [
      'gameMapSection',
      'badgeGallerySection',
      'evidenceJournalSection',
      'teacherPanelSection',
      'investigationSection',
      'reportSection',
      'resultSection'
    ];

    sections.forEach(secId => {
      const el = document.getElementById(secId);
      if (el) el.classList.add('d-none');
    });

    const breadcrumb = document.getElementById('breadcrumbActiveItem');

    if (tabName === 'map') {
      const mapSec = document.getElementById('gameMapSection');
      if (mapSec) {
        mapSec.classList.remove('d-none');
        mapSec.classList.add('animate-fade-in');
      }
      if (breadcrumb) breadcrumb.textContent = 'Peta Petualangan';
      renderMapMarkers();
      renderLevelCards();
    } else if (tabName === 'badges') {
      const badgeSec = document.getElementById('badgeGallerySection');
      if (badgeSec) {
        badgeSec.classList.remove('d-none');
        badgeSec.classList.add('animate-fade-in');
      }
      if (breadcrumb) breadcrumb.textContent = 'Galeri Lencana Detektif';
      renderBadgeGallery();
    } else if (tabName === 'evidence') {
      const eviSec = document.getElementById('evidenceJournalSection');
      if (eviSec) {
        eviSec.classList.remove('d-none');
        eviSec.classList.add('animate-fade-in');
      }
      if (breadcrumb) breadcrumb.textContent = 'Jurnal Bukti Detektif';
      renderEvidenceJournal();
    } else if (tabName === 'teacher') {
      const teachSec = document.getElementById('teacherPanelSection');
      if (teachSec) {
        teachSec.classList.remove('d-none');
        teachSec.classList.add('animate-fade-in');
      }
      if (breadcrumb) breadcrumb.textContent = 'Panel Kelola Misi Guru (Demo)';
      populateTeacherFormWithLevel(1);
    }

    window.scrollTo({ top: 120, behavior: 'smooth' });
  };

  // ==========================================
  // HUD (XP, PROGRES LEVEL, LENCANA, LEGENDA)
  // ==========================================
  function renderHUD() {
    const totalLevels = window.QUEST_LEVELS_DATA?.length || 10;
    let completedCount = 0;
    let inProgressCount = 0;
    let submittedCount = 0;

    for (let i = 1; i <= totalLevels; i++) {
      const st = gameState.levels[i]?.status;
      if (st === 'completed') completedCount++;
      else if (st === 'in_progress') inProgressCount++;
      else if (st === 'submitted') submittedCount++;
    }

    const percentage = Math.round((completedCount / totalLevels) * 100);

    // XP
    const xpEl = document.getElementById('hudTotalXP');
    if (xpEl) xpEl.textContent = `${gameState.totalXP} XP`;

    // Progress Bar
    const progressTextEl = document.getElementById('hudProgressText');
    if (progressTextEl) {
      progressTextEl.textContent = `${completedCount} / ${totalLevels} Level Selesai (${percentage}%)`;
    }

    const progressBarEl = document.getElementById('hudProgressBar');
    if (progressBarEl) {
      progressBarEl.style.width = `${percentage}%`;
      progressBarEl.setAttribute('aria-valuenow', percentage);
    }

    // Rank / Title
    const rankBadgeEl = document.getElementById('hudRankBadge');
    if (rankBadgeEl) {
      let rankName = 'Detektif Pemula';
      let rankColor = 'bg-primary-subtle text-primary border-primary';

      if (completedCount >= 10) {
        rankName = '🏆 MASTER DETEKTIF SIBACA';
        rankColor = 'bg-warning text-dark border-warning fw-bold';
      } else if (completedCount >= 7) {
        rankName = 'Detektif Utama (Ahli)';
        rankColor = 'bg-danger-subtle text-danger border-danger';
      } else if (completedCount >= 4) {
        rankName = 'Detektif Madya';
        rankColor = 'bg-success-subtle text-success border-success';
      } else if (completedCount >= 1) {
        rankName = 'Detektif Penyelidik';
        rankColor = 'bg-info-subtle text-info-emphasis border-info';
      }

      rankBadgeEl.className = `badge ${rankColor} border rounded-pill px-3 py-1`;
      rankBadgeEl.textContent = rankName;
    }

    // Badges Counter in Tab
    const tabBadgeCount = document.getElementById('tabBadgesCount');
    if (tabBadgeCount) {
      const unlockedBadges = gameState.badges?.length || 0;
      tabBadgeCount.textContent = `(${unlockedBadges}/10)`;
    }

    // Evidence Counter in Tab
    const tabEvidenceCount = document.getElementById('tabEvidenceCount');
    if (tabEvidenceCount) {
      const count = gameState.evidenceLog?.length || 0;
      tabEvidenceCount.textContent = `(${count})`;
    }
  }

  // ==========================================
  // RENDER MARKER DI PETA KAMPUS SEKOLAH
  // ==========================================
  function renderMapMarkers() {
    const mapCanvas = document.getElementById('adventureMapCanvas');
    if (!mapCanvas || !window.QUEST_LEVELS_DATA) return;

    // Bersihkan marker lama
    mapCanvas.querySelectorAll('.map-level-marker').forEach(el => el.remove());

    window.QUEST_LEVELS_DATA.forEach(level => {
      const status = gameState.levels[level.id]?.status || 'locked';
      const marker = document.createElement('button');
      marker.type = 'button';
      marker.className = `map-level-marker ${status}`;
      marker.style.left = `${level.mapCoordinates.x}%`;
      marker.style.top = `${level.mapCoordinates.y}%`;
      marker.setAttribute('data-level-id', level.id);
      marker.setAttribute('aria-label', `Level ${level.id}: ${level.title} - Status: ${status}`);

      if (status === 'locked') {
        marker.innerHTML = '<i class="bi bi-lock-fill"></i>';
        marker.title = `Level ${level.id}: ${level.title} (Terkunci)`;
      } else if (status === 'completed') {
        marker.innerHTML = '<i class="bi bi-check-lg"></i>';
        marker.title = `Level ${level.id}: ${level.title} (Selesai)`;
      } else if (status === 'submitted') {
        marker.innerHTML = '<i class="bi bi-file-earmark-check-fill"></i>';
        marker.title = `Level ${level.id}: ${level.title} (Laporan Terkirim)`;
      } else if (status === 'in_progress') {
        marker.innerHTML = '<i class="bi bi-search"></i>';
        marker.title = `Level ${level.id}: ${level.title} (Sedang Diselidiki)`;
      } else {
        // available
        marker.innerHTML = `<span>${level.id}</span>`;
        marker.title = `Level ${level.id}: ${level.title} (Tersedia)`;
      }

      marker.addEventListener('click', () => {
        handleLevelClick(level.id);
      });

      mapCanvas.appendChild(marker);
    });

    drawTrailPath();
  }

  function drawTrailPath() {
    const svgPath = document.getElementById('adventureTrailPath');
    if (!svgPath || !window.QUEST_LEVELS_DATA) return;

    let pathD = '';
    window.QUEST_LEVELS_DATA.forEach((lvl, idx) => {
      const x = (lvl.mapCoordinates.x / 100) * 1000;
      const y = (lvl.mapCoordinates.y / 100) * 562.5;
      if (idx === 0) {
        pathD += `M ${x} ${y}`;
      } else {
        pathD += ` L ${x} ${y}`;
      }
    });

    svgPath.setAttribute('d', pathD);
  }

  // ==========================================
  // RENDER DAFTAR 10 KARTU LEVEL
  // ==========================================
  function renderLevelCards() {
    const listContainer = document.getElementById('levelCardsListContainer');
    if (!listContainer || !window.QUEST_LEVELS_DATA) return;

    listContainer.innerHTML = '';

    window.QUEST_LEVELS_DATA.forEach(level => {
      const status = gameState.levels[level.id]?.status || 'locked';
      let statusBadge = '';
      let bubbleBg = '#94a3b8';

      if (status === 'completed') {
        statusBadge = '<span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill small"><i class="bi bi-check-circle-fill me-1"></i>Selesai</span>';
        bubbleBg = '#10b981';
      } else if (status === 'submitted') {
        statusBadge = '<span class="badge bg-purple-subtle text-primary border border-primary-subtle rounded-pill small" style="background: #ede9fe; color: #6d28d9;"><i class="bi bi-file-earmark-check me-1"></i>Terkirim</span>';
        bubbleBg = '#8b5cf6';
      } else if (status === 'in_progress') {
        statusBadge = '<span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle rounded-pill small"><i class="bi bi-search me-1"></i>Investigasi</span>';
        bubbleBg = '#f59e0b';
      } else if (status === 'available') {
        statusBadge = '<span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill small"><i class="bi bi-play-circle-fill me-1"></i>Tersedia</span>';
        bubbleBg = '#0284c7';
      } else {
        statusBadge = '<span class="badge bg-light text-muted border rounded-pill small"><i class="bi bi-lock-fill me-1"></i>Terkunci</span>';
      }

      const card = document.createElement('div');
      card.className = `level-list-card ${status}`;
      card.setAttribute('role', 'button');
      card.setAttribute('tabindex', '0');
      card.setAttribute('aria-label', `Pilih Level ${level.id}: ${level.title}`);
      card.innerHTML = `
        <div class="d-flex align-items-center gap-3">
          <div class="level-number-bubble" style="background-color: ${bubbleBg};">
            ${status === 'completed' ? '<i class="bi bi-check-lg"></i>' : (status === 'locked' ? '<i class="bi bi-lock-fill"></i>' : level.id)}
          </div>
          <div>
            <h4 class="fs-6 fw-bold text-navy mb-0">${level.levelNumber}. ${esc(level.title)}</h4>
            <div class="small text-muted">
              <i class="bi bi-geo-alt-fill text-danger me-1"></i>${esc(level.location)}
              <span class="ms-2 badge bg-light text-secondary border rounded-pill" style="font-size: 0.7rem;">${esc(level.difficulty)}</span>
              ${level.statusPublikasi === 'draf' ? '<span class="ms-1 badge bg-dark-subtle text-dark rounded-pill" style="font-size: 0.68rem;">Draf Guru</span>' : ''}
            </div>
          </div>
        </div>
        <div class="text-end">
          ${statusBadge}
          <div class="small text-muted mt-1">+${level.rewardXP} XP</div>
        </div>
      `;

      card.addEventListener('click', () => {
        handleLevelClick(level.id);
      });

      card.addEventListener('keydown', (e) => {
        if (e.key === 'Enter' || e.key === ' ') {
          e.preventDefault();
          handleLevelClick(level.id);
        }
      });

      listContainer.appendChild(card);
    });
  }

  // ==========================================
  // KLIK LEVEL (MARKER ATAU KARTU)
  // ==========================================
  function handleLevelClick(levelId) {
    const level = window.QUEST_LEVELS_DATA.find(l => l.id === levelId);
    if (!level) return;

    const status = gameState.levels[levelId]?.status || 'locked';

    // Prasyarat: Jika level terkunci, beri tahu prasyarat level sebelumnya
    if (status === 'locked') {
      window.SIBACA?.showSibacaToast(
        'Level Masih Terkunci 🔒',
        `Level ${levelId} belum dapat diakses. Selesaikan Level ${levelId - 1} terlebih dahulu untuk membukanya!`,
        'warning'
      );
      return;
    }

    currentActiveLevel = level;
    gameState.activeLevelId = levelId;

    // Jika sedang in_progress, langsung bawa ke mode investigasi level tersebut
    if (status === 'in_progress') {
      showInvestigationView(level);
      return;
    }

    // Jika status submitted, tanyakan apakah ingin melihat status / tinjau laporan
    if (status === 'submitted') {
      openLevelDetailModal(level);
      return;
    }

    // Buka modal detail quest untuk level tersebut
    openLevelDetailModal(level);
  }

  // ==========================================
  // MODAL DETAIL QUEST UNTUK SELURUH LEVEL
  // ==========================================
  function openLevelDetailModal(level) {
    const status = gameState.levels[level.id]?.status || 'available';
    const modalEl = document.getElementById('levelDetailModal');
    if (!modalEl) return;

    currentActiveLevel = level;

    document.getElementById('modalLevelBadge').textContent = `Level ${level.levelNumber}`;
    document.getElementById('modalLevelTitle').textContent = level.title;
    document.getElementById('modalLevelLocation').innerHTML = `<i class="bi bi-geo-alt-fill text-danger me-1"></i>${esc(level.location)}`;
    document.getElementById('modalLevelObjective').textContent = level.learningObjective;
    document.getElementById('modalLevelDescription').textContent = level.description;
    document.getElementById('modalLevelSpecs').textContent = `Estimasi: ${level.estimatedMinutes} Menit | Tingkat: ${level.difficulty} | Hadiah: +${level.rewardXP} XP`;

    // Peralatan
    const equipEl = document.getElementById('modalLevelEquipment');
    if (equipEl) {
      equipEl.textContent = Array.isArray(level.equipment) ? level.equipment.join(', ') : (level.equipment || 'Buku catatan detektif');
    }

    // Petunjuk Awal Preview
    const clueBox = document.getElementById('modalCluePreviewBox');
    const clueText = document.getElementById('modalCluePreviewText');
    if (clueBox && clueText) {
      if (level.clues && level.clues.length > 0) {
        clueBox.classList.remove('d-none');
        clueText.textContent = `"${level.clues[0].label}: ${level.clues[0].text}"`;
      } else {
        clueBox.classList.add('d-none');
      }
    }

    // Status Badge di Modal
    const statusContainer = document.getElementById('modalLevelStatusBadge');
    if (statusContainer) {
      if (status === 'available') {
        statusContainer.innerHTML = '<span class="badge bg-primary-subtle text-primary border border-primary px-3 py-1 rounded-pill">Status: Tersedia</span>';
      } else if (status === 'in_progress') {
        statusContainer.innerHTML = '<span class="badge bg-warning-subtle text-warning-emphasis border border-warning px-3 py-1 rounded-pill"><i class="bi bi-search me-1"></i>Status: Sedang Diselidiki</span>';
      } else if (status === 'submitted') {
        statusContainer.innerHTML = '<span class="badge bg-purple-subtle text-primary border border-purple px-3 py-1 rounded-pill" style="background:#ede9fe; color:#6d28d9;"><i class="bi bi-file-earmark-check me-1"></i>Status: Laporan Terkirim</span>';
      } else if (status === 'completed') {
        statusContainer.innerHTML = '<span class="badge bg-success-subtle text-success border border-success px-3 py-1 rounded-pill"><i class="bi bi-check-circle-fill me-1"></i>Status: Selesai</span>';
      }
    }

    // Catatan Keselamatan
    const safetyNoteEl = document.getElementById('modalLevelSafety');
    if (safetyNoteEl) {
      safetyNoteEl.innerHTML = `<i class="bi bi-shield-check text-danger fs-5"></i><span class="small"><strong>Aturan Keselamatan:</strong> ${esc(level.safetyNotes)}</span>`;
    }

    // Tombol Dengarkan Misi (TTS)
    const btnModalTts = document.getElementById('btnModalQuestTts');
    if (btnModalTts) {
      btnModalTts.onclick = function () {
        const firstClue = level.clues && level.clues.length > 0 ? `Petunjuk pertama: ${level.clues[0].text}` : '';
        const textToSpeak = `Level ${level.levelNumber}: ${level.title}. Lokasi di ${level.location}. Tujuan misi: ${level.learningObjective}. Cerita misi: ${level.description}. ${firstClue}. Aturan keselamatan: ${level.safetyNotes}`;
        window.SIBACA?.speakText(textToSpeak, btnModalTts, modalEl.querySelector('.quest-modal-body'));
      };
    }

    modalEl.addEventListener('hidden.bs.modal', function onModalHidden() {
      window.SIBACA?.stopSpeech?.();
    }, { once: true });

    // Tombol Aksi Modal
    const actionArea = document.getElementById('modalActionButtons');
    if (actionArea) {
      if (status === 'available') {
        actionArea.innerHTML = `
          <button type="button" class="btn btn-outline-secondary rounded-pill px-4" data-bs-dismiss="modal">
            Kembali ke Peta
          </button>
          <button type="button" class="btn btn-sibaca-yellow px-4 py-2" id="btnStartQuestAction">
            <span>Mulai Misi</span>
            <i class="bi bi-arrow-right ms-1"></i>
          </button>
        `;
        document.getElementById('btnStartQuestAction').addEventListener('click', () => {
          const bsModal = bootstrap.Modal.getInstance(modalEl);
          if (bsModal) bsModal.hide();
          startQuestMission(level.id);
        });
      } else if (status === 'in_progress') {
        actionArea.innerHTML = `
          <button type="button" class="btn btn-outline-secondary rounded-pill px-4" data-bs-dismiss="modal">
            Kembali ke Peta
          </button>
          <button type="button" class="btn btn-warning rounded-pill px-4 py-2 fw-bold text-dark" id="btnResumeQuestAction">
            <i class="bi bi-search me-1"></i> Lanjutkan Investigasi
          </button>
        `;
        document.getElementById('btnResumeQuestAction').addEventListener('click', () => {
          const bsModal = bootstrap.Modal.getInstance(modalEl);
          if (bsModal) bsModal.hide();
          showInvestigationView(level);
        });
      } else if (status === 'submitted') {
        actionArea.innerHTML = `
          <button type="button" class="btn btn-outline-secondary rounded-pill px-4" data-bs-dismiss="modal">
            Kembali ke Peta
          </button>
          <button type="button" class="btn btn-purple rounded-pill px-4 py-2 text-white" style="background:#7c3aed;" id="btnReviewSubmittedAction">
            <i class="bi bi-file-earmark-text me-1"></i> Buka Formulir Laporan
          </button>
        `;
        document.getElementById('btnReviewSubmittedAction').addEventListener('click', () => {
          const bsModal = bootstrap.Modal.getInstance(modalEl);
          if (bsModal) bsModal.hide();
          showReportFormView(level);
        });
      } else {
        // completed
        actionArea.innerHTML = `
          <button type="button" class="btn btn-outline-secondary rounded-pill px-4" data-bs-dismiss="modal">
            Kembali ke Peta
          </button>
          <button type="button" class="btn btn-outline-primary rounded-pill px-4" id="btnReviewQuestAction">
            <i class="bi bi-eye me-1"></i> Tinjau Ulang Misi
          </button>
        `;
        document.getElementById('btnReviewQuestAction').addEventListener('click', () => {
          const bsModal = bootstrap.Modal.getInstance(modalEl);
          if (bsModal) bsModal.hide();
          showInvestigationView(level);
        });
      }
    }

    const modal = new bootstrap.Modal(modalEl);
    modal.show();
  }

  // ==========================================
  // MEMULAI MISI QUEST
  // ==========================================
  function startQuestMission(levelId) {
    if (gameState.levels[levelId].status === 'available') {
      gameState.levels[levelId].status = 'in_progress';
      saveState();
      renderAll();
    }

    window.SIBACA?.playSuccessChime();
    window.SIBACA?.showSibacaToast(
      `Misi Level ${levelId} Dimulai!`,
      `Status Level ${levelId} kini "Sedang Diselidiki". Silakan periksa petunjuk di Mode Investigasi!`,
      'info'
    );

    const level = window.QUEST_LEVELS_DATA.find(l => l.id === levelId);
    showInvestigationView(level);
  }

  // ==========================================
  // VIEW: MODE INVESTIGASI REAL-LIFE DINAMIS
  // ==========================================
  function renderProgressiveClues(level) {
    const cluesContainer = document.getElementById('invCluesList');
    const clueProgressBadge = document.getElementById('invClueProgressBadge');
    if (!cluesContainer) return;

    const clues = Array.isArray(level.clues) ? level.clues : [];
    const total = clues.length;
    if (!revealedCluesByLevel[level.id] || revealedCluesByLevel[level.id] < 1) {
      revealedCluesByLevel[level.id] = 1;
    }
    const revealedCount = Math.min(revealedCluesByLevel[level.id], total);

    if (clueProgressBadge) {
      clueProgressBadge.textContent = `${revealedCount}/${total} Terbuka`;
    }

    cluesContainer.innerHTML = '';

    clues.forEach((c, idx) => {
      if (idx < revealedCount) {
        const clueCard = document.createElement('div');
        clueCard.className = 'clue-card-item';
        clueCard.innerHTML = `
          <span class="clue-badge">${esc(c.label)}</span>
          <p class="small text-secondary mb-0">${esc(c.text)}</p>
        `;
        cluesContainer.appendChild(clueCard);
      } else if (idx === revealedCount) {
        const lockedCard = document.createElement('div');
        lockedCard.className = 'clue-locked-card';
        lockedCard.innerHTML = `
          <div class="small text-secondary">
            <i class="bi bi-lock-fill text-warning me-1"></i>
            <strong>Petunjuk ${idx + 1}</strong> masih tertutup. Buka jika butuh bantuan tambahan!
          </div>
          <button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-3 fw-semibold" id="btnRevealNextClue">
            <i class="bi bi-unlock-fill me-1"></i> Buka Petunjuk ${idx + 1}
          </button>
        `;
        cluesContainer.appendChild(lockedCard);
      } else {
        const laterCard = document.createElement('div');
        laterCard.className = 'clue-locked-card opacity-75';
        laterCard.innerHTML = `
          <div class="small text-muted">
            <i class="bi bi-lock-fill me-1"></i>
            <strong>Petunjuk ${idx + 1}</strong> akan terbuka setelah Petunjuk ${idx}.
          </div>
        `;
        cluesContainer.appendChild(laterCard);
      }
    });

    if (revealedCount < total) {
      const btnNext = document.getElementById('btnRevealNextClue');
      if (btnNext) {
        btnNext.addEventListener('click', () => {
          revealedCluesByLevel[level.id] = revealedCount + 1;
          window.SIBACA?.playSuccessChime?.();
          renderProgressiveClues(level);
        });
      }

      const showAllWrap = document.createElement('div');
      showAllWrap.className = 'text-end mt-1';
      showAllWrap.innerHTML = `
        <button type="button" class="btn btn-sm btn-link text-decoration-none small fw-semibold" id="btnRevealAllClues">
          <i class="bi bi-eye me-1"></i> Buka Semua Petunjuk (${total})
        </button>
      `;
      cluesContainer.appendChild(showAllWrap);
      document.getElementById('btnRevealAllClues').addEventListener('click', () => {
        revealedCluesByLevel[level.id] = total;
        renderProgressiveClues(level);
      });
    }
  }

  function showInvestigationView(level) {
    window.SIBACA?.stopSpeech?.();
    currentActiveLevel = level;
    gameState.activeLevelId = level.id;

    // Sembunyikan bagian lain
    hideAllGameSections();

    const invSec = document.getElementById('investigationSection');
    if (!invSec) return;

    invSec.classList.remove('d-none');
    invSec.classList.add('animate-fade-in');

    const breadcrumb = document.getElementById('breadcrumbActiveItem');
    if (breadcrumb) {
      breadcrumb.textContent = `Mode Investigasi: Level ${level.levelNumber} - ${level.title}`;
    }

    // Populate data level
    document.getElementById('invLevelBadge').textContent = `Mode Investigasi Lapangan: Level ${level.levelNumber}`;
    document.getElementById('invHeading').textContent = level.title;
    document.getElementById('invLocationText').textContent = level.location;
    document.getElementById('invSafetyNotice').textContent = level.safetyNotes;

    const invObjectiveEl = document.getElementById('invMissionObjective');
    if (invObjectiveEl) {
      invObjectiveEl.textContent = level.learningObjective;
    }

    // Render Petunjuk Bertahap
    renderProgressiveClues(level);

    // Wire TTS Bacakan Petunjuk di Mode Investigasi
    const btnInvTts = document.getElementById('btnInvTts');
    if (btnInvTts) {
      btnInvTts.onclick = function () {
        const clues = Array.isArray(level.clues) ? level.clues : [];
        const revealedCount = Math.min(revealedCluesByLevel[level.id] || 1, clues.length);
        const visibleCluesText = clues.slice(0, revealedCount).map(c => `${c.label}: ${c.text}`).join('. ');
        const textToRead = `Level ${level.levelNumber}: ${level.title}. Lokasi di ${level.location}. Tujuan misi: ${level.learningObjective}. Aturan keselamatan: ${level.safetyNotes}. ${visibleCluesText}`;
        window.SIBACA?.speakText(textToRead, btnInvTts, document.getElementById('invCluesList'));
      };
    }

    // Render Tasks Checklist
    const tasksContainer = document.getElementById('invTasksChecklist');
    if (tasksContainer) {
      tasksContainer.innerHTML = '';
      if (level.tasks && level.tasks.length > 0) {
        level.tasks.forEach((t, idx) => {
          const chkId = `chk_task_${level.id}_${idx + 1}`;
          const label = document.createElement('label');
          label.className = 'task-checklist-item';
          label.setAttribute('for', chkId);
          label.innerHTML = `
            <input class="form-check-input mt-1" type="checkbox" id="${chkId}" onchange="toggleChecklistItem(this)">
            <span class="small fw-semibold text-secondary">${idx + 1}. ${esc(t)}</span>
          `;
          tasksContainer.appendChild(label);
        });
      }
    }

    window.scrollTo({ top: 120, behavior: 'smooth' });
  }

  // Toggle checklist
  window.toggleChecklistItem = function (checkbox) {
    const parentLabel = checkbox.closest('.task-checklist-item');
    if (checkbox.checked) {
      parentLabel.classList.add('checked');
      window.SIBACA?.playSuccessChime();
    } else {
      parentLabel.classList.remove('checked');
    }
  };

  // Dari Mode Investigasi -> Buka Form Laporan Detektif
  window.goToReportForm = function () {
    if (!currentActiveLevel) {
      currentActiveLevel = window.QUEST_LEVELS_DATA[0];
    }
    showReportFormView(currentActiveLevel);
  };

  // Kembali ke Mode Investigasi dari Form
  window.goToInvestigation = function () {
    if (!currentActiveLevel) {
      currentActiveLevel = window.QUEST_LEVELS_DATA[0];
    }
    showInvestigationView(currentActiveLevel);
  };

  // Kembali ke Peta dari manapun
  window.backToMap = function () {
    switchGameTab('map');
  };

  // ==========================================
  // VIEW: FORMULIR LAPORAN DETEKTIF DINAMIS
  // ==========================================
  function showReportFormView(level) {
    window.SIBACA?.stopSpeech?.();
    currentActiveLevel = level;
    gameState.activeLevelId = level.id;

    hideAllGameSections();

    const repSec = document.getElementById('reportSection');
    if (!repSec) return;

    repSec.classList.remove('d-none');
    repSec.classList.add('animate-fade-in');

    const breadcrumb = document.getElementById('breadcrumbActiveItem');
    if (breadcrumb) {
      breadcrumb.textContent = `Laporan Detektif: Level ${level.levelNumber} - ${level.title}`;
    }

    // Populate Headers
    document.getElementById('reportBadgeTitle').textContent = `Formulir Bukti Detektif: Level ${level.levelNumber}`;
    document.getElementById('reportHeading').textContent = `Laporan Temuan: ${level.title}`;
    document.getElementById('reportLocationName').textContent = level.location;

    // Populate Hidden Form Inputs
    const form = document.getElementById('formLaporanDetektif');
    form.reset();
    form.classList.remove('was-validated');

    document.getElementById('report_level_id').value = level.id;
    document.getElementById('report_quest_id').value = `quest_lvl_${level.id}`;
    document.getElementById('report_tahap_quest').value = 'laporan_temuan';
    document.getElementById('report_status_transisi').value = 'submitted';

    // Populate Question Prompt
    const qData = level.questions;
    document.getElementById('reportQuestionPrompt').textContent = `2. ${qData.prompt}`;

    // Populate Dynamic Radio Choices
    const radioContainer = document.getElementById('radioJawabanQuestGroup');
    radioContainer.innerHTML = '';

    qData.options.forEach(opt => {
      const radioId = `jawaban_quest_${opt.value}`;
      const label = document.createElement('label');
      label.className = 'choice-card-option';
      label.setAttribute('for', radioId);
      label.innerHTML = `
        <input type="radio" name="jawaban_quest" id="${radioId}" value="${esc(opt.value)}" required>
        <span class="choice-card-body py-2">
          <span class="choice-radio-indicator"></span>
          <span><strong>${esc(opt.value)}.</strong> ${esc(opt.text)}</span>
        </span>
      `;
      radioContainer.appendChild(label);
    });

    // Comprehension prompt
    document.getElementById('reportComprehensionLabel').textContent = `3. ${qData.comprehensionPrompt}`;

    // Placeholders tailored to location
    document.getElementById('hasil_pengamatan').placeholder = `Tuliskan hasil pengamatan objek nyata yang kamu temukan di ${level.location}...`;

    // Radio error feedback hide
    const radioError = document.getElementById('radioErrorFeedback');
    if (radioError) radioError.classList.add('d-none');

    // Jika siswa sebelumnya sudah submit laporan untuk level ini, isi kembali nilainya
    const existingSub = gameState.levels[level.id]?.submissionData;
    if (existingSub) {
      document.getElementById('hasil_pengamatan').value = existingSub.observation || '';
      document.getElementById('jawaban_pemahaman').value = existingSub.comprehension || '';
      document.getElementById('kesimpulan_siswa').value = existingSub.conclusion || '';
      document.getElementById('catatan_siswa').value = existingSub.notes || '';

      const matchedRadio = form.querySelector(`input[name="jawaban_quest"][value="${existingSub.answer}"]`);
      if (matchedRadio) matchedRadio.checked = true;
    }

    window.scrollTo({ top: 120, behavior: 'smooth' });
  }

  // ==========================================
  // VALIDASI FORM & EVALUASI JAWABAN
  // ==========================================
  function setupFormValidation() {
    const form = document.getElementById('formLaporanDetektif');
    if (!form) return;

    form.addEventListener('submit', function (e) {
      e.preventDefault();

      // Cek radio button
      const selectedRadio = form.querySelector('input[name="jawaban_quest"]:checked');
      const radioError = document.getElementById('radioErrorFeedback');

      let isRadioValid = true;
      if (!selectedRadio) {
        isRadioValid = false;
        if (radioError) radioError.classList.remove('d-none');
      } else {
        if (radioError) radioError.classList.add('d-none');
      }

      // Validasi form HTML5
      if (!form.checkValidity() || !isRadioValid) {
        form.classList.add('was-validated');
        window.SIBACA?.showSibacaToast(
          'Form Belum Lengkap',
          'Silakan isi seluruh kolom pengamatan dan pilih salah satu jawaban benda!',
          'warning'
        );
        return;
      }

      // Ambil nilai data laporan
      const observation = document.getElementById('hasil_pengamatan').value.trim();
      const comprehension = document.getElementById('jawaban_pemahaman').value.trim();
      const conclusion = document.getElementById('kesimpulan_siswa').value.trim();
      const notes = document.getElementById('catatan_siswa').value.trim();
      const answer = selectedRadio.value;

      const subData = {
        observation,
        comprehension,
        conclusion,
        notes,
        answer,
        submittedAt: new Date().toISOString()
      };

      // Simpan transisi status 'submitted'
      const levelId = currentActiveLevel ? currentActiveLevel.id : parseInt(document.getElementById('report_level_id').value, 10);
      gameState.levels[levelId].status = 'submitted';
      gameState.levels[levelId].submissionData = subData;
      saveState();

      // Evaluasi jawaban
      evaluateQuestSubmission(levelId, subData);
    });
  }

  // ==========================================
  // EVALUASI JAWABAN SISWA & HASIL MISI
  // ==========================================
  function evaluateQuestSubmission(levelId, subData) {
    const level = window.QUEST_LEVELS_DATA.find(l => l.id === levelId);
    if (!level) return;

    const correctOption = level.questions.correctOption;
    const isCorrect = subData.answer === correctOption;

    // Catat percobaan
    gameState.levels[levelId].attempts = (gameState.levels[levelId].attempts || 0) + 1;

    // Sembunyikan form laporan, tampilkan section hasil
    hideAllGameSections();

    const resSec = document.getElementById('resultSection');
    if (!resSec) return;

    resSec.classList.remove('d-none');
    resSec.classList.add('animate-fade-in');

    const iconDisc = document.getElementById('resultIconDisc');
    const heading = document.getElementById('resultHeading');
    const subtitle = document.getElementById('resultSubtitle');
    const explanation = document.getElementById('resultExplanation');
    const rewardBox = document.getElementById('resultRewardBox');
    const hintBox = document.getElementById('resultHintBox');
    const actionBtns = document.getElementById('resultActionButtons');

    // Temukan teks opsi yang dipilih
    const selectedOptionObj = level.questions.options.find(o => o.value === subData.answer);
    const selectedOptionText = selectedOptionObj ? selectedOptionObj.text : subData.answer;

    if (isCorrect) {
      // ===================================
      // JAWABAN BENAR!
      // ===================================
      window.SIBACA?.playSuccessChime();

      const wasCompleted = gameState.levels[levelId].status === 'completed';
      gameState.levels[levelId].status = 'completed';

      // Hadiah XP & Buka Level Berikutnya
      if (!wasCompleted) {
        gameState.totalXP += level.rewardXP;

        // Tambah lencana jika belum ada
        if (!gameState.badges.includes(level.badge.id)) {
          gameState.badges.push(level.badge.id);
        }

        // Simpan ke Jurnal Bukti
        const existingEntryIndex = gameState.evidenceLog.findIndex(e => e.levelId === levelId);
        const evidenceEntry = {
          levelId: level.id,
          levelNumber: level.levelNumber,
          title: level.title,
          location: level.location,
          observation: subData.observation,
          answer: subData.answer,
          answerText: selectedOptionText,
          comprehension: subData.comprehension,
          conclusion: subData.conclusion,
          notes: subData.notes,
          xpEarned: level.rewardXP,
          badge: level.badge,
          dateString: new Date().toLocaleDateString('id-ID', {
            day: 'numeric',
            month: 'long',
            year: 'numeric',
            hour: '2-digit',
            minute: '2-digit'
          })
        };

        if (existingEntryIndex >= 0) {
          gameState.evidenceLog[existingEntryIndex] = evidenceEntry;
        } else {
          gameState.evidenceLog.push(evidenceEntry);
        }

        // Buka Level Berikutnya jika masih locked!
        if (levelId < 10) {
          const nextLvlId = levelId + 1;
          if (gameState.levels[nextLvlId].status === 'locked') {
            gameState.levels[nextLvlId].status = 'available';
          }
        }
      }

      saveState();
      renderAll();

      iconDisc.style.background = '#10b981';
      iconDisc.innerHTML = '<i class="bi bi-award-fill"></i>';

      heading.className = 'h3 fw-bold text-success mb-2';
      heading.textContent = `MISI LEVEL ${level.levelNumber} BERHASIL DIPECAHKAN! 🏆`;

      subtitle.textContent = `Luar biasa, Detektif! Kamu berhasil menemukan bukti dan menghubungkan informasi teks dengan objek nyata di ${level.location}.`;

      explanation.innerHTML = `
        <div class="p-3 bg-light rounded-4 text-start mb-3 border">
          <strong class="text-navy d-block mb-1"><i class="bi bi-check-circle-fill text-success me-1"></i>Analisis Bukti Tersurat & Tersirat:</strong>
          <p class="small text-secondary mb-2">
            Jawaban <strong>${esc(subData.answer)}. ${esc(selectedOptionText)}</strong> adalah jawaban yang tepat!
          </p>
          <p class="small text-secondary mb-0">
            <strong>Kriteria Kelulusan:</strong> ${esc(level.passCriteria)}
          </p>
        </div>
      `;

      const safeColor = safeHexColor(level.badge?.color, '#0284c7');
      const safeIcon = safeBiIcon(level.badge?.icon, 'bi-award-fill');
      const safeXp = Math.max(0, parseInt(level.rewardXP, 10) || 0);

      rewardBox.classList.remove('d-none');
      rewardBox.innerHTML = `
        <div class="p-3 bg-warning-subtle border border-warning rounded-4 mb-3 d-flex align-items-center justify-content-between flex-wrap gap-2 badge-pop-animate">
          <div class="d-flex align-items-center gap-3">
            <div class="badge-icon-disc" style="background: ${safeColor}; width: 54px; height: 54px; font-size: 1.8rem; flex-shrink:0;">
              <i class="bi ${safeIcon}"></i>
            </div>
            <div class="text-start">
              <span class="badge bg-warning text-dark fw-bold mb-1">Lencana Diraih: ${esc(level.badge.name)}</span>
              <div class="small text-secondary">${esc(level.badge.description)}</div>
            </div>
          </div>
          <div class="text-end">
            <span class="badge bg-primary text-white fs-6 px-3 py-2 rounded-pill">+${safeXp} XP</span>
          </div>
        </div>
      `;

      hintBox.classList.add('d-none');

      // Tombol Aksi Lanjut
      if (levelId < 10) {
        const nextQuest = window.QUEST_LEVELS_DATA.find(q => q.id === levelId + 1);
        actionBtns.innerHTML = `
          <button type="button" class="btn btn-outline-secondary rounded-pill px-4" onclick="backToMap()">
            <i class="bi bi-map-fill me-1"></i> Kembali ke Peta
          </button>
          <button type="button" class="btn btn-sibaca-yellow px-4 py-2" onclick="openNextQuestDirectly(${levelId + 1})">
            <span>Lanjut ke Level ${levelId + 1}: ${esc(nextQuest ? nextQuest.title : 'Level Berikutnya')}</span>
            <i class="bi bi-arrow-right ms-1"></i>
          </button>
        `;
      } else {
        // Level 10 Puncak!
        actionBtns.innerHTML = `
          <button type="button" class="btn btn-outline-secondary rounded-pill px-4" onclick="backToMap()">
            <i class="bi bi-map-fill me-1"></i> Kembali ke Peta
          </button>
          <button type="button" class="btn btn-warning rounded-pill px-4 py-2 fw-bold text-dark" onclick="switchGameTab('badges')">
            <i class="bi bi-trophy-fill me-1"></i> Lihat Gelar Master Detektif SIBACA!
          </button>
        `;
      }

      window.SIBACA?.showSibacaToast(
        'Misi Tuntas!',
        `Level ${levelId} Selesai! Kamu mendapatkan +${level.rewardXP} XP dan lencana baru!`,
        'success'
      );

    } else {
      // ===================================
      // JAWABAN SALAH (RAMAH ANAK SD)
      // ===================================
      iconDisc.style.background = '#f59e0b';
      iconDisc.innerHTML = '<i class="bi bi-lightbulb-fill"></i>';

      heading.className = 'h3 fw-bold text-warning-emphasis mb-2';
      heading.textContent = 'Hampir Tepat! Yuk Cek Lagi 🔍';

      subtitle.textContent = `Semangat, Detektif! Pilihanmu belum cocok dengan ciri di ${level.location}. Ayo baca petunjuk tambahan di bawah lalu coba lagi.`;

      explanation.innerHTML = `
        <div class="p-3 bg-light rounded-4 text-start mb-3 border">
          <strong class="text-navy d-block mb-1"><i class="bi bi-chat-heart-fill text-warning me-1"></i>Catatan untuk Detektif:</strong>
          <p class="small text-secondary mb-0">
            Kamu tadi memilih <strong>${esc(subData.answer)}. ${esc(selectedOptionText)}</strong>. Tidak apa-apa! Cek lagi bacaan petunjuk dari guru ya.
          </p>
        </div>
      `;

      rewardBox.classList.add('d-none');

      // Tampilkan petunjuk bertahap (Hints)
      const currentAttempt = gameState.levels[levelId].attempts;
      const hintText = (currentAttempt === 1 && level.hints && level.hints.length > 0)
        ? level.hints[0]
        : (level.hints && level.hints.length > 1 ? level.hints[1] : (level.hints ? level.hints[0] : 'Baca kembali teks petunjuk pelan-pelan ya.'));

      hintBox.classList.remove('d-none');
      hintBox.innerHTML = `
        <div class="p-3 bg-info-subtle border border-info rounded-4 text-start mb-3">
          <div class="fw-bold text-primary mb-1">
            <i class="bi bi-lightbulb-fill text-warning me-1"></i>Petunjuk Tambahan (Percobaan ke-${currentAttempt}):
          </div>
          <p class="small text-secondary mb-0">${esc(hintText)}</p>
        </div>
      `;

      actionBtns.innerHTML = `
        <button type="button" class="btn btn-outline-secondary rounded-pill px-4" onclick="backToMap()">
          <i class="bi bi-map-fill me-1"></i> Kembali ke Peta
        </button>
        <button type="button" class="btn btn-sibaca-yellow px-4 py-2" onclick="retryReportForm()">
          <i class="bi bi-arrow-repeat me-1"></i> Coba Jawab Lagi
        </button>
      `;

      window.SIBACA?.showSibacaToast('Hampir Tepat!', 'Baca petunjuk tambahan lalu pilih jawaban yang paling cocok ya!', 'warning');
    }

    window.scrollTo({ top: 120, behavior: 'smooth' });
  }

  // Coba lagi form setelah jawaban salah
  window.retryReportForm = function () {
    if (!currentActiveLevel) {
      currentActiveLevel = window.QUEST_LEVELS_DATA[0];
    }
    showReportFormView(currentActiveLevel);
  };

  // Langsung buka level berikutnya
  window.openNextQuestDirectly = function (nextLevelId) {
    const nextQuest = window.QUEST_LEVELS_DATA.find(q => q.id === nextLevelId);
    if (nextQuest) {
      switchGameTab('map');
      setTimeout(() => {
        openLevelDetailModal(nextQuest);
      }, 300);
    }
  };

  // ==========================================
  // VIEW: GALERI LENCANA DETEKTIF
  // ==========================================
  function renderBadgeGallery() {
    const container = document.getElementById('badgesGridContainer');
    if (!container || !window.QUEST_LEVELS_DATA) return;

    container.innerHTML = '';

    window.QUEST_LEVELS_DATA.forEach(level => {
      const isUnlocked = gameState.badges?.includes(level.badge.id) || gameState.levels[level.id]?.status === 'completed';

      const safeColor = safeHexColor(level.badge?.color, '#0284c7');
      const safeIcon = safeBiIcon(level.badge?.icon, 'bi-award-fill');
      const safeXp = Math.max(0, parseInt(level.rewardXP, 10) || 0);
      const safeLvlNum = Math.max(1, parseInt(level.id, 10) || 1);

      const col = document.createElement('div');
      col.className = 'col-lg-4 col-md-6';
      col.innerHTML = `
        <div class="badge-item-slot ${isUnlocked ? 'unlocked' : 'locked'}">
          <div class="badge-icon-disc" style="background: ${isUnlocked ? safeColor : '#cbd5e1'};">
            <i class="bi ${safeIcon}"></i>
          </div>
          <h4 class="fs-6 fw-bold text-navy mb-1 mt-1">${esc(level.badge.name)}</h4>
          <span class="badge ${isUnlocked ? 'bg-success-subtle text-success border border-success' : 'bg-light text-muted border'} rounded-pill small mb-2">
            ${isUnlocked ? '<i class="bi bi-check-circle-fill me-1"></i>Terbuka' : '<i class="bi bi-lock-fill me-1"></i>Terkunci (Level ' + safeLvlNum + ')'}
          </span>
          <p class="small text-secondary mb-1" style="font-size: 0.78rem;">${esc(level.badge.description)}</p>
          <div class="small fw-semibold text-primary mt-auto">+${safeXp} XP</div>
        </div>
      `;
      container.appendChild(col);
    });
  }

  // ==========================================
  // VIEW: JURNAL BUKTI PENYELIDIKAN SISWA
  // ==========================================
  function renderEvidenceJournal() {
    const container = document.getElementById('evidenceLogContainer');
    const emptyState = document.getElementById('evidenceEmptyState');
    if (!container) return;

    container.innerHTML = '';

    const logs = gameState.evidenceLog || [];
    if (logs.length === 0) {
      if (emptyState) emptyState.classList.remove('d-none');
      return;
    }

    if (emptyState) emptyState.classList.add('d-none');

    logs.forEach(log => {
      const card = document.createElement('div');
      card.className = 'evidence-journal-card status-completed mb-3';
      card.innerHTML = `
        <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-2">
          <div>
            <span class="badge bg-primary text-white rounded-pill px-3 py-1 small fw-bold mb-1">
              Level ${esc(log.levelNumber)}
            </span>
            <h4 class="h5 fw-bold text-navy mb-0">${esc(log.title)}</h4>
            <div class="small text-muted">
              <i class="bi bi-geo-alt-fill text-danger me-1"></i>Lokasi: <strong>${esc(log.location)}</strong> &bull; Waktu: ${esc(log.dateString || '-')}
            </div>
          </div>
          <div class="text-end">
            <span class="badge bg-success-subtle text-success border border-success rounded-pill px-3 py-1">
              <i class="bi bi-check-circle-fill me-1"></i>Bukti Terverifikasi (+${esc(log.xpEarned)} XP)
            </span>
          </div>
        </div>

        <div class="p-3 bg-light rounded-3 border mb-2">
          <div class="small mb-1 text-secondary">
            <strong>Hasil Pengamatan Nyata:</strong> ${esc(log.observation)}
          </div>
          <div class="small mb-1 text-secondary">
            <strong>Jawaban Identifikasi:</strong> <span class="badge bg-info-subtle text-info-emphasis">${esc(log.answer)}</span> ${esc(log.answerText || '')}
          </div>
          <div class="small mb-1 text-secondary">
            <strong>Bukti Informasi Teks:</strong> ${esc(log.comprehension || '-')}
          </div>
          <div class="small text-secondary">
            <strong>Kesimpulan Penalaran Siswa:</strong> ${esc(log.conclusion || '-')}
          </div>
        </div>

        ${log.badge ? `
          <div class="d-flex align-items-center gap-2 small text-muted">
            <i class="bi ${esc(log.badge.icon)} text-warning fs-5"></i>
            <span>Lencana: <strong>${esc(log.badge.name)}</strong></span>
          </div>
        ` : ''}
      `;
      container.appendChild(card);
    });
  }

  // ==========================================
  // PANEL GURU (DEMO KONFIGURASI MISI)
  // ==========================================
  function setupTeacherForm() {
    const levelSelector = document.getElementById('teacherLevelSelect');
    if (levelSelector) {
      levelSelector.addEventListener('change', function () {
        const lvlId = parseInt(this.value, 10);
        populateTeacherFormWithLevel(lvlId);
      });
    }

    const teacherForm = document.getElementById('formKelolaMisiGuru');
    if (!teacherForm) return;

    teacherForm.addEventListener('submit', function (e) {
      e.preventDefault();

      if (!teacherForm.checkValidity()) {
        teacherForm.classList.add('was-validated');
        window.SIBACA?.showSibacaToast('Form Guru Belum Lengkap', 'Silakan lengkapi seluruh kolom wajib sebelum menyimpan misi.', 'warning');
        return;
      }

      const lvlId = parseInt(document.getElementById('teacher_level_id').value, 10);
      const quest = window.QUEST_LEVELS_DATA.find(q => q.id === lvlId);
      if (!quest) return;

      // Ambil nilai dari input form guru
      const title = document.getElementById('teacher_judul_quest').value.trim();
      const location = document.getElementById('teacher_lokasi_quest').value.trim();
      const learningObjective = document.getElementById('teacher_tujuan_pembelajaran').value.trim();
      const difficulty = document.getElementById('teacher_tingkat_kesulitan').value;
      const estimatedMinutes = parseInt(document.getElementById('teacher_estimasi_menit').value, 10) || 15;
      const equipmentStr = document.getElementById('teacher_peralatan_dibutuhkan').value.trim();
      const safetyNotes = document.getElementById('teacher_catatan_keselamatan').value.trim();
      const clueText = document.getElementById('teacher_teks_petunjuk').value.trim();
      const tasksStr = document.getElementById('teacher_daftar_tugas').value.trim();
      const prompt = document.getElementById('teacher_pertanyaan_quest').value.trim();
      const optA = document.getElementById('teacher_opsi_a').value.trim();
      const optB = document.getElementById('teacher_opsi_b').value.trim();
      const optC = document.getElementById('teacher_opsi_c').value.trim();
      const optD = document.getElementById('teacher_opsi_d').value.trim();
      const correctOption = document.getElementById('teacher_kunci_jawaban_acuan').value;
      const compPrompt = document.getElementById('teacher_pertanyaan_pemahaman_esai').value.trim();
      const hint1 = document.getElementById('teacher_hint_1').value.trim();
      const hint2 = document.getElementById('teacher_hint_2').value.trim();
      const rewardXP = parseInt(document.getElementById('teacher_reward_xp').value, 10) || 100;
      const badgeName = document.getElementById('teacher_nama_lencana').value.trim();
      const statusPublikasi = document.getElementById('teacher_status_publikasi').value;

      // Parsing multi-baris clues "[Label]: teks"
      const cluesArr = clueText.split('\n').map(line => line.trim()).filter(Boolean).map((line, idx) => {
        const match = line.match(/^\[([^\]]+)\]:\s*(.+)$/);
        if (match) {
          return { label: match[1].trim(), text: match[2].trim() };
        }
        return { label: `Petunjuk ${idx + 1}`, text: line };
      });

      // Parsing checklist tugas (per baris)
      const tasksArr = tasksStr.split('\n').map(t => t.replace(/^\d+[\.\)]\s*/, '').trim()).filter(Boolean);

      // Simpan override
      const overrideObj = {
        title,
        location,
        learningObjective,
        difficulty,
        estimatedMinutes,
        equipment: equipmentStr ? equipmentStr.split(',').map(s => s.trim()).filter(Boolean) : quest.equipment,
        safetyNotes,
        rewardXP,
        clues: cluesArr.length > 0 ? cluesArr : quest.clues,
        tasks: tasksArr.length > 0 ? tasksArr : quest.tasks,
        questions: {
          prompt,
          options: [
            { value: 'A', text: optA },
            { value: 'B', text: optB },
            { value: 'C', text: optC },
            { value: 'D', text: optD }
          ],
          correctOption,
          comprehensionPrompt: compPrompt
        },
        hints: [hint1, hint2].filter(Boolean),
        badge: {
          ...quest.badge,
          name: badgeName || quest.badge.name
        },
        statusPublikasi
      };

      if (!gameState.teacherOverrides) gameState.teacherOverrides = {};
      gameState.teacherOverrides[lvlId] = overrideObj;

      // Simpan state
      saveState();
      applyTeacherOverrides();
      renderAll();

      window.SIBACA?.playSuccessChime();
      window.SIBACA?.showSibacaToast(
        'Konfigurasi Misi Disimpan!',
        `Data Level ${lvlId} (${title}) berhasil diperbarui dan diterapkan ke demo petualangan.`,
        'success'
      );
    });
  }

  function populateTeacherFormWithLevel(levelId) {
    const quest = window.QUEST_LEVELS_DATA.find(q => q.id === levelId);
    if (!quest) return;

    const levelSelector = document.getElementById('teacherLevelSelect');
    if (levelSelector && String(levelSelector.value) !== String(quest.id)) {
      levelSelector.value = String(quest.id);
    }

    document.getElementById('teacher_level_id').value = quest.id;
    document.getElementById('teacher_judul_quest').value = quest.title;
    document.getElementById('teacher_lokasi_quest').value = quest.location;
    document.getElementById('teacher_tujuan_pembelajaran').value = quest.learningObjective;
    document.getElementById('teacher_tingkat_kesulitan').value = quest.difficulty;
    document.getElementById('teacher_estimasi_menit').value = quest.estimatedMinutes;
    document.getElementById('teacher_peralatan_dibutuhkan').value = Array.isArray(quest.equipment) ? quest.equipment.join(', ') : quest.equipment;
    document.getElementById('teacher_catatan_keselamatan').value = quest.safetyNotes;

    // Clue
    const clueText = quest.clues && quest.clues.length > 0 ? quest.clues.map(c => `[${c.label}]: ${c.text}`).join('\n') : '';
    document.getElementById('teacher_teks_petunjuk').value = clueText;

    // Tasks (1 baris per tugas)
    const tasksText = Array.isArray(quest.tasks) ? quest.tasks.join('\n') : '';
    document.getElementById('teacher_daftar_tugas').value = tasksText;

    // Questions
    document.getElementById('teacher_pertanyaan_quest').value = quest.questions.prompt;
    document.getElementById('teacher_opsi_a').value = quest.questions.options[0]?.text || '';
    document.getElementById('teacher_opsi_b').value = quest.questions.options[1]?.text || '';
    document.getElementById('teacher_opsi_c').value = quest.questions.options[2]?.text || '';
    document.getElementById('teacher_opsi_d').value = quest.questions.options[3]?.text || '';
    document.getElementById('teacher_kunci_jawaban_acuan').value = quest.questions.correctOption;
    document.getElementById('teacher_pertanyaan_pemahaman_esai').value = quest.questions.comprehensionPrompt;

    // Hints
    document.getElementById('teacher_hint_1').value = quest.hints[0] || '';
    document.getElementById('teacher_hint_2').value = quest.hints[1] || '';

    // Rewards & Badge
    document.getElementById('teacher_reward_xp').value = quest.rewardXP;
    document.getElementById('teacher_nama_lencana').value = quest.badge.name;

    // Status publikasi
    const override = gameState.teacherOverrides?.[levelId];
    document.getElementById('teacher_status_publikasi').value = override?.statusPublikasi || 'dipublikasikan';
  }

  function showGameConfirmModal(title, bodyHtml, onConfirm) {
    const modalEl = document.getElementById('gameConfirmModal');
    if (!modalEl || !window.bootstrap?.Modal) return;

    document.getElementById('gameConfirmTitle').textContent = title;
    document.getElementById('gameConfirmBody').innerHTML = bodyHtml;

    const btnProceed = document.getElementById('btnGameConfirmProceed');
    const clonedBtn = btnProceed.cloneNode(true);
    btnProceed.parentNode.replaceChild(clonedBtn, btnProceed);

    const modal = bootstrap.Modal.getOrCreateInstance(modalEl);
    clonedBtn.addEventListener('click', () => {
      modal.hide();
      if (typeof onConfirm === 'function') onConfirm();
    });
    modal.show();
  }

  // Reset Konfigurasi Guru ke Bawaan
  window.resetTeacherFormToDefault = function () {
    const lvlId = parseInt(document.getElementById('teacher_level_id').value, 10);
    showGameConfirmModal(
      'Reset Konfigurasi Level',
      `<p class="mb-0">Kembalikan data <strong>Level ${esc(lvlId)}</strong> ke konfigurasi standar kurikulum SIBACA?</p>`,
      () => {
        if (gameState.teacherOverrides && gameState.teacherOverrides[lvlId]) {
          delete gameState.teacherOverrides[lvlId];
          saveState();
        }
        window.location.reload();
      }
    );
  };

  // Pratinjau Misi dari Panel Guru
  window.previewQuestFromTeacher = function () {
    const lvlId = parseInt(document.getElementById('teacher_level_id').value, 10);
    const quest = window.QUEST_LEVELS_DATA.find(q => q.id === lvlId);
    if (quest) {
      switchGameTab('map');
      setTimeout(() => {
        openLevelDetailModal(quest);
      }, 200);
    }
  };

  // ==========================================
  // RESET PROGRES DEMO DENGAN KONFIRMASI
  // ==========================================
  window.resetAdventureDemo = function () {
    showGameConfirmModal(
      'Reset Progres Petualangan Demo',
      `<p class="mb-2">Apakah kamu yakin ingin mereset seluruh progres petualangan?</p>
       <ul class="mb-0 ps-3">
         <li>Level 1 akan kembali tersedia</li>
         <li>Level 2 sampai 10 akan kembali terkunci</li>
         <li>XP, lencana, dan jurnal bukti akan dikosongkan.</li>
       </ul>`,
      () => {
        const preservedOverrides = gameState.teacherOverrides || {};
        gameState = JSON.parse(JSON.stringify(defaultState));
        gameState.teacherOverrides = preservedOverrides;
        saveState();
        switchGameTab('map');
        renderAll();

        window.SIBACA?.showSibacaToast(
          'Progres Direset',
          'Petualangan telah dikembalikan ke awal: Level 1 (Tersedia) dan Level 2-10 (Terkunci).',
          'info'
        );

        const modalEl = document.getElementById('levelDetailModal');
        const bsModal = modalEl ? bootstrap.Modal.getInstance(modalEl) : null;
        if (bsModal) bsModal.hide();
      }
    );
  };

  // Helper untuk menyembunyikan seluruh section game view
  function hideAllGameSections() {
    const sections = [
      'gameMapSection',
      'investigationSection',
      'reportSection',
      'resultSection',
      'badgeGallerySection',
      'evidenceJournalSection',
      'teacherPanelSection'
    ];
    sections.forEach(secId => {
      const el = document.getElementById(secId);
      if (el) el.classList.add('d-none');
    });
  }

})();
