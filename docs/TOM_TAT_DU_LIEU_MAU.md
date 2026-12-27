# Dữ liệu mẫu để xem giao diện

## File
- Mới: `database/seeders/DemoSeeder.php`
- Sửa: `database/seeders/DatabaseSeeder.php` (gọi thêm DemoSeeder)
- Không sửa giao diện, không đổi cấu trúc CSDL.

## Nạp vào CSDL đang có (không xóa dữ liệu cũ)
    php artisan db:seed --class=DemoSeeder

## Tài khoản xem
| Vai trò | Tên đăng nhập | Mật khẩu |
|---|---|---|
| Học sinh | HS001 | Hocsinh@12345 |
| Phụ huynh | PH001 | Phuhuynh@12345 |
| GVCN 12A1 | GV001 | Giaovien@12345 |

## Có gì
- Chuyên cần: có phép, không phép, đi muộn (cả ngày và theo tiết) trong nhiều tháng.
- Đơn xin nghỉ: chờ duyệt, đã duyệt, không duyệt, đã rút; thêm 2 đơn chờ duyệt cho GVCN.
- Hạnh kiểm, nhận xét chủ nhiệm, nhận xét môn; một số bạn để trống hoặc chưa chốt.
- Bài tập đã làm / chưa làm; tin nhắn với GVCN.
