# Sửa giao diện đăng nhập

## Đã sửa
- Thẻ đăng nhập nằm gọn trong một màn hình, hết khoảng trống thừa.
- 4 vai trò nằm một hàng, có hiệu ứng trượt; gõ mã HS/PH/GV thì tự chọn đúng vai trò.
- Ô mật khẩu rộng bằng ô tên đăng nhập.
- Biểu đồ nằm sát đáy, được vẽ lại khi đổi vai trò.
- Thêm báo Caps Lock, chặn bấm đăng nhập hai lần.
- iPad dọc và điện thoại: một cột, ẩn biểu đồ.

## Thay đổi cấu trúc
- `resources/views/auth/login.blade.php`: viết lại toàn bộ (class mới `lg-*`).
- `public/css/login.css`: file mới.
- `public/js/login.js`: file mới.
- Tab vai trò chỉ đổi phần hiển thị, không ảnh hưởng việc kiểm tra tài khoản.

## Giao diện riêng theo vai trò
- `resources/views/auth/login.blade.php`: thêm `data-role`, thay biểu đồ chung bằng 4 hình minh hoạ `.lg-scene`, thêm biểu tượng cho 4 nút vai trò.
- `public/js/login.js`: đổi `data-role` và gợi ý ô nhập khi chọn vai trò.
- `public/css/login.css`: viết lại phần lớn file (màu theo vai trò, hình minh hoạ).
