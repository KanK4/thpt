# Sửa giao diện Phân tích học tập (học sinh)
- resources/views/student/analysis.blade.php: ĐÃ SỬA CẤU TRÚC (bọc trang trong .pt, nạp CSS/JS mới).
- public/css/student-analysis.css (mới).
- public/js/student-analysis.js (mới): biểu đồ mạng nhện, hiệu ứng khi cuộn, lọc môn tăng/giảm.

## Sửa "Xu hướng từng môn" (30/12/2026)
- ĐÃ SỬA CẤU TRÚC: `subject-charts.blade.php` bỏ đường SVG, thay bằng thanh điểm từng học kỳ.
- `student-analysis.css`: các thẻ cùng hàng thẳng nhau (subgrid).
- `student-analysis.js`: thanh chạy dần, chạm học kỳ để so giữa các môn.
- Sửa khoảng trắng bên phải thẻ; điện thoại/iPad xếp học kỳ nằm ngang; thẻ cảnh báo giãn đều; so sánh môn 2 cột trên iPad.
