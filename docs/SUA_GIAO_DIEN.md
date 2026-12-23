# Sửa giao diện Học sinh / Phụ huynh

## Sửa cấu trúc
- admin/students/index: khối "Thêm một học sinh" đổi thành <details> (thu gọn, tự mở khi có lỗi); form chia 2 nhóm Học sinh / Phụ huynh và liên hệ; bấm cả dòng để mở hồ sơ.
- admin/students/edit: thêm nút Tạm khóa / Mở lại phụ huynh trong thẻ Tài khoản; nút Lưu nằm trong thanh dính đáy.
- admin/parents/index: khối tạo tài khoản đổi thành <details> (chỉ tự mở khi còn học sinh thiếu phụ huynh, có lỗi hoặc được điền sẵn mã).

## File mới
- public/css/admin-people.css
- public/js/admin-people.js

## Giáo viên
- Trang danh sách: thêm khối nhập Excel/CSV; khối thêm tay thu gọn; bỏ ô sửa trong bảng, chuyển sang trang riêng admin/teachers/edit.
- Cơ sở dữ liệu: bảng teachers thêm date_of_birth, gender, address (cần php artisan migrate).
- File mới: TeacherImportController, teachers/edit.blade.php, migration 2026_12_22_000002.

## Nhập học sinh: bước 2, bước 3 (sửa cấu trúc)
- admin/students/import: bảng "Từng dòng của tệp" đổi thành danh sách thẻ, lỗi nằm dưới từng học sinh.
- Bảng "Tài khoản vừa tạo" đổi thành thẻ: học sinh và 2 ô tài khoản (học sinh, phụ huynh).
- Thẻ "Kết quả kiểm tra": thêm thanh tỉ lệ dòng hợp lệ.

## Nghỉ tiết, dạy thay, đổi phòng (sửa cấu trúc)
- Màn rộng chia 2 cột: bên trái là form, bên phải là "Thay đổi sắp tới".
- Ô chọn tiết đổi thành thẻ tiết; loại thay đổi đổi thành 3 nút chọn.
- Ô giáo viên / phòng chỉ hiện đúng loại; chọn ngày hoặc lớp là tự tải tiết.
- Bảng thay đổi đổi thành danh sách nhóm theo ngày, có hỏi lại khi bấm Hủy.
- File: views/admin/timetable-changes.blade.php, public/css/admin-changes.css, public/js/admin-changes.js.

## Lên lớp (sửa cấu trúc)
- Lớp hiện tại và lớp đích nằm chung một hàng phía trên; danh sách học sinh đổi thành lưới thẻ.
- Thêm tìm kiếm, chọn/bỏ chọn tất cả, lọc em ở lại, thanh đếm dính đáy và hộp xác nhận.
- Chưa có lớp đích thì hiện cảnh báo kèm nút đi tạo, và khóa nút Xác nhận.
- File: views/admin/promotion.blade.php, public/css/admin-promotion.css, public/js/admin-promotion.js.
