# BỐI CẢNH DỰ ÁN (dán/nạp vào đầu mỗi cuộc chat mới)

## 1. Dự án
Hệ thống hỗ trợ quản lý và phân tích quá trình học tập cho học sinh THPT. Làm một mình, khoảng 3 tháng.
Bốn vai trò: quản trị trường (admin), giáo viên, học sinh, phụ huynh. Trọng tâm: trang **Tổng quan** và **Phân tích học tập**.
Hiện chỉ dùng **DỮ LIỆU MẪU** (1 trường mẫu "THPT ABC"). Chưa có dữ liệu thật.

## 2. Môi trường
- Laravel 12, Blade, Chart.js (nạp bằng CDN, không dùng Node), Bootstrap 5 cho giao diện admin/giáo viên.
- XAMPP (PHP + MariaDB) trên Windows, gõ lệnh bằng PowerShell. Thư mục dự án: `E:\Code\Code\hoc-tap-thpt`.
- Hai CSDL tách biệt: `hoc_tap_thpt` (phát triển, có dữ liệu mẫu) và `hoc_tap_thpt_test` (chỉ để chạy test; `phpunit.xml` ép dùng DB này, `tests/TestCase.php` từ chối chạy nếu tên CSDL không kết thúc bằng `_test`).
- CSDL thật sau này là một CSDL riêng, trống, chỉ `migrate` (không seed). Seeder tự từ chối chạy ở môi trường production.

## 3. Cách làm việc với AI
- Hướng dẫn **từng bước nhỏ, mỗi lần tối đa một câu hỏi**; người dùng làm theo và dán lại kết quả.
- AI **không chạy được PHP/XAMPP**. Không được nói "chạy đúng" khi người dùng chưa chạy thật. Code mới luôn phải được người dùng chạy thử rồi báo kết quả.
- Không tự ý đổi tiêu chuẩn thiết kế hay quy chuẩn code trừ khi người dùng yêu cầu. Chỉ làm đúng thẻ nhiệm vụ đang làm.
- AI đóng vai chuyên gia PHP/Laravel/MySQL/Bootstrap, chủ động đưa hướng đi; người dùng làm theo.
- Không cập nhật `TIEN_DO.md` sau mỗi bước; AI chủ động nhắc và đưa bản mới khoảng sau 4 đến 5 commit hoặc khi cuộc chat đã dài. Khi commit, người dùng dán kết quả lệnh `git commit` (có mã commit).
- Ưu tiên **tạo file cho người dùng tải xuống** (nhiều file thì gói zip, cấu trúc thư mục trùng dự án) thay vì bắt chép code từ tin nhắn; file nào AI chưa có nội dung thì xin người dùng gửi lên. Sửa rất ít dòng mới gửi đoạn code trong tin nhắn.
- Khi đưa lệnh terminal: **mỗi khung code là đúng một lệnh, một dòng**, và ghi rõ điều đó; không để hai lệnh chung một khung mà không nói rõ. Lệnh dài cũng giữ nguyên một dòng.
- Commit Git **viết không dấu**, sau mỗi bước đã chạy được.
- Không chạy `migrate:fresh` trên CSDL có dữ liệu thật (chỉ dùng cho CSDL phát triển).

