// Trang Thời khóa biểu lớp: lọc môn, xem từng ngày trên điện thoại, khung sửa tiết, giữ vị trí cuộn.
(function () {
  var root = document.querySelector('.tkb');
  if (!root) return;
  var all = function (s) { return Array.prototype.slice.call(root.querySelectorAll(s)); };

  // Tô sáng một môn
  var chips = all('.tkb-chip');
  chips.forEach(function (chip) {
    chip.addEventListener('click', function () {
      var on = chip.getAttribute('aria-pressed') !== 'true';
      chips.forEach(function (c) { c.setAttribute('aria-pressed', String(on && c === chip)); });
      all('.adm-tt-cell').forEach(function (cell) {
        cell.classList.toggle('is-dim', on && cell.dataset.subject !== chip.dataset.subject);
      });
    });
  });

  // Điện thoại: mỗi lần một ngày
  var tabs = all('.tkb-days button');
  function show(day) {
    tabs.forEach(function (t) { t.setAttribute('aria-pressed', String(t.dataset.day === day)); });
    all('[data-col]').forEach(function (c) { c.classList.toggle('is-shown', c.dataset.col === day); });
    try { sessionStorage.setItem('tkb-day', day); } catch (e) {}
  }
  if (tabs.length) {
    var saved = new URLSearchParams(location.search).get('thu');
    try { saved = saved || sessionStorage.getItem('tkb-day'); } catch (e) {}
    var first = tabs.filter(function (t) { return t.dataset.day === saved; })[0]
      || root.querySelector('.tkb-days [data-today]') || tabs[0];
    root.classList.add('has-day');
    show(first.dataset.day);
    tabs.forEach(function (t) { t.addEventListener('click', function () { show(t.dataset.day); }); });
  }

  // Giữ vị trí cuộn khi mở/đóng khung sửa (trang tải lại)
  var box = root.querySelector('.tkb-scroll');
  root.addEventListener('click', remember);
  function remember(e) {
    if (!e.target.closest('a, button[type="submit"]')) return;
    try { sessionStorage.setItem('tkb-scroll', JSON.stringify([scrollY, box ? box.scrollTop : 0])); } catch (err) {}
  }
  addEventListener('load', function () {
    try {
      var pos = JSON.parse(sessionStorage.getItem('tkb-scroll'));
      sessionStorage.removeItem('tkb-scroll');
      if (pos) { scrollTo(0, pos[0]); if (box) box.scrollTop = pos[1]; }
    } catch (e) {}
  });

  // Khung sửa: đưa ra body để luôn bám cạnh màn hình; Esc để đóng
  var drawer = document.getElementById('sua');
  if (drawer) {
    document.body.appendChild(drawer);
    drawer.addEventListener('click', remember);
    var close = drawer.querySelector('.adm-card-head a');
    var field = drawer.querySelector('select');
    if (field) field.focus({ preventScroll: true });
    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && close && !document.querySelector('.modal.show, dialog[open]')) close.click();
    });
  }
})();
