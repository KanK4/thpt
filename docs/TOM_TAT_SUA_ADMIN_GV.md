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
- File mới `tests/Feature/Admin/AdminTeacherSyncTest.php` (9 test).
- Sửa 1 test trong `TeacherHomeworkNoticeTest.php` cho đúng quy tắc mới.
- Toàn bộ: 1173 test qua.

## Sửa thêm
- Trang Chuyên cần của Admin có bảng "Vắng hoặc đi muộn theo tiết".
- Thêm và sửa giáo viên chọn được "Môn dạy"; môn này được dùng khi xếp phân công ở trang Lớp.
- Học sinh, phụ huynh không còn chọn nhắn tin cho giáo viên đang bị khóa.

## Phần sửa cấu trúc thêm
- `AttendanceOverviewController` và trang chuyên cần: thêm dữ liệu điểm danh theo tiết.
- Form giáo viên, `StoreTeachersRequest`, `TeacherController`, `public/css/admin.css` (dòng nhập thêm một cột).
- `ClassController`: môn của giáo viên lấy cả từ hồ sơ.

# Đợt 3: lịch dạy thay, đổi phòng, chủ nhiệm, khóa tài khoản
- Đổi môn, giáo viên hoặc bỏ một tiết: hủy dạy thay, đổi phòng, nghỉ sắp tới của tiết đó và báo.
- Nhập TKB từ file: tiết giữ nguyên môn và giáo viên thì giữ các thay đổi; còn lại báo đã hủy.
- Xếp lịch gốc, phân công, nhập file: chặn trùng với dạy thay hoặc phòng đổi tới sắp tới.
- Không xóa được phòng đang là phòng đổi tới.
- Đổi chủ nhiệm: chủ nhiệm mới được báo số đơn nghỉ đang chờ.
- Khóa giáo viên: hiện danh sách việc cần phân công lại; trang đổi lịch gắn nhãn người bị khóa.

## Phần sửa cấu trúc đợt 3
- File mới `app/Services/Timetable/TimetableChangeService.php` (chuyển hàm báo đổi lịch từ controller sang).
- Không đổi cơ sở dữ liệu. Toàn bộ: 1179 test qua.
- Chưa kiểm trùng ở chức năng sao chép TKB giữa hai học kỳ.

# Đợt 4: 5 lỗi kết nối Admin và Giáo viên

- Sao chép thời khóa biểu: trùng giáo viên, phòng, dạy thay hoặc giáo viên bị khóa thì báo rõ lớp, tiết và không chép tiết nào (trước đây lỗi 500).
- Không xóa được môn đang phân công cho giáo viên (trước đây xóa luôn cả phân công).
- Không đổi được loại môn khi đã có điểm hoặc kết quả Đạt / Chưa đạt.
- Cho học sinh nghỉ học: đơn xin nghỉ đang chờ được hủy.
- Nhập thời khóa biểu từ file: báo lỗi dòng có giáo viên đang bị khóa.
- Test mới: `tests/Feature/Admin/AdminTeacherGapTest.php`. Không đổi cơ sở dữ liệu, không cần migrate.

- Bổ sung sau khi soát lại: xếp tay từng tiết cũng chặn giáo viên bị khóa; xét tốt nghiệp cũng hủy đơn xin nghỉ đang chờ.

- Đổi giáo viên bộ môn ở trang Lớp: tự hủy dạy thay, đổi phòng sắp tới của các tiết đó và báo tin, giống khi xếp tay.

- Sang năm học mới: giáo viên không còn thấy, sửa, xóa báo lịch của lớp năm cũ (dữ liệu vẫn giữ).
