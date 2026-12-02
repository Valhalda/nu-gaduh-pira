/**
 * SIBACA - SQ3R Step Wizard Script (Terintegrasi Backend PHP + MySQL)
 * Handles 5-step navigation (Survey, Question, Read, Recite, Review),
 * field validation, progress indicators, MySQL draft auto-save, and final submission.
 */

document.addEventListener('DOMContentLoaded', () => {
  const sq3rState = window.SIBACA_SQ3R_STATE || {};
  const isServerMode = Boolean(window.SIBACA_SQ3R_STATE && window.SIBACA_SQ3R_STATE.saveUrl);
  const isLocked = Boolean(sq3rState.isSubmitted);
  const saveUrl = sq3rState.saveUrl || 'actions/sq3r_save.php';
  const defaultRedirectUrl = sq3rState.redirectUrl || (isServerMode ? 'e-lkpd.php' : 'e-lkpd.html');
  const DRAFT_STORAGE_KEY = 'sibaca_sq3r_draft';
  const CRUD_STORAGE_KEY = 'sibaca_crud_sq3r';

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

  function collectLocalFormValues() {
    if (!formSq3r) return {};
    const fd = new FormData(formSq3r);
    return {
      tahap_sq3r: String(currentStep),
      jawaban_survey: String(fd.get('jawaban_survey') || ''),
      catatan_survey: String(fd.get('catatan_survey') || ''),
      pertanyaan_1: String(fd.get('pertanyaan_1') || ''),
      pertanyaan_2: String(fd.get('pertanyaan_2') || ''),
      kata_kunci: String(fd.get('kata_kunci') || ''),
      gagasan_utama: String(fd.get('gagasan_utama') || ''),
      informasi_penting: String(fd.get('informasi_penting') || ''),
      penjelasan_siswa: String(fd.get('penjelasan_siswa') || ''),
      jawaban_review_1: String(fd.get('jawaban_review_1') || ''),
      kesimpulan: String(fd.get('kesimpulan') || ''),
      updatedAt: new Date().toISOString()
    };
  }

  function restoreLocalDraft() {
    if (isServerMode || !formSq3r) return;
    try {
      const raw = localStorage.getItem(DRAFT_STORAGE_KEY);
      if (!raw) return;
      const draft = JSON.parse(raw);
      if (!draft || typeof draft !== 'object') return;

      ['catatan_survey', 'pertanyaan_1', 'pertanyaan_2', 'kata_kunci', 'gagasan_utama', 'informasi_penting', 'penjelasan_siswa', 'kesimpulan'].forEach((field) => {
        const el = formSq3r.querySelector(`[name="${field}"]`);
        if (el && typeof draft[field] === 'string' && !el.value) {
          el.value = draft[field];
        }
      });

      ['jawaban_survey', 'jawaban_review_1'].forEach((radioName) => {
        if (draft[radioName]) {
          const radio = formSq3r.querySelector(`input[name="${radioName}"][value="${CSS.escape(String(draft[radioName]))}"]`);
          if (radio) radio.checked = true;
        }
      });

      const savedStep = parseInt(draft.tahap_sq3r, 10);
      if (savedStep >= 1 && savedStep <= totalSteps) {
        currentStep = savedStep;
      }
      setSaveStatus('saved', 'Draft dimuat dari perangkat');
    } catch (e) {
      // Ignore storage parse error
    }
  }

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
          const firstSurvey = panel.querySelector('input[name="jawaban_survey"]');
          firstSurvey?.scrollIntoView({ behavior: 'smooth', block: 'center' });
          firstSurvey?.focus({ preventScroll: true });
          window.SIBACA?.showSibacaToast('Pilih Jawaban Survey', 'Silakan pilih perkiraan topik bacaan terlebih dahulu.', 'warning');
        }
        return false;
      }
    }

    if (stepNum === 2) {
      const q1 = document.getElementById('pertanyaan_1');
      if (q1 && !q1.value.trim()) {
        if (showFeedback) {
          q1.classList.add('is-invalid');
          q1.scrollIntoView({ behavior: 'smooth', block: 'center' });
          q1.focus({ preventScroll: true });
          q1.addEventListener('input', () => q1.classList.remove('is-invalid'), { once: true });
          window.SIBACA?.showSibacaToast('Tuliskan Pertanyaan', 'Silakan tuliskan setidaknya satu pertanyaan yang ingin kamu ketahui.', 'warning');
        }
        return false;
      }
      q1?.classList.remove('is-invalid');
    }

    if (stepNum === 4) {
      const gagasan = document.getElementById('gagasan_utama');
      if (gagasan && !gagasan.value.trim()) {
        if (showFeedback) {
          gagasan.classList.add('is-invalid');
          gagasan.scrollIntoView({ behavior: 'smooth', block: 'center' });
          gagasan.focus({ preventScroll: true });
          gagasan.addEventListener('input', () => gagasan.classList.remove('is-invalid'), { once: true });
          window.SIBACA?.showSibacaToast('Tuliskan Gagasan Utama', 'Ayo ceritakan kembali apa gagasan utama dari bacaan!', 'warning');
        }
        return false;
      }
      gagasan?.classList.remove('is-invalid');
    }

    if (stepNum === 5) {
      const rev1 = panel.querySelector('input[name="jawaban_review_1"]:checked');
      const kesimpulan = document.getElementById('kesimpulan');
      if (!rev1) {
        if (showFeedback) {
          const firstRev = panel.querySelector('input[name="jawaban_review_1"]');
          firstRev?.scrollIntoView({ behavior: 'smooth', block: 'center' });
          firstRev?.focus({ preventScroll: true });
          window.SIBACA?.showSibacaToast('Lengkapi Review', 'Silakan jawab pertanyaan gagasan utama pada tahap Review.', 'warning');
        }
        return false;
      }
      if (kesimpulan && !kesimpulan.value.trim()) {
        if (showFeedback) {
          kesimpulan.classList.add('is-invalid');
          kesimpulan.scrollIntoView({ behavior: 'smooth', block: 'center' });
          kesimpulan.focus({ preventScroll: true });
          kesimpulan.addEventListener('input', () => kesimpulan.classList.remove('is-invalid'), { once: true });
          window.SIBACA?.showSibacaToast('Lengkapi Kesimpulan', 'Silakan tuliskan kesimpulan dari bacaan.', 'warning');
        }
        return false;
      }
      kesimpulan?.classList.remove('is-invalid');
    }

    return true;
  }

  async function saveDraftToServer(showSuccessToast = false) {
    if (!formSq3r || isLocked || isSubmitting) return;

    if (!isServerMode) {
      try {
        const draft = collectLocalFormValues();
        localStorage.setItem(DRAFT_STORAGE_KEY, JSON.stringify(draft));
        const timeLabel = new Date().toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' });
        setSaveStatus('saved', `Draft tersimpan (${timeLabel})`);
        if (showSuccessToast) {
          window.SIBACA?.showSibacaToast('Draft Tersimpan', 'Catatan belajarmu tersimpan otomatis di perangkat ini.', 'info');
        }
      } catch (e) {
        setSaveStatus('error', 'Gagal simpan draft');
      }
      return;
    }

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
      if (!isServerMode) {
        if (btnFinish) {
          btnFinish.disabled = true;
          btnFinish.innerHTML = '<span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>Menyimpan...';
        }
        try {
          const vals = collectLocalFormValues();
          localStorage.setItem(DRAFT_STORAGE_KEY, JSON.stringify({ ...vals, tahap_sq3r: '5' }));
          const rawCrud = localStorage.getItem(CRUD_STORAGE_KEY);
          const list = rawCrud ? JSON.parse(rawCrud) : [];
          const arr = Array.isArray(list) ? list : [];
          const entry = {
            id: 'sq3r-aktivitas-1',
            judul_teks: 'Mengapa Kita Harus Menghemat Air?',
            survey_note: vals.catatan_survey || vals.jawaban_survey || '-',
            question_note: [vals.pertanyaan_1, vals.pertanyaan_2].filter(Boolean).join(' | '),
            read_note: vals.kata_kunci || '-',
            recite_note: vals.gagasan_utama || vals.penjelasan_siswa || '-',
            review_note: vals.kesimpulan || '-',
            status: 'Selesai',
            tanggal: new Date().toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' })
          };
          const idx = arr.findIndex(item => String(item.id) === 'sq3r-aktivitas-1');
          if (idx >= 0) {
            arr[idx] = entry;
          } else {
            arr.unshift(entry);
          }
          localStorage.setItem(CRUD_STORAGE_KEY, JSON.stringify(arr));
        } catch (err) { /* ignore storage errors */ }

        setSaveStatus('locked', 'Terkumpul');
        window.SIBACA?.playSuccessChime?.();
        window.SIBACA?.showSibacaToast('Hebat Sekali!', 'Kamu telah menyelesaikan semua 5 tahapan SQ3R!', 'success');

        const redirectTarget = formSq3r.getAttribute('data-redirect') || defaultRedirectUrl;
        setTimeout(() => {
          window.location.href = redirectTarget;
        }, 1100);
        return;
      }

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

  restoreLocalDraft();
  // Initialize starting step without jarring initial scroll
  showStep(currentStep, false);
});
