// Hiệu ứng cho Trợ lý AI. Chạy sau student-ai.js; tắt JS này thì chat vẫn hoạt động.
(() => {
  const form = document.querySelector('[data-ai-form]');
  if (!form) return;
  const input = form.querySelector('[data-ai-input]');
  const body = document.querySelector('.ai-body');
  let temp = [];

  // Vừa gửi xong và tải lại trang: hiện câu trả lời mới theo từng đoạn
  try {
    if (sessionStorage.getItem('ai.sent')) {
      sessionStorage.removeItem('ai.sent');
      const last = [...document.querySelectorAll('.ai-msg--ai .ai-text')].pop();
      if (last) {
        last.classList.add('fx-reveal');
        [...last.children].forEach((el, i) => el.style.animationDelay = i * 0.18 + 's');
      }
    }
  } catch (e) {}

  // Hiện ngay câu hỏi và ba chấm "đang soạn" trong khi chờ máy chủ
  form.addEventListener('submit', e => {
    if (e.defaultPrevented) return;
    try { sessionStorage.setItem('ai.sent', '1'); } catch (err) {}
    let log = body.querySelector('.ai-log');
    if (!log) {
      const empty = body.querySelector('.ai-empty');
      log = document.createElement('div');
      log.className = 'ai-log';
      empty.hidden = true;
      empty.style.display = 'none';
      body.append(log);
      temp.push(log);
    }
    const add = (side, html) => {
      const m = document.createElement('div');
      m.className = 'ai-msg ai-msg--' + side;
      m.innerHTML = '<div class="ai-bubble">' + html + '</div>';
      log.append(m);
      temp.push(m);
      return m;
    };
    add('me', '<p></p>').querySelector('p').textContent = input.value;
    add('ai', '<div class="fx-dots" aria-hidden="true"><i></i><i></i><i></i></div>');
    log.scrollTop = log.scrollHeight;
  });

  window.addEventListener('pageshow', e => {
    if (!e.persisted) return;
    temp.forEach(el => el.remove());
    temp = [];
    const empty = body.querySelector('.ai-empty');
    if (empty) { empty.hidden = false; empty.style.display = ''; }
  });

  const empty = body.querySelector('.ai-empty');
  empty?.addEventListener('pointermove', e => {
    const r = empty.getBoundingClientRect();
    empty.style.setProperty('--x', e.clientX - r.left + 'px');
    empty.style.setProperty('--y', e.clientY - r.top + 'px');
  });
})();

// Điện thoại, iPad: gập sẵn lịch sử để khung chat nằm ngay đầu trang. Máy tính: luôn mở.
(() => {
  const box = document.querySelector('[data-ai-history]');
  if (!box) return;
  const wide = matchMedia('(min-width:1100px)');
  const sync = () => { box.open = wide.matches; };
  wide.addEventListener('change', sync);
  sync();
})();
