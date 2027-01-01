# Trang Cá nhân quản trị, bỏ thông báo nhận của admin

## Sửa cấu trúc
- `resources/views/profile/show.blade.php`: thêm nhánh `@if admin` gọi `profile._admin`; ba vai trò còn lại không đổi.
- `resources/views/profile/_admin.blade.php` (mới): cột trái là ảnh đại diện và tài khoản, cột phải là đổi mật khẩu (dưới 900px xếp dọc).
- `public/css/admin-profile.css`, `public/js/admin-profile.js` (mới): giao diện, kéo thả và xem trước ảnh, độ mạnh mật khẩu.

## Thông báo
- Bỏ mục "Thông báo" trong menu tên của admin.
- `routes/web.php`: `/thong-bao` chỉ còn học sinh, phụ huynh, giáo viên; admin vào sẽ bị 403.
- Giữ nguyên chức năng "Gửi thông báo" của admin.

## Test
- Sửa `NotificationPageTest.php`, `AvatarChipTest.php` theo thay đổi trên.

## Vừa màn hình PC, iPad, điện thoại (4 phân quyền)
- Sửa `resources/views/profile/show.blade.php`; thêm `public/css/profile-fit.css`, `public/js/profile-tabs.js`.
- Đổi cấu trúc: điện thoại chia 2 tab "Thông tin" / "Đổi mật khẩu".

## Giao diện chung 4 phân quyền, hai tab
- Tab "Thông tin cá nhân" và tab "Ảnh & mật khẩu" (địa chỉ /ca-nhan#doi-mat-khau). Thay cho bản chia tab trên điện thoại ở trên.
- `ProfileController.php` lấy thêm ngày sinh, giới tính, địa chỉ, số điện thoại.
- `_admin.blade.php`, `admin-profile.css`, `admin-profile.js` không còn dùng.

## Thêm thông tin theo vai trò (01/01/2027)
- Sửa cấu trúc: thẻ "Thông tin cá nhân" có thêm nhóm phụ bên dưới (`show.blade.php`, `profile-fit.css`, `ProfileController.php`).
- Học sinh: nhóm "Phụ huynh" (chuyển SĐT phụ huynh vào đây). Giáo viên: môn giảng dạy, lớp chủ nhiệm, lớp đang dạy. Quản trị: trường, năm học, lần đăng nhập, ngày tạo.
- Thêm test trong `ProfileTest.php`.

## Thiết kế lại để vừa màn hình PC (01/01/2027)
- Sửa cấu trúc `show.blade.php`: thẻ avatar cột trái đổi thành băng tên ngang; thông tin và nhóm phụ thành hai thẻ cạnh nhau; bỏ ô "Vai trò" (đã có trên băng tên); lớp đang dạy hiện dạng nhãn.
- `profile-tabs.js`: đưa hai tab lên cùng hàng tiêu đề. `profile-fit.css`: viết lại.

## Thông tin trường và đổi tên đăng nhập quản trị (01/01/2027)
- Sửa cấu trúc trang `/truong` (`admin/school/edit.blade.php`): băng xem trước ở trên, hai thẻ "Thông tin trường" và "Ảnh trường"; thêm ô mã trường.
- Trang Cá nhân của quản trị: liên kết sang trang trường; thẻ đổi tên đăng nhập trong tab "Ảnh & mật khẩu" (`AdminUsernameController.php`, route `/ca-nhan/ten-dang-nhap`).

## Họ tên quản trị và tab "Ảnh & mật khẩu" (01/01/2027)
- Quản trị đổi được họ tên cùng tên đăng nhập.
- Sửa cấu trúc tab: còn hai thẻ bằng nhau (ảnh + tài khoản, mật khẩu), có xem trước ảnh (`avatar-picker.js`).
- Quản trị: "Đăng nhập gần nhất" và "Ngày tạo tài khoản" nằm cùng một hàng.
