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

## Rà soát toàn bộ giao diện giáo viên trên PC, iPad, điện thoại (27/12/2026)

File:
- public/css/teacher-ui.css, public/js/teacher-ui.js (mới)
- resources/views/layouts/teacher.blade.php (thêm 2 dòng nạp 2 file trên)
- public/js/teacher-announce.js, teacher-schedule.js, teacher-scores-index.js

Đã sửa lỗi:
- Phiếu nhập điểm và Tiến độ nhập điểm bị tràn ngang trên iPad, điện thoại.
- Rèn luyện mất CSS (bị xóa ở commit "gui thong bao"), đã khôi phục.
- Gửi thông báo: chữ "Gửi cho" đè lên ô nội dung khi màn hình thấp.
- Bảng điểm đầy đủ trên điện thoại: cột tên chiếm hết màn hình.
- Trang chỉ dư một đoạn ngắn: tự thu khoảng trống cho vừa màn hình.

Sửa cấu trúc:
- Điện thoại: menu trên đầu chuyển xuống thanh đáy; đầu trang còn 1 hàng.
- iPad: đầu trang gọn 1 hàng.
- Lớp chủ nhiệm: từ 768px, 9 nút chức năng nằm 1 hàng (biểu tượng trên, chữ dưới).
- Lịch dạy trên điện thoại: chọn từng ngày.
- Tiến độ nhập điểm trên điện thoại: mỗi lớp là một thẻ.

Hiệu ứng thêm: thẻ hiện dần, gợn sóng khi bấm nút, nổi khi rê chuột, nút lên đầu trang.
