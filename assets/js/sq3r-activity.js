/**
 * SIBACA - SQ3R Step Wizard Script
 * Handles 5-step navigation (Survey, Question, Read, Recite, Review),
 * field validation, progress indicators, temporary state, and summary modal.
 */

document.addEventListener('DOMContentLoaded', () => {
  const currentStepBadge = document.getElementById('stepCounter');
  const hiddenTahapSq3r = document.getElementById('hiddenTahapSq3r');
  const stepNodes = document.querySelectorAll('.step-wizard-node');
  const stepPanels = document.querySelectorAll('.sq3r-step-panel');
  const formSq3r = document.getElementById('formSq3rAktivitas');

  let currentStep = 1;
  const totalSteps = 5;
  let isSubmitting = false;

  // Restore previous temporary answers from localStorage if present
  loadSavedDraft();

  function showStep(stepNumber) {
    if (stepNumber < 1 || stepNumber > totalSteps) return;

    currentStep = stepNumber;

    if (hiddenTahapSq3r) {
      hiddenTahapSq3r.value = String(currentStep);
    }

    // Update Counter badge
    if (currentStepBadge) {
      currentStepBadge.textContent = `${currentStep}/${totalSteps}`;
    }

    // Update Step nodes indicator
    stepNodes.forEach(node => {
      const stepIdx = parseInt(node.getAttribute('data-step'), 10);
      node.classList.remove('active', 'completed');
      node.setAttribute('aria-current', stepIdx === currentStep ? 'step' : 'false');
      if (stepIdx === currentStep) {
        node.classList.add('active');
      } else if (stepIdx < currentStep) {
        node.classList.add('completed');
      }
    });

    // Update Step panels visibility
    stepPanels.forEach(panel => {
      const panelStep = parseInt(panel.getAttribute('data-step'), 10);
      if (panelStep === currentStep) {
        panel.classList.remove('d-none');
        panel.classList.add('animate-fade-in');
      } else {
        panel.classList.add('d-none');
        panel.classList.remove('animate-fade-in');
      }
    });

    // Scroll smoothly to top of activity card
    const activityContainer = document.getElementById('sq3rActivityCard') || formSq3r;
    if (activityContainer) {
      activityContainer.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }
  }

  // Validate a specific step number (1..5)
  function validateStep(stepNum, showFeedback = true) {
    const panel = document.querySelector(`.sq3r-step-panel[data-step="${stepNum}"]`);
    if (!panel) return true;

    if (stepNum === 1) {
      const selected = panel.querySelector('input[name="jawaban_survey"]:checked');
      if (!selected) {
        if (showFeedback) {
          window.SIBACA?.showSibacaToast('Pilih Jawaban Survey', 'Silakan pilih perkiraan topik bacaan terlebih dahulu.', 'warning');
        }
        return false;
      }
    }

    if (stepNum === 2) {
      const q1 = document.getElementById('pertanyaan_1');
      if (q1 && !q1.value.trim()) {
        if (showFeedback) {
          q1.focus();
          window.SIBACA?.showSibacaToast('Tuliskan Pertanyaan', 'Silakan tuliskan setidaknya satu pertanyaan yang ingin kamu ketahui.', 'warning');
        }
        return false;
      }
    }

    // Step 3 (Read): reading & optional keywords

    if (stepNum === 4) {
      const gagasan = document.getElementById('gagasan_utama');
      if (gagasan && !gagasan.value.trim()) {
        if (showFeedback) {
          gagasan.focus();
          window.SIBACA?.showSibacaToast('Tuliskan Gagasan Utama', 'Ayo ceritakan kembali apa gagasan utama dari bacaan!', 'warning');
        }
        return false;
      }
    }

    if (stepNum === 5) {
      const rev1 = panel.querySelector('input[name="jawaban_review_1"]:checked');
      const kesimpulan = document.getElementById('kesimpulan');
      if (!rev1) {
        if (showFeedback) {
          window.SIBACA?.showSibacaToast('Lengkapi Review', 'Silakan jawab pertanyaan gagasan utama pada tahap Review.', 'warning');
        }
        return false;
      }
      if (kesimpulan && !kesimpulan.value.trim()) {
        if (showFeedback) {
          kesimpulan.focus();
          window.SIBACA?.showSibacaToast('Lengkapi Kesimpulan', 'Silakan tuliskan kesimpulan dari bacaan.', 'warning');
        }
        return false;
      }
    }

    return true;
  }

  // Next buttons inside panels
  document.querySelectorAll('[data-action="next-step"]').forEach(btn => {
    btn.addEventListener('click', (e) => {
      e.preventDefault();
      if (validateStep(currentStep, true)) {
        window.SIBACA?.playSuccessChime();
        saveDraft();
        if (currentStep < totalSteps) {
          showStep(currentStep + 1);
        }
      }
    });
  });

  // Previous buttons inside panels
  document.querySelectorAll('[data-action="prev-step"]').forEach(btn => {
    btn.addEventListener('click', (e) => {
      e.preventDefault();
      saveDraft();
      if (currentStep > 1) {
        showStep(currentStep - 1);
      }
    });
  });

  // Allow clicking or keyboard activating step bubbles with sequential validation
  function handleStepJump(targetStep) {
    if (!Number.isInteger(targetStep) || targetStep < 1 || targetStep > totalSteps) return;
    if (targetStep === currentStep) return;

    if (targetStep < currentStep) {
      saveDraft();
      showStep(targetStep);
      return;
    }

    for (let s = currentStep; s < targetStep; s++) {
      if (!validateStep(s, false)) {
        showStep(s);
        validateStep(s, true);
        return;
      }
    }
    saveDraft();
    showStep(targetStep);
  }

  stepNodes.forEach(node => {
    node.addEventListener('click', () => {
      const targetStep = parseInt(node.getAttribute('data-step'), 10);
      handleStepJump(targetStep);
    });
    node.addEventListener('keydown', (e) => {
      if (e.key === 'Enter' || e.key === ' ') {
        e.preventDefault();
        const targetStep = parseInt(node.getAttribute('data-step'), 10);
        handleStepJump(targetStep);
      }
    });
  });

  // Auto-save draft whenever form inputs change
  if (formSq3r) {
    formSq3r.addEventListener('input', () => saveDraft());
    formSq3r.addEventListener('change', () => saveDraft());

    // Unified submit handler on Step 5
    formSq3r.addEventListener('submit', (e) => {
      e.preventDefault();
      if (isSubmitting) return;

      // Validate all 5 steps sequentially so hidden steps never fail silently
      for (let s = 1; s <= totalSteps; s++) {
        if (!validateStep(s, false)) {
          showStep(s);
          validateStep(s, true);
          return;
        }
      }

      isSubmitting = true;
      saveDraft();
      syncSq3rCompletionToDashboard();

      const btnFinish = document.getElementById('btnFinalFinish');
      if (btnFinish) {
        btnFinish.disabled = true;
        btnFinish.innerHTML = '<span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>Menyimpan...';
      }

      window.SIBACA?.playSuccessChime();
      window.SIBACA?.showSibacaToast('Hebat Sekali!', 'Kamu telah menyelesaikan semua 5 tahapan SQ3R!', 'success');

      const redirectTarget = formSq3r.getAttribute('data-redirect') || 'e-lkpd.html';
      setTimeout(() => {
        window.location.href = redirectTarget;
      }, 1100);
    });
  }

  function syncSq3rCompletionToDashboard() {
    try {
      const raw = localStorage.getItem('sibaca_crud_sq3r');
      let list = raw ? JSON.parse(raw) : [];
      if (!Array.isArray(list)) list = [];

      const surveyVal = document.querySelector('input[name="jawaban_survey"]:checked')?.value || '';
      const surveyNote = document.getElementById('catatan_survey')?.value.trim() || '';
      const q1Val = document.getElementById('pertanyaan_1')?.value.trim() || '';
      const q2Val = document.getElementById('pertanyaan_2')?.value.trim() || '';
      const kataKunciVal = document.getElementById('kata_kunci')?.value.trim() || '';
      const gagasanVal = document.getElementById('gagasan_utama')?.value.trim() || '';
      const kesimpulanVal = document.getElementById('kesimpulan')?.value.trim() || '';

      const activeId = 'sq3r-aktivitas-1';
      const judulBacaan = document.querySelector('input[name="judul_bacaan"]')?.value || 'Mengapa Kita Harus Menghemat Air?';
      const payload = {
        id: activeId,
        judul_teks: judulBacaan,
        survey_note: [surveyVal, surveyNote].filter(Boolean).join(' - ') || 'Pentingnya menghemat air',
        question_note: [q1Val, q2Val].filter(Boolean).join(' | '),
        read_note: kataKunciVal || 'Air bersih, hemat air, keran, sumber daya alam',
        recite_note: gagasanVal,
        review_note: kesimpulanVal,
        status: 'Selesai',
        tanggal: new Date().toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' })
      };

      const idx = list.findIndex(item => String(item.id) === activeId || item.judul_teks === payload.judul_teks);
      if (idx >= 0) {
        list[idx] = { ...list[idx], ...payload };
      } else {
        list.unshift(payload);
      }
      localStorage.setItem('sibaca_crud_sq3r', JSON.stringify(list));
    } catch (e) {
      // Ignore storage failures
    }
  }

  // Local storage caching for student convenience
  function saveDraft() {
    try {
      const data = {
        jawaban_survey: document.querySelector('input[name="jawaban_survey"]:checked')?.value || '',
        catatan_survey: document.getElementById('catatan_survey')?.value || '',
        pertanyaan_1: document.getElementById('pertanyaan_1')?.value || '',
        pertanyaan_2: document.getElementById('pertanyaan_2')?.value || '',
        kata_kunci: document.getElementById('kata_kunci')?.value || '',
        gagasan_utama: document.getElementById('gagasan_utama')?.value || '',
        informasi_penting: document.getElementById('informasi_penting')?.value || '',
        penjelasan_siswa: document.getElementById('penjelasan_siswa')?.value || '',
        jawaban_review_1: document.querySelector('input[name="jawaban_review_1"]:checked')?.value || '',
        kesimpulan: document.getElementById('kesimpulan')?.value || '',
        lastUpdated: new Date().toISOString()
      };
      localStorage.setItem('sibaca_sq3r_draft', JSON.stringify(data));
    } catch (e) {
      // Storage unavailable or disabled
    }
  }

  function loadSavedDraft() {
    try {
      const raw = localStorage.getItem('sibaca_sq3r_draft');
      if (!raw) return;
      const data = JSON.parse(raw);

      if (data.jawaban_survey) {
        document.querySelectorAll('input[name="jawaban_survey"]').forEach(rad => {
          if (rad.value === data.jawaban_survey) rad.checked = true;
        });
      }
      if (data.catatan_survey && document.getElementById('catatan_survey')) {
        document.getElementById('catatan_survey').value = data.catatan_survey;
      }
      if (data.pertanyaan_1 && document.getElementById('pertanyaan_1')) {
        document.getElementById('pertanyaan_1').value = data.pertanyaan_1;
      }
      if (data.pertanyaan_2 && document.getElementById('pertanyaan_2')) {
        document.getElementById('pertanyaan_2').value = data.pertanyaan_2;
      }
      if (data.kata_kunci && document.getElementById('kata_kunci')) {
        document.getElementById('kata_kunci').value = data.kata_kunci;
      }
      if (data.gagasan_utama && document.getElementById('gagasan_utama')) {
        document.getElementById('gagasan_utama').value = data.gagasan_utama;
      }
      if (data.informasi_penting && document.getElementById('informasi_penting')) {
        document.getElementById('informasi_penting').value = data.informasi_penting;
      }
      if (data.penjelasan_siswa && document.getElementById('penjelasan_siswa')) {
        document.getElementById('penjelasan_siswa').value = data.penjelasan_siswa;
      }
      if (data.jawaban_review_1) {
        document.querySelectorAll('input[name="jawaban_review_1"]').forEach(rad => {
          if (rad.value === data.jawaban_review_1) rad.checked = true;
        });
      }
      if (data.kesimpulan && document.getElementById('kesimpulan')) {
        document.getElementById('kesimpulan').value = data.kesimpulan;
      }
    } catch (e) {
      // Ignore corrupt json
    }
  }

  // Initialize first view
  showStep(1);
});
