/**
 * SIBACA - Sistem Informasi Baca dan Pemahaman
 * Vanilla JavaScript Core Library
 * 
 * Includes:
 * - Text-to-Speech (Web Speech API) in Indonesian (id-ID)
 * - Accessibility Font Resizer
 * - Audio Chimes (Web Audio API synthesizers)
 * - Toast / Notification Alerts
 * - Form Validation & Data Feedback (Preserving semantic POST attributes)
 * - Client-side state persistence (localStorage for demo progress)
 */

document.addEventListener('DOMContentLoaded', () => {
  initActiveNav();
  syncDemoProfileUI();
  initTextToSpeech();
  initFontSizeToggle();
  initFormInteractions();
});

function escapeHtml(value) {
  if (value === null || value === undefined) return '';
  return String(value)
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#39;');
}

function getDemoProfile() {
  if (window.SIBACA_AUTH_USER && typeof window.SIBACA_AUTH_USER === 'object') {
    const auth = window.SIBACA_AUTH_USER;
    return {
      username: auth.username || '',
      nama: auth.nama_lengkap || auth.nama || 'Siswa SIBACA',
      kelas: auth.kelas_nama || auth.kelas || 'Kelas V-A',
      role: auth.role || 'siswa',
      isSimulated: false
    };
  }
  const defaultProfile = {
    username: '0098472311',
    nama: 'Rafi Muhamad',
    kelas: 'V-A',
    role: 'siswa',
    isSimulated: true
  };
  try {
    const rawSession = localStorage.getItem('sibaca_demo_session');
    const savedName = localStorage.getItem('sibaca_student_name');
    if (rawSession) {
      const parsed = JSON.parse(rawSession);
      return {
        ...defaultProfile,
        ...parsed,
        nama: savedName && savedName.trim() ? savedName.trim() : (parsed.nama || defaultProfile.nama)
      };
    }
    if (savedName && savedName.trim()) {
      return { ...defaultProfile, nama: savedName.trim() };
    }
  } catch (e) {
    // Ignore storage parse error
  }
  return defaultProfile;
}

function setDemoProfile(profile) {
  try {
    const current = getDemoProfile();
    const merged = {
      ...current,
      ...profile,
      isSimulated: true,
      updatedAt: new Date().toISOString()
    };
    localStorage.setItem('sibaca_demo_session', JSON.stringify(merged));
    if (merged.nama) {
      localStorage.setItem('sibaca_student_name', merged.nama);
    }
    syncDemoProfileUI();
    return merged;
  } catch (e) {
    return profile;
  }
}

function syncDemoProfileUI() {
  if (window.SIBACA_AUTH_USER && typeof window.SIBACA_AUTH_USER === 'object') {
    const profile = getDemoProfile();
    document.querySelectorAll('[data-sibaca-prefill="nama"]').forEach(el => {
      if (!el.dataset.userEdited && !el.value) el.value = profile.nama;
    });
    document.querySelectorAll('[data-sibaca-prefill="username"]').forEach(el => {
      if (!el.dataset.userEdited && !el.value) el.value = profile.username;
    });
    document.querySelectorAll('[data-sibaca-prefill="kelas"]').forEach(el => {
      if (!el.dataset.userEdited && !el.value) el.value = profile.kelas;
    });
    return;
  }

  const profile = getDemoProfile();
  document.querySelectorAll('.user-profile-badge span').forEach(span => {
    span.textContent = profile.nama;
  });

  // Sync optional prefill fields on forms if user already changed active demo profile
  document.querySelectorAll('[data-sibaca-prefill="nama"]').forEach(el => {
    if (!el.dataset.userEdited) {
      el.value = profile.nama;
    }
  });
  document.querySelectorAll('[data-sibaca-prefill="username"]').forEach(el => {
    if (!el.dataset.userEdited) {
      el.value = profile.username;
    }
  });
  document.querySelectorAll('[data-sibaca-prefill="kelas"]').forEach(el => {
    if (!el.dataset.userEdited) {
      el.value = profile.kelas.startsWith('Kelas') ? profile.kelas : `Kelas ${profile.kelas}`;
    }
  });
}

