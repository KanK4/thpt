// Độ mạnh mật khẩu (4 mức) và điều kiện. Tắt JS form vẫn gửi được, máy chủ vẫn kiểm tra.
(function () {
  'use strict';
  var box = document.querySelector('[data-pwx]');
  if (!box) return;
  var get = function (s) { return box.querySelector(s); };
  var current = get('#current_password'), next = get('#password'), again = get('#password_confirmation');
  var meter = get('.pwx-meter'), level = get('.pwx-level'), min = Number(box.dataset.min) || 8;
  var mark = function (rule, ok) { get('[data-rule="' + rule + '"]').classList.toggle('is-ok', ok); };
  function check() {
    var v = next.value, score = 0;
    if (v) {
      score = 1;
      if (v.length >= min) {
        score += /[a-z]/.test(v) && /[A-Z]/.test(v) ? 1 : 0;
        score += /\d/.test(v) && /[^A-Za-z0-9]/.test(v) ? 1 : 0;
        score += v.length >= min + 4 ? 1 : 0;
      }
    }
    meter.dataset.level = score;
    level.textContent = ['', 'Độ mạnh: yếu', 'Độ mạnh: trung bình', 'Độ mạnh: khá', 'Độ mạnh: tốt'][score];
    level.style.color = ['', 'var(--red)', 'var(--bar-warn)', 'var(--primary)', 'var(--ok)'][score];
    mark('length', v.length >= min);
    mark('different', v !== '' && current.value !== '' && v !== current.value);
    mark('match', v !== '' && v === again.value);
  }
  box.addEventListener('input', check);
  check();
})();
