# Thông báo góc phải và căn giữa: học sinh, phụ huynh

## File thay đổi
- Mới: `public/js/toast.js`, `public/css/toast.css`
- Sửa: `resources/views/layouts/student.blade.php`, `public/css/student.css`, `public/js/extras.js`

## Thay đổi cấu trúc
- `layouts/student.blade.php`: nạp thêm `toast.css` và `toast.js` dùng chung.
- Thông báo trong trang được `toast.js` chuyển ra góc phải (file blade từng trang giữ nguyên).
- `student.css` (cuối file): mọi trang rộng tối đa 1320px, nằm giữa. Trang Thông báo và Nhắn giáo viên trước đây rộng hết màn hình.

## Giáo viên
- Sửa: `layouts/teacher.blade.php` (nạp `toast.css`, `toast.js`), `public/js/toast.js`, `public/css/toast.css`, `public/js/score-sheet.js`.
- Thông báo trùng (Rèn luyện, Thông báo) được `toast.js` gộp còn một.
- Bề rộng: giữ nguyên `container-xxl` (đã nằm giữa, tối đa 1320px).

## Quản trị
- Sửa: `layouts/admin.blade.php`, `public/js/toast.js`, `public/css/toast.css`.
- Đã bỏ hàm `flash()` cũ trong `public/js/admin.js` (thay bằng thông báo góc phải).
- `admin/timetable/teachers.blade.php`: cảnh báo trùng tiết thêm `data-stay` để giữ trên trang.
- Bề rộng: giữ nguyên `.adm-page` (đã nằm giữa, tối đa 1320px).
