# Sửa giao diện: Thời khóa biểu, Bài tập, Chuyên cần, Xin nghỉ

## File
- public/css/student-pages.css (mới)
- public/js/student-pages.js (mới)
- resources/views/student/{timetable,homework,attendance,leave}.blade.php (nạp CSS, JS)

## Sửa cấu trúc (do JS thêm vào, tắt JS thì như cũ)
- Thời khóa biểu trên điện thoại: chọn từng ngày thay vì cuộn cả tuần.
- Bài tập: thêm nút lọc theo loại, nhãn đếm ngược.
- Chuyên cần: thêm 3 ô tổng và thanh tỉ lệ phía trên.
- Xin nghỉ: thêm lý do nhanh, số ngày, đếm ký tự, bấm 2 lần để rút đơn.

## Thông báo và Cá nhân (bản học sinh / phụ huynh)
- resources/views/notifications/index.blade.php, resources/views/profile/show.blade.php; thêm code vào student-pages.css, student-pages.js.
- Thêm bằng JS: ô tìm thông báo, thời gian "… trước", thanh độ mạnh mật khẩu, báo khớp mật khẩu, xem trước ảnh.

## Phụ huynh
- Đổi xưng hô "bạn" thành "con" khi phụ huynh đăng nhập: student/{dashboard,combinations,goals,homework,ai}.blade.php.
- Lý do chọn nhanh ở trang Xin nghỉ viết theo giọng phụ huynh (student-pages.js).
