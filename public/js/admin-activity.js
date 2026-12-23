/* Nhật ký: mở / đóng tất cả phần Chi tiết */
(function () {
  var button = document.querySelector('.act-all');
  var list = Array.prototype.slice.call(document.querySelectorAll('.act details'));
  if (!button || !list.length) return;
  button.hidden = false;
  function label() {
    button.textContent = list.every(function (d) { return d.open; }) ? 'Đóng tất cả chi tiết' : 'Mở tất cả chi tiết';
  }
  button.addEventListener('click', function () {
    var open = !list.every(function (d) { return d.open; });
    list.forEach(function (d) { d.open = open; });
    label();
  });
  list.forEach(function (d) { d.addEventListener('toggle', label); });
})();

/* Chiều cao khung danh sách = phần màn hình còn lại */
(function () {
  var root = document.querySelector('.act');
  if (!root) return;
  var list = root.querySelector(':scope > section');
  function fit() {
    var bottom = 0;
    for (var el = root.parentElement; el && el !== document.documentElement; el = el.parentElement) {
      var s = getComputedStyle(el);
      bottom += parseFloat(s.paddingBottom) + parseFloat(s.marginBottom);
    }
    var h = window.innerHeight - (list.getBoundingClientRect().top + window.scrollY) - bottom - 2;
    // Màn hình quá thấp thì để trang cuộn bình thường
    if (h > 200) root.style.setProperty('--act-h', Math.floor(h) + 'px');
    else root.style.removeProperty('--act-h');
  }
  window.addEventListener('resize', fit);
  window.addEventListener('load', fit);
  fit();
})();
