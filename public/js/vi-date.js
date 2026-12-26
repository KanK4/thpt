// Ô ngày và giờ tiếng Việt dùng chung cho mọi vai trò, không phụ thuộc ngôn ngữ trình duyệt.
// Ô gốc <input type="date"> vẫn giữ giá trị yyyy-mm-dd để gửi form (chỉ bị ẩn). Tắt JS thì dùng ô gốc.
(function () {
  'use strict';
  var DOW = ['T2', 'T3', 'T4', 'T5', 'T6', 'T7', 'CN'];
  var native = Object.getOwnPropertyDescriptor(HTMLInputElement.prototype, 'value');

  function pad(n) { return (n < 10 ? '0' : '') + n; }
  function iso(y, m, d) { return y + '-' + pad(m + 1) + '-' + pad(d); }
  function show(v) { return v ? v.split('-').reverse().join('/') : ''; }
  function read(text) { // "5/9/2026" hoặc "05092026" -> "2026-09-05", sai thì null
    var m = /^(\d{1,2})[\/.\- ](\d{1,2})[\/.\- ](\d{4})$/.exec(text) || /^(\d{2})(\d{2})(\d{4})$/.exec(text);
    if (!m) return null;
    var d = new Date(+m[3], +m[2] - 1, +m[1]);
    return d.getDate() === +m[1] && d.getMonth() === +m[2] - 1 ? iso(+m[3], +m[2] - 1, +m[1]) : null;
  }
  function make(tag, cls, text) {
    var e = document.createElement(tag);
    if (cls) e.className = cls;
    if (text !== undefined) e.textContent = text;
    if (tag === 'button') e.type = 'button';
    return e;
  }

  // Một hộp lịch dùng chung
  var dlg = make('dialog', 'vd-dlg'), head = make('div', 'vd-head'), grid = make('div', 'vd-grid'), foot = make('div', 'vd-foot');
  var prev = make('button', 'vd-nav', '‹'), next = make('button', 'vd-nav', '›');
  var month = make('select'), year = make('select');
  var today = make('button', 'vd-link', 'Hôm nay'), close = make('button', 'vd-link', 'Đóng');
  var active = null, y = 0, m = 0;
  dlg.setAttribute('aria-label', 'Chọn ngày');
  prev.setAttribute('aria-label', 'Tháng trước');
  next.setAttribute('aria-label', 'Tháng sau');
  month.setAttribute('aria-label', 'Chọn tháng');
  year.setAttribute('aria-label', 'Chọn năm');
  for (var i = 0; i < 12; i++) month.add(new Option('Tháng ' + (i + 1), i));
  head.append(prev, month, year, next);
  foot.append(today, close);
  dlg.append(head, grid, foot);

  function allowed(v) { return !(active.min && v < active.min) && !(active.max && v > active.max); }

  function render() {
    var now = new Date(), lo = Math.min(1940, y), hi = Math.max(now.getFullYear() + 10, y);
    year.textContent = '';
    for (var k = hi; k >= lo; k--) year.add(new Option(k, k));
    month.value = m; year.value = y;
    grid.textContent = '';
    DOW.forEach(function (n) { grid.append(make('span', 'vd-dow', n)); });
    for (var b = (new Date(y, m, 1).getDay() + 6) % 7; b > 0; b--) grid.append(make('span'));
    var total = new Date(y, m + 1, 0).getDate(), nowKey = iso(now.getFullYear(), now.getMonth(), now.getDate());
    for (var d = 1; d <= total; d++) {
      var v = iso(y, m, d), cell = make('button', 'vd-day' + (v === nowKey ? ' is-today' : ''), d);
      cell.dataset.v = v;
      cell.disabled = !allowed(v);
      cell.setAttribute('aria-label', 'Ngày ' + show(v));
      cell.setAttribute('aria-pressed', v === active.value ? 'true' : 'false');
      grid.append(cell);
    }
    today.disabled = !allowed(nowKey);
    today.dataset.v = nowKey;
  }

  function pick(v) {
    active.value = v;
    active.dispatchEvent(new Event('input', { bubbles: true }));
    active.dispatchEvent(new Event('change', { bubbles: true }));
    dlg.close();
  }
  function shift(delta) { var d = new Date(y, m + delta, 1); y = d.getFullYear(); m = d.getMonth(); render(); }
  prev.onclick = function () { shift(-1); };
  next.onclick = function () { shift(1); };
  month.onchange = function () { m = +month.value; render(); };
  year.onchange = function () { y = +year.value; render(); };
  today.onclick = function () { pick(today.dataset.v); };
  close.onclick = function () { dlg.close(); };
  grid.onclick = function (e) { if (e.target.dataset.v) pick(e.target.dataset.v); };
  dlg.addEventListener('click', function (e) { if (e.target === dlg) dlg.close(); });

  function upgrade(input) {
    var wrap = make('span', 'vd'), text = make('input', input.className), btn = make('button', 'vd-btn');
    text.type = 'text';
    text.inputMode = 'numeric';
    text.placeholder = 'ngày/tháng/năm';
    text.autocomplete = 'off';
    text.required = input.required;
    text.disabled = input.disabled;
    if (input.id) {
      text.id = input.id + '-vi';
      document.querySelectorAll('label[for="' + input.id + '"]').forEach(function (l) { l.htmlFor = text.id; });
    }
    if (input.getAttribute('aria-label')) text.setAttribute('aria-label', input.getAttribute('aria-label'));
    btn.setAttribute('aria-label', 'Mở lịch');
    btn.disabled = input.disabled;
    btn.innerHTML = '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="3" y="4" width="18" height="17" rx="3"/><path d="M16 2v4M8 2v4M3 10h18"/></svg>';

    function check() {
      var v = input.value, msg = '';
      if (text.value.trim() && !v) msg = 'Nhập đúng dạng ngày/tháng/năm, ví dụ 05/09/2026.';
      else if (v && input.min && v < input.min) msg = 'Chọn ngày từ ' + show(input.min) + ' trở đi.';
      else if (v && input.max && v > input.max) msg = 'Chọn ngày không quá ' + show(input.max) + '.';
      else if (text.required && !text.value.trim()) msg = 'Hãy nhập ngày.';
      text.setCustomValidity(msg);
    }
    function draw() { text.value = show(input.value); check(); }

    // Script khác gán .value thì ô hiển thị cũng đổi theo
    Object.defineProperty(input, 'value', {
      get: function () { return native.get.call(input); },
      set: function (v) { native.set.call(input, v); draw(); }
    });

    text.addEventListener('change', function (e) {
      e.stopPropagation();
      native.set.call(input, read(text.value.trim()) || '');
      if (input.value) text.value = show(input.value);
      check();
      input.dispatchEvent(new Event('input', { bubbles: true }));
      input.dispatchEvent(new Event('change', { bubbles: true }));
    });
    text.addEventListener('input', function (e) { e.stopPropagation(); text.setCustomValidity(''); });
    btn.onclick = function () {
      active = input;
      var d = input.value ? new Date(input.value + 'T00:00') : new Date();
      y = d.getFullYear(); m = d.getMonth();
      render();
      dlg.showModal();
    };
    if (input.form) input.form.addEventListener('reset', function () { setTimeout(draw); });

    wrap.append(text, btn);
    input.before(wrap);
    input.required = false;
    input.classList.add('vd-src');
    input.tabIndex = -1;
    input.setAttribute('aria-hidden', 'true');
    draw();
  }

  if (!window.HTMLDialogElement) return;
  document.body.append(dlg);
  document.querySelectorAll('input[type="date"]').forEach(upgrade);

  // Giờ: luôn 24 giờ, không hiện SA/CH theo tiếng Anh
  document.querySelectorAll('input[type="time"]').forEach(function (t) {
    var v = t.value;
    t.type = 'text';
    t.value = v;
    t.placeholder = 'giờ:phút';
    t.maxLength = 5;
    t.inputMode = 'numeric';
    t.pattern = '([01][0-9]|2[0-3]):[0-5][0-9]';
    t.title = 'Nhập giờ dạng 24 giờ, ví dụ 07:00 hoặc 13:30';
    t.addEventListener('input', function () {
      if (/^\d{4}$/.test(t.value)) t.value = t.value.slice(0, 2) + ':' + t.value.slice(2);
    });
  });
})();
