/* Hiệu ứng trang Phân tích của học sinh. Tắt JS thì trang vẫn đủ nội dung. */
(function () {
  var root = document.querySelector('.pt');
  if (!root) return;
  var motion = !matchMedia('(prefers-reduced-motion: reduce)').matches && 'IntersectionObserver' in window;
  var all = function (s, el) { return Array.prototype.slice.call((el || root).querySelectorAll(s)); };

  function svg(tag, attrs, parent) {
    var el = document.createElementNS('http://www.w3.org/2000/svg', tag);
    for (var k in attrs) el.setAttribute(k, attrs[k]);
    parent.appendChild(el);
    return el;
  }

  // Ẩn trước, chạy hiệu ứng khi phần tử cuộn tới.
  function reveal(el) {
    if (!motion) return;
    el.classList.add('pt-wait');
    new IntersectionObserver(function (entries, io) {
      if (entries[0].isIntersecting) {
        io.disconnect();
        requestAnimationFrame(function () { el.classList.remove('pt-wait'); });
      }
    }, { threshold: 0.15 }).observe(el);
  }

  // Rút gọn tên môn quá dài.
  all('.ch-name, .ch-top h3').forEach(function (el) {
    var t = el.firstChild;
    t.textContent = t.textContent.normalize('NFC')
      .replace(/giáo dục kinh tế (và|&) pháp luật/i, 'Giáo dục KT&PL')
      .replace(/giáo dục quốc phòng (và|&) an ninh/i, 'Giáo dục QP&AN');
  });

  // So sánh các môn: vẽ biểu đồ mạng nhện từ chính danh sách điểm.
  var box = root.querySelector('[aria-labelledby="h-compare"]');
  if (box) {
    box.classList.add('pt-compare');
    var list = box.querySelector('.ch-bars');
    var rows = all('li', list);
    var marks = [];
    var pick = function (i) {
      rows.forEach(function (r, j) { r.classList.toggle('on', i === j); });
      marks.forEach(function (m, j) { m.forEach(function (el) { el.classList.toggle('on', i === j); }); });
    };
    rows.forEach(function (row, i) {
      row.tabIndex = 0;
      ['click', 'focus', 'mouseenter'].forEach(function (ev) { row.addEventListener(ev, function () { pick(i); }); });
    });

    if (rows.length >= 3) { // ít hơn 3 môn thì không thành hình
      var chart = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
      chart.setAttribute('viewBox', '-20 0 400 300');
      chart.setAttribute('class', 'pt-radar');
      chart.setAttribute('aria-hidden', 'true');
      var at = function (i, r) {
        var a = -Math.PI / 2 + i * 2 * Math.PI / rows.length;
        return [180 + Math.cos(a) * r, 150 + Math.sin(a) * r];
      };
      var poly = function (radius, cls) {
        svg('polygon', { 'class': cls, points: rows.map(function (_, i) { return at(i, typeof radius === 'function' ? radius(i) : radius).join(','); }).join(' ') }, chart);
      };
      var score = function (i) { return parseFloat(rows[i].querySelector('.ch-val').textContent.replace(',', '.')) || 0; };
      [22, 44, 66, 88, 110].forEach(function (r) { poly(r, 'ring'); });
      poly(55, 'pass');
      poly(function (i) { return score(i) * 11; }, 'shape');
      rows.forEach(function (row, i) {
        var p = at(i, score(i) * 11), l = at(i, 128);
        var dot = svg('circle', { cx: p[0], cy: p[1], r: 5 }, chart);
        var text = svg('text', { x: l[0], y: l[1] + 4, 'text-anchor': Math.abs(l[0] - 180) < 20 ? 'middle' : l[0] > 180 ? 'start' : 'end' }, chart);
        text.textContent = row.querySelector('.ch-name').firstChild.textContent.trim().replace('Giáo dục ', 'GD ');
        dot.addEventListener('click', function () { pick(i); });
        marks.push([dot, text]);
      });
      box.insertBefore(chart, list);
      box.classList.add('has-radar');
      var note = document.createElement('p');
      note.className = 'pt-note';
      note.textContent = 'Đường đỏ nét đứt và vạch đỏ là mức 5,0. Chạm vào một môn để tìm nó trên biểu đồ.';
      box.appendChild(note);
    }
    reveal(box);
  }

  // Xu hướng: vẽ dần đường điểm, chạm vào điểm để biết học kỳ, lọc tăng/giảm.
  var cards = all('.ch-trend');
  cards.forEach(function (card) {
    var line = card.querySelector('polyline');
    if (line) line.setAttribute('pathLength', '1');
    var dots = all('circle', card), labels = all('.ch-points li', card);
    dots.forEach(function (dot, i) {
      var on = function () {
        dots.forEach(function (d, j) { d.classList.toggle('on', i === j); });
        labels.forEach(function (d, j) { d.classList.toggle('on', i === j); });
      };
      dot.addEventListener('click', on);
      dot.addEventListener('mouseenter', on);
    });
    reveal(card);
  });

  var grid = root.querySelector('.ch-grid');
  var has = function (card, word) { return card.querySelector('.ch-top').textContent.indexOf(word) > -1; };
  if (grid && cards.length > 3) {
    var tabs = document.createElement('div');
    tabs.className = 'pt-tabs';
    [['Tất cả', ''], ['Đang tăng', 'Tăng '], ['Đang giảm', 'Giảm ']].forEach(function (f, i) {
      var shown = cards.filter(function (c) { return !f[1] || has(c, f[1]); });
      if (!shown.length) return;
      var b = document.createElement('button');
      b.type = 'button';
      b.textContent = f[0] + ' (' + shown.length + ')';
      b.setAttribute('aria-pressed', i === 0);
      b.addEventListener('click', function () {
        all('button', tabs).forEach(function (x) { x.setAttribute('aria-pressed', x === b); });
        cards.forEach(function (c) { c.hidden = shown.indexOf(c) < 0; });
      });
      tabs.appendChild(b);
    });
    grid.parentNode.insertBefore(tabs, grid);
  }
})();
