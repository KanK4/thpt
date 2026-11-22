# BỐI CẢNH DỰ ÁN (dán/nạp vào đầu mỗi cuộc chat mới)

Cập nhật lần cuối: **21/11/2026 lúc 9:00 (giờ Việt Nam, người dùng cho biết)**, trạng thái kho sau commit `f9ae151` (Thẻ 4 đang làm, xong bước 2 trong 4). Commit kế tiếp chỉ chứa hai file tài liệu này nên không tính. Nếu `git --no-pager log --oneline -5` có commit mới hơn `f9ae151` mà không phải commit tài liệu hoặc script thì bản này đã cũ.

## 1. Dự án
Hệ thống hỗ trợ quản lý và phân tích quá trình học tập cho học sinh THPT. Làm một mình, khoảng 3 tháng.
Bốn vai trò: quản trị trường (admin), giáo viên, học sinh, phụ huynh. Trọng tâm: trang **Tổng quan** và **Phân tích học tập**.
Hiện chỉ dùng **DỮ LIỆU MẪU** (1 trường mẫu "THPT ABC"). Chưa có dữ liệu thật.

## 2. Môi trường
- Laravel 12, Blade, Chart.js (nạp bằng CDN, không dùng Node), Bootstrap 5 (5.3.3, nạp bằng CDN jsDelivr) cho giao diện admin/giáo viên.
- XAMPP (PHP + MariaDB) trên Windows, gõ lệnh bằng PowerShell. Thư mục dự án: `E:\Code\Code\hoc-tap-thpt`. Tài liệu nằm ở `docs/BOI_CANH.md` và `docs/TIEN_DO.md`.
- Hai CSDL tách biệt: `hoc_tap_thpt` (phát triển, có dữ liệu mẫu) và `hoc_tap_thpt_test` (chỉ để chạy test; `phpunit.xml` ép dùng DB này, `tests/TestCase.php` từ chối chạy nếu tên CSDL không kết thúc bằng `_test`).
- CSDL thật sau này là một CSDL riêng, trống, chỉ `migrate` (không seed). Seeder tự từ chối chạy ở môi trường production.
- PowerShell làm hỏng chữ có dấu khi truyền qua tham số lệnh; khi cần ghi chữ tiếng Việt qua `php artisan tinker --execute`, dùng mã HTML (`html_entity_decode('Nguy&#7877;n...')`), trong lệnh không dùng `$` và không dùng dấu nháy kép bên trong.

