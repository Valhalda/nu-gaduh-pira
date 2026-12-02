/**
 * SIBACA Monitoring Charts (Zero-Dependency Responsive SVG Charts)
 * - Menggunakan DOM API & SVG murni (tanpa dependency eksternal & aman dari XSS)
 * - Berfungsi 100% secara offline di Apache XAMPP maupun online
 * - Mendukung grafik garis perkembangan nilai, grafik batang perbandingan, batang progres modul, & donut ring
 */
(function () {
  'use strict';

  const SVG_NS = 'http://www.w3.org/2000/svg';

  function createSvgEl(tag, attrs = {}, textContent = null) {
    const el = document.createElementNS(SVG_NS, tag);
    Object.keys(attrs).forEach((k) => {
      if (attrs[k] !== null && attrs[k] !== undefined) {
        el.setAttribute(k, String(attrs[k]));
      }
    });
    if (textContent !== null) {
      el.textContent = String(textContent);
    }
    return el;
  }

  function renderEmptyState(container, msg) {
    container.textContent = '';
    const box = document.createElement('div');
    box.className = 'text-center text-muted small py-4 px-3 bg-light rounded-4 border';
    const icon = document.createElement('i');
    icon.className = 'bi bi-bar-chart-line fs-3 d-block mb-1 text-secondary opacity-50';
    box.appendChild(icon);
    box.appendChild(document.createTextNode(msg || 'Belum ada data grafik pada filter ini.'));
    container.appendChild(box);
  }

  function buildLegend(series) {
    const legend = document.createElement('div');
    legend.className = 'd-flex flex-wrap gap-3 justify-content-end mb-2 small';
    series.forEach((s) => {
      const item = document.createElement('div');
      item.className = 'd-inline-flex align-items-center gap-1 fw-semibold text-secondary';
      const dot = document.createElement('span');
      dot.style.width = '10px';
      dot.style.height = '10px';
      dot.style.borderRadius = '3px';
      dot.style.display = 'inline-block';
      dot.style.backgroundColor = s.color;
      item.appendChild(dot);
      item.appendChild(document.createTextNode(s.name));
      legend.appendChild(item);
    });
    return legend;
  }

  function renderGroupedBarChart(container, config) {
    if (!container) return;
    const labels = Array.isArray(config?.labels) ? config.labels : [];
    const series = Array.isArray(config?.series) ? config.series : [];
    const maxVal = Number(config?.maxVal) > 0 ? Number(config.maxVal) : 100;
    const unit = config?.unit || '';

    if (!labels.length || !series.length) {
      renderEmptyState(container, config?.emptyText);
      return;
    }

    container.textContent = '';
    if (series.length > 1) {
      container.appendChild(buildLegend(series));
    }

    const wrap = document.createElement('div');
    wrap.className = 'position-relative w-100 overflow-x-auto';

    const width = Math.max(460, labels.length * (series.length > 1 ? 64 : 48));
    const height = 230;
    const padLeft = 38;
    const padRight = 14;
    const padTop = 18;
    const padBottom = 38;
    const plotW = width - padLeft - padRight;
    const plotH = height - padTop - padBottom;

    const svg = createSvgEl('svg', {
      viewBox: `0 0 ${width} ${height}`,
      width: '100%',
      height: height,
      role: 'img',
      'aria-label': config?.ariaLabel || 'Grafik Batang Data SIBACA',
      style: 'min-width: 320px; max-height: 240px;',
    });

    // Horizontal grid lines (0, 25%, 50%, 75%, 100%)
    for (let step = 0; step <= 4; step++) {
      const ratio = step / 4;
      const y = padTop + plotH - ratio * plotH;
      const tickVal = Math.round(ratio * maxVal);
      svg.appendChild(createSvgEl('line', {
        x1: padLeft,
        y1: y,
        x2: width - padRight,
        y2: y,
        stroke: '#e2e8f0',
        'stroke-width': 1,
        'stroke-dasharray': step === 0 ? 'none' : '3,3',
      }));
      svg.appendChild(createSvgEl('text', {
        x: padLeft - 6,
        y: y + 4,
        'text-anchor': 'end',
        fill: '#64748b',
        'font-size': 10,
      }, String(tickVal)));
    }

    const groupW = plotW / labels.length;
    const barGap = 4;
    const maxBarW = series.length === 1 ? 28 : 18;
    const barW = Math.min(maxBarW, Math.max(8, (groupW - 14 - (series.length - 1) * barGap) / series.length));

    labels.forEach((lbl, idx) => {
      const groupCenterX = padLeft + idx * groupW + groupW / 2;
      const totalGroupBarsW = series.length * barW + (series.length - 1) * barGap;
      const startX = groupCenterX - totalGroupBarsW / 2;

      series.forEach((s, sIdx) => {
        const rawVal = Number(s.values?.[idx] ?? 0);
        const val = Number.isFinite(rawVal) ? Math.max(0, Math.min(maxVal, rawVal)) : 0;
        const barH = (val / maxVal) * plotH;
        const x = startX + sIdx * (barW + barGap);
        const y = padTop + plotH - barH;

        const rect = createSvgEl('rect', {
          x: x.toFixed(1),
          y: y.toFixed(1),
          width: barW.toFixed(1),
          height: Math.max(2, barH).toFixed(1),
          rx: 4,
          fill: s.color || '#0284c7',
          opacity: '0.92',
        });
        const titleEl = createSvgEl('title', {}, `${lbl} - ${s.name}: ${rawVal}${unit}`);
        rect.appendChild(titleEl);
        svg.appendChild(rect);

        if (val > 0 && labels.length <= 12) {
          svg.appendChild(createSvgEl('text', {
            x: (x + barW / 2).toFixed(1),
            y: Math.max(11, y - 4).toFixed(1),
            'text-anchor': 'middle',
            fill: '#334155',
            'font-size': 9.5,
            'font-weight': '600',
          }, `${Math.round(rawVal)}`));
        }
      });

      const shortLbl = String(lbl).length > 11 ? String(lbl).slice(0, 10) + '…' : String(lbl);
      svg.appendChild(createSvgEl('text', {
        x: groupCenterX.toFixed(1),
        y: height - 14,
        'text-anchor': 'middle',
        fill: '#475569',
        'font-size': 10.5,
        'font-weight': '600',
      }, shortLbl));
    });

    wrap.appendChild(svg);
    container.appendChild(wrap);
  }

  function renderLineTrendChart(container, config) {
    if (!container) return;
    const labels = Array.isArray(config?.labels) ? config.labels : [];
    const series = Array.isArray(config?.series) ? config.series : [];
    const maxVal = Number(config?.maxVal) > 0 ? Number(config.maxVal) : 100;
    const unit = config?.unit || '';

    const hasAnyPoint = series.some((s) => Array.isArray(s.values) && s.values.some((v) => v !== null && v !== undefined));
    if (!labels.length || !hasAnyPoint) {
      renderEmptyState(container, config?.emptyText || 'Belum ada riwayat nilai pada rentang waktu ini.');
      return;
    }

    container.textContent = '';
    container.appendChild(buildLegend(series));

    const wrap = document.createElement('div');
    wrap.className = 'position-relative w-100 overflow-x-auto';

    const width = Math.max(460, labels.length * 56);
    const height = 225;
    const padLeft = 38;
    const padRight = 22;
    const padTop = 18;
    const padBottom = 38;
    const plotW = width - padLeft - padRight;
    const plotH = height - padTop - padBottom;

    const svg = createSvgEl('svg', {
      viewBox: `0 0 ${width} ${height}`,
      width: '100%',
      height: height,
      role: 'img',
      'aria-label': config?.ariaLabel || 'Grafik Tren Nilai SIBACA',
      style: 'min-width: 320px; max-height: 235px;',
    });

    for (let step = 0; step <= 4; step++) {
      const ratio = step / 4;
      const y = padTop + plotH - ratio * plotH;
      const tickVal = Math.round(ratio * maxVal);
      svg.appendChild(createSvgEl('line', {
        x1: padLeft,
        y1: y,
        x2: width - padRight,
        y2: y,
        stroke: '#e2e8f0',
        'stroke-width': 1,
        'stroke-dasharray': step === 0 ? 'none' : '3,3',
      }));
      svg.appendChild(createSvgEl('text', {
        x: padLeft - 6,
        y: y + 4,
        'text-anchor': 'end',
        fill: '#64748b',
        'font-size': 10,
      }, String(tickVal)));
    }

    const xForIndex = (idx) => {
      if (labels.length === 1) return padLeft + plotW / 2;
      return padLeft + (idx / (labels.length - 1)) * plotW;
    };
    const yForVal = (val) => {
      const bounded = Math.max(0, Math.min(maxVal, Number(val)));
      return padTop + plotH - (bounded / maxVal) * plotH;
    };

    labels.forEach((lbl, idx) => {
      const x = xForIndex(idx);
      const shortLbl = String(lbl).length > 10 ? String(lbl).slice(0, 9) + '…' : String(lbl);
      svg.appendChild(createSvgEl('text', {
        x: x.toFixed(1),
        y: height - 14,
        'text-anchor': 'middle',
        fill: '#475569',
        'font-size': 10,
        'font-weight': '600',
      }, shortLbl));
    });

    series.forEach((s) => {
      const pts = [];
      labels.forEach((lbl, idx) => {
        const val = s.values?.[idx];
        if (val !== null && val !== undefined && !Number.isNaN(Number(val))) {
          pts.push({ x: xForIndex(idx), y: yForVal(val), val: Number(val), lbl });
        }
      });

      if (pts.length >= 2) {
        const dPath = pts.map((p, i) => `${i === 0 ? 'M' : 'L'}${p.x.toFixed(1)},${p.y.toFixed(1)}`).join(' ');
        svg.appendChild(createSvgEl('path', {
          d: dPath,
          fill: 'none',
          stroke: s.color || '#0284c7',
          'stroke-width': 2.75,
          'stroke-linecap': 'round',
          'stroke-linejoin': 'round',
        }));
      }

      pts.forEach((p) => {
        const circle = createSvgEl('circle', {
          cx: p.x.toFixed(1),
          cy: p.y.toFixed(1),
          r: 4.5,
          fill: '#ffffff',
          stroke: s.color || '#0284c7',
          'stroke-width': 2.5,
        });
        circle.appendChild(createSvgEl('title', {}, `${p.lbl} - ${s.name}: ${p.val}${unit}`));
        svg.appendChild(circle);

        svg.appendChild(createSvgEl('text', {
          x: p.x.toFixed(1),
          y: Math.max(11, p.y - 8).toFixed(1),
          'text-anchor': 'middle',
          fill: s.color || '#0f172a',
          'font-size': 9.5,
          'font-weight': '700',
        }, String(Math.round(p.val))));
      });
    });

    wrap.appendChild(svg);
    container.appendChild(wrap);
  }

  function renderHorizontalProgressBars(container, config) {
    if (!container) return;
    const items = Array.isArray(config?.items) ? config.items : [];
    if (!items.length) {
      renderEmptyState(container, config?.emptyText);
      return;
    }

    container.textContent = '';
    const stack = document.createElement('div');
    stack.className = 'd-flex flex-column gap-3';

    items.forEach((it) => {
      const pct = Math.max(0, Math.min(100, Math.round(Number(it.value) || 0)));
      const row = document.createElement('div');

      const header = document.createElement('div');
      header.className = 'd-flex justify-content-between align-items-center small fw-semibold mb-1';
      const labelSpan = document.createElement('span');
      labelSpan.className = 'text-navy';
      labelSpan.textContent = it.label || '-';
      const valSpan = document.createElement('span');
      valSpan.style.color = it.color || '#0284c7';
      valSpan.textContent = `${pct}%`;
      header.appendChild(labelSpan);
      header.appendChild(valSpan);

      const track = document.createElement('div');
      track.className = 'progress rounded-pill bg-light border';
      track.style.height = '12px';

      const fill = document.createElement('div');
      fill.className = 'progress-bar rounded-pill';
      fill.setAttribute('role', 'progressbar');
      fill.setAttribute('aria-valuenow', String(pct));
      fill.setAttribute('aria-valuemin', '0');
      fill.setAttribute('aria-valuemax', '100');
      fill.style.width = `${pct}%`;
      fill.style.backgroundColor = it.color || '#0284c7';

      track.appendChild(fill);
      row.appendChild(header);
      row.appendChild(track);
      stack.appendChild(row);
    });

    container.appendChild(stack);
  }

  function renderDonutChart(container, config) {
    if (!container) return;
    const segments = Array.isArray(config?.segments) ? config.segments : [];
    const total = segments.reduce((acc, seg) => acc + Math.max(0, Number(seg.value) || 0), 0);

    if (total <= 0) {
      renderEmptyState(container, config?.emptyText || 'Belum ada data ketuntasan evaluasi.');
      return;
    }

    container.textContent = '';
    const layout = document.createElement('div');
    layout.className = 'd-flex align-items-center justify-content-center flex-wrap gap-4';

    const size = 160;
    const cx = size / 2;
    const cy = size / 2;
    const r = 56;
    const circumference = 2 * Math.PI * r;

    const svg = createSvgEl('svg', {
      viewBox: `0 0 ${size} ${size}`,
      width: size,
      height: size,
      role: 'img',
      'aria-label': config?.ariaLabel || 'Grafik Distribusi Evaluasi',
    });

    svg.appendChild(createSvgEl('circle', {
      cx, cy, r,
      fill: 'none',
      stroke: '#f1f5f9',
      'stroke-width': 20,
    }));

    let offset = 0;
    segments.forEach((seg) => {
      const val = Math.max(0, Number(seg.value) || 0);
      if (val <= 0) return;
      const frac = val / total;
      const dashLen = frac * circumference;
      const arc = createSvgEl('circle', {
        cx, cy, r,
        fill: 'none',
        stroke: seg.color || '#0284c7',
        'stroke-width': 20,
        'stroke-dasharray': `${dashLen.toFixed(2)} ${circumference.toFixed(2)}`,
        'stroke-dashoffset': (-offset).toFixed(2),
        transform: `rotate(-90 ${cx} ${cy})`,
      });
      arc.appendChild(createSvgEl('title', {}, `${seg.label}: ${val} siswa (${Math.round(frac * 100)}%)`));
      svg.appendChild(arc);
      offset += dashLen;
    });

    svg.appendChild(createSvgEl('text', {
      x: cx,
      y: cy + 2,
      'text-anchor': 'middle',
      fill: '#0f172a',
      'font-size': 20,
      'font-weight': '700',
    }, config?.centerValue ?? String(total)));

    svg.appendChild(createSvgEl('text', {
      x: cx,
      y: cy + 18,
      'text-anchor': 'middle',
      fill: '#64748b',
      'font-size': 10,
    }, config?.centerLabel || 'Siswa'));

    const legend = document.createElement('div');
    legend.className = 'd-flex flex-column gap-2 small';
    segments.forEach((seg) => {
      const val = Math.max(0, Number(seg.value) || 0);
      const pct = Math.round((val / total) * 100);
      const row = document.createElement('div');
      row.className = 'd-flex align-items-center gap-2';

      const swatch = document.createElement('span');
      swatch.style.width = '12px';
      swatch.style.height = '12px';
      swatch.style.borderRadius = '3px';
      swatch.style.backgroundColor = seg.color || '#0284c7';
      swatch.style.display = 'inline-block';

      const txt = document.createElement('span');
      txt.className = 'text-secondary';
      txt.textContent = `${seg.label}: `;

      const strong = document.createElement('strong');
      strong.className = 'text-navy';
      strong.textContent = `${val} (${pct}%)`;

      row.appendChild(swatch);
      row.appendChild(txt);
      row.appendChild(strong);
      legend.appendChild(row);
    });

    layout.appendChild(svg);
    layout.appendChild(legend);
    container.appendChild(layout);
  }

  window.SIBACACharts = {
    renderGroupedBarChart,
    renderLineTrendChart,
    renderHorizontalProgressBars,
    renderDonutChart,
  };
})();
