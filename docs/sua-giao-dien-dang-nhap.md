# Sửa giao diện đăng nhập

## File
- resources/views/auth/login.blade.php (viết lại)
- public/css/login.css
- public/js/login.js

## Đã đổi cấu trúc
- Một thẻ ở giữa -> hai phần: trang vở ô ly (trái) và form (phải); màn hẹp thì xếp dọc.
- Thêm 4 nút vai trò: đổi màu, lời giới thiệu, gợi ý tên đăng nhập. Chỉ đổi giao diện, không gửi lên server.
- Vẫn dùng layout guest và ô mật khẩu có sẵn của dự án.
- Có thể mở sẵn vai trò: /login?role=hs | ph | gv | ad

