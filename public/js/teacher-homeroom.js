/* Trang lớp chủ nhiệm: tìm nhanh trong bảng, bấm xem tất cả, hiện dần các khối, điểm trung bình đếm lên */
(function () {
  'use strict';
  var LIMIT = 8;
  var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  function vn(n) { return n.toFixed(1).replace('.', ','); }
  function norm(s) {
    return (s || '').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/đ/g, 'd');
  }

  document.querySelectorAll('[data-hr-more]').forEach(function (wrap) {
    var rows = [].slice.call(wrap.querySelectorAll('tbody tr'));
    if (!rows.length) return;
    var tbody = wrap.querySelector('tbody');
    var cols = wrap.querySelectorAll('thead th').length || 1;
    var open = false, query = '';
    var canCollapse = wrap.getAttribute('data-hr-limit') !== 'all' && rows.length > LIMIT + 2;

    var btn = null;
    if (canCollapse) {
      btn = document.createElement('button');
      btn.type = 'button';
      btn.className = 'hr-more';
      btn.setAttribute('aria-expanded', 'false');
      wrap.parentNode.insertBefore(btn, wrap.nextSibling);
    }

    var none = document.createElement('tr');
    none.className = 'hr-nores';
    none.hidden = true;
    none.innerHTML = '<td colspan="' + cols + '">Không tìm thấy học sinh phù hợp.</td>';
    tbody.appendChild(none);

    function render() {
      var shown = 0;
      rows.forEach(function (r, i) {
        var match = !query || norm(r.getAttribute('data-search')).indexOf(query) !== -1;
        var inLimit = !canCollapse || open || query || i < LIMIT;
        var show = match && inLimit;
        r.hidden = !show;
        if (show) shown++;
      });
      none.hidden = shown !== 0;
      if (btn) {
        btn.hidden = !!query;
        btn.setAttribute('aria-expanded', open ? 'true' : 'false');
        btn.textContent = open ? 'Thu gọn' : 'Xem tất cả ' + rows.length + ' em';
      }
    }

    if (rows.length > 5) {
      var input = document.createElement('input');
      input.type = 'search';
      input.className = 'hr-search';
      input.placeholder = 'Tìm theo tên hoặc mã học sinh';
      input.setAttribute('aria-label', 'Tìm học sinh trong bảng');
      input.addEventListener('input', function () {
        query = norm(input.value.trim());
        render();
      });
      wrap.parentNode.insertBefore(input, wrap);
    }

    if (btn) {
      btn.addEventListener('click', function () { open = !open; render(); });
    }
    render();
  });

  /* Bảng điểm cả lớp: bấm tiêu đề cột để sắp xếp (lần 1 theo chiều tự nhiên, lần 2 đảo, lần 3 về ban đầu) */
  document.querySelectorAll('[data-hr-sort]').forEach(function (wrap) {
    var tbody = wrap.querySelector('tbody');
    var tail = tbody.querySelector('.hr-nores');
    var rows = [].slice.call(tbody.querySelectorAll('tr')).filter(function (r) { return r !== tail; });
    rows.forEach(function (r, i) { r._i = i; });
    var ths = [].slice.call(wrap.querySelectorAll('thead th'));
    var cur = { col: -1, dir: 0 };

    function value(row, col) {
      var cell = row.children[col];
      return cell ? cell.getAttribute('data-v') : null;
    }

    function apply() {
      var th = ths[cur.col];
      var isName = th && th.getAttribute('data-sort') === 'name';
      var list = rows.slice().sort(function (a, b) {
        if (cur.dir === 0) return a._i - b._i;
        var x = value(a, cur.col), y = value(b, cur.col);
        var xe = x === null || x === '', ye = y === null || y === '';
        if (xe || ye) return xe === ye ? a._i - b._i : (xe ? 1 : -1);
        var r = isName ? x.localeCompare(y, 'vi') : parseFloat(x) - parseFloat(y);
        return r === 0 ? a._i - b._i : r * cur.dir;
      });
      list.forEach(function (r) { tbody.appendChild(r); });
      if (tail) tbody.appendChild(tail);
      ths.forEach(function (t, i) {
        if (!t.hasAttribute('data-sort')) return;
        t.setAttribute('aria-sort', i === cur.col && cur.dir !== 0 ? (cur.dir === 1 ? 'ascending' : 'descending') : 'none');
      });
    }

    ths.forEach(function (th, idx) {
      var b = th.querySelector('.hr-sort');
      if (!b) return;
      var first = th.getAttribute('data-sort') === 'name' ? 1 : -1;
      b.addEventListener('click', function () {
        if (cur.col !== idx) { cur = { col: idx, dir: first }; }
        else if (cur.dir === first) { cur.dir = -first; }
        else { cur.dir = 0; }
        apply();
      });
    });
  });

  /* Điểm trung bình lớp đếm lên (số thập phân) */
  if (!reduce) {
    document.querySelectorAll('[data-count-dec]').forEach(function (el) {
      var target = parseFloat(el.getAttribute('data-count-dec'));
      if (!isFinite(target)) return;
      var mark = el.getAttribute('data-count-mark') || '';
      var start = null, dur = 800;
      function step(ts) {
        if (start === null) start = ts;
        var p = Math.min(1, (ts - start) / dur);
        el.textContent = vn(target * (1 - Math.pow(1 - p, 3))) + (p < 1 ? '' : mark);
        if (p < 1) requestAnimationFrame(step);
      }
      requestAnimationFrame(step);
    });
  }

  /* Các khối hiện dần khi cuộn tới */
  if (!reduce && 'IntersectionObserver' in window) {
    var blocks = [].slice.call(document.querySelectorAll('main section.tch-card, main .row > [class*="col-"] > .tch-card:not(.prg-stat), main .row > [class*="col-"] > section'));
    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (e) {
        if (e.isIntersecting) { e.target.classList.add('is-in'); io.unobserve(e.target); }
      });
    }, { threshold: 0.08 });
    blocks.forEach(function (b, i) {
      b.classList.add('hr-reveal');
      b.style.transitionDelay = (i % 3) * 60 + 'ms';
      io.observe(b);
    });
  }
})();
