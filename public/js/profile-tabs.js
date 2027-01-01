// Điện thoại: tab Thông tin / Đổi mật khẩu. Không có JS thì hai phần hiện lần lượt như cũ.
(() => {
  const pass = document.getElementById('doi-mat-khau');
  if (!pass) return;
  const wrap = pass.parentElement;
  const info = wrap.firstElementChild;
  const bar = document.createElement('div');
  bar.className = 'pf-tabs';
  bar.innerHTML = '<button type="button">Thông tin</button><button type="button">Đổi mật khẩu</button>';
  wrap.before(bar);
  const show = i => {
    [info, pass].forEach((el, n) => el.classList.toggle('pf-off', n !== i));
    [...bar.children].forEach((b, n) => b.setAttribute('aria-pressed', n === i));
  };
  [...bar.children].forEach((b, i) => b.addEventListener('click', () => show(i)));
  // Mở sẵn tab mật khẩu khi được dẫn tới đó hoặc vừa đổi bị lỗi
  show(location.hash === '#doi-mat-khau' || pass.querySelector('[aria-invalid="true"]') ? 1 : 0);
  window.addEventListener('hashchange', () => { if (location.hash === '#doi-mat-khau') show(1); });
})();
