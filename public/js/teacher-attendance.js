/* Trang điểm danh (tiết + lớp chủ nhiệm): bấm chọn nhanh trạng thái, đếm tổng, Ctrl+S, cảnh báo chưa lưu */
(function () {
  'use strict';
  var root = document.querySelector('[data-att]');
  if (!root) return;
  var form = root.querySelector('form');
  var items = [].slice.call(root.querySelectorAll('[data-att-item]'));
  var sums = {};
  [].slice.call(root.querySelectorAll('[data-att-sum]')).forEach(function (el) { sums[el.getAttribute('data-att-sum')] = el; });
  var dirty = false, submitting = false;

  function recount() {
    var c = { '': 0 };
    items.forEach(function (it) {
      var v = it.getAttribute('data-status') || '';
      c[v] = (c[v] || 0) + 1;
    });
    Object.keys(sums).forEach(function (k) { sums[k].textContent = c[k] || 0; });
  }

  function setStatus(it, v, fromUser) {
    it.setAttribute('data-status', v);
    var sel = it.querySelector('.att-select');
    if (sel) sel.value = v;
    [].slice.call(it.querySelectorAll('.att-chip')).forEach(function (b) {
      b.setAttribute('aria-pressed', b.getAttribute('data-value') === v ? 'true' : 'false');
    });
    if (fromUser) dirty = true;
  }

  items.forEach(function (it) {
    [].slice.call(it.querySelectorAll('.att-chip')).forEach(function (b) {
      b.addEventListener('click', function () {
        setStatus(it, b.getAttribute('data-value'), true);
        recount();
        if (b.getAttribute('data-value') !== '') {
          var n = it.querySelector('.att-note');
          if (n && !n.value) n.focus();
        }
      });
    });
    var n = it.querySelector('.att-note');
    if (n) n.addEventListener('input', function () { dirty = true; });
  });
  recount();

  var all = root.querySelector('[data-att-allpresent]');
  if (all) all.addEventListener('click', function () {
    items.forEach(function (it) { setStatus(it, '', true); });
    recount();
  });

  if (!form) return;
  document.addEventListener('keydown', function (e) {
    if ((e.ctrlKey || e.metaKey) && (e.key === 's' || e.key === 'S')) {
      e.preventDefault();
      if (typeof form.requestSubmit === 'function') form.requestSubmit(); else form.submit();
    }
  });
  form.addEventListener('submit', function () {
    submitting = true;
    setTimeout(function () { form.querySelectorAll('button[type="submit"]').forEach(function (b) { b.disabled = true; }); }, 0);
  });
  window.addEventListener('beforeunload', function (e) {
    if (dirty && !submitting) { e.preventDefault(); e.returnValue = ''; }
  });
  window.addEventListener('pageshow', function () {
    form.querySelectorAll('button[type="submit"]').forEach(function (b) { b.disabled = false; });
    submitting = false;
  });
})();
