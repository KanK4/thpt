# TIẾN ĐỘ DỰ ÁN

Cập nhật lần cuối: **15/11/2026 lúc 11:03 (giờ Việt Nam)**, trạng thái kho sau commit `2e5b121` (giữa Thẻ 2, sắp làm bước 3). Nếu `git --no-pager log --oneline -3` đã có commit mới hơn `2e5b121` thì bản này đã cũ. Mỗi lần viết lại, Claude phải BÁO TRƯỚC để người dùng cho biết giờ Việt Nam, rồi ghi ngày giờ và mã commit gần nhất vào dòng này. Cập nhật file này khi xong một đợt việc (khoảng 4 đến 5 commit), khi cuộc chat đã dài (hỏi đáp nhiều) hoặc khi Claude thấy sắp hết giới hạn: lúc đó Claude TỰ đề xuất viết lại `BOI_CANH.md` và `TIEN_DO.md`, không cần người dùng nhắc. Sau đó commit và tải lại lên kho kiến thức của dự án Claude, kèm các file code đã đổi (xem danh sách ở `BOI_CANH.md` mục 10).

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

23. `1140dee` `TeacherScoreController` (`index`, `show`, `store`, `destroy`) và nhóm route `giao-vien/nhap-diem` trong `routes/web.php` (4 route `teacher.scores.*`, đã thấy đủ trong `php artisan route:list --name=teacher`). Chưa có view, chưa có test HTTP.
- `2e5b121` Cập nhật `BOI_CANH` và `TIEN_DO` sau mốc 23 (commit tài liệu, không tính vào số thứ tự).

Toàn bộ bộ test: **104 test qua (245 assertion)**, đã chạy thật ngày 13/11/2026. Từ đó đến nay chưa thêm test nào.

(Thứ tự mốc 20 và 21 ở bản trước ghi ngược so với log; đã sửa theo `git log` ngày 15/11/2026.)

## Thẻ 1 - Đăng nhập và phân quyền: XONG (commit 8 đến 15)
Đăng nhập, buộc đổi mật khẩu lần đầu, phân quyền hai lớp (vai trò + từng hồ sơ), trang Tổng quan có bảo vệ. Admin và giáo viên chưa có trang riêng, đăng nhập xong vẫn ở trang chủ tạm.

## Thẻ 2 - Nhập điểm của giáo viên: ĐANG LÀM (commit 16 đến 23 đã xong; bước 1 và 2 đã commit nhưng chưa có view và chưa có test HTTP)
Đã xong phần quyền và nghiệp vụ (Policy, Service, FormRequest, chọn học kỳ, dựng bảng điểm; đều có test).

**Đã viết và commit ngày 15/11/2026 (`1140dee`); chưa chạy HTTP, chưa có test cho phần này:**
- Bước 1: `app/Http/Controllers/TeacherScoreController.php` (`index`, `show`, `store`, `destroy`; mô tả chi tiết ở `BOI_CANH.md` mục 6).
- Bước 2: `routes/web.php` có nhóm `giao-vien/nhap-diem` (4 route `teacher.scores.*`). Đã chạy `php artisan route:list --name=teacher` và thấy đủ 4 route đúng tên, đúng controller. Điều này chưa chứng minh `can:view,assignment` hoạt động hay controller chạy được.
- Bước 1 và 2 cùng nằm trong commit `1140dee`.

**Còn lại, mỗi bước một commit:**
3. Layout giáo viên và hai view `teacher.scores.index`, `teacher.scores.sheet` bằng Bootstrap 5 (cùng bảng màu và font của dự án): mỗi ô điểm là một form nhỏ, không JavaScript; điểm hiển thị bằng dấu phẩy; có nút xóa cho điểm nháp; hiển thị `status` flash và lỗi; chọn học kỳ; học kỳ khóa hoặc môn nhận xét thì chỉ xem; Đăng xuất là form POST.
4. Nút vào trang nhập điểm ở trang chủ của giáo viên (sửa `home.blade.php`, `HomeController` nếu cần).
5. Test HTTP cho controller và route (mẫu dựng dữ liệu: `ScoreSheetServiceTest`): giáo viên đúng phân công mở được, giáo viên khác bị 403, học sinh, phụ huynh, admin bị 403, lưu và xóa điểm qua HTTP, `subject_id` sai thì 404, học sinh ngoài lớp thì 404, học kỳ ngoài danh sách thì 404, học kỳ đã khóa thì 403, dấu phẩy được chấp nhận. Test này cũng kiểm chứng việc `can:view,assignment` tự tìm đúng `TeachingAssignmentPolicy`.

