# Menu Tài khoản và Nhập giáo viên (26/12/2026)

## Cần chạy sau khi chép đè
    php artisan migrate
(thêm cột `subject_id` vào bảng `teachers` để lưu Môn học)

## Đã sửa cấu trúc
- Menu: "Nhập học sinh" chuyển từ nhóm Học vụ xuống Tài khoản. Thứ tự: Nhập học sinh, Học sinh, Phụ huynh, Nhập giáo viên, Giáo viên.
- Khung "Nhập từ Excel, CSV" trong trang Giáo viên được tách thành trang riêng `/quan-tri/giao-vien/nhap-danh-sach`; trang Giáo viên còn nút "Nhập từ Excel".
- Route cũ `admin.teachers.import` / `admin.teachers.template` đổi thành `admin.teacher-import.*`.
- Trang Giáo viên thêm cột Môn học.

## Cách nhập
Tải mẫu Excel, điền, tải lên, xem trước, xác nhận, lưu mật khẩu.
Bắt buộc: Mã giáo viên, Họ tên, Môn học (tên hoặc mã môn đã có ở "Môn học, tiết, phòng"). Mỗi giáo viên một môn. Tối đa 100 dòng.

## Chưa làm
Thêm giáo viên bằng tay và trang Sửa giáo viên chưa có ô chọn Môn học.