## 3. Cách làm việc với AI
- Hướng dẫn **từng bước nhỏ, mỗi lần tối đa một câu hỏi**; người dùng làm theo và dán lại kết quả.
- AI **không chạy được PHP/XAMPP**. Không được nói "chạy đúng" khi người dùng chưa chạy thật. Code mới luôn phải được người dùng chạy thử rồi báo kết quả.
- Không tự ý đổi tiêu chuẩn thiết kế hay quy chuẩn code trừ khi người dùng yêu cầu. Chỉ làm đúng thẻ nhiệm vụ đang làm.
- AI đóng vai chuyên gia PHP/Laravel/MySQL/Bootstrap, chủ động đưa hướng đi; người dùng làm theo. **Người dùng đã giao quyền thiết kế cho AI và chỉ nghiệm thu**: các lựa chọn thiết kế nhỏ (cách lưu ô điểm, bố cục trang...) AI tự quyết và nói rõ lý do, không hỏi lại.
- Ngày 16/11/2026 người dùng nói thêm: AI cứ tự tham khảo và tự làm (đề xuất thiết kế kèm lý do rồi làm từng bước nhỏ, mỗi bước một commit, không cần chờ đồng ý từng bước); người dùng sẽ test lại toàn bộ khi web xong để xem chỗ nào cần sửa (vì chưa nắm hết). Nếu người dùng chưa cho biết giờ Việt Nam thì AI vẫn ghi ngày và mã commit, để trống phần giờ.
- **Nhịp cập nhật tài liệu (người dùng đổi ngày 21/11/2026): viết lại `BOI_CANH.md` và `TIEN_DO.md` mỗi khi đã tạo hoặc sửa khoảng 5 file code** (không còn tính theo số commit). AI đếm file theo danh sách file trong các lệnh `git commit` người dùng dán, và nhắc khi đến mốc (đợt trước, Thẻ 4 bước 2, đã chạm 6 file). Không cập nhật `TIEN_DO.md` sau mỗi bước. **Khi cuộc chat đã dài (hỏi đáp nhiều) hoặc AI thấy sắp hết giới hạn, AI TỰ đề xuất viết lại `BOI_CANH.md` và `TIEN_DO.md` đầy đủ, không đợi người dùng nhắc; nhưng **PHẢI BÁO TRƯỚC để người dùng cho biết giờ Việt Nam hiện tại (AI không biết giờ), rồi ghi ngày giờ và mã commit gần nhất vào dòng đầu cả hai file để khỏi nhầm bản cũ** (người dùng cũng có thể nhắn "cập nhật tiến độ"). Khi commit, người dùng dán kết quả lệnh `git commit` (có mã commit và danh sách file).
- **Mục 10 (danh sách file tải lên Project knowledge) chia làm hai danh sách, mỗi danh sách xếp theo đường dẫn thư mục (A đến Z)**: (a) file **chưa sửa** (giữ nguyên so với bản đang nằm trong `CODE_THAM_KHAO.md`); (b) file **đã sửa**, gồm cả file **mới** (ghi rõ `(đã sửa)` hay `(mới)`, kèm mã commit đã đổi). `(chưa rõ, nên tải lại)` khi không chắc. AI lấy mốc từ danh sách file trong các lệnh `git commit` mà người dùng dán, không đoán. Người dùng dựa vào đó để cập nhật lại Project knowledge.
- **Mỗi lần viết lại `BOI_CANH.md` và `TIEN_DO.md`, AI viết luôn "câu mở đầu cho cuộc trò chuyện mới"** để người dùng dán ngay vào chat mới: nêu thẻ nhiệm vụ kế tiếp, cách kiểm tra bản tài liệu có đúng không (dòng ngày giờ ở đầu file và `git --no-pager log --oneline -3`), việc đầu tiên cần làm, và nhắc các quy tắc làm việc quan trọng. Câu này đưa trong tin nhắn trả lời (không ghi vào kho), viết trong một khung code để dễ chép. Sau đó AI nhắc người dùng chạy lại script gộp.
- Khi cần xem code, **xin nhiều file trong một lần** (người dùng đã yêu cầu), ghi rõ đường dẫn từng file; dán code vào chat thường ít token hơn tải lên một chút. Xin file nào có trong Project knowledge thì đọc ở đó trước, nhưng nhớ Project knowledge là bản chụp, có thể cũ so với kho.
- Ưu tiên **ghi thẳng file vào dự án bằng công cụ Filesystem** (xem mục 9) thay vì bắt chép code từ tin nhắn. Công cụ `write_file` chỉ ghi được khi thư mục cha đã tồn tại và sẽ ghi đè không cảnh báo: với file đã có, phải đọc bản trên ổ cứng trước (`read_file`) rồi mới ghi. Tạo file mới trong thư mục đã có thì an toàn. Chỉ đưa đoạn code trong tin nhắn khi sửa rất ít dòng; gói zip chỉ khi người dùng yêu cầu.
- **Khi chat không có công cụ Filesystem** (từng gặp ngày 20/11/2026 và 21/11/2026): AI nói rõ ngay, không giả vờ đã đọc hay ghi file; người dùng dán hoặc tải từng file lên, AI đưa nội dung file mới trong khung code kèm đường dẫn, người dùng tự tạo file (với file tài liệu quá dài, AI có thể gửi bằng công cụ gửi file và nói rõ). Số kỳ vọng trong test mà AI tính tay có thể sai: nếu test lỗi thì xem lại cả chỗ AI tính tay và dữ liệu dựng trong test trước khi nghi code.
- Người dùng có thể tự đổi code giao diện (ví dụ nhờ AI khác làm lại giao diện): trước khi sửa bất kỳ view hay CSS nào, AI đọc bản trên ổ cứng, không dựa vào bản AI đã viết trước đó.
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
- Chuyển điểm giữa nháp và đã công bố chỉ đi qua `App\Services\Scores\ScorePublishService` (`publishBatch` theo lô, `unpublish` từng ô kèm lý do 5 đến 255 ký tự); khóa và mở khóa học kỳ chỉ đi qua `SemesterLockService` (`lock`, `unlock` kèm lý do). Cả hai kiểm quyền bằng Policy, ghi nhật ký trong cùng transaction (`score_audit_logs` cho điểm, `activity_logs` cho học kỳ), và khóa dòng học kỳ trước rồi mới khóa dòng điểm (để không đua nhau).
- Tên hành động nhật ký là enum: `ScoreAuditAction` (`score_audit_logs.action`) và `ActivityAction` (`activity_logs.action`), không viết chuỗi trần. `ScoreAuditLog` chưa cast cột `action` sang enum (test cũ so sánh chuỗi); `ActivityLog` có cast `details` thành mảng.
- Nguyên tắc điểm đã công bố: ai nhập điểm thì người đó công bố và thu hồi; sửa điểm đã công bố = thu hồi (có lý do), sửa, công bố lại; học kỳ đã khóa thì không ai (kể cả admin) nhập, sửa, xóa, công bố hay thu hồi; admin chỉ khóa và mở khóa học kỳ (mở khóa bắt buộc có lý do).
- Test dùng hàm phụ `assertRaises(class, callable, message)` (try/catch `Throwable`) để kiểm ngoại lệ trong vòng lặp, không dùng `assertThrows`; xem `ScorePublishServiceTest`.
- Test HTTP đặt theo mẫu `tests/Feature/Scores/TeacherScoreControllerTest.php` (và `tests/Feature/Dashboard/StudentDashboardTest.php` cho trang học sinh): dựng dữ liệu bằng `forceCreate`/`create` trong `setUp`, đăng nhập bằng `actingAs`, tên test tiếng Việt không dấu, không dùng `@dataProvider` (dùng vòng lặp trong test). Kiểm dữ liệu view bằng `$response->viewData('d')`.
- Test dựng nhiều lớp trong cùng một năm học phải đặt tên lớp khác nhau (CSDL có ràng buộc duy nhất `academic_year_id` + `name`); từng gây lỗi ở `StudentReportServiceTest`.
- Trang Tổng quan (Thẻ 4, thiết kế do AI tự quyết, chưa được giáo viên hay nhà trường duyệt): tách tính toán và trình bày. `StudentReportService` tính ĐTB môn và ĐTB chung theo từng học kỳ, chỉ từ `Score::published()` của môn tính điểm, mọi phép tính đi qua `GradeCalculator`; `DashboardService` chỉ xếp kết quả thành dữ liệu cho view (chọn kỳ, so với kỳ trước, thẻ chỉ số, biểu đồ, bộ lọc), không tự tính điểm. ĐTB môn là chính thức khi đủ cột TX (theo `GradeCalculator::regularCount` của số tiết môn ở khối) cùng GK và CK; thiếu, hoặc không biết số cột (học sinh không có lớp trong năm đó, môn không có số tiết ở khối) thì là tạm tính và có cờ `provisional`. Khối chưa có dữ liệu thật hiện "Chưa có dữ liệu", không giữ số giả.

