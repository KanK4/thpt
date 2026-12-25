# Sửa giao diện Tổng quan học sinh

## Đã sửa cấu trúc (resources/views/student/dashboard.blade.php)
- Môn cao nhất / thấp nhất chuyển từ hàng thẻ riêng vào banner.
- Cần quan tâm, Mục tiêu học kỳ, Điểm tổ hợp gom vào khối `div.trio`: 3 ô cao bằng nhau, mỗi trang 3 hàng.
- Mục tiêu chưa đủ 3 thì có ô "+ Thêm mục tiêu" (chỉ học sinh thấy).
- Biểu đồ: bỏ thư viện Chart.js, tự vẽ bằng SVG trong JS.

## File
- resources/views/student/dashboard.blade.php
- public/css/student-dashboard.css (viết lại)
- public/js/student-dashboard.js (biểu đồ, chuyển trang có trượt và vuốt; bỏ đoạn nút thu gọn menu cũ không còn dùng)

## Hiệu ứng
Đường biểu đồ tự vẽ, trượt khi chuyển trang, vuốt ngang trên màn cảm ứng, rê chuột làm nổi hàng; giữ đếm số, vòng điểm, thanh tiến độ.
