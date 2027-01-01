# Sửa lỗi 1: giáo viên dạy thay không điểm danh được

## Bây giờ chạy thế nào
- Admin phân công dạy thay: giáo viên dạy thay có nút "Điểm danh" ở trang Tổng quan và Lịch dạy.
- Chỉ đúng tiết, đúng ngày được giao. Ngày chưa tới hoặc quá hạn sửa thì không lưu được (cùng quy tắc cũ).
- Giáo viên chính vẫn không điểm danh tiết đã giao người khác dạy thay.
- Admin hủy dạy thay (hoặc đổi thành nghỉ tiết) thì giáo viên dạy thay mất quyền ngay.
- Không đổi cơ sở dữ liệu, không cần chạy migrate.

## Phần sửa cấu trúc
- `routes/web.php`: thêm 2 đường dẫn `teacher.cover.attendance` và `teacher.cover.attendance.store` (`giao-vien/day-thay/{change}/diem-danh`).
- `app/Services/Attendance/PeriodAttendanceService.php`: thêm `cover()`, `coverSheet()`, `saveCover()`; tách `rows()`, `assertDateOpen()`, `write()` để dùng chung.
- `app/Http/Controllers/TeacherPeriodAttendanceController.php`: thêm `showCover()`, `storeCover()`, `withLeave()`.
- `app/Services/Teaching/TeacherScheduleService.php`, `TeacherOverviewService.php`: thêm `cover_id` cho tiết dạy thay.

## Giao diện
- `resources/views/teacher/subject/attendance.blade.php`: trang dạy thay có nhãn "Bạn dạy thay", nút "Về lịch dạy", không có bộ chọn ngày.
- `resources/views/teacher/home.blade.php`, `resources/views/teacher/schedule/index.blade.php`: nút điểm danh và trạng thái cho tiết dạy thay.

## Test
- File mới `tests/Feature/Attendance/SubstituteAttendanceTest.php` (5 test).
- Toàn bộ: 1161 test qua.
