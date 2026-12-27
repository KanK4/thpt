# Sửa giật khi mở trang

Nguyên nhân chính: trang vẽ ở chế độ `no-js` trước, menu chiếm cả màn hình rồi mới co lại.

- `resources/views/layouts/student.blade.php`, `admin.blade.php`: gỡ `no-js` ngay đầu trang.
- `layouts/student.blade.php` và `resources/views/student/**`: CSS riêng chuyển lên đầu trang (`@push('styles')`).
- `public/js/student-dashboard.js`, `public/css/student-dashboard.css`: số chạy không xô chữ, biểu đồ vẽ một lần, thanh tiến độ không nháy.
- Ô số ở banner rộng cố định, dòng "so với học kỳ trước" không còn lên xuống dòng.
- Không đổi cấu trúc giao diện.
