# BỐI CẢNH DỰ ÁN (dán/nạp vào đầu mỗi cuộc chat mới)

Cập nhật lần cuối: **lần 3 ngày 22/11/2026**, trạng thái kho sau commit `247c273` (Thẻ 5 bước 1 và 2 đã XONG; Thẻ 5 còn bước 3). Commit kế tiếp chỉ chứa hai file tài liệu này (và có thể script gộp) nên không tính. Nếu `git --no-pager log --oneline -5` có commit mới hơn `247c273` mà không phải commit tài liệu hoặc script thì bản này đã cũ.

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
- AI đóng vai chuyên gia PHP/Laravel/MySQL/Bootstrap, chủ động đưa hướng đi; người dùng làm theo. **Người dùng đã giao quyền thiết kế cho AI và chỉ nghiệm thu**: các lựa chọn thiết kế nhỏ AI tự quyết và nói rõ lý do, không hỏi lại.
- Ngày 16/11/2026 người dùng nói thêm: AI cứ tự tham khảo và tự làm (đề xuất thiết kế kèm lý do rồi làm từng bước nhỏ, mỗi bước một commit, không cần chờ đồng ý từng bước); người dùng sẽ test lại toàn bộ khi web xong.
- **Dòng "Cập nhật lần cuối" (người dùng đổi ngày 22/11/2026): KHÔNG ghi giờ và KHÔNG hỏi giờ.** Ghi dạng `lần N ngày DD/MM/YYYY` kèm mã commit gần nhất. Cách đếm: đọc dòng đầu bản hiện tại; nếu đã là ngày hôm nay thì N tăng thêm 1 (lần 2, lần 3...); nếu là ngày khác (ngày mới) thì ghi `lần 1` của ngày mới. AI biết ngày hôm nay từ ngữ cảnh.
- **Nhịp cập nhật tài liệu: viết lại `BOI_CANH.md` và `TIEN_DO.md` mỗi khi đã tạo hoặc sửa khoảng 5 file code** (đếm theo danh sách file trong các lệnh `git commit` người dùng dán; tính cả file xóa), và nhắc khi đến mốc. Khi cuộc chat đã dài hoặc AI thấy sắp hết giới hạn, AI TỰ đề xuất viết lại, không đợi nhắc (người dùng cũng có thể nhắn "cập nhật tiến độ"). Không cập nhật `TIEN_DO.md` sau mỗi bước.
- **Khi viết lại tài liệu, KHÔNG thêm** danh sách file "chưa sửa / đã sửa" cho Project knowledge và KHÔNG thêm mục lệnh thường dùng (người dùng yêu cầu ngày 22/11/2026). Chỉ cần nhắc người dùng chạy lại script gộp `docs\tao-code-tham-khao.ps1` (mảng `$files` đã gồm cả file Thẻ 5) rồi tải lại ba file lên Project knowledge. Khi thêm file code mới vào danh sách tham khảo thì nhắc sửa mảng `$files` trong script.
- **Mỗi lần viết lại hai file này, AI viết luôn "câu mở đầu cho cuộc trò chuyện mới"** trong tin nhắn trả lời (không ghi vào kho), đặt trong một khung code: nêu thẻ kế tiếp, cách kiểm tra tài liệu có đúng không (dòng đầu file và `git --no-pager log --oneline -3`), việc đầu tiên cần làm, các quy tắc quan trọng. Sau đó nhắc người dùng chạy lại script gộp.
- **Mỗi lần viết lại tài liệu, ghi rõ trong `TIEN_DO.md` sau khi xong phần đó thì làm được gì hoặc khi chạy `php artisan serve` sẽ thấy gì** (mục "Khi chạy serve sẽ thấy").
- Khi cần xem code, **xin nhiều file trong một lần**, ghi rõ đường dẫn từng file; đọc ở Project knowledge trước nhưng nhớ đó là bản chụp, có thể cũ so với kho.
- Ưu tiên **ghi thẳng file vào dự án bằng công cụ Filesystem** (mục 9) nếu chat có. Công cụ `write_file` sẽ ghi đè không cảnh báo: với file đã có phải đọc bản trên ổ cứng trước.
- **Khi chat không có công cụ Filesystem** (từng gặp ngày 20, 21 và 22/11/2026, kể cả chat làm Thẻ 5): AI nói rõ ngay, không giả vờ đã đọc hay ghi file; AI đưa nội dung file mới trong khung code kèm đường dẫn, người dùng tự tạo (file tài liệu quá dài thì AI gửi bằng công cụ gửi file). Số kỳ vọng trong test AI tính tay có thể sai; test lỗi thì xem cả chỗ AI tính tay, dữ liệu dựng trong test, và xem test có còn khớp thiết kế mới không (ví dụ test cũ đòi tên học sinh ở góc phải sau khi layout đổi sang tên người đăng nhập).
- Người dùng có thể tự đổi code giao diện: trước khi sửa view hay CSS, AI đọc bản trên ổ cứng, không dựa vào bản AI đã viết.
- **Lệnh terminal: mỗi lệnh một khung code riêng, một dòng.** Khi có nhiều lệnh cần chạy (ví dụ cả lượt commit), AI gửi **nhiều khung trong cùng một tin nhắn**, mỗi khung đúng một lệnh, để người dùng chạy lần lượt rồi dán kết quả một lần (người dùng yêu cầu ngày 22/11/2026 để đỡ tốn token). Không gộp nhiều lệnh vào một khung (từng gây lỗi chép lẫn dòng). Lệnh dài cũng giữ nguyên một dòng.
- Commit Git **viết không dấu**, sau mỗi bước đã chạy được. Khi `git add` nhiều file, đặt tất cả đường dẫn trên cùng một dòng lệnh, dùng đường dẫn cụ thể (không `git add .`: trong kho có file lạ như `app/Policies/hoc-tap-thpt - Shortcut.lnk`).
- Trước khi ghi đè file đã có, AI đọc bản hiện tại trên ổ cứng hoặc hỏi `git status`; không dựa vào bản tài liệu cũ.
- Lệnh xem log hoặc diff đưa kèm `git --no-pager` (kẹt thì bấm `q`).
- Không chạy `migrate:fresh` trên CSDL có dữ liệu thật.
- Trong thư mục `docs/` có thể có file người dùng tự ghi nhớ (như `BOI_CANH1.md`, `TIEN_DO2011.md`): bỏ qua, không liên quan.