// Highlight current page in navbar
function initActiveNav() {
  const rawFile = window.location.pathname.split('/').pop() || '';
  const isServerPage = Boolean(
    typeof window.SIBACA_CSRF_TOKEN !== 'undefined' ||
    document.querySelector('.nav-link-sibaca[href$=".php"]')
  );
  const currentPath = rawFile || (isServerPage ? 'index.php' : 'index.html');
  const parentRouteMap = {
    'detail-materi.php': 'materi.php',
    'detail-materi.html': 'materi.html',
    'aktivitas-sq3r.php': 'sq3r.php',
    'aktivitas-sq3r.html': 'sq3r.html',
    'detail-lkpd.php': 'e-lkpd.php',
    'detail-lkpd.html': 'e-lkpd.html',
    'hasil-evaluasi.php': 'evaluasi.php',
    'hasil-evaluasi.html': 'evaluasi.html'
  };
  const resolvedPath = parentRouteMap[currentPath] || currentPath;
  const navLinks = document.querySelectorAll('.nav-link-sibaca');

  navLinks.forEach(link => {
    const hrefRaw = link.getAttribute('href') || '';
    const hrefFile = hrefRaw.split('/').pop().split('?')[0] || '';
    if (
      hrefFile === resolvedPath ||
      (rawFile === '' && (hrefFile === 'index.html' || hrefFile === 'index.php'))
    ) {
      link.classList.add('active');
    } else {
      link.classList.remove('active');
    }
  });
}

// Text-to-Speech for Reading Comprehension (Sentence-chunked for mobile reliability)
let activeTtsBtn = null;
let activeTtsTarget = null;
let activeSpeechSessionId = 0;

function resetAllTtsButtons() {
  document.querySelectorAll('[data-action="tts-read"]').forEach(b => {
    if (b.dataset.originalHtml) {
      b.innerHTML = b.dataset.originalHtml;
    }
    b.classList.remove('btn-warning');
    if (!b.classList.contains('btn-light') && !b.classList.contains('btn-outline-secondary') && !b.classList.contains('btn-outline-primary')) {
      b.classList.add('btn-light');
    }
    b.setAttribute('aria-pressed', 'false');
  });
  if (activeTtsTarget) {
    activeTtsTarget.classList.remove('tts-speaking-active');
    activeTtsTarget = null;
  }
  activeTtsBtn = null;
}

function stopSpeech() {
  activeSpeechSessionId++;
  if ('speechSynthesis' in window && window.speechSynthesis) {
    window.speechSynthesis.cancel();
  }
  resetAllTtsButtons();
}

function splitSpeechChunks(rawText) {
  const cleaned = String(rawText || '').replace(/\s+/g, ' ').trim();
  if (!cleaned) return [];
  const sentences = cleaned.match(/[^.!?]+[.!?]?/g) || [cleaned];
  const chunks = [];
  let buffer = '';
  sentences.forEach(part => {
    const s = part.trim();
    if (!s) return;
    if ((buffer + ' ' + s).length <= 180) {
      buffer = buffer ? `${buffer} ${s}` : s;
    } else {
      if (buffer) chunks.push(buffer);
      buffer = s;
    }
  });
  if (buffer) chunks.push(buffer);
  return chunks;
}

function speakText(textToRead, btn = null, highlightEl = null) {
  if (!('speechSynthesis' in window) || typeof SpeechSynthesisUtterance === 'undefined') {
    showSibacaToast('Fitur Suara Belum Tersedia', 'Perangkat atau browser ini belum mendukung pembaca suara otomatis.', 'warning');
    return;
  }

  const isSameBtnSpeaking = (window.speechSynthesis.speaking || window.speechSynthesis.pending) && btn && activeTtsBtn === btn;
  if (isSameBtnSpeaking) {
    stopSpeech();
    return;
  }

  stopSpeech();

  const chunks = splitSpeechChunks(textToRead);
  if (!chunks.length) {
    showSibacaToast('Teks Kosong', 'Tidak ada teks yang dapat dibacakan saat ini.', 'info');
    return;
  }

  const sessionId = ++activeSpeechSessionId;
  activeTtsBtn = btn;
  activeTtsTarget = highlightEl || null;

  if (btn) {
    if (!btn.dataset.originalHtml) {
      btn.dataset.originalHtml = btn.innerHTML;
    }
    btn.innerHTML = '<i class="bi bi-stop-circle-fill me-1 text-danger"></i> Hentikan Suara';
    btn.classList.remove('btn-light');
    btn.classList.add('btn-warning');
    btn.setAttribute('aria-pressed', 'true');
  }
  if (activeTtsTarget) {
    activeTtsTarget.classList.add('tts-speaking-active');
  }

  let idx = 0;
  function speakNextChunk() {
    if (sessionId !== activeSpeechSessionId) return;
    if (idx >= chunks.length) {
      resetAllTtsButtons();
      return;
    }

    const utt = new SpeechSynthesisUtterance(chunks[idx]);
    utt.lang = 'id-ID';
    utt.rate = 0.94;
    utt.pitch = 1.04;

    utt.onend = () => {
      if (sessionId !== activeSpeechSessionId) return;
      idx++;
      speakNextChunk();
    };
    utt.onerror = () => {
      if (sessionId === activeSpeechSessionId) {
        resetAllTtsButtons();
      }
    };

    window.speechSynthesis.speak(utt);
  }

  speakNextChunk();
}

