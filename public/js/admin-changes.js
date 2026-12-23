// Trang Nghỉ tiết, dạy thay, đổi phòng: tự tải tiết, ẩn/hiện ô theo loại, câu tóm tắt trước khi lưu.
(function () {
  var root = document.querySelector('.chg');
  if (!root) return;
  root.classList.add('js-chg');

  // Đổi ngày hoặc lớp là tải lại danh sách tiết
  var filter = root.querySelector('.chg-filter');
  var date = filter.elements.ngay;
  var shown = date.value;
  var timer;
  function load() {
    // Bỏ qua khi đang gõ dở năm (0002, 0020...)
    if (date.value && date.value >= '2000') filter.submit();
  }
  filter.elements.lop.addEventListener('change', load);
  date.addEventListener('change', function () {
    clearTimeout(timer);
    timer = setTimeout(function () { if (date.value !== shown) load(); }, 700);
  });

  var form = root.querySelector('.chg-form');
  var summary = form.querySelector('.chg-summary');
  var fixed = summary.textContent.trim();

  function update() {
    var type = form.querySelector('[name="type"]:checked').value;
    form.querySelectorAll('[data-for]').forEach(function (field) {
      var on = field.dataset.for === type;
      var select = field.querySelector('select');
      field.classList.toggle('is-off', !on);
      select.disabled = !on;
      select.required = on;
    });

    if (fixed) return;
    var entry = form.querySelector('[name="entry"]:checked');
    if (!entry) {
      summary.textContent = form.querySelector('[name="entry"]') ? 'Chọn một tiết để tiếp tục.' : '';
      return;
    }
    var what = 'nghỉ học';
    if (type !== 'cancelled') {
      var select = form.elements[type === 'substitute' ? 'teacher' : 'room'];
      var name = select.value ? select.options[select.selectedIndex].text : '…';
      what = type === 'substitute' ? name + ' dạy thay' : 'chuyển sang phòng ' + name;
    }
    summary.textContent = 'Lớp ' + summary.dataset.class + ', ' + entry.dataset.label + ' ngày ' + summary.dataset.date + ': ' + what + '.';
  }

  form.addEventListener('change', update);
  update();
})();
