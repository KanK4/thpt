# TIẾN ĐỘ DỰ ÁN

Cập nhật lần cuối: **lần 1 ngày 22/11/2026**, trạng thái kho sau commit `e0cffcd` (Thẻ 4 đã XONG; kế tiếp là Thẻ 5). Commit kế tiếp chỉ chứa hai file tài liệu này nên không tính. Nếu `git --no-pager log --oneline -5` có commit mới hơn `e0cffcd` mà không phải commit tài liệu hoặc script thì bản này đã cũ. **Nhịp cập nhật: viết lại `BOI_CANH.md` và `TIEN_DO.md` mỗi khi đã tạo hoặc sửa khoảng 5 file code** (tính cả file xóa), hoặc khi chat đã dài, hoặc khi Claude thấy sắp hết giới hạn: lúc đó Claude TỰ đề xuất. **Dòng đầu ghi "lần N ngày DD/MM/YYYY" (không ghi giờ, không hỏi giờ): cùng ngày với dòng đầu bản trước thì N tăng 1, ngày mới thì "lần 1" của ngày mới.** Sau đó commit và tải lại lên Project knowledge, kèm các file code đã đổi (hai danh sách (a) chưa sửa và (b) đã sửa hoặc mới ở `BOI_CANH.md` mục 10).

