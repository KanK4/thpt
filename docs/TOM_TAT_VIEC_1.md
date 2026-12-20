# Việc 1: Khung quản trị + 3 trang (Khóa điểm, Trợ lý AI, Nhập học sinh)

## Đã sửa cấu trúc
- `resources/views/layouts/admin.blade.php`: viết lại phần header. Menu tách ra `admin/partials/nav.blade.php` (thêm trang mới chỉ cần thêm 1 dòng trong mảng `$items`). Menu quản trị thành dải cuộn ngang dưới header trên điện thoại/iPad, nằm cùng hàng trên máy tính.
- `semesters/index.blade.php`: bảng 6 cột đổi thành danh sách thẻ theo từng năm học, có thẻ số liệu, chip lọc Tất cả/Đang mở/Đã khóa, thanh thời gian học kỳ. Khóa/mở khóa dùng hộp xác nhận.
- `ai/index.blade.php`: thêm công tắc minh họa và khung "Trợ lý AI hoạt động thế nào"; tắt AI có hộp xác nhận.
- `students/import.blade.php`: ô chọn tệp đổi thành vùng kéo thả; khung định dạng tệp tách riêng; bảng kiểm tra có chip lọc dòng lỗi; bảng kết quả mật khẩu bị làm mờ, có nút hiện/ẩn và sao chép; trên điện thoại bảng đổi thành thẻ.

## Giữ nguyên
Route, tên field, controller, service, và mọi chữ mà test đang kiểm tra (Đang chạy, Đã khóa, Đang mở, Hợp lệ: N, Tệp hợp lệ., Bật/Tắt Trợ lý AI, data-step, Menu quản trị...).

## File
- public/css/admin.css (mới), public/js/admin.js (mới)
- resources/views/layouts/admin.blade.php (sửa)
- resources/views/admin/partials/{nav,icons,user-menu}.blade.php (mới)
- resources/views/admin/semesters/index.blade.php, admin/ai/index.blade.php, admin/students/import.blade.php (sửa)
