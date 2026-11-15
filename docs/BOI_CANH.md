# BỐI CẢNH DỰ ÁN (dán/nạp vào đầu mỗi cuộc chat mới)

Cập nhật lần cuối: **15/11/2026 lúc 11:03 (giờ Việt Nam)**, trạng thái kho sau commit `2e5b121`. Nếu `git --no-pager log --oneline -3` đã có commit mới hơn `2e5b121` thì bản này đã cũ.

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
- AI đóng vai chuyên gia PHP/Laravel/MySQL/Bootstrap, chủ động đưa hướng đi; người dùng làm theo. **Người dùng đã giao quyền thiết kế cho AI và chỉ nghiệm thu**: các lựa chọn thiết kế nhỏ (cách lưu ô điểm, bố cục trang...) AI tự quyết và nói rõ lý do, không hỏi lại.
- Không cập nhật `TIEN_DO.md` sau mỗi bước; AI chủ động nhắc và đưa bản mới khoảng sau 4 đến 5 commit. **Khi cuộc chat đã dài (hỏi đáp nhiều) hoặc AI thấy sắp hết giới hạn, AI TỰ đề xuất viết lại `BOI_CANH.md` và `TIEN_DO.md` đầy đủ, không đợi người dùng nhắc; nhưng **PHẢI BÁO TRƯỚC để người dùng cho biết giờ Việt Nam hiện tại (AI không biết giờ), rồi ghi ngày giờ và mã commit gần nhất vào dòng đầu cả hai file để khỏi nhầm bản cũ** (người dùng cũng có thể nhắn "cập nhật tiến độ"). Khi commit, người dùng dán kết quả lệnh `git commit` (có mã commit).
- Khi cần xem code, **xin nhiều file trong một lần** (người dùng đã yêu cầu), ghi rõ đường dẫn từng file; dán code vào chat thường ít token hơn tải lên một chút. Xin file nào có trong Project knowledge thì đọc ở đó trước, nhưng nhớ Project knowledge là bản chụp, có thể cũ so với kho.
- Ưu tiên **ghi thẳng file vào dự án bằng công cụ Filesystem** (xem mục 9) thay vì bắt chép code từ tin nhắn. Công cụ `write_file` chỉ ghi được khi thư mục cha đã tồn tại và sẽ ghi đè không cảnh báo: với file đã có, phải đọc bản trên ổ cứng trước (`read_file`) rồi mới ghi. Tạo file mới trong thư mục đã có thì an toàn. Chỉ đưa đoạn code trong tin nhắn khi sửa rất ít dòng; gói zip chỉ khi người dùng yêu cầu.
- Khi đưa lệnh terminal: **mỗi khung code là đúng một lệnh, một dòng**, và ghi rõ điều đó; không để hai lệnh chung một khung mà không nói rõ. Lệnh dài cũng giữ nguyên một dòng.
- Commit Git **viết không dấu**, sau mỗi bước đã chạy được. Khi `git add` nhiều file, đặt tất cả đường dẫn trên cùng một dòng lệnh.
- Trước khi ghi đè file đã có, AI đọc bản hiện tại trên ổ cứng hoặc hỏi `git status`; không dựa vào bản tài liệu cũ (từng ghi đè nhầm `StudentPolicy` và `routes/web.php`).
- Lệnh xem log hoặc diff đưa kèm `git --no-pager` (nếu terminal bị kẹt ở chế độ cuộn trang, bấm `q` để thoát).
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
- `UserFactory` mặc định `must_change_password = true`; test cần user vào được trang trong hệ thống dùng `User::factory()->passwordChanged()` (có thêm state `teacher()`, `student()`, `guardian()`, `admin()`).
- Mọi thao tác tạo, sửa, xóa điểm đi qua `App\Services\Scores\ScoreEntryService` (kiểm quyền bằng `ScorePolicy`, ghi `score_audit_logs` trong cùng transaction). Điểm nhập vào chỉ có **tối đa 1 chữ số thập phân** (`SaveScoreRequest`); giao diện nhận dấu phẩy, FormRequest đổi sang dấu chấm; CSDL vẫn là `decimal(4,2)` (7,5 lưu `7.50`).
- Khóa ô điểm trong `ScoreSheet` có dạng `"{giá trị ScoreType}-{seq}"`, giá trị enum viết hoa: `TX-1`, `GK-1`, `CK-1`. Tra ô bằng `$sheet->score($studentId, ScoreType::Regular, 1)`.

