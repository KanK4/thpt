// Trang Tổng quan giáo viên: đồng hồ, đếm số, báo tiết đang diễn ra, lọc lớp.
// Mọi thứ chỉ là phần thêm; tắt JavaScript thì trang vẫn đủ nội dung.
(function () {
  'use strict';

  var reduce = matchMedia('(prefers-reduced-motion: reduce)').matches;

  function pad(n) { return (n < 10 ? '0' : '') + n; }

  function minutes(text) {
    var parts = String(text || '').split(':');
    return parts.length === 2 ? parseInt(parts[0], 10) * 60 + parseInt(parts[1], 10) : NaN;
  }

  function clock() {
    var el = document.querySelector('[data-home-clock]');
    if (!el) return;
    function tick() {
      var now = new Date();
      var text = pad(now.getHours()) + ':' + pad(now.getMinutes());
      el.textContent = text;
      el.setAttribute('datetime', text);
      lessons(now);
    }
    tick();
    setInterval(tick, 15000);
  }

  // Tiết đang diễn ra và tiết sắp tới (chỉ tiết có giờ, không nghỉ, không giao dạy thay).
  function lessons(now) {
    var items = document.querySelectorAll('.tch-lesson[data-start]');
    if (!items.length) return;
    var current = now.getHours() * 60 + now.getMinutes();
    var nextFound = false;

    items.forEach(function (item) {
      var start = minutes(item.getAttribute('data-start'));
      var end = minutes(item.getAttribute('data-end'));
      var tag = item.querySelector('[data-live]');
      if (isNaN(start) || isNaN(end) || !tag) return;

      item.classList.remove('is-now', 'is-done');
      tag.classList.remove('is-next');
      tag.hidden = true;

      if (current >= start && current < end) {
        item.classList.add('is-now');
        tag.textContent = 'Đang diễn ra · còn ' + (end - current) + ' phút';
        tag.hidden = false;
      } else if (current >= end) {
        item.classList.add('is-done');
        tag.textContent = 'Đã kết thúc';
        tag.hidden = false;
      } else if (!nextFound) {
        nextFound = true;
        tag.classList.add('is-next');
        tag.textContent = 'Sắp tới · sau ' + (start - current) + ' phút';
        tag.hidden = false;
      }
    });
  }

  // Số ở ba thẻ đếm từ 0 lên giá trị thật. Giá trị thật đã có sẵn trong HTML.
  function counters() {
    if (reduce) return;
    document.querySelectorAll('[data-count]').forEach(function (el) {
      var target = parseInt(el.getAttribute('data-count'), 10);
      if (isNaN(target) || target < 1) return;
      var duration = 700;
      var begin = null;
      el.textContent = '0';
      function step(time) {
        if (begin === null) begin = time;
        var ratio = Math.min((time - begin) / duration, 1);
        var eased = 1 - Math.pow(1 - ratio, 3);
        el.textContent = String(Math.round(target * eased));
        if (ratio < 1) requestAnimationFrame(step);
      }
      requestAnimationFrame(step);
    });
  }

  // Nút lọc chỉ lớp có học sinh dưới 5,0.
  function filter() {
    var button = document.querySelector('[data-home-filter]');
    var grid = document.querySelector('[data-home-grid]');
    var empty = document.querySelector('[data-home-filter-empty]');
    if (!button || !grid) return;
    button.hidden = false;

    button.addEventListener('click', function () {
      var on = button.getAttribute('aria-pressed') !== 'true';
      button.setAttribute('aria-pressed', String(on));
      var shown = 0;
      grid.querySelectorAll('.tch-class').forEach(function (card) {
        var keep = !on || parseInt(card.getAttribute('data-below'), 10) > 0;
        card.hidden = !keep;
        if (keep) shown += 1;
      });
      if (empty) empty.hidden = shown > 0;
    });
  }

  document.addEventListener('DOMContentLoaded', function () {
    clock();
    counters();
    filter();
  });
})();
