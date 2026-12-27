/* teacher-ui.js — hiệu ứng và căn khung cho toàn bộ trang Giáo viên.
   Chỉ là phần thêm: tắt JavaScript thì trang vẫn dùng đầy đủ. */
(function () {
  'use strict';

  var reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var root = document.documentElement;

  /* 1. Thẻ hiện dần: thẻ đang thấy thì chạy lần lượt, thẻ phía dưới chạy khi cuộn tới */
  function reveal() {
    if (reduce || !('IntersectionObserver' in window)) return;
    var items = document.querySelectorAll('#main .tch-card, #main .tch-sheet-header-card, #main .tch-hero-banner, #main .prg-stats > div, #main .ds-card');
    var order = 0;
    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (en) {
        if (!en.isIntersecting) return;
        var el = en.target;
        io.unobserve(el);
        el.style.setProperty('--tu-d', Math.min(order++, 6) * 60 + 'ms');
        el.classList.remove('tu-wait');
        el.classList.add('tu-reveal');
        el.addEventListener('animationend', function done(e) {
          if (e.target !== el) return;
          el.classList.remove('tu-reveal');
          el.removeEventListener('animationend', done);
        });
        setTimeout(function () { order = 0; }, 80);
      });
    }, { rootMargin: '0px 0px -20px 0px' });
    items.forEach(function (el) {
      if (el.parentElement.closest('.tch-card') || el.classList.contains('hr-reveal')) return;
      el.classList.add('tu-wait');
      io.observe(el);
    });
  }

  /* 2. Gợn sóng khi bấm nút */
  document.addEventListener('pointerdown', function (e) {
    if (reduce || !e.target.closest) return;
    var btn = e.target.closest('.btn, .hr-action, .tch-act, .cdt-bulk-btn');
    if (!btn || btn.disabled) return;
    var box = btn.getBoundingClientRect();
    var size = Math.max(box.width, box.height);
    var dot = document.createElement('span');
    dot.className = 'tu-ripple';
    dot.setAttribute('aria-hidden', 'true');
    dot.style.width = dot.style.height = size + 'px';
    dot.style.left = e.clientX - box.left - size / 2 + 'px';
    dot.style.top = e.clientY - box.top - size / 2 + 'px';
    btn.appendChild(dot);
    setTimeout(function () { dot.remove(); }, 600);
  });

  /* 3. Nút lên đầu trang */
  function backToTop() {
    var btn = document.createElement('button');
    btn.type = 'button';
    btn.className = 'tu-top';
    btn.setAttribute('aria-label', 'Lên đầu trang');
    btn.innerHTML = '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 19V5M5 12l7-7 7 7"/></svg>';
    btn.addEventListener('click', function () { window.scrollTo({ top: 0, behavior: reduce ? 'auto' : 'smooth' }); });
    document.body.appendChild(btn);
    var on = function () { btn.classList.toggle('is-on', window.scrollY > window.innerHeight * 0.8); };
    window.addEventListener('scroll', on, { passive: true });
    on();
  }

  /* 4. Mép mờ cho thanh chức năng cuộn ngang */
  function fades() {
    var nav = document.querySelector('[data-hr-tabs]');
    if (!nav) return;
    var paint = function () {
      var max = nav.scrollWidth - nav.clientWidth;
      nav.classList.toggle('tu-more-l', max > 4 && nav.scrollLeft > 4);
      nav.classList.toggle('tu-more-r', max > 4 && nav.scrollLeft < max - 4);
    };
    nav.addEventListener('scroll', paint, { passive: true });
    window.addEventListener('resize', paint);
    setTimeout(paint, 60);
  }

  /* 5. Lịch dạy trên điện thoại: chọn từng ngày thay vì kéo ngang */
  function days() {
    var table = document.querySelector('.tch-sch-table');
    if (!table) return;
    var heads = [].slice.call(table.querySelectorAll('thead th')).slice(1);
    if (heads.length < 2) return;
    var bar = document.createElement('div');
    bar.className = 'tu-days';
    bar.setAttribute('role', 'group');
    bar.setAttribute('aria-label', 'Chọn ngày trong tuần');
    var mq = window.matchMedia('(max-width: 575.98px)');
    var picked = -1;

    function show(index) {
      picked = index;
      table.classList.toggle('tu-oneday', mq.matches);
      [].forEach.call(table.rows, function (row) {
        [].forEach.call(row.cells, function (cell, i) {
          if (i > 0) cell.classList.toggle('tu-off', i - 1 !== index);
        });
      });
      [].forEach.call(bar.children, function (b, i) { b.setAttribute('aria-pressed', String(i === index)); });
    }

    var first = -1, today = -1;
    heads.forEach(function (th, i) {
      var text = (th.querySelector('.tch-sch-dow') || th).textContent.trim().split(',');
      var has = [].some.call(table.tBodies[0].rows, function (r) { return r.cells[i + 1] && r.cells[i + 1].querySelector('.tch-slot'); });
      var b = document.createElement('button');
      b.type = 'button';
      b.textContent = text[0].replace('Thứ ', 'T.').trim();
      var small = document.createElement('small');
      small.textContent = (text[1] || '').trim();
      b.appendChild(small);
      if (has) { b.className = 'has-lesson'; if (first < 0) first = i; }
      if (th.classList.contains('is-today')) today = i;
      b.addEventListener('click', function () { show(i); });
      bar.appendChild(b);
    });
    var wrap = document.querySelector('[data-sch-wrap]');
    wrap.parentNode.insertBefore(bar, wrap);
    show(today >= 0 ? today : Math.max(first, 0));
    mq.addEventListener('change', function () { show(picked); });
  }

  /* 6. Trang chỉ dư một chút (thanh cuộn ngắn) thì thu khoảng trống cho vừa màn hình */
  function fitPage() {
    var LIMIT = 130;
    var over = function () { return root.scrollHeight - window.innerHeight; };
    var timer, lastW = 0, lastH = 0;
    function run() {
      root.classList.remove('tu-tight', 'tu-tighter');
      var extra = over();
      if (extra <= 0 || extra > LIMIT) return;
      root.classList.add('tu-tight');
      if (over() > 0) root.classList.add('tu-tighter');
      if (over() > 0) root.classList.remove('tu-tight', 'tu-tighter'); // không vừa được thì giữ nguyên cho dễ đọc
    }
    window.addEventListener('resize', function () {
      if (window.innerWidth === lastW && window.innerHeight === lastH) return;
      lastW = window.innerWidth; lastH = window.innerHeight;
      clearTimeout(timer);
      timer = setTimeout(run, 150);
    });
    window.addEventListener('load', function () { setTimeout(run, 120); });
    if (document.fonts && document.fonts.ready) document.fonts.ready.then(function () { setTimeout(run, 200); });
  }

  function start() {
    reveal();
    backToTop();
    fades();
    days();
    fitPage();
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start);
  else start();
})();
