// Hiệu ứng cho 4 trang học sinh. Tắt JS thì trang vẫn dùng như cũ.
(function () {
  'use strict';
  var $ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };
  function el(tag, cls, text) { var e = document.createElement(tag); if (cls) e.className = cls; if (text) e.textContent = text; return e; }
  function chips(labels, active, onPick) {
    var box = el('div', 'sp-chips');
    labels.forEach(function (label, i) {
      var b = el('button', 'sp-chip', label); b.type = 'button'; b.setAttribute('aria-pressed', i === active);
      b.onclick = function () { $('.sp-chip', box).forEach(function (x) { x.setAttribute('aria-pressed', x === b); }); onPick(i); };
      box.appendChild(b);
    });
    onPick(active); return box;
  }
  var main = document.getElementById('main'), now = new Date();

  // Thời khóa biểu: màu theo môn, chạm để tô cùng môn, chọn ngày trên điện thoại, tiết đang học
  var picked = '', hues = [220, 150, 25, 285, 345, 185, 45, 255, 100, 0], names = [];
  $('.tt-lesson').forEach(function (l) {
    var name = $('.tt-subject', l)[0].textContent.trim();
    if (names.indexOf(name) < 0) names.push(name);
    l.style.setProperty('--h', hues[names.indexOf(name) % hues.length]); l.tabIndex = 0; l.dataset.s = name;
    l.onclick = function () {
      picked = picked === name ? '' : name;
      $('.tt-lesson').forEach(function (x) { x.classList.toggle('sp-dim', !!picked && x.dataset.s !== picked); });
    };
    l.onkeydown = function (e) { if (e.key === 'Enter') l.click(); };
  });
  var days = $('.tt-days>section'), list = $('.tt-days')[0];
  if (days.length) {
    var today = Math.max(0, days.findIndex(function (d) { return d.classList.contains('is-today'); }));
    var bar = chips(days.map(function (d) { return $('h2', d)[0].textContent.replace('Thứ ', 'T').replace(/T(Hai|Ba|Tư|Năm|Sáu|Bảy)/, function (m, x) { return 'T' + (['Hai', 'Ba', 'Tư', 'Năm', 'Sáu', 'Bảy'].indexOf(x) + 2); }); }), today,
      function (i) { days.forEach(function (d, j) { d.classList.toggle('sp-off', i !== j); }); });
    list.prepend(bar);
    $('.tt-days>section.is-today li').forEach(function (li) {
      var t = $('.tt-period small', li)[0].textContent.match(/(\d+):(\d+)\D+(\d+):(\d+)/);
      if (!t) return;
      var a = +t[1] * 60 + +t[2], b = +t[3] * 60 + +t[4], m = now.getHours() * 60 + now.getMinutes();
      if (m < a || m > b) return;
      li.classList.add('sp-now');
      var p = el('div', 'sp-bar'), fill = el('i'); fill.style.width = (m - a) / (b - a) * 100 + '%';
      p.appendChild(fill); $('.tt-lesson', li)[0].appendChild(p);
    });
  }

  // Bài tập: đếm ngược và lọc theo loại
  var up = $('[aria-labelledby="h-upcoming"]')[0];
  if (up) {
    var kinds = [];
    $('h3', up).forEach(function (h) {
      var d = h.textContent.match(/(\d\d)\/(\d\d)\/(\d{4})/);
      var n = Math.round((new Date(d[3], d[2] - 1, d[1]) - new Date(now.getFullYear(), now.getMonth(), now.getDate())) / 864e5);
      if (n > 0) h.appendChild(el('span', 'sp-left' + (n <= 2 ? ' hot' : ''), n === 1 ? 'Ngày mai' : 'Còn ' + n + ' ngày'));
    });
    $('li', up).forEach(function (li) { li.dataset.k = $('.badges .ds-badge', li)[0].textContent.trim(); if (kinds.indexOf(li.dataset.k) < 0) kinds.push(li.dataset.k); });
    if (kinds.length > 1) $('h2', up)[0].after(chips(['Tất cả'].concat(kinds), 0, function (i) {
      $('li', up).forEach(function (li) { li.classList.toggle('sp-off', i > 0 && li.dataset.k !== kinds[i - 1]); });
      $('ul.list', up).forEach(function (u) { var none = !$('li:not(.sp-off)', u).length; u.classList.toggle('sp-off', none); u.previousElementSibling.classList.toggle('sp-off', none); });
    }));
  }

  // Chuyên cần: 3 ô tổng (đếm lên) và thanh tỉ lệ. Cộng riêng "theo ngày", không trộn theo tiết.
  var months = $('.at-months li');
  if (months.length) {
    var sum = [0, 0, 0];
    months.forEach(function (li) {
      var n = $('span', li)[0].textContent.match(/\d+/g);
      sum = sum.map(function (v, i) { return v + +n[i]; });
    });
    var total = sum[0] + sum[1] + sum[2], box = el('div', 'sp-stats'), stack = el('div', 'sp-stack');
    [['Có phép', 'var(--primary)'], ['Không phép', 'var(--red)'], ['Đi muộn', 'var(--bar-warn)']].forEach(function (k, i) {
      var card = el('div', 'sp-stat'), num = el('b', '', '0'), seg = el('i'), start = null;
      card.style.setProperty('--c', k[1]); card.append(num, el('span', '', k[0] + ' (buổi)')); box.appendChild(card);
      seg.style.background = k[1]; stack.appendChild(seg);
      requestAnimationFrame(function step(ts) {
        start = start || ts; var p = Math.min(1, (ts - start) / 700);
        num.textContent = Math.round(sum[i] * p); seg.style.width = total ? sum[i] / total * 100 + '%' : '0';
        if (p < 1) requestAnimationFrame(step);
      });
    });
    box.appendChild(stack); $('.at-block')[0].before(box);
  }

  // Xin nghỉ: số ngày, lý do nhanh, đếm ký tự, hỏi lại khi rút đơn
  var from = document.getElementById('lv-from');
  if (from) {
    var to = document.getElementById('lv-to'), why = document.getElementById('lv-reason');
    var quick = el('div', 'sp-quick'), hint = el('div', 'sp-hint'), dayText = el('b'), count = el('span');
    ['Con bị ốm', 'Đưa con đi khám bệnh', 'Gia đình có việc'].forEach(function (s) {
      var b = el('button', 'sp-chip', s); b.type = 'button';
      b.onclick = function () { why.value = s; update(); why.focus(); }; quick.appendChild(b);
    });
    function update() {
      to.min = from.value; if (to.value < from.value) to.value = from.value;
      var n = Math.round((new Date(to.value) - new Date(from.value)) / 864e5) + 1;
      dayText.textContent = n > 0 ? 'Nghỉ ' + n + ' ngày (tính cả cuối tuần)' : '';
      count.textContent = why.value.length + '/500';
    }
    hint.append(dayText, count); why.after(quick, hint);
    [from, to, why].forEach(function (x) { x.addEventListener('input', update); }); update();
  }
  $('.lv-list form', main).forEach(function (f) {
    var b = $('button', f)[0];
    f.addEventListener('submit', function (e) {
      if (b.dataset.sure) return;
      e.preventDefault(); b.dataset.sure = 1; b.textContent = 'Bấm lần nữa để rút';
      setTimeout(function () { delete b.dataset.sure; b.textContent = 'Rút đơn'; }, 4000);
    });
  });
})();

