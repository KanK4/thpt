// Lịch chọn ngày tiếng Việt cho trang Thời khóa biểu. JS lỗi thì ô ngày gốc và nút "Xem" vẫn dùng được.
(function () {
  'use strict';

  var form = document.querySelector('[data-tt-pick]');
  if (!form) return;
  var input = form.querySelector('input[type="date"]');
  var submit = form.querySelector('[data-tt-submit]');
  if (!input) return;

  var DOW = ['T2', 'T3', 'T4', 'T5', 'T6', 'T7', 'CN'];
  var DAYS = ['Chủ nhật', 'Thứ Hai', 'Thứ Ba', 'Thứ Tư', 'Thứ Năm', 'Thứ Sáu', 'Thứ Bảy'];

  function pad(n) { return (n < 10 ? '0' : '') + n; }
  function iso(d) { return d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate()); }
  function same(a, b) { return iso(a) === iso(b); }
  function parse(v) {
    var m = /^(\d{4})-(\d{2})-(\d{2})$/.exec(v);
    return m ? new Date(+m[1], +m[2] - 1, +m[3]) : new Date();
  }
  function full(d) { return DAYS[d.getDay()] + ', ' + pad(d.getDate()) + '/' + pad(d.getMonth() + 1) + '/' + d.getFullYear(); }

  var selected = parse(input.value);
  var today = new Date();
  var view = new Date(selected.getFullYear(), selected.getMonth(), 1);

  var wrap = document.createElement('div');
  wrap.className = 'tt-cal';

  var toggle = document.createElement('button');
  toggle.type = 'button';
  toggle.className = 'ds-btn ds-btn--outline tt-cal-btn';
  toggle.setAttribute('aria-haspopup', 'dialog');
  toggle.setAttribute('aria-expanded', 'false');
  toggle.textContent = full(selected);

  var panel = document.createElement('div');
  panel.className = 'tt-cal-panel';
  panel.setAttribute('role', 'dialog');
  panel.setAttribute('aria-label', 'Chọn ngày');
  panel.hidden = true;

  wrap.appendChild(toggle);
  wrap.appendChild(panel);
  input.hidden = true;
  if (submit) submit.hidden = true;
  form.appendChild(wrap);

  function nav(label, text, step) {
    var b = document.createElement('button');
    b.type = 'button';
    b.className = 'tt-cal-nav';
    b.setAttribute('aria-label', label);
    b.textContent = text;
    b.addEventListener('click', function () {
      view = new Date(view.getFullYear(), view.getMonth() + step, 1);
      render();
      var again = panel.querySelector('[aria-label="' + label + '"]');
      if (again) again.focus();
    });
    return b;
  }

  function render() {
    panel.textContent = '';

    var head = document.createElement('div');
    head.className = 'tt-cal-head';
    var title = document.createElement('b');
    title.setAttribute('aria-live', 'polite');
    title.textContent = 'Tháng ' + (view.getMonth() + 1) + ' năm ' + view.getFullYear();
    head.appendChild(nav('Tháng trước', '‹', -1));
    head.appendChild(title);
    head.appendChild(nav('Tháng sau', '›', 1));
    panel.appendChild(head);

    var grid = document.createElement('div');
    grid.className = 'tt-cal-grid';
    DOW.forEach(function (name) {
      var cell = document.createElement('span');
      cell.className = 'tt-cal-dow';
      cell.textContent = name;
      grid.appendChild(cell);
    });

    var offset = (new Date(view.getFullYear(), view.getMonth(), 1).getDay() + 6) % 7;
    for (var i = 0; i < offset; i++) grid.appendChild(document.createElement('span'));

    var count = new Date(view.getFullYear(), view.getMonth() + 1, 0).getDate();
    for (var day = 1; day <= count; day++) {
      var date = new Date(view.getFullYear(), view.getMonth(), day);
      var b = document.createElement('button');
      b.type = 'button';
      b.className = 'tt-cal-day' + (same(date, today) ? ' is-today' : '');
      b.textContent = day;
      b.setAttribute('aria-label', full(date));
      b.setAttribute('aria-pressed', String(same(date, selected)));
      b.dataset.date = iso(date);
      grid.appendChild(b);
    }
    panel.appendChild(grid);
  }

  panel.addEventListener('click', function (event) {
    var b = event.target.closest('[data-date]');
    if (!b) return;
    input.value = b.dataset.date;
    form.submit();
  });

  function open(on) {
    panel.hidden = !on;
    toggle.setAttribute('aria-expanded', String(on));
    if (on) {
      view = new Date(selected.getFullYear(), selected.getMonth(), 1);
      render();
      var current = panel.querySelector('[aria-pressed="true"]') || panel.querySelector('.tt-cal-day');
      if (current) current.focus();
    }
  }

  toggle.addEventListener('click', function () { open(panel.hidden); });
  document.addEventListener('click', function (event) {
    if (!panel.hidden && !wrap.contains(event.target)) open(false);
  });
  document.addEventListener('keydown', function (event) {
    if (event.key === 'Escape' && !panel.hidden) { open(false); toggle.focus(); }
  });
})();