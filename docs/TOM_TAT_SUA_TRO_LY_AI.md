# Sửa giao diện Trợ lý AI (theo trang Nhắn giáo viên)

## File đã sửa
- `resources/views/student/ai.blade.php`
- `public/css/student-ai.css` (viết lại)
- `public/js/student-ai-fx.js` (thêm đoạn gập lịch sử)

## Đã sửa cấu trúc
- Bỏ thanh tiêu đề gradient trong khung chat (tiêu đề chỉ còn cho trình đọc màn hình).
- Cột phải mới `aside.ai-side`: thẻ "Trợ lý học tập" (có nút Cuộc trò chuyện mới), lịch sử, dòng lưu ý màu vàng.
- Lịch sử bọc trong `<details>`: điện thoại, iPad gập sẵn; máy tính mở sẵn.
- Khung chat: nền, bong bóng giống Nhắn giáo viên; ô nhập bo tròn. Máy tính vừa một màn hình, chỉ phần tin nhắn cuộn.
- Điện thoại: ẩn biểu tượng, dòng phụ và chữ "Gửi" cho gọn.

## Giữ nguyên
Bề rộng trang, thu gọn menu, thông báo, màu sắc, chế độ sáng/tối, controller, route.

## Khung chat kiểu Zalo (Trợ lý AI và Nhắn giáo viên)
- Trang vừa màn hình, chỉ phần tin nhắn cuộn, ô nhập đứng yên; có nút ↓ về tin mới nhất (`public/js/chat-jump.js`).
- Đã sửa: `messages.css`, `student-ai.css`, `messages.blade.php`, `ai.blade.php`.
- Đổi cấu trúc trên điện thoại, iPad: ẩn dòng mô tả và lưu ý; lịch sử AI mở đè lên khung chat.
- Màn hình thấp dưới 500px (điện thoại xoay ngang) vẫn cuộn cả trang như cũ.
