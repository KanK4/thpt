// Nút "Xuống tin mới nhất": chỉ hiện khi đang kéo lên xem tin cũ.
(() => {
  const log = document.querySelector('.cv-log, .ai-log');
  if (!log) return;
  const wrap = document.createElement('div');
  wrap.className = 'chat-jump';
  wrap.innerHTML = '<button type="button" aria-label="Xuống tin mới nhất" title="Xuống tin mới nhất" hidden>↓</button>';
  (log.closest('.ai-body') || log).after(wrap);
  const btn = wrap.firstChild;
  const sync = () => { btn.hidden = log.scrollHeight - log.scrollTop - log.clientHeight < 80; };
  btn.addEventListener('click', () => log.scrollTo({ top: log.scrollHeight, behavior: 'smooth' }));
  log.addEventListener('scroll', sync, { passive: true });
  // Khung đổi cỡ (xoay máy, mở ô soạn) mà đang ở cuối thì vẫn giữ ở cuối
  let end = true;
  log.addEventListener('scroll', () => { end = btn.hidden; }, { passive: true });
  new ResizeObserver(() => { if (end) log.scrollTop = log.scrollHeight; sync(); }).observe(log);
  log.scrollTop = log.scrollHeight;
})();
