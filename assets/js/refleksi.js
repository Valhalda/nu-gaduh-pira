/**
 * SIBACA Refleksi Pembelajaran Engine (Server-Synced via PHP Native & MySQL)
 * - Mengirimkan refleksi siswa ke actions/reflection_save.php (tanpa localStorage/sessionStorage)
 * - Menampilkan daftar refleksi milik siswa sendiri & mendukung mode edit refleksi sendiri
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

  const form = document.getElementById('formRefleksi');
  const btnSubmit = document.getElementById('btnSubmitRefleksi');
  const historyListEl = document.getElementById('reflectionHistoryList');
  const historyEmptyEl = document.getElementById('reflectionHistoryEmpty');
  const historyCountEl = document.getElementById('reflectionHistoryCount');
  const cfg = window.SIBACA_REFLECTION_CONFIG || {};

  let isSaving = false;

  function getCsrfToken() {
    const inp = form?.querySelector('input[name="csrf_token"]');
    return inp?.value || window.SIBACA_CSRF_TOKEN || '';
  }

  function syncCsrfToken(nextToken) {
    if (!nextToken) return;
    window.SIBACA_CSRF_TOKEN = nextToken;
    document.querySelectorAll('input[name="csrf_token"]').forEach((el) => {
      el.value = nextToken;
    });
  }

  function buildReflectionCardHtml(item) {
    const safeId = parseInt(item.id, 10) || 0;
    const badgeColor = item.tingkat_pemahaman === 'sangat_paham'
      ? 'bg-success-subtle text-success border-success-subtle'
      : (item.tingkat_pemahaman === 'cukup_paham'
        ? 'bg-primary-subtle text-primary border-primary-subtle'
        : 'bg-warning-subtle text-warning-emphasis border-warning-subtle');

    const editUrl = `${cfg.baseUrl || 'refleksi.php'}?edit_id=${safeId}`;

    return `
      <div class="p-3 p-md-4 bg-light rounded-4 border mb-3" data-reflection-id="${safeId}">
        <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-2">
          <div class="d-flex align-items-center gap-2">
            <span class="fs-3 lh-1">${esc(item.emotikon_perasaan || '🙂')}</span>
            <div>
              <h3 class="h6 fw-bold text-navy mb-0">${esc(item.topik_refleksi || 'Refleksi Pembelajaran')}</h3>
              <div class="small text-muted">
                <i class="bi bi-calendar3 me-1"></i>${esc(item.date_formatted || 'Baru saja')}
                ${item.nama_kelas ? ` &bull; ${esc(item.nama_kelas)}` : ''}
              </div>
            </div>
          </div>
          <div class="d-flex align-items-center gap-2">
            <span class="badge ${badgeColor} border rounded-pill px-3 py-1 fw-semibold">
              ${esc(item.tingkat_pemahaman_label || item.tingkat_pemahaman)}
            </span>
            <a href="${esc(editUrl)}" class="btn btn-sm btn-outline-primary rounded-pill px-3">
              <i class="bi bi-pencil-square me-1"></i> Edit
            </a>
          </div>
        </div>
        <div class="small text-secondary mb-1">
          <strong class="text-navy">Tantangan Belajar:</strong> ${esc(item.kendala_label || item.kendala_kategori)}${item.kendala_detail ? ` (${esc(item.kendala_detail)})` : ''}
        </div>
        <div class="small text-secondary mb-1">
          <strong class="text-navy">Pengalaman SQ3R / Pemahaman:</strong> ${esc(item.hal_dipahami)}
        </div>
        ${item.rencana_perbaikan ? `
          <div class="small text-secondary mb-0">
            <strong class="text-navy">Pesan &amp; Rencana Belajar:</strong> ${esc(item.rencana_perbaikan)}
          </div>
        ` : ''}
      </div>
    `;
  }

  function upsertHistoryCard(item) {
    if (!historyListEl || !item) return;
    if (historyEmptyEl) historyEmptyEl.classList.add('d-none');

    const existing = historyListEl.querySelector(`[data-reflection-id="${parseInt(item.id, 10)}"]`);
    const wrapper = document.createElement('div');
    wrapper.innerHTML = buildReflectionCardHtml(item).trim();
    const newEl = wrapper.firstElementChild;
    if (!newEl) return;

    if (existing) {
      existing.replaceWith(newEl);
    } else {
      historyListEl.prepend(newEl);
    }

    if (historyCountEl) {
      const total = historyListEl.querySelectorAll('[data-reflection-id]').length;
      historyCountEl.textContent = `${total} Catatan`;
    }
  }

  if (!form) return;

  form.addEventListener('submit', async (e) => {
    e.preventDefault();
    if (isSaving) return;

    if (!form.checkValidity()) {
      form.classList.add('was-validated');
      const firstInvalid = form.querySelector(':invalid');
      if (firstInvalid) {
        firstInvalid.scrollIntoView({ behavior: 'smooth', block: 'center' });
        firstInvalid.focus({ preventScroll: true });
      }
      window.SIBACA?.showSibacaToast?.(
        'Lengkapi Refleksi',
        'Harap pilih kendala belajar dan tuliskan pengalaman belajarmu terlebih dahulu.',
        'warning'
      );
      return;
    }

    isSaving = true;
    const origHtml = btnSubmit ? btnSubmit.innerHTML : '';
    if (btnSubmit) {
      btnSubmit.disabled = true;
      btnSubmit.innerHTML = '<span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span> Menyimpan ke Basis Data...';
    }

    try {
      const formData = new FormData(form);
      const res = await fetch(form.getAttribute('action') || 'actions/reflection_save.php', {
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

      if (!res.ok || !data || !data.ok) {
        throw new Error((data && data.message) ? data.message : 'Gagal menyimpan catatan refleksi.');
      }

      window.SIBACA?.playSuccessChime?.();
      window.SIBACA?.showSibacaToast?.(
        data.updated ? 'Refleksi Diperbarui!' : 'Refleksi Tersimpan!',
        data.message || 'Catatan refleksimu tersimpan di MySQL.',
        'success'
      );

      if (data.item) {
        upsertHistoryCard(data.item);
      }

      if (data.updated) {
        // Jika sedang dalam mode edit, segarkan ke mode daftar bersih setelah jeda singkat
        setTimeout(() => {
          window.location.href = cfg.baseUrl || 'refleksi.php';
        }, 900);
      } else {
        // Bersihkan form isian teks agar siap jika ingin menulis refleksi baru lagi
        const expEl = document.getElementById('pengalaman_belajar');
        const msgEl = document.getElementById('pesan_siswa');
        const detEl = document.getElementById('kendala_detail');
        if (expEl) expEl.value = '';
        if (msgEl) msgEl.value = '';
        if (detEl) detEl.value = '';
        form.classList.remove('was-validated');
        historyListEl?.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
      }
    } catch (err) {
      window.SIBACA?.showSibacaToast?.('Belum Tersimpan', err.message || 'Terjadi gangguan koneksi.', 'warning');
    } finally {
      isSaving = false;
      if (btnSubmit) {
        btnSubmit.disabled = false;
        btnSubmit.innerHTML = origHtml;
      }
    }
  });
})();
