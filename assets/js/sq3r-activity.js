/**
 * SIBACA - SQ3R Step Wizard Script
 * Handles 5-step navigation (Survey, Question, Read, Recite, Review),
 * field validation, progress indicators, temporary state, and summary modal.
 */

document.addEventListener('DOMContentLoaded', () => {
  const currentStepBadge = document.getElementById('stepCounter');
  const stepNodes = document.querySelectorAll('.step-wizard-node');
  const stepPanels = document.querySelectorAll('.sq3r-step-panel');
  const btnPrev = document.getElementById('btnPrevStep');
  const btnNext = document.getElementById('btnNextStep');
  const formSq3r = document.getElementById('formSq3rAktivitas');

  let currentStep = 1;
  const totalSteps = 5;

  // Restore previous temporary answers from localStorage if present
  loadSavedDraft();

  function showStep(stepNumber) {
    if (stepNumber < 1 || stepNumber > totalSteps) return;

    currentStep = stepNumber;

    // Update Counter badge
    if (currentStepBadge) {
      currentStepBadge.textContent = `${currentStep}/${totalSteps}`;
    }

    // Update Step nodes indicator
    stepNodes.forEach(node => {
      const stepIdx = parseInt(node.getAttribute('data-step'), 10);
      node.classList.remove('active', 'completed');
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

    // Scroll to top of activity card smoothly
    const activityContainer = document.getElementById('sq3rActivityCard');
    if (activityContainer) {
      activityContainer.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }
  }

  // Validate step before proceeding
  function validateCurrentStep() {
    const activePanel = document.querySelector(`.sq3r-step-panel[data-step="${currentStep}"]`);
    if (!activePanel) return true;

    // Validate Survey (Radio required)
    if (currentStep === 1) {
      const selected = activePanel.querySelector('input[name="jawaban_survey"]:checked');
      if (!selected) {
        window.SIBACA?.showSibacaToast('Pilih Jawaban', 'Silakan pilih perkiraan topik bacaan terlebih dahulu.', 'warning');
        return false;
      }
    }

    // Validate Question (At least first question filled)
    if (currentStep === 2) {
      const q1 = document.getElementById('pertanyaan_1');
      if (q1 && !q1.value.trim()) {
        q1.focus();
        window.SIBACA?.showSibacaToast('Tuliskan Pertanyaan', 'Silakan tuliskan setidaknya satu pertanyaan yang ingin kamu ketahui.', 'warning');
        return false;
      }
    }

    // Step 3 is Read (No validation needed, just reading)

    // Validate Recite (At least gagasan utama filled)
    if (currentStep === 4) {
      const gagasan = document.getElementById('gagasan_utama');
      if (gagasan && !gagasan.value.trim()) {
        gagasan.focus();
        window.SIBACA?.showSibacaToast('Tuliskan Gagasan Utama', 'Ayo ceritakan kembali apa gagasan utama dari bacaan!', 'warning');
        return false;
      }
    }

    // Validate Review
    if (currentStep === 5) {
      const rev1 = activePanel.querySelector('input[name="jawaban_review_1"]:checked');
      const kesimpulan = document.getElementById('kesimpulan');
      if (!rev1) {
        window.SIBACA?.showSibacaToast('Lengkapi Review', 'Silakan jawab pertanyaan gagasan utama pada tahap Review.', 'warning');
        return false;
      }
      if (kesimpulan && !kesimpulan.value.trim()) {
        kesimpulan.focus();
        window.SIBACA?.showSibacaToast('Lengkapi Kesimpulan', 'Silakan tuliskan kesimpulan dari bacaan.', 'warning');
        return false;
      }
    }

    return true;
  }

  // Next buttons inside panels
  document.querySelectorAll('[data-action="next-step"]').forEach(btn => {
    btn.addEventListener('click', (e) => {
      e.preventDefault();
      if (validateCurrentStep()) {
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
      if (currentStep > 1) {
        showStep(currentStep - 1);
      }
    });
  });

  // Allow clicking on completed or visited step bubbles
  stepNodes.forEach(node => {
    node.addEventListener('click', () => {
      const targetStep = parseInt(node.getAttribute('data-step'), 10);
      if (targetStep < currentStep || validateCurrentStep()) {
        showStep(targetStep);
      }
    });
  });

  // Final submit handler on Step 5
  const btnFinalFinish = document.getElementById('btnFinalFinish');
  if (btnFinalFinish) {
    btnFinalFinish.addEventListener('click', (e) => {
      if (!validateCurrentStep()) {
        e.preventDefault();
        return;
      }
      saveDraft();
      window.SIBACA?.playSuccessChime();
      window.SIBACA?.showSibacaToast('Hebat Sekali!', 'Kamu telah menyelesaikan semua 5 tahapan SQ3R!', 'success');
      setTimeout(() => {
        window.location.href = 'e-lkpd.html';
      }, 1000);
    });
  }

  // Local storage caching for student convenience
  function saveDraft() {
    try {
      const data = {
        jawaban_survey: document.querySelector('input[name="jawaban_survey"]:checked')?.value || '',
        pertanyaan_1: document.getElementById('pertanyaan_1')?.value || '',
        pertanyaan_2: document.getElementById('pertanyaan_2')?.value || '',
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
        const rad = document.querySelector(`input[name="jawaban_survey"][value="${data.jawaban_survey}"]`);
        if (rad) rad.checked = true;
      }
      if (data.pertanyaan_1 && document.getElementById('pertanyaan_1')) {
        document.getElementById('pertanyaan_1').value = data.pertanyaan_1;
      }
      if (data.pertanyaan_2 && document.getElementById('pertanyaan_2')) {
        document.getElementById('pertanyaan_2').value = data.pertanyaan_2;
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
        const rad = document.querySelector(`input[name="jawaban_review_1"][value="${data.jawaban_review_1}"]`);
        if (rad) rad.checked = true;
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
