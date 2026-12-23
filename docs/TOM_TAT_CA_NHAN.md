# Trang Cá nhân quản trị, bỏ thông báo nhận của admin

## Sửa cấu trúc
- `resources/views/profile/show.blade.php`: thêm nhánh `@if admin` gọi `profile._admin`; ba vai trò còn lại không đổi.
- `resources/views/profile/_admin.blade.php` (mới): cột trái là ảnh đại diện và tài khoản, cột phải là đổi mật khẩu (dưới 900px xếp dọc).
- `public/css/admin-profile.css`, `public/js/admin-profile.js` (mới): giao diện, kéo thả và xem trước ảnh, độ mạnh mật khẩu.

## Thông báo
- Bỏ mục "Thông báo" trong menu tên của admin.
- `routes/web.php`: `/thong-bao` chỉ còn học sinh, phụ huynh, giáo viên; admin vào sẽ bị 403.
- Giữ nguyên chức năng "Gửi thông báo" của admin.

## Test
- Sửa `NotificationPageTest.php`, `AvatarChipTest.php` theo thay đổi trên.