## Đã xong (kèm mã commit)
1. `fb36497` Tạo CSDL 33 bảng, `config/grading.php`, enum `Role`.
2. `39ed399` Khung giao diện học sinh bằng Blade, trang Tổng quan dùng dữ liệu mẫu (route tạm `/demo/tong-quan`).
3. `a1ddbae` Thay `User`, `UserFactory`, `DatabaseSeeder` mặc định; thêm `School`, `Student`, `Teacher`.
4. `1e3352b` Thêm 27 Model, 9 Enum, lệnh `dev:check-models`.
5. `3637c97` Seeder dữ liệu mẫu (450 học sinh, 30 giáo viên, 51.362 điểm).
6. `22a3785` `GradeCalculator` (số nguyên, 10 test), `ScoreSeeder` dùng `GradeCalculator`.
7. `a931e2e` CSDL test riêng `hoc_tap_thpt_test`, chốt chặn trong `tests/TestCase.php`, 3 test nền.
8. `e135861` Đăng nhập: `LoginService` + `LoginResult`, `LoginController`, `LoginRequest`, `config/security.php`, trang đăng nhập, trang chủ tạm `home`, `LoginTest` (11 test). Đưa `docs/BOI_CANH.md` và `docs/TIEN_DO.md` vào Git.
9. `ec46ebd` Xóa `tests/Feature/ExampleTest.php` mặc định.
10. `6743b2c` State `passwordChanged()` cho `UserFactory`.
11. `14ecba6` Buộc đổi mật khẩu lần đầu: `EnsurePasswordChanged`, `PasswordChangeController`, `PasswordChangeService`, `ChangePasswordRequest`, trang `auth/change-password`, `ForcePasswordChangeTest` (9 test).
12. `57701cd` Sửa giao diện auth (icon con mắt, viền focus, nút Đăng xuất outline, căn giữa thẻ).
13. `ed0c21c` Phân quyền hai lớp: `EnsureRole`, `StudentPolicy`, `StudentDashboardController`, route `student.dashboard`, `StudentAccessTest` (9 test).
14. `3ce495b` Trang chủ: `HomeController` truyền `$student`, nút Tổng quan trỏ route thật, `HomeLinkTest` (4 test).
15. `e091f30` Bỏ route tạm `/demo/tong-quan`; menu "Tổng quan" trỏ `student.dashboard`; `DemoRouteRemovedTest` (2 test).
16. `d342017` Mở `StudentPolicy::view` cho giáo viên (cùng trường; chủ nhiệm hoặc có phân công ở lớp của học sinh, trong năm học hiện tại); `TeacherStudentPolicyTest` (4 test).
17. `69d224f` `ScorePolicy` (`create`, `update`, `delete`); `ScorePolicyTest`.
18. `7da8f30` `ScoreEntryService` (tạo, sửa, xóa điểm; kiểm quyền; kiểm cột `seq`; ghi `score_audit_logs` cùng transaction); 11 test.
19. `e454124` `SaveScoreRequest` (0 đến 10, tối đa 1 chữ số thập phân, đổi dấu phẩy); 9 test.
- `015c032` cập nhật tài liệu (không tính số thứ tự).
20. `13ab1a9` `Teacher::teachingAssignments` và `SemesterResolver`; 8 test.
21. `12dd3a7` `TeachingAssignmentPolicy`; 5 test.
22. `86b9a70` `ScoreSheet` + `ScoreSheetService`; 8 test.
23. `1140dee` `TeacherScoreController` (`index`, `show`, `store`, `destroy`) và 4 route `teacher.scores.*`.
- `2e5b121`, `6776834` cập nhật tài liệu.
24. `43b7e7f` Giao diện giáo viên và trang nhập điểm (`layouts/teacher`, `teacher/scores/{index,sheet}`, `teacher.css`, `errors/403`, nút "Nhập điểm" ở trang chủ). Người dùng đã chạy thật trên trình duyệt. Bản đã commit là bản người dùng tự đổi giao diện.
25. `dad91d4` `TeacherScoreControllerTest` (30 test HTTP).
26. `d9a5bd6` Enum `ScoreAuditAction`; `ScoreAuditActionTest` (3 test).
27. `8658a05` `ScorePolicy::publish` và `unpublish`; `ScorePolicyTest` tổng 21 test.
28. `203f2d6` `ScorePublishService` (`publishBatch`, `unpublish` kèm lý do); 15 test.
29. `d6c3cf5` Công bố và thu hồi qua HTTP (`PublishScoresRequest`, `UnpublishScoreRequest`, 3 route, view `unpublish`, `ScoreSheet::draftCount()`); `TeacherScorePublishTest` (25 test).
30. `3829cb7` `SemesterPolicy`, `SemesterLockService`, enum `ActivityAction`; 15 test.
31. `db363de` Trang admin khóa và mở khóa học kỳ (`Admin\SemesterController`, `UnlockSemesterRequest`, 3 route, `layouts/admin`, `admin/semesters/index`); `AdminSemesterLockTest` (16 test).
- `dfec0cc`, `40d7b97`, `85a167e`, `ea82806` cập nhật tài liệu và script gộp (không tính số thứ tự).
32. `a053df6` Thẻ 4 bước 1: `StudentReportService`, `SemesterReport`, `SubjectAverage`; 9 test.
- `ddb2384`, `1da2915` cập nhật tài liệu và script.
33. `f9ae151` Thẻ 4 bước 2: `DashboardService`, `StudentDashboardController`, `student/dashboard.blade.php`, `student-dashboard.js` dùng số liệu thật; 13 test mới (7 + 6).
- `8d98377` cập nhật tài liệu sau bước 2.
34. `1c23c09` Thẻ 4 bước 3: `layouts/student.blade.php` lấy người dùng từ `auth()->user()`, nút Đăng xuất là form POST có `@csrf`; `student.css` thêm khối nút Đăng xuất ở cuối file; `StudentLayoutTest` (3 test); `StudentDashboardTest` sửa một dòng assert (đổi `Hoc sinh HS001` thành `HS001 · 12A2` vì góc phải nay hiện người đăng nhập). 4 file.
35. `e0cffcd` Thẻ 4 bước 4: xóa `app/Services/Dashboard/DemoDashboardData.php` (không còn nơi dùng).

Toàn bộ bộ test: **245 test qua (727 assertion)**, người dùng đã chạy thật ngày 22/11/2026 sau bước 4 (trước đó 242 test ngày 21/11/2026 sau `f9ae151`).

## Thẻ 1 - Đăng nhập và phân quyền: XONG (commit 8 đến 15)
Đăng nhập, buộc đổi mật khẩu lần đầu, phân quyền hai lớp, trang Tổng quan có bảo vệ. Admin chưa có trang riêng, đăng nhập xong vẫn ở trang chủ tạm.

**Khi chạy serve sẽ thấy:** đăng nhập bằng tài khoản mẫu, bị buộc đổi mật khẩu nếu còn cờ, vào trang chủ có nút theo vai trò; truy cập chéo hồ sơ thì thấy trang 403 có nút Về trang chủ và Đăng xuất.