## 4. Quy chuẩn code (đã chốt)
- Controller mỏng; nghiệp vụ nằm trong `app/Services/...`. Dùng FormRequest để kiểm tra dữ liệu vào.
- Hệ số, ngưỡng, cách làm tròn đọc từ `config/grading.php`; chính sách đăng nhập từ `config/security.php`. Không viết cứng trong code.
- **Chỉ lưu điểm gốc**; ĐTB luôn tính khi cần, bằng `App\Services\Grading\GradeCalculator` (nơi duy nhất tính điểm, dùng số nguyên, không dùng số thực).
- Học sinh, phụ huynh, biểu đồ, thông báo, AI **chỉ thấy điểm đã công bố**: mọi đường đọc phải dùng `->published()` (có trên `Score`, `CommentResult`, `TermResult`).
- CSDL: tên tiếng Anh, snake_case, điểm dùng `decimal(4,2)` (Model cast `decimal:2`, ra chuỗi). Mọi bảng chính có `school_id`.
- Phân quyền **hai lớp**: Middleware (vai trò) + Policy (quyền trên từng bản ghi).
- Mỗi chức năng quan trọng có test; test chạm CSDL dùng `RefreshDatabase` trên `hoc_tap_thpt_test`. Lớp thuần không đụng CSDL (như `InsightDetector`) test kế thừa `Tests\TestCase`, không cần `RefreshDatabase` (đã chạy thật, qua).
- Code theo chuẩn clean code, tối ưu hiệu suất, dùng tính năng PHP mới (kiểu chặt, enum, constructor promotion...).
- Route phân quyền viết bằng `EnsureRole::allow(Role::...)` cộng `can:...`; Policy dùng `match` trên `$user->role` không có `default`.
- `UserFactory` mặc định `must_change_password = true`; test cần user vào được trang dùng `User::factory()->passwordChanged()` (có thêm state `teacher()`, `student()`, `guardian()`, `admin()`).
- Mọi thao tác tạo, sửa, xóa điểm đi qua `App\Services\Scores\ScoreEntryService` (kiểm quyền bằng `ScorePolicy`, ghi `score_audit_logs` cùng transaction). Điểm nhập **tối đa 1 chữ số thập phân** (`SaveScoreRequest`); giao diện nhận dấu phẩy, FormRequest đổi sang dấu chấm; CSDL vẫn `decimal(4,2)`.
- Khóa ô điểm trong `ScoreSheet` dạng `"{giá trị ScoreType}-{seq}"`: `TX-1`, `GK-1`, `CK-1`. Tra ô bằng `$sheet->score($studentId, ScoreType::Regular, 1)`.
- Chuyển điểm giữa nháp và đã công bố chỉ qua `ScorePublishService` (`publishBatch` theo lô, `unpublish` từng ô kèm lý do 5 đến 255 ký tự); khóa và mở khóa học kỳ chỉ qua `SemesterLockService`. Cả hai kiểm quyền bằng Policy, ghi nhật ký cùng transaction (`score_audit_logs`, `activity_logs`), khóa dòng học kỳ trước rồi mới khóa dòng điểm.
- Tên hành động nhật ký là enum: `ScoreAuditAction`, `ActivityAction`; không viết chuỗi trần. `ScoreAuditLog` chưa cast `action` sang enum; `ActivityLog` có cast `details` thành mảng.
- Nguyên tắc điểm đã công bố: ai nhập thì người đó công bố và thu hồi; sửa điểm đã công bố = thu hồi (có lý do), sửa, công bố lại; học kỳ đã khóa thì không ai (kể cả admin) nhập, sửa, xóa, công bố hay thu hồi; admin chỉ khóa và mở khóa học kỳ (mở khóa bắt buộc có lý do).
- Test dùng hàm phụ `assertRaises(class, callable, message)` (try/catch `Throwable`), không dùng `assertThrows`; xem `ScorePublishServiceTest`. (Test thuần như `InsightDetectorTest` dùng `expectException` được.)
- Test HTTP đặt theo mẫu `tests/Feature/Scores/TeacherScoreControllerTest.php` (và `tests/Feature/Dashboard/StudentDashboardTest.php` cho trang học sinh): dựng dữ liệu bằng `forceCreate`/`create` trong `setUp`, đăng nhập bằng `actingAs`, tên test tiếng Việt không dấu, không dùng `@dataProvider`. Kiểm dữ liệu view bằng `$response->viewData('d')`.
- Test dựng nhiều lớp trong cùng một năm học phải đặt tên lớp khác nhau (ràng buộc duy nhất `academic_year_id` + `name`).
- Trang Tổng quan (Thẻ 4, thiết kế do AI tự quyết, chưa được giáo viên hay nhà trường duyệt): tách tính toán và trình bày. `StudentReportService` tính ĐTB môn và ĐTB chung theo học kỳ, chỉ từ `Score::published()` của môn tính điểm, qua `GradeCalculator`; `DashboardService` chỉ xếp kết quả thành dữ liệu cho view. ĐTB môn chính thức khi đủ cột TX cùng GK và CK; thiếu hoặc không biết số cột thì tạm tính (cờ `provisional`). Khối chưa có dữ liệu thật hiện "Chưa có dữ liệu", không giữ số giả.
- Layout học sinh (Thẻ 4 bước 3): khối người dùng luôn là **người đăng nhập** (`auth()->user()`), `$d['student']` là học sinh đang xem. Học sinh thấy dòng phụ "mã · lớp"; phụ huynh và admin thấy "Xem: tên học sinh". Đăng xuất là form POST trong `li.out`.
- Phân tích học tập (Thẻ 5, thiết kế do AI tự quyết, chưa ai duyệt): tách tính toán và trình bày như Thẻ 4. `InsightDetector` là lớp thuần (không đụng CSDL, không kiểm quyền), chỉ nhận `SemesterReport` từ `StudentReportService` nên chỉ có điểm đã công bố. Ba loại, mỗi môn tối đa MỘT, ưu tiên từ trên xuống: **Dưới mức đạt** (đỏ; ĐTB môn < `pass_score`), **Điểm giảm** (vàng; giảm từ `decline_threshold` trở lên so với kỳ liền trước), **Gần mức đạt** (xanh dương; từ `pass_score` đến dưới `pass_score + near_pass_margin`). Môn không có ở kỳ trước không bị coi là giảm. Ngưỡng đọc từ `config('grading.analysis')` (chuỗi đúng 1 chữ số thập phân, sai dạng thì `LogicException`), so sánh bằng số nguyên theo phần mười. Cờ `provisional` giữ nguyên, lời nhắn thêm "(tạm tính)". Sắp xếp: ưu tiên rồi theo tên môn. Lời nhắn nhẹ nhàng, không truyền đạt ý nghĩa chỉ bằng màu. **Bước 2 (xong):** `DashboardService::build` có thêm khóa `alerts` (list mảng `kind`, `level`, `label`, `message`, `subject_id`; `[]` khi chưa có điểm công bố); `DashboardService` nhận `?InsightDetector` là tham số thứ hai của constructor (mặc định `null` thì dùng `InsightDetector::fromConfig()`). View có ba trạng thái: chưa có điểm công bố hiện "Chưa có dữ liệu"; có điểm mà không có cảnh báo hiện "Chưa có môn nào cần quan tâm."; có cảnh báo thì mỗi cảnh báo là một khối `.alert` có nhãn chữ (`a-bad` đỏ, `a-warn` vàng, `a-goal` xanh dương; `.a-bad` mới thêm cuối `student.css`).

