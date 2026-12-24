# Phân tích toàn trường, AI tóm tắt, tên và ảnh trường

## Thêm mới
- Trang quản trị "Phân tích học tập" (/quan-tri/phan-tich): lọc học kỳ, khối; kết quả học tập, rèn luyện, so sánh khối, học kỳ, môn, lớp.
- AI tóm tắt và đề xuất ở trang trên và trang tổng quan lớp chủ nhiệm. Chỉ gửi số liệu tổng hợp, không lưu kết quả, theo công tắc Trợ lý AI.

## Đã sửa cấu trúc
- Tên và ảnh trường: chuyển từ routes/school.php sang app/Providers/AppServiceProvider.php và app/Support/SchoolBrand.php. Ảnh trường xem được khi chưa đăng nhập.
- Trang phân tích có service riêng (app/Services/Admin/SchoolAnalysisService.php), nạp điểm một lượt cho cả trường.
- public/css/teacher.css: dưới 600px menu giáo viên xuống hàng riêng và đầu trang không còn dính khi cuộn.

## Chưa kiểm
- AI thật (Gemini): test dùng bản giả.
- Thiết bị thật: mới giả lập bằng Chromium.