## Thẻ 2 - Nhập điểm của giáo viên: XONG (commit 16 đến 25)
Giáo viên đăng nhập, bấm "Nhập điểm" ở trang chủ, chọn lớp và môn, chọn học kỳ, nhập hoặc xóa điểm nháp từng ô; điểm đã công bố, học kỳ đã khóa và môn nhận xét chỉ xem được. Giao diện giáo viên chưa có chế độ tối (làm lại ở Thẻ 11).

**Khi chạy serve sẽ thấy:** `GV001` → "Nhập điểm" → danh sách lớp/môn → bảng điểm; mỗi ô là một form nhỏ có nút Lưu và Xóa; lưu xong trang tải lại có thông báo.

## Thẻ 3 - Công bố điểm và khóa học kỳ: XONG (commit 26 đến 31)
Giáo viên công bố điểm nháp theo lô (một lớp, một môn, một học kỳ) và thu hồi từng ô (bắt buộc có lý do); admin khóa và mở khóa học kỳ (mở khóa bắt buộc có lý do). Thiết kế do AI tự quyết, chưa được giáo viên hay nhà trường duyệt:
- Ai nhập điểm thì người đó công bố và thu hồi. Không ai sửa trực tiếp điểm đã công bố: phải thu hồi (có lý do), sửa, công bố lại. Admin không nhập, sửa hay công bố điểm.
- Học kỳ đã khóa thì không ai (kể cả admin) nhập, sửa, xóa, công bố hay thu hồi điểm; muốn sửa phải mở khóa. Khóa không tự công bố điểm nháp (trang admin hiện số ô nháp còn lại).
- Nhật ký: `score_audit_logs` (`published`, `unpublished` kèm `reason`); `activity_logs` (`semester.locked`, `semester.unlocked`).
- Học sinh, phụ huynh, biểu đồ, thông báo, AI chỉ được đọc điểm bằng `->published()`; điểm bị thu hồi quay về nháp nên biến mất khỏi các trang đó.

**Khi chạy serve sẽ thấy:** ở bảng điểm có nút "Công bố N điểm nháp" và nút "Thu hồi" ở ô đã công bố (dẫn tới trang nhập lý do); admin vào "Khóa điểm học kỳ" thấy bảng học kỳ với nút Khóa hoặc ô lý do và nút Mở khóa. (Người dùng chưa xem bằng mắt phần này.)

## Thẻ 4 - Trang Tổng quan dùng số liệu thật: XONG (commit 32 đến 35)
Thiết kế do AI tự quyết, chưa được giáo viên hay nhà trường duyệt:
- Tách tính toán và trình bày: `StudentReportService` tính ĐTB môn và ĐTB chung theo học kỳ (chỉ `Score::published()`, chỉ môn tính điểm, qua `GradeCalculator`); `DashboardService` xếp thành dữ liệu cho view.
- ĐTB môn chính thức khi đủ cột TX, GK, CK; ngược lại tạm tính (cờ `provisional`, ghi "tạm tính" ở thẻ chỉ số và dấu `*` ở biểu đồ). ĐTB chung tạm tính nếu có môn tạm tính.
- Kỳ hiển thị mặc định: học kỳ mới nhất có điểm đã công bố; chọn kỳ khác bằng `?semester=ID` (ngoài danh sách thì dùng mặc định). "So với học kỳ trước" là kỳ liền trước trong danh sách kỳ có điểm. Bộ lọc năm học và học kỳ là dãy liên kết, không cần JavaScript. "Môn thấp nhất" chỉ hiện khi kỳ đó từ 2 môn.
- Khối chưa có dữ liệu thật (lịch học: Thẻ 7; cần quan tâm: Thẻ 5; mục tiêu và điểm tổ hợp: Thẻ 6; thông báo: Thẻ 7) hiện "Chưa có dữ liệu", không giữ số giả; đường mục tiêu trên biểu đồ đã bỏ (`goal` null).
- Layout học sinh: khối người dùng ở góc phải là **người đăng nhập** (`auth()->user()->full_name`). Học sinh thấy "mã · lớp" của mình; phụ huynh (và admin) thấy tên mình kèm "Xem: tên học sinh". Đăng xuất là form POST có CSRF, `student.css` chỉ được thêm khối nút ở cuối file.
- Đã xóa `DemoDashboardData` (không còn dùng).

