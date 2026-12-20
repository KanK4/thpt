/* Trang nhận xét (môn học + học bạ): đếm ký tự, tự giãn ô nhập, lọc, tiến độ, Ctrl+S, cảnh báo chưa lưu */
(function () {
  'use strict';
  var root = document.querySelector('[data-cmt]');
  if (!root) return;
  var form = root.querySelector('[data-cmt-form]');
  if (!form) return;

  var max = parseInt(root.getAttribute('data-max'), 10) || 1000;
  var items = [].slice.call(root.querySelectorAll('[data-cmt-item]'));
  var filledEl = root.querySelector('[data-cmt-filled]');
  var barEl = root.querySelector('[data-cmt-bar]');
  var barWrap = root.querySelector('[role="progressbar"]');
  var dirtyEl = root.querySelector('[data-cmt-dirty]');
  var noneEl = root.querySelector('[data-cmt-none]');
  var chips = [].slice.call(root.querySelectorAll('[data-cmt-filter]'));
  var filter = 'all', dirty = false, submitting = false;

  function grow(t) {
    t.style.height = 'auto';
    t.style.height = Math.min(t.scrollHeight + 2, 320) + 'px';
  }

  function refreshItem(item) {
    var t = item.querySelector('[data-cmt-text]');
    var c = item.querySelector('[data-cmt-count]');
    var len = t.value.length;
    if (c) {
      c.textContent = len + '/' + max;
      c.classList.toggle('is-warn', len >= max * 0.9);
    }
    var filled = t.value.trim() !== '';
    var saved = (t.getAttribute('data-saved') || '');
    var changed = t.value !== saved;
    var willDelete = !filled && saved.trim() !== '';
    item.classList.toggle('is-filled', filled);
    item.classList.toggle('is-deleting', willDelete);
    var st = item.querySelector('[data-cmt-state]');
    if (st) st.hidden = !willDelete;
    var ed = item.querySelector('[data-cmt-edit]');
    var del = item.querySelector('[data-cmt-delete]');
    var undo = item.querySelector('[data-cmt-undo]');
    if (ed) ed.hidden = !filled;
    if (del) del.hidden = !filled;
    if (undo) undo.hidden = !changed;
  }

  function applyFilter() {
    var shown = 0;
    items.forEach(function (it) {
      var f = it.classList.contains('is-filled');
      var ok = filter === 'all' || (filter === 'filled' ? f : !f);
      it.hidden = !ok;
      if (ok) shown++;
    });
    if (noneEl) noneEl.hidden = shown !== 0;
  }

  function refreshProgress() {
    var n = items.filter(function (it) { return it.classList.contains('is-filled'); }).length;
    if (filledEl) filledEl.textContent = n;
    if (barEl) barEl.style.width = (items.length ? Math.round(n / items.length * 100) : 0) + '%';
    if (barWrap) barWrap.setAttribute('aria-valuenow', n);
  }

  items.forEach(function (it) {
    var t = it.querySelector('[data-cmt-text]');
    if (!t) return;
    refreshItem(it);
    grow(t);
    t.addEventListener('input', function () {
      dirty = true;
      if (dirtyEl) dirtyEl.hidden = false;
      refreshItem(it);
      grow(t);
      refreshProgress();
      /* Không lọc lại ngay khi đang gõ để ô không biến mất giữa chừng */
    });
  });

  function touch(it, t) {
    dirty = true;
    if (dirtyEl) dirtyEl.hidden = false;
    refreshItem(it);
    grow(t);
    refreshProgress();
  }

  /* Sửa / Xóa / Hoàn tác từng nhận xét */
  items.forEach(function (it) {
    var t = it.querySelector('[data-cmt-text]');
    if (!t) return;
    var ed = it.querySelector('[data-cmt-edit]');
    var del = it.querySelector('[data-cmt-delete]');
    var undo = it.querySelector('[data-cmt-undo]');
    if (ed) ed.addEventListener('click', function () {
      t.focus();
      t.setSelectionRange(t.value.length, t.value.length);
    });
    if (del) del.addEventListener('click', function () {
      t.value = '';
      touch(it, t);
      t.focus();
    });
    if (undo) undo.addEventListener('click', function () {
      t.value = t.getAttribute('data-saved') || '';
      touch(it, t);
    });
  });

  chips.forEach(function (chip) {
    chip.addEventListener('click', function () {
      filter = chip.getAttribute('data-cmt-filter');
      chips.forEach(function (c) { c.classList.toggle('is-active', c === chip); });
      applyFilter();
    });
  });

  /* Ctrl/Cmd + S để lưu */
  document.addEventListener('keydown', function (e) {
    if ((e.ctrlKey || e.metaKey) && (e.key === 's' || e.key === 'S')) {
      e.preventDefault();
      if (typeof form.requestSubmit === 'function') form.requestSubmit(); else form.submit();
    }
  });

  /* Cảnh báo rời trang khi chưa lưu */
  form.addEventListener('submit', function () { submitting = true; });
  window.addEventListener('beforeunload', function (e) {
    if (dirty && !submitting) { e.preventDefault(); e.returnValue = ''; }
  });

  /* Hiệu ứng khi gửi: khóa nút để tránh bấm đúp */
  form.addEventListener('submit', function (e) {
    var btn = e.submitter;
    if (btn) { btn.classList.add('is-loading'); }
    setTimeout(function () {
      form.querySelectorAll('button[type="submit"]').forEach(function (b) { b.disabled = true; });
    }, 0);
  });

  /* Gợi ý AI vừa điền: tô sáng ô được điền */
  document.querySelectorAll('.cmt-item:has(.ds-badge) .cmt-field').forEach(function (el) {
    el.classList.add('is-suggested');
  });

  window.addEventListener('pageshow', function () {
    form.querySelectorAll('button[type="submit"]').forEach(function (b) { b.disabled = false; b.classList.remove('is-loading'); });
    submitting = false;
  });
})();