## 5. Tiêu chuẩn giao diện đã duyệt (mockup v2, học sinh/phụ huynh)
- Màu chủ đạo xanh dương `#2c4fd9` (chế độ tối `#8fa5ff`), nền `#f3f6fd`, chữ `#18203a`, **chữ phụ tối thiểu `#595959`**. Font **Be Vietnam Pro**.
- Thẻ bo góc 22px; nút, ô nhập, dropdown bo 14px; thanh tiến độ mỏng 7px. Cảnh báo ba mức: vàng (cần chú ý), xanh dương (dưới mục tiêu), đỏ (nguy cơ). Thanh điểm tổ hợp: dưới 8,0 màu cam, từ 8,0 trở lên xanh lá.
- Số thập phân dùng **dấu phẩy** trên giao diện (8,1). Nhãn tiếng Việt, ngôn ngữ cảnh báo nhẹ nhàng.
- Tiếp cận (WCAG): tương phản chữ tối thiểu 4.5:1, đủ `aria`, có nút "Bỏ qua menu", viền focus rõ, dùng được bằng bàn phím, tôn trọng "giảm chuyển động", có chế độ tối. Không truyền đạt ý nghĩa chỉ bằng màu.
- Responsive: máy tính menu trái đầy đủ; tablet menu thu thành cột biểu tượng; điện thoại thanh menu dưới (vuốt ngang).
- Giao diện học sinh/phụ huynh dùng CSS đã duyệt `public/css/student.css`. Giao diện admin/giáo viên có thể dùng Bootstrap 5 với cùng bảng màu và font.
- Trang nhập điểm giáo viên (đã chốt hướng, chưa làm): **mỗi ô điểm là một form nhỏ, lưu rồi tải lại trang, không dùng JavaScript** (chạy mọi trình duyệt, dùng được bằng bàn phím, dễ test). Sau này có thể thêm JavaScript lên trên mà không phải sửa controller.

