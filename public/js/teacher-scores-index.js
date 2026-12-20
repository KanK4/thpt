// Trang Nhập điểm của giáo viên: danh sách lớp nằm trong khung cuộn vừa màn hình,
// có ô tìm kiếm và lọc theo khối. Tắt JavaScript thì trang cuộn bình thường, vẫn đủ nội dung.
(function () {
  'use strict';

  var fitQuery = matchMedia('(min-width: 992px) and (min-height: 560px)');

  document.addEventListener('DOMContentLoaded', function () {
    var scroll = document.querySelector('[data-assign-scroll]');
    if (!scroll) return;

    var wrap = document.querySelector('[data-assign-wrap]');
    var toolbar = document.querySelector('[data-assign-toolbar]');
    var search = document.querySelector('[data-assign-search]');
    var chipBox = document.querySelector('[data-assign-chips]');
    var count = document.querySelector('[data-assign-count]');
    var empty = document.querySelector('[data-assign-empty]');
    var rows = Array.prototype.slice.call(scroll.querySelectorAll('tbody tr'));

    // Khung cuộn cao đúng phần màn hình còn lại để cả trang vừa một màn hình.
    function fit() {
      if (!fitQuery.matches) {
        scroll.style.maxHeight = '';
        update();
        return;
      }
      var top = scroll.getBoundingClientRect().top + window.scrollY;
      var room = window.innerHeight - top - 30;
      scroll.style.maxHeight = Math.max(room, 240) + 'px';
      update();
    }

    function update() {
      var more = scroll.scrollHeight - scroll.clientHeight - scroll.scrollTop > 4;
      wrap.classList.toggle('has-more', more);
      wrap.classList.toggle('is-scrolled', scroll.scrollTop > 2);
    }

    // Tìm kiếm và lọc khối.
    var grade = '';
    function apply() {
      var term = search ? search.value.trim().toLowerCase() : '';
      var shown = 0;
      rows.forEach(function (row) {
        var okGrade = grade === '' || row.getAttribute('data-grade') === grade;
        var okText = term === '' || (row.getAttribute('data-search') || '').indexOf(term) !== -1;
        row.hidden = !(okGrade && okText);
        if (!row.hidden) shown += 1;
      });
      if (count) count.textContent = 'Hiển thị ' + shown + '/' + rows.length + ' lớp';
      if (empty) empty.hidden = shown > 0;
      scroll.hidden = shown === 0;
      scroll.scrollTop = 0;
      update();
    }

    function chip(label, value) {
      var button = document.createElement('button');
      button.type = 'button';
      button.className = 'tch-assign-chip';
      button.textContent = label;
      button.setAttribute('aria-pressed', String(value === grade));
      button.addEventListener('click', function () {
        grade = value;
        chipBox.querySelectorAll('button').forEach(function (other) {
          other.setAttribute('aria-pressed', String(other === button));
        });
        apply();
      });
      return button;
    }

    if (toolbar && rows.length > 1) {
      var grades = [];
      rows.forEach(function (row) {
        var g = row.getAttribute('data-grade');
        if (g && grades.indexOf(g) === -1) grades.push(g);
      });
      grades.sort(function (a, b) { return a - b; });

      chipBox.appendChild(chip('Tất cả', ''));
      if (grades.length > 1) {
        grades.forEach(function (g) { chipBox.appendChild(chip('Khối ' + g, g)); });
      } else {
        chipBox.hidden = true;
      }
      if (search) search.addEventListener('input', apply);
      toolbar.hidden = false;
      apply();
    }

    scroll.addEventListener('scroll', update, { passive: true });
    window.addEventListener('resize', fit);
    if (fitQuery.addEventListener) fitQuery.addEventListener('change', fit);
    if (document.fonts && document.fonts.ready) document.fonts.ready.then(fit);
    fit();
  });
})();
