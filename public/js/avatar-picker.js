// Chọn ảnh đại diện: hiện tên tệp và chặn sớm ảnh quá 2 MB. JS lỗi hoặc tắt thì server vẫn kiểm tra lại.
(function () {
  'use strict';

  var input = document.getElementById('avatar');
  var name = document.querySelector('[data-avatar-name]');
  if (!input || !name) return;

  var MAX = 2 * 1024 * 1024;
  var EMPTY = 'Chưa chọn ảnh';

  input.addEventListener('change', function () {
    var file = input.files && input.files[0];

    if (!file) {
      name.textContent = EMPTY;
      name.removeAttribute('data-error');
      return;
    }

    if (file.size > MAX) {
      input.value = '';
      name.textContent = 'Ảnh vượt quá 2 MB, hãy chọn ảnh nhỏ hơn.';
      name.setAttribute('data-error', 'true');
      return;
    }

    name.textContent = file.name;
    name.removeAttribute('data-error');
  });
})();