## 4. Quy chuẩn code (đã chốt)
- Controller mỏng; nghiệp vụ nằm trong `app/Services/...`. Dùng FormRequest để kiểm tra dữ liệu vào.
- Hệ số, ngưỡng, cách làm tròn đọc từ `config/grading.php`; chính sách đăng nhập từ `config/security.php`. Không viết cứng trong code.
- **Chỉ lưu điểm gốc**; ĐTB luôn tính khi cần, bằng `App\Services\Grading\GradeCalculator` (nơi duy nhất tính điểm, dùng số nguyên, không dùng số thực).
- Học sinh, phụ huynh, biểu đồ, thông báo, AI **chỉ thấy điểm đã công bố**: mọi đường đọc phải dùng `->published()` (có trên `Score`, `CommentResult`, `TermResult`).
- CSDL: tên tiếng Anh, snake_case, điểm dùng `decimal(4,2)` (Model cast `decimal:2`, ra chuỗi). Mọi bảng chính có `school_id`.
- Phân quyền **hai lớp**: Middleware (vai trò) + Policy (quyền trên từng bản ghi).
- Mỗi chức năng quan trọng có test; test chạm CSDL phải dùng `RefreshDatabase` trên `hoc_tap_thpt_test`.
- Code theo chuẩn clean code, tối ưu hiệu suất, dùng tính năng PHP mới (kiểu dữ liệu chặt, enum, constructor promotion...), trong khuôn các quy chuẩn trên.
- Route phân quyền viết bằng `EnsureRole::allow(Role::...)` (không gõ chuỗi vai trò) cộng `can:...` cho quyền theo từng hồ sơ; Policy dùng `match` trên `$user->role` không có `default`, để thêm vai trò mới mà quên xử lý thì lỗi to lên thay vì lặng lẽ cho qua.
- `UserFactory` mặc định `must_change_password = true`; test cần user vào được trang trong hệ thống dùng `User::factory()->passwordChanged()`.

## 5. Tiêu chuẩn giao diện đã duyệt (mockup v2, học sinh/phụ huynh)
- Màu chủ đạo xanh dương `#2c4fd9` (chế độ tối `#8fa5ff`), nền `#f3f6fd`, chữ `#18203a`, **chữ phụ tối thiểu `#595959`**. Font **Be Vietnam Pro**.
- Thẻ bo góc 22px; nút, ô nhập, dropdown bo 14px; thanh tiến độ mỏng 7px. Cảnh báo ba mức: vàng (cần chú ý), xanh dương (dưới mục tiêu), đỏ (nguy cơ). Thanh điểm tổ hợp: dưới 8,0 màu cam, từ 8,0 trở lên xanh lá.
- Số thập phân dùng **dấu phẩy** trên giao diện (8,1). Nhãn tiếng Việt, ngôn ngữ cảnh báo nhẹ nhàng.
- Tiếp cận (WCAG): tương phản chữ tối thiểu 4.5:1, đủ `aria`, có nút "Bỏ qua menu", viền focus rõ, dùng được bằng bàn phím, tôn trọng "giảm chuyển động", có chế độ tối. Không truyền đạt ý nghĩa chỉ bằng màu.
- Responsive: máy tính menu trái đầy đủ; tablet menu thu thành cột biểu tượng; điện thoại thanh menu dưới (vuốt ngang).
- Giao diện học sinh/phụ huynh dùng CSS đã duyệt `public/css/student.css`. Giao diện admin/giáo viên có thể dùng Bootstrap 5 với cùng bảng màu và font.

