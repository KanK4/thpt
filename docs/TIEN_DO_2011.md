# TIẾN ĐỘ DỰ ÁN

Cập nhật lần cuối: **20/11/2026 (chưa ghi giờ vì chưa được cho biết giờ Việt Nam)**, trạng thái kho sau commit `a053df6` (Thẻ 4 đang làm, xong bước 1 trong 4). Commit kế tiếp chỉ chứa hai file tài liệu này nên không tính. Nếu `git --no-pager log --oneline -5` có commit mới hơn `a053df6` mà không phải commit tài liệu thì bản này đã cũ. Mỗi lần viết lại, Claude phải BÁO TRƯỚC để người dùng cho biết giờ Việt Nam, rồi ghi ngày giờ và mã commit gần nhất vào dòng này. Cập nhật file này khi xong một đợt việc (khoảng 3 commit), khi cuộc chat đã dài (hỏi đáp nhiều) hoặc khi Claude thấy sắp hết giới hạn: lúc đó Claude TỰ đề xuất viết lại `BOI_CANH.md` và `TIEN_DO.md`, không cần người dùng nhắc. Sau đó commit và tải lại lên kho kiến thức của dự án Claude, kèm các file code đã đổi (xem danh sách và dấu (đã sửa)/(chưa sửa)/(mới) ở `BOI_CANH.md` mục 10).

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
16. `d342017` Mở `StudentPolicy::view` cho giáo viên: cùng trường và, trong năm học hiện tại, là chủ nhiệm hoặc có ít nhất một phân công dạy ở lớp của học sinh; `TeacherStudentPolicyTest` (4 test qua, test thẳng Policy vì route `student.dashboard` không cho giáo viên đi qua `EnsureRole`).
17. `69d224f` `ScorePolicy` (`create`, `update`, `delete`): chỉ giáo viên có phân công đúng lớp và đúng môn, học kỳ chưa khóa, điểm đang nháp; chủ nhiệm không có quyền nhập; `ScorePolicyTest` (10 test qua).
18. `7da8f30` `ScoreEntryService` (`app/Services/Scores`): tạo, sửa, xóa điểm; kiểm quyền bằng `ScorePolicy`; từ chối môn nhận xét; kiểm cột `seq` (TX tối đa theo `GradeCalculator::regularCount` và số tiết trong `subject_levels`, GK và CK chỉ 1 cột); ghi `score_audit_logs` (`created`, `updated`, `deleted`) trong cùng transaction; lưu lại cùng giá trị thì không ghi log; `ScoreEntryServiceTest` (11 test qua).
19. `e454124` `SaveScoreRequest` (`app/Http/Requests/Scores`): điểm từ 0 đến 10 (đọc từ `config/grading.php`), **tối đa 1 chữ số thập phân**, đổi dấu phẩy sang dấu chấm, thông báo lỗi tiếng Việt; `SaveScoreRequestTest` (9 test qua).
- `015c032` Cập nhật `TIEN_DO` và `BOI_CANH` sau phần phân quyền nhập điểm của Thẻ 2 (commit tài liệu, không tính vào số thứ tự).
20. `13ab1a9` Thêm quan hệ `Teacher::teachingAssignments` và `SemesterResolver` (chọn học kỳ mặc định theo ngày, chỉ trong năm học hiện tại của trường, bỏ qua học kỳ ngoài danh sách); `SemesterResolverTest` (8 test qua).
21. `12dd3a7` `TeachingAssignmentPolicy` (quyền mở trang nhập điểm theo phân công: đúng giáo viên, cùng trường, lớp thuộc năm học hiện tại; admin, học sinh, phụ huynh không mở được); `TeachingAssignmentPolicyTest` (5 test qua).
22. `86b9a70` `ScoreSheet` + `ScoreSheetService` (`app/Services/Scores`): dựng bảng nhập điểm theo lớp và môn (học sinh xếp theo mã, số cột TX theo số tiết, ô chưa có điểm là null, không lấy điểm học kỳ hoặc môn khác, từ chối khi học kỳ đã khóa, môn nhận xét, môn không có ở khối, học kỳ khác năm học của lớp); `ScoreSheetServiceTest` (8 test qua).
23. `1140dee` `TeacherScoreController` (`index`, `show`, `store`, `destroy`) và nhóm route `giao-vien/nhap-diem` trong `routes/web.php` (4 route `teacher.scores.*`).
- `2e5b121` Cập nhật `BOI_CANH` và `TIEN_DO` sau mốc 23 (commit tài liệu).
- `6776834` Thêm ngày giờ cập nhật và mã commit `1140dee` vào `BOI_CANH` và `TIEN_DO` (commit tài liệu).
24. `43b7e7f` Giao diện giáo viên và trang nhập điểm: `layouts/teacher.blade.php`, `teacher/scores/{index,sheet}.blade.php`, `public/css/teacher.css` (Bootstrap 5, mỗi ô điểm là một form nhỏ, không JavaScript); trang lỗi `errors/403.blade.php` có nút Về trang chủ và Đăng xuất; nút "Nhập điểm" ở trang chủ của giáo viên (`home.blade.php`). Người dùng đã chạy thật trên trình duyệt: danh sách lớp và bảng điểm hiện đúng, lưu và xóa điểm hoạt động. Bản đã commit là bản người dùng tự đổi giao diện sau khi AI viết.
25. `dad91d4` `TeacherScoreControllerTest` (`tests/Feature/Scores`): 30 test HTTP cho `index`, `show`, `store`, `destroy` (giáo viên đúng/khác phân công, vai trò khác, khách, chưa đổi mật khẩu, dấu phẩy, học kỳ khóa, điểm đã công bố, các ca 404, nhật ký xóa điểm). Test này chứng minh `can:view,assignment` tự tìm đúng `TeachingAssignmentPolicy`.

