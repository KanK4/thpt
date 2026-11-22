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

  function draw() {
    const t = D.trend;
    const canvas = document.getElementById('trend');
    if (!window.Chart || !t || !canvas || !t.values.length) return;
    if (chart) chart.destroy();
    const calm = matchMedia('(prefers-reduced-motion: reduce)').matches;
    Chart.defaults.font.family = '"Be Vietnam Pro", system-ui, sans-serif';

    const datasets = [
      { label: 'ĐTB', data: t.values, borderColor: css('--primary'), backgroundColor: css('--soft'), fill: true, tension: .4, borderWidth: 3, pointRadius: 5, pointHoverRadius: 8, pointBackgroundColor: css('--surface'), pointBorderColor: css('--primary'), pointBorderWidth: 3 }
    ];
    // Chưa có mục tiêu thật (goal = null) thì không vẽ đường mục tiêu.
    if (typeof t.goal === 'number') {
      datasets.push({ label: 'Mục tiêu ' + vn(t.goal.toFixed(1)), data: t.values.map(() => t.goal), borderColor: css('--muted'), borderDash: [6, 6], borderWidth: 2, pointRadius: 0, fill: false });
    }
    // Trục dưới là 6, hạ thấp hơn nếu có điểm (hoặc mục tiêu) dưới 6 để không bị cắt.
    const lows = t.values.concat(typeof t.goal === 'number' ? [t.goal] : []);
    const floor = Math.max(0, Math.min(6, Math.floor(Math.min.apply(null, lows)) - 1));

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
          y: { min: floor, max: 10, ticks: { color: css('--muted'), callback: vn }, grid: { color: css('--line') }, border: { display: false } },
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

  // Thanh tiến độ mục tiêu chạy từ 0 đến giá trị
  requestAnimationFrame(() => document.querySelectorAll('.bar>span').forEach(b => { b.style.width = b.dataset.w; }));

  // Điểm tổ hợp: dưới ngưỡng thì cam, từ ngưỡng trở lên thì xanh lá
  const GOOD = D.goodScore ?? 8;
  document.querySelectorAll('.parts li').forEach(li => {
    const low = parseFloat(li.dataset.score) < GOOD;
    li.classList.add(low ? 'low' : 'good');
    li.querySelector('.mini i').classList.toggle('low', low);
    li.querySelector('b').insertAdjacentHTML('beforeend', '<span class="sr">' + (low ? ' (dưới ' : ' (từ ') + vn(GOOD.toFixed(1)) + (low ? ')' : ' trở lên)') + '</span>');
  });

  // Esc đóng tooltip (WCAG 1.4.13)
  document.addEventListener('keydown', e => {
    if (e.key === 'Escape' && document.activeElement.classList.contains('tip')) document.activeElement.blur();
  });
})();