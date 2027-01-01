# Sửa lỗi 2–7: kết nối Admin và Giáo viên

## Bây giờ chạy thế nào
- 2. Chuyển lớp: đơn đang chờ (và đơn đã duyệt còn hiệu lực) sang lớp mới, chủ nhiệm mới được báo. Buổi vắng đếm theo học sinh.
- 3. Đổi phòng: Lịch dạy và Tổng quan hiện phòng, kèm nhãn "Đổi phòng". Thông báo ghi rõ phòng mới.
- 4. Đổi giáo viên bộ môn: giáo viên mới thấy, sửa, xóa được bài đã báo; giáo viên cũ mất quyền.
- 5. Điểm nháp của học sinh đã nghỉ không được đếm và không được công bố (vẫn lưu trong dữ liệu).
- 6. Không cho bỏ hoặc giảm số tiết nếu làm mất cột điểm đã nhập.
- 7. Giáo viên tạm khóa không được giao dạy thay, chủ nhiệm, bộ môn mới.

## Phần sửa cấu trúc
- `LeaveRequestService`: thêm `moveToClass()`.
- `AttendanceService`, `PeriodAttendanceService`: đọc, lưu, đếm theo học sinh đang học lớp thay vì theo mã lớp (dữ liệu của em đã chuyển đi không bị xóa khi lớp cũ lưu lại).
- `HomeworkPolicy`, `TeacherHomeworkNoticeController`: quyền theo phân công hiện tại, không theo người tạo.
- `CatalogService`: thêm `assertNoScoreLost()`.
- `Room`: thêm `label()`.
- Không đổi cơ sở dữ liệu, không cần migrate.

## Lưu ý dữ liệu cũ
- Đơn của học sinh đã chuyển lớp TRƯỚC bản sửa này vẫn nằm ở lớp cũ.
- Môn đã bị giảm số tiết từ trước: tăng lại số tiết thì cột điểm hiện lại.

## Test
- File mới `tests/Feature/Admin/AdminTeacherSyncTest.php` (6 test).
- Sửa 1 test trong `TeacherHomeworkNoticeTest.php` cho đúng quy tắc mới.
- Toàn bộ: 1170 test qua.

## Chưa sửa
- Điểm danh theo tiết chưa hiện ở trang Chuyên cần của Admin.
- Môn dạy của giáo viên chỉ có khi nhập từ file.
