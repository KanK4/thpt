// Học sinh + Phụ huynh: mở khối thêm, bấm cả dòng, chữ cái đầu, báo thay đổi chưa lưu.
(function () {
  'use strict';
  function each(sel, fn) { Array.prototype.forEach.call(document.querySelectorAll(sel), fn); }

  document.addEventListener('DOMContentLoaded', function () {
    function openAdd() {
      var box = document.querySelector('details#them');
      if (box && location.hash === '#them') box.open = true;
    }
    openAdd();
    window.addEventListener('hashchange', openAdd);
    each('a[href$="#them"]', function (a) {
      a.addEventListener('click', function () {
        var box = document.querySelector('details#them');
        if (box) box.open = true;
      });
    });

    each('[data-avatar]', function (el) {
      var words = el.textContent.trim().split(/\s+/);
      var av = document.createElement('span');
      av.className = 'adm-av';
      av.setAttribute('aria-hidden', 'true');
      av.textContent = words[words.length - 1].charAt(0).toUpperCase();
      el.parentNode.insertBefore(av, el);
    });

    each('tr[data-href]', function (tr) {
      tr.addEventListener('click', function (e) {
        if (e.target.closest('a,button,input,form') || String(getSelection())) return;
        location.href = tr.getAttribute('data-href');
      });
    });

    each('form[data-dirty]', function (form) {
      var note = form.querySelector('.adm-dirty');
      function check() {
        var changed = Array.prototype.some.call(form.elements, function (f) {
          if (f.tagName === 'SELECT') return Array.prototype.some.call(f.options, function (o) { return o.selected !== o.defaultSelected; });
          return f.type !== 'hidden' && f.value !== f.defaultValue;
        });
        note.textContent = changed ? 'Có thay đổi chưa lưu' : '';
      }
      form.addEventListener('input', check);
      form.addEventListener('change', check);
    });
  });
})();