## 6. Cấu trúc hiện có
- 33 bảng dự án (+ bảng hệ thống Laravel), 31 Model, 9 Enum. `SchoolClass` ứng với bảng `classes`; `Homework` ứng với `homeworks`.
- `app/Services/`: `Grading/GradeCalculator`, `Auth/LoginService` + `LoginResult`, `Auth/PasswordChangeService`, `Scores/{ScoreEntryService, ScoreSheetService, ScoreSheet, SemesterResolver}`, `Dashboard/DemoDashboardData` (dữ liệu mẫu tạm, Thẻ 4 sẽ thay).
- Đăng nhập/đổi mật khẩu: `LoginController`, `PasswordChangeController`, `LoginRequest`, `ChangePasswordRequest`, middleware `App\Http\Middleware\EnsurePasswordChanged` (gắn bằng tên lớp trong `routes/web.php`, không dùng alias; `bootstrap/app.php` không đăng ký alias nào). Route: `/login`, `/logout`, `/password/change` (cùng `password.change`, `password.update`), `/` (`home`, sau middleware đổi mật khẩu).
- Phân quyền hai lớp: middleware `App\Http\Middleware\EnsureRole` (`EnsureRole::allow(Role::Student, ...)`, sai vai trò thì 403) và `App\Policies\StudentPolicy::view` (admin cùng `school_id`; học sinh theo `students.user_id`; phụ huynh theo `students.parent_user_id`; giáo viên cùng `school_id` và, trong năm học hiện tại (`academic_years.is_current`), là chủ nhiệm hoặc có ít nhất một phân công dạy ở lớp của học sinh; chưa loại học sinh có `left_at`). Route `/hoc-sinh/{student}/tong-quan` (`student.dashboard`, `StudentDashboardController`) gắn `EnsureRole` + `can:view,student`, vẫn dùng `DemoDashboardData`. `HomeController` (invokable) đưa `$user` và `$student` vào view `home` (học sinh lấy `$user->student`, phụ huynh lấy `$user->child`, vai trò khác là null). Route tạm `/demo/tong-quan` đã bỏ.
- Nhập điểm, phần quyền và nghiệp vụ (đã xem code thật):
  - `ScorePolicy` (`create`, `update`, `delete`): chỉ giáo viên cùng trường, có phân công `teaching_assignments` đúng môn ở lớp của học sinh (lớp trong năm học của học kỳ), học kỳ chưa khóa `grades_locked_at`, điểm đang `draft`; chủ nhiệm KHÔNG có quyền nhập; admin, học sinh, phụ huynh bị từ chối.
  - `TeachingAssignmentPolicy::view`: chỉ chính giáo viên được phân công, cùng `school_id`, lớp thuộc năm học hiện tại; admin, học sinh, phụ huynh bị từ chối.
  - `ScoreEntryService::save(User $actor, Student, Subject, Semester, ScoreType, int $seq, string $value): Score` và `delete(User $actor, Score)`: ném `AuthorizationException` khi không có quyền, `ValidationException` khi sai nghiệp vụ (môn nhận xét, `seq` vượt `GradeCalculator::regularCount`, môn không có ở khối).
  - `SaveScoreRequest` (`app/Http/Requests/Scores`): các trường `student_id`, `subject_id`, `semester_id`, `type`, `seq`, `value`.
  - `SemesterResolver::forSchool(int $schoolId)` trả các học kỳ của năm học hiện tại theo số tăng dần; `pick($semesters, ?int $requestedId, ?CarbonInterface $today): ?Semester` (không thuộc danh sách thì bỏ qua; null nếu trường chưa có học kỳ).
  - `ScoreSheetService::build(TeachingAssignment, Semester): ScoreSheet` (không kiểm quyền; ném `InvalidArgumentException` nếu học kỳ không cùng năm học với lớp). `ScoreSheet` (readonly) có `assignment`, `semester`, `students` (theo `student_code`), `scores`, `regularColumns`, `scorable`, cùng `score($studentId, ScoreType, $seq): ?Score` và `isEditable(): bool` (môn tính điểm và học kỳ chưa khóa).
- Nhập điểm, phần HTTP (viết và commit ngày 15/11/2026 trong `1140dee`; CHƯA có test HTTP, CHƯA có view):
  - `App\Http\Controllers\TeacherScoreController` (`final`, nhận `SemesterResolver`, `ScoreSheetService`, `ScoreEntryService` qua constructor): `index` (lấy `$request->user()->teacher`, null thì 403; liệt kê phân công trong năm học hiện tại, xếp theo tên lớp rồi tên môn; view `teacher.scores.index` với `teacher`, `assignments`), `show` (học kỳ theo `?semester=ID`, null thì 404; view `teacher.scores.sheet` với `sheet`, `semesters`), `store`, `destroy`.
  - Quy ước của controller: môn học luôn lấy từ `$assignment->subject`, `subject_id` trong form không khớp thì 404; học kỳ chỉ nhận trong danh sách `SemesterResolver`, ngoài danh sách thì 404; học sinh hoặc điểm không thuộc lớp của phân công (trong năm học của học kỳ) thì 404 (hàm `abortUnlessInClass`); lưu hoặc xóa xong chuyển về `teacher.scores.show` kèm `semester` và flash `status`.
  - Route (`routes/web.php`, đã xác nhận bằng `php artisan route:list --name=teacher`): nhóm `giao-vien/nhap-diem`, tên `teacher.scores.*`, `EnsureRole::allow(Role::Teacher)`; `index` (GET `/`); các route có `{assignment}` thêm `can:view,assignment` (`show` GET `/{assignment}`, `store` POST `/{assignment}/diem` throttle 120/phút, `destroy` DELETE `/{assignment}/diem/{score}`), đều `whereNumber`. Việc `can:view,assignment` tự tìm đúng `TeachingAssignmentPolicy` chưa được kiểm chứng bằng test HTTP.
