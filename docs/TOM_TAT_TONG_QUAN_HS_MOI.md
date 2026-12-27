# Sửa giao diện Tổng quan học sinh (27/12/2026)

## File đã sửa
- public/css/student-dashboard.css
- resources/views/student/dashboard.blade.php
- resources/views/student/partials/attendance-card.blade.php

## Đã sửa cấu trúc ở đâu
1. Banner: bỏ vòng tròn điểm, thay bằng số ĐTB lớn và thước điểm (ĐTB, môn cao nhất, môn thấp nhất, mục tiêu).
2. Thẻ giáo viên chủ nhiệm: chuyển từ ngay dưới banner sang cột phải, dưới Lịch học hôm nay.
3. Phần cuối trang: Chuyên cần nằm cột rộng bên trái; Rèn luyện và Nhận xét xếp chồng cột phải.
4. Chuyên cần: hai dòng chữ đổi thành ba ô số; chỉ hiện 3 lần gần nhất, còn lại bấm "Xem thêm".

Không đổi controller, route, CSDL, file JS. php artisan test: 1150 đạt.
