// Bảng nhập điểm (Thẻ 11 N6b): lưu và xóa ô điểm bằng fetch không tải lại trang, phím mũi tên di chuyển giữa các ô.
// Đường lui: nếu JS lỗi hoặc không chạy, các form POST thường vẫn hoạt động như cũ.
(function () {
  'use strict';

  var table = document.querySelector('[data-score-table]');
  if (!table || !window.fetch || !window.FormData) return;

  var statusEl = document.querySelector('[data-score-status]');

  function say(text, state) {
    if (!statusEl) return;
    statusEl.textContent = text;
    if (state) statusEl.dataset.state = state;
    else delete statusEl.dataset.state;
    // Kết quả lưu / xóa điểm: báo thêm ở góc phải
    if (state && window.toast) window.toast(text, state === 'error', 'score');
  }

  function isDelete(form) {
    return !!form.querySelector('input[name="_method"]');
  }

  function labelOf(input) {
    return (input.getAttribute('aria-label') || 'ô điểm').replace(/^Nhập /, '');
  }

  // Cập nhật "N ô trống" ở đầu cột theo số thay đổi (không đếm lại, vì bảng có thể đang lọc).
  function bump(cell, delta) {
    var head = table.tHead && table.tHead.rows[0];
    var th = head && head.cells[cell.cellIndex];
    var el = th && th.querySelector('.score-empty-count');
    if (!el) return;
    var match = /\d+/.exec(el.textContent);
    var n = (match ? parseInt(match[0], 10) : 0) + delta;
    if (n < 0) n = 0;
    el.textContent = n > 0 ? n + ' ô trống' : 'Đã đủ';
  }

  // Cập nhật khung "Công bố N điểm nháp". Nếu trang vừa tải chưa có khung thì hiện lời nhắc tải lại.
  function drafts(count) {
    var form = document.querySelector('[data-draft-form]');
    var note = document.querySelector('[data-draft-reload]');
    if (form) {
      var number = form.querySelector('[data-draft-count]');
      var button = form.querySelector('[data-draft-button]');
      if (number) number.textContent = count;
      if (button) button.textContent = 'Công bố ' + count + ' điểm nháp';
      form.classList.toggle('d-none', count === 0);
    } else if (note) {
      note.classList.toggle('d-none', count === 0);
    }
  }

  function problem(res, data) {
    if (res.status === 422 && data && data.errors) {
      var key = Object.keys(data.errors)[0];
      return data.errors[key][0];
    }
    if (res.status === 419) return 'Phiên làm việc đã hết hạn. Hãy tải lại trang rồi nhập lại.';
    if (res.status === 401) return 'Bạn đã bị đăng xuất. Hãy đăng nhập lại.';
    if (res.status === 403) return 'Không sửa được ô này (điểm đã công bố hoặc học kỳ đã khóa). Hãy tải lại trang.';
    if (res.status === 429) return 'Bạn thao tác quá nhanh. Đợi một lát rồi thử lại.';
    return 'Chưa lưu được (mã ' + res.status + '). Hãy thử lại.';
  }

  function fail(input, text) {
    input.setAttribute('aria-invalid', 'true');
    say('Lỗi: ' + text, 'error');
  }

  function busy(form, capsule, on) {
    if (on) form.dataset.busy = '1';
    else delete form.dataset.busy;
    if (capsule) capsule.classList.toggle('is-saving', on);
  }

  function send(form) {
    return fetch(form.action, {
      method: 'POST',
      body: new FormData(form),
      credentials: 'same-origin',
      headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
    }).then(function (res) {
      return res.json().catch(function () { return null; }).then(function (data) {
        return { res: res, data: data };
      });
    });
  }

  // Sau lần lưu đầu của một ô, ô cần có nút Xóa (trang được vẽ lúc ô còn trống nên chưa có).
  function ensureDelete(capsule, saveForm, url, input) {
    var existing = capsule.querySelector('.score-form input[name="_method"]');
    if (existing) {
      existing.form.action = url;
      return;
    }
    var token = saveForm.querySelector('input[name="_token"]');
    if (!token) return;

    var form = document.createElement('form');
    form.className = 'score-form';
    form.method = 'POST';
    form.action = url;

    [['_token', token.value], ['_method', 'DELETE']].forEach(function (pair) {
      var hidden = document.createElement('input');
      hidden.type = 'hidden';
      hidden.name = pair[0];
      hidden.value = pair[1];
      form.appendChild(hidden);
    });

    var button = document.createElement('button');
    button.type = 'submit';
    button.className = 'btn btn-sm score-delete';
    button.textContent = 'Xóa';
    button.setAttribute('aria-label', 'Xóa ' + labelOf(input));
    form.appendChild(button);

    capsule.appendChild(form);
  }

  function onSave(form) {
    var input = form.querySelector('.score-input');
    var cell = form.closest('td');
    var capsule = form.closest('.score-capsule');
    var value = input.value.trim();

    if (value === '') {
      fail(input, 'Hãy nhập điểm trước khi lưu.');
      return;
    }
    if (value === input.getAttribute('value')) {
      say('Điểm không đổi.');
      return;
    }

    var wasEmpty = input.getAttribute('value') === '';
    busy(form, capsule, true);
    say('Đang lưu...');

    send(form).then(function (r) {
      if (r.res.ok && r.data) {
        input.value = r.data.value;
        input.setAttribute('value', r.data.value);
        input.removeAttribute('aria-invalid');
        if (wasEmpty) bump(cell, -1);
        ensureDelete(capsule, form, r.data.delete_url, input);
        drafts(r.data.draft_count);
        say('Đã lưu ' + labelOf(input) + '.', 'ok');
      } else {
        fail(input, problem(r.res, r.data));
      }
    }).catch(function () {
      fail(input, 'Mất kết nối, chưa lưu được. Hãy thử lại.');
    }).then(function () {
      busy(form, capsule, false);
    });
  }

  function onDelete(form) {
    var capsule = form.closest('.score-capsule');
    var cell = form.closest('td');
    var input = capsule.querySelector('.score-input');

    busy(form, capsule, true);
    say('Đang xóa...');

    send(form).then(function (r) {
      if (r.res.ok && r.data) {
        input.value = '';
        input.setAttribute('value', '');
        input.removeAttribute('aria-invalid');
        bump(cell, 1);
        drafts(r.data.draft_count);
        form.remove();
        say('Đã xóa ' + labelOf(input) + '.', 'ok');
      } else {
        fail(input, problem(r.res, r.data));
        busy(form, capsule, false);
      }
    }).catch(function () {
      fail(input, 'Mất kết nối, chưa xóa được. Hãy thử lại.');
      busy(form, capsule, false);
    });
  }

  table.addEventListener('submit', function (event) {
    var form = event.target;
    if (!form.classList || !form.classList.contains('score-form')) return;

    event.preventDefault();
    if (form.dataset.busy) return;

    if (isDelete(form)) onDelete(form);
    else onSave(form);
  });

  // Phím mũi tên: lên và xuống đổi dòng cùng cột; trái và phải đổi cột khi con trỏ ở mép ô.
  function neighbour(input, rowStep, colStep) {
    var cell = input.closest('td');
    var row = cell.parentElement;

    if (colStep !== 0) {
      var i = cell.cellIndex + colStep;
      while (i >= 0 && i < row.cells.length) {
        var found = row.cells[i].querySelector('.score-input');
        if (found) return found;
        i += colStep;
      }
      return null;
    }

    var r = row;
    while ((r = rowStep > 0 ? r.nextElementSibling : r.previousElementSibling)) {
      var c = r.cells[cell.cellIndex];
      var other = c && c.querySelector('.score-input');
      if (other) return other;
    }
    return null;
  }

  table.addEventListener('keydown', function (event) {
    var input = event.target;
    if (!input.classList || !input.classList.contains('score-input')) return;
    if (event.altKey || event.ctrlKey || event.metaKey || event.shiftKey || event.isComposing) return;

    var target = null;

    if (event.key === 'ArrowDown') target = neighbour(input, 1, 0);
    else if (event.key === 'ArrowUp') target = neighbour(input, -1, 0);
    else if (event.key === 'ArrowLeft' && input.selectionStart === 0) target = neighbour(input, 0, -1);
    else if (event.key === 'ArrowRight' && input.selectionEnd === input.value.length) target = neighbour(input, 0, 1);
    else return;

    event.preventDefault();
    if (target) {
      target.focus();
      target.select();
    }
  });
})();