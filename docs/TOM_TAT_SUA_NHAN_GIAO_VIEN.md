# Sửa giao diện Nhắn giáo viên (học sinh, phụ huynh)

Đã đổi cấu trúc:
- resources/views/student/messages.blade.php: gộp hai khối "Giáo viên trả lời" và "Tin đã gửi" thành một cuộc trò chuyện; ô soạn tin nằm dưới khung; thêm thẻ giáo viên chủ nhiệm và nút gọi.
- public/css/messages.css (mới): giao diện riêng cho trang này, không dùng các lớp .msg-* trong extras.css nữa.
- public/js/messages.js (mới): tin nhắn mẫu, tự cuộn tới tin mới, Ctrl+Enter để gửi.
- app/Http/Controllers/GuardianMessageController.php: học sinh nhắn được giáo viên bộ môn đang dạy lớp (trước chỉ nhắn chủ nhiệm).
- tests/Feature/ConnectedPagesTest.php: thêm kiểm tra cho quyền nhắn mới.
- Ô soạn tin thu gọn thành một thanh, bấm vào mới mở (messages.blade.php, messages.css, messages.js).
