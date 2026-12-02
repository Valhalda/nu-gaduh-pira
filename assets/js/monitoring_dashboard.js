/**
 * SIBACA Monitoring Dashboard Controller (Guru & Admin)
 * - Merender grafik data aktual dari payload server (window.SIBACA_MONITORING_DATA)
 * - Mengelola cetak laporan & spinner tombol penilaian guru
 * - Tidak menyimpan data monitoring ke localStorage
 */
(function () {
  'use strict';

  const data = window.SIBACA_MONITORING_DATA || {};
  const chartsApi = window.SIBACACharts;

  // 1. Tombol cetak laporan
  document.querySelectorAll('[data-action="print-report"]').forEach((btn) => {
    btn.addEventListener('click', () => window.print());
  });

  // 2. Anti double-submit pada form penilaian guru di detail siswa
  document.querySelectorAll('.js-teacher-grade-form').forEach((form) => {
    form.addEventListener('submit', (e) => {
      if (!form.checkValidity()) {
        e.preventDefault();
        form.reportValidity();
        return;
      }
      const btn = form.querySelector('button[type="submit"]');
      if (btn && !btn.disabled) {
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span> Menyimpan Nilai...';
      }
    });
  });

  if (!chartsApi) return;

  // Chart 1: Penyelesaian Modul (Materi, SQ3R, E-LKPD, Game)
  const modEl = document.getElementById('chartModuleCompletion');
  if (modEl && data.module_completion) {
    const colors = ['#0284c7', '#8b5cf6', '#10b981', '#f59e0b'];
    const items = (data.module_completion.labels || []).map((lbl, idx) => ({
      label: lbl,
      value: data.module_completion.values?.[idx] ?? 0,
      color: colors[idx % colors.length],
    }));
    chartsApi.renderHorizontalProgressBars(modEl, { items });
  }

  // Chart 2: Perbandingan Hasil Latihan vs Evaluasi (Guru)
  const compEl = document.getElementById('chartScoreComparison');
  if (compEl && data.score_comparison) {
    chartsApi.renderGroupedBarChart(compEl, {
      labels: data.score_comparison.labels || [],
      maxVal: 100,
      ariaLabel: 'Grafik Perbandingan Nilai Latihan dan Evaluasi Siswa',
      emptyText: 'Belum ada data nilai latihan atau evaluasi pada filter terpilih.',
      series: [
        { name: 'Rata-rata Latihan', values: data.score_comparison.practice || [], color: '#0284c7' },
        { name: 'Evaluasi Terbaru', values: data.score_comparison.eval || [], color: '#10b981' },
      ],
    });
  }

  // Chart 3: Perbandingan Antar Kelas (Admin)
  const classCompEl = document.getElementById('chartClassComparison');
  if (classCompEl && data.class_comparison) {
    chartsApi.renderGroupedBarChart(classCompEl, {
      labels: data.class_comparison.labels || [],
      maxVal: 100,
      ariaLabel: 'Grafik Perbandingan Capaian Antar Kelas',
      emptyText: 'Belum ada data kelas yang memiliki siswa aktif.',
      series: [
        { name: 'Rata-rata Evaluasi', values: data.class_comparison.eval || [], color: '#10b981' },
        { name: 'Rata-rata Latihan', values: data.class_comparison.practice || [], color: '#0284c7' },
        { name: 'Penyelesaian Materi (%)', values: data.class_comparison.materi || [], color: '#f59e0b' },
      ],
    });
  }

  // Chart 4: Tren Perkembangan Nilai (Guru, Admin, & Detail Siswa)
  const trendEl = document.getElementById('chartScoreTrend');
  if (trendEl && data.score_trend) {
    chartsApi.renderLineTrendChart(trendEl, {
      labels: data.score_trend.labels || [],
      maxVal: 100,
      ariaLabel: 'Grafik Perkembangan Nilai Siswa',
      emptyText: 'Belum ada riwayat pengerjaan latihan atau evaluasi pada rentang waktu ini.',
      series: [
        { name: 'Nilai Latihan', values: data.score_trend.practice || [], color: '#0284c7' },
        { name: 'Nilai Evaluasi', values: data.score_trend.eval || [], color: '#10b981' },
      ],
    });
  }

  // Chart 5: Aktivitas Game Petualangan Level 1-10
  const questEl = document.getElementById('chartQuestLevels');
  if (questEl && data.quest_levels) {
    const counts = data.quest_levels.counts || [];
    const maxCnt = Math.max(4, ...counts.map((c) => Number(c) || 0));
    chartsApi.renderGroupedBarChart(questEl, {
      labels: data.quest_levels.labels || [],
      maxVal: maxCnt,
      unit: ' siswa',
      ariaLabel: 'Grafik Penyelesaian Misi Game per Level',
      emptyText: 'Belum ada siswa yang menuntaskan misi Game.',
      series: [
        { name: 'Siswa Selesai', values: counts, color: '#8b5cf6' },
      ],
    });
  }

  // Chart 6: Distribusi Ketuntasan Evaluasi (Donut)
  const evalDistEl = document.getElementById('chartEvalDistribution');
  if (evalDistEl && data.eval_distribution) {
    const d = data.eval_distribution;
    chartsApi.renderDonutChart(evalDistEl, {
      centerLabel: 'Siswa',
      ariaLabel: 'Distribusi Ketuntasan Evaluasi Siswa',
      segments: [
        { label: 'Tuntas KKM', value: d.tuntas || 0, color: '#10b981' },
        { label: 'Perlu Penguatan', value: d.belum_tuntas || 0, color: '#f59e0b' },
        { label: 'Belum Ujian', value: d.belum_ujian || 0, color: '#94a3b8' },
      ],
    });
  }
})();
