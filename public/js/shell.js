// Thanh bên dùng chung (quản trị, học sinh / phụ huynh): ngăn kéo trên điện thoại/iPad, nút thu gọn trên máy tính.
(function () {
  'use strict';

  document.documentElement.classList.remove('no-js');

  function $(sel, ctx) { return (ctx || document).querySelector(sel); }
  function $$(sel, ctx) { return Array.prototype.slice.call((ctx || document).querySelectorAll(sel)); }

  document.addEventListener('DOMContentLoaded', navScroll);

  // Thanh bên (Việc 3): ngăn kéo trên điện thoại/iPad, nút thu gọn trên máy tính (nhớ lựa chọn)
  function navScroll() {
    var shell = $('#adm-shell');
    if (!shell) return;
    var scrim = $('.adm-scrim', shell);
    var openBtn = $('[data-nav-open]', shell);
    var side = $('#adm-side');
    var desktop = matchMedia('(min-width: 1100px)');

    var current = $('.adm-nav [aria-current="page"]');
    var nav = $('.adm-nav', side);
    if (current && nav) {
      nav.scrollTop = Math.max(0, current.offsetTop - nav.clientHeight / 2);
    }

    function setOpen(open) {
      shell.classList.toggle('nav-open', open);
      if (openBtn) openBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
      document.body.style.overflow = open ? 'hidden' : '';
      if (scrim) {
        if (open) {
          scrim.hidden = false;
          requestAnimationFrame(function () { scrim.classList.add('is-open'); });
        } else {
          scrim.classList.remove('is-open');
          setTimeout(function () { if (!shell.classList.contains('nav-open')) scrim.hidden = true; }, 260);
        }
      }
      if (open && current) current.focus({ preventScroll: true });
    }

    $$('[data-nav-open]', shell).forEach(function (b) { b.addEventListener('click', function () { setOpen(true); }); });
    $$('[data-nav-close]', shell).forEach(function (b) { b.addEventListener('click', function () { setOpen(false); }); });
    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && shell.classList.contains('nav-open')) { setOpen(false); if (openBtn) openBtn.focus(); }
    });
    $$('.adm-nav-link', shell).forEach(function (a) {
      a.addEventListener('click', function () { if (!desktop.matches) setOpen(false); });
    });
    var onChange = function () { if (desktop.matches) setOpen(false); };
    if (desktop.addEventListener) desktop.addEventListener('change', onChange);

    // Vuốt sang trái để đóng ngăn kéo (cảm ứng)
    var x0 = null;
    side.addEventListener('touchstart', function (e) { x0 = e.touches[0].clientX; }, { passive: true });
    side.addEventListener('touchend', function (e) {
      if (x0 !== null && x0 - e.changedTouches[0].clientX > 70) setOpen(false);
      x0 = null;
    }, { passive: true });

    // Thu gọn trên máy tính
    var btn = $('#adm-collapse');
    var KEY = 'adm.side.collapsed';
    function collapsed(on) {
      shell.classList.toggle('is-collapsed', on);
      if (btn) {
        btn.setAttribute('aria-pressed', on ? 'true' : 'false');
        var t = $('span', btn);
        if (t) t.textContent = on ? 'Mở rộng menu' : 'Thu gọn menu';
      }
    }
    try { collapsed(localStorage.getItem(KEY) === '1'); } catch (e) { collapsed(false); }
    if (btn) btn.addEventListener('click', function () {
      var on = !shell.classList.contains('is-collapsed');
      collapsed(on);
      try { localStorage.setItem(KEY, on ? '1' : '0'); } catch (e) { /* bỏ qua */ }
    });
  }
})();