## 6. Cấu trúc hiện có
- 33 bảng dự án (+ bảng hệ thống Laravel), 31 Model, 9 Enum. `SchoolClass` ứng với bảng `classes`; `Homework` ứng với `homeworks`.
- `app/Services/`: `Grading/GradeCalculator`, `Auth/LoginService` + `LoginResult`, `Auth/PasswordChangeService`, `Dashboard/DemoDashboardData` (dữ liệu mẫu tạm, Thẻ 4 sẽ thay).
- Đăng nhập/đổi mật khẩu: `LoginController`, `PasswordChangeController`, `LoginRequest`, `ChangePasswordRequest`, middleware `App\Http\Middleware\EnsurePasswordChanged` (gắn bằng tên lớp trong `routes/web.php`, không dùng alias). Route: `/login`, `/logout`, `/password/change` (cùng `password.change`, `password.update`), `/` (`home`, sau middleware đổi mật khẩu).
- Phân quyền hai lớp: middleware `App\Http\Middleware\EnsureRole` (`EnsureRole::allow(Role::Student, ...)`, sai vai trò thì 403) và `App\Policies\StudentPolicy::view` (admin cùng `school_id`; học sinh theo `students.user_id`; phụ huynh theo `students.parent_user_id`; giáo viên tạm từ chối hết, chờ Thẻ 2). Route `/hoc-sinh/{student}/tong-quan` (`student.dashboard`, `StudentDashboardController`) gắn `EnsureRole` + `can:view,student`, vẫn dùng `DemoDashboardData`. `HomeController` đưa `$student` vào view `home` (học sinh lấy `$user->student`, phụ huynh lấy `$user->child`). Route tạm `/demo/tong-quan` đã bỏ. Mục menu "Tổng quan" trong `layouts/student.blade.php` trỏ tới `student.dashboard`.
- Giao diện: `resources/views/layouts/{student,guest}.blade.php`, `partials/{icons,password-field}`, `student/dashboard`, `auth/{login,change-password}`, `home`; `public/css/{student,auth}.css`, `public/js/{student-dashboard,password-toggle}.js`. `auth.css` chỉ nạp bởi layout `guest`; trong `student.css`, thẻ `main` có `max-width:1280px` và `:focus-visible` toàn cục có outline (`auth.css` đã ghi đè cho trang đăng nhập).
- Dữ liệu mẫu (Seeder): 1 trường, 2 năm học (2025-2026 đã khóa, 2026-2027 đang chạy HK1), 12 môn, 5 tổ hợp, 20 lớp, 450 học sinh, 450 phụ huynh, 30 giáo viên, khoảng 51 nghìn điểm (có cả điểm nháp). Mọi học sinh học đủ 10 môn tính điểm (môn tự chọn theo từng học sinh chưa làm). Chưa có mẫu cho thời khóa biểu, bài tập, thông báo, mục tiêu.

## 7. Chưa kiểm chứng / giá trị tạm (không coi là đã chốt)
- Công thức điểm (theo Thông tư 22): số cột thường xuyên theo số tiết, ĐTB học kỳ = (TX + 2 GK + 3 CK) / (số TX + 5), ĐTB cả năm = (HK1 + 2 HK2) / 3 đã khớp tài liệu tra cứu; **quy tắc làm tròn nửa lên 1 chữ số thập phân chưa tìm thấy văn bản xác nhận**.
- Ngưỡng phân tích trong `config/grading.php` (giảm 0,5; đạt 5,0; gần ngưỡng 0,5): giá trị tạm, chờ giáo viên duyệt.
- Chính sách khóa đăng nhập (sai 5 lần, khóa 15 phút) trong `config/security.php`: giá trị tạm.
- Căn cứ pháp lý về dữ liệu cá nhân học sinh (ví dụ Nghị định 13/2023/NĐ-CP): chưa xác nhận với người am hiểu pháp lý.

## 8. Tài khoản mẫu và lệnh thường dùng
Chỉ là dữ liệu mẫu để phát triển, KHÔNG dùng cho dữ liệu thật:
`admin` / `Admin@12345`, `GV001` / `Giaovien@12345`, `HS001` (Nguyễn Văn A, lớp 12A1) / `Hocsinh@12345`, `PH001` / `Phuhuynh@12345`; mọi tài khoản còn lại (`GV002`, `HS002`, `PH002`...) / `Demo@12345`.
Tài khoản còn cờ `must_change_password = true` sẽ bị chuyển sang `/password/change` sau khi đăng nhập.

```
php artisan serve                              # chạy web
php artisan migrate:fresh --seed               # xóa và nạp lại dữ liệu mẫu (CHỈ CSDL phát triển)
php artisan dev:check-models                   # kiểm tra mọi Model đọc được CSDL
php artisan test --filter=GradeCalculatorTest # 10 test tính điểm
php artisan test --filter=DatabaseSafetyTest   # 3 test nền CSDL
php artisan test --filter=LoginTest            # 11 test đăng nhập
php artisan test --filter=ForcePasswordChangeTest  # 9 test buộc đổi mật khẩu
php artisan test --filter=StudentAccessTest    # 9 test phân quyền theo hồ sơ
php artisan test --filter=HomeLinkTest         # 4 test nút Tổng quan ở trang chủ
php artisan test --filter=DemoRouteRemovedTest # 2 test route demo đã bỏ, menu trỏ route thật
php artisan test                               # toàn bộ: 49 test qua (tính đến hết Thẻ 1)
```