## 5. Tiêu chuẩn giao diện đã duyệt (mockup v2, học sinh/phụ huynh)
- Màu chủ đạo xanh dương `#2c4fd9` (chế độ tối `#8fa5ff`), nền `#f3f6fd`, chữ `#18203a`, **chữ phụ tối thiểu `#595959`**. Font **Be Vietnam Pro**.
- Thẻ bo góc 22px; nút, ô nhập, dropdown bo 14px; thanh tiến độ mỏng 7px. Cảnh báo ba mức: vàng, xanh dương, đỏ. Thanh điểm tổ hợp: dưới 8,0 cam, từ 8,0 xanh lá.
- Số thập phân dùng **dấu phẩy** trên giao diện (8,1). Nhãn tiếng Việt, ngôn ngữ cảnh báo nhẹ nhàng.
- Tiếp cận (WCAG): tương phản chữ tối thiểu 4.5:1, đủ `aria`, nút "Bỏ qua menu", viền focus rõ, dùng được bằng bàn phím, tôn trọng "giảm chuyển động", có chế độ tối. Không truyền đạt ý nghĩa chỉ bằng màu.
- Responsive: máy tính menu trái đầy đủ; tablet menu thu thành cột biểu tượng; điện thoại thanh menu dưới (vuốt ngang).
- Giao diện học sinh/phụ huynh dùng `public/css/student.css`. Admin/giáo viên dùng Bootstrap 5 với cùng bảng màu và font (`public/css/teacher.css`).
- Trang nhập điểm giáo viên: **mỗi ô điểm là một form nhỏ, lưu rồi tải lại trang, không dùng JavaScript**.
- **Kế hoạch giao diện (người dùng quyết định ngày 15/11/2026):** làm xong toàn bộ chức năng trước, sau đó làm lại giao diện một lần và có thể thêm JavaScript hiệu ứng. Khi làm giữ: tắt hiệu ứng khi "giảm chuyển động", `aria-label` và bàn phím, trang vẫn dùng được khi JavaScript lỗi, thư viện nạp bằng CDN. Giao diện giáo viên chưa có chế độ tối. **Ở các thẻ chức năng không trau chuốt giao diện.**

