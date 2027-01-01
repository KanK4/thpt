# Sửa 4 lỗi trang học sinh (01/01/2027)

Không đổi cấu trúc giao diện, không đổi CSDL.

## Đã sửa
1. Mục tiêu: xem học kỳ nào thì tính tiến độ theo điểm học kỳ đó.
2. Góc trên phải và trang Cá nhân: luôn hiện lớp đang học, kể cả khi xem lại học kỳ cũ.
3. Biểu đồ Xu hướng học tập: đường mục tiêu không còn gạch ngang con số.
4. Không còn lặp chữ "Phòng Phòng thí nghiệm" (thời khóa biểu, tổng quan, trợ lý AI). Thông báo bên quản trị chưa đổi.

## File
- app/Http/Controllers/StudentGoalController.php
- app/Services/Dashboard/DashboardService.php
- app/Services/Ai/StudentAiContext.php
- app/Support/RoomName.php (mới)
- resources/views/student/goals.blade.php
- resources/views/student/dashboard.blade.php
- resources/views/student/partials/lesson-cell.blade.php
- public/css/student-dashboard.css
- tests/Feature/Dashboard/DashboardServiceTest.php
- tests/Feature/Dashboard/StudentGoalTest.php
- tests/Unit/RoomNameTest.php (mới)
- docs/TOM_TAT_HS_MAU.md

## Kiểm tra
`php artisan test`: 1153 test qua.