## 5. Tiêu chuẩn giao diện đã duyệt (mockup v2, học sinh/phụ huynh)
- Màu chủ đạo xanh dương `#2c4fd9` (chế độ tối `#8fa5ff`), nền `#f3f6fd`, chữ `#18203a`, **chữ phụ tối thiểu `#595959`**. Font **Be Vietnam Pro**.
- Thẻ bo góc 22px; nút, ô nhập, dropdown bo 14px; thanh tiến độ mỏng 7px. Cảnh báo ba mức: vàng (cần chú ý), xanh dương (dưới mục tiêu), đỏ (nguy cơ). Thanh điểm tổ hợp: dưới 8,0 màu cam, từ 8,0 trở lên xanh lá.
- Số thập phân dùng **dấu phẩy** trên giao diện (8,1). Nhãn tiếng Việt, ngôn ngữ cảnh báo nhẹ nhàng.
- Tiếp cận (WCAG): tương phản chữ tối thiểu 4.5:1, đủ `aria`, có nút "Bỏ qua menu", viền focus rõ, dùng được bằng bàn phím, tôn trọng "giảm chuyển động", có chế độ tối. Không truyền đạt ý nghĩa chỉ bằng màu.
- Responsive: máy tính menu trái đầy đủ; tablet menu thu thành cột biểu tượng; điện thoại thanh menu dưới (vuốt ngang).
- Giao diện học sinh/phụ huynh dùng CSS đã duyệt `public/css/student.css`. Giao diện admin/giáo viên dùng Bootstrap 5 với cùng bảng màu và font (giáo viên: `public/css/teacher.css`).
- Trang nhập điểm giáo viên (đã làm xong): **mỗi ô điểm là một form nhỏ, lưu rồi tải lại trang, không dùng JavaScript** (chạy mọi trình duyệt, dùng được bằng bàn phím, dễ test). Sau này có thể thêm JavaScript lên trên mà không phải sửa controller.
- **Kế hoạch giao diện (người dùng quyết định ngày 15/11/2026):** làm xong toàn bộ chức năng trước, sau đó làm lại giao diện một lần và có thể thêm JavaScript hiệu ứng (lưu ô điểm không tải lại trang, di chuyển ô bằng phím mũi tên, biểu đồ mượt, hiệu ứng hiện thẻ). Khi làm phải giữ: tắt hiệu ứng khi người dùng bật "giảm chuyển động", giữ `aria-label` và thao tác bàn phím, trang vẫn dùng được khi JavaScript lỗi, nạp thư viện bằng CDN (không dùng Node). Giao diện giáo viên hiện chưa có chế độ tối. **Vì vậy ở các thẻ chức năng không trau chuốt giao diện.**

## 6. Cấu trúc hiện có
- 33 bảng dự án (+ bảng hệ thống Laravel), 31 Model, 11 Enum (Thẻ 3 thêm `ScoreAuditAction`, `ActivityAction`). `SchoolClass` ứng với bảng `classes`; `Homework` ứng với `homeworks`.
- `app/Services/`: `Grading/GradeCalculator`, `Auth/LoginService` + `LoginResult`, `Auth/PasswordChangeService`, `Scores/{ScoreEntryService, ScorePublishService, SemesterLockService, ScoreSheetService, ScoreSheet, SemesterResolver}`, `Dashboard/{StudentReportService, SemesterReport, SubjectAverage, DashboardService}` (Thẻ 4, dữ liệu thật) và `Dashboard/DemoDashboardData` (dữ liệu mẫu cũ, **không còn nơi nào dùng sau bước 2**, bước 4 sẽ xóa).
- Đăng nhập/đổi mật khẩu: `LoginController`, `PasswordChangeController`, `LoginRequest`, `ChangePasswordRequest`, middleware `App\Http\Middleware\EnsurePasswordChanged` (gắn bằng tên lớp trong `routes/web.php`, không dùng alias; `bootstrap/app.php` không đăng ký alias nào). Route: `/login`, `/logout` (POST, tên `logout`), `/password/change` (cùng `password.change`, `password.update`), `/` (`home`, sau middleware đổi mật khẩu).
- Phân quyền hai lớp: middleware `App\Http\Middleware\EnsureRole` (`EnsureRole::allow(Role::Student, ...)`, sai vai trò thì 403) và `App\Policies\StudentPolicy::view` (admin cùng `school_id`; học sinh theo `students.user_id`; phụ huynh theo `students.parent_user_id`; giáo viên cùng `school_id` và, trong năm học hiện tại (`academic_years.is_current`), là chủ nhiệm hoặc có ít nhất một phân công dạy ở lớp của học sinh; chưa loại học sinh có `left_at`). Route `/hoc-sinh/{student}/tong-quan` (`student.dashboard`, `StudentDashboardController`) gắn `EnsureRole` + `can:view,student`; **từ bước 2 dùng số liệu thật qua `DashboardService`**. `HomeController` (invokable) đưa `$user` và `$student` vào view `home` (học sinh lấy `$user->student`, phụ huynh lấy `$user->child`, vai trò khác là null). Route tạm `/demo/tong-quan` đã bỏ.
- Nhập điểm, phần quyền và nghiệp vụ (đã xem code thật):
  - `ScorePolicy` (`create`, `update`, `delete`): chỉ giáo viên cùng trường, có phân công `teaching_assignments` đúng môn ở lớp của học sinh (lớp trong năm học của học kỳ), học kỳ chưa khóa `grades_locked_at`, điểm đang `draft`; chủ nhiệm KHÔNG có quyền nhập; admin, học sinh, phụ huynh bị từ chối. Thẻ 3 thêm `publish(User, TeachingAssignment, Semester)` (công bố theo lô: giáo viên đúng phân công, cùng trường, học kỳ chưa khóa và cùng năm học với lớp; kiểm một lần cho cả lô) và `unpublish(User, Score)` (điểm đang `published` và qua cùng `canEnter`); admin, học sinh, phụ huynh bị từ chối cả hai.
  - `TeachingAssignmentPolicy::view`: chỉ chính giáo viên được phân công, cùng `school_id`, lớp thuộc năm học hiện tại; admin, học sinh, phụ huynh bị từ chối.
  - `ScoreEntryService::save(User $actor, Student, Subject, Semester, ScoreType, int $seq, string $value): Score` và `delete(User $actor, Score)`: ném `AuthorizationException` khi không có quyền (thành 403), `ValidationException` khi sai nghiệp vụ (môn nhận xét, `seq` vượt `GradeCalculator::regularCount`, môn không có ở khối).
  - `SaveScoreRequest` (`app/Http/Requests/Scores`): các trường `student_id`, `subject_id`, `semester_id`, `type`, `seq`, `value`.
  - `SemesterResolver::forSchool(int $schoolId)` trả các học kỳ của năm học hiện tại theo số tăng dần; `pick($semesters, ?int $requestedId, ?CarbonInterface $today): ?Semester` (không thuộc danh sách thì bỏ qua và dùng học kỳ mặc định; null nếu trường chưa có học kỳ).
  - `ScoreSheetService::build(TeachingAssignment, Semester): ScoreSheet` (không kiểm quyền; ném `InvalidArgumentException` nếu học kỳ không cùng năm học với lớp). `ScoreSheet` (readonly) có `assignment`, `semester`, `students` (theo `student_code`), `scores`, `regularColumns`, `scorable`, cùng `score($studentId, ScoreType, $seq): ?Score` và `isEditable(): bool` (môn tính điểm và học kỳ chưa khóa).
