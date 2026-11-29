# TRIỂN KHAI CHẠY THẬT

Tài liệu này là danh sách việc làm trên MÁY CHỦ THẬT. Thiết kế do AI tự quyết, chưa ai duyệt.
Không bao giờ seed dữ liệu mẫu trên máy chủ thật (seeder đã tự từ chối khi `APP_ENV=production`).

## 1. Chuẩn bị CSDL
1. Tạo một CSDL RIÊNG, trống (không dùng `hoc_tap_thpt` hay `hoc_tap_thpt_test`). Tên không được kết thúc bằng `_test`.
2. Tạo tài khoản CSDL riêng, chỉ có quyền trên CSDL đó.

## 2. Tệp `.env` trên máy chủ (KHÔNG commit)
```
APP_ENV=production
APP_DEBUG=false
APP_URL=https://ten-mien-cua-truong
APP_FORCE_HTTPS=true
SESSION_SECURE_COOKIE=true
TRUSTED_PROXIES=
LOG_LEVEL=warning
DB_DATABASE=<CSDL riêng ở mục 1>
DB_USERNAME=<tài khoản riêng>
DB_PASSWORD=<mật khẩu mạnh>
GEMINI_API_KEY=<khóa MỚI, chỉ nằm trong .env>
BACKUP_MYSQLDUMP_PATH=<đường dẫn tới mysqldump nếu không nằm trong PATH>
```
- `TRUSTED_PROXIES`: để trống nếu máy chủ nhận kết nối trực tiếp. Sau Nginx hoặc Cloudflare thì điền IP của proxy
  (nhiều IP cách nhau dấu phẩy). Chỉ đặt `*` khi máy chủ CHỈ nhận lưu lượng qua proxy đó.
- Sinh `APP_KEY` MỘT LẦN bằng `php artisan key:generate`. Mất `APP_KEY` thì dữ liệu mã hóa (như mật khẩu tạm trong session) không giải mã được.

## 3. Cài đặt
```
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan deploy:check
```
- `migrate --force`, KHÔNG `db:seed` và KHÔNG `migrate:fresh`.
- `deploy:check` phải ra "San sang chay that." (thoát mã 0). Có dòng `[LOI]` thì sửa `.env` rồi chạy `php artisan config:cache` lại.
- Sau mỗi lần đổi `.env` phải chạy lại `php artisan config:cache`.

## 4. Bộ lập lịch (bắt buộc)
Cần để dọn tệp tạm nhập danh sách (`import:clean-temp`, hằng ngày) và sao lưu (`db:backup`, 02:00 hằng ngày).
Chạy `php artisan schedule:run` MỖI PHÚT:
- Linux (cron): `* * * * * cd /duong/dan/du-an && php artisan schedule:run >> /dev/null 2>&1`
- Windows: Task Scheduler, lặp mỗi 1 phút, chương trình `php.exe`, tham số `artisan schedule:run`, thư mục bắt đầu là thư mục dự án.

## 5. Sao lưu CSDL
- Lệnh: `php artisan db:backup` (lịch tự chạy 02:00 mỗi ngày). Thành công in "Da sao luu: <đường dẫn>"; lỗi thoát mã 1.
- Bản sao lưu nằm ở `storage/app/private/backups/db-<ten-csdl>-<ngay>-<gio>.sql`. Giữ 14 ngày (`config/backup.php`, mục `keep_days`), bản cũ hơn tự bị xóa sau mỗi lần sao lưu thành công.
- Cần `mysqldump` chạy được (kiểm bằng `mysqldump --version`). XAMPP Windows: `C:\xampp\mysql\bin\mysqldump.exe`, đặt vào `BACKUP_MYSQLDUMP_PATH`.
- Mật khẩu CSDL chỉ đi qua biến môi trường của tiến trình `mysqldump`, không nằm trong dòng lệnh.
- **Bản sao lưu chứa dữ liệu cá nhân học sinh và bản băm mật khẩu**: giới hạn quyền đọc thư mục `storage`.
- **Sao lưu cùng máy chủ không chống được hỏng ổ đĩa**: định kỳ chép thư mục `backups` sang nơi khác (ổ ngoài, máy khác).
- Nên thử khôi phục ít nhất một lần trước khi dùng dữ liệu thật.

## 6. Khôi phục từ bản sao lưu
1. Tạo CSDL trống (hoặc dùng CSDL đã xóa sạch bảng).
2. Nạp lại: `mysql -u <tai-khoan> -p <ten-csdl> < storage/app/private/backups/<tep>.sql`
   (PowerShell không hỗ trợ `<`: dùng `cmd /c "mysql -u root -p ten_csdl < duong_dan.sql"`).
3. Chạy `php artisan migrate --force` (nếu bản sao lưu cũ hơn mã nguồn) rồi `php artisan config:cache`.

## 7. Kiểm tra sau triển khai
- `php artisan deploy:check` ra "San sang chay that."
- Đăng nhập thử bằng tài khoản admin thật; trang lỗi không hiện thông tin hệ thống.
- `php artisan db:backup` chạy được thủ công và tạo tệp `.sql` có dung lượng lớn hơn 0.
- `php artisan schedule:list` thấy hai lịch `import:clean-temp` và `db:backup`.