/* Trang Năm học: ngày dạng dd/mm/yyyy, độ dài học kỳ, đánh dấu chưa lưu, gợi ý ngày */
(function () {
  var root = document.querySelector('.yr');
  if (!root) return;
  var all = function (s, el) { return Array.prototype.slice.call((el || root).querySelectorAll(s)); };

  var reads = all('input[type=date]').map(function (input) {
    var out = document.createElement('small');
    out.className = 'yr-read';
    input.after(out);
    var draw = function () {
      out.textContent = input.value ? input.value.split('-').reverse().join('/') : '';
    };
    input.addEventListener('input', draw);
    draw();
    return draw;
  });

  all('.yr-term').forEach(function (form) {
    var start = form.querySelector('[name=start_date]'), end = form.querySelector('[name=end_date]');
    var out = form.querySelector('[data-length]');
    function draw() {
      var days = (new Date(end.value) - new Date(start.value)) / 864e5;
      out.textContent = days > 0 ? 'Khoảng ' + Math.round(days / 7) + ' tuần' : 'Ngày kết thúc phải sau ngày bắt đầu';
      out.classList.toggle('is-bad', !(days > 0));
      form.classList.toggle('is-dirty', start.value !== start.defaultValue || end.value !== end.defaultValue);
    }
    form.addEventListener('input', draw);
    draw();
  });

  // Gõ tên năm học thì điền sẵn 4 ngày còn trống
  var name = root.querySelector('#name');
  name.addEventListener('change', function () {
    var m = /^(\d{4})-(\d{4})$/.exec(name.value);
    if (!m) return;
    var days = { hk1_start: m[1] + '-09-05', hk1_end: m[2] + '-01-15', hk2_start: m[2] + '-01-16', hk2_end: m[2] + '-05-31' };
    Object.keys(days).forEach(function (id) {
      var input = root.querySelector('#' + id);
      if (!input.value) input.value = days[id];
    });
    reads.forEach(function (draw) { draw(); });
  });
})();
