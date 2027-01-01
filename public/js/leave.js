// Đơn xin nghỉ: chọn nhanh ngày và lý do, xem trước các ngày nghỉ, lọc đơn theo trạng thái.
// Tắt JS thì form và danh sách vẫn dùng được, máy chủ vẫn kiểm tra lại.
(function () {
  'use strict';
  var all = function (s) { return [].slice.call(document.querySelectorAll(s)); };

  all('.lp-item form').forEach(function (f) {
    var b = f.querySelector('button');
    f.addEventListener('submit', function (e) {
      if (b.dataset.sure) return;
      e.preventDefault(); b.dataset.sure = 1; b.textContent = 'Bấm lần nữa để rút';
      setTimeout(function () { delete b.dataset.sure; b.textContent = 'Rút đơn'; }, 4000);
    });
  });

  var tabs = all('[data-lp-tabs] button');
  tabs.forEach(function (tab) {
    tab.onclick = function () {
      tabs.forEach(function (t) { t.setAttribute('aria-pressed', t === tab); });
      all('.lp-item').forEach(function (li) { li.hidden = !!tab.dataset.filter && li.dataset.status !== tab.dataset.filter; });
    };
  });
  all('[data-lp-tabs],[data-lp-quick],[data-lp-reasons],[data-lp-preview]').forEach(function (e) { e.hidden = false; });

  var form = document.querySelector('[data-lp-form]');
  if (!form) return;
  var from = document.getElementById('lv-from'), to = document.getElementById('lv-to'), why = document.getElementById('lv-reason');
  var total = form.querySelector('[data-lp-total]'), days = form.querySelector('[data-lp-days]'), count = form.querySelector('[data-lp-count]');
  var max = +form.dataset.max, DOW = ['CN', 'T2', 'T3', 'T4', 'T5', 'T6', 'T7'];

  function date(v) { var p = v.split('-'); return new Date(+p[0], p[1] - 1, +p[2]); }
  function iso(d) { return d.getFullYear() + '-' + ('0' + (d.getMonth() + 1)).slice(-2) + '-' + ('0' + d.getDate()).slice(-2); }
  function add(d, n) { return new Date(d.getFullYear(), d.getMonth(), d.getDate() + n); }

  function preview() {
    days.textContent = '';
    total.className = '';
    if (!from.value || !to.value) { total.textContent = 'Chọn ngày bắt đầu và ngày kết thúc.'; return; }
    var a = date(from.value), n = Math.round((date(to.value) - a) / 864e5) + 1;
    if (n < 1 || n > max) {
      total.className = 'is-bad';
      total.textContent = n < 1 ? 'Ngày kết thúc đang trước ngày bắt đầu.' : 'Mỗi đơn tối đa ' + max + ' ngày.';
      return;
    }
    total.textContent = 'Xin nghỉ ' + n + ' ngày';
    for (var i = 0; i < Math.min(n, 10); i++) {
      var d = add(a, i), li = document.createElement('li'), num = document.createElement('b');
      if (d.getDay() === 0) li.className = 'is-off';
      num.textContent = d.getDate();
      li.append(DOW[d.getDay()], num);
      days.appendChild(li);
    }
    if (n > 10) { var more = document.createElement('li'); more.textContent = '+' + (n - 10) + ' ngày'; days.appendChild(more); }
  }
  function letters() { count.textContent = why.value.length + '/500'; }
  function press(box, button) { all(box + ' button').forEach(function (b) { b.setAttribute('aria-pressed', b === button); }); }

  all('[data-lp-quick] button').forEach(function (b) {
    b.onclick = function () {
      var start = add(new Date(), +b.dataset.start);
      from.value = iso(start);
      to.min = from.value;
      to.value = iso(add(start, b.dataset.len - 1));
      press('[data-lp-quick]', b);
      preview();
    };
  });
  all('[data-lp-reasons] button').forEach(function (b) {
    b.onclick = function () { why.value = b.textContent; press('[data-lp-reasons]', b); letters(); why.focus(); };
  });
  from.addEventListener('change', function () {
    to.min = from.value;
    to.value = to.value < from.value ? from.value : to.value;
    press('[data-lp-quick]', null);
    preview();
  });
  to.addEventListener('change', function () { press('[data-lp-quick]', null); preview(); });
  why.addEventListener('input', function () { press('[data-lp-reasons]', null); letters(); });
  preview();
  letters();
})();
