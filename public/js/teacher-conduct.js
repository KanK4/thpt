/* Trang đánh giá rèn luyện: đếm trực tiếp, tô màu mức, đặt nhanh, tìm học sinh, nhắc khi chưa lưu */
(function () {
  'use strict';
  var root = document.querySelector('[data-cdt]');
  if (!root) return;
  var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var total = parseInt(root.getAttribute('data-total'), 10) || 0;
  var selects = [].slice.call(root.querySelectorAll('[data-cdt-select]'));
  var form = selects.length ? selects[0].form : null;
  var dirtyEl = root.querySelector('[data-cdt-dirty]');
  var submitting = false;

  function norm(s) {
    return (s || '').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/đ/g, 'd');
  }

  function bump(el) {
    if (reduce || !el) return;
    var pill = el.closest('.cdt-pill');
    if (!pill) return;
    pill.classList.add('is-bump');
    setTimeout(function () { pill.classList.remove('is-bump'); }, 220);
  }

  function refresh() {
    var counts = { tot: 0, kha: 0, dat: 0, chua_dat: 0 };
    var rated = 0, dirty = false;
    selects.forEach(function (sel) {
      sel.setAttribute('data-level', sel.value);
      if (sel.value && counts.hasOwnProperty(sel.value)) { counts[sel.value]++; rated++; }
      if (sel.value !== sel.getAttribute('data-initial')) dirty = true;
    });
    Object.keys(counts).forEach(function (k) {
      var el = root.querySelector('[data-cdt-count="' + k + '"]');
      if (el && el.textContent !== String(counts[k])) { el.textContent = counts[k]; bump(el); }
    });
    var r = root.querySelector('[data-cdt-rated]');
    if (r) r.textContent = rated;
    var bar = root.querySelector('[data-cdt-bar]');
    if (bar) bar.style.width = (total > 0 ? Math.round(rated / total * 100) : 0) + '%';
    var pg = root.querySelector('[data-cdt-progress]');
    if (pg) pg.setAttribute('aria-valuenow', rated);
    if (dirtyEl) dirtyEl.hidden = !dirty;
    return dirty;
  }

  if (selects.length) {
    selects.forEach(function (sel) { sel.addEventListener('change', refresh); });
    root.querySelectorAll('[data-cdt-bulk]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var level = btn.getAttribute('data-cdt-bulk');
        selects.forEach(function (sel) {
          var row = sel.closest('tr');
          if (!sel.value && row && !row.hidden) sel.value = level;
        });
        refresh();
      });
    });
    if (form) form.addEventListener('submit', function () { submitting = true; });
    window.addEventListener('beforeunload', function (e) {
      if (submitting) return;
      if (refresh()) { e.preventDefault(); e.returnValue = ''; }
    });
    refresh();
  }

  /* Tìm học sinh */
  var input = root.querySelector('[data-cdt-search]');
  var rows = [].slice.call(root.querySelectorAll('.cdt-table tbody tr'));
  if (input && rows.length) {
    var tbody = rows[0].parentNode;
    var cols = root.querySelectorAll('.cdt-table thead th').length || 1;
    var none = document.createElement('tr');
    none.className = 'cdt-nores';
    none.hidden = true;
    none.innerHTML = '<td colspan="' + cols + '">Không tìm thấy học sinh phù hợp.</td>';
    tbody.appendChild(none);
    input.addEventListener('keydown', function (e) { if (e.key === 'Enter') e.preventDefault(); });
    input.addEventListener('input', function () {
      var q = norm(input.value.trim()), shown = 0;
      rows.forEach(function (r) {
        var ok = !q || norm(r.getAttribute('data-search')).indexOf(q) !== -1;
        r.hidden = !ok;
        if (ok) shown++;
      });
      none.hidden = shown !== 0;
    });
  }

  /* Thanh tiến độ chạy ra khi mở trang */
  var bar0 = root.querySelector('[data-cdt-bar]');
  if (bar0 && !reduce) {
    var w = bar0.getAttribute('data-w');
    bar0.style.width = '0%';
    requestAnimationFrame(function () { requestAnimationFrame(function () { bar0.style.width = w + '%'; }); });
  }
})();
