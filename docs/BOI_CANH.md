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
- Nhiều file thì gửi zip (cấu trúc thư mục trùng dự án); sửa vài dòng thì gửi đoạn code trong tin nhắn.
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

## 5. Tiêu chuẩn giao diện đã duyệt (mockup v2, học sinh/phụ huynh)
- Màu chủ đạo xanh dương `#2c4fd9` (chế độ tối `#8fa5ff`), nền `#f3f6fd`, chữ `#18203a`, **chữ phụ tối thiểu `#595959`**. Font **Be Vietnam Pro**.
- Thẻ bo góc 22px; nút, ô nhập, dropdown bo 14px; thanh tiến độ mỏng 7px. Cảnh báo ba mức: vàng (cần chú ý), xanh dương (dưới mục tiêu), đỏ (nguy cơ). Thanh điểm tổ hợp: dưới 8,0 màu cam, từ 8,0 trở lên xanh lá.
- Số thập phân dùng **dấu phẩy** trên giao diện (8,1). Nhãn tiếng Việt, ngôn ngữ cảnh báo nhẹ nhàng.
- Tiếp cận (WCAG): tương phản chữ tối thiểu 4.5:1, đủ `aria`, có nút "Bỏ qua menu", viền focus rõ, dùng được bằng bàn phím, tôn trọng "giảm chuyển động", có chế độ tối. Không truyền đạt ý nghĩa chỉ bằng màu.
- Responsive: máy tính menu trái đầy đủ; tablet menu thu thành cột biểu tượng; điện thoại thanh menu dưới (vuốt ngang).
- Giao diện học sinh/phụ huynh dùng CSS đã duyệt `public/css/student.css`. Giao diện admin/giáo viên có thể dùng Bootstrap 5 với cùng bảng màu và font.

## 6. Cấu trúc hiện có
- 33 bảng dự án (+ bảng hệ thống Laravel), 31 Model, 9 Enum. `SchoolClass` ứng với bảng `classes`; `Homework` ứng với `homeworks`.
- `app/Services/`: `Grading/GradeCalculator`, `Auth/LoginService` + `LoginResult`, `Dashboard/DemoDashboardData` (dữ liệu mẫu tạm).
- Giao diện: `resources/views/layouts/{student,guest}.blade.php`, `partials/icons`, `student/dashboard`, `auth/login`, `home`; `public/css/{student,auth}.css`, `public/js/student-dashboard.js`.
- Dữ liệu mẫu (Seeder): 1 trường, 2 năm học (2025-2026 đã khóa, 2026-2027 đang chạy HK1), 12 môn, 5 tổ hợp, 20 lớp, 450 học sinh, 450 phụ huynh, 30 giáo viên, khoảng 51 nghìn điểm (có cả điểm nháp). Mọi học sinh học đủ 10 môn tính điểm (môn tự chọn theo từng học sinh chưa làm). Chưa có mẫu cho thời khóa biểu, bài tập, thông báo, mục tiêu.

## 7. Chưa kiểm chứng / giá trị tạm (không coi là đã chốt)
- Công thức điểm (theo Thông tư 22): số cột thường xuyên theo số tiết, ĐTB học kỳ = (TX + 2 GK + 3 CK) / (số TX + 5), ĐTB cả năm = (HK1 + 2 HK2) / 3 đã khớp tài liệu tra cứu; **quy tắc làm tròn nửa lên 1 chữ số thập phân chưa tìm thấy văn bản xác nhận**.
- Ngưỡng phân tích trong `config/grading.php` (giảm 0,5; đạt 5,0; gần ngưỡng 0,5): giá trị tạm, chờ giáo viên duyệt.
- Chính sách khóa đăng nhập (sai 5 lần, khóa 15 phút) trong `config/security.php`: giá trị tạm.
- Căn cứ pháp lý về dữ liệu cá nhân học sinh (ví dụ Nghị định 13/2023/NĐ-CP): chưa xác nhận với người am hiểu pháp lý.

## 8. Tài khoản mẫu và lệnh thường dùng
Chỉ là dữ liệu mẫu để phát triển, KHÔNG dùng cho dữ liệu thật:
`admin` / `Admin@12345`, `GV001` / `Giaovien@12345`, `HS001` (Nguyễn Văn A, lớp 12A1) / `Hocsinh@12345`, `PH001` / `Phuhuynh@12345`; mọi tài khoản còn lại (`GV002`, `HS002`, `PH002`...) / `Demo@12345`.

```
php artisan serve                              # chạy web
php artisan migrate:fresh --seed               # xóa và nạp lại dữ liệu mẫu (CHỈ CSDL phát triển)
php artisan dev:check-models                   # kiểm tra mọi Model đọc được CSDL
php artisan test --filter=GradeCalculatorTest # 10 test tính điểm
php artisan test --filter=DatabaseSafetyTest   # 3 test nền CSDL
php artisan test --filter=LoginTest            # 11 test đăng nhập
```
