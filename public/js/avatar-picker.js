// Chọn ảnh đại diện: hiện tên tệp, chặn sớm ảnh quá 2 MB, chỉ bật nút Tải lên khi đã chọn ảnh.
// JS lỗi hoặc tắt thì nút vẫn bấm được và server vẫn kiểm tra lại.
(function () {
  'use strict';

  var input = document.getElementById('avatar');
  var name = document.querySelector('[data-avatar-name]');
  var submit = document.querySelector('[data-avatar-submit]');
  if (!input || !name) return;

  var MAX = 2 * 1024 * 1024;
  var EMPTY = 'Chưa chọn ảnh';

  function ready(on) {
    if (submit) submit.disabled = !on;
  }

  ready(false);

  input.addEventListener('change', function () {
    var file = input.files && input.files[0];

    if (!file) {
      name.textContent = EMPTY;
      name.removeAttribute('data-error');
      ready(false);
      return;
    }

    if (file.size > MAX) {
      input.value = '';
      name.textContent = 'Ảnh vượt quá 2 MB, hãy chọn ảnh nhỏ hơn.';
      name.setAttribute('data-error', 'true');
      ready(false);
      return;
    }

    // Xem trước ảnh vừa chọn trong khung tròn.
    var box = document.querySelector('[data-avatar-preview] .av');
    if (box) {
      var img = document.createElement('img');
      img.alt = '';
      img.src = URL.createObjectURL(file);
      box.replaceChildren(img);
    }

    name.textContent = file.name;
    name.removeAttribute('data-error');
    ready(true);
  });

  // Quay lại bằng nút Back thì trình duyệt có thể giữ tệp cũ: đồng bộ lại.
  window.addEventListener('pageshow', function () {
    ready(!!(input.files && input.files[0]));
  });
})();