26. `d9a5bd6` Enum `ScoreAuditAction` (`created`, `updated`, `deleted`, `published`, `unpublished`); `ScoreEntryService` dùng enum thay hằng chuỗi (không đổi hành vi), sửa chú thích "1 chữ số"; `ScoreAuditActionTest` (3 test). Cột `score_audit_logs.action` (chuỗi 20) và `reason` đã có sẵn trong migration nên không cần migration.
27. `8658a05` `ScorePolicy::publish` (công bố theo lô) và `unpublish` (thu hồi từng ô); `ScorePolicyTest` thêm 11 test (tổng 21).
28. `203f2d6` `ScorePublishService` (`publishBatch` theo lô, `unpublish` có lý do 5 đến 255 ký tự; ghi `score_audit_logs`, khóa dòng học kỳ trước); `ScorePublishServiceTest` (15 test, gồm trọn quy trình công bố, thu hồi, sửa, công bố lại).
29. `d6c3cf5` Giáo viên công bố và thu hồi qua HTTP: `PublishScoresRequest`, `UnpublishScoreRequest`, 3 route (`teacher.scores.publish`, `.unpublish.form`, `.unpublish`), 3 action trong `TeacherScoreController`, `ScoreSheet::draftCount()`, nút "Công bố N điểm nháp" và "Thu hồi" trong `sheet.blade.php`, view `teacher/scores/unpublish.blade.php`; `TeacherScorePublishTest` (25 test) và 1 test `draftCount` trong `ScoreSheetServiceTest`.
30. `3829cb7` `SemesterPolicy`, `SemesterLockService` (`lock`, `unlock` có lý do; ghi `activity_logs`), enum `ActivityAction`, `ScorePublishService::cleanReason` thành `public static`; 15 test mới (3 enum, 3 policy, 9 service). Không cần migration: dùng bảng `activity_logs` có sẵn thay cho cột `grades_locked_by` đã đề xuất lúc đầu (giữ được cả lịch sử khóa và mở nhiều lần).
31. `db363de` Trang admin khóa và mở khóa học kỳ: `Admin\SemesterController`, `UnlockSemesterRequest`, 3 route `admin.semesters.*`, `layouts/admin.blade.php`, `admin/semesters/index.blade.php`, nút "Khóa điểm học kỳ" ở `home.blade.php` cho admin; `AdminSemesterLockTest` (16 test).
- `dfec0cc` và `40d7b97` cập nhật `TIEN_DO` và `BOI_CANH` sau Thẻ 2 (commit tài liệu, không tính vào số thứ tự).
- `85a167e` và `ea82806` cập nhật `TIEN_DO` và `BOI_CANH`; `ea82806` thêm `docs/tao-code-tham-khao.ps1` (commit tài liệu và script, không tính vào số thứ tự).
32. `a053df6` Thẻ 4 bước 1: `StudentReportService`, `SemesterReport`, `SubjectAverage` (`app/Services/Dashboard`) tính ĐTB từng môn và ĐTB chung theo học kỳ từ điểm đã công bố, qua `GradeCalculator` (chính thức khi đủ cột, ngược lại tạm tính có cờ); `StudentReportServiceTest` (9 test qua).

