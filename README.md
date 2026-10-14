# Hệ thống hỗ trợ quản lý và phân tích quá trình học tập cho học sinh THPT

Ứng dụng web kết hợp quản lý hồ sơ học sinh, quản lý điểm, phân tích kết quả, theo dõi quá trình học và trợ lý AI.
Bản đầu dành cho một trường, có bốn vai trò: quản trị trường, giáo viên, học sinh, phụ huynh.

> Trạng thái: đang phát triển. Hiện chỉ dùng **dữ liệu mẫu**. Công thức tính điểm và ngưỡng cảnh báo là bản tham khảo, chưa được thẩm định.

## Công nghệ

- Laravel 12, PHP 8.2
- MySQL / MariaDB (XAMPP)
- Blade, Bootstrap 5, Chart.js

## Yêu cầu

- XAMPP (PHP 8.2, MariaDB 10.4 trở lên)
- Composer
- Git

## Cài đặt (Windows, PowerShell)

```powershell
git clone <địa-chỉ-repo> hoc-tap-thpt
cd hoc-tap-thpt
composer install
copy .env.example .env
php artisan key:generate
```

Tạo CSDL `hoc_tap_thpt` (kiểu mã hóa `utf8mb4_unicode_ci`) trong phpMyAdmin, sau đó sửa phần `DB_` trong file `.env`:

```
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=hoc_tap_thpt
DB_USERNAME=root
DB_PASSWORD=
```

Tạo bảng và chạy thử:

```powershell
php artisan migrate
php artisan serve
```

Mở `http://127.0.0.1:8000`.

## Quy ước

- Controller mỏng, nghiệp vụ nằm trong `app/Services`.
- Hệ số, ngưỡng, cách làm tròn nằm trong `config/grading.php`, không viết cứng trong code.
- Điểm chỉ lưu bản gốc; điểm trung bình tính khi cần.
- Học sinh, phụ huynh, biểu đồ, thông báo và AI chỉ thấy điểm đã công bố (`published`).
- Commit Git viết không dấu.

## Bảo mật

Tệp `.env`, khóa API và dữ liệu học sinh thật **không bao giờ** được đưa vào Git. Đặt `APP_DEBUG=false` khi triển khai.
