/**
 * SIBACA - SQ3R Step Wizard Script (Terintegrasi Backend PHP + MySQL)
 * Handles 5-step navigation (Survey, Question, Read, Recite, Review),
 * field validation, progress indicators, MySQL draft auto-save, and final submission.
 */

document.addEventListener('DOMContentLoaded', () => {
  const sq3rState = window.SIBACA_SQ3R_STATE || {};
  const isLocked = Boolean(sq3rState.isSubmitted);
  const saveUrl = sq3rState.saveUrl || 'actions/sq3r_save.php';
  const defaultRedirectUrl = sq3rState.redirectUrl || 'e-lkpd.php';

  const currentStepBadge = document.getElementById('stepCounter');
  const hiddenTahapSq3r = document.getElementById('hiddenTahapSq3r');
  const hiddenSq3rMode = document.getElementById('hiddenSq3rMode');
  const saveStatusEl = document.getElementById('sq3rSaveStatus');
  const stepNodes = document.querySelectorAll('.step-wizard-node');
  const stepPanels = document.querySelectorAll('.sq3r-step-panel');
  const formSq3r = document.getElementById('formSq3rAktivitas');

  const totalSteps = 5;
  let currentStep = Math.min(totalSteps, Math.max(1, parseInt(sq3rState.initialStep || hiddenTahapSq3r?.value || '1', 10) || 1));
  let isSubmitting = false;
  let draftTimer = null;
  let isDraftSaving = false;
  let pendingDraftAfterCurrent = false;

  function setSaveStatus(state, text) {
    if (!saveStatusEl) return;
    if (state === 'saving') {
      saveStatusEl.className = 'badge bg-warning-subtle text-warning-emphasis border px-3 py-2 rounded-pill small fw-semibold';
      saveStatusEl.innerHTML = '<i class="bi bi-arrow-repeat me-1"></i> ' + (window.SIBACA?.escapeHtml(text) || text);
    } else if (state === 'saved') {
      saveStatusEl.className = 'badge bg-info-subtle text-info-emphasis border px-3 py-2 rounded-pill small fw-semibold';
      saveStatusEl.innerHTML = '<i class="bi bi-cloud-check-fill me-1"></i> ' + (window.SIBACA?.escapeHtml(text) || text);
    } else if (state === 'error') {
      saveStatusEl.className = 'badge bg-danger-subtle text-danger border px-3 py-2 rounded-pill small fw-semibold';
      saveStatusEl.innerHTML = '<i class="bi bi-exclamation-triangle-fill me-1"></i> ' + (window.SIBACA?.escapeHtml(text) || text);
    } else if (state === 'locked') {
      saveStatusEl.className = 'badge bg-success-subtle text-success border px-3 py-2 rounded-pill small fw-semibold';
      saveStatusEl.innerHTML = '<i class="bi bi-lock-fill me-1"></i> ' + (window.SIBACA?.escapeHtml(text) || text);
    }
  }

  function showStep(stepNumber, shouldScroll = true) {
    if (stepNumber < 1 || stepNumber > totalSteps) return;

    currentStep = stepNumber;

    if (hiddenTahapSq3r) {
      hiddenTahapSq3r.value = String(currentStep);
    }

    if (currentStepBadge) {
      currentStepBadge.textContent = `${currentStep}/${totalSteps}`;
    }

    stepNodes.forEach(node => {
      const stepIdx = parseInt(node.getAttribute('data-step'), 10);
      node.classList.remove('active', 'completed');
      node.setAttribute('aria-current', stepIdx === currentStep ? 'step' : 'false');
      if (stepIdx === currentStep) {
        node.classList.add('active');
      } else if (isLocked || stepIdx < currentStep) {
        node.classList.add('completed');
      }
    });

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

    if (shouldScroll) {
      const activityContainer = document.getElementById('sq3rActivityCard') || formSq3r;
      if (activityContainer) {
        activityContainer.scrollIntoView({ behavior: 'smooth', block: 'start' });
      }
    }
  }

  function validateStep(stepNum, showFeedback = true) {
    if (isLocked) return true;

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

  async function saveDraftToServer(showSuccessToast = false) {
    if (!formSq3r || isLocked || isSubmitting) return;

    if (isDraftSaving) {
      pendingDraftAfterCurrent = true;
      return;
    }

    isDraftSaving = true;
    setSaveStatus('saving', 'Menyimpan draft...');

    try {
      const formData = new FormData(formSq3r);
      formData.set('mode', 'draft');
      formData.set('tahap_sq3r', String(currentStep));

      const response = await fetch(saveUrl, {
        method: 'POST',
        headers: {
          'Accept': 'application/json',
          'X-Requested-With': 'XMLHttpRequest',
          'X-CSRF-Token': window.SIBACA_CSRF_TOKEN || ''
        },
        body: formData,
        credentials: 'same-origin'
      });

      const payload = await response.json();
      if (!response.ok || !payload.ok) {
        throw new Error(payload.message || 'Gagal menyimpan draft.');
      }

      const timeLabel = payload.saved_at_label ? ` (${payload.saved_at_label})` : '';
      setSaveStatus('saved', 'Draft tersimpan' + timeLabel);
      if (showSuccessToast) {
        window.SIBACA?.showSibacaToast('Draft Tersimpan', 'Catatan belajarmu berhasil disimpan ke server.', 'info');
      }
    } catch (err) {
      setSaveStatus('error', 'Gagal simpan draft');
      if (showSuccessToast) {
        window.SIBACA?.showSibacaToast('Gagal Simpan Draft', err?.message || 'Periksa koneksi lalu coba lagi.', 'warning');
      }
    } finally {
      isDraftSaving = false;
      if (pendingDraftAfterCurrent && !isSubmitting && !isLocked) {
        pendingDraftAfterCurrent = false;
        saveDraftToServer(false);
      }
    }
  }

  function scheduleDraftSave() {
    if (isLocked || isSubmitting) return;
    if (draftTimer) clearTimeout(draftTimer);
    draftTimer = setTimeout(() => {
      saveDraftToServer(false);
    }, 800);
  }

  // Next buttons inside panels
  document.querySelectorAll('[data-action="next-step"]').forEach(btn => {
    btn.addEventListener('click', (e) => {
      e.preventDefault();
      if (isLocked) {
        if (currentStep < totalSteps) showStep(currentStep + 1);
        return;
      }
      if (validateStep(currentStep, true)) {
        window.SIBACA?.playSuccessChime?.();
        if (currentStep < totalSteps) {
          showStep(currentStep + 1);
        }
        saveDraftToServer(false);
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
      if (!isLocked) {
        saveDraftToServer(false);
      }
    });
  });

  // Manual Save Draft buttons
  document.querySelectorAll('[data-action="save-draft"]').forEach(btn => {
    btn.addEventListener('click', (e) => {
      e.preventDefault();
      if (draftTimer) clearTimeout(draftTimer);
      saveDraftToServer(true);
    });
  });

  // Step bubbles jump navigation
  function handleStepJump(targetStep) {
    if (!Number.isInteger(targetStep) || targetStep < 1 || targetStep > totalSteps) return;
    if (targetStep === currentStep) return;

    if (isLocked || targetStep < currentStep) {
      showStep(targetStep);
      if (!isLocked) saveDraftToServer(false);
      return;
    }

    for (let s = currentStep; s < targetStep; s++) {
      if (!validateStep(s, false)) {
        showStep(s);
        validateStep(s, true);
        return;
      }
    }
    showStep(targetStep);
    saveDraftToServer(false);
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

  if (formSq3r) {
    if (!isLocked) {
      formSq3r.addEventListener('input', scheduleDraftSave);
      formSq3r.addEventListener('change', scheduleDraftSave);
    }

    formSq3r.addEventListener('submit', async (e) => {
      e.preventDefault();
      if (isLocked || isSubmitting) return;

      for (let s = 1; s <= totalSteps; s++) {
        if (!validateStep(s, false)) {
          showStep(s);
          validateStep(s, true);
          return;
        }
      }

      if (draftTimer) {
        clearTimeout(draftTimer);
        draftTimer = null;
      }

      isSubmitting = true;
      if (hiddenSq3rMode) hiddenSq3rMode.value = 'submit';

      const btnFinish = document.getElementById('btnFinalFinish');
      const originalBtnHtml = btnFinish ? btnFinish.innerHTML : '';
      if (btnFinish) {
        btnFinish.disabled = true;
        btnFinish.innerHTML = '<span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>Menyimpan ke Server...';
      }

      try {
        const formData = new FormData(formSq3r);
        formData.set('mode', 'submit');
        formData.set('tahap_sq3r', '5');

        const response = await fetch(saveUrl, {
          method: 'POST',
          headers: {
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-Token': window.SIBACA_CSRF_TOKEN || ''
          },
          body: formData,
          credentials: 'same-origin'
        });

        const payload = await response.json();

        if (!response.ok || !payload.ok) {
          if (payload.step) {
            showStep(parseInt(payload.step, 10) || 1);
          }
          throw new Error(payload.message || 'Gagal menyimpan aktivitas SQ3R.');
        }

        setSaveStatus('locked', 'Terkumpul');
        window.SIBACA?.playSuccessChime?.();
        window.SIBACA?.showSibacaToast('Hebat Sekali!', payload.message || 'Kamu telah menyelesaikan semua 5 tahapan SQ3R!', 'success');

        const redirectTarget = payload.redirect_url || formSq3r.getAttribute('data-redirect') || defaultRedirectUrl;
        setTimeout(() => {
          window.location.href = redirectTarget;
        }, 1100);
      } catch (err) {
        isSubmitting = false;
        if (btnFinish) {
          btnFinish.disabled = false;
          btnFinish.innerHTML = originalBtnHtml;
        }
        const errMsg = err && err.message ? err.message : 'Terjadi gangguan jaringan saat mengirim jawaban.';
        setSaveStatus('error', 'Gagal mengirim');
        window.SIBACA?.showSibacaToast('Gagal Mengirim', errMsg, 'warning');
      }
    });
  }

  // Initialize starting step without jarring initial scroll
  showStep(currentStep, false);
});
