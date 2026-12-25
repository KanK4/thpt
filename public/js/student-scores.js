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
      rows.slice().sort(s[1]).forEach(function (r) { body.appendChild(r.tr); });
    });
    bar.appendChild(btn);
  });
  var wrap = table.closest('.ds-table-wrap');
  wrap.parentNode.insertBefore(bar, wrap);

  // Khối tổng quan: vòng điểm trung bình chung.
  var overall = root.querySelector('.overall-val b');
  var avg = overall && num(overall);
  if (avg === null || avg === undefined) return;
  var star = root.querySelector('.overall-val .sc-star');
  var hero = document.createElement('section');
  hero.className = 'sd-hero';
  hero.setAttribute('aria-label', 'Tổng quan điểm');
  hero.innerHTML = '<div class="sd-ring"><svg viewBox="0 0 120 120" aria-hidden="true"><circle cx="60" cy="60" r="52"/><circle cx="60" cy="60" r="52" pathLength="100" style="stroke-dashoffset:100"/></svg><div><b></b><span></span></div></div><dl class="sd-facts"></dl>';
  var big = hero.querySelector('b');
  hero.querySelector('.sd-ring span').textContent = star ? 'TB chung (tạm tính)' : 'TB chung';

  var scored = rows.filter(function (r) { return r.v !== null; }).sort(desc);
  var fmt = function (n) { return n.toFixed(1).replace('.', ','); };
  if (scored.length) {
    var top = scored[0], low = scored[scored.length - 1];
    [['Cao nhất', top.name + ' ' + fmt(top.v)],
     ['Thấp nhất', low.name + ' ' + fmt(low.v)],
     ['Môn từ 8,0 trở lên', scored.filter(function (r) { return r.v >= 8; }).length + '/' + scored.length],
     ['Môn dưới 5,0', String(scored.filter(function (r) { return r.v < 5; }).length)]
    ].forEach(function (f) {
      var row = document.createElement('div');
      row.appendChild(document.createElement('dt')).textContent = f[0];
      row.appendChild(document.createElement('dd')).textContent = f[1];
      hero.querySelector('dl').appendChild(row);
    });
  }
  root.insertBefore(hero, root.querySelector('section'));
  root.querySelector('.overall').classList.add('sd-hide');

  var ring = hero.querySelectorAll('circle')[1];
  var finish = function () { big.textContent = overall.textContent; ring.style.strokeDashoffset = 100 - avg * 10; };
  if (!motion) return finish();
  var start = null;
  requestAnimationFrame(function step(t) {
    if (start === null) { start = t; ring.style.strokeDashoffset = 100 - avg * 10; }
    var p = Math.min(1, (t - start) / 900);
    big.textContent = fmt(avg * p);
    if (p < 1) requestAnimationFrame(step); else finish();
  });
})();
