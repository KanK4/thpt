# Việc 3: Khung quản trị mới (thanh bên) + sửa lỗi giao diện + trang Tổng quan

## Đã sửa cấu trúc
- `layouts/admin.blade.php`: thanh menu ngang đổi thành thanh bên trái (máy tính, có nút thu gọn nhớ lựa chọn) và ngăn kéo (iPad, điện thoại, có nút ☰, vuốt trái hoặc Esc để đóng). Thân trang không còn `container-xxl`, đổi thành `.adm-page` (tối đa 1320px).
- `admin/partials/nav.blade.php`: menu chia nhóm (Tổng quan, Học vụ, Tài khoản, Truyền thông, Hệ thống). Mục nào chưa có route thì tự ẩn nên các việc sau chỉ cần thêm route là menu tự hiện (đã khai sẵn thời khóa biểu lớp, thời khóa biểu giáo viên, gửi thông báo, nhật ký).
- `home.blade.php`: thêm nút "Tổng quan quản trị" cho admin.

## Lỗi trong ảnh đã sửa
- Menu bị gạch chân: do `teacher.css` gạch chân mọi thẻ `a` không có class. Link menu nay có class `adm-nav-link`.
- Nút "Tải tệp CSV mẫu", "Thêm giáo viên" trong banner bị chìm (chữ xanh trên nền xanh): thêm luật `.ds-banner .ds-btn--soft` ở cuối `admin.css`.
- Menu bị cắt chữ "Phụ huy": hết lỗi vì menu nằm ở thanh bên.
- Thanh cuộn dọc thừa ở bảng phụ huynh, ô tìm bị cắt chữ, nút × xóa dòng nhỏ: sửa trong `admin.css`.

## Trang mới
- `/quan-tri` (`admin.dashboard`): số liệu, việc cần chú ý, tình trạng AI và học kỳ, lối tắt, hoạt động gần đây.

## Không có dòng nào phải tự sửa. Route nằm sẵn trong `routes/admin_extra.php`.
## Chưa chạy được test trong lần này (môi trường soạn không có PHP). Hãy chạy `php artisan test` và báo lỗi nếu có.

## Kế hoạch các việc tiếp (mỗi việc một zip)
4. Gửi thông báo: toàn trường, toàn giáo viên, toàn học sinh, toàn phụ huynh, theo lớp.
5. Thời khóa biểu lớp: nhập bằng lưới hoặc CSV, kiểm tra trùng giáo viên, trùng phòng.
6. Thời khóa biểu giáo viên: tự tổng hợp từ thời khóa biểu lớp, nhập CSV, cảnh báo xung đột.
7. Lớp và phân công giảng dạy: tạo lớp, gán GVCN, gán giáo viên dạy môn, chuyển lớp học sinh.
8. Nhật ký hoạt động: xem, lọc theo hành động, người làm, ngày.
9. Quản lý năm học và học kỳ: tạo năm học mới, đặt học kỳ hiện tại.
10. Học sinh lẻ: thêm một học sinh, sửa thông tin, cho nghỉ học, xuất danh sách CSV.