- Giao diện hiện có: `resources/views/layouts/{student,guest}.blade.php`, `partials/{icons,password-field}`, `student/dashboard`, `auth/{login,change-password}`, `home`; `public/css/{student,auth}.css`, `public/js/{student-dashboard,password-toggle}.js`. `auth.css` chỉ nạp bởi layout `guest`; trong `student.css`, thẻ `main` có `max-width:1280px` và `:focus-visible` toàn cục có outline (`auth.css` đã ghi đè cho trang đăng nhập). Chưa có view `teacher.scores.*` và chưa có layout giáo viên.
- Dữ liệu mẫu (Seeder): 1 trường, 2 năm học (2025-2026 đã khóa, 2026-2027 đang chạy HK1), 12 môn, 5 tổ hợp, 20 lớp, 450 học sinh, 450 phụ huynh, 30 giáo viên, khoảng 51 nghìn điểm (có cả điểm nháp). Mọi học sinh học đủ 10 môn tính điểm (môn tự chọn theo từng học sinh chưa làm). Chưa có mẫu cho thời khóa biểu, bài tập, thông báo, mục tiêu.

## 7. Chưa kiểm chứng / giá trị tạm (không coi là đã chốt)
- Công thức điểm (theo Thông tư 22): số cột thường xuyên theo số tiết, ĐTB học kỳ = (TX + 2 GK + 3 CK) / (số TX + 5), ĐTB cả năm = (HK1 + 2 HK2) / 3 đã khớp tài liệu tra cứu; **quy tắc làm tròn nửa lên 1 chữ số thập phân mới thấy trong tài liệu thứ cấp (ví dụ 6,25 thành 6,3), chưa đối chiếu văn bản gốc**. Điểm đánh giá lấy 1 chữ số thập phân (Thông tư 22, cũng theo tài liệu thứ cấp): `SaveScoreRequest` theo quy tắc này.
- Ngưỡng phân tích trong `config/grading.php` (giảm 0,5; đạt 5,0; gần ngưỡng 0,5): giá trị tạm, chờ giáo viên duyệt.
- Chính sách khóa đăng nhập (sai 5 lần, khóa 15 phút) trong `config/security.php`: giá trị tạm.
- Căn cứ pháp lý về dữ liệu cá nhân học sinh (ví dụ Nghị định 13/2023/NĐ-CP): chưa xác nhận với người am hiểu pháp lý.

## 8. Tài khoản mẫu và lệnh thường dùng
Chỉ là dữ liệu mẫu để phát triển, KHÔNG dùng cho dữ liệu thật:
`admin` / `Admin@12345`, `GV001` / `Giaovien@12345`, `HS001` (Nguyễn Văn A, lớp 12A1) / `Hocsinh@12345`, `PH001` / `Phuhuynh@12345`; mọi tài khoản còn lại (`GV002`, `HS002`, `PH002`...) / `Demo@12345`.
Tài khoản còn cờ `must_change_password = true` sẽ bị chuyển sang `/password/change` sau khi đăng nhập.

## 9. Quy tắc dùng công cụ đọc/ghi tệp (Filesystem MCP)
- **Tuyệt đối không** liệt kê hoặc đọc bên trong `vendor/`, `node_modules/`, `storage/`, `bootstrap/cache/`, `.git/`.
- Chỉ đọc đúng các tệp được chỉ định cho thẻ nhiệm vụ hiện tại; ưu tiên sửa trực tiếp tệp trên ổ cứng qua công cụ `filesystem` thay vì bắt người dùng tải ZIP hay copy-paste (trừ khi người dùng yêu cầu xuất ZIP).
- Trong các công cụ đọc/ghi tệp, phải gọi `tool_search` để nạp công cụ trước khi dùng. `write_file` yêu cầu thư mục cha đã tồn tại; nếu cần thư mục mới thì nạp thêm `create_directory` hoặc đặt file vào thư mục đã có. Đường dẫn dùng dạng Windows tuyệt đối, ví dụ `E:\Code\Code\hoc-tap-thpt\routes\web.php`.

