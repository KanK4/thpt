// Trang Cá nhân quản trị: xem trước ảnh, kéo thả ảnh, độ mạnh mật khẩu. Tắt JS form vẫn gửi được.
(function () {
  'use strict';

  var input = document.getElementById('avatar');
  var drop = document.querySelector('[data-ap-drop]');
  var avatar = document.querySelector('[data-ap-avatar] > span');

  if (input && drop && avatar) {
    var original = avatar.innerHTML;
    var url = null;

    // avatar-picker.js chạy trước: ảnh quá 2 MB đã bị bỏ khỏi input.
    input.addEventListener('change', function () {
      if (url) URL.revokeObjectURL(url);
      url = null;
      var file = input.files && input.files[0];
      if (!file) { avatar.innerHTML = original; return; }
      url = URL.createObjectURL(file);
      var img = document.createElement('img');
      img.src = url;
      img.alt = '';
      avatar.textContent = '';
      avatar.appendChild(img);
    });

    ['dragenter', 'dragover', 'dragleave', 'drop'].forEach(function (type) {
      drop.addEventListener(type, function (e) {
        e.preventDefault();
        drop.classList.toggle('is-over', type === 'dragenter' || type === 'dragover');
        if (type !== 'drop' || !e.dataTransfer.files.length) return;
        var file = e.dataTransfer.files[0];
        if (!/^image\/(jpeg|png|webp)$/.test(file.type)) return;
        var data = new DataTransfer();
        data.items.add(file);
        input.files = data.files;
        input.dispatchEvent(new Event('change'));
      });
    });
  }

  var form = document.querySelector('[data-ap-pass]');
  if (!form) return;

  var current = form.querySelector('#current_password');
  var next = form.querySelector('#password');
  var again = form.querySelector('#password_confirmation');
  var meter = form.querySelector('.ap-meter');
  var min = Number(form.dataset.min) || 8;

  function mark(rule, ok) {
    form.querySelector('[data-rule="' + rule + '"]').classList.toggle('is-ok', ok);
  }

  function check() {
    var v = next.value;
    var score = 0;
    if (v) {
      score = 1;
      if (v.length >= min) {
        score += /[a-z]/.test(v) && /[A-Z]/.test(v) ? 1 : 0;
        score += /\d/.test(v) && /[^A-Za-z0-9]/.test(v) ? 1 : 0;
        score += v.length >= min + 4 ? 1 : 0;
      }
    }
    meter.dataset.level = score;
    mark('length', v.length >= min);
    mark('different', v !== '' && current.value !== '' && v !== current.value);
    mark('match', v !== '' && v === again.value);
  }

  form.addEventListener('input', check);
  check();
})();