function initTextToSpeech() {
  const ttsButtons = document.querySelectorAll('[data-action="tts-read"]');
  if (!ttsButtons.length) return;

  ttsButtons.forEach(btn => {
    if (!btn.dataset.originalHtml) {
      btn.dataset.originalHtml = btn.innerHTML;
    }

    btn.addEventListener('click', (e) => {
      e.preventDefault();
      const targetSelector = btn.getAttribute('data-target') || '#readingContent';
      const targetEl = document.querySelector(targetSelector);
      if (!targetEl) return;

      const textToRead = (targetEl.innerText || targetEl.textContent || '').trim();
      speakText(textToRead, btn, targetEl);
    });
  });

  window.addEventListener('beforeunload', () => {
    if ('speechSynthesis' in window && window.speechSynthesis && window.speechSynthesis.speaking) {
      window.speechSynthesis.cancel();
    }
  });
}

// Text Size Toggle with cross-page font preference sync
function applyFontPreferenceToElement(targetEl, btn, isLarge) {
  if (!targetEl) return;
  if (isLarge) {
    targetEl.classList.add('font-large');
    document.body.classList.add('font-large-body');
    if (btn) {
      btn.innerHTML = '<i class="bi bi-zoom-out me-1"></i> Teks Normal';
      btn.setAttribute('aria-pressed', 'true');
    }
  } else {
    targetEl.classList.remove('font-large');
    document.body.classList.remove('font-large-body');
    if (btn && btn.dataset.originalHtml) {
      btn.innerHTML = btn.dataset.originalHtml;
      btn.setAttribute('aria-pressed', 'false');
    }
  }
}

function initFontSizeToggle() {
  const zoomBtns = document.querySelectorAll('[data-action="toggle-font-size"]');
  let savedPref = 'normal';
  try {
    savedPref = localStorage.getItem('sibaca_font_pref') || 'normal';
  } catch (e) {
    savedPref = 'normal';
  }

  if (savedPref === 'large') {
    document.body.classList.add('font-large-body');
  }

  zoomBtns.forEach(btn => {
    if (!btn.dataset.originalHtml) {
      btn.dataset.originalHtml = btn.innerHTML;
    }

    const initialSelector = btn.getAttribute('data-target') || '#readingContent';
    const initialTarget = document.querySelector(initialSelector);
    if (savedPref === 'large' && initialTarget) {
      applyFontPreferenceToElement(initialTarget, btn, true);
    }

    btn.addEventListener('click', (e) => {
      e.preventDefault();
      const targetSelector = btn.getAttribute('data-target') || '#readingContent';
      const targetEl = document.querySelector(targetSelector);
      if (!targetEl) return;

      const makeLarge = !targetEl.classList.contains('font-large');
      applyFontPreferenceToElement(targetEl, btn, makeLarge);
      try {
        localStorage.setItem('sibaca_font_pref', makeLarge ? 'large' : 'normal');
      } catch (err) {
        // Ignore storage errors
      }
      showSibacaToast(
        makeLarge ? 'Teks Diperbesar' : 'Teks Ukuran Normal',
        makeLarge ? 'Huruf bacaan dibuat lebih besar agar mudah dibaca.' : 'Huruf bacaan dikembalikan ke ukuran standar.',
        'info'
      );
    });
  });
}

// Web Audio API Synthesizer for Friendly Learning Chimes
const AudioCtxClass = window.AudioContext || window.webkitAudioContext;
const audioCtx = AudioCtxClass ? new AudioCtxClass() : null;

