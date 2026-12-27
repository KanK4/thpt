// Trang Gửi thông báo của giáo viên: khung vừa màn hình, bộ đếm ký tự, dòng tóm tắt số người nhận,
// khóa nút khi đang gửi. Tắt JavaScript thì trang cuộn bình thường và form vẫn gửi được.
(function () {
  'use strict';

  var fitQuery = matchMedia('(min-width: 992px) and (min-height: 600px)');

  document.addEventListener('DOMContentLoaded', function () {
    initFit();
    initForm();
  });

  // Mọi phần tử có data-fit-viewport cao đúng phần màn hình còn lại (không thấp hơn 28rem).
  function initFit() {
    var boxes = document.querySelectorAll('[data-fit-viewport]');
    if (!boxes.length) return;

    function fit() {
      boxes.forEach(function (box) {
        if (!fitQuery.matches) {
          box.style.height = '';
          box.classList.remove('is-fit');
          return;
        }
        box.classList.remove('is-compact');
        var top = box.getBoundingClientRect().top + window.scrollY;
        box.style.height = Math.max(window.innerHeight - top - 24, 448) + 'px';
        box.classList.add('is-fit');

        // Khung thấp: thu gọn trước; vẫn không đủ chỗ thì để trang cuộn bình thường, không đè chữ.
        var body = box.querySelector('.hra-body');
        if (!body) return;
        var clipped = function () {
          var card = body.closest('.hra-card');
          return body.scrollHeight > body.clientHeight + 2 || card.scrollHeight > card.clientHeight + 2;
        };
        if (clipped()) box.classList.add('is-compact');
        if (clipped()) {
          box.style.height = '';
          box.classList.remove('is-fit', 'is-compact');
        }
      });
    }

    window.addEventListener('resize', fit);
    if (fitQuery.addEventListener) fitQuery.addEventListener('change', fit);
    if (document.fonts && document.fonts.ready) document.fonts.ready.then(fit);
    fit();
  }

  function initForm() {
    var form = document.querySelector('[data-ann-form]');
    if (!form) return;

    var body = form.querySelector('#an-body');
    var count = form.querySelector('[data-ann-count]');
    var summary = form.querySelector('[data-ann-summary]');
    var button = form.querySelector('[data-ann-submit]');
    var radios = form.querySelectorAll('input[name="audience"]');

    if (body && count) {
      var max = parseInt(body.getAttribute('maxlength'), 10) || 2000;
      var paint = function () {
        count.textContent = body.value.length + '/' + max;
        count.classList.toggle('is-near', body.value.length >= max * 0.9);
      };
      count.hidden = false;
      body.addEventListener('input', paint);
      paint();
    }

    function say() {
      if (!summary) return;
      var picked = form.querySelector('input[name="audience"]:checked');
      summary.textContent = picked ? 'Sẽ gửi tới ' + picked.getAttribute('data-count') + ' tài khoản' : '';
    }
    radios.forEach(function (radio) { radio.addEventListener('change', say); });
    say();

    var sent = false;
    form.addEventListener('submit', function (event) {
      if (sent) {
        event.preventDefault();
        return;
      }
      if (!form.checkValidity()) return;
      sent = true;
      if (button) {
        button.setAttribute('aria-disabled', 'true');
        button.classList.add('is-busy');
        button.textContent = 'Đang gửi…';
      }
    });
    window.addEventListener('pageshow', function (event) {
      if (!event.persisted || !sent) return;
      sent = false;
      if (button) {
        button.removeAttribute('aria-disabled');
        button.classList.remove('is-busy');
        button.textContent = 'Gửi thông báo';
      }
    });
  }
})();
