(function () {
  if (window.__extras) return;
  window.__extras = true;

  // Sao chép số điện thoại GVCN
  if (navigator.clipboard) {
    document.querySelectorAll('[data-copy]').forEach(function (btn) {
      btn.hidden = false;
      btn.addEventListener('click', function () {
        navigator.clipboard.writeText(btn.dataset.copy).then(function () {
          btn.textContent = 'Đã sao chép';
          setTimeout(function () { btn.textContent = 'Sao chép số'; }, 1800);
        });
      });
    });
  }

  // Đếm ký tự tin nhắn
  document.querySelectorAll('[data-count-to]').forEach(function (area) {
    var out = document.getElementById(area.dataset.countTo);
    area.addEventListener('input', function () { out.textContent = area.value.length + '/' + area.maxLength + ' ký tự'; });
  });

  // Đánh dấu "đã làm bài" không tải lại trang; lỗi mạng thì gửi form bình thường
  function progress() {
    var box = document.querySelector('[data-hw-progress]');
    if (!box) return;
    var all = document.querySelectorAll('[data-hw-toggle][data-upcoming] .hw-done');
    var done = document.querySelectorAll('[data-hw-toggle][data-upcoming] .hw-done[aria-pressed="true"]').length;
    box.querySelector('b').textContent = done + '/' + all.length + ' đã làm';
    box.querySelector('.ds-progress span').style.width = (all.length ? done * 100 / all.length : 0) + '%';
  }
  document.querySelectorAll('[data-hw-toggle]').forEach(function (form) {
    form.addEventListener('submit', function (e) {
      e.preventDefault();
      var btn = form.querySelector('button');
      btn.disabled = true;
      fetch(form.action, { method: 'POST', body: new FormData(form), headers: { Accept: 'application/json' } })
        .then(function (r) { if (!r.ok) throw new Error(); return r.json(); })
        .then(function (data) {
          btn.disabled = false;
          btn.setAttribute('aria-pressed', data.done ? 'true' : 'false');
          btn.querySelector('span').textContent = data.done ? 'Đã làm' : 'Đánh dấu đã làm';
          form.closest('li').classList.toggle('is-done', data.done);
          form.querySelector('[name=done]').value = data.done ? '0' : '1';
          progress();
          if (window.toast) window.toast(data.done ? 'Đã đánh dấu đã làm bài.' : 'Đã bỏ đánh dấu đã làm.');
        })
        .catch(function () { form.submit(); });
    });
  });
})();
