(function () {
  'use strict';

  // Dữ liệu do Blade truyền vào qua window.DASH (xem student/dashboard.blade.php)
  const D = window.DASH || {};
  const css = n => getComputedStyle(document.documentElement).getPropertyValue(n).trim();
  const vn = v => String(v).replace('.', ',');
  let chart;

  // Vẽ số điểm ngay trên từng điểm của đường biểu đồ
  const valueLabels = {
    id: 'valueLabels',
    afterDatasetsDraw(c) {
      const x = c.ctx;
      x.save();
      x.font = '600 13px "Be Vietnam Pro", sans-serif';
      x.fillStyle = css('--text');
      x.textAlign = 'center';
      c.getDatasetMeta(0).data.forEach((p, i) => x.fillText(vn(c.data.datasets[0].data[i].toFixed(1)), p.x, p.y - 14));
      x.restore();
    }
  };

  // Đổi màu #rrggbb sang rgba để làm vùng tô gradient
  const hexA = (hex, a) => {
    const m = /^#([0-9a-f]{6})$/i.exec(hex);
    if (!m) return hex;
    const n = parseInt(m[1], 16);
    return 'rgba(' + (n >> 16) + ',' + ((n >> 8) & 255) + ',' + (n & 255) + ',' + a + ')';
  };

  function draw() {
    const t = D.trend;
    const canvas = document.getElementById('trend');
    if (!window.Chart || !t || !canvas || !t.values.length) return;
    if (chart) chart.destroy();
    const calm = matchMedia('(prefers-reduced-motion: reduce)').matches;
    Chart.defaults.font.family = '"Be Vietnam Pro", system-ui, sans-serif';

    const datasets = [
      {
        label: 'ĐTB',
        data: t.values,
        borderColor: css('--primary'),
        backgroundColor: ctx => {
          const a = ctx.chart.chartArea;
          if (!a) return css('--soft');
          const g = ctx.chart.ctx.createLinearGradient(0, a.top, 0, a.bottom);
          g.addColorStop(0, hexA(css('--primary'), .32));
          g.addColorStop(1, hexA(css('--primary'), 0));
          return g;
        },
        fill: true,
        tension: .4,
        borderWidth: 4,
        pointRadius: 5,
        pointHoverRadius: 8,
        pointBackgroundColor: css('--surface'),
        pointBorderColor: css('--primary'),
        pointBorderWidth: 3
      }
    ];
    // Chưa có mục tiêu thật (goal = null) thì không vẽ đường mục tiêu.
    if (typeof t.goal === 'number') {
      datasets.push({ label: 'Mục tiêu ' + vn(t.goal.toFixed(1)), data: t.values.map(() => t.goal), borderColor: css('--muted'), borderDash: [6, 6], borderWidth: 2, pointRadius: 0, fill: false });
    }
    // Trục dọc co theo khoảng điểm thật (gồm cả đường mục tiêu) để đường biểu đồ được phóng to.
    const all = t.values.concat(typeof t.goal === 'number' ? [t.goal] : []);
    const lo = Math.min.apply(null, all);
    const hi = Math.max.apply(null, all);
    const pad = Math.max(0.3, (hi - lo) * 0.3);
    let yMin = lo - pad;
    let yMax = hi + pad;
    if (yMax - yMin < 1) { // dữ liệu gần như phẳng: vẫn giữ khoảng nhìn tối thiểu 1 điểm
      const mid = (yMin + yMax) / 2;
      yMin = mid - 0.5;
      yMax = mid + 0.5;
    }
    const span = yMax - yMin;
    const step = span <= 1.6 ? 0.2 : (span <= 4 ? 0.5 : 1);
    yMin = Math.max(0, Math.floor(yMin / step) * step);
    yMax = Math.min(10, Math.ceil(yMax / step) * step);

    chart = new Chart(canvas, {
      type: 'line',
      plugins: [valueLabels],
      data: { labels: t.labels, datasets: datasets },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        animation: calm ? false : { duration: 900 },
        layout: { padding: { top: 16, left: 8, right: 24, bottom: 4 } },
        scales: {
          y: { min: yMin, max: yMax, ticks: { color: css('--muted'), stepSize: step, callback: v => vn(+v.toFixed(1)) }, grid: { color: css('--line') }, border: { display: false } },
          x: { offset: true, ticks: { color: css('--muted') }, grid: { display: false }, border: { display: false } }
        },
        plugins: {
          legend: { display: false }, // chú giải là HTML ở góc thẻ
          tooltip: { callbacks: { label: c => (c.datasetIndex === 0 ? 'ĐTB' : 'Mục tiêu') + ': ' + vn(c.parsed.y.toFixed(1)) } }
        }
      }
    });
  }
  draw();
  document.addEventListener('themechange', draw);
  matchMedia('(prefers-color-scheme: dark)').addEventListener('change', draw);

  // Tooltip hiện title cho menu thu gọn (tablet)
  document.querySelectorAll('.side a').forEach(a => { a.title = a.textContent.trim(); });

  // Dropdown tự viết (select-only combobox)
  document.querySelectorAll('[data-dd]').forEach(d => {
    const b = d.querySelector('.dd-btn'), m = d.querySelector('.dd-menu'), o = [...m.children], v = b.firstElementChild;
    let k = 0;
    o.forEach((e, i) => { e.id = d.dataset.dd + '-o' + i; });
    const set = i => { k = (i + o.length) % o.length; o.forEach((e, j) => e.classList.toggle('act', j === k)); b.setAttribute('aria-activedescendant', o[k].id); };
    const open = x => { d.classList.toggle('open', x); b.setAttribute('aria-expanded', x); if (x) set(o.findIndex(e => e.getAttribute('aria-selected') === 'true')); else b.removeAttribute('aria-activedescendant'); };
    const pick = i => { o.forEach((e, j) => e.setAttribute('aria-selected', j === i)); v.textContent = o[i].textContent; open(false); b.focus(); };
    b.onclick = () => open(!d.classList.contains('open'));
    b.onkeydown = e => {
      const op = d.classList.contains('open');
      if (e.key === 'ArrowDown' || e.key === 'ArrowUp') { e.preventDefault(); op ? set(k + (e.key === 'ArrowDown' ? 1 : -1)) : open(true); }
      else if (op && (e.key === 'Enter' || e.key === ' ')) { e.preventDefault(); pick(k); }
      else if (e.key === 'Escape' || e.key === 'Tab') open(false);
    };
    m.onmousedown = e => e.preventDefault();
    o.forEach((e, i) => { e.onclick = () => pick(i); });
  });
  document.addEventListener('click', e => document.querySelectorAll('[data-dd].open').forEach(d => {
    if (!d.contains(e.target)) { d.classList.remove('open'); d.querySelector('.dd-btn').setAttribute('aria-expanded', 'false'); }
  }));

  // Điểm tổ hợp: môn dưới ngưỡng có huy hiệu "Dưới 8,0"; thanh luôn xanh
  const GOOD = D.goodScore ?? 8;
  document.querySelectorAll('.parts li').forEach(li => {
    const low = parseFloat(li.dataset.score) < GOOD;
    li.classList.add(low ? 'low' : 'good');
    if (low) li.querySelector('.pname').insertAdjacentHTML('beforeend', '<span class="ds-badge ds-badge--warn">Dưới ' + vn(GOOD.toFixed(1)) + '</span>');
  });

  // Chia trang trong thẻ: JS lỗi hoặc tắt thì nút ẩn và hiện tất cả mục
  const fits = [...document.querySelectorAll('[data-pager]')].map(root => {
    const items = [...root.querySelectorAll('[data-pager-item]')];
    const per = parseInt(root.dataset.per, 10) || 1;
    const pages = Math.ceil(items.length / per);
    if (pages < 2) return null;
    const body = root.querySelector('[data-pager-body]');
    const nav = root.querySelector('[data-pager-nav]');
    const label = nav.querySelector('[data-pager-label]');
    const [prev, next] = nav.querySelectorAll('button');
    let p = 0;
    const show = n => {
      p = (n + pages) % pages;
      items.forEach((e, i) => { e.hidden = Math.floor(i / per) !== p; });
      label.textContent = (p + 1) + '/' + pages;
    };
    // Đo trang cao nhất để các trang không làm thẻ nhảy chiều cao
    const fit = () => {
      const cur = p;
      body.style.minHeight = '';
      let h = 0;
      for (let i = 0; i < pages; i++) { show(i); h = Math.max(h, body.offsetHeight); }
      body.style.minHeight = h + 'px';
      show(cur);
    };
    nav.hidden = false;
    prev.onclick = () => show(p - 1);
    next.onclick = () => show(p + 1);
    show(0);
    fit();
    return fit;
  }).filter(Boolean);
  addEventListener('resize', () => fits.forEach(f => f()));
  addEventListener('load', () => fits.forEach(f => f()));

  // Esc đóng tooltip (WCAG 1.4.13)
  document.addEventListener('keydown', e => {
    if (e.key === 'Escape' && document.activeElement.classList.contains('tip')) document.activeElement.blur();
  });
})();
/* Hiệu ứng trang Tổng quan: lời chào, tiết đang học, số chạy, thanh tiến độ, ánh sáng theo chuột. */
(function () {
  'use strict';
  const root = document.querySelector('.dx');
  if (!root) return;
  const calm = matchMedia('(prefers-reduced-motion: reduce)').matches;

  const h1 = root.querySelector('[data-greet]');
  if (h1) {
    const h = new Date().getHours();
    h1.textContent = 'Chào buổi ' + (h < 11 ? 'sáng' : h < 13 ? 'trưa' : h < 18 ? 'chiều' : 'tối') + ', ' + h1.dataset.greet;
  }

  // Đánh dấu tiết đang học / đã qua theo giờ trên máy, cập nhật mỗi 30 giây
  const rows = [...root.querySelectorAll('.lesson-row[data-start]')];
  const note = root.querySelector('[data-next]');
  const mins = t => { const [h, m] = t.split(':'); return h * 60 + +m; };
  const tick = () => {
    const d = new Date(), n = d.getHours() * 60 + d.getMinutes();
    let now, next;
    rows.forEach(r => {
      const off = r.dataset.status === 'cancelled';
      const live = !off && n >= mins(r.dataset.start) && n < mins(r.dataset.end);
      r.classList.toggle('now', live);
      r.classList.toggle('done', n >= mins(r.dataset.end));
      if (live) now = r;
      else if (!off && !next && mins(r.dataset.start) > n) next = r;
    });
    const r = now || next;
    note.hidden = !r;
    if (r) note.textContent = now
      ? 'Đang học ' + r.dataset.subject + ', còn ' + (mins(r.dataset.end) - n) + ' phút'
      : 'Tiết tiếp theo: ' + r.dataset.subject + ' lúc ' + r.dataset.start;
  };
  if (rows.length && note) { tick(); setInterval(tick, 30000); }

  if (calm) return;

  // Số chạy từ 0 đến giá trị thật (giữ dấu phẩy và số chữ số thập phân)
  root.querySelectorAll('[data-count]').forEach(el => {
    const node = el.firstChild;
    const raw = node && node.textContent.trim();
    if (!raw || !/^\d+(,\d+)?$/.test(raw)) return;
    const end = parseFloat(raw.replace(',', '.')), dec = (raw.split(',')[1] || '').length;
    let start;
    const step = t => {
      start = start || t;
      const k = Math.min(1, (t - start) / 1100);
      node.textContent = k === 1 ? raw : (end * (1 - Math.pow(1 - k, 3))).toFixed(dec).replace('.', ',');
      if (k < 1) requestAnimationFrame(step);
    };
    requestAnimationFrame(step);
  });

  // Thanh tiến độ chạy khi thẻ cuộn vào màn hình
  if ('IntersectionObserver' in window) {
    const io = new IntersectionObserver(es => es.forEach(e => {
      if (e.isIntersecting) { e.target.classList.remove('wait'); io.unobserve(e.target); }
    }), { threshold: .2 });
    root.querySelectorAll('.grid > section').forEach(s => { s.classList.add('wait'); io.observe(s); });
  }

  const hero = root.querySelector('.hero');
  hero.addEventListener('pointermove', e => {
    const b = hero.getBoundingClientRect();
    hero.style.setProperty('--mx', (e.clientX - b.left) + 'px');
    hero.style.setProperty('--my', (e.clientY - b.top) + 'px');
  });
})();

/* Nút thu gọn menu bên trái (nhớ lựa chọn trên trình duyệt này) */
(function () {
  'use strict';
  const app = document.querySelector('.app'), side = document.querySelector('.side');
  if (!app || !side) return;
  const b = document.createElement('button');
  b.type = 'button';
  b.className = 'side-toggle';
  b.innerHTML = '<svg class="i" aria-hidden="true"><use href="#go"/></svg>';
  const set = on => {
    app.classList.toggle('mini-side', on);
    b.setAttribute('aria-expanded', !on);
    b.setAttribute('aria-label', on ? 'Mở rộng menu' : 'Thu gọn menu');
  };
  let saved = false;
  try { saved = localStorage.getItem('menuMini') === '1'; } catch (e) {}
  set(saved);
  b.onclick = () => {
    const on = !app.classList.contains('mini-side');
    set(on);
    try { localStorage.setItem('menuMini', on ? '1' : '0'); } catch (e) {}
    setTimeout(() => dispatchEvent(new Event('resize')), 300);
  };
  side.insertBefore(b, side.querySelector('ul'));
})();
