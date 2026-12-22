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
