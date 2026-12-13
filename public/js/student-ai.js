// Trợ lý AI: câu hỏi gợi ý, Enter để gửi, ô nhập tự cao, đếm ký tự, khóa nút khi đang gửi.
// JS lỗi hoặc tắt thì form POST thường vẫn gửi được, nút gợi ý chỉ đơn giản không hiện.
(function () {
  'use strict';

  var form = document.querySelector('[data-ai-form]');
  if (!form) return;

  var input = form.querySelector('[data-ai-input]');
  var send = form.querySelector('[data-ai-send]');
  var pending = form.querySelector('[data-ai-pending]');
  var hint = form.querySelector('[data-ai-hint]');
  var count = form.querySelector('[data-ai-count]');
  var log = document.querySelector('[data-ai-log]');
  var suggest = document.querySelector('[data-ai-suggest]');
  if (!input) return;

  var limit = parseInt(input.getAttribute('maxlength'), 10) || 0;
  var fine = matchMedia('(pointer: fine)').matches;

  function resize() {
    input.style.height = 'auto';
    var extra = input.offsetHeight - input.clientHeight;
    input.style.height = Math.min(input.scrollHeight + extra, 160) + 'px';
  }

  function updateCount() {
    if (!count || limit <= 0) return;
    count.hidden = false;
    count.textContent = input.value.length + '/' + limit;
  }

  if (log) log.scrollTop = log.scrollHeight;
  if (hint && fine) hint.hidden = false;

  if (suggest) {
    suggest.hidden = false;
    suggest.addEventListener('click', function (event) {
      var button = event.target.closest('[data-ai-fill]');
      if (!button) return;
      input.value = button.getAttribute('data-ai-fill');
      resize();
      updateCount();
      input.focus();
    });
  }

  input.addEventListener('input', function () {
    resize();
    updateCount();
  });

  // Enter gửi trên máy có chuột; không gửi khi đang gõ tiếng Việt (IME) hoặc giữ Shift.
  input.addEventListener('keydown', function (event) {
    if (event.key !== 'Enter' || event.shiftKey || event.isComposing || event.keyCode === 229 || !fine) return;
    event.preventDefault();
    if (input.value.trim() === '') return;
    if (form.requestSubmit) form.requestSubmit();
    else form.submit();
  });

  form.addEventListener('submit', function (event) {
    if (form.dataset.busy) {
      event.preventDefault();
      return;
    }
    form.dataset.busy = '1';
    if (send) send.disabled = true;
    if (pending) pending.textContent = 'Trợ lý đang soạn câu trả lời, vui lòng đợi…';
  });

  // Quay lại bằng nút Back của trình duyệt thì mở khóa lại.
  window.addEventListener('pageshow', function (event) {
    if (!event.persisted) return;
    delete form.dataset.busy;
    if (send) send.disabled = false;
    if (pending) pending.textContent = '';
  });

  resize();
  updateCount();
})();