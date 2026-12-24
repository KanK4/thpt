/* Bộ lọc tự gửi, đếm số, sắp xếp bảng so sánh lớp. */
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
})();