- Nhập điểm, phần HTTP (đã xong, có test HTTP):
  - `App\Http\Controllers\TeacherScoreController` (`final`, nhận `SemesterResolver`, `ScoreSheetService`, `ScoreEntryService` qua constructor): `index` (lấy `$request->user()->teacher`, null thì 403; liệt kê phân công trong năm học hiện tại, xếp theo tên lớp rồi tên môn; view `teacher.scores.index` với `teacher`, `assignments`), `show` (học kỳ theo `?semester=ID`; view `teacher.scores.sheet` với `sheet`, `semesters`), `store`, `destroy`.
  - Quy ước của controller (đã có test chứng minh): `show`: học kỳ ngoài danh sách `SemesterResolver` **bị bỏ qua và dùng học kỳ mặc định (không phải 404)**; chỉ khi trường chưa có học kỳ nào thì 404. `store`/`destroy`: môn học luôn lấy từ `$assignment->subject`, `subject_id` trong form không khớp thì 404; học kỳ ngoài danh sách thì 404; học sinh hoặc điểm không thuộc lớp của phân công (trong năm học của học kỳ) thì 404 (hàm `abortUnlessInClass`); điểm đã công bố hoặc học kỳ đã khóa thì 403 (từ `ScorePolicy`); sai nghiệp vụ (cột vượt số cột, môn nhận xét) thì quay lại kèm lỗi `seq`/`subject_id`; lưu hoặc xóa xong chuyển về `teacher.scores.show` kèm `semester` và flash `status` ("Đã lưu điểm." / "Đã xóa điểm nháp.").
  - Route (`routes/web.php`): nhóm `giao-vien/nhap-diem`, tên `teacher.scores.*`, `EnsureRole::allow(Role::Teacher)`; `index` (GET `/`); các route có `{assignment}` thêm `can:view,assignment` (`show` GET `/{assignment}`, `store` POST `/{assignment}/diem` throttle 120/phút, `destroy` DELETE `/{assignment}/diem/{score}`), đều `whereNumber`. **`can:view,assignment` đã được test HTTP chứng minh là tự tìm đúng `TeachingAssignmentPolicy`** (giáo viên đúng mở được, giáo viên khác 403).
- Công bố điểm và khóa học kỳ (Thẻ 3, đã xong, có test):
  - `ScorePublishService::publishBatch(User, TeachingAssignment, Semester): int` công bố mọi điểm nháp của phân công trong học kỳ (quyền kiểm một lần bằng `ScorePolicy::publish`; cập nhật và ghi log `published` hàng loạt; trả về số ô đã công bố, 0 nếu không có nháp). `unpublish(User, Score, string $reason): Score` đưa điểm về nháp, ghi log `unpublished` kèm `reason` (cắt khoảng trắng, 5 đến 255 ký tự, sai thì `ValidationException`; hàm static `ScorePublishService::cleanReason()` dùng chung). Không có quyền thì ném `AuthorizationException` (thành 403). Giá trị điểm không đổi nên log ghi `old_value` bằng `new_value`.
  - `SemesterPolicy` (`lock`, `unlock`): chỉ admin cùng `school_id`. `SemesterLockService::lock(User, Semester): int` (trả số ô điểm còn nháp lúc khóa, không tự công bố; học kỳ đã khóa thì `ValidationException` khóa `semester`) và `unlock(User, Semester, string $reason): Semester` (học kỳ chưa khóa hoặc lý do sai thì `ValidationException`). Ghi `activity_logs` (`semester.locked`, `semester.unlocked`; `subject_type` là `semester`; `details` gồm `number`, cùng `drafts_remaining` hoặc `reason` và `was_locked_at`), giữ đủ lịch sử qua nhiều lần khóa và mở. Không có cột `grades_locked_by`: ai khóa thì xem trong `activity_logs`.
  - Route giáo viên (thêm vào nhóm `giao-vien/nhap-diem`, sau `can:view,assignment`): `POST /{assignment}/cong-bo` (`teacher.scores.publish`, throttle 30/phút, body `semester_id`, `PublishScoresRequest`), `GET /{assignment}/diem/{score}/thu-hoi` (`teacher.scores.unpublish.form`, trang nhập lý do), `POST` cùng đường dẫn (`teacher.scores.unpublish`, throttle 60/phút, `UnpublishScoreRequest`). Quy ước: học kỳ ngoài danh sách thì 404; điểm của môn khác hoặc học sinh ngoài lớp thì 404; không đủ quyền hoặc học kỳ đã khóa thì 403; điểm nháp mà đòi thu hồi thì 403 (trang form cũng 403). Xong thì chuyển về bảng điểm kèm flash `status` ("Đã công bố N điểm.", "Không có điểm nháp nào để công bố." hoặc "Đã thu hồi công bố, điểm quay về nháp.").
  - Route admin (nhóm `quan-tri/hoc-ky`, `EnsureRole::allow(Role::Admin)`, nằm trong nhóm đã đổi mật khẩu): `GET /` (`admin.semesters.index`), `POST /{semester}/khoa` (`admin.semesters.lock`), `POST /{semester}/mo-khoa` (`admin.semesters.unlock`, `UnlockSemesterRequest`); hai route sau có thêm `can:lock,semester` hoặc `can:unlock,semester` và throttle 20/phút. Controller `App\Http\Controllers\Admin\SemesterController` (final, mỏng); sau khi khóa báo số điểm nháp còn lại.
  - `ScoreSheet::draftCount(): int` đếm số ô đang nháp để hiện nút công bố.