// Thông báo và Cá nhân
(function () {
  'use strict';
  function el(tag, cls) { var e = document.createElement(tag); e.className = cls; return e; }
  function plain(s) { return s.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/đ/g, 'd'); }

  var box = document.querySelector('.nt-scroll'), items = document.querySelectorAll('.inbox-item');
  if (box && items.length) {
    var find = el('input', 'ds-input sp-search'), none = el('p', 'muted sp-off');
    find.type = 'search'; find.placeholder = 'Tìm thông báo'; find.setAttribute('aria-label', 'Tìm thông báo');
    none.textContent = 'Không tìm thấy thông báo phù hợp.';
    box.before(find, none);
    find.oninput = function () {
      var q = plain(find.value.trim()), found = 0;
      items.forEach(function (li) { var ok = plain(li.textContent).indexOf(q) >= 0; li.classList.toggle('sp-off', !ok); found += ok; });
      box.querySelectorAll('section').forEach(function (s) { s.classList.toggle('sp-off', !s.querySelector('.inbox-item:not(.sp-off)')); });
      none.classList.toggle('sp-off', found > 0);
    };
    items.forEach(function (li) {
      var t = li.querySelector('time'); if (!t) return;
      var m = Math.floor((Date.now() - new Date(t.dateTime)) / 60000);
      if (m < 0 || m >= 10080) return;
      t.title = t.textContent;
      t.textContent = m < 1 ? 'Vừa xong' : m < 60 ? m + ' phút trước' : m < 1440 ? Math.floor(m / 60) + ' giờ trước' : Math.floor(m / 1440) + ' ngày trước';
      t.classList.add('sp-ago');
    });
  }

  var pw = document.getElementById('password'), again = document.getElementById('password_confirmation');
  if (pw && again && document.querySelector('.pw-form')) {
    var meter = el('div', 'sp-meter'), fill = el('i', ''), level = el('span', 'sp-msg'), match = el('span', 'sp-msg');
    meter.appendChild(fill); level.setAttribute('aria-live', 'polite'); match.setAttribute('aria-live', 'polite');
    pw.closest('.field').append(meter, level); again.closest('.field').appendChild(match);
    var check = function () {
      var v = pw.value, min = pw.minLength > 0 ? pw.minLength : 8;
      var score = [v.length >= min, v.length >= 12, /[a-z]/.test(v) && /[A-Z]/.test(v), /\d/.test(v), /[^A-Za-z0-9]/.test(v)].filter(Boolean).length;
      var k = !v ? 0 : v.length < min || score < 3 ? 1 : score < 4 ? 2 : 3;
      var color = ['', 'var(--red)', 'var(--bar-warn)', 'var(--ok)'][k];
      fill.style.width = k * 33.4 + '%'; fill.style.background = color;
      level.textContent = ['', 'Độ mạnh: yếu', 'Độ mạnh: khá', 'Độ mạnh: tốt'][k]; level.style.color = color;
      var same = v === again.value;
      match.textContent = !again.value ? '' : same ? 'Mật khẩu khớp' : 'Mật khẩu chưa khớp';
      match.style.color = same ? 'var(--ok)' : 'var(--red)';
    };
    pw.addEventListener('input', check); again.addEventListener('input', check);
  }

  var file = document.getElementById('avatar'), av = document.querySelector('.profile-head .av');
  if (file && av) file.addEventListener('change', function () {
    var f = file.files[0]; if (!f || !/^image\//.test(f.type)) return;
    var img = el('img', av.getAttribute('class') + ' sp-preview');
    img.width = img.height = 72; img.alt = 'Ảnh xem trước, chưa tải lên'; img.src = URL.createObjectURL(f);
    av.replaceWith(img); av = img;
  });
})();