function playSuccessChime() {
  if (!audioCtx) return;
  try {
    if (audioCtx.state === 'suspended') {
      audioCtx.resume();
    }
    const now = audioCtx.currentTime;

    const osc1 = audioCtx.createOscillator();
    const gain1 = audioCtx.createGain();
    osc1.type = 'sine';
    osc1.frequency.setValueAtTime(523.25, now);
    gain1.gain.setValueAtTime(0.12, now);
    gain1.gain.exponentialRampToValueAtTime(0.001, now + 0.35);
    osc1.connect(gain1);
    gain1.connect(audioCtx.destination);
    osc1.start(now);
    osc1.stop(now + 0.35);

    const osc2 = audioCtx.createOscillator();
    const gain2 = audioCtx.createGain();
    osc2.type = 'sine';
    osc2.frequency.setValueAtTime(659.25, now + 0.12);
    gain2.gain.setValueAtTime(0.15, now + 0.12);
    gain2.gain.exponentialRampToValueAtTime(0.001, now + 0.55);
    osc2.connect(gain2);
    gain2.connect(audioCtx.destination);
    osc2.start(now + 0.12);
    osc2.stop(now + 0.55);
  } catch (err) {
    // Audio context silently ignored if restricted by browser policy
  }
}

// Toast Feedback Generator (XSS-safe)
function showSibacaToast(title, message, type = 'info') {
  let toastContainer = document.getElementById('sibacaToastContainer');
  if (!toastContainer) {
    toastContainer = document.createElement('div');
    toastContainer.id = 'sibacaToastContainer';
    toastContainer.className = 'toast-container position-fixed bottom-0 end-0 p-3';
    toastContainer.style.zIndex = '1090';
    document.body.appendChild(toastContainer);
  }

  const toastId = 'toast_' + Date.now() + '_' + Math.floor(Math.random() * 1000);
  const iconClass = type === 'success' ? 'bi-check-circle-fill text-success' : (type === 'warning' ? 'bi-exclamation-triangle-fill text-warning' : 'bi-info-circle-fill text-primary');

  const toastHtml = `
    <div id="${toastId}" class="toast align-items-center border-0 shadow-lg" role="alert" aria-live="assertive" aria-atomic="true" style="border-radius: 16px; overflow: hidden; background: #ffffff;">
      <div class="toast-header border-bottom-0 pb-1 pt-3 px-3">
        <i class="bi ${iconClass} me-2 fs-5"></i>
        <strong class="me-auto text-navy" style="font-family: 'Poppins', sans-serif;">${escapeHtml(title)}</strong>
        <small class="text-muted">Baru saja</small>
        <button type="button" class="btn-close" data-bs-dismiss="toast" aria-label="Close"></button>
      </div>
      <div class="toast-body pt-1 pb-3 px-3 fs-6 text-secondary">
        ${escapeHtml(message)}
      </div>
    </div>
  `;

  toastContainer.insertAdjacentHTML('beforeend', toastHtml);
  const toastElem = document.getElementById(toastId);
  if (toastElem) {
    toastElem.addEventListener('hidden.bs.toast', () => {
      toastElem.remove();
    });
    if (window.bootstrap && window.bootstrap.Toast) {
      const toast = new bootstrap.Toast(toastElem, { delay: 4000 });
      toast.show();
    }
  }
}

// Global Form Integration Handler
function initFormInteractions() {
  document.querySelectorAll('form[data-sibaca-form]').forEach(form => {
    form.addEventListener('submit', (e) => {
      if (!form.checkValidity()) {
        e.preventDefault();
        e.stopPropagation();
        form.classList.add('was-validated');
        showSibacaToast('Form Belum Lengkap', 'Silakan isi seluruh kolom yang wajib diisi terlebih dahulu ya!', 'warning');
        return;
      }

      const redirectUrl = form.getAttribute('data-redirect');
      if (redirectUrl) {
        e.preventDefault();
        playSuccessChime();
        showSibacaToast('Berhasil Disimpan!', 'Jawabanmu telah direkam untuk sesi belajar ini.', 'success');
        setTimeout(() => {
          window.location.href = redirectUrl;
        }, 1200);
      }
    });
  });
}

window.SIBACA = {
  escapeHtml,
  getDemoProfile,
  setDemoProfile,
  syncDemoProfileUI,
  speakText,
  stopSpeech,
  applyFontPreferenceToElement,
  playSuccessChime,
  showSibacaToast
};