## Các thẻ nhiệm vụ sau (mỗi thẻ một cuộc chat riêng)
3. Công bố điểm (nháp sang đã công bố, ghi `score_audit_logs`, khóa điểm theo học kỳ; quyết định ai được sửa điểm đã công bố và có cần lý do).
4. Trang Tổng quan dùng số liệu thật (thay `DemoDashboardData` bằng `DashboardService`, dùng `GradeCalculator`).
5. Phân tích học tập và cảnh báo.
6. Mục tiêu học tập và điểm tổ hợp.
7. Thời khóa biểu, bài tập, thông báo (cần thêm dữ liệu mẫu).
8. Trợ lý AI (chỉ đọc điểm đã công bố; có công tắc bật/tắt).
9. Admin: nhập danh sách học sinh từ Excel/CSV.
10. Triển khai chạy thật (máy chủ, HTTPS, CSDL riêng, sao lưu, `APP_DEBUG=false`).

## Việc nên làm ngay khi chuyển sang tài khoản hoặc cuộc chat khác
Tải lên Project knowledge các file ở `BOI_CANH.md` mục 10 (17 mục, chia ba nhóm), để AI đọc sẵn thay vì xin từng lượt. Nhóm 1 (cốt lõi của Thẻ 2) gồm: `routes/web.php`, `TeacherScoreController.php`, `ScoreEntryService.php`, `ScoreSheetService.php`, `ScoreSheet.php`, `SemesterResolver.php`, `ScorePolicy.php`, `TeachingAssignmentPolicy.php`, `StudentPolicy.php`, `SaveScoreRequest.php`, `EnsureRole.php`. Nhóm 2: các Model, Enum và `config/grading.php`. Nhóm 3: `guest.blade.php`, `home.blade.php`, `ScoreSheetServiceTest.php`, `UserFactory.php`. Sau mỗi đợt commit phải tải lại các file đã đổi (nhất là `routes/web.php`); nên gộp thành một file `CODE_THAM_KHAO.md` cho dễ thay. Kiểm tra trước khi dùng: mở `TIEN_DO.md` và `BOI_CANH.md` trong Project knowledge, dòng ngày giờ ở đầu phải ghi 15/11/2026 lúc 11:03 (hoặc mới hơn); `routes/web.php` trong đó phải có nhóm `giao-vien/nhap-diem`. Xóa bản cũ cùng tên trước khi tải bản mới.

