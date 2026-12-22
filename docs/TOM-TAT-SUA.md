# Tóm tắt sửa giao diện quản trị

## Đã sửa cấu trúc
`resources/views/admin/dashboard/index.blade.php`
- Bọc toàn trang trong `.adm-dash`.
- Đổi 2 hàng thẻ thành 2 cột: trái là "Việc cần chú ý" + "Lối tắt", phải là "Hệ thống" + "Hoạt động gần đây".

## Đã sửa kiểu và hành vi
- `public/css/admin.css`: thêm đoạn mới ở cuối file (menu và trang tổng quan).
- `public/js/admin.js`: hàm `navScroll`, cuộn danh sách menu thay vì cả thanh bên.

## Liên kết học sinh và phụ huynh
- Cần chạy `php artisan migrate` (thêm cột `parent_phone`, `address` vào bảng `students`).
- Tệp nhập thêm 3 cột tùy chọn: Phụ huynh, SĐT phụ huynh (hoặc "SĐT"), Địa chỉ.
- Đã sửa cấu trúc trang "Sửa học sinh": form có thêm phần phụ huynh; thêm thẻ "Tài khoản"; nút cấp lại mật khẩu chuyển vào thẻ này.
- Tài liệu cần cập nhật: phần mẫu nhập học sinh và phần thu thập dữ liệu (nay có địa chỉ).