- Thẻ 4 (đang làm, xong bước 1 và 2; commit `a053df6` và `f9ae151`):
  - `StudentReportService::reports(Student): array` trả `list<SemesterReport>` xếp theo thời gian (cũ trước), chỉ gồm học kỳ có điểm đã công bố của môn tính điểm. Nạp bằng ít truy vấn: một cho điểm (kèm môn, học kỳ, năm học), một cho `class_students` (khối lớp theo năm học), một cho `subject_levels` (số tiết). Không kiểm quyền (quyền xem do route `can:view,student`).
  - `SemesterReport` (readonly): `semester`, `gradeLevel` (?int), `subjects` (list `SubjectAverage` theo `subject_id`), `overall` (?string, ví dụ `"8.5"`), `provisional` (bool). `SubjectAverage` (readonly): `subjectId`, `subjectName`, `average` (chuỗi), `provisional`. `overall` tính bằng `GradeCalculator::overallAverage` trên các môn có ĐTB.
  - `DashboardService::build(Student, ?int $requestedSemesterId = null, ?CarbonInterface $today = null): array` (`app/Services/Dashboard`, final, nhận `StudentReportService` qua constructor; không kiểm quyền). Mảng trả về có khóa: `has_data` (bool), `student` (`name`, `code`, `class`, `initials`; lớp của năm học chứa kỳ đang xem, chưa có kỳ nào thì lớp của năm học hiện tại), `date` (ví dụ "Thứ Sáu, 20/11/2026"), `notifications` (luôn 0, chờ Thẻ 7), `semester` (`id`, `label`, `provisional`, hoặc null), `years` và `terms` (bộ lọc: `label`, `semester_id`, `active`; năm khác dẫn tới kỳ mới nhất của năm đó), `kpis` (3 thẻ: Điểm trung bình, Môn cao nhất, Môn thấp nhất; mỗi thẻ có `label`, `value` dạng "8.5" hoặc null, `icon`, `tile`, `dir` là `up`/`down`/null, `note`), `trend` (`labels` dạng `[['HK1','Lớp 12'], ...]` thêm `*` khi tạm tính, `values` là float, `goal` luôn null, `has_provisional`). Kỳ mặc định là kỳ mới nhất có điểm đã công bố; `$requestedSemesterId` không thuộc danh sách kỳ có điểm thì bỏ qua; "kỳ trước" là kỳ liền trước trong danh sách kỳ có điểm; "Môn thấp nhất" chỉ có khi kỳ đó từ 2 môn trở lên; ghi chú so sánh ví dụ "Tăng 2,5 so với học kỳ trước", kèm " · tạm tính" khi tạm tính.
  - `StudentDashboardController` (invokable) nhận `Request`, `Student`, `DashboardService`; đọc `?semester=ID` bằng `$request->integer('semester') ?: null`; đưa `d` và `student` vào view `student.dashboard`. View dùng dấu phẩy, bộ lọc năm và học kỳ là hai dãy liên kết `<nav>` (`aria-current="true"` ở mục đang chọn), biểu đồ chỉ nạp Chart.js và `student-dashboard.js` khi có dữ liệu (`window.DASH = {trend}`), có bảng ẩn `table.sr` cho trình đọc màn hình; lịch học hôm nay, cần quan tâm, mục tiêu, điểm tổ hợp hiện "Chưa có dữ liệu". `student-dashboard.js`: hàm `draw()` bỏ qua đường mục tiêu khi `goal` không phải số và hạ trục dưới khi có điểm dưới 6; các khối dropdown, thanh tiến độ, tổ hợp trong file không còn phần tử để làm việc (Thẻ 6 và 11 dùng lại).
  - `layouts/student.blade.php` **vẫn lấy khối người dùng từ `$d['student']`** (nay là học sinh đang xem, dữ liệu thật; với phụ huynh thì chưa phải người đăng nhập) và nút Đăng xuất là `#` chưa phải form POST; bước 3 sửa (cần xem `public/css/student.css`, file này chưa có trong Project knowledge).
  - Test: `StudentReportServiceTest` (9 test, 21 assertion), `DashboardServiceTest` (7 test, 43 assertion: không dữ liệu, kỳ mặc định và `?semester`, thẻ chỉ số và so kỳ trước, kỳ đầu và một môn, tạm tính, xu hướng, bộ lọc), `StudentDashboardTest` (6 test, 23 assertion: số thật và không còn "Nguyễn Văn A", nháp không hiện, phụ huynh cùng số liệu, chọn kỳ, kỳ sai dùng mặc định, bộ lọc là liên kết). Toàn bộ bộ test **242 test qua (715 assertion), người dùng chạy thật ngày 21/11/2026**.
  - Kế hoạch còn lại: bước 3 layout học sinh lấy người dùng đăng nhập (`auth()->user()`) và Đăng xuất bằng form POST (`route('logout')`, `@csrf`); bước 4 xóa `DemoDashboardData`, dọn test, cập nhật tài liệu.
