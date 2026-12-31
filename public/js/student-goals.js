(() => {
  const calm = matchMedia('(prefers-reduced-motion: reduce)').matches;
  const fmt = n => n.toFixed(1).replace('.', ',');

  // Số đếm lên, vòng tròn và thanh tiến độ chạy từ 0
  if (!calm) {
    document.querySelectorAll('[data-count]').forEach(el => {
      const end = +el.dataset.count, t0 = performance.now();
      const tick = t => {
        const k = Math.max(0, Math.min(1, (t - t0) / 1000));
        el.textContent = fmt(end * (1 - (1 - k) ** 3));
        if (k < 1) requestAnimationFrame(tick);
      };
      requestAnimationFrame(tick);
    });
    document.querySelectorAll('.gl-arc, .gl-bar i').forEach(el => {
      const p = el.style.getPropertyValue('--p');
      el.style.setProperty('--p', el.tagName === 'I' ? '0%' : 0);
      requestAnimationFrame(() => requestAnimationFrame(() => el.style.setProperty('--p', p)));
    });
    // Ánh sáng đi theo con trỏ trên thẻ môn
    document.querySelectorAll('.gl-card').forEach(card => card.addEventListener('pointermove', e => {
      const r = card.getBoundingClientRect();
      card.style.setProperty('--x', e.clientX - r.left + 'px');
      card.style.setProperty('--y', e.clientY - r.top + 'px');
    }));
  }

  // Thanh kéo và nút chọn nhanh, đồng bộ với ô nhập
  const input = document.getElementById('target_value');
  const range = document.querySelector('.gl-range');
  if (input && range) {
    const chips = document.querySelector('.gl-chips');
    range.hidden = chips.hidden = false;
    const sync = () => { const n = parseFloat(input.value.replace(',', '.')); if (n >= 1 && n <= 10) range.value = n; };
    range.addEventListener('input', () => input.value = fmt(+range.value));
    input.addEventListener('input', sync);
    chips.addEventListener('click', e => { if (e.target.dataset.v) { input.value = e.target.dataset.v; sync(); } });
    sync();
  }

  // Bấm Xóa hai lần để tránh xóa nhầm
  document.querySelectorAll('.gl-hero form, .gl-card form').forEach(form => form.addEventListener('submit', e => {
    const b = form.querySelector('button');
    if (b.dataset.sure) return;
    e.preventDefault();
    b.dataset.sure = 1;
    const label = b.textContent;
    b.textContent = 'Bấm lần nữa để xóa';
    setTimeout(() => { delete b.dataset.sure; b.textContent = label; }, 3000);
  }));

  // Pháo giấy sau khi lưu mục tiêu
  const ok = document.querySelector('.ds-alert--ok');
  if (!calm && ok && ok.textContent.includes('Đã lưu')) {
    for (let i = 0; i < 60; i++) {
      const c = document.createElement('i');
      c.className = 'gl-confetti';
      c.style.cssText = `left:${Math.random() * 100}vw;top:-20px;background:hsl(${Math.random() * 360} 85% 60%)`;
      document.body.append(c);
      c.animate([{ transform: 'none' }, { transform: `translate(${Math.random() * 160 - 80}px,105vh) rotate(${Math.random() * 720}deg)` }],
        { duration: 1600 + Math.random() * 1400, easing: 'ease-in', fill: 'forwards' }).onfinish = () => c.remove();
    }
  }

  // Thông báo góc phải: tự mất (4 giây, lỗi 8 giây), có nút đóng, rê chuột hoặc đang chọn thì tạm dừng
  document.querySelectorAll('.mt-toast').forEach(toast => {
    const bar = document.createElement('i');
    const close = document.createElement('button');
    bar.className = 'mt-life';
    close.type = 'button';
    close.className = 'mt-x';
    close.textContent = '×';
    close.setAttribute('aria-label', 'Đóng thông báo');
    toast.append(close, bar);
    const timer = bar.animate([{ transform: 'scaleX(1)' }, { transform: 'scaleX(0)' }], { duration: +toast.dataset.life, fill: 'forwards' });
    const hide = () => { timer.cancel(); toast.classList.add('is-out'); setTimeout(() => toast.remove(), 320); };
    let hover = false, focus = false;
    const update = () => (hover || focus ? timer.pause() : timer.play());
    toast.addEventListener('pointerenter', e => { if (e.pointerType === 'mouse') { hover = true; update(); } });
    toast.addEventListener('pointerleave', () => { hover = false; update(); });
    toast.addEventListener('focusin', () => { focus = true; update(); });
    toast.addEventListener('focusout', () => { focus = false; update(); });
    close.addEventListener('click', hide);
    timer.onfinish = hide;
  });

  // Nút "Sửa" và ô "Thêm mục tiêu môn": đưa tới ô nhập, điền sẵn
  const select = document.getElementById('subject_id');
  if (select && input) {
    const form = select.closest('.gl-form');
    const go = (subject, value) => {
      select.value = subject;
      input.value = value;
      input.dispatchEvent(new Event('input'));
      form.scrollIntoView({ behavior: calm ? 'auto' : 'smooth', block: 'nearest' });
      (value ? input : select).focus({ preventScroll: true });
      form.classList.remove('is-called');
      void form.offsetWidth;
      form.classList.add('is-called');
    };
    document.querySelectorAll('.mt-edit').forEach(b => {
      b.hidden = false;
      b.addEventListener('click', () => go(b.dataset.subject, b.dataset.value));
    });
    document.querySelector('.mt-add')?.addEventListener('click', e => {
      e.preventDefault();
      const used = [...document.querySelectorAll('.mt-edit')].map(b => b.dataset.subject);
      const free = [...select.options].find(o => o.value && !used.includes(o.value));
      go(free ? free.value : '', '');
    });
  }
})();
