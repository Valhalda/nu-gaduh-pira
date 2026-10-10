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
  initTextToSpeech();
  initFontSizeToggle();
  initFormInteractions();
});

// Highlight current page in navbar
function initActiveNav() {
  const currentPath = window.location.pathname.split('/').pop() || 'index.html';
  const navLinks = document.querySelectorAll('.nav-link-sibaca');
  
  navLinks.forEach(link => {
    const href = link.getAttribute('href');
    if (href === currentPath || (currentPath === '' && href === 'index.html')) {
      link.classList.add('active');
    } else {
      link.classList.remove('active');
    }
  });
}

// Text-to-Speech for Reading Comprehension
let speechUtterance = null;
function initTextToSpeech() {
  const ttsButtons = document.querySelectorAll('[data-action="tts-read"]');
  if (!ttsButtons.length) return;

  ttsButtons.forEach(btn => {
    btn.addEventListener('click', (e) => {
      e.preventDefault();
      const targetSelector = btn.getAttribute('data-target') || '#readingContent';
      const targetEl = document.querySelector(targetSelector);
      
      if (!targetEl) return;

      if (window.speechSynthesis.speaking) {
        window.speechSynthesis.cancel();
        btn.innerHTML = '<i class="bi bi-volume-up-fill me-1"></i> Dengarkan Teks';
        btn.classList.remove('btn-warning');
        btn.classList.add('btn-light');
        return;
      }

      const textToRead = targetEl.innerText || targetEl.textContent;
      if (!textToRead) return;

      speechUtterance = new SpeechSynthesisUtterance(textToRead);
      speechUtterance.lang = 'id-ID'; // Indonesian
      speechUtterance.rate = 0.95; // Gentle pace for students
      speechUtterance.pitch = 1.05;

      speechUtterance.onstart = () => {
        btn.innerHTML = '<i class="bi bi-stop-circle-fill me-1 text-danger"></i> Berhenti Mendengarkan';
        btn.classList.remove('btn-light');
        btn.classList.add('btn-warning');
      };

      speechUtterance.onend = () => {
        btn.innerHTML = '<i class="bi bi-volume-up-fill me-1"></i> Dengarkan Teks';
        btn.classList.remove('btn-warning');
        btn.classList.add('btn-light');
      };

      speechUtterance.onerror = () => {
        btn.innerHTML = '<i class="bi bi-volume-up-fill me-1"></i> Dengarkan Teks';
        btn.classList.remove('btn-warning');
        btn.classList.add('btn-light');
      };

      window.speechSynthesis.speak(speechUtterance);
    });
  });
}

// Text Size Toggle
function initFontSizeToggle() {
  const zoomBtns = document.querySelectorAll('[data-action="toggle-font-size"]');
  zoomBtns.forEach(btn => {
    btn.addEventListener('click', (e) => {
      e.preventDefault();
      const targetSelector = btn.getAttribute('data-target') || '#readingContent';
      const targetEl = document.querySelector(targetSelector);
      if (!targetEl) return;

      if (targetEl.classList.contains('font-large')) {
        targetEl.classList.remove('font-large');
        btn.innerHTML = '<i class="bi bi-zoom-in me-1"></i> Perbesar Teks';
      } else {
        targetEl.classList.add('font-large');
        btn.innerHTML = '<i class="bi bi-zoom-out me-1"></i> Ukuran Normal';
      }
    });
  });
}

// Web Audio API Synthesizer for Friendly Learning Chimes
const audioCtx = window.AudioContext || window.webkitAudioContext ? new (window.AudioContext || window.webkitAudioContext)() : null;

function playSuccessChime() {
  if (!audioCtx) return;
  try {
    if (audioCtx.state === 'suspended') {
      audioCtx.resume();
    }
    const now = audioCtx.currentTime;
    
    // Tone 1
    const osc1 = audioCtx.createOscillator();
    const gain1 = audioCtx.createGain();
    osc1.type = 'sine';
    osc1.frequency.setValueAtTime(523.25, now); // C5
    gain1.gain.setValueAtTime(0.12, now);
    gain1.gain.exponentialRampToValueAtTime(0.001, now + 0.35);
    osc1.connect(gain1);
    gain1.connect(audioCtx.destination);
    osc1.start(now);
    osc1.stop(now + 0.35);

    // Tone 2
    const osc2 = audioCtx.createOscillator();
    const gain2 = audioCtx.createGain();
    osc2.type = 'sine';
    osc2.frequency.setValueAtTime(659.25, now + 0.12); // E5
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

// Toast Feedback Generator
function showSibacaToast(title, message, type = 'info') {
  let toastContainer = document.getElementById('sibacaToastContainer');
  if (!toastContainer) {
    toastContainer = document.createElement('div');
    toastContainer.id = 'sibacaToastContainer';
    toastContainer.className = 'toast-container position-fixed bottom-0 end-0 p-3';
    toastContainer.style.zIndex = '1090';
    document.body.appendChild(toastContainer);
  }

  const toastId = 'toast_' + Date.now();
  const iconClass = type === 'success' ? 'bi-check-circle-fill text-success' : (type === 'warning' ? 'bi-exclamation-triangle-fill text-warning' : 'bi-info-circle-fill text-primary');
  
  const toastHtml = `
    <div id="${toastId}" class="toast align-items-center border-0 shadow-lg" role="alert" aria-live="assertive" aria-atomic="true" style="border-radius: 16px; overflow: hidden; background: #ffffff;">
      <div class="toast-header border-bottom-0 pb-1 pt-3 px-3">
        <i class="bi ${iconClass} me-2 fs-5"></i>
        <strong class="me-auto text-navy" style="font-family: 'Poppins', sans-serif;">${title}</strong>
        <small class="text-muted">Baru saja</small>
        <button type="button" class="btn-close" data-bs-dismiss="toast" aria-label="Close"></button>
      </div>
      <div class="toast-body pt-1 pb-3 px-3 fs-6 text-secondary">
        ${message}
      </div>
    </div>
  `;

  toastContainer.insertAdjacentHTML('beforeend', toastHtml);
  const toastElem = document.getElementById(toastId);
  if (window.bootstrap && window.bootstrap.Toast) {
    const toast = new bootstrap.Toast(toastElem, { delay: 4000 });
    toast.show();
  }
}

// Global Form Integration Handler
function initFormInteractions() {
  document.querySelectorAll('form[data-sibaca-form]').forEach(form => {
    form.addEventListener('submit', (e) => {
      // Check HTML5 validity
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
  playSuccessChime,
  showSibacaToast
};
