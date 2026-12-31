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

  // Ctrl/⌘ + Enter để gửi
  area.addEventListener('keydown', function (e) {
    if (e.key === 'Enter' && (e.ctrlKey || e.metaKey)) { e.preventDefault(); area.form.requestSubmit(); }
  });

  // Chặn bấm gửi hai lần
  area.form.addEventListener('submit', function () {
    area.form.querySelector('[type=submit]').disabled = true;
  });
})();
