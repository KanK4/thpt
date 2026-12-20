// Lịch chọn ngày tiếng Việt cho trang Lịch dạy của giáo viên (dựa trên bộ chọn ngày của học sinh).
// Nâng cấp từ ô <input type="date"> gốc. JS lỗi hoặc tắt thì ô gốc và nút "Xem" vẫn dùng được.
// Hai chế độ: data-tch-pick (trang Lịch dạy, chọn ngày là gửi form) và data-tch-pick="field"
// (trang Báo lịch, chỉ điền ngày vào ô, không gửi form; ngày trước thuộc tính min bị khóa).
(function () {
  'use strict';

  var form = document.querySelector('[data-tch-pick]');
  if (!form) return;

  var fieldMode = form.getAttribute('data-tch-pick') === 'field';
  var input = form.querySelector('input[name="date"]');
  var submit = form.querySelector('[data-tch-submit]');
  var label = form.querySelector('label');
  if (!input) return;

  var DOW = ['T2', 'T3', 'T4', 'T5', 'T6', 'T7', 'CN'];
  var DAY_NAMES = ['Chủ nhật', 'Thứ Hai', 'Thứ Ba', 'Thứ Tư', 'Thứ Năm', 'Thứ Sáu', 'Thứ Bảy'];

  function pad(n) { return (n < 10 ? '0' : '') + n; }
  function iso(d) { return d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate()); }
  function daysIn(y, m) { return new Date(y, m + 1, 0).getDate(); }

  function parse(text) {
    var m = /^(\d{4})-(\d{2})-(\d{2})$/.exec(text || '');
    if (!m) return null;
    var d = new Date(+m[1], +m[2] - 1, +m[3]);
    return iso(d) === text ? d : null;
  }

  // Tuần của ngày đang chọn (thứ Hai đến Chủ nhật) được tô nhạt để dễ thấy tuần đang xem.
  function weekStart(d) {
    var lead = (d.getDay() + 6) % 7;
    return new Date(d.getFullYear(), d.getMonth(), d.getDate() - lead);
  }
  function inSelectedWeek(d) {
    if (fieldMode) return false;
    return iso(weekStart(d)) === iso(weekStart(selected));
  }

  function fullLabel(d) {
    return DAY_NAMES[d.getDay()] + ', ' + pad(d.getDate()) + '/' + pad(d.getMonth() + 1) + '/' + d.getFullYear();
  }

  var now = new Date();
  var today = new Date(now.getFullYear(), now.getMonth(), now.getDate());
  var minKey = input.getAttribute('min') || '';
  var selected = parse(input.value) || today;
  var viewY = selected.getFullYear();
  var viewM = selected.getMonth();
  var focusKey = iso(selected);

  // ---- Dựng giao diện ----
  var wrap = document.createElement('div');
  wrap.className = 'tch-cal';

  var btn = document.createElement('button');
  btn.type = 'button';
  btn.id = 'tch-cal-btn';
  btn.className = 'tch-cal-btn';
  btn.setAttribute('aria-haspopup', 'dialog');
  btn.setAttribute('aria-expanded', 'false');
  btn.innerHTML = '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><rect x="3" y="4" width="18" height="18" rx="3"/><path d="M16 2v4M8 2v4M3 10h18"/></svg><span class="tch-cal-text"></span><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="m6 9 6 6 6-6"/></svg>';
  var btnText = btn.querySelector('.tch-cal-text');

  var panel = document.createElement('div');
  panel.className = 'tch-cal-panel';
  panel.setAttribute('role', 'dialog');
  panel.setAttribute('aria-label', 'Chọn ngày');
  panel.hidden = true;

  var head = document.createElement('div');
  head.className = 'tch-cal-head';

  var prev = document.createElement('button');
  prev.type = 'button';
  prev.className = 'tch-cal-nav';
  prev.setAttribute('aria-label', 'Tháng trước');
  prev.textContent = '‹';

  var next = document.createElement('button');
  next.type = 'button';
  next.className = 'tch-cal-nav';
  next.setAttribute('aria-label', 'Tháng sau');
  next.textContent = '›';

  var sels = document.createElement('div');
  sels.className = 'tch-cal-sels';

  var monthSel = document.createElement('select');
  monthSel.className = 'tch-cal-sel';
  monthSel.setAttribute('aria-label', 'Chọn tháng');
  for (var i = 0; i < 12; i++) {
    var mo = document.createElement('option');
    mo.value = i;
    mo.textContent = 'Tháng ' + (i + 1);
    monthSel.appendChild(mo);
  }

  var yearSel = document.createElement('select');
  yearSel.className = 'tch-cal-sel';
  yearSel.setAttribute('aria-label', 'Chọn năm');
  var yearMin = 0;
  var yearMax = 0;

  function buildYears(y) {
    var lo = Math.min(today.getFullYear() - 6, y);
    var hi = Math.max(today.getFullYear() + 4, y);
    if (yearSel.options.length && lo >= yearMin && hi <= yearMax) return;
    yearMin = lo;
    yearMax = hi;
    yearSel.innerHTML = '';
    for (var k = lo; k <= hi; k++) {
      var op = document.createElement('option');
      op.value = k;
      op.textContent = k;
      yearSel.appendChild(op);
    }
  }

  sels.appendChild(monthSel);
  sels.appendChild(yearSel);
  head.appendChild(prev);
  head.appendChild(sels);
  head.appendChild(next);

  var grid = document.createElement('div');
  grid.className = 'tch-cal-grid';
  grid.setAttribute('role', 'group');

  var todayBtn = document.createElement('button');
  todayBtn.type = 'button';
  todayBtn.className = 'tch-cal-today';
  todayBtn.textContent = 'Hôm nay';

  panel.appendChild(head);
  panel.appendChild(grid);
  panel.appendChild(todayBtn);
  wrap.appendChild(btn);
  wrap.appendChild(panel);

  // Thay ô ngày gốc bằng nút; ô gốc giữ lại (ẩn) để form vẫn gửi ?date=
  input.parentNode.insertBefore(wrap, input);
  input.type = 'hidden';
  if (submit) submit.hidden = true; // chọn ngày là tự chuyển trang (chế độ field: chỉ điền vào ô)
  if (label) label.setAttribute('for', btn.id);
  btnText.textContent = fullLabel(selected);

  // ---- Vẽ tháng ----
  function render() {
    buildYears(viewY);
    monthSel.value = String(viewM);
    yearSel.value = String(viewY);
    grid.innerHTML = '';

    DOW.forEach(function (name) {
      var cell = document.createElement('div');
      cell.className = 'tch-cal-dow';
      cell.textContent = name;
      grid.appendChild(cell);
    });

    var lead = (new Date(viewY, viewM, 1).getDay() + 6) % 7; // thứ Hai đứng đầu tuần
    for (var b = 0; b < lead; b++) {
      var blank = document.createElement('div');
      blank.setAttribute('aria-hidden', 'true');
      grid.appendChild(blank);
    }

    var total = daysIn(viewY, viewM);
    var key = iso(selected);
    var todayKey = iso(today);
    var hasFocus = false;

    for (var day = 1; day <= total; day++) {
      var date = new Date(viewY, viewM, day);
      var k = iso(date);
      var cellBtn = document.createElement('button');
      cellBtn.type = 'button';
      cellBtn.className = 'tch-cal-day' + (k === todayKey ? ' is-today' : '') + (inSelectedWeek(date) ? ' is-week' : '');
      cellBtn.textContent = day;
      cellBtn.dataset.date = k;
      cellBtn.setAttribute('aria-label', fullLabel(date));
      cellBtn.setAttribute('aria-pressed', k === key ? 'true' : 'false');
      if (minKey && k < minKey) {
        cellBtn.classList.add('is-disabled');
        cellBtn.setAttribute('aria-disabled', 'true');
        cellBtn.title = 'Không chọn được ngày đã qua';
      }
      if (k === focusKey) hasFocus = true;
      cellBtn.tabIndex = k === focusKey ? 0 : -1;
      grid.appendChild(cellBtn);
    }

    if (!hasFocus) {
      var first = grid.querySelector('.tch-cal-day');
      if (first) first.tabIndex = 0;
    }
  }

  function goTo(date, focus) {
    viewY = date.getFullYear();
    viewM = date.getMonth();
    focusKey = iso(date);
    render();
    if (focus) {
      var el = grid.querySelector('[data-date="' + focusKey + '"]');
      if (el) el.focus();
    }
  }

  function shiftMonth(delta) {
    var d = new Date(viewY, viewM + delta, 1);
    viewY = d.getFullYear();
    viewM = d.getMonth();
    focusKey = iso(new Date(viewY, viewM, 1));
    render();
  }

  function choose(key) {
    if (minKey && key < minKey) return;
    input.value = key;
    if (!fieldMode) {
      form.submit();
      return;
    }
    selected = parse(key) || selected;
    btnText.textContent = fullLabel(selected);
    input.dispatchEvent(new Event('change', { bubbles: true }));
    close(true);
  }

  // ---- Mở và đóng ----
  function open() {
    goTo(selected, false);
    panel.hidden = false;
    btn.setAttribute('aria-expanded', 'true');
    var el = grid.querySelector('.tch-cal-day[tabindex="0"]');
    if (el) el.focus();
  }

  function close(refocus) {
    if (panel.hidden) return;
    panel.hidden = true;
    btn.setAttribute('aria-expanded', 'false');
    if (refocus) btn.focus();
  }

  btn.addEventListener('click', function () {
    if (panel.hidden) open();
    else close(false);
  });

  prev.addEventListener('click', function () { shiftMonth(-1); });
  next.addEventListener('click', function () { shiftMonth(1); });
  monthSel.addEventListener('change', function () { viewM = +monthSel.value; focusKey = iso(new Date(viewY, viewM, 1)); render(); });
  yearSel.addEventListener('change', function () { viewY = +yearSel.value; focusKey = iso(new Date(viewY, viewM, 1)); render(); });
  todayBtn.addEventListener('click', function () { choose(iso(today)); });

  grid.addEventListener('click', function (event) {
    var cell = event.target.closest('.tch-cal-day');
    if (cell) choose(cell.dataset.date);
  });

  // Bàn phím: mũi tên đổi ngày, PageUp/PageDown đổi tháng
  grid.addEventListener('keydown', function (event) {
    var cell = event.target.closest('.tch-cal-day');
    if (!cell) return;
    var date = parse(cell.dataset.date);
    if (!date) return;

    var steps = { ArrowLeft: -1, ArrowRight: 1, ArrowUp: -7, ArrowDown: 7 };
    if (steps[event.key] !== undefined) {
      event.preventDefault();
      goTo(new Date(date.getFullYear(), date.getMonth(), date.getDate() + steps[event.key]), true);
    } else if (event.key === 'PageUp' || event.key === 'PageDown') {
      event.preventDefault();
      var delta = event.key === 'PageUp' ? -1 : 1;
      var y = date.getFullYear();
      var m = date.getMonth() + delta;
      var target = new Date(y, m, 1);
      var d = Math.min(date.getDate(), daysIn(target.getFullYear(), target.getMonth()));
      goTo(new Date(target.getFullYear(), target.getMonth(), d), true);
    }
  });

  wrap.addEventListener('keydown', function (event) {
    if (event.key === 'Escape' && !panel.hidden) {
      event.stopPropagation();
      close(true);
    }
  });

  document.addEventListener('click', function (event) {
    if (!wrap.contains(event.target)) close(false);
  });
})();