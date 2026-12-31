# Sửa trang Mục tiêu của học sinh

## Đã sửa cấu trúc (resources/views/student/goals.blade.php)
- Bọc cả trang trong `.mt-page`, căn giữa, rộng tối đa 1320px.
- Hai khối thông báo chuyển vào `.mt-toasts` (góc phải, 4 giây, lỗi 8 giây).
- Khối điểm trung bình chung: thêm ô "x/y môn đã đạt mục tiêu" và nút Sửa.
- Thẻ môn: đổi thành Hiện tại / Mục tiêu, thang điểm 0-10 có vạch cam là đích.
- Thêm ô "Thêm mục tiêu môn" trong lưới.

## File thay đổi
- resources/views/student/goals.blade.php
- public/css/student-goals.css (khối `.mt-*` ở cuối file)
- public/js/student-goals.js (thông báo, nút Sửa, ô thêm)
