(() => {
  // Thông báo góc phải: có nút đóng, vạch đếm giờ, rê chuột vào thì tạm dừng
  document.querySelectorAll('.cb-toast').forEach(toast => {
    const bar = document.createElement('i');
    const close = document.createElement('button');
    const hide = () => { toast.classList.add('is-out'); setTimeout(() => toast.remove(), 400); };
    bar.className = 'cb-life';
    bar.style.animationDuration = toast.dataset.life + 'ms';
    close.type = 'button';
    close.className = 'cb-x';
    close.textContent = '×';
    close.setAttribute('aria-label', 'Đóng thông báo');
    close.addEventListener('click', hide);
    toast.append(close, bar);
    // Người dùng tắt hiệu ứng thì không có animationend, dùng hẹn giờ
    if (matchMedia('(prefers-reduced-motion: reduce)').matches) setTimeout(hide, +toast.dataset.life);
    else bar.addEventListener('animationend', hide);
  });

  // Ô "Thêm tổ hợp": đưa tới ô chọn, chọn sẵn một tổ hợp chưa có
  const select = document.getElementById('combination_id');
  if (!select) return;
  const form = select.closest('.gl-form');
  const chosen = [...document.querySelectorAll('[data-combination]')].map(el => el.dataset.combination);
  document.querySelectorAll('.cb-add').forEach(link => link.addEventListener('click', e => {
    e.preventDefault();
    const free = [...select.options].find(o => !chosen.includes(o.value));
    if (free) select.value = free.value;
    form.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    select.focus({ preventScroll: true });
    form.classList.remove('is-called');
    void form.offsetWidth;
    form.classList.add('is-called');
  }));
})();
