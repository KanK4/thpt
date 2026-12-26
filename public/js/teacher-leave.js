// Duyệt đơn: lời nhắn nhanh, hỏi lại khi từ chối, lọc đơn đã xử lý.
(function () {
  'use strict';
  function chip(text, onclick) {
    var b = document.createElement('button'); b.type = 'button'; b.className = 'lvt-chip'; b.textContent = text; b.onclick = onclick; return b;
  }
  function row() { var d = document.createElement('div'); d.className = 'lvt-chips'; return d; }

  document.querySelectorAll('.lvt-item form').forEach(function (form) {
    var note = form.querySelector('input[name="note"]'), box = row();
    box.classList.add('mt-2');
    ['Đã nhận đơn.', 'Nhớ chép bài bù cho em.', 'Phụ huynh liên hệ giáo viên chủ nhiệm.'].forEach(function (t) {
      box.appendChild(chip(t, function () { note.value = t; note.focus(); }));
    });
    note.parentNode.appendChild(box);
    var no = form.querySelector('button[value="reject"]');
    no.addEventListener('click', function (e) {
      if (no.dataset.sure) return;
      e.preventDefault(); no.dataset.sure = 1; no.textContent = 'Bấm lần nữa';
      setTimeout(function () { delete no.dataset.sure; no.textContent = 'Từ chối'; }, 4000);
    });
  });

  var done = Array.prototype.slice.call(document.querySelectorAll('.lvt-done'));
  var labels = ['Tất cả'].concat(done.map(function (d) { return d.dataset.status; }).filter(function (s, i, a) { return a.indexOf(s) === i; }));
  if (labels.length < 3) return;
  var bar = row();
  labels.forEach(function (label, i) {
    var b = chip(label, function () {
      bar.querySelectorAll('button').forEach(function (x) { x.setAttribute('aria-pressed', x === b); });
      done.forEach(function (d) { d.classList.toggle('lvt-off', i > 0 && d.dataset.status !== label); });
    });
    b.setAttribute('aria-pressed', i === 0); bar.appendChild(b);
  });
  document.getElementById('h-done').after(bar);
})();
