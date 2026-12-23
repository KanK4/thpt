// Trang Lên lớp: tự tải lớp, tìm kiếm, chọn hàng loạt, đếm số em và câu xác nhận.
(function () {
  var root = document.querySelector('.prm');
  if (!root) return;

  var from = root.querySelector('#tu');
  from.addEventListener('change', function () { from.form.submit(); });

  var form = root.querySelector('#prm-form');
  if (!form) return;
  var items = Array.prototype.slice.call(form.querySelectorAll('.prm-students li'));
  var boxes = items.map(function (li) { return li.querySelector('input'); });
  var search = form.querySelector('#prm-search');
  var stay = form.querySelector('[data-stay]');
  var target = root.querySelector('#to');
  search.hidden = false;
  form.querySelector('.prm-bulk').hidden = false;

  // Tìm không cần gõ dấu
  function plain(text) {
    return text.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/đ/g, 'd');
  }

  function filter() {
    var q = plain(search.value.trim());
    var onlyStay = stay.getAttribute('aria-pressed') === 'true';
    var shown = 0;
    items.forEach(function (li, i) {
      var ok = plain(li.textContent).indexOf(q) > -1 && !(onlyStay && boxes[i].checked);
      li.hidden = !ok;
      if (ok) shown++;
    });
    form.querySelector('.prm-none').hidden = shown > 0;
  }

  function count() {
    var up = boxes.filter(function (b) { return b.checked; }).length;
    var option = target.options[target.selectedIndex];
    var name = option && option.dataset.name;
    form.querySelector('[data-up]').textContent = up;
    form.querySelector('[data-keep]').textContent = boxes.length - up;
    form.dataset.confirm = name
      ? (name === 'tốt nghiệp' ? 'Cho ' + up + ' học sinh tốt nghiệp' : 'Chuyển ' + up + ' học sinh sang ' + name)
        + ', ' + (boxes.length - up) + ' em ở lại. Hãy kiểm tra kỹ trước khi đồng ý.'
      : 'Chuyển các học sinh đã chọn sang lớp đích?';
  }

  search.addEventListener('input', filter);
  // Enter trong ô tìm không được gửi form
  search.addEventListener('keydown', function (e) { if (e.key === 'Enter') e.preventDefault(); });
  stay.addEventListener('click', function () {
    stay.setAttribute('aria-pressed', String(stay.getAttribute('aria-pressed') !== 'true'));
    filter();
  });
  // Chọn/bỏ chọn chỉ áp dụng cho các em đang hiển thị
  form.querySelectorAll('[data-all]').forEach(function (button) {
    button.addEventListener('click', function () {
      items.forEach(function (li, i) { if (!li.hidden) boxes[i].checked = button.dataset.all === '1'; });
      count(); filter();
    });
  });
  form.addEventListener('change', count);
  target.addEventListener('change', count);
  count();
})();
