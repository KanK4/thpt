# Tài khoản học sinh mẫu lớp 12A1 (đủ dữ liệu)

## File
- Mới: `database/seeders/HocSinhHoanThienSeeder.php`
- Mới: `docs/TOM_TAT_HS_MAU.md`
- Không sửa giao diện, không đổi cấu trúc CSDL.

## Chạy (trên CSDL đang có)
    php artisan db:seed --class=HocSinhHoanThienSeeder

## Đăng nhập
| Vai trò | Tên đăng nhập | Mật khẩu |
|---|---|---|
| Học sinh Trần Minh Khôi | HS999 | Hocsinh@12345 |
| Phụ huynh | PH999 | Phuhuynh@12345 |

## Có gì
- Điểm: đủ HK1, HK2 của lớp 10, 11, 12; mỗi môn đủ TX1-TX4, GK, CK, đã công bố.
- Rèn luyện, nhận xét chủ nhiệm, nhận xét môn, môn Đạt/Chưa đạt.
- Chuyên cần, đơn xin nghỉ (4 trạng thái), bài tập đã làm và chưa làm.
- Mục tiêu, 3 tổ hợp, thông báo, tin nhắn, 2 cuộc trò chuyện AI mẫu.

## Lưu ý
- Theo `config/grading.php`, môn 52 và 70 tiết chỉ cần 3 cột TX. Dữ liệu mẫu thêm TX4 để bảng không có ô trống.
- HK2 lớp 12 chưa tới ngày nhưng vẫn nạp điểm để xem giao diện; không có điểm danh ở học kỳ này.
- Seeder tạo thêm năm học 2024-2025, lớp 10A1 (và 11A1 nếu thiếu) kèm phân công; chỉ chạy trên CSDL dùng thử.
- Chữ "tạm tính" chỉ mất ở học sinh đủ điểm; học sinh khác vẫn hiện như cũ.
- Trợ lý AI muốn trả lời câu mới cần `GEMINI_API_KEY` trong `.env`.
- Nếu lớp 12A1 còn dưới 3 bài tập sắp đến hạn, seeder thêm vài bài "(mẫu)" cho cả lớp.

## Lỗi thấy khi đủ 6 học kỳ (chưa sửa)
1. Trang Mục tiêu: xem HK1 lớp 12 thì báo "Chưa có điểm công bố" dù đã có điểm.
2. Xem học kỳ cũ ở Tổng quan: góc trên phải đổi lớp thành 11A1 hoặc 10A1.
3. Biểu đồ Xu hướng học tập: đường mục tiêu cắt ngang số 8,3.
