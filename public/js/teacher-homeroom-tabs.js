/* Thanh chuyển trang lớp chủ nhiệm: trên điện thoại/iPad thanh cuộn ngang, tự đưa tab đang mở vào giữa */
(function () {
  'use strict';
  var nav = document.querySelector('[data-hr-tabs]');
  if (!nav) return;
  var cur = nav.querySelector('[aria-current="page"]');
  if (!cur || nav.scrollWidth <= nav.clientWidth) return;
  nav.scrollLeft = cur.offsetLeft - (nav.clientWidth - cur.offsetWidth) / 2;
})();
