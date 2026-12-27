# Quên mật khẩu quản trị

Trên máy chủ đang chạy web, mở terminal trong thư mục dự án:

    php artisan admin:reset-password

- Nhập mật khẩu mới hai lần (chữ gõ vào không hiện ra), hoặc để trống để máy tạo ngẫu nhiên.
- Lệnh cũng mở khóa tài khoản và đăng xuất các phiên đang mở.

## Chống phá tài khoản quản trị

- Đổi tên đăng nhập: `php artisan admin:rename admin <tên-mới>` (không ghi tên mới vào code hay docs vì repo công khai).
- Đổi mật khẩu: `php artisan admin:reset-password <tên-mới>`.
- Nhập sai 5 lần: chỉ chặn địa chỉ IP đó tối đa 60 phút, không khóa cả tài khoản. Thiết bị đã từng đăng nhập quản trị được đếm riêng.
- Gỡ mọi chặn ngay: `php artisan cache:clear`.

- Giới hạn gửi form đăng nhập: 10 lần/phút cho mỗi tên trên một IP, tối đa 60 lần/phút cho cả IP.
- `php artisan deploy:check` báo nếu quản trị còn mật khẩu mẫu hoặc còn tên `admin`.