Toàn bộ bộ test: **220 test qua (628 assertion)**, đã chạy thật ngày 16/11/2026 sau commit `db363de`. Sau Thẻ 4 bước 1 mới chạy riêng `StudentReportServiceTest` (9 test qua, 21 assertion, 20/11/2026); chưa chạy lại toàn bộ (dự kiến 229 test).

## Thẻ 1 - Đăng nhập và phân quyền: XONG (commit 8 đến 15)
Đăng nhập, buộc đổi mật khẩu lần đầu, phân quyền hai lớp (vai trò + từng hồ sơ), trang Tổng quan có bảo vệ. Admin chưa có trang riêng, đăng nhập xong vẫn ở trang chủ tạm.

## Thẻ 2 - Nhập điểm của giáo viên: XONG (commit 16 đến 25)
Đã xong quyền, nghiệp vụ, controller, route, giao diện và test HTTP. Giáo viên đăng nhập, bấm "Nhập điểm" ở trang chủ, chọn lớp và môn, chọn học kỳ, nhập hoặc xóa điểm nháp từng ô; điểm đã công bố, học kỳ đã khóa và môn nhận xét chỉ xem được.
Giao diện giáo viên chưa có chế độ tối; người dùng sẽ làm lại giao diện một lần sau khi xong chức năng (xem "Lưu ý còn mở").

## Thẻ 3 - Công bố điểm và khóa học kỳ: XONG (commit 26 đến 31)
Giáo viên công bố điểm nháp theo lô (một lớp, một môn, một học kỳ) và thu hồi từng ô (bắt buộc có lý do); admin khóa và mở khóa học kỳ (mở khóa bắt buộc có lý do). Thiết kế do AI tự quyết theo quyền được giao, chưa được giáo viên hay nhà trường duyệt:
- Ai nhập điểm thì người đó công bố và thu hồi. Không ai sửa trực tiếp điểm đã công bố: phải thu hồi (có lý do), sửa, công bố lại. Admin không nhập, sửa hay công bố điểm.
- Học kỳ đã khóa thì không ai (kể cả admin) nhập, sửa, xóa, công bố hay thu hồi điểm; muốn sửa phải mở khóa. Khóa không tự công bố điểm nháp (trang admin hiện số ô nháp còn lại).
- Nhật ký: `score_audit_logs` (`published`, `unpublished` kèm `reason`) cho điểm; `activity_logs` (`semester.locked`, `semester.unlocked`) cho học kỳ. Chi tiết kỹ thuật ở `BOI_CANH.md` mục 4 và mục 6.
- Lưu ý cho Thẻ 4 trở đi: học sinh, phụ huynh, biểu đồ, thông báo, AI chỉ được đọc điểm bằng `->published()`; điểm bị thu hồi quay về nháp nên sẽ biến mất khỏi các trang đó.

## Thẻ 4 - Trang Tổng quan dùng số liệu thật: ĐANG LÀM (xong bước 1 trong 4)
Thiết kế do AI tự quyết theo quyền được giao, chưa được giáo viên hay nhà trường duyệt:
- Tách tính toán và trình bày: `StudentReportService` tính ĐTB môn và ĐTB chung theo từng học kỳ (chỉ `Score::published()`, chỉ môn tính điểm, qua `GradeCalculator`); `DashboardService` (bước 2) xếp kết quả thành dữ liệu cho view.
- ĐTB môn chính thức khi đủ cột TX, GK, CK; ngược lại tạm tính (có cờ `provisional`). ĐTB chung qua `overallAverage`, tạm tính nếu có môn tạm tính.
- Kỳ hiển thị mặc định: học kỳ mới nhất học sinh có điểm đã công bố; chọn kỳ khác bằng `?semester=ID` (ngoài danh sách thì bỏ qua, dùng mặc định). "So với học kỳ trước" là kỳ liền trước trong danh sách kỳ có điểm. Bộ lọc năm học và học kỳ là dãy liên kết, không cần JavaScript (dropdown đẹp để Thẻ 11).
- Khối chưa có dữ liệu thật (lịch học: Thẻ 7; cần quan tâm: Thẻ 5; mục tiêu và điểm tổ hợp: Thẻ 6; thông báo: Thẻ 7) hiện "Chưa có dữ liệu", không giữ số giả; bỏ đường mục tiêu trên biểu đồ và sửa JS để không lỗi khi thiếu mục tiêu.
- Layout học sinh lấy người dùng từ `auth()->user()`; Đăng xuất là form POST.

