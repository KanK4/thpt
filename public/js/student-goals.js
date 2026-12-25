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
})();