- Giao diện hiện có:
  - Học sinh/phụ huynh/đăng nhập: `resources/views/layouts/{student,guest}.blade.php`, `partials/{icons,password-field}`, `student/dashboard`, `auth/{login,change-password}`; `public/css/{student,auth}.css`, `public/js/{student-dashboard,password-toggle}.js`. `auth.css` chỉ nạp bởi layout `guest`; trong `student.css`, thẻ `main` có `max-width:1280px` và `:focus-visible` toàn cục có outline (`auth.css` đã ghi đè cho trang đăng nhập).
  - Trang chủ `home.blade.php`: nút "Xem trang Tổng quan" cho học sinh/phụ huynh và nút "Nhập điểm" (trỏ `teacher.scores.index`) cho giáo viên (dùng `$user->hasRole(Role::Teacher)`, không đổi `HomeController`).
  - Giáo viên (commit `43b7e7f`): `resources/views/layouts/teacher.blade.php` (Bootstrap 5, menu, nút Đăng xuất là form POST, hiển thị flash `status` và lỗi), `resources/views/teacher/scores/{index,sheet}.blade.php`, `public/css/teacher.css`. **Bản đã commit là bản người dùng đã tự đổi giao diện sau khi AI viết; AI chưa đọc lại sau thay đổi đó**, nên phải đọc trên ổ cứng trước khi sửa.
  - Trang lỗi 403 riêng `resources/views/errors/403.blade.php` (dùng layout `guest`, có nút "Về trang chủ" và "Đăng xuất" cho người đã đăng nhập, "Đến trang đăng nhập" cho khách), để người dùng không bị kẹt khi vào trang không đủ quyền.
  - Thẻ 3 (giao diện tối giản, sẽ làm lại ở mục 11 của TIEN_DO): `sheet.blade.php` có nút "Công bố N điểm nháp" (hiện khi học kỳ chưa khóa và còn ô nháp; công bố ngay, chưa có hộp xác nhận) và nút "Thu hồi" ở ô đã công bố (dẫn tới `teacher/scores/unpublish.blade.php`, form nhập lý do). Admin: `resources/views/layouts/admin.blade.php` (Bootstrap 5, dùng lại `teacher.css`, một mục menu "Khóa điểm học kỳ") và `resources/views/admin/semesters/index.blade.php` (bảng học kỳ, năm mới trước: năm học, học kỳ, thời gian, trạng thái khóa kèm giờ, số điểm nháp, nút "Khóa điểm" hoặc ô lý do và nút "Mở khóa"); `home.blade.php` có thêm nút "Khóa điểm học kỳ" cho admin (`$user->hasRole(Role::Admin)`). Admin chưa có trang tổng quan nào khác.
- Dữ liệu mẫu (Seeder): 1 trường, 2 năm học (2025-2026 đã khóa, 2026-2027 đang chạy HK1), 12 môn, 5 tổ hợp, 20 lớp, 450 học sinh, 450 phụ huynh, 30 giáo viên, khoảng 51 nghìn điểm (có cả điểm nháp). Mọi học sinh học đủ 10 môn tính điểm (môn tự chọn theo từng học sinh chưa làm). Chưa có mẫu cho thời khóa biểu, bài tập, thông báo, mục tiêu.

## 7. Chưa kiểm chứng / giá trị tạm (không coi là đã chốt)
- Công thức điểm (theo Thông tư 22): số cột thường xuyên theo số tiết, ĐTB học kỳ = (TX + 2 GK + 3 CK) / (số TX + 5), ĐTB cả năm = (HK1 + 2 HK2) / 3 đã khớp tài liệu tra cứu; **quy tắc làm tròn nửa lên 1 chữ số thập phân mới thấy trong tài liệu thứ cấp (ví dụ 6,25 thành 6,3), chưa đối chiếu văn bản gốc**. Điểm đánh giá lấy 1 chữ số thập phân (Thông tư 22, cũng theo tài liệu thứ cấp): `SaveScoreRequest` theo quy tắc này.
- Ngưỡng phân tích trong `config/grading.php` (giảm 0,5; đạt 5,0; gần ngưỡng 0,5): giá trị tạm, chờ giáo viên duyệt.
- Chính sách khóa đăng nhập (sai 5 lần, khóa 15 phút) trong `config/security.php`: giá trị tạm.
- Chính sách công bố, thu hồi và khóa điểm của Thẻ 3 (xem mục 4) do AI tự thiết kế theo quyền được giao, **chưa được giáo viên hay nhà trường duyệt**: lý do 5 đến 255 ký tự, khóa không tự công bố điểm nháp, admin không sửa điểm trực tiếp, thu hồi từng ô (chưa có thu hồi theo lô).
- Căn cứ pháp lý về dữ liệu cá nhân học sinh (ví dụ Nghị định 13/2023/NĐ-CP): chưa xác nhận với người am hiểu pháp lý.
- Thiết kế Thẻ 4 (xem mục 4 và mục 6) do AI tự quyết, chưa ai duyệt: ĐTB chung chỉ tính các môn có điểm đã công bố vì chưa biết học sinh phải học bao nhiêu môn (môn tự chọn theo từng học sinh chưa làm), nên khi mới có vài môn thì ĐTB chung chưa phản ánh đủ; kỳ hiển thị mặc định, quy tắc "so với kỳ liền trước", "Môn thấp nhất chỉ khi từ 2 môn" cũng là lựa chọn tạm. Trang Tổng quan mới có test HTTP, **người dùng chưa xem bằng mắt trên trình duyệt** (biểu đồ và JavaScript chưa được test).

## 8. Tài khoản mẫu và lệnh thường dùng
Chỉ là dữ liệu mẫu để phát triển, KHÔNG dùng cho dữ liệu thật:
`admin` / `Admin@12345`, `GV001` / `Giaovien@12345`, `HS001` (Nguyễn Văn A, lớp 12A1) / `Hocsinh@12345`, `PH001` / `Phuhuynh@12345`; mọi tài khoản còn lại (`GV002`, `HS002`, `PH002`...) / `Demo@12345`.
Tài khoản còn cờ `must_change_password = true` sẽ bị chuyển sang `/password/change` sau khi đăng nhập.
Giáo viên `GV001` (`teacher_id = 1`) vốn tên "Bùi Minh Long" và dạy Toán ở 10A2, 11A3, 12A1, 12A4. Ngày 15/11/2026 AI đã đưa lệnh đổi tên thành "Nguyễn Trung Kiên" trong CSDL phát triển (bảng `users` và `teachers`); chưa xác nhận người dùng đã chạy, và `migrate:fresh --seed` sẽ đưa tên về như cũ (muốn giữ thì phải sửa Seeder).