Các bước (mỗi bước một commit):
1. XONG `a053df6`: `StudentReportService` và test.
2. `DashboardService`, đổi `StudentDashboardController`, `student/dashboard.blade.php`, `student-dashboard.js` dùng dữ liệu thật, kèm test HTTP (xem lại `StudentAccessTest` và `DemoRouteRemovedTest` vì chạm route `student.dashboard`).
3. `layouts/student.blade.php` lấy người dùng thật và nút Đăng xuất form POST (cần xem `public/css/student.css`).
4. Xóa `DemoDashboardData`, dọn test, cập nhật tài liệu.

## Các thẻ nhiệm vụ sau (mỗi thẻ một cuộc chat riêng)
3. ~~Công bố điểm~~ **XONG** (xem Thẻ 3 ở trên).
4. **(đang làm, xong bước 1 trong 4; xem mục Thẻ 4)** Trang Tổng quan dùng số liệu thật (thay `DemoDashboardData` bằng `DashboardService`, dùng `GradeCalculator`); làm nút Đăng xuất thật trong `layouts/student.blade.php`.
5. Phân tích học tập và cảnh báo.
6. Mục tiêu học tập và điểm tổ hợp.
7. Thời khóa biểu, bài tập, thông báo (cần thêm dữ liệu mẫu).
8. Trợ lý AI (chỉ đọc điểm đã công bố; có công tắc bật/tắt).
9. Admin: nhập danh sách học sinh từ Excel/CSV (và trang riêng cho admin).
10. Triển khai chạy thật (máy chủ, HTTPS, CSDL riêng, sao lưu, `APP_DEBUG=false`).
11. **Làm lại giao diện một lần và thêm JavaScript hiệu ứng** (người dùng quyết định ngày 15/11/2026, làm sau khi xong chức năng): lưu ô điểm không tải lại trang, di chuyển ô bằng phím mũi tên, biểu đồ mượt, hiệu ứng hiện thẻ, chế độ tối cho giao diện giáo viên. Giữ: tắt hiệu ứng khi "giảm chuyển động", `aria-label` và bàn phím, trang vẫn dùng được khi JavaScript lỗi, thư viện nạp bằng CDN.

## Việc nên làm ngay khi chuyển sang tài khoản hoặc cuộc chat khác
Thêm 17 đường dẫn nhóm 6 (`BOI_CANH.md` mục 10, mục 53 đến 69) vào mảng `$files` trong `docs/tao-code-tham-khao.ps1` (dán nội dung file này cho AI nếu muốn AI sửa giúp), rồi chạy `powershell -ExecutionPolicy Bypass -File docs\tao-code-tham-khao.ps1` và tải lên `storage\app\CODE_THAM_KHAO.md` (thêm `-GonNhe` nếu quá lớn). Project knowledge chỉ cần ba file `BOI_CANH.md`, `TIEN_DO.md`, `CODE_THAM_KHAO.md`: xóa bản cũ cùng tên và các file code lẻ đã tải riêng để không bị trùng bản cũ. Kiểm tra trước khi dùng: dòng đầu `TIEN_DO.md` và `BOI_CANH.md` phải ghi 20/11/2026 và commit `a053df6` (hoặc mới hơn); `CODE_THAM_KHAO.md` phải có `StudentReportService.php`.