## Lưu ý còn mở
- Truy cập chéo hiện trả 403 ở tầng `EnsureRole` và `can:` (lộ việc hồ sơ có tồn tại), còn `TeacherScoreController` trả 404 khi `subject_id`, học kỳ, học sinh hoặc điểm không khớp phân công. Cân nhắc thống nhất sang 404 ở phần giáo viên; đây là quyết định thiết kế, chưa đổi.
- `is_active` mới được kiểm ở lúc đăng nhập; chưa rõ tài khoản bị vô hiệu hóa giữa chừng có bị đá khỏi phiên đang mở hay không. Cần xem và có thể thêm vào middleware.
- `User::child()` là `hasOne`: mỗi phụ huynh chỉ lấy được một con ở trang chủ. Policy so theo từng bản ghi nên vẫn đúng; nếu có phụ huynh nhiều con thì đổi quan hệ và trang chọn con.
- `layouts/student.blade.php` vẫn lấy khối người dùng từ `$d['student']` (dữ liệu mẫu) và nút Đăng xuất là `#`, chưa phải form POST: Thẻ 4 đổi sang người dùng thật và làm nút Đăng xuất.
- Học sinh đã rời lớp (`class_students.left_at` có giá trị) hiện vẫn được giáo viên xem hồ sơ (`StudentPolicy`), nhập điểm (`ScorePolicy`, `ScoreEntryService`) và hiện trong bảng điểm (`ScoreSheetService`); chưa quyết định có loại ra hay không, và chưa có test cho ca này.
- `StudentPolicy::view` cho giáo viên chỉ xét năm học hiện tại (`is_current`); `ScorePolicy` xét theo năm học của học kỳ chứa điểm; `TeachingAssignmentPolicy` và `SemesterResolver` xét năm học hiện tại. Cần nhớ khi làm giao diện giáo viên xem điểm năm cũ.
- Tên hành động trong `score_audit_logs` (`created`, `updated`, `deleted`) đang là hằng chuỗi trong `ScoreEntryService`, chưa có enum; Thẻ 3 sẽ thêm `published`, `unpublished` nên cân nhắc tạo enum lúc đó.
- Chú thích trong `ScoreEntryService::save` còn ghi "tối đa 2 chữ số thập phân" trong khi `SaveScoreRequest` giờ chỉ cho 1 chữ số; chỉ là chú thích, nên sửa khi có dịp.
- `ScoreSheetService::build` ném `InvalidArgumentException` nếu học kỳ khác năm học của lớp (sẽ thành lỗi 500 nếu controller lỡ truyền sai). Hiện không xảy ra vì học kỳ lấy từ `SemesterResolver` (năm học hiện tại) và `TeachingAssignmentPolicy` chỉ cho phân công của lớp năm học hiện tại.
- Dữ liệu mẫu (khoảng 51 nghìn điểm) có thể còn điểm 2 chữ số thập phân; chưa kiểm. Chỉ ảnh hưởng dữ liệu mẫu, không ảnh hưởng đường nhập điểm mới. `ScoreSeeder` nên sinh điểm 1 chữ số thập phân nếu muốn đúng quy chuẩn.
- Mọi code do AI viết chưa từng được AI chạy thử; chỉ tin kết quả người dùng đã chạy. `TeacherScoreController` và route mới mới chỉ được xác nhận là route đã đăng ký, chưa chạy HTTP, và hiện mở các URL đó sẽ lỗi "View not found" vì chưa có view.
- Bài học: AI từng gửi gói zip ghi đè nhầm `app/Policies/StudentPolicy.php` và `routes/web.php` (làm từ bản tài liệu cũ), gây 3 test lỗi; đã khôi phục bằng `git restore`. Trước khi ghi đè file đã có, phải đọc bản hiện tại trên ổ cứng hoặc hỏi `git status`, và luôn dựa vào bản `BOI_CANH.md`, `TIEN_DO.md` mới nhất trong kho.
- Giao diện auth còn việc tinh chỉnh sau (đã hoãn): thanh cuộn dọc ở trang đổi mật khẩu khi cửa sổ thấp, độ đậm viền ô nhập (`--field-border` trong `auth.css`), kiểm tra thẻ đã nằm giữa màn hình chưa.
- Tài khoản mẫu còn cờ `must_change_password = true` sẽ bị buộc đổi mật khẩu khi đăng nhập (`HS001` trong CSDL phát triển hiện đang `false`); cân nhắc đặt cờ trong Seeder. Đổi mật khẩu mẫu thì `migrate:fresh --seed` sẽ đưa về như cũ.
- Các mục "chưa kiểm chứng" ở `BOI_CANH.md` mục 7 cần được xác nhận trước khi coi là chốt. Riêng quy tắc "điểm lấy 1 chữ số thập phân" mới được xác nhận qua tài liệu thứ cấp, chưa đối chiếu văn bản gốc của Thông tư 22.
- Khi tải file từ chat về, hai lần đặt nhầm nội dung vào sai file (một lần là file test bị chép đè lên file request, gây lỗi "Cannot declare class"); kiểm tra tên file và dòng `namespace` trước khi chạy test. Khi `git add` nhiều file, đặt tất cả đường dẫn trên cùng một dòng lệnh.