## 6. Cấu trúc hiện có
- 33 bảng dự án (+ bảng hệ thống Laravel), 31 Model, 12 Enum (thêm `InsightKind` ở Thẻ 5). `SchoolClass` ứng với bảng `classes`; `Homework` ứng với `homeworks`.
- `app/Services/`: `Grading/GradeCalculator`, `Auth/LoginService` + `LoginResult`, `Auth/PasswordChangeService`, `Scores/{ScoreEntryService, ScorePublishService, SemesterLockService, ScoreSheetService, ScoreSheet, SemesterResolver}`, `Dashboard/{StudentReportService, SemesterReport, SubjectAverage, DashboardService}`, `Analysis/{Insight, InsightDetector}` (Thẻ 5). `DemoDashboardData` **đã xóa** (commit `e0cffcd`).
- Đăng nhập/đổi mật khẩu: `LoginController`, `PasswordChangeController`, `LoginRequest`, `ChangePasswordRequest`, middleware `EnsurePasswordChanged` (gắn bằng tên lớp trong `routes/web.php`, không alias). Route: `/login`, `/logout` (POST, tên `logout`), `/password/change` (`password.change`, `password.update`), `/` (`home`).
- Phân quyền hai lớp: `EnsureRole` (sai vai trò thì 403) và `StudentPolicy::view` (admin cùng `school_id`; học sinh theo `students.user_id`; phụ huynh theo `students.parent_user_id`; giáo viên cùng trường và, trong năm học hiện tại, là chủ nhiệm hoặc có phân công dạy ở lớp của học sinh; chưa loại học sinh có `left_at`). Route `/hoc-sinh/{student}/tong-quan` (`student.dashboard`) gắn `EnsureRole::allow(Student, Guardian, Admin)` + `can:view,student`. `HomeController` đưa `$user` và `$student` vào view `home` (học sinh `$user->student`, phụ huynh `$user->child`, còn lại null).
- Nhập điểm, phần quyền và nghiệp vụ:
  - `ScorePolicy` (`create`, `update`, `delete`, `publish(User, TeachingAssignment, Semester)`, `unpublish(User, Score)`): chỉ giáo viên cùng trường có phân công đúng môn ở lớp của học sinh, học kỳ chưa khóa, điểm đúng trạng thái; chủ nhiệm KHÔNG có quyền nhập; admin, học sinh, phụ huynh bị từ chối.
  - `TeachingAssignmentPolicy::view`: chính giáo viên được phân công, cùng trường, lớp thuộc năm học hiện tại.
  - `ScoreEntryService::save(User, Student, Subject, Semester, ScoreType, int $seq, string $value): Score` và `delete(User, Score)`: `AuthorizationException` (403) khi không có quyền, `ValidationException` khi sai nghiệp vụ.
  - `SemesterResolver::forSchool(int $schoolId)` và `pick($semesters, ?int $requestedId, ?CarbonInterface $today)`.
  - `ScoreSheetService::build(TeachingAssignment, Semester): ScoreSheet` (ném `InvalidArgumentException` nếu học kỳ khác năm học của lớp). `ScoreSheet` (readonly): `assignment`, `semester`, `students`, `scores`, `regularColumns`, `scorable`, `score()`, `isEditable()`, `draftCount()`.
