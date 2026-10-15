// Bật/tắt hiển thị mật khẩu cho mọi nút .toggle-password (nút trỏ tới ô nhập qua aria-controls).
document.querySelectorAll('.toggle-password').forEach((button) => {
  const input = document.getElementById(button.getAttribute('aria-controls'));

  if (!input) {
    return;
  }

  button.addEventListener('click', () => {
    const reveal = input.type === 'password';

    input.type = reveal ? 'text' : 'password';
    button.setAttribute('aria-pressed', String(reveal));
    button.setAttribute('aria-label', reveal ? 'Ẩn mật khẩu' : 'Hiện mật khẩu');
  });
});
