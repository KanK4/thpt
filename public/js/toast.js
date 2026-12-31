// Thông báo góc phải (học sinh, phụ huynh, giáo viên, quản trị): tự mất (4 giây, lỗi 8 giây), có nút đóng, rê chuột hoặc đang chọn thì tạm dừng.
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
    return toast;
  }

  // Cho các thao tác không tải lại trang: window.toast('Nội dung', true nếu là lỗi)
  // key (không bắt buộc): thông báo cùng key thay cho cái trước, tránh chồng đống khi nhập điểm liên tục
  var latest = {};
  window.toast = function (message, bad, key) {
    var p = document.createElement('p');
    p.textContent = message;
    if (key && latest[key]) latest[key].remove();
    var toast = show(p.outerHTML, bad);
    if (key) latest[key] = toast;
  };

  // Đổi thông báo nằm trong trang (do máy chủ trả về sau khi thêm, sửa, xóa) thành thông báo góc phải
  var seen = {};
  document.querySelectorAll('main .ds-alert--ok[role="status"], main .ds-alert--bad[role="alert"], main .alert-success[role="status"], main .alert-danger[role="alert"], main .cv-flash, main .nt-flash').forEach(function (el) {
    if (el.matches('.mt-toast, .cb-toast, [data-stay]')) return; // data-stay: cảnh báo cần giữ trên trang
    var bad = el.matches('.ds-alert--bad, .alert-danger');
    var parts = el.querySelectorAll('li');
    if (!parts.length) parts = el.querySelectorAll(':scope > div > p, :scope > p, :scope > div:not(:has(p, b))');
    var texts = (parts.length ? Array.prototype.slice.call(parts) : [el]).map(function (n) { return n.textContent.trim(); });
    el.remove();
    // Có trang hiện cùng một thông báo hai lần (khung chung và trong trang): chỉ báo một lần
    texts = texts.filter(function (t) {
      if (seen[bad + t]) return false;
      seen[bad + t] = true;
      return true;
    });
    if (!texts.length) return;
    var body = document.createElement('div');
    texts.forEach(function (t) {
      var p = document.createElement('p');
      p.textContent = t;
      body.appendChild(p);
    });
    show(body.innerHTML, bad);
  });

  // Lỗi ngay cạnh ô nhập: giữ tại chỗ, đồng thời báo thêm ở góc
  document.querySelectorAll('main .cv-error, main .ai-sum-error').forEach(function (el) {
    window.toast(el.textContent.trim(), true);
  });
})();
