# Sửa giao diện Tổng quan học sinh

## Đã sửa cấu trúc
- `resources/views/student/dashboard.blade.php`: phần đầu trang (tiêu đề "Tổng quan" + bộ lọc) thay bằng banner chào, vòng Điểm trung bình, bộ lọc.
- Thẻ Điểm trung bình chuyển lên banner; hàng bên dưới chỉ còn các chỉ số khác.
- Cả trang được bọc trong `div.dx`.
- PC rộng: Rèn luyện, Chuyên cần, Nhận xét GVCN nằm 3 cột.

## File
- Mới: `public/css/student-dashboard.css`
- Sửa: `public/js/student-dashboard.js` (thêm ở cuối file)

## Hiệu ứng
Lời chào theo buổi, đếm số, vòng điểm chạy, đánh dấu tiết đang học và tiết đã qua, thanh tiến độ chạy khi cuộn tới, ánh sáng theo chuột trên banner.

## Thêm
- Nút thu gọn menu trên PC (chỉ ở trang Tổng quan).
- Trang Tổng quan dùng hết bề ngang, không còn khoảng trắng bên phải.
