// Trang Lịch dạy của giáo viên: bảng cuộn vừa màn hình, hàng tiết đang diễn ra,
// nút hiện thêm tiết trống. Tắt JavaScript thì trang vẫn đủ nội dung (các tiết trống cuối ngày là hàng rỗng).
(function () {
  'use strict';

  var fitQuery = matchMedia('(min-width: 992px) and (min-height: 560px)');

  function minutes(text) {
    var parts = String(text || '').split(':');
    return parts.length === 2 ? parseInt(parts[0], 10) * 60 + parseInt(parts[1], 10) : NaN;
  }

  document.addEventListener('DOMContentLoaded', function () {
    var scroll = document.querySelector('[data-sch-scroll]');
    if (!scroll) return;

    var wrap = document.querySelector('[data-sch-wrap]');
    var toggle = document.querySelector('[data-sch-toggle]');
    var late = scroll.querySelectorAll('tr[data-sch-late]');
    var rows = scroll.querySelectorAll('tbody tr');
    var hasToday = !!scroll.querySelector('[data-sch-today]');

    function update() {
      var more = scroll.scrollHeight - scroll.clientHeight - scroll.scrollTop > 4;
      wrap.classList.toggle('has-more', more);
    }

    function fit() {
      if (!fitQuery.matches) {
        scroll.style.maxHeight = '';
        update();
        return;
      }
      var hint = document.querySelector('.tch-sch-hint');
      var below = hint ? hint.offsetHeight : 0;
      var top = scroll.getBoundingClientRect().top + window.scrollY;
      var room = window.innerHeight - top - below - 30;
      scroll.style.maxHeight = Math.max(room, 260) + 'px';
      update();
    }

    // Tô hàng tiết đang diễn ra khi đang xem tuần có hôm nay.
    function mark() {
      if (!hasToday) return;
      var now = new Date();
      var current = now.getHours() * 60 + now.getMinutes();
      rows.forEach(function (row) {
        var start = minutes(row.getAttribute('data-start'));
        var end = minutes(row.getAttribute('data-end'));
        row.classList.toggle('is-now', !isNaN(start) && !isNaN(end) && current >= start && current < end);
      });
    }

    if (toggle && late.length) {
      toggle.hidden = false;
      toggle.addEventListener('click', function () {
        var open = toggle.getAttribute('aria-expanded') !== 'true';
        toggle.setAttribute('aria-expanded', String(open));
        toggle.textContent = open ? 'Ẩn tiết trống' : 'Hiện thêm ' + late.length + ' tiết trống';
        late.forEach(function (row) { row.hidden = !open; });
        fit();
      });
    }

    scroll.addEventListener('scroll', update, { passive: true });
    window.addEventListener('resize', fit);
    if (fitQuery.addEventListener) fitQuery.addEventListener('change', fit);
    if (document.fonts && document.fonts.ready) document.fonts.ready.then(fit);
    mark();
    setInterval(mark, 30000);
    fit();
  });
})();
