# Sửa giao diện Nhắn giáo viên (học sinh, phụ huynh)

Đã đổi cấu trúc:
- resources/views/student/messages.blade.php: gộp hai khối "Giáo viên trả lời" và "Tin đã gửi" thành một cuộc trò chuyện; ô soạn tin nằm dưới khung; thêm thẻ giáo viên chủ nhiệm và nút gọi.
- public/css/messages.css (mới): giao diện riêng cho trang này, không dùng các lớp .msg-* trong extras.css nữa.
- public/js/messages.js (mới): tin nhắn mẫu, tự cuộn tới tin mới, Ctrl+Enter để gửi.
