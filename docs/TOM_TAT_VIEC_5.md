# Việc 5: Thời khóa biểu lớp (quản trị)

## Trang mới
- `/quan-tri/thoi-khoa-bieu/lop`: chọn học kỳ và lớp, xem lưới tuần (Thứ Hai đến Thứ Sáu; Thứ Bảy, Chủ nhật tự hiện nếu có tiết), bấm một ô để xếp, đổi hoặc bỏ tiết (chọn môn kèm giáo viên theo phân công của lớp, phòng không bắt buộc). Tự chặn trùng giáo viên và trùng phòng, báo rõ trùng với lớp nào. Mỗi môn một màu, có chế độ tối.
- Sao chép thời khóa biểu từ học kỳ này sang học kỳ khác (một lớp hoặc tất cả; lớp đã có tiết ở học kỳ đích được giữ nguyên).
- `/quan-tri/thoi-khoa-bieu/lop/nhap`: nhập CSV (cột lop, thu, tiet, mon, ma_gv, phong), kiểm tra từng dòng, xem trước, xác nhận mới ghi. Lớp nào có trong tệp thì thay toàn bộ tiết của lớp đó ở học kỳ đã chọn. Báo lỗi: lớp/môn/giáo viên/phòng không tồn tại, giáo viên chưa được phân công, trùng lớp, giáo viên, phòng ngay trong tệp hoặc với lớp không nằm trong tệp.
- Xuất CSV thời khóa biểu hiện tại (sửa trong Excel rồi nhập lại được) và tải tệp mẫu.

## Đã sửa file có sẵn
- `app/Enums/ActivityAction.php`: thêm 4 hành động thời khóa biểu.
- `app/Policies/SchoolPolicy.php`: thêm `manageTimetable`.
- `config/import.php`: thêm mục `timetable` (số dòng tối đa, dung lượng, thời gian giữ bản xem trước).
- `routes/admin_extra.php`: thêm nhóm route `thoi-khoa-bieu/lop`.
- `public/css/admin.css`, `public/js/admin.js`: thêm khối Việc 5 ở cuối.
- Menu: mục "Thời khóa biểu lớp" tự hiện (đã khai sẵn từ Việc 3).

## Lưu ý
- Lưới cần lớp đã có phân công giảng dạy (bảng teaching_assignments). Lớp chưa phân công sẽ báo "chưa có phân công", việc phân công làm ở Việc 7.
- Một lớp chỉ có một giáo viên cho mỗi môn (theo ràng buộc có sẵn của CSDL).
- Không có dòng nào phải tự sửa.
- Chưa chạy được test trong môi trường soạn (không có PHP): chạy `php artisan test` rồi báo lỗi nếu có.

## File mới
- app/Services/Timetable/TimetableAdminService.php, TimetableCsvImporter.php, TimetableConflictException.php
- app/Http/Controllers/Admin/TimetableClassController.php, TimetableImportController.php
- resources/views/admin/timetable/classes.blade.php, import.blade.php
- tests/Feature/Admin/AdminTimetableClassTest.php (16 test)
