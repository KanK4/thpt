# Việc 2: Giáo viên và phụ huynh (thêm, cấp lại mật khẩu, tạm khóa)

## Trang mới
- `/quan-tri/giao-vien`: thêm một hoặc nhiều giáo viên (bảng nhập nhiều dòng, thêm/xóa dòng), danh sách có tìm kiếm và phân trang, cấp lại mật khẩu, tạm khóa/mở lại.
- `/quan-tri/phu-huynh`: danh sách theo học sinh (lọc "Chưa có phụ huynh"), tạo tài khoản phụ huynh còn thiếu, cấp lại mật khẩu, tạm khóa/mở lại.
- Mật khẩu mới chỉ hiện MỘT lần (flash session), có sao chép, hiện/ẩn, tải CSV ngay trên trình duyệt. Máy chủ không lưu mật khẩu dạng chữ, nhật ký cũng không chứa mật khẩu.
- Tạm khóa hoặc cấp lại mật khẩu sẽ xóa các phiên đăng nhập đang mở của tài khoản đó.

## Đã sửa cấu trúc / file có sẵn
- `app/Enums/ActivityAction.php`: thêm 5 hành động (teachers.created, parent.created, user.password_reset, user.activated, user.deactivated).
- `app/Policies/SchoolPolicy.php`: thêm `manageAccounts`.
- `resources/views/admin/partials/nav.blade.php`: thêm 2 mục menu.
- `public/css/admin.css`, `public/js/admin.js`: thêm khối Việc 2 ở cuối.

## PHẢI TỰ SỬA 1 DÒNG
Mở `routes/web.php`, ở dòng cuối cùng (ngay dưới `require __DIR__.'/teacher_extra.php';`) thêm:
```php
require __DIR__.'/admin_extra.php';
```
(các việc sau cũng thêm route vào `routes/admin_extra.php`, không phải sửa web.php nữa.)

## File mới
- app/Services/Accounts/AccountService.php
- app/Http/Controllers/Admin/TeacherController.php, ParentController.php
- app/Http/Requests/Admin/StoreTeachersRequest.php, StoreParentRequest.php
- routes/admin_extra.php
- resources/views/admin/teachers/index, admin/parents/index, admin/partials/credentials
- tests/Feature/Admin/AdminAccountsTest.php
