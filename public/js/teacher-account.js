// Thông báo và Cá nhân của giáo viên. Tắt JS thì trang vẫn dùng được.
(function () {
  'use strict';
  function el(tag, cls, text) { var e = document.createElement(tag); e.className = cls || ''; if (text) e.textContent = text; return e; }
  function plain(s) { return s.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/đ/g, 'd'); }

  var notes = document.querySelectorAll('.ta-note');
  if (notes.length) {
    var bar = el('div', 'ta-bar'), find = el('input', 'form-control'), only = el('button', 'btn btn-outline-primary', 'Chỉ chưa đọc'), none = el('p', 'text-secondary ta-off', 'Không có thông báo phù hợp.');
    find.type = 'search'; find.placeholder = 'Tìm thông báo'; find.setAttribute('aria-label', find.placeholder);
    only.type = 'button'; only.setAttribute('aria-pressed', 'false');
    bar.append(find, only); notes[0].parentNode.before(bar, none);
    var filter = function () {
      var q = plain(find.value.trim()), unread = only.getAttribute('aria-pressed') === 'true', n = 0;
      notes.forEach(function (li) { var ok = plain(li.textContent).indexOf(q) >= 0 && (!unread || li.classList.contains('is-unread')); li.classList.toggle('ta-off', !ok); n += ok; });
      none.classList.toggle('ta-off', n > 0);
    };
    find.oninput = filter;
    only.onclick = function () { var on = only.getAttribute('aria-pressed') !== 'true'; only.setAttribute('aria-pressed', on); only.classList.toggle('active', on); filter(); };
  }

  var pw = document.getElementById('password'), again = document.getElementById('password_confirmation'), old = document.getElementById('current_password');
  if (pw && again && old) {
    var meter = el('div', 'ta-meter'), fill = el('i'), level = el('span', 'ta-msg'), match = el('span', 'ta-msg'), show = el('label', 'd-flex gap-2 mb-3'), box = el('input');
    meter.appendChild(fill); pw.after(meter, level); again.after(match);
    box.type = 'checkbox'; show.append(box, document.createTextNode('Hiện mật khẩu')); again.closest('p').after(show);
    box.onchange = function () { [old, pw, again].forEach(function (i) { i.type = box.checked ? 'text' : 'password'; }); };
    var check = function () {
      var v = pw.value, min = pw.minLength > 0 ? pw.minLength : 8;
      var score = [v.length >= min, v.length >= 12, /[a-z]/.test(v) && /[A-Z]/.test(v), /\d/.test(v), /[^A-Za-z0-9]/.test(v)].filter(Boolean).length;
      var k = !v ? 0 : v.length < min || score < 3 ? 1 : score < 4 ? 2 : 3, color = ['', 'var(--red)', 'var(--bar-warn)', 'var(--ok)'][k];
      fill.style.width = k * 33.4 + '%'; fill.style.background = color; level.style.color = color;
      level.textContent = ['', 'Độ mạnh: yếu', 'Độ mạnh: khá', 'Độ mạnh: tốt'][k];
      match.textContent = !again.value ? '' : v === again.value ? 'Mật khẩu khớp' : 'Mật khẩu chưa khớp';
      match.style.color = v === again.value ? 'var(--ok)' : 'var(--red)';
    };
    pw.addEventListener('input', check); again.addEventListener('input', check);
  }

  var file = document.getElementById('avatar'), preview;
  if (file) file.addEventListener('change', function () {
    var f = file.files[0]; if (!f || !/^image\//.test(f.type)) return;
    if (!preview) { preview = el('img', 'rounded-circle object-fit-cover mb-2 d-block'); preview.width = preview.height = 72; preview.alt = 'Ảnh xem trước, chưa tải lên'; file.before(preview); }
    preview.src = URL.createObjectURL(f);
  });
})();
