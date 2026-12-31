# Thông báo góc phải và căn giữa: học sinh, phụ huynh

## File thay đổi
- Mới: `public/js/toast.js`, `public/css/toast.css`
- Sửa: `resources/views/layouts/student.blade.php`, `public/css/student.css`, `public/js/extras.js`

## Thay đổi cấu trúc
- `layouts/student.blade.php`: nạp thêm `toast.css` và `toast.js` dùng chung.
- Thông báo trong trang được `toast.js` chuyển ra góc phải (file blade từng trang giữ nguyên).
- `student.css` (cuối file): mọi trang rộng tối đa 1320px, nằm giữa. Trang Thông báo và Nhắn giáo viên trước đây rộng hết màn hình.
