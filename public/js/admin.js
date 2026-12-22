// Giao diện quản trị (Việc 1): menu cuộn, thông báo tự đóng, hộp xác nhận, lọc, kéo thả tệp, sao chép, hiệu ứng.
(function () {
  'use strict';

  var reduce = matchMedia('(prefers-reduced-motion: reduce)').matches;
  document.documentElement.classList.remove('no-js');

  function $(sel, ctx) { return (ctx || document).querySelector(sel); }
  function $$(sel, ctx) { return Array.prototype.slice.call((ctx || document).querySelectorAll(sel)); }

  document.addEventListener('DOMContentLoaded', function () {
    navScroll();
    flash();
    confirmDialog();
    revealOnScroll();
    countUp();
    timebars();
    filters();
    dropzone();
    reasonCounters();
    copyButtons();
    pwToggle();
    lockSubmit();
    rowsEditor();
    csvDownload();
    composeForm();
    autoSubmit();
  });

  // Thanh bên (Việc 3): ngăn kéo trên điện thoại/iPad, nút thu gọn trên máy tính (nhớ lựa chọn)
  function navScroll() {
    var shell = $('#adm-shell');
    if (!shell) return;
    var scrim = $('.adm-scrim', shell);
    var openBtn = $('[data-nav-open]', shell);
    var side = $('#adm-side');
    var desktop = matchMedia('(min-width: 1100px)');

    var current = $('.adm-nav [aria-current="page"]');
    var nav = $('.adm-nav', side);
    if (current && nav) {
      nav.scrollTop = Math.max(0, current.offsetTop - nav.clientHeight / 2);
    }

    function setOpen(open) {
      shell.classList.toggle('nav-open', open);
      if (openBtn) openBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
      document.body.style.overflow = open ? 'hidden' : '';
      if (scrim) {
        if (open) {
          scrim.hidden = false;
          requestAnimationFrame(function () { scrim.classList.add('is-open'); });
        } else {
          scrim.classList.remove('is-open');
          setTimeout(function () { if (!shell.classList.contains('nav-open')) scrim.hidden = true; }, 260);
        }
      }
      if (open && current) current.focus({ preventScroll: true });
    }

    $$('[data-nav-open]', shell).forEach(function (b) { b.addEventListener('click', function () { setOpen(true); }); });
    $$('[data-nav-close]', shell).forEach(function (b) { b.addEventListener('click', function () { setOpen(false); }); });
    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && shell.classList.contains('nav-open')) { setOpen(false); if (openBtn) openBtn.focus(); }
    });
    $$('.adm-nav-link', shell).forEach(function (a) {
      a.addEventListener('click', function () { if (!desktop.matches) setOpen(false); });
    });
    var onChange = function () { if (desktop.matches) setOpen(false); };
    if (desktop.addEventListener) desktop.addEventListener('change', onChange);

    // Vuốt sang trái để đóng ngăn kéo (cảm ứng)
    var x0 = null;
    side.addEventListener('touchstart', function (e) { x0 = e.touches[0].clientX; }, { passive: true });
    side.addEventListener('touchend', function (e) {
      if (x0 !== null && x0 - e.changedTouches[0].clientX > 70) setOpen(false);
      x0 = null;
    }, { passive: true });

    // Thu gọn trên máy tính
    var btn = $('#adm-collapse');
    var KEY = 'adm.side.collapsed';
    function collapsed(on) {
      shell.classList.toggle('is-collapsed', on);
      if (btn) {
        btn.setAttribute('aria-pressed', on ? 'true' : 'false');
        var t = $('span', btn);
        if (t) t.textContent = on ? 'Mở rộng menu' : 'Thu gọn menu';
      }
    }
    try { collapsed(localStorage.getItem(KEY) === '1'); } catch (e) { collapsed(false); }
    if (btn) btn.addEventListener('click', function () {
      var on = !shell.classList.contains('is-collapsed');
      collapsed(on);
      try { localStorage.setItem(KEY, on ? '1' : '0'); } catch (e) { /* bỏ qua */ }
    });
  }


  // Soạn thông báo (Việc 4): chọn nhóm nhận, đếm người nhận, xem trước, đổi nội dung hộp xác nhận
  function composeForm() {
    var form = $('#adm-compose');
    if (!form) return;
    var counts = JSON.parse(form.dataset.counts || '{}');
    var classes = JSON.parse(form.dataset.classes || '{}');
    var hidden = $('#adm-audience');
    var pick = $('#adm-classpick');
    var select = $('#class_id');
    var recip = $('#adm-recip');
    var title = $('#title');
    var body = $('#body');
    var CLASS_ALL = 'class_all';

    function isClass(v) { return v.indexOf('class_') === 0; }
    function fmt(n) { return String(n).replace(/\B(?=(\d{3})+(?!\d))/g, '.'); }

    $$('[data-aud-count]').forEach(function (el) {
      var v = el.dataset.audCount;
      if (counts.school && counts.school[v] !== undefined) el.textContent = fmt(counts.school[v]) + ' người';
      else el.textContent = 'Chọn lớp';
    });

    function recipients() {
      var v = hidden.value;
      if (!isClass(v)) return (counts.school || {})[v] || 0;
      var c = (counts.classes || {})[select.value];
      return c ? (c[v] || 0) : null;
    }

    function audienceLabel() {
      var main = $('[data-aud-main]:checked');
      var label = main ? $('b', main.parentNode).textContent : '';
      if (isClass(hidden.value)) {
        var sub = $('[data-aud-sub][aria-pressed="true"]');
        var cls = classes[select.value];
        return 'Lớp ' + (cls || '…') + (sub && hidden.value !== CLASS_ALL ? ' · ' + sub.textContent.toLowerCase() : '');
      }
      return label;
    }

    function refresh() {
      var n = recipients();
      if (n === null) {
        recip.textContent = 'Hãy chọn lớp';
        recip.classList.add('is-zero');
      } else {
        recip.textContent = 'Sẽ gửi tới ' + fmt(n) + ' tài khoản';
        recip.classList.toggle('is-zero', n === 0);
      }
      form.dataset.confirm = 'Gửi tới ' + audienceLabel() + (n === null ? '' : ' (' + fmt(n) + ' tài khoản)') + '? Thông báo đã gửi không thu hồi được.';
      $('#pv-to').textContent = 'Gửi tới: ' + audienceLabel();
      var t = title.value.trim(), b = body.value.trim();
      $('#pv-title').textContent = t || 'Tiêu đề thông báo';
      $('#pv-body').textContent = b || 'Nội dung sẽ hiện ở đây khi bạn soạn.';
      $('.adm-pv-card').classList.toggle('is-empty', !t && !b);
      $('#adm-body-count').textContent = body.value.length + '/' + body.getAttribute('maxlength');
    }

    function setMain(v) {
      if (v === CLASS_ALL) {
        var sub = $('[data-aud-sub][aria-pressed="true"]');
        hidden.value = sub ? sub.dataset.audSub : CLASS_ALL;
        pick.hidden = false;
      } else {
        hidden.value = v;
        pick.hidden = true;
      }
      refresh();
    }

    $$('[data-aud-main]').forEach(function (r) {
      r.addEventListener('change', function () { setMain(r.value); });
    });
    $$('[data-aud-sub]').forEach(function (b) {
      b.addEventListener('click', function () {
        $$('[data-aud-sub]').forEach(function (x) {
          var on = x === b;
          x.setAttribute('aria-pressed', on ? 'true' : 'false');
          x.setAttribute('aria-checked', on ? 'true' : 'false');
        });
        hidden.value = b.dataset.audSub;
        refresh();
      });
    });
    select.addEventListener('change', refresh);
    [title, body].forEach(function (el) { el.addEventListener('input', refresh); });

    // Số lượng từng lớp hiện ngay trong danh sách chọn lớp theo nhóm đang chọn
    refresh();
  }


  // Việc 5: ô chọn có data-autosubmit tự gửi form khi đổi; cuộn tới khung sửa tiết nếu có
  function autoSubmit() {
    $$('[data-autosubmit]').forEach(function (el) {
      el.addEventListener('change', function () { if (el.form) el.form.submit(); });
    });
    var edit = $('#sua');
    if (edit) edit.scrollIntoView({ block: 'center', behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' });
  }

  // Thông báo: nút đóng, thông báo thành công tự mờ sau 8 giây
  function flash() {
    $$('.adm-flash').forEach(function (box) {
      var close = document.createElement('button');
      close.type = 'button';
      close.className = 'adm-flash-x';
      close.setAttribute('aria-label', 'Đóng thông báo');
      close.innerHTML = '&times;';
      box.appendChild(close);
      function hide() {
        box.classList.add('is-gone');
        setTimeout(function () { box.remove(); }, 450);
      }
      close.addEventListener('click', hide);
      if (box.getAttribute('role') === 'status') setTimeout(hide, 8000);
    });
  }

  // Hộp xác nhận cho form có data-confirm (không có JS thì form gửi thẳng như cũ)
  function confirmDialog() {
    var forms = $$('form[data-confirm]');
    if (!forms.length || typeof HTMLDialogElement === 'undefined') return;

    var dialog = document.createElement('dialog');
    dialog.className = 'adm-dialog';
    dialog.setAttribute('aria-labelledby', 'adm-dlg-title');
    dialog.innerHTML =
      '<form method="dialog">' +
      '<h2 id="adm-dlg-title"></h2><p></p>' +
      '<div class="adm-dialog-actions">' +
      '<button class="ds-btn ds-btn--soft" value="cancel">Hủy</button>' +
      '<button class="ds-btn ds-btn--primary" value="ok"></button>' +
      '</div></form>';
    document.body.appendChild(dialog);

    var pending = null;
    forms.forEach(function (form) {
      form.addEventListener('submit', function (event) {
        if (form.dataset.confirmed === '1') return;
        // Ô lý do chưa hợp lệ thì để trình duyệt báo lỗi trước
        if (!form.checkValidity()) return;
        event.preventDefault();
        pending = form;
        $('h2', dialog).textContent = form.dataset.confirmTitle || 'Xác nhận thao tác';
        $('p', dialog).textContent = form.dataset.confirm;
        var ok = $('button[value="ok"]', dialog);
        ok.textContent = form.dataset.confirmOk || 'Đồng ý';
        ok.className = 'ds-btn ' + (form.dataset.confirmDanger ? 'ds-btn--danger' : 'ds-btn--primary');
        dialog.showModal();
      });
    });

    dialog.addEventListener('close', function () {
      if (dialog.returnValue === 'ok' && pending) {
        pending.dataset.confirmed = '1';
        if (pending.requestSubmit) pending.requestSubmit(); else pending.submit();
      }
      pending = null;
      dialog.returnValue = '';
    });
  }

  function revealOnScroll() {
    var items = $$('.adm-reveal');
    if (!items.length) return;
    if (reduce || !('IntersectionObserver' in window)) {
      items.forEach(function (el) { el.classList.add('is-in'); });
      return;
    }
    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (entry) {
        if (entry.isIntersecting) {
          entry.target.classList.add('is-in');
          io.unobserve(entry.target);
        }
      });
    }, { threshold: 0.08 });
    items.forEach(function (el, i) {
      el.style.transitionDelay = Math.min(i, 8) * 40 + 'ms';
      io.observe(el);
    });
  }

  // Số liệu đếm lên
  function countUp() {
    if (reduce) return;
    $$('[data-count]').forEach(function (el) {
      var target = parseInt(el.dataset.count, 10);
      if (!target || target < 2) return;
      var start = performance.now();
      var dur = 700;
      (function tick(now) {
        var p = Math.min(1, (now - start) / dur);
        el.textContent = Math.round(target * (1 - Math.pow(1 - p, 3))).toLocaleString('vi-VN');
        if (p < 1) requestAnimationFrame(tick);
      })(start);
    });
  }

  function timebars() {
    $$('.adm-timebar > span[data-pct]').forEach(function (bar) {
      var pct = bar.dataset.pct;
      if (reduce) { bar.style.width = pct + '%'; return; }
      requestAnimationFrame(function () { requestAnimationFrame(function () { bar.style.width = pct + '%'; }); });
    });
  }

  // Chip lọc: nút có data-filter, mục có data-state
  function filters() {
    $$('[data-filter-group]').forEach(function (group) {
      var scope = document.getElementById(group.dataset.filterGroup) || document;
      var chips = $$('[data-filter]', group);
      chips.forEach(function (chip) {
        chip.addEventListener('click', function () {
          var want = chip.dataset.filter;
          chips.forEach(function (c) { c.setAttribute('aria-pressed', String(c === chip)); });
          $$('[data-state]', scope).forEach(function (item) {
            item.hidden = want !== 'all' && item.dataset.state !== want;
          });
        });
      });
    });
  }

  // Kéo thả tệp CSV
  function dropzone() {
    $$('.adm-drop').forEach(function (zone) {
      var input = $('input[type=file]', zone);
      var form = zone.closest('form');
      var submit = form ? $('[type=submit]', form) : null;
      var name = $('.adm-file-name', zone);
      var hint = $('.adm-drop-hint', zone);
      if (!input) return;
      if (submit) submit.disabled = true;

      function show() {
        var f = input.files && input.files[0];
        zone.classList.toggle('has-file', !!f);
        if (submit) submit.disabled = !f;
        if (name) name.textContent = f ? f.name + ' (' + Math.max(1, Math.round(f.size / 1024)) + ' KB)' : '';
        if (hint) hint.hidden = !!f;
      }
      input.addEventListener('change', show);
      ['dragenter', 'dragover'].forEach(function (ev) {
        zone.addEventListener(ev, function (e) { e.preventDefault(); zone.classList.add('is-over'); });
      });
      ['dragleave', 'drop'].forEach(function (ev) {
        zone.addEventListener(ev, function () { zone.classList.remove('is-over'); });
      });
      show();
    });
  }

  // Ô lý do mở khóa: đếm ký tự, đổi màu khi đủ độ dài tối thiểu
  function reasonCounters() {
    $$('.adm-reason').forEach(function (box) {
      var input = $('input', box);
      var out = $('.adm-reason-count', box);
      if (!input || !out) return;
      var min = parseInt(input.getAttribute('minlength') || '0', 10);
      function update() {
        var n = input.value.trim().length;
        out.textContent = n + '/' + input.getAttribute('maxlength');
        out.classList.toggle('is-ok', n >= min);
      }
      input.addEventListener('input', update);
      update();
    });
  }

  function copyButtons() {
    $$('[data-copy]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var text = btn.dataset.copy;
        function done() {
          btn.classList.add('is-done');
          var old = btn.textContent;
          btn.textContent = '✓';
          setTimeout(function () { btn.classList.remove('is-done'); btn.textContent = old; }, 1400);
        }
        if (navigator.clipboard && navigator.clipboard.writeText) {
          navigator.clipboard.writeText(text).then(done, function () {});
        } else {
          var ta = document.createElement('textarea');
          ta.value = text; document.body.appendChild(ta); ta.select();
          try { document.execCommand('copy'); done(); } catch (e) { /* bỏ qua */ }
          ta.remove();
        }
      });
    });
  }

  // Nút hiện/ẩn toàn bộ mật khẩu ở trang kết quả
  function pwToggle() {
    var btn = $('[data-pw-toggle]');
    if (!btn) return;
    var cells = $$('.adm-pw');
    function set(hidden) {
      cells.forEach(function (c) { c.classList.toggle('adm-pw-hidden', hidden); });
      btn.setAttribute('aria-pressed', String(!hidden));
      btn.textContent = hidden ? 'Hiện mật khẩu' : 'Ẩn mật khẩu';
    }
    btn.hidden = false;
    set(true);
    btn.addEventListener('click', function () { set(btn.getAttribute('aria-pressed') === 'true'); });
  }

  // Khóa nút sau khi gửi để không gửi hai lần
  function lockSubmit() {
    $$('form').forEach(function (form) {
      if (form.hasAttribute('data-confirm')) {
        form.addEventListener('submit', function () {
          if (form.dataset.confirmed !== '1' && form.checkValidity()) return;
          markBusy(form);
        });
        return;
      }
      form.addEventListener('submit', function () { markBusy(form); });
    });
    function markBusy(form) {
      setTimeout(function () {
        $$('button[type=submit]', form).forEach(function (b) { b.classList.add('is-busy'); });
      }, 0);
    }
    // Quay lại bằng nút Back không để nút kẹt trạng thái bận
    addEventListener('pageshow', function (e) {
      if (e.persisted) $$('.is-busy').forEach(function (b) { b.classList.remove('is-busy'); });
    });
  }

  // Bảng nhập nhiều dòng: thêm và xóa dòng (không có JS vẫn dùng được 3 dòng sẵn)
  function rowsEditor() {
    var host = $('[data-rows-host]');
    var tpl = $('template[data-row-template]');
    var add = $('[data-add-row]');
    if (!host || !tpl || !add) return;
    var next = parseInt(host.dataset.next || '0', 10);

    function renumber() {
      $$('[data-row]', host).forEach(function (row, i) {
        var n = $('.adm-formrow-n', row);
        if (n) n.textContent = String(i + 1);
      });
    }
    add.addEventListener('click', function () {
      var count = $$('[data-row]', host).length;
      if (count >= 100) return;
      var html = tpl.innerHTML.replace(/__I__/g, String(next)).replace(/__N__/g, String(count + 1));
      next += 1;
      host.insertAdjacentHTML('beforeend', html);
      var first = $$('[data-row]', host).pop().querySelector('input');
      if (first) first.focus();
    });
    host.addEventListener('click', function (e) {
      var btn = e.target.closest('[data-remove-row]');
      if (!btn) return;
      var rows = $$('[data-row]', host);
      if (rows.length <= 1) {
        $$('input', rows[0]).forEach(function (i) { i.value = ''; });
        return;
      }
      btn.closest('[data-row]').remove();
      renumber();
    });
  }

  // Tải CSV ngay trên trình duyệt từ dữ liệu đang hiện (máy chủ không lưu mật khẩu)
  function csvDownload() {
    $$('[data-csv-download]').forEach(function (btn) {
      var rows;
      try { rows = JSON.parse(btn.dataset.rows || '[]'); } catch (e) { return; }
      btn.hidden = false;
      btn.addEventListener('click', function () {
        function q(v) { return '"' + String(v).replace(/"/g, '""') + '"'; }
        var lines = [['loai', 'ho_ten', 'ten_dang_nhap', 'mat_khau'].join(',')];
        rows.forEach(function (r) { lines.push([q(r.label), q(r.full_name), q(r.username), q(r.password)].join(',')); });
        var blob = new Blob(['\ufeff' + lines.join('\r\n')], { type: 'text/csv;charset=utf-8' });
        var a = document.createElement('a');
        a.href = URL.createObjectURL(blob);
        a.download = btn.dataset.csvDownload || 'tai-khoan.csv';
        document.body.appendChild(a);
        a.click();
        setTimeout(function () { URL.revokeObjectURL(a.href); a.remove(); }, 500);
      });
    });
  }
})();

