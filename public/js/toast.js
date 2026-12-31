// Thông báo góc phải cho học sinh / phụ huynh: tự mất (4 giây, lỗi 8 giây), có nút đóng, rê chuột hoặc đang chọn thì tạm dừng.
// Trang Mục tiêu (.mt-toast) và Tổ hợp xét tuyển (.cb-toast) đã có thông báo riêng nên không đụng tới.
(function () {
  'use strict';
  var box;

  function show(html, bad) {
    if (!box) {
      box = document.createElement('div');
      box.className = 'ts-box';
      document.body.appendChild(box);
    }
    var toast = document.createElement('div');
    toast.className = 'ds-alert ts-toast ' + (bad ? 'ds-alert--bad' : 'ds-alert--ok');
    toast.setAttribute('role', bad ? 'alert' : 'status');
    var body = document.createElement('div');
    body.innerHTML = html;
    if (!body.querySelector('b')) {
      var title = document.createElement('b');
      title.textContent = bad ? 'Chưa thực hiện được' : 'Đã xong';
      body.insertBefore(title, body.firstChild);
    }
    var close = document.createElement('button');
    close.type = 'button';
    close.className = 'ts-x';
    close.textContent = '×';
    close.setAttribute('aria-label', 'Đóng thông báo');
    var bar = document.createElement('i');
    bar.className = 'ts-life';
    toast.append(body, close, bar);
    box.appendChild(toast);

    var timer = bar.animate([{ transform: 'scaleX(1)' }, { transform: 'scaleX(0)' }], { duration: bad ? 8000 : 4000, fill: 'forwards' });
    var hover = false, focus = false;
    function update() { if (hover || focus) timer.pause(); else timer.play(); }
    function hide() {
      timer.cancel();
      toast.classList.add('is-out');
      setTimeout(function () { toast.remove(); }, 320);
    }
    timer.onfinish = hide;
    close.addEventListener('click', hide);
    toast.addEventListener('pointerenter', function (e) { if (e.pointerType === 'mouse') { hover = true; update(); } });
    toast.addEventListener('pointerleave', function () { hover = false; update(); });
    toast.addEventListener('focusin', function () { focus = true; update(); });
    toast.addEventListener('focusout', function () { focus = false; update(); });
  }

  // Cho các thao tác không tải lại trang: window.toast('Nội dung', true nếu là lỗi)
  window.toast = function (message, bad) {
    var p = document.createElement('p');
    p.textContent = message;
    show(p.outerHTML, bad);
  };

  // Đổi thông báo nằm trong trang (do máy chủ trả về sau khi thêm, sửa, xóa) thành thông báo góc phải
  document.querySelectorAll('main .ds-alert--ok[role="status"], main .ds-alert--bad[role="alert"], main .cv-flash, main .nt-flash').forEach(function (el) {
    if (el.matches('.mt-toast, .cb-toast')) return;
    var bad = el.classList.contains('ds-alert--bad');
    var copy = el.cloneNode(true);
    copy.querySelectorAll('svg').forEach(function (s) { s.remove(); });
    var inner = copy.querySelector(':scope > div');
    var p = document.createElement('p');
    p.textContent = copy.textContent.trim();
    show(inner ? inner.innerHTML : p.outerHTML, bad);
    el.remove();
  });

  // Lỗi ngay cạnh ô nhập: giữ tại chỗ, đồng thời báo thêm ở góc
  document.querySelectorAll('main .cv-error, main .ai-sum-error').forEach(function (el) {
    window.toast(el.textContent.trim(), true);
  });
})();