- Nhập điểm, phần HTTP: `TeacherScoreController` (`index`, `show`, `store`, `destroy`, `publish`, `confirmUnpublish`, `unpublish`). Quy ước: `show` với học kỳ ngoài danh sách thì dùng học kỳ mặc định (không 404), 404 chỉ khi trường chưa có học kỳ; `store`/`destroy`/`publish`/thu hồi: môn lấy từ `$assignment->subject`, `subject_id` lệch thì 404, học kỳ ngoài danh sách 404, học sinh hoặc điểm ngoài lớp 404, điểm đã công bố hoặc học kỳ khóa 403; sai nghiệp vụ thì quay lại kèm lỗi. Route nhóm `giao-vien/nhap-diem` (`teacher.scores.*`, `EnsureRole::allow(Teacher)`, `can:view,assignment`, throttle).
- Công bố và khóa học kỳ (Thẻ 3, xong): `ScorePublishService`, `SemesterPolicy`, `SemesterLockService` (ghi `activity_logs`: `semester.locked`, `semester.unlocked`), route admin nhóm `quan-tri/hoc-ky` (`admin.semesters.*`), `Admin\SemesterController`, `UnlockSemesterRequest`.
- Thẻ 4 (XONG, commit `a053df6`, `f9ae151`, `1c23c09`, `e0cffcd`):
  - `StudentReportService::reports(Student): list<SemesterReport>` (cũ trước; chỉ kỳ có điểm đã công bố; nạp bằng ít truy vấn). `SemesterReport` (readonly): `semester`, `gradeLevel`, `subjects` (list `SubjectAverage`), `overall`, `provisional`. `SubjectAverage` (readonly): `subjectId`, `subjectName`, `average`, `provisional`.
  - `DashboardService::build(Student, ?int $requestedSemesterId = null, ?CarbonInterface $today = null): array` với khóa `has_data`, `student` (`name`, `code`, `class`, `initials`), `date`, `notifications` (luôn 0 chờ Thẻ 7), `semester`, `years`, `terms`, `kpis`, `trend` (`goal` luôn null), `alerts` (thêm ở Thẻ 5 bước 2). Kỳ mặc định là kỳ mới nhất có điểm; kỳ không hợp lệ bị bỏ qua; "kỳ trước" là kỳ liền trước trong danh sách kỳ có điểm; "Môn thấp nhất" chỉ khi từ 2 môn.
  - `StudentDashboardController` (invokable) đọc `?semester=ID` bằng `$request->integer('semester') ?: null`. View `student/dashboard.blade.php`: bộ lọc năm và học kỳ là hai dãy liên kết `<nav>`; biểu đồ chỉ nạp Chart.js và `student-dashboard.js` khi có dữ liệu (`window.DASH = {trend}`); lịch học, mục tiêu, tổ hợp hiện "Chưa có dữ liệu" (khối cần quan tâm có số thật từ Thẻ 5 bước 2).
  - `layouts/student.blade.php` (bước 3): `$user = auth()->user()`; chữ cái trong vòng tròn lấy từ tên người đăng nhập; nút Đăng xuất là `<form method="POST" action="{{ route('logout') }}">` có `@csrf` và `<button>` trong `li.out`. `student.css` được **thêm** (cuối file) khối `.side .out form/button` (kể cả tablet và điện thoại), không sửa dòng cũ. Liên kết `.me` vẫn `href="#"` (trang Cá nhân chưa làm).
  - Test: `StudentReportServiceTest` (9), `DashboardServiceTest` (7), `StudentDashboardTest` (6; test đầu giờ kiểm `HS001 · 12A2` thay cho tên học sinh), `StudentLayoutTest` (3).
