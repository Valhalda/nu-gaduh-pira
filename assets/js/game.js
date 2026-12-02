/**
 * SIBACA Real-Life Adventure
 * Vanilla JavaScript Game Engine (Server-Synced via PHP Native & MySQL)
 *
 * Mengelola:
 * 1. State 10 Quest dari MySQL (locked, available, in_progress, submitted, completed)
 * 2. Prasyarat Progresi berurutan yang divalidasi di server
 * 3. Navigasi Tab: Peta Petualangan, Galeri Lencana, Jurnal Bukti, & Panel Guru (khusus Guru/Admin)
 * 4. Mode Investigasi Lapangan dengan clue bertahap & checklist tersimpan di MySQL
 * 5. Formulir Laporan Detektif dikirim ke server (penilaian, XP, badge, & hint 100% server-side)
 * 6. Penanganan loading, anti double-submit, & error jaringan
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

  function safeHexColor(val, fallback) {
    const raw = String(val || '').trim();
    return /^#[0-9a-fA-F]{3,8}$/.test(raw) ? raw : (fallback || '#0284c7');
  }

  function safeBiIcon(val, fallback) {
    const raw = String(val || '').trim();
    return /^bi-[a-z0-9-]+$/i.test(raw) ? raw : (fallback || 'bi-award-fill');
  }

  const isServerMode = Boolean(window.SIBACA_GAME_BOOTSTRAP || window.SIBACA_GAME_CONFIG);
  const gameConfig = window.SIBACA_GAME_CONFIG || {};
  const canAccessTeacherPanel = isServerMode ? Boolean(gameConfig.isTeacherOrAdmin) : true;
  const LOCAL_STORAGE_KEY = 'sibaca_real_life_adventure_v2';
  const endpoints = gameConfig.endpoints || {
    quests: 'api/quests.php',
    start: 'actions/quest_start.php',
    hint: 'actions/quest_hint.php',
    submit: 'actions/quest_submit.php',
    manage: 'actions/quest_manage.php'
  };

  let gameState = normalizeServerPayload(window.SIBACA_GAME_BOOTSTRAP || {});
  let currentActiveQuest = null;
  let activeTab = 'map';
  let isStartingQuest = false;
  let isRevealingClue = false;
  let isSavingChecklist = false;
  let pendingChecklistQuest = null;
  let isSubmittingReport = false;
  let isSavingTeacher = false;

  function loadLocalAdventureStore() {
    let store = null;
    try {
      const raw = localStorage.getItem(LOCAL_STORAGE_KEY);
      if (raw) store = JSON.parse(raw);
    } catch (e) {
      store = null;
    }
    if (!store || typeof store !== 'object') {
      store = {};
    }
    if (typeof store.totalXP !== 'number' || Number.isNaN(store.totalXP)) store.totalXP = 0;
    if (!Array.isArray(store.badges)) store.badges = [];
    if (!store.levels || typeof store.levels !== 'object') store.levels = {};
    if (!Array.isArray(store.evidenceLog)) store.evidenceLog = [];
    if (!store.teacherOverrides || typeof store.teacherOverrides !== 'object') store.teacherOverrides = {};

    const baseQuests = Array.isArray(window.QUEST_LEVELS_DATA) ? window.QUEST_LEVELS_DATA : [];
    baseQuests.forEach((q, idx) => {
      const lvl = q.levelNumber || (idx + 1);
      if (!store.levels[lvl] || typeof store.levels[lvl] !== 'object') {
        store.levels[lvl] = {
          status: idx === 0 ? 'available' : 'locked',
          revealedCluesCount: 1,
          completedTasks: [],
          attempts: 0,
          lastHint: '',
          submission: null
        };
      } else {
        if (!store.levels[lvl].status) {
          store.levels[lvl].status = idx === 0 ? 'available' : 'locked';
        }
        if (typeof store.levels[lvl].revealedCluesCount !== 'number' || store.levels[lvl].revealedCluesCount < 1) {
          store.levels[lvl].revealedCluesCount = 1;
        }
        if (!Array.isArray(store.levels[lvl].completedTasks)) {
          store.levels[lvl].completedTasks = [];
        }
      }
    });
    return store;
  }

  function saveLocalAdventureStore(store) {
    try {
      localStorage.setItem(LOCAL_STORAGE_KEY, JSON.stringify(store));
    } catch (e) {
      console.warn('Gagal menyimpan progres game ke localStorage:', e);
    }
  }

  function getEffectiveLocalQuestConfig(baseQ, store) {
    const lvl = baseQ.levelNumber || baseQ.id;
    const ov = store.teacherOverrides?.[lvl] || store.teacherOverrides?.[baseQ.id] || {};
    return {
      ...baseQ,
      ...ov,
      questions: ov.questions ? { ...baseQ.questions, ...ov.questions } : baseQ.questions,
      badge: ov.badge ? { ...baseQ.badge, ...ov.badge } : baseQ.badge
    };
  }

  function buildLocalGameState() {
    const store = loadLocalAdventureStore();
    const baseQuests = Array.isArray(window.QUEST_LEVELS_DATA) ? window.QUEST_LEVELS_DATA : [];

    let completedCount = 0;
    const quests = baseQuests.map((rawQ, idx) => {
      const q = getEffectiveLocalQuestConfig(rawQ, store);
      const lvl = q.levelNumber || (idx + 1);
      const lvlState = store.levels[lvl];
      if (lvlState.status === 'completed') completedCount++;

      const allClues = Array.isArray(q.clues) ? q.clues : [];
      const revealedCount = Math.min(allClues.length, Math.max(1, parseInt(lvlState.revealedCluesCount, 10) || 1));
      const completedTasks = Array.isArray(lvlState.completedTasks) ? lvlState.completedTasks : [];
      const rawTasks = Array.isArray(q.tasks) ? q.tasks : [];

      return {
        id: q.id,
        levelNumber: lvl,
        questCode: `quest_lvl_${lvl}`,
        title: q.title,
        location: q.location,
        description: q.description,
        learningObjective: q.learningObjective,
        difficulty: q.difficulty,
        estimatedMinutes: q.estimatedMinutes,
        equipment: Array.isArray(q.equipment) ? q.equipment : [],
        clues: allClues.slice(0, revealedCount),
        totalClues: allClues.length,
        revealedCluesCount: revealedCount,
        tasks: rawTasks.map((tText, tIdx) => ({
          urutan: tIdx + 1,
          text: tText,
          completed: completedTasks.includes(tIdx + 1)
        })),
        questions: {
          prompt: q.questions?.prompt || '',
          options: (q.questions?.options || []).map((o, oIdx) => ({
            id: oIdx + 1,
            value: o.value,
            text: o.text
          })),
          comprehensionPrompt: q.questions?.comprehensionPrompt || ''
        },
        rewardXP: q.rewardXP || 100,
        badge: q.badge,
        passCriteria: q.passCriteria || '',
        safetyNotes: q.safetyNotes || '',
        mapCoordinates: q.mapCoordinates || { x: 50, y: 50 },
        lastHint: lvlState.lastHint || '',
        statusPublikasi: q.statusPublikasi || 'dipublikasikan',
        teacher: {
          correctOption: q.questions?.correctOption || 'A',
          hints: Array.isArray(q.hints) ? q.hints : [],
          allClues
        },
        progress: {
          status: lvlState.status,
          attempts: lvlState.attempts || 0,
          revealed_clues_count: revealedCount,
          submission: lvlState.submission || null
        }
      };
    });

    const badges = baseQuests.map((rawQ, idx) => {
      const q = getEffectiveLocalQuestConfig(rawQ, store);
      const lvl = q.levelNumber || (idx + 1);
      const isUnlocked = store.badges.includes(q.badge?.id) || store.levels[lvl]?.status === 'completed';
      return {
        id: q.badge?.id || `badge_${lvl}`,
        levelNumber: lvl,
        name: q.badge?.name || `Lencana Level ${lvl}`,
        icon: q.badge?.icon || 'bi-award-fill',
        color: q.badge?.color || '#0284c7',
        description: q.badge?.description || '',
        reward_xp: q.rewardXP || 100,
        unlocked: isUnlocked
      };
    });

    const unlockedBadgesCount = badges.filter(b => b.unlocked).length;
    const totalLevels = quests.length || 10;

    return {
      summary: {
        total_xp: store.totalXP,
        completed_count: completedCount,
        total_levels: totalLevels,
        progress_pct: totalLevels > 0 ? Math.round((completedCount / totalLevels) * 100) : 0,
        unlocked_badges: unlockedBadgesCount,
        total_badges: badges.length || 10,
        evidence_count: store.evidenceLog.length,
        rank_name: 'Detektif Pemula',
        rank_tier: 1
      },
      quests,
      badges,
      evidenceLog: store.evidenceLog
    };
  }

  function normalizeServerPayload(raw) {
    const summary = raw && raw.summary ? raw.summary : {
      total_xp: 0,
      completed_count: 0,
      total_levels: 10,
      progress_pct: 0,
      unlocked_badges: 0,
      total_badges: 10,
      evidence_count: 0,
      rank_name: 'Detektif Pemula',
      rank_tier: 1
    };
    return {
      summary,
      quests: Array.isArray(raw && raw.quests) ? raw.quests : [],
      badges: Array.isArray(raw && raw.badges) ? raw.badges : [],
      evidenceLog: Array.isArray(raw && raw.evidence_log) ? raw.evidence_log : []
    };
  }

  function getCsrfToken() {
    const formToken = document.querySelector('#formLaporanDetektif input[name="csrf_token"]')?.value
      || document.querySelector('#formKelolaMisiGuru input[name="csrf_token"]')?.value;
    return formToken || window.SIBACA_CSRF_TOKEN || '';
  }

  function syncCsrfToken(nextToken) {
    if (!nextToken) return;
    window.SIBACA_CSRF_TOKEN = nextToken;
    document.querySelectorAll('input[name="csrf_token"]').forEach(el => {
      el.value = nextToken;
    });
  }

  async function apiGetJson(url) {
    const res = await fetch(url, {
      method: 'GET',
      headers: {
        'Accept': 'application/json',
        'X-Requested-With': 'XMLHttpRequest'
      }
    });
    const data = await res.json().catch(() => null);
    if (data && data.csrf_token) syncCsrfToken(data.csrf_token);
    if (!res.ok || !data || !data.ok) {
      throw new Error((data && data.message) ? data.message : 'Gagal mengambil data dari server.');
    }
    return data;
  }

  async function apiPostForm(url, formDataOrParams) {
    const token = getCsrfToken();
    const isFormData = (typeof FormData !== 'undefined') && (formDataOrParams instanceof FormData);

    const headers = {
      'Accept': 'application/json',
      'X-CSRF-Token': token,
      'X-Requested-With': 'XMLHttpRequest'
    };

    let body;
    if (isFormData) {
      if (!formDataOrParams.has('csrf_token')) {
        formDataOrParams.set('csrf_token', token);
      }
      body = formDataOrParams;
    } else {
      const params = new URLSearchParams(formDataOrParams || {});
      if (!params.has('csrf_token')) {
        params.set('csrf_token', token);
      }
      headers['Content-Type'] = 'application/x-www-form-urlencoded; charset=UTF-8';
      body = params.toString();
    }

    const res = await fetch(url, {
      method: 'POST',
      headers,
      body
    });

    const data = await res.json().catch(() => null);
    if (data && data.csrf_token) syncCsrfToken(data.csrf_token);
    if (!res.ok || !data || !data.ok) {
      const err = new Error((data && data.message) ? data.message : 'Gagal memproses permintaan di server.');
      err.status = res.status;
      err.payload = data;
      throw err;
    }
    return data;
  }

  function findQuestById(questId) {
    const idNum = parseInt(questId, 10);
    return gameState.quests.find(q => parseInt(q.id, 10) === idNum) || null;
  }

  function findQuestByLevel(levelNum) {
    const lvl = parseInt(levelNum, 10);
    return gameState.quests.find(q => parseInt(q.levelNumber, 10) === lvl) || null;
  }

  function replaceQuestInState(updatedQuest) {
    if (!updatedQuest) return;
    const idx = gameState.quests.findIndex(q => parseInt(q.id, 10) === parseInt(updatedQuest.id, 10));
    if (idx >= 0) {
      gameState.quests[idx] = updatedQuest;
    }
    if (currentActiveQuest && parseInt(currentActiveQuest.id, 10) === parseInt(updatedQuest.id, 10)) {
      currentActiveQuest = updatedQuest;
    }
  }

  // ==========================================
  // INISIALISASI APLIKASI
  // ==========================================
  document.addEventListener('DOMContentLoaded', () => {
    initAdventureApp();
  });

  async function initAdventureApp() {
    if (!isServerMode && Array.isArray(window.QUEST_LEVELS_DATA) && window.QUEST_LEVELS_DATA.length > 0) {
      gameState = buildLocalGameState();
    } else if (!gameState.quests.length) {
      try {
        const fresh = await apiGetJson(endpoints.quests);
        gameState = normalizeServerPayload(fresh);
      } catch (err) {
        if (Array.isArray(window.QUEST_LEVELS_DATA) && window.QUEST_LEVELS_DATA.length > 0) {
          gameState = buildLocalGameState();
        } else {
          window.SIBACA?.showSibacaToast?.('Gagal Memuat Misi', err.message, 'warning');
        }
      }
    }

    renderAll();
    setupTabNavigation();
    setupFormValidation();

    if (canAccessTeacherPanel && document.getElementById('formKelolaMisiGuru')) {
      setupTeacherForm();
    }

    // Tangani deep-link URL (?tab=..., ?quest_id=..., ?level=...)
    const initTab = gameConfig.initialTab;
    if (initTab && ['map', 'badges', 'evidence', 'teacher'].includes(initTab)) {
      if (initTab !== 'teacher' || gameConfig.isTeacherOrAdmin) {
        switchGameTab(initTab);
      }
    }

    const targetQuest = gameConfig.initialQuestId > 0
      ? findQuestById(gameConfig.initialQuestId)
      : (gameConfig.initialLevel > 0 ? findQuestByLevel(gameConfig.initialLevel) : null);

    if (targetQuest) {
      handleLevelClick(targetQuest.id);
    }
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
      btn.addEventListener('click', () => {
        const targetTab = btn.getAttribute('data-tab');
        if (targetTab) {
          switchGameTab(targetTab);
        }
      });
    });
  }

  window.switchGameTab = function (tabName) {
    if (tabName === 'teacher' && !canAccessTeacherPanel) {
      window.SIBACA?.showSibacaToast?.('Akses Terbatas', 'Panel Kelola Misi hanya untuk Guru dan Administrator.', 'warning');
      return;
    }

    window.SIBACA?.stopSpeech?.();
    activeTab = tabName;

    document.querySelectorAll('.game-tab-btn').forEach(btn => {
      if (btn.getAttribute('data-tab') === tabName) {
        btn.classList.add('active');
      } else {
        btn.classList.remove('active');
      }
    });

    hideAllGameSections();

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
    } else if (tabName === 'teacher' && canAccessTeacherPanel) {
      const teachSec = document.getElementById('teacherPanelSection');
      if (teachSec) {
        teachSec.classList.remove('d-none');
        teachSec.classList.add('animate-fade-in');
      }
      if (breadcrumb) breadcrumb.textContent = 'Panel Kelola Misi Guru';
      const firstId = document.getElementById('teacherLevelSelect')?.value || (gameState.quests[0]?.id || 1);
      populateTeacherFormWithLevel(parseInt(firstId, 10));
    }

    window.scrollTo({ top: 120, behavior: 'smooth' });
  };

  // ==========================================
  // HUD (XP, PROGRES LEVEL, LENCANA, PANGKAT)
  // ==========================================
  function renderHUD() {
    const quests = gameState.quests || [];
    const totalLevels = quests.length || parseInt(gameState.summary?.total_levels, 10) || 10;
    let completedCount = 0;

    quests.forEach(q => {
      if (q.progress?.status === 'completed') completedCount++;
    });

    const percentage = totalLevels > 0 ? Math.round((completedCount / totalLevels) * 100) : 0;
    const totalXP = parseInt(gameState.summary?.total_xp, 10) || 0;

    const xpEl = document.getElementById('hudTotalXP');
    if (xpEl) xpEl.textContent = `${totalXP} XP`;

    if (window.SIBACA_AUTH_USER && typeof window.SIBACA_AUTH_USER === 'object') {
      window.SIBACA_AUTH_USER.xp_total = totalXP;
    }

    const progressTextEl = document.getElementById('hudProgressText');
    if (progressTextEl) {
      progressTextEl.textContent = `${completedCount} / ${totalLevels} Level Selesai (${percentage}%)`;
    }

    const progressBarEl = document.getElementById('hudProgressBar');
    if (progressBarEl) {
      progressBarEl.style.width = `${percentage}%`;
      progressBarEl.setAttribute('aria-valuenow', String(percentage));
    }

    const rankBadgeEl = document.getElementById('hudRankBadge');
    if (rankBadgeEl) {
      let rankName = 'Detektif Pemula';
      let rankColor = 'bg-primary-subtle text-primary border-primary';

      if (completedCount >= totalLevels && totalLevels > 0) {
        rankName = 'MASTER DETEKTIF SIBACA';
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

    const tabBadgeCount = document.getElementById('tabBadgesCount');
    if (tabBadgeCount) {
      const unlockedBadges = (gameState.badges || []).filter(b => b.unlocked).length;
      const totalBadges = (gameState.badges || []).length || 10;
      tabBadgeCount.textContent = `(${unlockedBadges}/${totalBadges})`;
    }

    const tabEvidenceCount = document.getElementById('tabEvidenceCount');
    if (tabEvidenceCount) {
      const count = (gameState.evidenceLog || []).length;
      tabEvidenceCount.textContent = `(${count})`;
    }

    const listBadge = document.getElementById('levelListCountBadge');
    if (listBadge) {
      listBadge.textContent = `${totalLevels} Level`;
    }
  }

  // ==========================================
  // RENDER MARKER DI PETA KAMPUS SEKOLAH
  // ==========================================
  function renderMapMarkers() {
    const mapCanvas = document.getElementById('adventureMapCanvas');
    if (!mapCanvas) return;

    mapCanvas.querySelectorAll('.map-level-marker').forEach(el => el.remove());

    gameState.quests.forEach(quest => {
      const status = quest.progress?.status || 'locked';
      const coords = quest.mapCoordinates || { x: 50, y: 50 };
      const marker = document.createElement('button');
      marker.type = 'button';
      marker.className = `map-level-marker ${status}`;
      marker.style.left = `${coords.x}%`;
      marker.style.top = `${coords.y}%`;
      marker.setAttribute('data-quest-id', String(quest.id));
      marker.setAttribute('aria-label', `Level ${quest.levelNumber}: ${quest.title} - Status: ${status}`);

      if (status === 'locked') {
        marker.innerHTML = '<i class="bi bi-lock-fill"></i>';
        marker.title = `Level ${quest.levelNumber}: ${quest.title} (Terkunci)`;
      } else if (status === 'completed') {
        marker.innerHTML = '<i class="bi bi-check-lg"></i>';
        marker.title = `Level ${quest.levelNumber}: ${quest.title} (Selesai)`;
      } else if (status === 'submitted') {
        marker.innerHTML = '<i class="bi bi-file-earmark-check-fill"></i>';
        marker.title = `Level ${quest.levelNumber}: ${quest.title} (Perlu Revisi / Tinjau)`;
      } else if (status === 'in_progress') {
        marker.innerHTML = '<i class="bi bi-search"></i>';
        marker.title = `Level ${quest.levelNumber}: ${quest.title} (Sedang Diselidiki)`;
      } else {
        marker.innerHTML = `<span>${parseInt(quest.levelNumber, 10)}</span>`;
        marker.title = `Level ${quest.levelNumber}: ${quest.title} (Tersedia)`;
      }

      marker.addEventListener('click', () => {
        handleLevelClick(quest.id);
      });

      mapCanvas.appendChild(marker);
    });

    drawTrailPath();
  }

  function drawTrailPath() {
    const svgPath = document.getElementById('adventureTrailPath');
    if (!svgPath || !gameState.quests.length) return;

    let pathD = '';
    gameState.quests.forEach((q, idx) => {
      const coords = q.mapCoordinates || { x: 50, y: 50 };
      const x = (coords.x / 100) * 1000;
      const y = (coords.y / 100) * 562.5;
      pathD += idx === 0 ? `M ${x} ${y}` : ` L ${x} ${y}`;
    });

    svgPath.setAttribute('d', pathD);
  }

  // ==========================================
  // RENDER DAFTAR KARTU LEVEL
  // ==========================================
  function renderLevelCards() {
    const listContainer = document.getElementById('levelCardsListContainer');
    if (!listContainer) return;

    listContainer.innerHTML = '';

    if (!gameState.quests.length) {
      listContainer.innerHTML = '<p class="small text-muted text-center py-4 mb-0">Belum ada misi petualangan yang dipublikasikan.</p>';
      return;
    }

    gameState.quests.forEach(quest => {
      const status = quest.progress?.status || 'locked';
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
      card.setAttribute('aria-label', `Pilih Level ${quest.levelNumber}: ${quest.title}`);
      card.innerHTML = `
        <div class="d-flex align-items-center gap-3">
          <div class="level-number-bubble" style="background-color: ${bubbleBg};">
            ${status === 'completed' ? '<i class="bi bi-check-lg"></i>' : (status === 'locked' ? '<i class="bi bi-lock-fill"></i>' : parseInt(quest.levelNumber, 10))}
          </div>
          <div>
            <h4 class="fs-6 fw-bold text-navy mb-0">${parseInt(quest.levelNumber, 10)}. ${esc(quest.title)}</h4>
            <div class="small text-muted">
              <i class="bi bi-geo-alt-fill text-danger me-1"></i>${esc(quest.location)}
              <span class="ms-2 badge bg-light text-secondary border rounded-pill" style="font-size: 0.7rem;">${esc(quest.difficulty)}</span>
              ${quest.statusPublikasi === 'draf' ? '<span class="ms-1 badge bg-dark-subtle text-dark rounded-pill" style="font-size: 0.68rem;">Draf Guru</span>' : ''}
            </div>
          </div>
        </div>
        <div class="text-end">
          ${statusBadge}
          <div class="small text-muted mt-1">+${parseInt(quest.rewardXP, 10) || 0} XP</div>
        </div>
      `;

      card.addEventListener('click', () => handleLevelClick(quest.id));
      card.addEventListener('keydown', (e) => {
        if (e.key === 'Enter' || e.key === ' ') {
          e.preventDefault();
          handleLevelClick(quest.id);
        }
      });

      listContainer.appendChild(card);
    });
  }

  // ==========================================
  // KLIK LEVEL (MARKER ATAU KARTU)
  // ==========================================
  function handleLevelClick(questId) {
    const quest = findQuestById(questId);
    if (!quest) return;

    const status = quest.progress?.status || 'locked';

    if (status === 'locked' && !gameConfig.isTeacherOrAdmin) {
      const prevLvl = Math.max(1, parseInt(quest.levelNumber, 10) - 1);
      window.SIBACA?.showSibacaToast?.(
        'Level Masih Terkunci',
        `Level ${quest.levelNumber} belum dapat diakses. Selesaikan Level ${prevLvl} terlebih dahulu untuk membukanya!`,
        'warning'
      );
      return;
    }

    currentActiveQuest = quest;

    if (status === 'in_progress') {
      showInvestigationView(quest);
      return;
    }

    openLevelDetailModal(quest);
  }

  // ==========================================
  // MODAL DETAIL QUEST
  // ==========================================
  function openLevelDetailModal(quest) {
    const status = quest.progress?.status || 'available';
    const modalEl = document.getElementById('levelDetailModal');
    if (!modalEl) return;

    currentActiveQuest = quest;

    document.getElementById('modalLevelBadge').textContent = `Level ${quest.levelNumber}`;
    document.getElementById('modalLevelTitle').textContent = quest.title;
    document.getElementById('modalLevelLocation').innerHTML = `<i class="bi bi-geo-alt-fill text-danger me-1"></i>${esc(quest.location)}`;
    document.getElementById('modalLevelObjective').textContent = quest.learningObjective;
    document.getElementById('modalLevelDescription').textContent = quest.description;
    document.getElementById('modalLevelSpecs').textContent = `Estimasi: ${quest.estimatedMinutes} Menit | Tingkat: ${quest.difficulty} | Hadiah: +${quest.rewardXP} XP`;

    const equipEl = document.getElementById('modalLevelEquipment');
    if (equipEl) {
      equipEl.textContent = Array.isArray(quest.equipment) && quest.equipment.length
        ? quest.equipment.join(', ')
        : 'Buku catatan detektif';
    }

    const clueBox = document.getElementById('modalCluePreviewBox');
    const clueText = document.getElementById('modalCluePreviewText');
    if (clueBox && clueText) {
      if (quest.clues && quest.clues.length > 0) {
        clueBox.classList.remove('d-none');
        clueText.textContent = `"${quest.clues[0].label}: ${quest.clues[0].text}"`;
      } else {
        clueBox.classList.add('d-none');
      }
    }

    const statusContainer = document.getElementById('modalLevelStatusBadge');
    if (statusContainer) {
      if (status === 'available' || (status === 'locked' && gameConfig.isTeacherOrAdmin)) {
        statusContainer.innerHTML = '<span class="badge bg-primary-subtle text-primary border border-primary px-3 py-1 rounded-pill">Status: Tersedia</span>';
      } else if (status === 'in_progress') {
        statusContainer.innerHTML = '<span class="badge bg-warning-subtle text-warning-emphasis border border-warning px-3 py-1 rounded-pill"><i class="bi bi-search me-1"></i>Status: Sedang Diselidiki</span>';
      } else if (status === 'submitted') {
        statusContainer.innerHTML = '<span class="badge bg-purple-subtle text-primary border border-purple px-3 py-1 rounded-pill" style="background:#ede9fe; color:#6d28d9;"><i class="bi bi-file-earmark-check me-1"></i>Status: Perlu Revisi</span>';
      } else if (status === 'completed') {
        statusContainer.innerHTML = '<span class="badge bg-success-subtle text-success border border-success px-3 py-1 rounded-pill"><i class="bi bi-check-circle-fill me-1"></i>Status: Selesai</span>';
      }
    }

    const safetyNoteEl = document.getElementById('modalLevelSafety');
    if (safetyNoteEl) {
      safetyNoteEl.innerHTML = `<i class="bi bi-shield-check text-danger fs-5"></i><span class="small"><strong>Aturan Keselamatan:</strong> ${esc(quest.safetyNotes)}</span>`;
    }

    const btnModalTts = document.getElementById('btnModalQuestTts');
    if (btnModalTts) {
      btnModalTts.onclick = function () {
        const firstClue = quest.clues && quest.clues.length > 0 ? `Petunjuk pertama: ${quest.clues[0].text}` : '';
        const textToSpeak = `Level ${quest.levelNumber}: ${quest.title}. Lokasi di ${quest.location}. Tujuan misi: ${quest.learningObjective}. Cerita misi: ${quest.description}. ${firstClue}. Aturan keselamatan: ${quest.safetyNotes}`;
        window.SIBACA?.speakText?.(textToSpeak, btnModalTts, modalEl.querySelector('.quest-modal-body'));
      };
    }

    modalEl.addEventListener('hidden.bs.modal', () => {
      window.SIBACA?.stopSpeech?.();
    }, { once: true });

    const actionArea = document.getElementById('modalActionButtons');
    if (actionArea) {
      if (status === 'available' || (status === 'locked' && gameConfig.isTeacherOrAdmin)) {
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
          startQuestMission(quest.id, modalEl);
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
          bootstrap.Modal.getInstance(modalEl)?.hide();
          showInvestigationView(quest);
        });
      } else if (status === 'submitted') {
        actionArea.innerHTML = `
          <button type="button" class="btn btn-outline-secondary rounded-pill px-4" data-bs-dismiss="modal">
            Kembali ke Peta
          </button>
          <button type="button" class="btn btn-purple rounded-pill px-4 py-2 text-white" style="background:#7c3aed;" id="btnReviewSubmittedAction">
            <i class="bi bi-file-earmark-text me-1"></i> Lanjutkan &amp; Perbaiki Laporan
          </button>
        `;
        document.getElementById('btnReviewSubmittedAction').addEventListener('click', () => {
          bootstrap.Modal.getInstance(modalEl)?.hide();
          showReportFormView(quest);
        });
      } else {
        actionArea.innerHTML = `
          <button type="button" class="btn btn-outline-secondary rounded-pill px-4" data-bs-dismiss="modal">
            Kembali ke Peta
          </button>
          <button type="button" class="btn btn-outline-primary rounded-pill px-4" id="btnReviewQuestAction">
            <i class="bi bi-eye me-1"></i> Tinjau Ulang Misi
          </button>
        `;
        document.getElementById('btnReviewQuestAction').addEventListener('click', () => {
          bootstrap.Modal.getInstance(modalEl)?.hide();
          showInvestigationView(quest);
        });
      }
    }

    bootstrap.Modal.getOrCreateInstance(modalEl).show();
  }

  // ==========================================
  // MEMULAI MISI QUEST (POST actions/quest_start.php)
  // ==========================================
  async function startQuestMission(questId, modalEl) {
    if (isStartingQuest) return;
    isStartingQuest = true;

    const btnStart = document.getElementById('btnStartQuestAction');
    const origHtml = btnStart ? btnStart.innerHTML : '';
    if (btnStart) {
      btnStart.disabled = true;
      btnStart.innerHTML = '<span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span> Memulai...';
    }

    try {
      if (!isServerMode) {
        const quest = findQuestById(questId);
        if (!quest) throw new Error('Misi tidak ditemukan.');
        const store = loadLocalAdventureStore();
        const lvl = quest.levelNumber;
        if (store.levels[lvl].status === 'available' || store.levels[lvl].status === 'locked') {
          store.levels[lvl].status = 'in_progress';
          saveLocalAdventureStore(store);
        }
        gameState = buildLocalGameState();
        if (modalEl) {
          bootstrap.Modal.getInstance(modalEl)?.hide();
        }
        renderAll();
        const updatedQuest = findQuestById(questId);
        window.SIBACA?.playSuccessChime?.();
        window.SIBACA?.showSibacaToast?.(
          `Misi Level ${updatedQuest?.levelNumber || ''} Dimulai!`,
          'Status kini Sedang Diselidiki. Periksa petunjuk di Mode Investigasi!',
          'info'
        );
        if (updatedQuest) {
          showInvestigationView(updatedQuest);
        }
        return;
      }

      const payload = await apiPostForm(endpoints.start, { quest_id: String(questId) });
      if (payload.quest) {
        replaceQuestInState(payload.quest);
      }
      if (payload.summary) {
        gameState.summary = payload.summary;
      }

      if (modalEl) {
        bootstrap.Modal.getInstance(modalEl)?.hide();
      }

      renderAll();

      const updatedQuest = findQuestById(questId);
      window.SIBACA?.playSuccessChime?.();
      window.SIBACA?.showSibacaToast?.(
        `Misi Level ${updatedQuest?.levelNumber || ''} Dimulai!`,
        payload.message || 'Status kini Sedang Diselidiki. Periksa petunjuk di Mode Investigasi!',
        'info'
      );

      if (updatedQuest) {
        showInvestigationView(updatedQuest);
      }
    } catch (err) {
      window.SIBACA?.showSibacaToast?.('Gagal Memulai Misi', err.message, 'warning');
      if (btnStart) {
        btnStart.disabled = false;
        btnStart.innerHTML = origHtml;
      }
    } finally {
      isStartingQuest = false;
    }
  }

  // ==========================================
  // VIEW 2: MODE INVESTIGASI REAL-LIFE DINAMIS
  // ==========================================
  function renderProgressiveClues(quest) {
    const cluesContainer = document.getElementById('invCluesList');
    const clueProgressBadge = document.getElementById('invClueProgressBadge');
    if (!cluesContainer) return;

    const visibleClues = Array.isArray(quest.clues) ? quest.clues : [];
    const total = parseInt(quest.totalClues, 10) || visibleClues.length;
    const revealedCount = Math.min(
      Math.max(visibleClues.length, parseInt(quest.revealedCluesCount, 10) || 1),
      Math.max(1, total)
    );

    if (clueProgressBadge) {
      clueProgressBadge.textContent = `${revealedCount}/${total} Terbuka`;
    }

    cluesContainer.innerHTML = '';

    for (let idx = 0; idx < total; idx++) {
      if (idx < visibleClues.length) {
        const c = visibleClues[idx];
        const clueCard = document.createElement('div');
        clueCard.className = 'clue-card-item';
        clueCard.innerHTML = `
          <span class="clue-badge">${esc(c.label)}</span>
          <p class="small text-secondary mb-0">${esc(c.text)}</p>
        `;
        cluesContainer.appendChild(clueCard);
      } else if (idx === visibleClues.length) {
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
    }

    if (visibleClues.length < total) {
      const btnNext = document.getElementById('btnRevealNextClue');
      if (btnNext) {
        btnNext.addEventListener('click', () => revealCluesFromServer(quest.id, 'reveal_clue', btnNext));
      }

      const showAllWrap = document.createElement('div');
      showAllWrap.className = 'text-end mt-1';
      showAllWrap.innerHTML = `
        <button type="button" class="btn btn-sm btn-link text-decoration-none small fw-semibold" id="btnRevealAllClues">
          <i class="bi bi-eye me-1"></i> Buka Semua Petunjuk (${total})
        </button>
      `;
      cluesContainer.appendChild(showAllWrap);
      const btnAll = document.getElementById('btnRevealAllClues');
      if (btnAll) {
        btnAll.addEventListener('click', () => revealCluesFromServer(quest.id, 'reveal_all_clues', btnAll));
      }
    }
  }

  async function revealCluesFromServer(questId, actionName, btnEl) {
    if (isRevealingClue) return;
    isRevealingClue = true;

    const origHtml = btnEl ? btnEl.innerHTML : '';
    if (btnEl) {
      btnEl.disabled = true;
      btnEl.innerHTML = '<span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span> Membuka...';
    }

    try {
      if (!isServerMode) {
        const quest = findQuestById(questId);
        if (!quest) throw new Error('Misi tidak ditemukan.');
        const store = loadLocalAdventureStore();
        const lvl = quest.levelNumber;
        const allClues = Array.isArray(quest.teacher?.allClues) ? quest.teacher.allClues : quest.clues;
        const total = allClues.length || 1;
        const nextCount = actionName === 'reveal_all_clues'
          ? total
          : Math.min(total, (parseInt(store.levels[lvl].revealedCluesCount, 10) || 1) + 1);
        store.levels[lvl].revealedCluesCount = nextCount;
        if (store.levels[lvl].status === 'available') {
          store.levels[lvl].status = 'in_progress';
        }
        saveLocalAdventureStore(store);
        gameState = buildLocalGameState();
        const refreshed = findQuestById(questId);
        if (refreshed) {
          currentActiveQuest = refreshed;
          renderProgressiveClues(refreshed);
        }
        window.SIBACA?.playSuccessChime?.();
        return;
      }

      const payload = await apiPostForm(endpoints.hint, {
        quest_id: String(questId),
        action: actionName
      });

      const quest = findQuestById(questId);
      if (quest) {
        quest.clues = payload.clues || quest.clues;
        quest.revealedCluesCount = payload.revealed_clues_count ?? quest.clues.length;
        if (quest.progress) {
          quest.progress.revealed_clues_count = quest.revealedCluesCount;
          if (quest.progress.status === 'available') {
            quest.progress.status = 'in_progress';
          }
        }
        renderProgressiveClues(quest);
      }

      window.SIBACA?.playSuccessChime?.();
    } catch (err) {
      window.SIBACA?.showSibacaToast?.('Gagal Membuka Petunjuk', err.message, 'warning');
      if (btnEl) {
        btnEl.disabled = false;
        btnEl.innerHTML = origHtml;
      }
    } finally {
      isRevealingClue = false;
    }
  }

  function showInvestigationView(quest) {
    window.SIBACA?.stopSpeech?.();
    currentActiveQuest = quest;

    hideAllGameSections();

    const invSec = document.getElementById('investigationSection');
    if (!invSec) return;

    invSec.classList.remove('d-none');
    invSec.classList.add('animate-fade-in');

    const breadcrumb = document.getElementById('breadcrumbActiveItem');
    if (breadcrumb) {
      breadcrumb.textContent = `Mode Investigasi: Level ${quest.levelNumber} - ${quest.title}`;
    }

    document.getElementById('invLevelBadge').textContent = `Mode Investigasi Lapangan: Level ${quest.levelNumber}`;
    document.getElementById('invHeading').textContent = quest.title;
    document.getElementById('invLocationText').textContent = quest.location;
    document.getElementById('invSafetyNotice').textContent = quest.safetyNotes;

    const invObjectiveEl = document.getElementById('invMissionObjective');
    if (invObjectiveEl) {
      invObjectiveEl.textContent = quest.learningObjective;
    }

    renderProgressiveClues(quest);

    const btnInvTts = document.getElementById('btnInvTts');
    if (btnInvTts) {
      btnInvTts.onclick = function () {
        const visibleClues = Array.isArray(quest.clues) ? quest.clues : [];
        const visibleCluesText = visibleClues.map(c => `${c.label}: ${c.text}`).join('. ');
        const textToRead = `Level ${quest.levelNumber}: ${quest.title}. Lokasi di ${quest.location}. Tujuan misi: ${quest.learningObjective}. Aturan keselamatan: ${quest.safetyNotes}. ${visibleCluesText}`;
        window.SIBACA?.speakText?.(textToRead, btnInvTts, document.getElementById('invCluesList'));
      };
    }

    const tasksContainer = document.getElementById('invTasksChecklist');
    if (tasksContainer) {
      tasksContainer.innerHTML = '';
      if (quest.tasks && quest.tasks.length > 0) {
        quest.tasks.forEach((t, idx) => {
          const orderNum = parseInt(t.urutan, 10) || (idx + 1);
          const chkId = `chk_task_${quest.id}_${orderNum}`;
          const isChecked = Boolean(t.completed);
          const label = document.createElement('label');
          label.className = `task-checklist-item${isChecked ? ' checked' : ''}`;
          label.setAttribute('for', chkId);
          label.innerHTML = `
            <input class="form-check-input mt-1" type="checkbox" id="${chkId}" data-task-order="${orderNum}" ${isChecked ? 'checked' : ''}>
            <span class="small fw-semibold text-secondary">${orderNum}. ${esc(t.text)}</span>
          `;
          const inputEl = label.querySelector('input');
          inputEl.addEventListener('change', () => {
            handleChecklistToggle(quest, inputEl);
          });
          tasksContainer.appendChild(label);
        });
      }
    }

    window.scrollTo({ top: 120, behavior: 'smooth' });
  }

  async function handleChecklistToggle(quest, checkbox) {
    const parentLabel = checkbox.closest('.task-checklist-item');
    if (checkbox.checked) {
      parentLabel?.classList.add('checked');
      window.SIBACA?.playSuccessChime?.();
    } else {
      parentLabel?.classList.remove('checked');
    }

    const checkedOrders = [];
    document.querySelectorAll('#invTasksChecklist input[type="checkbox"]').forEach(cb => {
      if (cb.checked) {
        checkedOrders.push(parseInt(cb.getAttribute('data-task-order'), 10));
      }
    });

    if (Array.isArray(quest.tasks)) {
      quest.tasks.forEach(t => {
        t.completed = checkedOrders.includes(parseInt(t.urutan, 10));
      });
    }

    if (!isServerMode) {
      const store = loadLocalAdventureStore();
      if (store.levels[quest.levelNumber]) {
        store.levels[quest.levelNumber].completedTasks = checkedOrders;
        saveLocalAdventureStore(store);
      }
      return;
    }

    if (isSavingChecklist) {
      pendingChecklistQuest = quest;
      return;
    }

    isSavingChecklist = true;
    try {
      let currentQuest = quest;
      do {
        pendingChecklistQuest = null;
        const latestOrders = (currentQuest.tasks || [])
          .filter(t => Boolean(t.completed))
          .map(t => parseInt(t.urutan, 10))
          .filter(n => !Number.isNaN(n));
        await apiPostForm(endpoints.hint, {
          quest_id: String(currentQuest.id),
          action: 'save_checklist',
          completed_tasks: JSON.stringify(latestOrders)
        });
        currentQuest = pendingChecklistQuest;
      } while (currentQuest);
    } catch (err) {
      window.SIBACA?.showSibacaToast?.('Checklist Belum Tersimpan', err.message, 'warning');
    } finally {
      isSavingChecklist = false;
    }
  }

  window.goToReportForm = function () {
    if (!currentActiveQuest) {
      currentActiveQuest = gameState.quests[0] || null;
    }
    if (currentActiveQuest) {
      showReportFormView(currentActiveQuest);
    }
  };

  window.goToInvestigation = function () {
    if (!currentActiveQuest) {
      currentActiveQuest = gameState.quests[0] || null;
    }
    if (currentActiveQuest) {
      showInvestigationView(currentActiveQuest);
    }
  };

  window.backToMap = function () {
    switchGameTab('map');
  };

  // ==========================================
  // VIEW 3: FORMULIR LAPORAN DETEKTIF DINAMIS
  // ==========================================
  function showReportFormView(quest) {
    window.SIBACA?.stopSpeech?.();
    currentActiveQuest = quest;

    hideAllGameSections();

    const repSec = document.getElementById('reportSection');
    if (!repSec) return;

    repSec.classList.remove('d-none');
    repSec.classList.add('animate-fade-in');

    const breadcrumb = document.getElementById('breadcrumbActiveItem');
    if (breadcrumb) {
      breadcrumb.textContent = `Laporan Detektif: Level ${quest.levelNumber} - ${quest.title}`;
    }

    document.getElementById('reportBadgeTitle').textContent = `Formulir Bukti Detektif: Level ${quest.levelNumber}`;
    document.getElementById('reportHeading').textContent = `Laporan Temuan: ${quest.title}`;
    document.getElementById('reportLocationName').textContent = quest.location;

    const form = document.getElementById('formLaporanDetektif');
    form.reset();
    form.classList.remove('was-validated');

    const reportDbIdEl = document.getElementById('report_quest_db_id');
    if (reportDbIdEl) reportDbIdEl.value = String(quest.id);
    const reportLvlIdEl = document.getElementById('report_level_id');
    if (reportLvlIdEl) reportLvlIdEl.value = String(quest.levelNumber);
    const reportQuestIdEl = document.getElementById('report_quest_id');
    if (reportQuestIdEl) reportQuestIdEl.value = quest.questCode || `quest_lvl_${quest.levelNumber}`;
    const reportTahapEl = document.getElementById('report_tahap_quest');
    if (reportTahapEl) reportTahapEl.value = 'laporan_temuan';

    const qData = quest.questions || { prompt: '', options: [], comprehensionPrompt: '' };
    document.getElementById('reportQuestionPrompt').textContent = `2. ${qData.prompt}`;

    const isCompleted = quest.progress?.status === 'completed';

    const radioContainer = document.getElementById('radioJawabanQuestGroup');
    radioContainer.innerHTML = '';

    (qData.options || []).forEach(opt => {
      const radioId = `jawaban_quest_${opt.value}`;
      const label = document.createElement('label');
      label.className = 'choice-card-option';
      label.setAttribute('for', radioId);
      label.innerHTML = `
        <input type="radio" name="jawaban_quest" id="${radioId}" value="${esc(opt.value)}" data-option-id="${parseInt(opt.id, 10)}" ${isCompleted ? 'disabled' : 'required'}>
        <span class="choice-card-body py-2">
          <span class="choice-radio-indicator"></span>
          <span><strong>${esc(opt.value)}.</strong> ${esc(opt.text)}</span>
        </span>
      `;
      radioContainer.appendChild(label);
    });

    document.getElementById('reportComprehensionLabel').textContent = `3. ${qData.comprehensionPrompt}`;

    const obsInput = document.getElementById('hasil_pengamatan');
    const compInput = document.getElementById('jawaban_pemahaman');
    const concInput = document.getElementById('kesimpulan_siswa');
    const noteInput = document.getElementById('catatan_siswa');

    obsInput.placeholder = `Tuliskan hasil pengamatan objek nyata yang kamu temukan di ${quest.location}...`;
    obsInput.readOnly = isCompleted;
    compInput.readOnly = isCompleted;
    concInput.readOnly = isCompleted;
    noteInput.readOnly = isCompleted;

    const btnSubmit = document.getElementById('btnSubmitReport');
    if (btnSubmit) {
      btnSubmit.disabled = isCompleted;
      btnSubmit.innerHTML = isCompleted
        ? '<i class="bi bi-patch-check-fill me-2"></i> Misi Ini Sudah Selesai &amp; Terverifikasi'
        : '<i class="bi bi-send-check-fill me-2"></i> Kirim Laporan Detektif ➔';
    }

    const radioError = document.getElementById('radioErrorFeedback');
    if (radioError) radioError.classList.add('d-none');

    // Tampilkan hint jika sebelumnya salah
    const oldHintBanner = document.getElementById('reportLastHintAlert');
    if (oldHintBanner) oldHintBanner.remove();
    if (!isCompleted && quest.lastHint) {
      const hintBanner = document.createElement('div');
      hintBanner.id = 'reportLastHintAlert';
      hintBanner.className = 'alert alert-info border-0 rounded-4 shadow-sm mb-4 small';
      hintBanner.innerHTML = `<i class="bi bi-lightbulb-fill text-warning me-2"></i><strong>Petunjuk Tambahan:</strong> ${esc(quest.lastHint)}`;
      form.parentNode.insertBefore(hintBanner, form);
    }

    const existingSub = quest.progress?.submission;
    if (existingSub) {
      obsInput.value = existingSub.observation || '';
      compInput.value = existingSub.comprehension || '';
      concInput.value = existingSub.conclusion || '';
      noteInput.value = existingSub.notes || '';

      const matchedRadio = Array.from(form.querySelectorAll('input[name="jawaban_quest"]'))
        .find(el => el.value === existingSub.answer);
      if (matchedRadio) matchedRadio.checked = true;
    }

    window.scrollTo({ top: 120, behavior: 'smooth' });
  }

  // ==========================================
  // VALIDASI FORM & PENGIRIMAN KE SERVER
  // ==========================================
  function setupFormValidation() {
    const form = document.getElementById('formLaporanDetektif');
    if (!form) return;

    form.addEventListener('submit', async function (e) {
      e.preventDefault();
      if (isSubmittingReport) return;

      const quest = currentActiveQuest || findQuestById(document.getElementById('report_quest_db_id')?.value);
      if (!quest) return;

      if (quest.progress?.status === 'completed') {
        window.SIBACA?.showSibacaToast?.('Sudah Selesai', 'Misi ini sudah tuntas. Kamu dapat melihat buktinya di Jurnal Bukti.', 'info');
        return;
      }

      const selectedRadio = form.querySelector('input[name="jawaban_quest"]:checked');
      const radioError = document.getElementById('radioErrorFeedback');

      let isRadioValid = true;
      if (!selectedRadio) {
        isRadioValid = false;
        if (radioError) radioError.classList.remove('d-none');
      } else {
        if (radioError) radioError.classList.add('d-none');
      }

      if (!form.checkValidity() || !isRadioValid) {
        form.classList.add('was-validated');
        const firstInvalid = form.querySelector(':invalid') || (!isRadioValid ? form.querySelector('#radioJawabanQuestGroup input[name="jawaban_quest"]') : null);
        if (firstInvalid) {
          firstInvalid.scrollIntoView({ behavior: 'smooth', block: 'center' });
          firstInvalid.focus({ preventScroll: true });
        }
        window.SIBACA?.showSibacaToast?.(
          'Form Belum Lengkap',
          'Silakan isi seluruh kolom pengamatan dan pilih salah satu jawaban benda!',
          'warning'
        );
        return;
      }

      isSubmittingReport = true;
      const btnSubmit = document.getElementById('btnSubmitReport');
      const origBtnHtml = btnSubmit ? btnSubmit.innerHTML : '';
      if (btnSubmit) {
        btnSubmit.disabled = true;
        btnSubmit.innerHTML = '<span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span> Memeriksa Laporan...';
      }

      try {
        if (!isServerMode) {
          const store = loadLocalAdventureStore();
          const lvl = quest.levelNumber;
          const lvlState = store.levels[lvl];
          const selectedAns = selectedRadio.value;
          const selectedOpt = (quest.questions?.options || []).find(o => o.value === selectedAns);
          const selectedText = selectedOpt ? selectedOpt.text : selectedAns;
          const correctOpt = quest.teacher?.correctOption || 'A';
          const isCorrect = selectedAns === correctOpt;

          const observation = document.getElementById('hasil_pengamatan')?.value.trim() || '';
          const comprehension = document.getElementById('jawaban_pemahaman')?.value.trim() || '';
          const conclusion = document.getElementById('kesimpulan_siswa')?.value.trim() || '';
          const notes = document.getElementById('catatan_siswa')?.value.trim() || '';

          const nextAttempt = (parseInt(lvlState.attempts, 10) || 0) + 1;
          lvlState.attempts = nextAttempt;
          lvlState.submission = { observation, answer: selectedAns, comprehension, conclusion, notes };

          const dateString = new Date().toLocaleString('id-ID', { day: 'numeric', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' });
          let xpAwarded = 0;
          let unlockedNextLevel = null;
          let hintText = '';

          if (isCorrect) {
            const wasAlreadyCompleted = lvlState.status === 'completed';
            lvlState.status = 'completed';
            lvlState.lastHint = '';
            if (!wasAlreadyCompleted) {
              xpAwarded = parseInt(quest.rewardXP, 10) || 100;
              store.totalXP = (Number(store.totalXP) || 0) + xpAwarded;
            }
            if (quest.badge?.id && !store.badges.includes(quest.badge.id)) {
              store.badges.push(quest.badge.id);
            }
            const nextLvlNum = lvl + 1;
            if (store.levels[nextLvlNum] && store.levels[nextLvlNum].status === 'locked') {
              store.levels[nextLvlNum].status = 'available';
            }
            const nextQuestObj = findQuestByLevel(nextLvlNum);
            if (nextQuestObj) {
              unlockedNextLevel = { id: nextQuestObj.id, levelNumber: nextQuestObj.levelNumber, title: nextQuestObj.title };
            }
          } else {
            lvlState.status = 'submitted';
            const hints = Array.isArray(quest.teacher?.hints) ? quest.teacher.hints : [];
            hintText = hints[Math.min(Math.max(0, hints.length - 1), nextAttempt - 1)] || 'Baca kembali teks petunjuk pelan-pelan ya.';
            lvlState.lastHint = hintText;
          }

          store.evidenceLog.unshift({
            levelNumber: lvl,
            title: quest.title,
            location: quest.location,
            dateString,
            isCorrect,
            xpEarned: xpAwarded,
            attemptNumber: nextAttempt,
            observation,
            answer: selectedAns,
            answerText: selectedText,
            comprehension,
            conclusion,
            badge: isCorrect ? quest.badge : null
          });

          saveLocalAdventureStore(store);
          gameState = buildLocalGameState();
          const refreshed = findQuestById(quest.id);
          if (refreshed) currentActiveQuest = refreshed;

          const localPayload = {
            ok: true,
            is_correct: isCorrect,
            selected_answer: selectedAns,
            selected_text: selectedText,
            pass_criteria: quest.passCriteria,
            badge: quest.badge,
            reward_xp: quest.rewardXP,
            xp_awarded: xpAwarded,
            unlocked_next_level: unlockedNextLevel,
            attempt_number: nextAttempt,
            hint: hintText,
            message: isCorrect ? `Level ${lvl} selesai!` : 'Hampir tepat! Periksa petunjuk tambahan.'
          };

          renderAll();
          renderResultSection(currentActiveQuest || quest, localPayload);
          return;
        }

        const formData = new FormData(form);
        const optId = selectedRadio.getAttribute('data-option-id') || '';
        if (optId) {
          formData.set('selected_option_id', optId);
        }

        const payload = await apiPostForm(endpoints.submit, formData);

        if (Array.isArray(payload.quests)) {
          gameState = normalizeServerPayload(payload);
          const refreshed = findQuestById(quest.id);
          if (refreshed) currentActiveQuest = refreshed;
        }

        renderAll();
        renderResultSection(currentActiveQuest || quest, payload);
      } catch (err) {
        window.SIBACA?.showSibacaToast?.('Laporan Belum Terkirim', err.message, 'warning');
      } finally {
        isSubmittingReport = false;
        if (btnSubmit) {
          btnSubmit.disabled = false;
          btnSubmit.innerHTML = origBtnHtml;
        }
      }
    });
  }

  // ==========================================
  // TAMPILAN HASIL PENILAIAN DARI SERVER
  // ==========================================
  function renderResultSection(quest, payload) {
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

    const selectedAns = payload.selected_answer || '';
    const selectedText = payload.selected_text || selectedAns;

    if (payload.is_correct) {
      window.SIBACA?.playSuccessChime?.();

      iconDisc.style.background = '#10b981';
      iconDisc.innerHTML = '<i class="bi bi-award-fill"></i>';

      heading.className = 'h3 fw-bold text-success mb-2';
      heading.textContent = `MISI LEVEL ${quest.levelNumber} BERHASIL DIPECAHKAN!`;

      subtitle.textContent = `Luar biasa, Detektif! Kamu berhasil menemukan bukti dan menghubungkan informasi teks dengan objek nyata di ${quest.location}.`;

      explanation.innerHTML = `
        <div class="p-3 bg-light rounded-4 text-start mb-3 border">
          <strong class="text-navy d-block mb-1"><i class="bi bi-check-circle-fill text-success me-1"></i>Analisis Bukti Tersurat &amp; Tersirat:</strong>
          <p class="small text-secondary mb-2">
            Jawaban <strong>${esc(selectedAns)}. ${esc(selectedText)}</strong> adalah jawaban yang tepat!
          </p>
          <p class="small text-secondary mb-0">
            <strong>Kriteria Kelulusan:</strong> ${esc(payload.pass_criteria || quest.passCriteria || '')}
          </p>
        </div>
      `;

      const badge = payload.badge || quest.badge;
      const safeColor = safeHexColor(badge?.color, '#0284c7');
      const safeIcon = safeBiIcon(badge?.icon, 'bi-award-fill');
      const xpShown = parseInt(payload.xp_awarded, 10) > 0
        ? parseInt(payload.xp_awarded, 10)
        : (parseInt(payload.reward_xp, 10) || parseInt(quest.rewardXP, 10) || 0);

      rewardBox.classList.remove('d-none');
      rewardBox.innerHTML = `
        <div class="p-3 bg-warning-subtle border border-warning rounded-4 mb-3 d-flex align-items-center justify-content-between flex-wrap gap-2 badge-pop-animate">
          <div class="d-flex align-items-center gap-3">
            <div class="badge-icon-disc" style="background: ${safeColor}; width: 54px; height: 54px; font-size: 1.8rem; flex-shrink:0;">
              <i class="bi ${safeIcon}"></i>
            </div>
            <div class="text-start">
              <span class="badge bg-warning text-dark fw-bold mb-1">Lencana Diraih: ${esc(badge?.name || 'Lencana Detektif')}</span>
              <div class="small text-secondary">${esc(badge?.description || '')}</div>
            </div>
          </div>
          <div class="text-end">
            <span class="badge bg-primary text-white fs-6 px-3 py-2 rounded-pill">+${xpShown} XP</span>
          </div>
        </div>
      `;

      hintBox.classList.add('d-none');

      if (payload.unlocked_next_level) {
        const nextLvl = payload.unlocked_next_level;
        actionBtns.innerHTML = `
          <button type="button" class="btn btn-outline-secondary rounded-pill px-4" onclick="backToMap()">
            <i class="bi bi-map-fill me-1"></i> Kembali ke Peta
          </button>
          <button type="button" class="btn btn-sibaca-yellow px-4 py-2" onclick="openNextQuestDirectly(${parseInt(nextLvl.id, 10)})">
            <span>Lanjut ke Level ${parseInt(nextLvl.levelNumber, 10)}: ${esc(nextLvl.title)}</span>
            <i class="bi bi-arrow-right ms-1"></i>
          </button>
        `;
      } else {
        actionBtns.innerHTML = `
          <button type="button" class="btn btn-outline-secondary rounded-pill px-4" onclick="backToMap()">
            <i class="bi bi-map-fill me-1"></i> Kembali ke Peta
          </button>
          <button type="button" class="btn btn-warning rounded-pill px-4 py-2 fw-bold text-dark" onclick="switchGameTab('badges')">
            <i class="bi bi-trophy-fill me-1"></i> Lihat Gelar Master Detektif SIBACA!
          </button>
        `;
      }

      window.SIBACA?.showSibacaToast?.(
        'Misi Tuntas!',
        payload.message || `Level ${quest.levelNumber} selesai!`,
        'success'
      );
    } else {
      iconDisc.style.background = '#f59e0b';
      iconDisc.innerHTML = '<i class="bi bi-lightbulb-fill"></i>';

      heading.className = 'h3 fw-bold text-warning-emphasis mb-2';
      heading.textContent = 'Hampir Tepat! Yuk Cek Lagi';

      subtitle.textContent = `Semangat, Detektif! Pilihanmu belum cocok dengan ciri di ${quest.location}. Ayo baca petunjuk tambahan di bawah lalu coba lagi.`;

      explanation.innerHTML = `
        <div class="p-3 bg-light rounded-4 text-start mb-3 border">
          <strong class="text-navy d-block mb-1"><i class="bi bi-chat-heart-fill text-warning me-1"></i>Catatan untuk Detektif:</strong>
          <p class="small text-secondary mb-0">
            Kamu tadi memilih <strong>${esc(selectedAns)}. ${esc(selectedText)}</strong>. Tidak apa-apa! Cek lagi bacaan petunjuk dari guru ya.
          </p>
        </div>
      `;

      rewardBox.classList.add('d-none');

      const attemptNum = parseInt(payload.attempt_number, 10) || 1;
      const hintText = payload.hint || 'Baca kembali teks petunjuk pelan-pelan ya.';

      hintBox.classList.remove('d-none');
      hintBox.innerHTML = `
        <div class="p-3 bg-info-subtle border border-info rounded-4 text-start mb-3">
          <div class="fw-bold text-primary mb-1">
            <i class="bi bi-lightbulb-fill text-warning me-1"></i>Petunjuk Tambahan (Percobaan ke-${attemptNum}):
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

      window.SIBACA?.showSibacaToast?.('Hampir Tepat!', 'Baca petunjuk tambahan lalu pilih jawaban yang paling cocok ya!', 'warning');
    }

    window.scrollTo({ top: 120, behavior: 'smooth' });
  }

  window.retryReportForm = function () {
    if (!currentActiveQuest) {
      currentActiveQuest = gameState.quests[0] || null;
    }
    if (currentActiveQuest) {
      showReportFormView(currentActiveQuest);
    }
  };

  window.openNextQuestDirectly = function (nextQuestId) {
    const nextQuest = findQuestById(nextQuestId);
    if (nextQuest) {
      switchGameTab('map');
      setTimeout(() => {
        openLevelDetailModal(nextQuest);
      }, 300);
    }
  };

  // ==========================================
  // VIEW 5: GALERI LENCANA DETEKTIF
  // ==========================================
  function renderBadgeGallery() {
    const container = document.getElementById('badgesGridContainer');
    if (!container) return;

    container.innerHTML = '';

    (gameState.badges || []).forEach(badge => {
      const isUnlocked = Boolean(badge.unlocked);
      const safeColor = safeHexColor(badge.color, '#0284c7');
      const safeIcon = safeBiIcon(badge.icon, 'bi-award-fill');
      const safeXp = Math.max(0, parseInt(badge.reward_xp, 10) || 0);
      const safeLvlNum = Math.max(1, parseInt(badge.levelNumber, 10) || 1);

      const col = document.createElement('div');
      col.className = 'col-lg-4 col-md-6';
      col.innerHTML = `
        <div class="badge-item-slot ${isUnlocked ? 'unlocked' : 'locked'}">
          <div class="badge-icon-disc" style="background: ${isUnlocked ? safeColor : '#cbd5e1'};">
            <i class="bi ${safeIcon}"></i>
          </div>
          <h3 class="fs-6 fw-bold text-navy mb-1 mt-1">${esc(badge.name)}</h3>
          <span class="badge ${isUnlocked ? 'bg-success-subtle text-success border border-success' : 'bg-light text-muted border'} rounded-pill small mb-2">
            ${isUnlocked ? '<i class="bi bi-check-circle-fill me-1"></i>Terbuka' : '<i class="bi bi-lock-fill me-1"></i>Terkunci (Level ' + safeLvlNum + ')'}
          </span>
          <p class="small text-secondary mb-1" style="font-size: 0.78rem;">${esc(badge.description)}</p>
          <div class="small fw-semibold text-primary mt-auto">+${safeXp} XP</div>
        </div>
      `;
      container.appendChild(col);
    });
  }

  // ==========================================
  // VIEW 6: JURNAL BUKTI PENYELIDIKAN SISWA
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
      card.className = `evidence-journal-card ${log.isCorrect ? 'status-completed' : 'status-submitted'} mb-3`;

      const statusBadgeHtml = log.isCorrect
        ? `<span class="badge bg-success-subtle text-success border border-success rounded-pill px-3 py-1"><i class="bi bi-check-circle-fill me-1"></i>Bukti Terverifikasi (+${parseInt(log.xpEarned, 10) || 0} XP)</span>`
        : `<span class="badge bg-warning-subtle text-warning-emphasis border border-warning rounded-pill px-3 py-1"><i class="bi bi-arrow-repeat me-1"></i>Percobaan #${parseInt(log.attemptNumber, 10) || 1} (Revisi)</span>`;

      card.innerHTML = `
        <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-2">
          <div>
            <span class="badge bg-primary text-white rounded-pill px-3 py-1 small fw-bold mb-1">
              Level ${parseInt(log.levelNumber, 10)}
            </span>
            <h3 class="h5 fw-bold text-navy mb-0">${esc(log.title)}</h3>
            <div class="small text-muted">
              <i class="bi bi-geo-alt-fill text-danger me-1"></i>Lokasi: <strong>${esc(log.location)}</strong> &bull; Waktu: ${esc(log.dateString || '-')}
            </div>
          </div>
          <div class="text-end">
            ${statusBadgeHtml}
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
            <i class="bi ${safeBiIcon(log.badge.icon, 'bi-award-fill')} text-warning fs-5"></i>
            <span>Lencana: <strong>${esc(log.badge.name)}</strong></span>
          </div>
        ` : ''}
      `;
      container.appendChild(card);
    });
  }

  // ==========================================
  // PANEL GURU (KHUSUS GURU & ADMIN, TERHUBUNG MYSQL)
  // ==========================================
  function setupTeacherForm() {
    const levelSelector = document.getElementById('teacherLevelSelect');
    if (levelSelector) {
      levelSelector.addEventListener('change', function () {
        const qId = parseInt(this.value, 10);
        populateTeacherFormWithLevel(qId);
      });
    }

    const teacherForm = document.getElementById('formKelolaMisiGuru');
    if (!teacherForm) return;

    teacherForm.addEventListener('submit', async function (e) {
      e.preventDefault();
      if (isSavingTeacher) return;

      if (!teacherForm.checkValidity()) {
        teacherForm.classList.add('was-validated');
        const firstInvalid = teacherForm.querySelector(':invalid');
        if (firstInvalid) {
          firstInvalid.scrollIntoView({ behavior: 'smooth', block: 'center' });
          firstInvalid.focus({ preventScroll: true });
        }
        window.SIBACA?.showSibacaToast?.('Form Guru Belum Lengkap', 'Silakan lengkapi seluruh kolom wajib sebelum menyimpan misi.', 'warning');
        return;
      }

      isSavingTeacher = true;
      const btnSave = document.getElementById('btnSaveTeacherQuest');
      const origHtml = btnSave ? btnSave.innerHTML : '';
      if (btnSave) {
        btnSave.disabled = true;
        btnSave.innerHTML = '<span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span> Menyimpan ke MySQL...';
      }

      try {
        if (!isServerMode) {
          const targetId = parseInt(document.getElementById('teacher_quest_id')?.value || document.getElementById('teacher_level_id')?.value || document.getElementById('teacherLevelSelect')?.value, 10) || 1;
          const store = loadLocalAdventureStore();

          const rawClues = (document.getElementById('teacher_teks_petunjuk')?.value || '')
            .split('\n')
            .map(l => l.trim())
            .filter(Boolean)
            .map((line, i) => {
              const m = line.match(/^\[([^\]]+)\]:\s*(.+)$/);
              return m ? { label: m[1].trim(), text: m[2].trim() } : { label: `Petunjuk ${i + 1}`, text: line };
            });

          const rawTasks = (document.getElementById('teacher_daftar_tugas')?.value || '')
            .split('\n')
            .map(l => l.trim())
            .filter(Boolean);

          const equipArr = (document.getElementById('teacher_peralatan_dibutuhkan')?.value || '')
            .split(',')
            .map(s => s.trim())
            .filter(Boolean);

          const currentQuest = findQuestById(targetId) || gameState.quests[0];
          store.teacherOverrides[targetId] = {
            title: document.getElementById('teacher_judul_quest')?.value.trim() || currentQuest?.title,
            location: document.getElementById('teacher_lokasi_quest')?.value.trim() || currentQuest?.location,
            difficulty: document.getElementById('teacher_tingkat_kesulitan')?.value || currentQuest?.difficulty,
            estimatedMinutes: parseInt(document.getElementById('teacher_estimasi_menit')?.value, 10) || 15,
            rewardXP: parseInt(document.getElementById('teacher_reward_xp')?.value, 10) || 100,
            learningObjective: document.getElementById('teacher_tujuan_pembelajaran')?.value.trim() || currentQuest?.learningObjective,
            equipment: equipArr,
            safetyNotes: document.getElementById('teacher_catatan_keselamatan')?.value.trim() || currentQuest?.safetyNotes,
            clues: rawClues.length ? rawClues : currentQuest?.teacher?.allClues,
            tasks: rawTasks.length ? rawTasks : (currentQuest?.tasks || []).map(t => t.text),
            hints: [
              document.getElementById('teacher_hint_1')?.value.trim() || '',
              document.getElementById('teacher_hint_2')?.value.trim() || ''
            ].filter(Boolean),
            statusPublikasi: document.getElementById('teacher_status_publikasi')?.value || 'dipublikasikan',
            questions: {
              prompt: document.getElementById('teacher_pertanyaan_quest')?.value.trim() || '',
              options: [
                { value: 'A', text: document.getElementById('teacher_opsi_a')?.value.trim() || '' },
                { value: 'B', text: document.getElementById('teacher_opsi_b')?.value.trim() || '' },
                { value: 'C', text: document.getElementById('teacher_opsi_c')?.value.trim() || '' },
                { value: 'D', text: document.getElementById('teacher_opsi_d')?.value.trim() || '' }
              ],
              correctOption: document.getElementById('teacher_kunci_jawaban_acuan')?.value || 'A',
              comprehensionPrompt: document.getElementById('teacher_pertanyaan_pemahaman_esai')?.value.trim() || ''
            },
            badge: {
              name: document.getElementById('teacher_nama_lencana')?.value.trim() || currentQuest?.badge?.name || ''
            }
          };

          saveLocalAdventureStore(store);
          gameState = buildLocalGameState();
          renderAll();
          populateTeacherFormWithLevel(targetId);

          window.SIBACA?.playSuccessChime?.();
          window.SIBACA?.showSibacaToast?.(
            'Konfigurasi Misi Disimpan!',
            'Perubahan misi berhasil disimpan untuk sesi belajar ini.',
            'success'
          );
          return;
        }

        const formData = new FormData(teacherForm);
        const payload = await apiPostForm(endpoints.manage, formData);

        if (Array.isArray(payload.quests)) {
          gameState = normalizeServerPayload(payload);
        }

        renderAll();
        const savedQid = parseInt(document.getElementById('teacher_quest_id')?.value || document.getElementById('teacher_level_id')?.value, 10);
        populateTeacherFormWithLevel(savedQid);

        window.SIBACA?.playSuccessChime?.();
        window.SIBACA?.showSibacaToast?.(
          'Konfigurasi Misi Disimpan!',
          payload.message || 'Konfigurasi misi berhasil diperbarui di database.',
          'success'
        );
      } catch (err) {
        window.SIBACA?.showSibacaToast?.('Gagal Menyimpan Konfigurasi', err.message, 'warning');
      } finally {
        isSavingTeacher = false;
        if (btnSave) {
          btnSave.disabled = false;
          btnSave.innerHTML = origHtml;
        }
      }
    });
  }

  function populateTeacherFormWithLevel(questId) {
    const quest = findQuestById(questId) || gameState.quests[0];
    if (!quest) return;

    const levelSelector = document.getElementById('teacherLevelSelect');
    if (levelSelector && String(levelSelector.value) !== String(quest.id)) {
      levelSelector.value = String(quest.id);
    }

    const tQuestIdEl = document.getElementById('teacher_quest_id');
    if (tQuestIdEl) tQuestIdEl.value = String(quest.id);
    const tLevelIdEl = document.getElementById('teacher_level_id');
    if (tLevelIdEl) tLevelIdEl.value = String(quest.levelNumber);
    document.getElementById('teacher_judul_quest').value = quest.title || '';
    document.getElementById('teacher_lokasi_quest').value = quest.location || '';
    document.getElementById('teacher_tujuan_pembelajaran').value = quest.learningObjective || '';
    document.getElementById('teacher_tingkat_kesulitan').value = quest.difficulty || 'Mudah';
    document.getElementById('teacher_estimasi_menit').value = String(quest.estimatedMinutes || 15);
    document.getElementById('teacher_peralatan_dibutuhkan').value = Array.isArray(quest.equipment)
      ? quest.equipment.join(', ')
      : (quest.equipment || '');
    document.getElementById('teacher_catatan_keselamatan').value = quest.safetyNotes || '';

    const allClues = Array.isArray(quest.teacher?.allClues) ? quest.teacher.allClues : quest.clues;
    const clueText = Array.isArray(allClues) && allClues.length > 0
      ? allClues.map(c => `[${c.label}]: ${c.text}`).join('\n')
      : '';
    document.getElementById('teacher_teks_petunjuk').value = clueText;

    const tasksText = Array.isArray(quest.tasks)
      ? quest.tasks.map(t => t.text).join('\n')
      : '';
    document.getElementById('teacher_daftar_tugas').value = tasksText;

    const qData = quest.questions || {};
    const opts = Array.isArray(qData.options) ? qData.options : [];
    const getOpt = (kode) => (opts.find(o => o.value === kode)?.text || '');

    document.getElementById('teacher_pertanyaan_quest').value = qData.prompt || '';
    document.getElementById('teacher_opsi_a').value = getOpt('A');
    document.getElementById('teacher_opsi_b').value = getOpt('B');
    document.getElementById('teacher_opsi_c').value = getOpt('C');
    document.getElementById('teacher_opsi_d').value = getOpt('D');
    document.getElementById('teacher_kunci_jawaban_acuan').value = quest.teacher?.correctOption || 'A';
    document.getElementById('teacher_pertanyaan_pemahaman_esai').value = qData.comprehensionPrompt || '';

    const hints = quest.teacher?.hints || [];
    document.getElementById('teacher_hint_1').value = hints[0] || '';
    document.getElementById('teacher_hint_2').value = hints[1] || '';

    document.getElementById('teacher_reward_xp').value = String(quest.rewardXP || 100);
    document.getElementById('teacher_nama_lencana').value = quest.badge?.name || '';
    document.getElementById('teacher_status_publikasi').value = quest.statusPublikasi || 'dipublikasikan';
  }

  window.resetTeacherFormToDefault = function () {
    if (isServerMode) return;
    const store = loadLocalAdventureStore();
    store.teacherOverrides = {};
    saveLocalAdventureStore(store);
    gameState = buildLocalGameState();
    renderAll();
    const qId = parseInt(document.getElementById('teacherLevelSelect')?.value, 10) || 1;
    populateTeacherFormWithLevel(qId);
    window.SIBACA?.showSibacaToast?.('Misi Direset', 'Seluruh konfigurasi misi dikembalikan ke standar awal SIBACA.', 'info');
  };

  window.reloadTeacherFormFromServer = async function () {
    if (!gameConfig.isTeacherOrAdmin) return;
    try {
      const fresh = await apiGetJson(`${endpoints.quests}?include_teacher=1`);
      gameState = normalizeServerPayload(fresh);
      renderAll();
      const qId = parseInt(document.getElementById('teacher_quest_id')?.value || document.getElementById('teacher_level_id')?.value, 10) || (gameState.quests[0]?.id || 1);
      populateTeacherFormWithLevel(qId);
      window.SIBACA?.showSibacaToast?.('Data Dimuat Ulang', 'Konfigurasi misi terbaru berhasil dimuat dari database.', 'info');
    } catch (err) {
      window.SIBACA?.showSibacaToast?.('Gagal Memuat Data', err.message, 'warning');
    }
  };

  window.previewQuestFromTeacher = function () {
    const qId = parseInt(document.getElementById('teacher_quest_id')?.value || document.getElementById('teacher_level_id')?.value || document.getElementById('teacherLevelSelect')?.value, 10);
    const quest = findQuestById(qId);
    if (quest) {
      switchGameTab('map');
      setTimeout(() => {
        openLevelDetailModal(quest);
      }, 200);
    }
  };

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
