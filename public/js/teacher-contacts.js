/* Trang liên lạc phụ huynh: tìm nhanh, lọc theo tình trạng, khung bảng cao bằng 10 học sinh */
(function () {
  'use strict';
  var root = document.querySelector('[data-ct]');
  if (!root) return;
  var table = root.querySelector('[data-ct-table]');
  var wrap = root.querySelector('.ct-tablewrap');
  if (!table || !wrap) return;
  var tbody = table.tBodies[0];
  var rows = [].slice.call(tbody.querySelectorAll('tr'));
  var cols = table.querySelectorAll('thead th').length || 1;
  var VISIBLE = 10;
  var phone = window.matchMedia('(max-width: 575.98px)');
  var status = 'all', query = '';

  function norm(s) {
    return (s || '').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/đ/g, 'd');
  }

  var none = document.createElement('tr');
  none.className = 'ct-nores';
  none.hidden = true;
  none.innerHTML = '<td colspan="' + cols + '">Không tìm thấy học sinh phù hợp.</td>';
  tbody.appendChild(none);

  function fit() {
    if (phone.matches) { wrap.style.maxHeight = ''; wrap.style.overflowY = ''; return; }
    var vis = rows.filter(function (r) { return !r.hidden; });
    if (vis.length <= VISIBLE) { wrap.style.maxHeight = 'none'; wrap.style.overflowY = 'hidden'; return; }
    wrap.style.overflowY = '';
    var h = table.tHead.offsetHeight;
    vis.slice(0, VISIBLE).forEach(function (r) { h += r.offsetHeight; });
    wrap.style.maxHeight = (h + 2) + 'px';
  }

  function apply() {
    var shown = 0;
    rows.forEach(function (r) {
      var ok = (status === 'all' || r.getAttribute('data-status') === status) &&
               (!query || norm(r.getAttribute('data-search')).indexOf(query) !== -1);
      r.hidden = !ok;
      if (ok) shown++;
    });
    none.hidden = shown !== 0;
    wrap.scrollTop = 0;
    fit();
  }

  var input = root.querySelector('[data-ct-search]');
  if (input) {
    input.addEventListener('keydown', function (e) { if (e.key === 'Enter') e.preventDefault(); });
    input.addEventListener('input', function () { query = norm(input.value.trim()); apply(); });
  }

  var tabs = [].slice.call(root.querySelectorAll('[data-ct-filter]'));
  tabs.forEach(function (tab) {
    tab.addEventListener('click', function () {
      status = tab.getAttribute('data-ct-filter');
      tabs.forEach(function (t) {
        var on = t === tab;
        t.classList.toggle('is-on', on);
        t.setAttribute('aria-pressed', on ? 'true' : 'false');
      });
      apply();
    });
  });

  window.addEventListener('resize', fit);
  if (phone.addEventListener) phone.addEventListener('change', fit);
  if (document.fonts && document.fonts.ready) document.fonts.ready.then(fit);
  fit();
})();