/* Việc 6: in lịch, bấm tên lớp để làm nổi các tiết của lớp đó. */
(function () {
  var chips = document.querySelectorAll('.adm-tt-chip');
  document.addEventListener('click', function (e) {
    if (e.target.closest('[data-print]')) { window.print(); return; }
    var chip = e.target.closest('.adm-tt-chip');
    if (!chip) { return; }
    var on = chip.getAttribute('aria-pressed') !== 'true';
    chips.forEach(function (c) { c.setAttribute('aria-pressed', String(on && c === chip)); });
    document.querySelectorAll('.adm-tt-cell[data-lop]').forEach(function (cell) {
      cell.classList.toggle('is-dim', on && cell.dataset.lop !== chip.dataset.lop);
    });
  });
})();

/* Việc 7: tìm, chọn tất cả và đếm học sinh cần chuyển lớp. */
(function () {
  var form = document.querySelector('[data-transfer]');
  if (!form) { return; }
  var boxes = Array.prototype.slice.call(form.querySelectorAll('input[name="students[]"]'));
  var out = form.querySelector('[data-count]');
  function count() { if (out) { out.textContent = boxes.filter(function (b) { return b.checked; }).length; } }
  form.addEventListener('input', function (e) {
    if (e.target.matches('[data-find]')) {
      var q = e.target.value.trim().toLowerCase();
      boxes.forEach(function (b) { b.parentNode.hidden = b.parentNode.textContent.toLowerCase().indexOf(q) === -1; });
    }
  });
  form.addEventListener('change', function (e) {
    if (e.target.matches('[data-all]')) {
      boxes.forEach(function (b) { if (!b.parentNode.hidden) { b.checked = e.target.checked; } });
    }
    count();
  });
  count();
})();
