// Hai tab của trang Cá nhân. Không có JS thì hai phần hiện lần lượt.
(() => {
  const pass = document.getElementById('doi-mat-khau');
  const info = document.getElementById('thong-tin');
  if (!pass || !info) return;
  const bar = document.createElement('div');
  bar.className = 'pf-tabs';
  bar.innerHTML = '<button type="button">Thông tin cá nhân</button><button type="button">Ảnh &amp; mật khẩu</button>';
  document.querySelector('.pf-head').append(bar);
  const show = i => {
    [info, pass].forEach((el, n) => el.classList.toggle('pf-off', n !== i));
    [...bar.children].forEach((b, n) => b.setAttribute('aria-pressed', n === i));
  };
  [...bar.children].forEach((b, i) => b.addEventListener('click', () => {
    history.replaceState(null, '', i ? '#doi-mat-khau' : '#thong-tin');
    show(i);
  }));
  const fromHash = () => show(location.hash === '#doi-mat-khau' || (!location.hash && pass.hasAttribute('data-pf-open')) ? 1 : 0);
  window.addEventListener('hashchange', fromHash);
  fromHash();
})();