## 9. Quy tắc dùng công cụ đọc/ghi tệp (Filesystem MCP)
- **Tuyệt đối không** liệt kê hoặc đọc bên trong `vendor/`, `node_modules/`, `storage/`, `bootstrap/cache/`, `.git/`.
- Chỉ đọc đúng các tệp được chỉ định cho thẻ nhiệm vụ hiện tại; ưu tiên sửa trực tiếp tệp trên ổ cứng qua công cụ `filesystem` thay vì bắt người dùng tải ZIP hay copy-paste (trừ khi người dùng yêu cầu xuất ZIP).
- Trong các công cụ đọc/ghi tệp, phải gọi `tool_search` để nạp công cụ trước khi dùng. `write_file` yêu cầu thư mục cha đã tồn tại; nếu cần thư mục mới thì nạp thêm `create_directory` hoặc đặt file vào thư mục đã có. Đường dẫn dùng dạng Windows tuyệt đối, ví dụ `E:\Code\Code\hoc-tap-thpt\routes\web.php`.

## 10. File nên có trong Project knowledge (để cuộc chat mới đỡ tốn token xin file)
Mốc so sánh: `CODE_THAM_KHAO.md` đang nằm trong Project knowledge được gộp lúc 20/11/2026 20:07 ở kho commit `ddb2384` (69 file). Từ mốc đó chỉ có commit `f9ae151` đổi code (6 file). Project knowledge là bản chụp, **không tự cập nhật**. **Cách làm (từ 16/11/2026): không tải từng file.** Chạy `powershell -ExecutionPolicy Bypass -File docs\tao-code-tham-khao.ps1` ở thư mục gốc dự án để gộp toàn bộ file code trong danh sách dưới đây thành MỘT file `storage\app\CODE_THAM_KHAO.md` (đầu file ghi giờ tạo và mã commit; file kết quả nằm trong thư mục git bỏ qua nên không commit; thêm `-GonNhe` để bỏ file test và CSS nếu file quá lớn). Project knowledge chỉ cần ba file: `BOI_CANH.md`, `TIEN_DO.md`, `CODE_THAM_KHAO.md`; mỗi lần cập nhật chỉ xóa và tải lại ba file này, và xóa các file code lẻ đã tải riêng để không trùng bản cũ (hiện trong Project knowledge còn nhiều file lẻ trùng tên với file trong bản gộp, nên xóa). Khi thêm file code mới vào danh sách tham khảo thì sửa mảng `$files` trong script (cùng danh sách với mục này). **Script chưa có 3 file mới của bước 2 (đánh dấu "chưa có trong script" ở danh sách b): phải thêm rồi chạy lại.** Khi làm bước 3 thêm `public/css/student.css` vào script (hiện chưa có).

(a) File CHƯA SỬA so với bản gộp (66 file, xếp theo đường dẫn):
1. `app/Enums/ActivityAction.php
` (chưa sửa)
2. `app/Enums/Role.php
` (chưa sửa)
3. `app/Enums/ScoreAuditAction.php
` (chưa sửa)
4. `app/Enums/ScoreStatus.php
` (chưa sửa)
5. `app/Enums/ScoreType.php
` (chưa sửa)
6. `app/Enums/SubjectType.php
` (chưa sửa)
7. `app/Http/Controllers/Admin/SemesterController.php
` (chưa sửa)
8. `app/Http/Controllers/HomeController.php
` (chưa sửa)
9. `app/Http/Controllers/TeacherScoreController.php
` (chưa sửa)
10. `app/Http/Middleware/EnsureRole.php
` (chưa sửa)
11. `app/Http/Requests/Admin/UnlockSemesterRequest.php
` (chưa sửa)
12. `app/Http/Requests/Scores/PublishScoresRequest.php
` (chưa sửa)
13. `app/Http/Requests/Scores/SaveScoreRequest.php
` (chưa sửa)
14. `app/Http/Requests/Scores/UnpublishScoreRequest.php
` (chưa sửa)
15. `app/Models/AcademicYear.php
` (chưa sửa)
16. `app/Models/ClassStudent.php
` (chưa sửa)
17. `app/Models/CommentResult.php
` (chưa sửa)
18. `app/Models/SchoolClass.php
` (chưa sửa)
19. `app/Models/Score.php
` (chưa sửa)
20. `app/Models/Semester.php
` (chưa sửa)
21. `app/Models/Student.php
` (chưa sửa)
22. `app/Models/Subject.php
` (chưa sửa)
23. `app/Models/SubjectLevel.php
` (chưa sửa)
24. `app/Models/Teacher.php
` (chưa sửa)
25. `app/Models/TeachingAssignment.php
` (chưa sửa)
26. `app/Models/TermResult.php
` (chưa sửa)
27. `app/Models/User.php
` (chưa sửa)
28. `app/Policies/ScorePolicy.php
` (chưa sửa)
29. `app/Policies/SemesterPolicy.php
` (chưa sửa)
30. `app/Policies/StudentPolicy.php
` (chưa sửa)
31. `app/Policies/TeachingAssignmentPolicy.php
` (chưa sửa)
32. `app/Services/Dashboard/DemoDashboardData.php
` (chưa sửa)
33. `app/Services/Dashboard/SemesterReport.php
` (chưa sửa)
34. `app/Services/Dashboard/StudentReportService.php
` (chưa sửa)
35. `app/Services/Dashboard/SubjectAverage.php
` (chưa sửa)
36. `app/Services/Grading/GradeCalculator.php
` (chưa sửa)
37. `app/Services/Scores/ScoreEntryService.php
` (chưa sửa)
38. `app/Services/Scores/ScorePublishService.php
` (chưa sửa)
39. `app/Services/Scores/ScoreSheet.php
` (chưa sửa)
40. `app/Services/Scores/ScoreSheetService.php
` (chưa sửa)
41. `app/Services/Scores/SemesterLockService.php
` (chưa sửa)
42. `app/Services/Scores/SemesterResolver.php
` (chưa sửa)
43. `config/grading.php
` (chưa sửa)
44. `database/factories/UserFactory.php
` (chưa sửa)
45. `public/css/teacher.css
` (chưa sửa)
46. `resources/views/admin/semesters/index.blade.php
` (chưa sửa)
47. `resources/views/errors/403.blade.php
` (chưa sửa)
48. `resources/views/home.blade.php
` (chưa sửa)
49. `resources/views/layouts/admin.blade.php
` (chưa sửa)
50. `resources/views/layouts/guest.blade.php
` (chưa sửa)
51. `resources/views/layouts/student.blade.php
` (chưa sửa)
52. `resources/views/layouts/teacher.blade.php
` (chưa sửa)
53. `resources/views/partials/icons.blade.php
` (chưa sửa)
54. `resources/views/teacher/scores/index.blade.php
` (chưa sửa)
55. `resources/views/teacher/scores/sheet.blade.php
` (chưa sửa)
56. `resources/views/teacher/scores/unpublish.blade.php
` (chưa sửa)
57. `routes/web.php
` (chưa sửa)
58. `tests/Feature/Authorization/StudentAccessTest.php
` (chưa sửa)
59. `tests/Feature/Dashboard/StudentReportServiceTest.php
` (chưa sửa)
60. `tests/Feature/DemoRouteRemovedTest.php
` (chưa sửa)
61. `tests/Feature/Scores/AdminSemesterLockTest.php
` (chưa sửa)
62. `tests/Feature/Scores/ScorePublishServiceTest.php
` (chưa sửa)
63. `tests/Feature/Scores/ScoreSheetServiceTest.php
` (chưa sửa)
64. `tests/Feature/Scores/SemesterLockServiceTest.php
` (chưa sửa)
65. `tests/Feature/Scores/TeacherScoreControllerTest.php
` (chưa sửa)
66. `tests/Feature/Scores/TeacherScorePublishTest.php
` (chưa sửa)