**Khi chạy serve sẽ thấy:** đăng nhập `HS001` (sau khi đổi mật khẩu) → "Xem trang Tổng quan" → trang dùng điểm đã công bố thật (không còn "Nguyễn Văn A" cứng): ba thẻ chỉ số, biểu đồ xu hướng, hai dãy liên kết năm học/học kỳ, góc phải hiện tên mình và "HS001 · lớp". Đăng nhập `PH001` thấy cùng số liệu của con, góc phải hiện tên phụ huynh kèm "Xem: tên con". Bấm "Đăng xuất" ở menu trái là thoát thật. Nếu học sinh chưa có điểm đã công bố thì các khối hiện "Chưa có dữ liệu" (dữ liệu mẫu có điểm nháp lẫn đã công bố, nên cần công bố điểm trước bằng tài khoản giáo viên để thấy số). **Người dùng chưa xem bằng mắt trên trình duyệt** (biểu đồ Chart.js, liên kết lọc, nút Đăng xuất ở ba cỡ màn hình).

## Các thẻ nhiệm vụ sau (mỗi thẻ một cuộc chat riêng)
5. **Kế tiếp:** Phân tích học tập và cảnh báo (khối "Cần quan tâm" ở Tổng quan, trang Phân tích; ngưỡng đọc từ `config/grading.analysis`, giá trị tạm chờ giáo viên duyệt; chỉ dùng điểm đã công bố).
6. Mục tiêu học tập và điểm tổ hợp.
7. Thời khóa biểu, bài tập, thông báo (cần thêm dữ liệu mẫu; thay `notifications` luôn 0).
8. Trợ lý AI (chỉ đọc điểm đã công bố; có công tắc bật/tắt).
9. Admin: nhập danh sách học sinh từ Excel/CSV (và trang riêng cho admin).
10. Triển khai chạy thật (máy chủ, HTTPS, CSDL riêng, sao lưu, `APP_DEBUG=false`).
11. **Làm lại giao diện một lần và thêm JavaScript hiệu ứng** (người dùng quyết định 15/11/2026): lưu ô điểm không tải lại trang, di chuyển ô bằng phím mũi tên, biểu đồ mượt, hiệu ứng hiện thẻ, chế độ tối cho giao diện giáo viên, dropdown đẹp cho bộ lọc Tổng quan. Giữ: tắt hiệu ứng khi "giảm chuyển động", `aria-label` và bàn phím, trang dùng được khi JavaScript lỗi, thư viện nạp bằng CDN.

## Việc nên làm ngay khi chuyển sang tài khoản hoặc cuộc chat khác
1. Commit hai file tài liệu này (`docs/BOI_CANH.md`, `docs/TIEN_DO.md`).
2. Sửa mảng `$files` trong `docs/tao-code-tham-khao.ps1`: BỎ `app/Services/Dashboard/DemoDashboardData.php`; THÊM `tests/Feature/Dashboard/StudentLayoutTest.php` và `public/css/student.css`; kiểm có `app/Services/Dashboard/DashboardService.php`, `tests/Feature/Dashboard/DashboardServiceTest.php`, `tests/Feature/Dashboard/StudentDashboardTest.php`. Rồi chạy `powershell -ExecutionPolicy Bypass -File docs\tao-code-tham-khao.ps1` (thêm `-GonNhe` nếu quá lớn) và tải lên `storage\app\CODE_THAM_KHAO.md`. Nên chạy sau khi đã commit tài liệu.
3. Project knowledge chỉ cần ba file `BOI_CANH.md`, `TIEN_DO.md`, `CODE_THAM_KHAO.md`: xóa bản cũ cùng tên và các file code lẻ đã tải riêng (như `DemoDashboardData.php`, các bản lẻ của `web.php`, `student.css`...) để không trùng bản cũ.
4. Kiểm tra trước khi dùng: dòng đầu `TIEN_DO.md` và `BOI_CANH.md` phải ghi "lần 1 ngày 22/11/2026" (hoặc mới hơn) và commit `e0cffcd` (hoặc mới hơn); `CODE_THAM_KHAO.md` phải có `StudentLayoutTest.php` và không có `DemoDashboardData.php`.

