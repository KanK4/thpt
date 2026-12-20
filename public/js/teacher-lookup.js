/* Trang tra cứu lớp chủ nhiệm: sắp xếp theo cột, tìm trong kết quả, tải CSV */
(function () {
  'use strict';
  var root = document.querySelector('[data-lk]');
  if (!root) return;
  var table = root.querySelector('[data-lk-table]');
  if (!table) return;
  var tbody = table.tBodies[0];
  var heads = [].slice.call(table.querySelectorAll('thead th'));
  var wrap = root.querySelector('.lk-tablewrap');
  var VISIBLE = 10;
  var phone = window.matchMedia('(max-width: 575.98px)');

  /* Khung bảng cao đúng bằng tiêu đề + 10 học sinh đầu đang hiện; trên điện thoại để trang cuộn bình thường */
  function fit() {
    if (!wrap) return;
    if (phone.matches) { wrap.style.maxHeight = ''; wrap.style.overflowY = ''; return; }
    var rows = [].slice.call(tbody.querySelectorAll('tr:not(.lk-nores)')).filter(function (r) { return !r.hidden; });
    /* Từ 10 em trở xuống: không cần thanh cuộn dọc */
    if (rows.length <= VISIBLE) { wrap.style.maxHeight = 'none'; wrap.style.overflowY = 'hidden'; return; }
    wrap.style.overflowY = '';
    var h = table.tHead.offsetHeight;
    rows.slice(0, VISIBLE).forEach(function (r) { h += r.offsetHeight; });
    wrap.style.maxHeight = (h + 2) + 'px';
  }

  function norm(s) {
    return (s || '').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/đ/g, 'd');
  }
  function rowsOf() { return [].slice.call(tbody.querySelectorAll('tr:not(.lk-nores)')); }
  function cellValue(row, idx, type) {
    var cell = row.children[idx];
    var v = cell.getAttribute('data-v');
    if (v === null) v = cell.textContent.trim();
    return type === 'num' ? parseFloat(v) : norm(v);
  }

  /* Sắp xếp: bấm tiêu đề cột để đổi chiều */
  heads.forEach(function (th, idx) {
    var btn = th.querySelector('.lk-sort');
    if (!btn) return;
    var type = btn.getAttribute('data-type') || 'text';
    btn.addEventListener('click', function () {
      var dir = th.getAttribute('aria-sort') === 'ascending' ? 'descending' : 'ascending';
      heads.forEach(function (h) { h.setAttribute('aria-sort', 'none'); });
      th.setAttribute('aria-sort', dir);
      var mul = dir === 'ascending' ? 1 : -1;
      var rows = rowsOf();
      rows.sort(function (a, b) {
        var x = cellValue(a, idx, type), y = cellValue(b, idx, type);
        if (x < y) return -1 * mul;
        if (x > y) return 1 * mul;
        return 0;
      });
      var none = tbody.querySelector('.lk-nores');
      rows.forEach(function (r) { tbody.insertBefore(r, none); });
      wrap && (wrap.scrollTop = 0);
      fit();
    });
  });

  /* Tìm trong kết quả */
  var input = root.querySelector('[data-lk-search]');
  if (input) {
    var none = document.createElement('tr');
    none.className = 'lk-nores';
    none.hidden = true;
    none.innerHTML = '<td colspan="' + heads.length + '">Không tìm thấy học sinh phù hợp.</td>';
    tbody.appendChild(none);
    input.addEventListener('keydown', function (e) { if (e.key === 'Enter') e.preventDefault(); });
    input.addEventListener('input', function () {
      var q = norm(input.value.trim()), shown = 0;
      rowsOf().forEach(function (r) {
        var ok = !q || norm(r.getAttribute('data-search')).indexOf(q) !== -1;
        r.hidden = !ok;
        if (ok) shown++;
      });
      none.hidden = shown !== 0;
      if (wrap) wrap.scrollTop = 0;
      fit();
    });
  }

  /* Tải CSV các dòng đang hiện (có BOM để Excel đọc đúng tiếng Việt) */
  var csv = root.querySelector('[data-lk-csv]');
  if (csv) {
    csv.addEventListener('click', function () {
      function esc(t) { return '"' + String(t).replace(/\s+/g, ' ').trim().replace(/"/g, '""') + '"'; }
      var lines = [heads.map(function (h) { return esc(h.textContent); }).join(',')];
      rowsOf().forEach(function (r) {
        if (r.hidden) return;
        lines.push([].slice.call(r.children).map(function (c) {
          var chips = c.querySelectorAll('.lk-chip');
          if (chips.length > 1) return esc([].slice.call(chips).map(function (x) { return x.textContent.trim(); }).join('; '));
          return esc(c.textContent);
        }).join(','));
      });
      var blob = new Blob(['\ufeff' + lines.join('\r\n')], { type: 'text/csv;charset=utf-8' });
      var a = document.createElement('a');
      a.href = URL.createObjectURL(blob);
      a.download = 'tra-cuu-hoc-sinh.csv';
      document.body.appendChild(a);
      a.click();
      document.body.removeChild(a);
      setTimeout(function () { URL.revokeObjectURL(a.href); }, 1000);
    });
  }

  window.addEventListener('resize', fit);
  if (phone.addEventListener) phone.addEventListener('change', fit);
  if (document.fonts && document.fonts.ready) document.fonts.ready.then(fit);
  fit();
})();