- Thẻ 5 (ĐANG LÀM; bước 1 XONG commit `913df98`, bước 2 XONG commit `247c273`; bước 3 chưa làm):
  - `App\Enums\InsightKind` (`BelowPass`, `Declined`, `NearPass`; `priority()` 1 đến 3, `level()` trả `'red'|'amber'|'blue'`, `label()`: "Dưới mức đạt", "Điểm giảm", "Gần mức đạt").
  - `App\Services\Analysis\Insight` (readonly): `kind`, `subjectId`, `subjectName`, `average`, `previousAverage`, `provisional`; `message()` trả lời nhắn tiếng Việt dấu phẩy (ví dụ "Mon 1: điểm trung bình giảm 0,7 so với học kỳ trước (8,3 xuống 7,6).", thêm " (tạm tính)" nếu cờ bật).
  - `App\Services\Analysis\InsightDetector`: `InsightDetector::fromConfig()`, `detect(SemesterReport $current, ?SemesterReport $previous = null): list<Insight>`. Cờ `provisional` của Insight bật khi ĐTB kỳ này tạm tính, hoặc khi loại là `Declined` và ĐTB kỳ trước tạm tính.
  - Test: `InsightDetectorTest` (10 test); bước 2 thêm 2 test vào `DashboardServiceTest` (tổng 9) và 2 test vào `StudentDashboardTest` (tổng 8). Toàn bộ **259 test qua (753 assertion), người dùng chạy thật ngày 22/11/2026**.
  - Dự kiến: bước 3 là trang "Phân tích" riêng (route, controller, view, test HTTP; mục menu "Phân tích" ở `layouts/student.blade.php` hiện `null`), liệt kê đầy đủ cảnh báo của kỳ đang xem (dùng lại `DashboardService`/`InsightDetector`, quyền như trang Tổng quan: `EnsureRole::allow(Student, Guardian, Admin)` + `can:view,student`).