## 10. File nên có trong Project knowledge (để cuộc chat mới đỡ tốn token xin file)
Ngoài `BOI_CANH.md` và `TIEN_DO.md`, nên tải lên các file sau. Project knowledge là bản chụp, **không tự cập nhật**: sau mỗi đợt commit, file nào đã đổi (nhất là `routes/web.php`) phải tải lại, nếu không sẽ lặp lại sự cố ghi đè nhầm bằng bản cũ. Có thể gộp tất cả thành một file `CODE_THAM_KHAO.md` (mỗi file code một khung có ghi đường dẫn) để chỉ phải thay một file.

Nhóm 1, nên có đủ (cốt lõi của Thẻ 2):
1. `routes/web.php`
2. `app/Http/Controllers/TeacherScoreController.php`
3. `app/Services/Scores/ScoreEntryService.php`
4. `app/Services/Scores/ScoreSheetService.php`
5. `app/Services/Scores/ScoreSheet.php`
6. `app/Services/Scores/SemesterResolver.php`
7. `app/Policies/ScorePolicy.php`
8. `app/Policies/TeachingAssignmentPolicy.php`
9. `app/Policies/StudentPolicy.php`
10. `app/Http/Requests/Scores/SaveScoreRequest.php`
11. `app/Http/Middleware/EnsureRole.php`

Nhóm 2, Model và Enum hay bị hỏi:
12. `app/Models/`: `User`, `Teacher`, `TeachingAssignment`, `SchoolClass`, `Semester`, `Score`, `Subject`, `Student`, `ClassStudent`, `AcademicYear`
13. `app/Enums/`: `Role`, `ScoreType`, `ScoreStatus`, `SubjectType`
14. `config/grading.php`

Nhóm 3, để làm giao diện và test:
15. `resources/views/layouts/guest.blade.php` và `resources/views/home.blade.php`
16. `tests/Feature/Scores/ScoreSheetServiceTest.php` (mẫu dựng dữ liệu test)
17. `database/factories/UserFactory.php` (có state `passwordChanged()` và `teacher()`)

Không nên đưa vào: `vendor/`, `storage/`, Seeder, migration (quá dài, ít khi cần), `public/css/student.css` (chỉ đưa khi làm giao diện học sinh).

## 11. Lệnh thường dùng

```
php artisan serve                              # chạy web
php artisan migrate:fresh --seed               # xóa và nạp lại dữ liệu mẫu (CHỈ CSDL phát triển)
php artisan dev:check-models                   # kiểm tra mọi Model đọc được CSDL
php artisan route:list --name=teacher          # kiểm tra 4 route nhập điểm của giáo viên
php artisan test --filter=GradeCalculatorTest # 10 test tính điểm
php artisan test --filter=DatabaseSafetyTest   # 3 test nền CSDL
php artisan test --filter=LoginTest            # 11 test đăng nhập
php artisan test --filter=ForcePasswordChangeTest  # 9 test buộc đổi mật khẩu
php artisan test --filter=StudentAccessTest    # 9 test phân quyền theo hồ sơ
php artisan test --filter=HomeLinkTest         # 4 test nút Tổng quan ở trang chủ
php artisan test --filter=DemoRouteRemovedTest # 2 test route demo đã bỏ, menu trỏ route thật
php artisan test --filter=TeacherStudentPolicyTest # 4 test giáo viên xem hồ sơ
php artisan test --filter=ScorePolicyTest      # 10 test quyền nhập điểm
php artisan test --filter=ScoreEntryServiceTest # 11 test tạo, sửa, xóa điểm
php artisan test --filter=SaveScoreRequestTest # 9 test kiểm dữ liệu lưu điểm
php artisan test --filter=TeachingAssignmentPolicyTest # 5 test quyền mở trang nhập điểm
php artisan test --filter=SemesterResolverTest # 8 test chọn học kỳ
php artisan test --filter=ScoreSheetServiceTest # 8 test dựng bảng nhập điểm
php artisan test                               # toàn bộ: 104 test qua, 245 assertion (chạy thật 13/11/2026)
```
