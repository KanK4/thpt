// Trang Báo lịch của giáo viên: danh sách đã gửi nằm trong khung cuộn riêng, có ô tìm kiếm và lọc
// Tất cả / Sắp tới / Đã qua; form có bộ đếm ký tự và khóa nút khi đang gửi.
// Tắt JavaScript thì mọi thứ vẫn dùng được: form gửi bình thường, danh sách hiện đủ.
(function () {
  'use strict';

  var fitQuery = matchMedia('(min-width: 992px) and (min-height: 560px)');

  document.addEventListener('DOMContentLoaded', function () {
    initCounters();
    initForm();
    initList();
  });

  // ---- Bộ đếm ký tự cho Nội dung và Ghi chú ----
  function initCounters() {
    document.querySelectorAll('[data-hw-count-for]').forEach(function (badge) {
      var field = document.getElementById(badge.getAttribute('data-hw-count-for'));
      var max = parseInt(badge.getAttribute('data-max'), 10);
      if (!field || !max) return;

      function paint() {
        var len = field.value.length;
        badge.textContent = len + '/' + max;
        badge.classList.toggle('is-near', len >= max * 0.9);
        if (field.tagName === 'TEXTAREA') {
          field.style.height = 'auto';
          field.style.height = Math.min(field.scrollHeight + 2, 200) + 'px';
        }
      }
      badge.hidden = false;
      field.addEventListener('input', paint);
      paint();
    });
  }

  // ---- Khóa nút khi gửi để không gửi đôi ----
  function initForm() {
    document.querySelectorAll('[data-hw-form]').forEach(function (form) {
      var button = form.querySelector('[data-hw-submit]');
      var status = form.querySelector('[data-hw-status]');
      var sent = false;
      form.addEventListener('submit', function (event) {
        if (sent) {
          event.preventDefault();
          return;
        }
        if (!form.checkValidity()) return;
        sent = true;
        if (button) {
          button.setAttribute('aria-disabled', 'true');
          button.classList.add('is-busy');
          button.dataset.label = button.textContent;
          button.textContent = 'Đang gửi…';
        }
        if (status) status.textContent = 'Đang gửi báo lịch…';
      });
      // Quay lại bằng nút Back thì trang được khôi phục từ bộ nhớ đệm: mở khóa lại.
      window.addEventListener('pageshow', function (event) {
        if (!event.persisted || !sent) return;
        sent = false;
        if (button) {
          button.removeAttribute('aria-disabled');
          button.classList.remove('is-busy');
          if (button.dataset.label) button.textContent = button.dataset.label;
        }
        if (status) status.textContent = '';
      });
    });
  }

  // ---- Danh sách trong khung cuộn, tìm kiếm, lọc ----
  function initList() {
    var scroll = document.querySelector('[data-hw-scroll]');
    if (!scroll) return;

    var wrap = document.querySelector('[data-hw-wrap]');
    var toolbar = document.querySelector('[data-hw-toolbar]');
    var search = document.querySelector('[data-hw-search]');
    var chipBox = document.querySelector('[data-hw-chips]');
    var count = document.querySelector('[data-hw-count]');
    var empty = document.querySelector('[data-hw-empty]');
    var rows = Array.prototype.slice.call(scroll.querySelectorAll('tbody tr'));
    var state = '';

    // Khung cuộn cao đúng phần màn hình còn lại, nhưng không thấp hơn 15rem.
    function fit() {
      if (!fitQuery.matches) {
        scroll.style.maxHeight = '';
        update();
        return;
      }
      var top = scroll.getBoundingClientRect().top + window.scrollY;
      var room = window.innerHeight - top - 24;
      scroll.style.maxHeight = Math.max(room, 240) + 'px';
      update();
    }

    function update() {
      var more = scroll.scrollHeight - scroll.clientHeight - scroll.scrollTop > 4;
      wrap.classList.toggle('has-more', more);
      wrap.classList.toggle('is-scrolled', scroll.scrollTop > 2);
    }

    function apply() {
      var term = search ? search.value.trim().toLowerCase() : '';
      var shown = 0;
      rows.forEach(function (row) {
        var okState = state === '' || row.getAttribute('data-state') === state;
        var okText = term === '' || (row.getAttribute('data-search') || '').indexOf(term) !== -1;
        row.hidden = !(okState && okText);
        if (!row.hidden) shown += 1;
      });
      if (count) count.textContent = shown + '/' + rows.length + ' mục';
      if (empty) empty.hidden = shown > 0;
      scroll.hidden = shown === 0;
      scroll.scrollTop = 0;
      update();
    }

    function chip(label, value, total) {
      var button = document.createElement('button');
      button.type = 'button';
      button.className = 'tch-assign-chip';
      button.textContent = label + ' (' + total + ')';
      button.setAttribute('aria-pressed', String(value === state));
      button.addEventListener('click', function () {
        state = value;
        chipBox.querySelectorAll('button').forEach(function (other) {
          other.setAttribute('aria-pressed', String(other === button));
        });
        apply();
      });
      return button;
    }

    if (toolbar && rows.length > 1) {
      var past = rows.filter(function (r) { return r.getAttribute('data-state') === 'past'; }).length;
      var upcoming = rows.length - past;
      chipBox.appendChild(chip('Tất cả', '', rows.length));
      if (past > 0 && upcoming > 0) {
        chipBox.appendChild(chip('Sắp tới', 'upcoming', upcoming));
        chipBox.appendChild(chip('Đã qua', 'past', past));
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
  }
})();