- Giao diện hiện có:
  - Học sinh/phụ huynh/đăng nhập: `layouts/{student,guest}`, `partials/{icons,password-field}`, `student/dashboard`, `auth/{login,change-password}`; `public/css/{student,auth}.css`, `public/js/{student-dashboard,password-toggle}.js`.
  - Trang chủ `home.blade.php`: nút "Xem trang Tổng quan (dữ liệu mẫu)" (nhãn còn chữ "dữ liệu mẫu" dù trang đã dùng số thật: sửa nhãn khi làm giao diện), nút "Nhập điểm" cho giáo viên, nút "Khóa điểm học kỳ" cho admin.
  - Giáo viên: `layouts/teacher`, `teacher/scores/{index,sheet,unpublish}`, `public/css/teacher.css`; admin: `layouts/admin`, `admin/semesters/index`; lỗi 403: `errors/403`. Bản giáo viên đã commit là bản người dùng tự đổi giao diện; AI phải đọc trên ổ cứng trước khi sửa.
- Dữ liệu mẫu (Seeder): 1 trường, 2 năm học (2025-2026 đã khóa, 2026-2027 đang chạy HK1), 12 môn, 5 tổ hợp, 20 lớp, 450 học sinh, 450 phụ huynh, 30 giáo viên, khoảng 51 nghìn điểm (có cả nháp). Mọi học sinh học đủ 10 môn tính điểm. Chưa có mẫu cho thời khóa biểu, bài tập, thông báo, mục tiêu.

