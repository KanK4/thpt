/* Trang lớp chủ nhiệm: bảng dài chỉ hiện 8 dòng đầu, bấm để xem tất cả */
(function () {
  'use strict';
  var LIMIT = 8;
  document.querySelectorAll('[data-hr-more]').forEach(function (wrap) {
    var rows = [].slice.call(wrap.querySelectorAll('tbody tr'));
    if (rows.length <= LIMIT + 2) return;
    var extra = rows.slice(LIMIT);
    extra.forEach(function (r) { r.hidden = true; });
    var btn = document.createElement('button');
    btn.type = 'button';
    btn.className = 'hr-more';
    btn.setAttribute('aria-expanded', 'false');
    function label(open) { btn.textContent = open ? 'Thu gọn' : 'Xem tất cả ' + rows.length + ' em'; }
    label(false);
    btn.addEventListener('click', function () {
      var open = btn.getAttribute('aria-expanded') !== 'true';
      extra.forEach(function (r) { r.hidden = !open; });
      btn.setAttribute('aria-expanded', open ? 'true' : 'false');
      label(open);
    });
    wrap.parentNode.insertBefore(btn, wrap.nextSibling);
  });
})();
