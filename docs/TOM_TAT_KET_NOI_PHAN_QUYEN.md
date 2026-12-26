# Kết nối giữa các phân quyền

- Đơn nghỉ đã duyệt: giáo viên bộ môn thấy chọn sẵn "Vắng có phép"; phụ huynh không bị báo vắng không phép.
- Admin đổi/hủy đổi lịch: báo lớp, phụ huynh, giáo viên.
- Chủ nhiệm: số đơn chờ trên menu, nút duyệt ở thông báo.
- Công bố rèn luyện: báo học sinh, phụ huynh.
- File mới: app/Services/Announcements/ClassRecipients.php, tests/Feature/Attendance/CrossRoleNoticeTest.php

## Ảnh và tên trường
- resources/views/partials/favicon.blade.php, public/img/favicon.svg (mới); 4 file layouts dùng chung.
- Xóa ảnh trường thì biểu tượng tab về ảnh mặc định.

## Đổi mật khẩu (dùng chung 4 phân quyền)
- resources/views/partials/password-inputs.blade.php, public/css/password.css, public/js/password-meter.js (mới).
- Đã bỏ thanh độ mạnh riêng ở admin, học sinh, giáo viên.
