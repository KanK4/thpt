// Trang Kết quả và nhận xét: hiệu ứng số, vòng điểm, thanh điểm, lọc môn, "Xem thêm".
// Không có JS thì trang vẫn hiện đủ nội dung.
(function () {
  'use strict';
  var root = document.querySelector('.rx');
  if (!root) return;
  var calm = matchMedia('(prefers-reduced-motion: reduce)').matches;
  var each = function (sel, fn) { Array.prototype.forEach.call(root.querySelectorAll(sel), fn); };

  if (!calm) {
    // Vòng điểm và thanh điểm chạy từ 0 đến giá trị máy chủ đã đặt.
    each('.rx-arc, .rx-meter i', function (el) {
      var prop = el.classList.contains('rx-arc') ? 'strokeDashoffset' : 'width';
      var end = el.style[prop];
      el.style[prop] = prop === 'width' ? '0%' : '100';
      el.getBoundingClientRect();
      requestAnimationFrame(function () { el.style[prop] = end; });
    });
    each('[data-count]', function (el) {
      var end = parseFloat(el.dataset.count);
      var digits = (el.dataset.count.split('.')[1] || '').length;
      var finalText = el.textContent;
      var start = null;
      requestAnimationFrame(function step(now) {
        start = start || now;
        var p = Math.min(1, (now - start) / 1200);
        el.textContent = p < 1 ? (end * (1 - Math.pow(1 - p, 3))).toFixed(digits).replace('.', ',') : finalText;
        if (p < 1) requestAnimationFrame(step);
      });
    });
  }

  // Nhận xét dài: thu gọn 3 dòng, có nút mở rộng.
  function clamp() {
    each('.rx-comment', function (p) {
      if (p.dataset.done || !p.offsetParent) return;
      p.classList.add('is-clamp');
      if (p.scrollHeight <= p.clientHeight + 1) { p.classList.remove('is-clamp'); return; }
      p.dataset.done = '1';
      var btn = document.createElement('button');
      btn.type = 'button';
      btn.className = 'rx-more';
      btn.textContent = 'Xem thêm';
      btn.setAttribute('aria-expanded', 'false');
      btn.addEventListener('click', function () {
        var open = !p.classList.toggle('is-clamp');
        btn.textContent = open ? 'Thu gọn' : 'Xem thêm';
        btn.setAttribute('aria-expanded', String(open));
      });
      p.after(btn);
    });
  }
  (document.fonts ? document.fonts.ready : Promise.resolve()).then(clamp);
  addEventListener('resize', clamp);

  var tools = root.querySelector('[data-rx-tools]');
  if (!tools) return;
  tools.hidden = false;
  var search = root.querySelector('[data-rx-search]');
  var filter = 'all';
  // Bỏ dấu để gõ "toan" vẫn tìm thấy "Toán".
  var plain = function (s) {
    return s.normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/[đĐ]/g, 'd').toLowerCase();
  };
  function apply() {
    var q = plain(search.value.trim());
    var shown = 0;
    each('.rx-card', function (card) {
      var ok = (filter === 'all' || card.dataset[filter] === '1') && plain(card.dataset.find).indexOf(q) !== -1;
      card.hidden = !ok;
      card.classList.remove('is-in');
      if (ok) { card.getBoundingClientRect(); card.classList.add('is-in'); shown++; }
    });
    root.querySelector('[data-rx-nomatch]').hidden = shown > 0;
    clamp();
  }
  each('[data-filter]', function (btn) {
    btn.addEventListener('click', function () {
      filter = btn.dataset.filter;
      each('[data-filter]', function (b) { b.setAttribute('aria-pressed', String(b === btn)); });
      apply();
    });
  });
  search.addEventListener('input', apply);
})();
