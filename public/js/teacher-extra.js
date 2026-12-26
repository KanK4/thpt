// Tìm trong bảng, sắp xếp cột, tô điểm dưới 5,0, dạng thẻ trên điện thoại.
(function () {
  'use strict';
  var all = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };
  var plain = function (s) { return s.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/đ/g, 'd'); };
  var num = function (s) { s = s.trim().replace(',', '.'); return /^\d+(\.\d+)?$/.test(s) ? +s : null; };

  all('.hr-matrix td, .rc-sheet td').forEach(function (c) { var n = num(c.textContent); if (n !== null && n < 5) c.classList.add('tx-low'); });

  var table = document.querySelector('.hr-matrix table, .hist-table, [aria-labelledby="h-contacts"] table');
  if (!table || !table.tBodies[0]) return;
  var body = table.tBodies[0], rows = all('tr', body), heads = all('thead tr:last-child th', table);

  if (table.closest('[aria-labelledby="h-contacts"]')) {
    table.classList.add('tx-cards');
    rows.forEach(function (tr) { all('td', tr).forEach(function (td) { td.dataset.label = (heads[td.cellIndex] || {}).textContent || ''; }); });
  }

  var tools = document.createElement('div'), find = document.createElement('input'), count = document.createElement('small');
  tools.className = 'tx-tools'; find.className = 'form-control'; find.type = 'search';
  find.placeholder = table.classList.contains('hist-table') ? 'Tìm trong trang này' : 'Tìm học sinh';
  find.setAttribute('aria-label', find.placeholder); count.setAttribute('aria-live', 'polite');
  tools.append(find, count);
  var wrap = table.parentNode; wrap.parentNode.insertBefore(tools, wrap);
  find.oninput = function () {
    var q = plain(find.value.trim()), n = 0;
    rows.forEach(function (tr) { var ok = plain(tr.textContent).indexOf(q) >= 0; tr.classList.toggle('tx-off', !ok); n += ok; });
    count.textContent = q ? 'Thấy ' + n + '/' + rows.length + ' dòng' : '';
  };

  // Chỉ bảng điểm mới sắp xếp; hàng tiêu đề phải khớp số cột.
  if (!table.closest('.hr-matrix') || !rows.length || heads.length !== rows[0].cells.length) return;
  heads.forEach(function (th, i) {
    th.classList.add('tx-sort'); th.tabIndex = 0;
    function sort() {
      var up = th.getAttribute('aria-sort') !== 'ascending';
      heads.forEach(function (h) { h.removeAttribute('aria-sort'); });
      th.setAttribute('aria-sort', up ? 'ascending' : 'descending');
      rows.slice().sort(function (a, b) {
        var x = a.cells[i].textContent.trim(), y = b.cells[i].textContent.trim(), m = num(x), n = num(y);
        if (i > 0 && (m === null || n === null) && (m !== null || n !== null)) return m === null ? 1 : -1; // ô trống xuống cuối
        var r = m !== null && n !== null ? m - n : x.localeCompare(y, 'vi');
        return up ? r : -r;
      }).forEach(function (tr) { body.appendChild(tr); });
    }
    th.onclick = sort;
    th.onkeydown = function (e) { if (e.key === 'Enter') sort(); };
  });
})();
