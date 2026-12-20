/* Trang tiến độ nhập điểm: số đếm lên và thanh tiến độ chạy ra khi mở trang */
(function () {
  'use strict';
  var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  if (reduce) return;

  document.querySelectorAll('[data-count]').forEach(function (el) {
    var target = parseInt(el.textContent.replace(/\D/g, ''), 10);
    if (!isFinite(target) || target <= 0) return;
    var start = null, dur = 700;
    function step(ts) {
      if (start === null) start = ts;
      var p = Math.min(1, (ts - start) / dur);
      el.textContent = Math.round(target * (1 - Math.pow(1 - p, 3)));
      if (p < 1) requestAnimationFrame(step); else el.textContent = target;
    }
    el.textContent = '0';
    requestAnimationFrame(step);
  });

  var segs = [].slice.call(document.querySelectorAll('.prg-seg[data-w]'));
  segs.forEach(function (s) { s.style.width = '0%'; });
  requestAnimationFrame(function () {
    requestAnimationFrame(function () {
      segs.forEach(function (s) { s.style.width = s.getAttribute('data-w') + '%'; });
    });
  });
})();
