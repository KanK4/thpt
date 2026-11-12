# TIẾN ĐỘ DỰ ÁN

Cập nhật lần cuối: 15/10/2026 (sau commit `e091f30`, hết Thẻ 1). Cập nhật file này khi xong một đợt việc (khoảng 4 đến 5 commit, hoặc khi cuộc chat sắp đầy) rồi commit và tải lại lên kho kiến thức của dự án Claude. Claude sẽ chủ động nhắc.

## Đã xong (kèm mã commit)
1. `fb36497` Tạo CSDL 33 bảng, `config/grading.php`, enum `Role`.
2. `39ed399` Khung giao diện học sinh bằng Blade, trang Tổng quan dùng dữ liệu mẫu (route tạm `/demo/tong-quan`).
3. `a1ddbae` Thay `User`, `UserFactory`, `DatabaseSeeder` mặc định; thêm `School`, `Student`, `Teacher`.
4. `1e3352b` Thêm 27 Model, 9 Enum, lệnh `dev:check-models` (31 Model đều đọc được CSDL).
5. `3637c97` Seeder dữ liệu mẫu (450 học sinh, 30 giáo viên, 51.362 điểm).
6. `22a3785` `GradeCalculator` (số nguyên, 10 test qua), `ScoreSeeder` dùng `GradeCalculator`.
7. `a931e2e` CSDL test riêng `hoc_tap_thpt_test`, chốt chặn trong `tests/TestCase.php`, 3 test nền qua (kể cả ràng buộc điểm 0 đến 10 ở tầng CSDL).
8. `e135861` Đăng nhập: `LoginService` + `LoginResult`, `LoginController`, `LoginRequest`, `config/security.php`, trang đăng nhập, trang chủ tạm `home`, routes guest/auth (throttle 10 lần/phút), `LoginTest` (11 test qua, đã chạy thật). Commit này cũng đưa `docs/BOI_CANH.md` và `docs/TIEN_DO.md` vào Git.
9. `ec46ebd` Xóa `tests/Feature/ExampleTest.php` mặc định (vì `/` nay chuyển hướng về đăng nhập; `LoginTest` đã có test thay thế).
10. `6743b2c` Thêm state `passwordChanged()` cho `UserFactory`; `LoginTest` dùng state này.
11. `14ecba6` Buộc đổi mật khẩu lần đầu: middleware `EnsurePasswordChanged`, `PasswordChangeController`, `PasswordChangeService`, `ChangePasswordRequest`, trang `auth/change-password`, route `/password/change` (throttle 6 lần/phút), `min_password_length` trong `config/security.php`, `ForcePasswordChangeTest` (9 test qua).
12. `57701cd` Sửa giao diện auth: icon con mắt cho ô mật khẩu (partial `password-field` + `public/js/password-toggle.js`), bỏ viền focus kép, nút Đăng xuất dạng outline, căn giữa thẻ (`auth.css` viết lại).
13. `ed0c21c` Phân quyền hai lớp: middleware `EnsureRole`, `StudentPolicy`, `StudentDashboardController`, route `/hoc-sinh/{student}/tong-quan` (`student.dashboard`), `StudentAccessTest` (9 test qua).
14. `3ce495b` Trang chủ: `HomeController` truyền `$student`, nút Tổng quan trỏ tới route thật theo hồ sơ (học sinh: `$user->student`, phụ huynh: `$user->child`), `HomeLinkTest` (4 test qua).
15. `e091f30` Bỏ route tạm `/demo/tong-quan`; menu "Tổng quan" trong `layouts/student.blade.php` trỏ tới `student.dashboard`; `DemoRouteRemovedTest` (2 test qua).

Toàn bộ bộ test: 49 test qua (154 assertion), đã chạy thật.

## Thẻ 1 - Đăng nhập và phân quyền: XONG (commit 8 đến 15)
Đăng nhập, buộc đổi mật khẩu lần đầu, phân quyền hai lớp (vai trò + từng hồ sơ), trang Tổng quan có bảo vệ. Giáo viên chưa có quyền xem hồ sơ học sinh nào (chờ Thẻ 2). Admin và giáo viên chưa có trang riêng, đăng nhập xong vẫn ở trang chủ tạm.

## Việc tiếp theo: Thẻ 2 - Nhập điểm của giáo viên (mở cuộc chat mới)
- Giáo viên chỉ nhập điểm đúng môn/lớp được phân công; mở `StudentPolicy::view` cho giáo viên theo phân công.
- Cần xem trước khi viết: `app/Models/Teacher.php`, `app/Models/Score.php`, các Model/bảng phân công giảng dạy (xem trong `database/migrations`), `app/Policies/StudentPolicy.php`.

## Các thẻ nhiệm vụ sau (mỗi thẻ một cuộc chat riêng)
2. Nhập điểm của giáo viên (chỉ môn/lớp được phân công).
3. Công bố điểm (nháp sang đã công bố, ghi `score_audit_logs`, khóa điểm theo học kỳ).
4. Trang Tổng quan dùng số liệu thật (thay `DemoDashboardData` bằng `DashboardService`, dùng `GradeCalculator`).
5. Phân tích học tập và cảnh báo.
6. Mục tiêu học tập và điểm tổ hợp.
7. Thời khóa biểu, bài tập, thông báo (cần thêm dữ liệu mẫu).
8. Trợ lý AI (chỉ đọc điểm đã công bố; có công tắc bật/tắt).
9. Admin: nhập danh sách học sinh từ Excel/CSV.
10. Triển khai chạy thật (máy chủ, HTTPS, CSDL riêng, sao lưu, `APP_DEBUG=false`).

## Lưu ý còn mở
- Truy cập chéo hiện trả 403 (lộ việc hồ sơ có tồn tại). Cân nhắc trả 404 khi làm phần giáo viên; đây là quyết định thiết kế, chưa đổi.
- `is_active` mới được kiểm ở lúc đăng nhập; chưa rõ tài khoản bị vô hiệu hóa giữa chừng có bị đá khỏi phiên đang mở hay không. Cần xem và có thể thêm vào middleware.
- `User::child()` là `hasOne`: mỗi phụ huynh chỉ lấy được một con ở trang chủ. Policy so theo từng bản ghi nên vẫn đúng; nếu có phụ huynh nhiều con thì đổi quan hệ và trang chọn con.
- `layouts/student.blade.php` vẫn lấy khối người dùng từ `$d['student']` (dữ liệu mẫu) và nút Đăng xuất là `#`, chưa phải form POST: Thẻ 4 đổi sang người dùng thật và làm nút Đăng xuất.
- Mọi code do AI viết chưa từng được AI chạy thử; chỉ tin kết quả người dùng đã chạy.
- Giao diện auth còn việc tinh chỉnh sau (đã hoãn): thanh cuộn dọc ở trang đổi mật khẩu khi cửa sổ thấp, độ đậm viền ô nhập (`--field-border` trong `auth.css`), kiểm tra thẻ đã nằm giữa màn hình chưa.
- Tài khoản mẫu còn cờ `must_change_password = true` sẽ bị buộc đổi mật khẩu khi đăng nhập (`HS001` trong CSDL phát triển hiện đang `false`); cân nhắc đặt cờ trong Seeder. Đổi mật khẩu mẫu thì `migrate:fresh --seed` sẽ đưa về như cũ.
- Các mục "chưa kiểm chứng" ở `BOI_CANH.md` mục 7 cần được xác nhận trước khi coi là chốt.
