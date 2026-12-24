/* Bộ lọc tự gửi, đếm số, xếp môn, sắp xếp bảng so sánh lớp. */
(function () {
  document.querySelectorAll('[data-autosubmit]').forEach(function (el) {
    el.addEventListener('change', function () { el.form.submit(); });
  });

  if (!matchMedia('(prefers-reduced-motion: reduce)').matches) {
    document.querySelectorAll('[data-num]').forEach(function (el) {
      var end = parseInt(el.textContent, 10), start = null;
      requestAnimationFrame(function step(t) {
        start = start === null ? t : start;
        var p = Math.min(1, (t - start) / 600);
        el.textContent = Math.round(end * p);
        if (p < 1) requestAnimationFrame(step);
      });
    });
  }

  document.querySelectorAll('[data-sortable]').forEach(function (table) {
    var heads = Array.prototype.slice.call(table.tHead.rows[0].cells);
    heads.forEach(function (th, i) {
      th.querySelector('button').addEventListener('click', function () {
        var down = th.getAttribute('aria-sort') !== 'descending';
        heads.forEach(function (h) { h.removeAttribute('aria-sort'); });
        th.setAttribute('aria-sort', down ? 'descending' : 'ascending');
        var body = table.tBodies[0];
        Array.prototype.slice.call(body.rows).sort(function (a, b) {
          var x = a.cells[i].dataset.v, y = b.cells[i].dataset.v;
          return (down ? -1 : 1) * x.localeCompare(y, 'vi', { numeric: true });
        }).forEach(function (row) { body.appendChild(row); });
      });
    });
  });

  // Đổi cách xếp môn
  var seg = document.querySelector('[data-subsort]');
  var list = document.querySelector('.an-subjects');
  if (seg && list) {
    seg.hidden = false;
    seg.addEventListener('click', function (e) {
      var btn = e.target.closest('button');
      if (!btn) return;
      var key = btn.dataset.key;
      seg.querySelectorAll('button').forEach(function (b) { b.setAttribute('aria-pressed', String(b === btn)); });
      Array.prototype.slice.call(list.children).sort(function (a, b) {
        return key === 'avg' ? a.dataset.avg - b.dataset.avg : b.dataset.below - a.dataset.below;
      }).forEach(function (row) { list.appendChild(row); });
    });
  }

  // Ô chọn sắp xếp trên điện thoại
  var mob = document.querySelector('[data-mobsort]');
  var table = document.querySelector('[data-sortable]');
  if (mob && table) {
    mob.closest('label').hidden = false;
    mob.addEventListener('change', function () {
      var v = mob.value.split(':'), i = +v[0], dir = v[1] === 'asc' ? 1 : -1;
      var body = table.tBodies[0];
      Array.prototype.slice.call(body.rows).sort(function (a, b) {
        return dir * a.cells[i].dataset.v.localeCompare(b.cells[i].dataset.v, 'vi', { numeric: true });
      }).forEach(function (row) { body.appendChild(row); });
      Array.prototype.forEach.call(table.tHead.rows[0].cells, function (h) { h.removeAttribute('aria-sort'); });
    });
  }
})();
