// Trang đăng nhập: đổi vai trò, nhận vai trò theo mã, báo Caps Lock, chặn bấm hai lần.
(() => {
  const roles = {
    hs: ['Chào em, hôm nay học gì?', 'Xem điểm, theo dõi tiến bộ và đặt mục tiêu cho học kỳ của bạn.', 'HS kèm mã học sinh của bạn.'],
    ph: ['Con ở trường thế nào?', 'Theo dõi điểm số, chuyên cần và thông báo của con.', 'PH kèm mã học sinh của con.'],
    gv: ['Chúc thầy cô một ngày dạy vui', 'Nhập điểm, điểm danh và xem lịch dạy của thầy cô.', 'GV kèm mã giáo viên.'],
    qt: ['Cả trường trong một màn hình', 'Quản lý lớp học, tài khoản và thời khóa biểu của trường.', 'Tài khoản quản trị do nhà trường cấp.'],
  };
  const examples = { hs: 'HS…', ph: 'PH…', gv: 'GV…', qt: 'Tài khoản quản trị' };
  const radios = [...document.querySelectorAll('input[name="vai_tro"]')];
  const username = document.getElementById('username');
  const password = document.getElementById('password');
  const button = document.querySelector('.lg-submit');
  if (!radios.length || !username || !password || !button) return;

  const find = (s) => document.querySelector(s);
  let current = 'hs';
  username.placeholder = examples.hs;

  const show = (key) => {
    if (!roles[key]) return;
    const index = radios.findIndex((r) => r.value === key);
    radios[index].checked = true;
    find('.lg-pill').style.transform = `translateX(${index * 100}%)`;
    if (key === current) return;
    current = key;
    [find('[data-title]').textContent, find('[data-desc]').textContent, find('[data-hint]').textContent] = roles[key];
    // Đổi toàn bộ giao diện theo vai trò (màu, khung bên trái, gợi ý ô nhập)
    find('.lg').dataset.role = key;
    username.placeholder = examples[key];
  };

  const detect = () => {
    const prefix = username.value.trim().slice(0, 2).toLowerCase();
    if (['hs', 'ph', 'gv'].includes(prefix)) show(prefix);
  };

  radios.forEach((r) => r.addEventListener('change', () => show(r.value)));
  username.addEventListener('input', detect);

  try { show(sessionStorage.getItem('vai_tro')); } catch (e) { /* bỏ qua nếu bị chặn */ }
  detect();

  password.addEventListener('keyup', (e) => {
    find('[data-caps]').hidden = !e.getModifierState?.('CapsLock');
  });

  button.form.addEventListener('submit', () => {
    try { sessionStorage.setItem('vai_tro', current); } catch (e) { /* bỏ qua */ }
    button.disabled = true;
    button.textContent = 'Đang đăng nhập…';
  });
  window.addEventListener('pageshow', () => {
    button.disabled = false;
    button.textContent = 'Đăng nhập';
  });
})();
