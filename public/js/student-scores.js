/* Hiệu ứng trang Điểm của học sinh. Tắt JS thì vẫn còn nguyên bảng điểm. */
(function () {
  var root = document.querySelector('.sd');
  var table = root && root.querySelector('.sc-table');
  if (!table) return;
  var motion = !matchMedia('(prefers-reduced-motion: reduce)').matches;
  var list = function (s, el) { return Array.prototype.slice.call((el || root).querySelectorAll(s)); };
  var num = function (el) { var n = parseFloat(el.textContent.replace(',', '.')); return isNaN(n) ? null : n; };

  var heads = list('thead th', table).map(function (th) { return th.textContent.trim(); });
  var body = table.tBodies[0];
  var rows = list('tr', body).map(function (tr, i) {
    var name = tr.cells[0];
    name.textContent = name.textContent.trim().normalize('NFC')
      .replace(/giáo dục kinh tế (và|&) pháp luật/i, 'Giáo dục KT&PL')
      .replace(/giáo dục quốc phòng (và|&) an ninh/i, 'Giáo dục QP&AN');
    list('td', tr).forEach(function (td, j) { td.setAttribute('data-label', heads[j + 1]); });
    tr.style.setProperty('--n', heads.length - 2);
    var avg = tr.querySelector('td.avg'), v = num(avg.querySelector('b'));
    if (v !== null) avg.setAttribute('data-level', v >= 8 ? 'a' : v >= 6.5 ? 'b' : v >= 5 ? 'c' : 'd');
    return { tr: tr, name: name.textContent, v: v, i: i };
  });
  table.classList.add('sd-cards');

  // Di chuột vào ô nào thì tô cả cột đó.
  var paint = function (index) {
    rows.forEach(function (r) {
      list('td', r.tr).forEach(function (td) { td.classList.toggle('sd-col', td.cellIndex === index); });
    });
  };
  body.addEventListener('mouseover', function (e) { var td = e.target.closest('td'); paint(td ? td.cellIndex : -1); });
  body.addEventListener('mouseleave', function () { paint(-1); });

  // Sắp xếp môn.
  var bar = document.createElement('div');
  bar.className = 'sd-sort';
  var desc = function (a, b) { return (b.v === null ? -1 : b.v) - (a.v === null ? -1 : a.v); };
  [['Mặc định', function (a, b) { return a.i - b.i; }],
   ['Điểm cao trước', desc],
   ['Điểm thấp trước', function (a, b) { return (a.v === null ? 99 : a.v) - (b.v === null ? 99 : b.v); }]
  ].forEach(function (s, i) {
    var btn = document.createElement('button');
    btn.type = 'button';
    btn.textContent = s[0];
    btn.setAttribute('aria-pressed', i === 0);
    btn.addEventListener('click', function () {
      list('button', bar).forEach(function (x) { x.setAttribute('aria-pressed', x === btn); });
      rows.slice().sort(s[1]).forEach(function (r) { body.appendChild(r.tr); if (r.bar) r.bar.parentNode.appendChild(r.bar); });
    });
    bar.appendChild(btn);
  });
  var wrap = table.closest('.ds-table-wrap');
  wrap.parentNode.insertBefore(bar, wrap);

  // Khối tổng quan: vòng điểm chung + biểu đồ từng môn (bấm vào môn để tới dòng điểm).
  var overall = root.querySelector('.overall-val b');
  var avg = overall && num(overall);
  if (avg === null || avg === undefined) return;
  var el = function (tag, cls, text) { var e = document.createElement(tag); if (cls) e.className = cls; if (text) e.textContent = text; return e; };
  var level = function (v) { return v >= 8 ? 'a' : v >= 6.5 ? 'b' : v >= 5 ? 'c' : 'd'; };
  var fmt = function (n) { return n.toFixed(1).replace('.', ','); };
  var scored = rows.filter(function (r) { return r.v !== null; });
  var hero = el('section', 'sd-hero');
  hero.setAttribute('aria-label', 'Tổng quan điểm');
  hero.innerHTML = '<div class="sd-main"><div class="sd-ring"><svg viewBox="0 0 120 120" aria-hidden="true"><circle cx="60" cy="60" r="52"/><circle cx="60" cy="60" r="52" pathLength="100" style="stroke-dashoffset:100"/></svg><div><b></b><span></span></div></div><ul class="sd-count"></ul></div><div class="sd-chart"><h2>Điểm trung bình từng môn</h2><div></div></div>';
  hero.querySelector('.sd-ring span').textContent = root.querySelector('.overall-val .sc-star') ? 'Tạm tính' : 'TB chung';

  [['a', 'Từ 8,0'], ['b', '6,5 đến dưới 8'], ['c', '5,0 đến dưới 6,5'], ['d', 'Dưới 5,0']].forEach(function (g) {
    var li = el('li');
    li.setAttribute('data-level', g[0]);
    li.appendChild(el('b', '', String(scored.filter(function (r) { return level(r.v) === g[0]; }).length)));
    li.appendChild(el('span', '', g[1]));
    hero.querySelector('.sd-count').appendChild(li);
  });

  var chart = hero.querySelector('.sd-chart div');
  scored.forEach(function (r) {
    var b = el('button', 'sd-bar');
    b.type = 'button';
    b.setAttribute('data-level', level(r.v));
    b.appendChild(el('span', '', r.name));
    var track = el('i');
    track.appendChild(el('em')).style.width = r.v * 10 + '%';
    b.appendChild(track);
    b.appendChild(el('b', '', fmt(r.v)));
    b.addEventListener('click', function () {
      rows.forEach(function (x) { x.tr.classList.toggle('sd-pick', x === r); });
      r.tr.scrollIntoView({ behavior: motion ? 'smooth' : 'auto', block: 'center' });
    });
    r.bar = chart.appendChild(b);
  });
  root.insertBefore(hero, root.querySelector('section'));
  root.querySelector('.overall').classList.add('sd-hide');

  var big = hero.querySelector('.sd-ring b');
  var ring = hero.querySelectorAll('circle')[1];
  var finish = function () { big.textContent = overall.textContent; ring.style.strokeDashoffset = 100 - avg * 10; };
  if (!motion) return finish();
  hero.classList.add('sd-wait');
  var start = null;
  requestAnimationFrame(function step(t) {
    if (start === null) { start = t; hero.classList.remove('sd-wait'); ring.style.strokeDashoffset = 100 - avg * 10; }
    var p = Math.min(1, (t - start) / 900);
    big.textContent = fmt(avg * p);
    if (p < 1) requestAnimationFrame(step); else finish();
  });
})();
