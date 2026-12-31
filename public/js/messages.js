(function () {
  // Mở trang là thấy tin mới nhất
  var log = document.querySelector('.cv-log');
  if (log) log.scrollTop = log.scrollHeight;

  var area = document.getElementById('body'), quick = document.querySelector('.cv-quick');
  if (!area) return;

  // Mẫu tin nhanh: chèn vào ô soạn, không ghi đè nội dung đang viết
  if (quick) {
    quick.hidden = false;
    quick.addEventListener('click', function (e) {
      var text = e.target.dataset.quick;
      if (!text) return;
      area.value = (area.value.trim() ? area.value.trim() + '\n' : '') + text;
      area.value = area.value.slice(0, area.maxLength);
      area.dispatchEvent(new Event('input'));
      area.focus();
    });
  }

  // Ô soạn thu gọn để nhường chỗ xem tin; bấm vào mới mở. Không có JS thì luôn hiện.
  var form = area.form, open = document.querySelector('.cv-open'), close = form.querySelector('.cv-close');
  function show(on) {
    var atEnd = log.scrollHeight - log.scrollTop - log.clientHeight < 40;
    form.hidden = !on;
    open.hidden = on;
    open.setAttribute('aria-expanded', on);
    open.querySelector('span').textContent = area.value.trim() ? 'Bản nháp: ' + area.value.trim() : 'Viết tin nhắn…';
    if (atEnd) log.scrollTop = log.scrollHeight;
  }
  close.hidden = false;
  show(form.hasAttribute('data-open'));
  open.addEventListener('click', function () {
    form.classList.add('is-opening');
    show(true);
    area.focus();
  });
  function fold() { show(false); open.focus(); }
  close.addEventListener('click', fold);
  form.addEventListener('keydown', function (e) { if (e.key === 'Escape') fold(); });

  // Ctrl/⌘ + Enter để gửi
  area.addEventListener('keydown', function (e) {
    if (e.key === 'Enter' && (e.ctrlKey || e.metaKey)) { e.preventDefault(); area.form.requestSubmit(); }
  });

  // Chặn bấm gửi hai lần
  area.form.addEventListener('submit', function () {
    area.form.querySelector('[type=submit]').disabled = true;
  });
})();