(b) File ĐÃ SỬA hoặc MỚI so với bản gộp (xếp theo đường dẫn):
1. `app/Http/Controllers/StudentDashboardController.php` (đã sửa, `f9ae151`)
2. `app/Services/Dashboard/DashboardService.php` (mới, `f9ae151`, chưa có trong script)
3. `docs/BOI_CANH.md` (đã sửa, bản 21/11/2026)
4. `docs/TIEN_DO.md` (đã sửa, bản 21/11/2026)
5. `public/js/student-dashboard.js` (đã sửa, `f9ae151`: thay hàm `draw()`)
6. `resources/views/student/dashboard.blade.php` (đã sửa, `f9ae151`)
7. `tests/Feature/Dashboard/DashboardServiceTest.php` (mới, `f9ae151`, chưa có trong script)
8. `tests/Feature/Dashboard/StudentDashboardTest.php` (mới, `f9ae151`, chưa có trong script)

Ghi chú: `app/Services/Dashboard/DemoDashboardData.php` vẫn nằm ở danh sách (a) nhưng không còn nơi nào dùng; bước 4 sẽ xóa. Không nên đưa vào: `vendor/`, `storage/`, Seeder, migration (quá dài, ít khi cần), `public/css/student.css` (chỉ đưa khi làm giao diện học sinh; bước 3 cần nên sẽ thêm).

## 11. Lệnh thường dùng

```
php artisan serve                              # chạy web
php artisan migrate:fresh --seed               # xóa và nạp lại dữ liệu mẫu (CHỈ CSDL phát triển)
php artisan dev:check-models                   # kiểm tra mọi Model đọc được CSDL
php artisan route:list --name=teacher          # kiểm tra 7 route nhập điểm của giáo viên (gồm công bố và thu hồi)
php artisan test --filter=GradeCalculatorTest # 10 test tính điểm
php artisan test --filter=DatabaseSafetyTest   # 3 test nền CSDL
php artisan test --filter=LoginTest            # 11 test đăng nhập
php artisan test --filter=ForcePasswordChangeTest  # 9 test buộc đổi mật khẩu
php artisan test --filter=StudentAccessTest    # 9 test phân quyền theo hồ sơ
php artisan test --filter=HomeLinkTest         # 4 test nút Tổng quan ở trang chủ
php artisan test --filter=DemoRouteRemovedTest # 2 test route demo đã bỏ, menu trỏ route thật
php artisan test --filter=TeacherStudentPolicyTest # 4 test giáo viên xem hồ sơ
php artisan test --filter=ScorePolicyTest      # 21 test quyền nhập điểm, công bố, thu hồi
php artisan test --filter=ScoreEntryServiceTest # 11 test tạo, sửa, xóa điểm
php artisan test --filter=SaveScoreRequestTest # 9 test kiểm dữ liệu lưu điểm
php artisan test --filter=TeachingAssignmentPolicyTest # 5 test quyền mở trang nhập điểm
php artisan test --filter=SemesterResolverTest # 8 test chọn học kỳ
php artisan test --filter=ScoreSheetServiceTest # 9 test dựng bảng nhập điểm
php artisan test --filter=TeacherScoreControllerTest # 30 test HTTP nhập điểm của giáo viên
php artisan test --filter=ScoreAuditActionTest # 3 test enum tên hành động nhật ký điểm
php artisan test --filter=ScorePublishServiceTest # 15 test công bố theo lô và thu hồi
php artisan test --filter=TeacherScorePublishTest # 25 test HTTP công bố và thu hồi của giáo viên
php artisan test --filter=ActivityActionTest   # 3 test enum hành động nhật ký hoạt động
php artisan test --filter=SemesterPolicyTest   # 3 test quyền khóa và mở khóa học kỳ
php artisan test --filter=SemesterLockServiceTest # 9 test khóa và mở khóa học kỳ
php artisan test --filter=AdminSemesterLockTest # 16 test HTTP trang admin khóa điểm
php artisan route:list --name=admin            # 3 route admin.semesters.*
php artisan test --filter=StudentReportServiceTest # 9 test ĐTB môn và ĐTB chung
php artisan test --filter=DashboardServiceTest # 7 test dữ liệu trang Tổng quan (chạy thật 21/11/2026)
php artisan test --filter=StudentDashboardTest # 6 test HTTP trang Tổng quan (chạy thật 21/11/2026)
php artisan test                               # toàn bộ: 242 test qua, 715 assertion (chạy thật 21/11/2026)
```