## Lưu ý còn mở
- (Thẻ 3) Người dùng chưa thử bằng mắt các nút Công bố, Thu hồi và trang admin khóa học kỳ (mới có test HTTP). Người dùng sẽ test tổng thể khi web xong.
- (Thẻ 3) Bấm "Công bố" là công bố ngay, chưa có hộp xác nhận (cần JavaScript, Thẻ 11).
- (Thẻ 3) `activity_logs.ip_address` đang để trống khi khóa, mở khóa.
- (Thẻ 3) `ScoreEntryService::save` kiểm khóa học kỳ trên bản đã nạp sẵn, không khóa dòng học kỳ: nếu giáo viên lưu đúng lúc admin bấm khóa có thể lọt một ô nháp (xác suất rất thấp).
- (Thẻ 3) Khóa học kỳ không tự công bố: các ô nháp còn lại là nháp mãi cho đến khi mở khóa.
- (Thẻ 3) Chưa có cách admin sửa điểm đã công bố trực tiếp (giáo viên nghỉ việc): phải mở khóa rồi nhờ giáo viên được phân công thu hồi.
- (Thẻ 3) Chưa thông báo cho học sinh và phụ huynh khi điểm bị thu hồi; thu hồi chỉ từng ô.
- (Thẻ 3) `ScoreAuditLog` chưa cast `action` sang enum.
- (Thẻ 3) Admin chưa có trang tổng quan riêng; chính sách công bố, thu hồi, khóa chưa được giáo viên hay nhà trường duyệt.
- Truy cập chéo trả 403 ở `EnsureRole` và `can:` (lộ việc hồ sơ có tồn tại). Trong `TeacherScoreController`, `store` và `destroy` trả 404 khi dữ liệu không khớp phân công; riêng `show` với học kỳ ngoài danh sách thì dùng học kỳ mặc định. Chưa thống nhất 404 hay 403.
- Nút "Nhập điểm" ở trang chủ giáo viên mới được kiểm bằng tay, chưa có test riêng.
- Giao diện giáo viên: AI chưa đọc lại bản người dùng đã đổi; từng thấy thanh cuộn dọc nhỏ lọt trong thẻ bảng. Từng đưa giao diện cho AI khác (Gemini) sửa; nếu nhận bản trả về phải so với kho, kiểm không mất `@csrf`, không đổi tên trường form, không thêm JavaScript, không mất `aria-label`.
- Tên giáo viên mẫu `GV001`: đã đưa lệnh đổi thành "Nguyễn Trung Kiên"; chưa xác nhận đã chạy; `migrate:fresh --seed` đưa về như cũ.
- `is_active` mới kiểm lúc đăng nhập; chưa rõ tài khoản bị vô hiệu hóa giữa chừng có bị đá khỏi phiên đang mở không.
- `User::child()` là `hasOne`: mỗi phụ huynh chỉ lấy được một con ở trang chủ; nếu có phụ huynh nhiều con thì đổi quan hệ và thêm trang chọn con.
- Học sinh đã rời lớp (`class_students.left_at`) vẫn được giáo viên xem, nhập điểm và hiện trong bảng điểm; chưa quyết định loại ra, chưa có test.
- `StudentPolicy::view` cho giáo viên chỉ xét năm học hiện tại; `ScorePolicy` xét theo năm học của học kỳ; `TeachingAssignmentPolicy` và `SemesterResolver` xét năm học hiện tại.
- `ScoreSheetService::build` ném `InvalidArgumentException` nếu học kỳ khác năm học của lớp (hiện không xảy ra).
- Dữ liệu mẫu có thể còn điểm 2 chữ số thập phân; `ScoreSeeder` nên sinh 1 chữ số nếu muốn đúng quy chuẩn.
- Mọi code do AI viết chưa từng được AI chạy thử; chỉ tin kết quả người dùng đã chạy (245 test qua ngày 22/11/2026 là kết quả người dùng chạy thật).
- Bài học: AI từng gửi gói zip ghi đè nhầm `StudentPolicy.php` và `routes/web.php` (làm từ bản tài liệu cũ); luôn đọc bản trên ổ cứng hoặc `git status` trước khi ghi đè. Ngày 15/11/2026 từng có view tồn tại trên ổ cứng (chưa commit) trong khi tài liệu ghi chưa có.
- Giao diện auth còn việc tinh chỉnh sau (đã hoãn): thanh cuộn dọc ở trang đổi mật khẩu khi cửa sổ thấp, độ đậm viền ô nhập, kiểm thẻ đã nằm giữa màn hình chưa.
- Tài khoản mẫu còn cờ `must_change_password = true` sẽ bị buộc đổi mật khẩu khi đăng nhập (`HS001` trong CSDL phát triển hiện đang `false`); cân nhắc đặt cờ trong Seeder.
- Các mục "chưa kiểm chứng" ở `BOI_CANH.md` mục 7 cần được xác nhận; riêng quy tắc làm tròn và "điểm lấy 1 chữ số thập phân" chưa đối chiếu văn bản gốc Thông tư 22.
- Khi tải file từ chat về, từng đặt nhầm nội dung vào sai file (gây lỗi "Cannot declare class"); kiểm tên file và dòng `namespace`. Khi `git add` nhiều file, đặt tất cả đường dẫn trên một dòng; từng gõ lẫn dòng khi chép nhiều lệnh trong một khung, nên từ nay mỗi lệnh một khung.
- (Thẻ 4) ĐTB chung chỉ tính các môn có điểm đã công bố; chưa biết học sinh phải học bao nhiêu môn (môn tự chọn theo từng học sinh chưa làm), nên khi mới có vài môn thì ĐTB chung chưa đủ ý nghĩa.
- (Thẻ 4) Học sinh không có lớp trong một năm học, hoặc môn chưa có số tiết ở khối đó, thì ĐTB môn luôn là tạm tính.
- (Thẻ 4) Trang Tổng quan và layout mới có test HTTP; **người dùng chưa xem bằng mắt** (biểu đồ Chart.js, hàm `draw()`, hai dãy liên kết lọc, vị trí nút Đăng xuất ở ba cỡ màn hình; test không chạy JavaScript hay CSS). Bộ lọc dùng lại `.filters` và `.btn` của `student.css`, có thể chưa đẹp; không trau chuốt vì giao diện sẽ làm lại (Thẻ 11).
- (Thẻ 4) `DashboardService` lấy lớp từ `class_students` của năm học chứa kỳ đang xem; nếu có nhiều dòng lớp trong cùng năm học thì lấy dòng đầu (chưa có test).
- (Thẻ 4) Liên kết `.me` ở góc phải vẫn `href="#"` (trang Cá nhân chưa làm). Nhãn nút ở trang chủ vẫn ghi "Xem trang Tổng quan (dữ liệu mẫu)" dù đã dùng số thật: sửa nhãn khi làm giao diện (Thẻ 11) hoặc sớm hơn nếu người dùng muốn.
- (Thẻ 4) Test cũ đòi tên học sinh ở góc phải đã được sửa; test `StudentLayoutTest` kiểm HTML bằng chuỗi và regex nên nhạy với việc đổi HTML (ví dụ thuộc tính `aria-hidden="true">TS</span>`); khi làm lại giao diện ở Thẻ 11 phải sửa test cho khớp.
- `git add` báo "CRLF will be replaced by LF" cho file tạo trên Windows: chỉ là cảnh báo; chưa có `.gitattributes`, cân nhắc sau.
- `git status` còn file lạ chưa theo dõi (`app/Policies/hoc-tap-thpt - Shortcut.lnk`, các file ghi nhớ trong `docs/` như `BOI_CANH1.md`): bỏ qua, không `git add .`; cân nhắc xóa file `.lnk` hoặc thêm vào `.gitignore`.
- Bài học: trong test, mỗi lớp tạo cùng một năm học phải có tên khác nhau; số kỳ vọng AI tính tay có thể sai; khi đổi thiết kế hiển thị phải rà các test cũ còn khẳng định hành vi cũ.
