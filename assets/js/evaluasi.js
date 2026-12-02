/**
 * SIBACA Evaluasi Sumatif Engine (Server-Synced via PHP Native & MySQL)
 * - Timer di browser hanya tampilan visual dari remaining_seconds yang dihitung server MySQL
 * - Autosave jawaban ke server secara periodik/saat berubah selama sesi masih berlangsung
 * - Konfirmasi modal sebelum pengumpulan (tanpa window.confirm)
 * - Otomatis mengumpulkan ke server bila hitungan mundur mencapai 00:00
 */
(function () {
  'use strict';

  const cfg = window.SIBACA_EVAL_CONFIG || {};
  const startForm = document.getElementById('formStartEvaluasi');
  const startBtn = document.getElementById('btnStartEvaluasi');
  const examForm = document.getElementById('formEvaluasi');
  const timerEl = document.getElementById('examTimer');
  const btnSubmitTrigger = document.getElementById('btnSubmitEvaluasi');
  const btnConfirmSubmit = document.getElementById('btnConfirmEvalSubmit');
  const confirmModalEl = document.getElementById('evalConfirmModal');
  const confirmSummaryEl = document.getElementById('evalConfirmSummary');
  const answeredProgressEl = document.getElementById('evalAnsweredProgress');
  const autosaveStatusEl = document.getElementById('evalAutosaveStatus');

  let isSubmitting = false;
  let isStarting = false;
  let autosaveTimer = null;
  let timerInterval = null;

  function getCsrfToken() {
    const inp = examForm?.querySelector('input[name="csrf_token"]')
      || startForm?.querySelector('input[name="csrf_token"]');
    return inp?.value || window.SIBACA_CSRF_TOKEN || '';
  }

  function syncCsrfToken(nextToken) {
    if (!nextToken) return;
    window.SIBACA_CSRF_TOKEN = nextToken;
    document.querySelectorAll('input[name="csrf_token"]').forEach((el) => {
      el.value = nextToken;
    });
  }

  // Handle start/resume form button anti double-click
  if (startForm && startBtn) {
    startForm.addEventListener('submit', () => {
      if (isStarting) return;
      isStarting = true;
      startBtn.disabled = true;
      startBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span> Menyiapkan Sesi Evaluasi...';
    });
  }

  if (!examForm || !cfg.sessionId) {
    return;
  }

  function countAnswered() {
    const questionCards = examForm.querySelectorAll('.eval-question-card');
    let answered = 0;
    const total = questionCards.length;

    questionCards.forEach((card) => {
      const tipe = card.getAttribute('data-question-type');
      const qid = card.getAttribute('data-question-id');
      if (tipe === 'pilihan_ganda') {
        const checked = card.querySelector(`input[name="answers[${qid}]"]:checked`);
        if (checked) answered++;
      } else {
        const textarea = card.querySelector(`textarea[name="essays[${qid}]"]`);
        if (textarea && textarea.value.trim().length > 0) answered++;
      }
    });

    if (answeredProgressEl) {
      answeredProgressEl.textContent = `${answered} / ${total} Soal Terisi`;
    }
    return { answered, total };
  }

  function setAutosaveLabel(text, isWarning = false) {
    if (!autosaveStatusEl) return;
    autosaveStatusEl.textContent = text;
    autosaveStatusEl.className = isWarning
      ? 'small text-warning-emphasis fw-semibold'
      : 'small text-muted';
  }

  async function runAutosave() {
    if (isSubmitting || !cfg.submitUrl) return;
    try {
      const formData = new FormData(examForm);
      formData.set('mode', 'autosave');
      formData.set('csrf_token', getCsrfToken());

      const res = await fetch(cfg.submitUrl, {
        method: 'POST',
        headers: {
          'Accept': 'application/json',
          'X-CSRF-Token': getCsrfToken(),
          'X-Requested-With': 'XMLHttpRequest'
        },
        body: formData
      });
      const data = await res.json().catch(() => null);
      if (data && data.csrf_token) syncCsrfToken(data.csrf_token);

      if (data && (data.expired || data.alreadyDone) && data.redirect_url) {
        isSubmitting = true;
        clearInterval(timerInterval);
        window.location.href = data.redirect_url;
        return;
      }

      if (res.ok && data && data.ok) {
        setAutosaveLabel(`Jawaban tersimpan otomatis (${data.saved_at_label || 'baru saja'})`);
      } else {
        setAutosaveLabel((data && data.message) ? data.message : 'Gagal menyimpan sementara — cek koneksi', true);
      }
    } catch (err) {
      setAutosaveLabel('Menunggu koneksi untuk menyimpan jawaban...', true);
    }
  }

  function scheduleAutosave() {
    countAnswered();
    if (autosaveTimer) clearTimeout(autosaveTimer);
    setAutosaveLabel('Menyimpan perubahan...');
    autosaveTimer = setTimeout(runAutosave, 1100);
  }

  examForm.querySelectorAll('input[type="radio"]').forEach((radio) => {
    radio.addEventListener('change', scheduleAutosave);
  });
  examForm.querySelectorAll('textarea').forEach((ta) => {
    ta.addEventListener('input', scheduleAutosave);
  });

  async function submitEvaluationToServer(isTimeout) {
    if (isSubmitting) return;
    isSubmitting = true;
    if (autosaveTimer) clearTimeout(autosaveTimer);
    if (timerInterval) clearInterval(timerInterval);
    window.SIBACA?.stopSpeech?.();

    if (confirmModalEl && window.bootstrap?.Modal) {
      window.bootstrap.Modal.getInstance(confirmModalEl)?.hide();
    }

    if (btnSubmitTrigger) {
      btnSubmitTrigger.disabled = true;
      btnSubmitTrigger.innerHTML = '<span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span> Menilai &amp; Menyimpan Hasil...';
    }
    if (btnConfirmSubmit) {
      btnConfirmSubmit.disabled = true;
    }

    try {
      const formData = new FormData(examForm);
      formData.set('mode', 'submit');
      formData.set('timed_out', isTimeout ? '1' : '0');
      formData.set('csrf_token', getCsrfToken());

      const res = await fetch(cfg.submitUrl, {
        method: 'POST',
        headers: {
          'Accept': 'application/json',
          'X-CSRF-Token': getCsrfToken(),
          'X-Requested-With': 'XMLHttpRequest'
        },
        body: formData
      });

      const data = await res.json().catch(() => null);
      if (data && data.csrf_token) syncCsrfToken(data.csrf_token);

      if (data && data.alreadyDone && data.redirect_url) {
        window.location.href = data.redirect_url;
        return;
      }

      if (!res.ok || !data || !data.ok) {
        throw new Error((data && data.message) ? data.message : 'Gagal mengirim jawaban evaluasi.');
      }

      if (isTimeout) {
        window.SIBACA?.showSibacaToast?.('Waktu Habis!', data.message || 'Waktu ujian berakhir, jawaban tersimpan otomatis.', 'warning');
      } else {
        window.SIBACA?.playSuccessChime?.();
        window.SIBACA?.showSibacaToast?.('Evaluasi Selesai!', data.message || 'Mengalihkan ke laporan hasil...', 'success');
      }

      const targetUrl = data.redirect_url || cfg.resultUrl || 'hasil-evaluasi.php';
      setTimeout(() => {
        window.location.href = targetUrl;
      }, 850);
    } catch (err) {
      isSubmitting = false;
      if (btnSubmitTrigger) {
        btnSubmitTrigger.disabled = false;
        btnSubmitTrigger.innerHTML = '<i class="bi bi-send-check-fill me-2"></i> Kumpulkan &amp; Selesaikan Evaluasi';
      }
      if (btnConfirmSubmit) {
        btnConfirmSubmit.disabled = false;
      }
      window.SIBACA?.showSibacaToast?.('Gagal Mengumpulkan', err.message || 'Periksa koneksi lalu coba kirim ulang.', 'warning');
    }
  }

  // Server-synced countdown timer (display only; deadline always verified in MySQL)
  const initialRemaining = Math.max(0, parseInt(cfg.remainingSeconds, 10) || 0);
  const displayDeadlineMs = Date.now() + initialRemaining * 1000;

  function renderTimer() {
    const remainingMs = Math.max(0, displayDeadlineMs - Date.now());
    const totalSecs = Math.ceil(remainingMs / 1000);
    const mins = Math.floor(totalSecs / 60);
    const secs = totalSecs % 60;
    if (timerEl) {
      timerEl.textContent = `${String(mins).padStart(2, '0')}:${String(secs).padStart(2, '0')}`;
      if (totalSecs < 180) {
        timerEl.classList.add('text-danger');
      }
    }
    return remainingMs;
  }

  countAnswered();
  if (renderTimer() <= 0) {
    submitEvaluationToServer(true);
  } else {
    timerInterval = setInterval(() => {
      if (renderTimer() <= 0) {
        submitEvaluationToServer(true);
      }
    }, 1000);
  }

  // Form submit -> highlight missing answers or open confirmation modal
  examForm.addEventListener('submit', (e) => {
    e.preventDefault();
    if (isSubmitting) return;

    const { answered, total } = countAnswered();
    if (!examForm.checkValidity()) {
      examForm.classList.add('was-validated');
      examForm.querySelectorAll('.eval-question-card').forEach((card) => {
        const tipe = card.getAttribute('data-question-type');
        const qid = card.getAttribute('data-question-id');
        const filled = tipe === 'pilihan_ganda'
          ? Boolean(card.querySelector(`input[name="answers[${qid}]"]:checked`))
          : Boolean(card.querySelector(`textarea[name="essays[${qid}]"]`)?.value.trim());
        card.style.borderColor = filled ? '' : '#f59e0b';
      });
      const firstInvalid = examForm.querySelector(':invalid');
      if (firstInvalid) {
        firstInvalid.scrollIntoView({ behavior: 'smooth', block: 'center' });
        firstInvalid.focus({ preventScroll: true });
      }
      window.SIBACA?.showSibacaToast?.(
        'Lengkapi Jawaban Evaluasi',
        `Baru ${answered} dari ${total} soal yang terisi. Lengkapi semua soal sebelum mengumpulkan.`,
        'warning'
      );
      return;
    }
    examForm.querySelectorAll('.eval-question-card').forEach((card) => {
      card.style.borderColor = '';
    });

    if (confirmSummaryEl) {
      confirmSummaryEl.textContent = `Kamu telah menjawab ${answered} dari ${total} soal. Setelah dikumpulkan, jawaban tidak dapat diubah lagi.`;
    }

    if (confirmModalEl && window.bootstrap?.Modal) {
      window.bootstrap.Modal.getOrCreateInstance(confirmModalEl).show();
    } else {
      submitEvaluationToServer(false);
    }
  });

  if (btnConfirmSubmit) {
    btnConfirmSubmit.addEventListener('click', () => {
      submitEvaluationToServer(false);
    });
  }
})();
