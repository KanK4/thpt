# Việc 4: Gửi thông báo (quản trị)

## Trang mới
- `/quan-tri/thong-bao` (`admin.announcements.create`, `admin.announcements.store`): chọn người nhận (cả trường, giáo viên, học sinh, phụ huynh, hoặc theo lớp: tất cả / học sinh / phụ huynh / giáo viên của lớp), soạn tiêu đề và nội dung, xem trước ngay, thấy số tài khoản sẽ nhận trước khi gửi, hộp xác nhận, bảng "Đã gửi gần đây" kèm tỉ lệ đã đọc.
- Chỉ gửi tới tài khoản đang hoạt động, cùng trường; học sinh đã rời lớp, nghỉ học không nhận. Thông báo hiện ở chuông và trang Thông báo của người nhận (dùng lại `AnnouncementService`, loại "Thông báo chung").

## Đã sửa file có sẵn
- `app/Enums/ActivityAction.php`: thêm `AnnouncementSent`.
- `app/Policies/SchoolPolicy.php`: thêm `sendAnnouncements`.
- `routes/admin_extra.php`: thêm nhóm route `thong-bao`.
- `public/css/admin.css`, `public/js/admin.js`: thêm khối Việc 4 ở cuối (hàm `composeForm`).
- Menu quản trị tự hiện mục "Gửi thông báo" (đã khai sẵn từ Việc 3), không phải sửa menu.

## Không có dòng nào phải tự sửa.
## Chưa chạy được test (môi trường soạn không có PHP): chạy `php artisan test` rồi báo lỗi nếu có.

## File mới
- app/Services/Announcements/AdminAnnouncementService.php
- app/Http/Controllers/Admin/AnnouncementController.php
- app/Http/Requests/Admin/StoreAnnouncementRequest.php
- resources/views/admin/announcements/create.blade.php
- tests/Feature/Admin/AdminAnnouncementTest.php (10 test)
