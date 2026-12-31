# Tổ hợp xét tuyển: căn giữa, thông báo góc phải, ô "Thêm tổ hợp"

Đã sửa cấu trúc:
- resources/views/student/combinations.blade.php:
  - Thông báo "Đã xong" / "Chưa lưu được" được bọc trong khung `cb-toasts` (góc phải).
  - Thêm ô "Thêm tổ hợp" vào các chỗ còn trống trong lưới thẻ (kể cả khi chưa chọn gì).
- public/js/student-combinations.js: file mới.
- public/css/student-combinations.css: nội dung rộng tối đa 1320px và nằm giữa; PC khóa một màn hình; hiệu ứng.
