(function () {
  'use strict';

  // Dữ liệu do Blade truyền vào qua window.DASH (xem student/dashboard.blade.php)
  const D = window.DASH || {};
  const vn = v => String(v).replace('.', ',');
  const box = document.getElementById('trend');
  let drawn = false, size = '';

  // Biểu đồ SVG tự vẽ (không cần thư viện ngoài), màu lấy từ CSS nên tự đổi theo giao diện sáng/tối
  function draw() {
    const t = D.trend;
    if (!box || !t || !t.values.length || !box.clientWidth) return;
    const W = box.clientWidth, H = box.clientHeight, L = 34, R = 18, T = 30, B = 44;
    // Kích thước không đổi thì không vẽ lại, nếu không hiệu ứng vẽ đường bị cắt ngang
    if (size === W + 'x' + H) return;
    size = W + 'x' + H;
    const all = t.values.concat(typeof t.goal === 'number' ? [t.goal] : []);
    // Thang điểm ôm sát dữ liệu (bước 0,5) để biểu đồ bớt khoảng trắng
    const lo = Math.max(0, Math.floor((Math.min(...all) - .2) * 2) / 2), hi = Math.min(10, Math.ceil((Math.max(...all) + .2) * 2) / 2);
    const x = i => L + (W - L - R) * (i + .5) / t.values.length;
    const y = v => T + (H - T - B) * (1 - (v - lo) / (hi - lo || 1));
    let s = '';
    for (let v = lo; v <= hi; v += .5) s += `<line class="c-grid" x1="${L}" x2="${W - R}" y1="${y(v)}" y2="${y(v)}"/><text x="${L - 10}" y="${y(v) + 4}" text-anchor="end">${vn(v)}</text>`;
    const pts = t.values.map((v, i) => x(i) + ',' + y(v));
    const line = 'M' + pts.join('L');
    s += `<path class="c-area" d="${line}L${x(t.values.length - 1)},${H - B}L${x(0)},${H - B}Z"/>`;
    if (typeof t.goal === 'number') s += `<line class="c-goal" x1="${L}" x2="${W - R}" y1="${y(t.goal)}" y2="${y(t.goal)}"/>`;
    s += `<path class="c-line" pathLength="1" d="${line}"/>`;
    t.values.forEach((v, i) => {
      s += `<g class="c-pt"><circle cx="${x(i)}" cy="${y(v)}" r="6"/><text class="c-val" x="${x(i)}" y="${y(v) - 14}">${vn(v.toFixed(1))}</text>` +
        [].concat(t.labels[i]).map((l, k) => `<text x="${x(i)}" y="${H - B + 20 + k * 16}" text-anchor="middle">${String(l).replace(/[<&]/g, '')}</text>`).join('') + '</g>';
    });
    box.innerHTML = `<svg width="${W}" height="${H}" aria-hidden="true" class="${drawn ? '' : 'go'}">${s}</svg>`;
    drawn = true;
  }
  if (!('ResizeObserver' in window)) draw(); // có ResizeObserver thì lần vẽ đầu đợi bố cục ổn định
  let wait;
  if (box && 'ResizeObserver' in window) new ResizeObserver(() => { clearTimeout(wait); wait = setTimeout(draw, 120); }).observe(box);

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
  document.querySelectorAll('[data-pager]').forEach(root => {
    const items = [...root.querySelectorAll('[data-pager-item]')];
    const per = parseInt(root.dataset.per, 10) || 1;
    const pages = Math.ceil(items.length / per);
    if (pages < 2) return;
    const body = root.querySelector('[data-pager-body]');
    const nav = root.querySelector('[data-pager-nav]');
    const label = nav.querySelector('[data-pager-label]');
    const [prev, next] = nav.querySelectorAll('button');
    let p = 0;
    const show = n => {
      p = (n + pages) % pages;
      items.forEach((e, i) => { e.hidden = Math.floor(i / per) !== p; });
      root.querySelectorAll('[data-pager-fill]').forEach(e => { e.hidden = p !== pages - 1; });
      label.textContent = (p + 1) + '/' + pages;
    };
    const go = d => {
      show(p + d);
      if (body.animate && !matchMedia('(prefers-reduced-motion: reduce)').matches) {
        body.animate([{ opacity: 0, transform: `translateX(${d * 24}px)` }, { opacity: 1, transform: 'none' }], { duration: 280, easing: 'ease-out' });
      }
    };
    nav.hidden = false;
    prev.onclick = () => go(-1);
    next.onclick = () => go(1);
    // Vuốt ngang trên điện thoại/iPad để chuyển trang
    let sx = null;
    body.addEventListener('touchstart', e => { sx = e.touches[0].clientX; }, { passive: true });
    body.addEventListener('touchend', e => {
      const dx = e.changedTouches[0].clientX - sx;
      if (Math.abs(dx) > 50) go(dx < 0 ? 1 : -1);
    }, { passive: true });
    show(0);
  });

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

  // Luôn tính theo giờ Việt Nam: có trình duyệt báo giờ UTC (chế độ chống theo dõi), 17:55 sẽ thành "sáng"
  const vnClock = new Intl.DateTimeFormat('en-GB', { timeZone: 'Asia/Ho_Chi_Minh', hour: '2-digit', minute: '2-digit', hourCycle: 'h23' });
  const h1 = root.querySelector('[data-greet]');
  const clock = root.querySelector('[data-clock]');
  const beat = () => {
    const time = vnClock.format(new Date()), h = parseInt(time, 10);
    if (clock && clock.textContent !== time) clock.textContent = time;
    if (!h1) return;
    const hello = 'Chào buổi ' + (h < 11 ? 'sáng' : h < 13 ? 'trưa' : h < 18 ? 'chiều' : 'tối') + ', ' + h1.dataset.greet;
    if (h1.textContent !== hello) h1.textContent = hello;
  };
  beat();
  setInterval(beat, 1000);

  // Đánh dấu tiết đang học / đã qua theo giờ trên máy, cập nhật mỗi 30 giây
  const rows = [...root.querySelectorAll('.lesson-row[data-start]')];
  const note = root.querySelector('[data-next]');
  const mins = t => { const [h, m] = t.split(':'); return h * 60 + +m; };
  const tick = () => {
    const n = mins(vnClock.format(new Date()));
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
  // Danh sách chỉ cao chừng 4 tiết: cuộn sẵn tới tiết đang học hoặc sắp học
  const list = root.querySelector('.today-list');
  const cur = list && (list.querySelector('.lesson-row.now') || list.querySelector('.lesson-row:not(.done)'));
  if (cur && rows.indexOf(cur) > 1) list.scrollTop = cur.getBoundingClientRect().top - list.getBoundingClientRect().top - 80;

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
      const text = k === 1 ? raw : (end * (1 - Math.pow(1 - k, 3))).toFixed(dec).replace('.', ',');
      if (node.textContent !== text) node.textContent = text;
      if (k < 1) requestAnimationFrame(step);
    };
    node.textContent = (0).toFixed(dec).replace('.', ',');
    requestAnimationFrame(step);
  });

  // Thanh tiến độ chạy khi thẻ cuộn vào màn hình
  if ('IntersectionObserver' in window) {
    const io = new IntersectionObserver(es => es.forEach(e => {
      if (e.isIntersecting) { e.target.classList.remove('wait'); io.unobserve(e.target); }
    }), { threshold: .2 });
    root.querySelectorAll('.grid section').forEach(s => { s.classList.add('wait'); io.observe(s); });
  }

  const hero = root.querySelector('.hero');
  hero.addEventListener('pointermove', e => {
    const b = hero.getBoundingClientRect();
    hero.style.setProperty('--mx', (e.clientX - b.left) + 'px');
    hero.style.setProperty('--my', (e.clientY - b.top) + 'px');
  });
})();