## 7. Chưa kiểm chứng / giá trị tạm (không coi là đã chốt)
- Công thức điểm (Thông tư 22): số cột TX theo số tiết, ĐTB học kỳ = (TX + 2 GK + 3 CK) / (số TX + 5), cả năm = (HK1 + 2 HK2) / 3 khớp tài liệu tra cứu; **quy tắc làm tròn nửa lên 1 chữ số thập phân và điểm lấy 1 chữ số thập phân mới thấy ở tài liệu thứ cấp, chưa đối chiếu văn bản gốc**.
- Ngưỡng phân tích trong `config/grading.php` (giảm 0,5; đạt 5,0; gần ngưỡng 0,5): giá trị tạm, chờ giáo viên duyệt. Thẻ 5 đang dùng đúng các ngưỡng này.
- Chính sách khóa đăng nhập (sai 5 lần, khóa 15 phút) trong `config/security.php`: giá trị tạm.
- Chính sách công bố, thu hồi, khóa điểm của Thẻ 3 do AI tự thiết kế, **chưa được giáo viên hay nhà trường duyệt**.
- Căn cứ pháp lý về dữ liệu cá nhân học sinh (ví dụ Nghị định 13/2023/NĐ-CP): chưa xác nhận.
- Thiết kế Thẻ 4 (mục 4 và 6) do AI tự quyết, chưa ai duyệt: ĐTB chung chỉ tính các môn có điểm đã công bố; kỳ mặc định, "so với kỳ liền trước", "Môn thấp nhất chỉ khi từ 2 môn" là lựa chọn tạm. Trang Tổng quan và layout mới có test HTTP, **người dùng chưa xem bằng mắt trên trình duyệt** (biểu đồ, JavaScript, vị trí nút Đăng xuất ở ba cỡ màn hình chưa được thử).
- Thiết kế Thẻ 5 (mục 4 và 6) do AI tự quyết, chưa ai duyệt: ba loại cảnh báo và thứ tự ưu tiên, "mỗi môn tối đa một cảnh báo", cách tính "gần mức đạt", lời nhắn. Ngưỡng đạt 5,0 áp cho mọi môn (cần giáo viên xác nhận). Khối "Cần quan tâm" ở Tổng quan mới có test HTTP, **người dùng chưa xem bằng mắt** (màu ba mức, bố cục `.alert`). Docblock đầu `DashboardService` có thể chưa cập nhật khóa `alerts`, và thụt lề vài chỗ lệch (chỉ thẩm mỹ).

## 8. Tài khoản mẫu và lệnh thường dùng
Chỉ là dữ liệu mẫu để phát triển, KHÔNG dùng cho dữ liệu thật:
`admin` / `Admin@12345`, `GV001` / `Giaovien@12345`, `HS001` (Nguyễn Văn A, lớp 12A1) / `Hocsinh@12345`, `PH001` / `Phuhuynh@12345`; mọi tài khoản còn lại (`GV002`, `HS002`, `PH002`...) / `Demo@12345`.
Tài khoản còn cờ `must_change_password = true` sẽ bị chuyển sang `/password/change` sau khi đăng nhập.
Giáo viên `GV001` (`teacher_id = 1`) vốn tên "Bùi Minh Long", dạy Toán ở 10A2, 11A3, 12A1, 12A4. Ngày 15/11/2026 AI đã đưa lệnh đổi tên thành "Nguyễn Trung Kiên"; chưa xác nhận đã chạy, và `migrate:fresh --seed` sẽ đưa tên về như cũ.

## 9. Quy tắc dùng công cụ đọc/ghi tệp (Filesystem MCP)
- **Tuyệt đối không** liệt kê hoặc đọc bên trong `vendor/`, `node_modules/`, `storage/`, `bootstrap/cache/`, `.git/`.
- Chỉ đọc đúng các tệp được chỉ định cho thẻ hiện tại; ưu tiên sửa trực tiếp tệp qua công cụ `filesystem` thay vì bắt người dùng copy-paste.
- Phải gọi `tool_search` để nạp công cụ trước khi dùng. `write_file` yêu cầu thư mục cha đã tồn tại. Đường dẫn dạng Windows tuyệt đối, ví dụ `E:\Code\Code\hoc-tap-thpt\routes\web.php`.

## 10. Project knowledge
Chỉ cần ba file `BOI_CANH.md`, `TIEN_DO.md`, `CODE_THAM_KHAO.md`. Sau khi commit tài liệu, chạy `powershell -ExecutionPolicy Bypass -File docs\tao-code-tham-khao.ps1` (thêm `-GonNhe` nếu quá lớn) để gộp code thành `storage\app\CODE_THAM_KHAO.md`, rồi xóa bản cũ cùng tên và tải lại ba file. `CODE_THAM_KHAO.md` là bản chụp, không tự cập nhật; so mã commit ở dòng đầu của nó với `git log` trước khi dựa vào.