## Lưu ý còn mở
- (Thẻ 3) Người dùng chưa thử bằng mắt trên trình duyệt các nút Công bố, Thu hồi và trang admin khóa học kỳ (mới có test HTTP). Người dùng sẽ test tổng thể khi web xong; nếu thấy lỗi thì sửa theo báo cáo đó.
- (Thẻ 3) Bấm "Công bố" là công bố ngay, chưa có hộp xác nhận (cần JavaScript, thuộc đợt làm lại giao diện, mục 11).
- (Thẻ 3) `activity_logs.ip_address` đang để trống khi khóa, mở khóa (service không biết request); nếu cần thì truyền IP từ controller.
- (Thẻ 3) `ScoreEntryService::save` kiểm khóa học kỳ trên bản đã nạp sẵn, không khóa dòng học kỳ như `ScorePublishService` và `SemesterLockService`: nếu giáo viên lưu điểm đúng lúc admin bấm khóa thì có thể lọt một ô nháp. Xác suất rất thấp, ô đó vẫn chỉ là nháp; có thể sửa bằng cách khóa dòng học kỳ trong `save` và `delete`.
- (Thẻ 3) Khóa học kỳ không tự công bố: các ô nháp còn lại sẽ là nháp mãi (học sinh không thấy) cho đến khi mở khóa. Trang admin hiện số ô nháp để admin biết trước khi khóa.
- (Thẻ 3) Chưa có cách admin sửa điểm đã công bố trực tiếp (ví dụ giáo viên đã nghỉ việc): phải mở khóa rồi nhờ giáo viên được phân công thu hồi; cân nhắc sau.
- (Thẻ 3) Chưa thông báo cho học sinh và phụ huynh khi điểm bị thu hồi; thu hồi chỉ từng ô (chưa có thu hồi theo lô).
- (Thẻ 3) `ScoreAuditLog` chưa cast `action` sang enum; khi cần hiển thị nhật ký thì thêm cast và sửa các test đang so sánh chuỗi.
- (Thẻ 3) Admin chưa có trang tổng quan riêng; trang admin duy nhất là Khóa điểm học kỳ (`layouts/admin.blade.php` tối giản, dùng lại `teacher.css`). Chính sách công bố, thu hồi và khóa chưa được giáo viên hay nhà trường duyệt (`BOI_CANH.md` mục 7).
- Truy cập chéo trả 403 ở tầng `EnsureRole` và `can:` (lộ việc hồ sơ có tồn tại). Trong `TeacherScoreController`, `store` và `destroy` trả 404 khi `subject_id`, học kỳ, học sinh hoặc điểm không khớp phân công; riêng `show` với học kỳ ngoài danh sách thì **không** 404 mà dùng học kỳ mặc định (`SemesterResolver::pick`), chỉ 404 khi trường chưa có học kỳ. Có test cho từng trường hợp này. Cân nhắc thống nhất sang 404 hoặc 403 ở phần giáo viên; đây là quyết định thiết kế, chưa đổi.
- Nút "Nhập điểm" ở trang chủ giáo viên (`home.blade.php`) mới được người dùng kiểm bằng tay, chưa có test riêng (`HomeLinkTest` chỉ kiểm nút Tổng quan).
- Giao diện giáo viên: AI chưa đọc lại bản người dùng đã đổi; thanh cuộn dọc nhỏ lọt trong thẻ bảng (từng thấy ở bản đầu, AI đã đưa bản sửa CSS nhưng chưa xác nhận bản mới còn lỗi này không). Người dùng từng thử đưa giao diện cho AI khác (Gemini) sửa; AI tạo file `GIAO_DIEN_GIAO_VIEN_CHO_GEMINI.md` để làm việc đó (file này không nằm trong kho). Nếu nhận bản Gemini trả về, AI phải so với bản trong kho, kiểm tra không mất `@csrf`, không đổi tên trường form, không thêm JavaScript, không mất `aria-label`, rồi mới ghi vào ổ cứng.
- Tên giáo viên mẫu `GV001`: AI đã đưa lệnh đổi từ "Bùi Minh Long" thành "Nguyễn Trung Kiên" trong CSDL phát triển; chưa xác nhận đã chạy. `migrate:fresh --seed` sẽ đưa về như cũ nếu không sửa Seeder.
- `is_active` mới được kiểm ở lúc đăng nhập; chưa rõ tài khoản bị vô hiệu hóa giữa chừng có bị đá khỏi phiên đang mở hay không. Cần xem và có thể thêm vào middleware.
- `User::child()` là `hasOne`: mỗi phụ huynh chỉ lấy được một con ở trang chủ. Policy so theo từng bản ghi nên vẫn đúng; nếu có phụ huynh nhiều con thì đổi quan hệ và trang chọn con.
- `layouts/student.blade.php` vẫn lấy khối người dùng từ `$d['student']` (dữ liệu mẫu) và nút Đăng xuất là `#`, chưa phải form POST: Thẻ 4 đổi sang người dùng thật và làm nút Đăng xuất.
- Học sinh đã rời lớp (`class_students.left_at` có giá trị) hiện vẫn được giáo viên xem hồ sơ (`StudentPolicy`), nhập điểm (`ScorePolicy`, `ScoreEntryService`) và hiện trong bảng điểm (`ScoreSheetService`); chưa quyết định có loại ra hay không, và chưa có test cho ca này.
- `StudentPolicy::view` cho giáo viên chỉ xét năm học hiện tại (`is_current`); `ScorePolicy` xét theo năm học của học kỳ chứa điểm; `TeachingAssignmentPolicy` và `SemesterResolver` xét năm học hiện tại. Cần nhớ khi làm giao diện giáo viên xem điểm năm cũ.
- `ScoreSheetService::build` ném `InvalidArgumentException` nếu học kỳ khác năm học của lớp (sẽ thành lỗi 500 nếu controller lỡ truyền sai). Hiện không xảy ra vì học kỳ lấy từ `SemesterResolver` (năm học hiện tại) và `TeachingAssignmentPolicy` chỉ cho phân công của lớp năm học hiện tại.
- Dữ liệu mẫu (khoảng 51 nghìn điểm) có thể còn điểm 2 chữ số thập phân; chưa kiểm. Chỉ ảnh hưởng dữ liệu mẫu, không ảnh hưởng đường nhập điểm mới. `ScoreSeeder` nên sinh điểm 1 chữ số thập phân nếu muốn đúng quy chuẩn.
- Mọi code do AI viết chưa từng được AI chạy thử; chỉ tin kết quả người dùng đã chạy (bộ test 220 test qua ngày 16/11/2026 là kết quả người dùng chạy thật).
- Bài học: AI từng gửi gói zip ghi đè nhầm `app/Policies/StudentPolicy.php` và `routes/web.php` (làm từ bản tài liệu cũ), gây 3 test lỗi; đã khôi phục bằng `git restore`. Trước khi ghi đè file đã có, phải đọc bản hiện tại trên ổ cứng hoặc hỏi `git status`, và luôn dựa vào bản `BOI_CANH.md`, `TIEN_DO.md` mới nhất trong kho. Ngày 15/11/2026 cũng xảy ra tình huống tài liệu ghi "chưa có view" trong khi view đã có sẵn trên ổ cứng (chưa commit): luôn kiểm tra ổ cứng và `git status` trước khi viết lại file.
- Giao diện auth còn việc tinh chỉnh sau (đã hoãn): thanh cuộn dọc ở trang đổi mật khẩu khi cửa sổ thấp, độ đậm viền ô nhập (`--field-border` trong `auth.css`), kiểm tra thẻ đã nằm giữa màn hình chưa.
- Tài khoản mẫu còn cờ `must_change_password = true` sẽ bị buộc đổi mật khẩu khi đăng nhập (`HS001` trong CSDL phát triển hiện đang `false`); cân nhắc đặt cờ trong Seeder. Đổi mật khẩu mẫu thì `migrate:fresh --seed` sẽ đưa về như cũ.
- Các mục "chưa kiểm chứng" ở `BOI_CANH.md` mục 7 cần được xác nhận trước khi coi là chốt. Riêng quy tắc "điểm lấy 1 chữ số thập phân" mới được xác nhận qua tài liệu thứ cấp, chưa đối chiếu văn bản gốc của Thông tư 22.
- Khi tải file từ chat về, hai lần đặt nhầm nội dung vào sai file (một lần là file test bị chép đè lên file request, gây lỗi "Cannot declare class"); kiểm tra tên file và dòng `namespace` trước khi chạy test. Khi `git add` nhiều file, đặt tất cả đường dẫn trên cùng một dòng lệnh.
- (Thẻ 4) ĐTB chung chỉ tính các môn có điểm đã công bố; chưa biết học sinh phải học bao nhiêu môn (môn tự chọn theo từng học sinh chưa làm), nên khi mới có vài môn thì ĐTB chung chưa đủ ý nghĩa. Cờ `provisional` để giao diện nhắc điều này.
- (Thẻ 4) Học sinh không có lớp trong một năm học, hoặc môn chưa có số tiết ở khối đó, thì ĐTB môn luôn là tạm tính (không kiểm được số cột).
- (Thẻ 4) Trang `student.dashboard` vẫn dùng `DemoDashboardData` cho tới bước 2; chưa chạy lại toàn bộ bộ test sau bước 1.
- `git add` báo "CRLF will be replaced by LF" cho các file AI đưa (tạo trên Windows): chỉ là cảnh báo, không lỗi; chưa có `.gitattributes` hay cấu hình chuẩn hóa xuống dòng, cân nhắc sau.
- Bài học: trong test, mỗi lớp tạo cùng một năm học phải có tên khác nhau (ràng buộc duy nhất `academic_year_id` + `name`); số kỳ vọng AI tính tay có thể sai, nên khi test lỗi cần xem cả dữ liệu dựng trong test.
