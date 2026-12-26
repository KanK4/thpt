# Sửa giao diện giáo viên: Duyệt đơn xin nghỉ

- resources/views/teacher/homeroom/leave.blade.php
- public/css/teacher-leave.css, public/js/teacher-leave.js (mới)
- Sửa cấu trúc: thẻ đơn có chữ cái đầu tên; JS thêm lời nhắn nhanh, bấm 2 lần để từ chối, lọc đơn đã xử lý.

## Phiếu điểm, Điểm lớp chủ nhiệm, Liên hệ phụ huynh, Lịch sử sửa điểm
- views/teacher/{homeroom/contacts,homeroom/scores,homeroom/report-card,subject/history}.blade.php
- public/css/teacher-extra.css, public/js/teacher-extra.js (mới)
- Sửa cấu trúc: bảng liên hệ thành thẻ trên điện thoại; thêm ô tìm, sắp xếp bảng điểm, tô điểm dưới 5,0.

## Thông báo và Cá nhân của giáo viên
- public/css/teacher-account.css, public/js/teacher-account.js (mới)
- Sửa cấu trúc: trang Cá nhân chia 2 cột trên màn rộng; thông báo thành từng thẻ, thêm tìm kiếm và lọc chưa đọc.
