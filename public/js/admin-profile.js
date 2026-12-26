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
})();
