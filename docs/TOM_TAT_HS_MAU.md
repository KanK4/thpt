# Tài khoản học sinh mẫu lớp 12A1 (đủ dữ liệu)

## File
- `database/seeders/HocSinhHoanThienSeeder.php`
- `docs/TOM_TAT_HS_MAU.md`
- Không sửa giao diện, không đổi cấu trúc CSDL.

## Chạy (trên CSDL đang có)
    php artisan db:seed --class=HocSinhHoanThienSeeder

## Đăng nhập
| Vai trò | Tên đăng nhập | Mật khẩu |
|---|---|---|
| Học sinh Trần Minh Khôi | HS999 | Hocsinh@12345 |
| Phụ huynh | PH999 | Phuhuynh@12345 |

## Muốn xem gì thì chọn học kỳ nào
| Học kỳ | ĐTB | Rèn luyện | Xem được |
|---|---|---|---|
| Lớp 10 HK1 | 7,0 | Khá | một môn gần mức đạt |
| Lớp 10 HK2 | 4,0 | Chưa đạt | 9/10 môn dưới 5, môn "Chưa đạt", nghỉ nhiều nhất |
| Lớp 11 HK1 | 6,0 | Đạt | tăng lại, một môn dưới 5 |
| Lớp 11 HK2 | 8,0 | Tốt | không có cảnh báo |
| Lớp 12 HK1 | 5,0 | Khá | môn dưới 5, môn giảm điểm, mục tiêu đa số chưa đạt |
| Lớp 12 HK2 | 9,0 | Tốt | điểm cao, Ngữ văn giảm, có TX1 = 4,5 |

Chuyên cần đủ 3 loại (đi muộn, vắng có phép, vắng không phép), cả theo buổi và theo tiết (theo tiết chỉ có ở lớp 12).
Bài tập có cả đã làm và chưa làm; đơn xin nghỉ đủ 4 trạng thái.

## Lưu ý
- Lớp 12 HK2 chưa tới ngày nên ngày nghỉ của học kỳ này nằm trong tương lai (dữ liệu giả để xem giao diện).
- Chạy lại seeder sẽ đặt lại điểm, nhận xét, rèn luyện, mục tiêu, chuyên cần, bài đã làm của riêng HS999.
- Seeder tạo thêm năm học 2024-2025, lớp 10A1 (và 11A1 nếu thiếu) kèm phân công; chỉ chạy trên CSDL dùng thử.
- Trợ lý AI muốn trả lời câu mới cần `GEMINI_API_KEY` trong `.env`.
- Nếu lớp 12A1 còn dưới 3 bài tập sắp đến hạn, seeder thêm vài bài "(mẫu)" cho cả lớp.
