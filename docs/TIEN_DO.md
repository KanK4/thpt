# TIẾN ĐỘ DỰ ÁN

Cập nhật lần cuối: **lần 13 ngày 29/11/2026**, trạng thái kho ở commit `<mã commit tài liệu này, lấy bằng git log>` (code mới nhất là commit "The 10b nhom 2b"; Thẻ 1 đến 9 XONG; Thẻ 10 XONG phần code và test, riêng lần chạy thật `php artisan db:backup` trên máy phát triển CHƯA thành công (xem mục Lưu ý còn mở); **Thẻ 10b XONG** (nhóm 1, 2a, 2b); 605 test qua, 1991 assertion). **Việc kế tiếp: sửa lỗi `db:backup` chạy thật (người dùng sẽ nhắc), sau đó Thẻ 11 (làm lại giao diện).** Nếu `git status --short` không sạch hoặc `git --no-pager log --oneline -5` có commit mới hơn thì bản này đã cũ.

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

* `015c032` cập nhật tài liệu (không tính số thứ tự).

20. `13ab1a9` `Teacher::teachingAssignments` và `SemesterResolver`; 8 test.

21. `12dd3a7` `TeachingAssignmentPolicy`; 5 test.

22. `86b9a70` `ScoreSheet` + `ScoreSheetService`; 8 test.

23. `1140dee` `TeacherScoreController` (`index`, `show`, `store`, `destroy`) và 4 route `teacher.scores.*`.

* `2e5b121`, `6776834` cập nhật tài liệu.

24. `43b7e7f` Giao diện giáo viên và trang nhập điểm (`layouts/teacher`, `teacher/scores/{index,sheet}`, `teacher.css`, `errors/403`, nút "Nhập điểm" ở trang chủ). Người dùng đã chạy thật trên trình duyệt. Bản đã commit là bản người dùng tự đổi giao diện.

25. `dad91d4` `TeacherScoreControllerTest` (30 test HTTP).

26. `d9a5bd6` Enum `ScoreAuditAction`; `ScoreAuditActionTest` (3 test).

27. `8658a05` `ScorePolicy::publish` và `unpublish`; `ScorePolicyTest` tổng 21 test.

28. `203f2d6` `ScorePublishService` (`publishBatch`, `unpublish` kèm lý do); 15 test.

29. `d6c3cf5` Công bố và thu hồi qua HTTP (`PublishScoresRequest`, `UnpublishScoreRequest`, 3 route, view `unpublish`, `ScoreSheet::draftCount()`); `TeacherScorePublishTest` (25 test).

30. `3829cb7` `SemesterPolicy`, `SemesterLockService`, enum `ActivityAction`; 15 test.

31. `db363de` Trang admin khóa và mở khóa học kỳ (`Admin\SemesterController`, `UnlockSemesterRequest`, 3 route, `layouts/admin`, `admin/semesters/index`); `AdminSemesterLockTest` (16 test).

* `dfec0cc`, `40d7b97`, `85a167e`, `ea82806` cập nhật tài liệu và script gộp (không tính số thứ tự).

32. `a053df6` Thẻ 4 bước 1: `StudentReportService`, `SemesterReport`, `SubjectAverage`; 9 test.

* `ddb2384`, `1da2915` cập nhật tài liệu và script.

33. `f9ae151` Thẻ 4 bước 2: `DashboardService`, `StudentDashboardController`, `student/dashboard.blade.php`, `student-dashboard.js` dùng số liệu thật; 13 test mới (7 + 6).

* `8d98377` cập nhật tài liệu sau bước 2.

34. `1c23c09` Thẻ 4 bước 3: `layouts/student.blade.php` lấy người dùng từ `auth()->user()`, nút Đăng xuất là form POST có `@csrf`; `student.css` thêm khối nút Đăng xuất ở cuối file; `StudentLayoutTest` (3 test); `StudentDashboardTest` sửa một dòng assert. 4 file.

35. `e0cffcd` Thẻ 4 bước 4: xóa `app/Services/Dashboard/DemoDashboardData.php` (không còn nơi dùng).

* `857d621` cập nhật tài liệu và script sau Thẻ 4 (không tính số thứ tự).

36. `913df98` Thẻ 5 bước 1: enum `InsightKind`, `Insight`, `InsightDetector` (lớp thuần phát hiện môn cần quan tâm từ `SemesterReport`), `InsightDetectorTest` (10 test). 4 file mới.

* `16c6b06` cập nhật tài liệu sau Thẻ 5 bước 1 (không tính số thứ tự).

37. `247c273` Thẻ 5 bước 2: `DashboardService` thêm khóa `alerts` (dùng `InsightDetector`), khối "Cần quan tâm" ở `student/dashboard.blade.php`, `.a-bad` ở cuối `student.css`, thêm test vào `DashboardServiceTest` và `StudentDashboardTest` (4 test mới). 5 file.

* `bba8e82` cập nhật tài liệu lần 3 sau Thẻ 5 bước 2 (không tính số thứ tự).

38. `9c5698d` Thẻ 5 bước 3: trang Phân tích riêng: `StudentAnalysisController`, view `student/analysis.blade.php`, route `student.analysis` trong `routes/web.php`, mục menu "Phân tích" trong `layouts/student.blade.php`, `StudentAnalysisTest` (9 test). 5 file (3 mới, 2 sửa).

* `199059d` cập nhật tài liệu lần 4 và script (không tính số thứ tự).

39. `c288ae5` Thẻ 6 nhóm 1: `GoalProgress`, `GoalProgressService` (tiến độ mục tiêu học kỳ), `GoalProgressServiceTest` (7 test). 3 file mới.

40. `6fa6b9c` Thẻ 6 nhóm 2: `CombinationResult`, `CombinationScoreService` (điểm tổ hợp tham khảo), `CombinationScoreServiceTest` (10 test). 3 file mới.

41. `75b7a66` Thẻ 6 nhóm 3: `DashboardService` thêm khóa `goals` và `combinations` (hai service Thẻ 6 nhận qua constructor, mặc định null), `trend['goal']` lấy từ mục tiêu ĐTB chung của kỳ đang xem; view Tổng quan hiện khối "Mục tiêu học kỳ" (thanh tiến độ) và "Điểm tổ hợp tham khảo"; `student-dashboard.js` tính trục dưới theo cả mục tiêu và sửa nhãn tooltip; 9 test mới (6 + 3). 5 file sửa.

42. (commit "The 6 nhom 4a") Thẻ 6 nhóm 4 bước 4a: `config/grading.php` thêm mục `goals` (`min` "1.0", `max` "10.0", `max_combinations` 3); `StudentPolicy::manage` (chỉ chính học sinh); `GoalService` (`save`, `delete`); `CombinationChoiceService` (`save`, `remove`); `GoalServiceTest` (12 test); `CombinationChoiceServiceTest` (7 test). 6 file (4 mới, 2 sửa). Chưa có route hay giao diện.

* `1ab60f6` cập nhật tài liệu lần 7 (không tính số thứ tự).

43. `db83830` Thẻ 6 nhóm 4 bước 4b: `SaveGoalRequest`, `StudentGoalController` (`index`, `store`, `destroy`), view `student/goals.blade.php`, 3 route (`student.goals`, `student.goals.store`, `student.goals.destroy`) trong `routes/web.php`, mục menu "Mục tiêu" trỏ route thật trong `layouts/student.blade.php`, `StudentGoalTest` (15 test). 6 file (4 mới, 2 sửa).

* `144e9e5` cập nhật tài liệu lần 8 (không tính số thứ tự).

44. (commit "The 6 nhom 4c") Thẻ 6 nhóm 4 bước 4c: `SaveCombinationRequest`, `StudentCombinationController` (`index`, `store`, `destroy`), view `student/combinations.blade.php`, 3 route (`student.combinations`, `student.combinations.store`, `student.combinations.destroy`) trong `routes/web.php`, mục menu "Tổ hợp xét tuyển" trỏ route thật trong `layouts/student.blade.php`, `StudentCombinationTest` (15 test). 6 file (4 mới, 2 sửa).

45. (commit "The 6 nhom 4d") Thẻ 6 nhóm 4 bước 4d: `GoalSeeder` (mới), `DatabaseSeeder` gọi thêm `GoalSeeder`. 2 file. Người dùng đã chạy `db:seed --class=GoalSeeder` không báo lỗi; toàn bộ 343 test vẫn qua (1017 assertion).

46. `1031efe` Thẻ 6b nhóm 1: bỏ bắt buộc đổi mật khẩu. Xóa `app/Http/Middleware/EnsurePasswordChanged.php` và gỡ khỏi `routes/web.php` (các route đăng nhập xong nay nằm thẳng trong nhóm `auth`); `UserFactory` mặc định `must_change_password = false`; `PeopleSeeder` bỏ tham số `$mustChange` (mọi tài khoản mẫu đặt cờ false); `ForcePasswordChangeTest` đổi tên và viết lại thành `PasswordChangeTest` (10 test); xóa test "chưa đổi mật khẩu bị chuyển sang trang đổi mật khẩu" ở `StudentAccessTest` và `TeacherScoreControllerTest`. 7 file (1 xóa, 1 đổi tên, 5 sửa). Người dùng đã đặt cờ false cho CSDL phát triển bằng tinker; 342 test qua.

* `7523c13` CSS form, danh sách, bộ lọc cho trang Phân tích, Mục tiêu, Tổ hợp (không tính số thứ tự).

47. (commit "The 6b nhom 2") Thẻ 6b nhóm 2: trang Cá nhân. `ProfileController` (invokable), view `profile/show.blade.php` (dùng chung, `@extends($layout)`), route `profile.show` (GET `/ca-nhan`, chỉ cần đăng nhập), `PasswordChangeController` (GET `/password/change` chuyển hướng về `/ca-nhan`; đổi xong quay về `/ca-nhan` kèm "Đã đổi mật khẩu."), xóa view `auth/change-password.blade.php`, `ProfileTest` (8 test), `PasswordChangeTest` sửa hai chỗ, `routes/web.php` dồn lại thụt lề, `student.css` thêm kiểu ô mật khẩu. 7 file sửa hoặc mới, 1 file xóa.

48. `f6852db` Thẻ 6b nhóm 3a: mục "Cá nhân" ở menu trái trỏ `profile.show`; ô tên góc phải của ba layout (`student`, `teacher`, `admin`) thành menu thả xuống `<details>` (Cá nhân, Đổi mật khẩu trỏ `#doi-mat-khau`, Đăng xuất); layout giáo viên và admin bỏ nút Đăng xuất đứng riêng; CSS thêm cuối `student.css` và `teacher.css`; `ProfileTest` thêm 2 test. 6 file sửa, không file mới.

* `26751b5` cập nhật tài liệu lần 2 ngày 24/11 (không tính số thứ tự).

49. `2037a18` Thẻ 6b nhóm 3b: trang Thông báo. `NotificationController` (invokable), view `notifications/index.blade.php` (dùng chung bốn vai trò), route `notifications.index` (GET `/thong-bao`, chỉ cần đăng nhập) trong `routes/web.php`; chuông ở `layouts/student.blade.php` đổi từ `<button>` thành `<a>` trỏ route này; mục "Thông báo" thêm vào menu thả xuống của `layouts/teacher.blade.php` và `layouts/admin.blade.php`; `NotificationPageTest` (9 test). 7 file (3 mới, 4 sửa).

50. (commit "The 7 nhom 1") Thẻ 7 nhóm 1: `app/Services/Timetable/TimetableLesson.php`, `app/Services/Timetable/TimetableService.php`, `tests/Feature/Timetable/TimetableServiceTest.php` (8 test), `database/seeders/TimetableSeeder.php` (mới), `database/seeders/DatabaseSeeder.php` (gọi thêm `TimetableSeeder`). 5 file (4 mới, 1 sửa). Người dùng đã chạy `db:seed --class=TimetableSeeder` (600 tiết) và toàn bộ test (369 qua).

* Commit xóa hai file ghi nhớ cũ `docs/BOI_CANH_2011.md`, `docs/TIEN_DO_2011.md` (không tính số thứ tự).

51. (commit "The 7 nhom 2a") Thẻ 7 nhóm 2 bước 2a: trang Thời khóa biểu theo tuần. `StudentTimetableController` (mới), view `student/timetable.blade.php` (mới), route `student.timetable` trong `routes/web.php`, mục menu "Thời khóa biểu" trỏ route thật trong `layouts/student.blade.php`, `StudentTimetableTest` (9 test, mới). 5 file (3 mới, 2 sửa).

52. (hai commit "The 7 nhom 2b-1" và "The 7 nhom 2b-2") Thẻ 7 nhóm 2 bước 2b: khối "Lịch học hôm nay" ở Tổng quan. 2b-1: `DashboardService` thêm khóa `today` (nhận `?TimetableService` làm tham số thứ năm của constructor, mặc định null) và 3 test ở `DashboardServiceTest`. 2b-2: `student/dashboard.blade.php` hiện danh sách tiết (giờ, môn, giáo viên, phòng, nhãn Nghỉ, Dạy thay, Đổi phòng, ghi chú; không có tiết thì "Hôm nay không có tiết học.") kèm liên kết "Xem cả tuần", và 2 test ở `StudentDashboardTest`. 4 file sửa, không file mới.

53. `The 7 nhom 3a` Thẻ 7 nhóm 3 bước 3a: `app/Services/Homework/HomeworkItem.php`, `app/Services/Homework/HomeworkService.php` (bài tập của lớp học sinh, chia sắp đến hạn và đã quá hạn, chỉ đọc), `tests/Feature/Homework/HomeworkServiceTest.php` (8 test). 3 file mới.

54. `The 7 nhom 3b` Thẻ 7 nhóm 3 bước 3b: `database/seeders/HomeworkSeeder.php` (mới; 108 bài tập mẫu cho 12 lớp kèm trạng thái hoàn thành), `database/seeders/DatabaseSeeder.php` (gọi thêm `HomeworkSeeder` sau `TimetableSeeder`). 2 file (1 mới, 1 sửa). Người dùng đã chạy `db:seed --class=HomeworkSeeder` (108 bài, học sinh đầu có 5 bài sắp đến hạn).

55. `The 7 nhom 4a` Thẻ 7 nhóm 4 bước 4a: trang Bài tập của học sinh (chỉ đọc). `StudentHomeworkController` (invokable; gọi `HomeworkService::forStudent` và `DashboardService::build` chỉ để layout có `$d`), view `student/homework.blade.php` (hai thẻ "Sắp đến hạn" và "Đã quá hạn"), route `student.homework` trong `routes/web.php`, mục menu "Bài tập" trỏ route thật trong `layouts/student.blade.php`. 4 file (2 mới, 2 sửa). Có một commit sửa lỗi cú pháp Blade ở dòng tiêu đề view (đã sửa).

56. `The 7 nhom 4b` Thẻ 7 nhóm 4 bước 4b: `tests/Feature/Dashboard/StudentHomeworkTest.php` (10 test, mới). 1 file mới.

57. `The 7 nhom 5a` Thẻ 7 nhóm 5 bước 5a: `app/Services/Announcements/AnnouncementItem.php`, `app/Services/Announcements/AnnouncementService.php` (`createForUsers`, `unreadCount`, `list`, `markRead`), `tests/Feature/Announcements/AnnouncementServiceTest.php` (8 test). 3 file mới.

58. `The 7 nhom 5b` Thẻ 7 nhóm 5 bước 5b: `ScorePublishService` có constructor `__construct(?AnnouncementService $announcements = null)` và method `announceGrades`; `publishBatch` tạo thông báo `grades_published` cho học sinh và phụ huynh của những học sinh có điểm vừa công bố; `ScorePublishServiceTest` thêm helper `studentWithAccounts` và 7 test. 2 file sửa.

59. `ff1c734` Thẻ 7 nhóm 6 bước 6a: huy hiệu chuông. `DashboardService` nhận `?AnnouncementService` (tham số thứ sáu của constructor, mặc định null), `notifications` bằng số thông báo chưa đọc của người đăng nhập (`Auth::user()`, 0 nếu không đăng nhập); `DashboardServiceTest` thêm 2 test. 2 file sửa.

60. `a172c40` Thẻ 7 nhóm 6 bước 6b: trang `/thong-bao` thật và nút đã đọc. `NotificationReadController` (mới, invokable), route POST `notifications.read` trong `routes/web.php`, `NotificationController` thêm khóa `items`, view `notifications/index.blade.php` viết lại (danh sách, nhãn chữ Chưa đọc/Đã đọc, form POST đánh dấu đã đọc), `NotificationPageTest` thêm 6 test. 5 file (1 mới, 4 sửa).

* `cc305d9` cập nhật tài liệu lần 1 ngày 28/11 (không tính số thứ tự).

61. `81dcef9` Thẻ 7 nhóm 6 bước 6c: `database/seeders/AnnouncementSeeder.php` (mới; 4 thông báo mẫu cho 5 học sinh đầu và phụ huynh, `HS001` đã đọc 2, chạy lại được) và `DatabaseSeeder` gọi thêm `AnnouncementSeeder` sau `HomeworkSeeder`; script gộp thêm dòng `AnnouncementSeeder.php`. 3 file (1 mới, 2 sửa). Người dùng đã chạy seeder hai lần (`4 / 16`), 424 test vẫn qua, và đã chạy `php artisan serve` thấy chức năng ổn. **Thẻ 7 XONG.**

62. `bc018ce` Thẻ 8 nhóm 1: `config/ai.php`, `app/Services/Ai/AiSettings.php` (công tắc bật/tắt AI, mặc định tắt), `StudentPolicy::chat` (chỉ chính học sinh), `.env.example` thêm hai biến Gemini, `AiSettingsTest` (6 test), `StudentChatPolicyTest` (5 test). 6 file (4 mới, 2 sửa). 435 test qua.

* `9972473` cập nhật tài liệu lần 4 ngày 28/11 (không tính số thứ tự).

63. `f1e2230` (commit "The 8 nhom 2") Thẻ 8 nhóm 2: `app/Services/Ai/StudentAiContext.php` (dựng ngữ cảnh văn bản từ `DashboardService`, không định danh), `tests/Feature/Ai/StudentAiContextTest.php` (8 test). 2 file mới, kèm script gộp. 443 test qua.

* `2a7a6c9` cập nhật tài liệu lần 5 ngày 28/11 (không tính số thứ tự).

64. (commit "The 8 nhom 3") Thẻ 8 nhóm 3: `AiChatMessage`, `AiException`, `AiClient`, `GeminiClient`, `FakeAiClient`, `GeminiClientTest` (9), `FakeAiClientTest` (3), sửa `config/ai.php` (`thinking_level`, model `gemini-3.8-flash`), `.env.example`, script gộp. 455 test qua (1367 assertion). Bài học: `Http::fake` bằng arrow function bắt biến theo giá trị, vòng lặp đổi mã phải dùng `function () use (&$biến)`.

65. (commit "The 8 nhom 4") Thẻ 8 nhóm 4: `AiChatService`, `AppServiceProvider` (bind `AiClient` với `GeminiClient::fromConfig()`), `AiChatServiceTest` (9 test). 3 file. Test qua.

* `ff3a5de`, `73009e7` cập nhật tài liệu lần 7 ngày 28/11 (không tính số thứ tự).

66. (commit "The 8 nhom 5") Thẻ 8 nhóm 5: `SendAiMessageRequest`, `StudentAiController`, view `student/ai.blade.php`, 2 route `student.ai` và `student.ai.send` trong `routes/web.php`, mục menu "Trợ lý AI" trỏ route thật trong `layouts/student.blade.php`, `StudentAiTest` (15 test). 6 file (3 mới + test mới, 2 sửa). **479 test qua (1462 assertion).**

67. (commit "The 8 nhom 6a") Thẻ 8 nhóm 6a: `ActivityAction` thêm `AiEnabled`, `AiDisabled`; `SchoolPolicy` (mới, `manageAi`); `AiToggleService` (mới); `AiSeeder` (mới); `DatabaseSeeder` gọi thêm `AiSeeder`; `AiToggleServiceTest` (7 test, mới). 6 file (4 mới, 2 sửa). **486 test qua (1495 assertion).**

68. (commit "The 8 nhom 6b") Thẻ 8 nhóm 6b: `UpdateAiSettingsRequest`, `Admin\AiSettingsController`, view `admin/ai/index.blade.php`, 2 route `admin.ai.index` và `admin.ai.update` trong `routes/web.php`, liên kết "Trợ lý AI" trong `layouts/admin.blade.php`, `AdminAiSettingsTest` (10 test). 6 file (4 mới, 2 sửa). **496 test qua (1540 assertion). Thẻ 8 XONG.**

* (commit "Cap nhat tai lieu lan 10 ngay 28/11 sau The 8 nhom 6b" là `2c11caa`, không tính số thứ tự).

69. (commit "The 9 nhom 1") Thẻ 9 nhóm 1: `config/import.php`, `app/Services/Imports/StudentImportRow.php`, `app/Services/Imports/StudentImportParser.php` (đọc CSV danh sách học sinh thành các dòng đã chuẩn hóa, lớp thuần), `tests/Feature/Imports/StudentImportParserTest.php` (10 test). 4 file mới, không sửa file có sẵn. Người dùng đã chạy test và báo ok.

70. (commit "The 9 nhom 2") Thẻ 9 nhóm 2: `app/Services/Imports/StudentImportReport.php`, `app/Services/Imports/StudentImportValidator.php` (đối chiếu các dòng đã đọc với CSDL, chỉ đọc), `tests/Feature/Imports/StudentImportValidatorTest.php` (8 test). 3 file mới, không sửa file có sẵn.

71. (commit "The 9 nhom 3") Thẻ 9 nhóm 3: `app/Services/Imports/StudentImportResult.php`, `app/Services/Imports/StudentImportService.php` (ghi danh sách học sinh trong một transaction: khóa trường, kiểm quyền, kiểm lại bằng `StudentImportValidator`, tạo hồ sơ, xếp lớp, tài khoản `HS<mã>` và `PH<mã>` với mật khẩu ngẫu nhiên, ghi nhật ký), `app/Policies/SchoolPolicy.php` (thêm `importStudents`), `app/Enums/ActivityAction.php` (thêm `StudentsImported`), `tests/Feature/Imports/StudentImportServiceTest.php` (8 test). 5 file (3 mới, 2 sửa).

72. (hai commit "The 9 nhom 4: chua test" và "The 9 nhom 4: sua duong dan luu tep tam, test qua") Thẻ 9 nhóm 4: `UploadStudentImportRequest`, `Admin\StudentImportController` (`create`, `store`, `preview`), view `admin/students/import.blade.php`, 3 route `admin.students.import.{create,store,preview}` trong `routes/web.php`, liên kết "Nhập học sinh" trong `layouts/admin.blade.php`, `AdminStudentImportTest` (17 test). 6 file (4 mới, 2 sửa). Lần chạy test đầu đỏ 6 test vì `putFileAs` nhận tên tệp chứ không nhận đường dẫn; đã sửa bằng `basename()`.

73. (commit "The 9 nhom 5a") Thẻ 9 nhóm 5 phần 5a: `StudentImportController` thêm `confirm`, `result`, `download`, `template`; 4 route mới trong `routes/web.php`; view `admin/students/import.blade.php` có thêm nút xác nhận, trang kết quả và liên kết CSV mẫu. 3 file sửa, không file mới, không test mới.

74. (commit "The 9 nhom 5b") Thẻ 9 nhóm 5 phần 5b: `StudentImportController` mã hóa danh sách tài khoản trong session (`Crypt`, method `credentials()`); `AdminStudentImportConfirmTest` (12 test, mới). 2 file (1 mới, 1 sửa).

* (commit "The 9: ha max_rows nhap danh sach xuong 500 ...") `config/import.php`: `max_rows` 2000 xuống 500 sau khi đo bcrypt 196 ms mỗi mật khẩu (không tính số thứ tự).

75. (commit "The 10 nhom 1") Thẻ 10 nhóm 1: `app/Console/Commands/CleanImportTempFiles.php` (lệnh `import:clean-temp`), `config/import.php` (thêm `temp_ttl_hours` 24), `routes/console.php` (lịch hằng ngày), `tests/Feature/Imports/CleanImportTempFilesTest.php` (3 test). 4 file (2 mới, 2 sửa). Thư mục Imports: 58 test qua (289 assertion).

76. (commit "The 10 nhom 2") Thẻ 10 nhóm 2: cấu hình chạy thật. `config/app.php` thêm `force_https` (đọc `APP_FORCE_HTTPS`, mặc định false); `AppServiceProvider::boot` gọi `URL::forceScheme('https')` khi bật; `bootstrap/app.php` gọi `trustProxies(at: env('TRUSTED_PROXIES') ?: null)` (để trống thì không đổi gì); `.env.example` thêm khối ghi chú các giá trị cần đặt ở máy chủ thật (đều đang comment, không đổi giá trị mặc định cho máy phát triển); `tests/Feature/Deployment/ForceHttpsTest.php` (2 test, không cần CSDL). 5 file (1 mới, 4 sửa). **559 test qua (1842 assertion).**

77. (commit "The 10 nhom 3") Thẻ 10 nhóm 3: lệnh `deploy:check`. `app/Services/Deployment/DeploymentChecker.php` (lớp thuần), `app/Console/Commands/CheckDeployment.php`, `tests/Feature/Deployment/DeploymentCheckerTest.php` (6 test), `tests/Feature/Deployment/CheckDeploymentCommandTest.php` (5 test). 4 file mới, không sửa file có sẵn. **570 test qua (1876 assertion).**

78. (commit "The 10 nhom 4a") Thẻ 10 nhóm 4 phần 4a: `TRUSTED_PROXIES` chuyển vào `config/security.php` (khóa `trusted_proxies`, để trống là null); `AppServiceProvider::boot` gọi `TrustProxies::at()` khi có giá trị; `bootstrap/app.php` bỏ lệnh `trustProxies(at: env(...))` (vì `env()` trả null sau `config:cache`); `tests/Feature/Deployment/TrustedProxiesTest.php` (3 test, không cần CSDL). 4 file (1 mới, 3 sửa). Kỳ vọng 573 test qua (570 + 3); người dùng báo "ok", chưa dán số tổng.

79. (commit "The 10 nhom 4b") Thẻ 10 nhóm 4 phần 4b: sao lưu CSDL. `config/backup.php` (`mysqldump_path` đọc `BACKUP_MYSQLDUMP_PATH`, `directory` `backups`, `keep_days` 14, `timeout` 300), `app/Services/Backup/DatabaseBackupService.php` (`run()` chạy mysqldump, mật khẩu chỉ qua biến môi trường `MYSQL_PWD`; `prune()` xóa tệp `db-*.sql` quá hạn; `command()` dựng lệnh; constructor nhận cấu hình, kết nối và hàm chạy giả để test), `app/Console/Commands/BackupDatabase.php` (lệnh `db:backup`, lỗi thoát mã 1), `routes/console.php` (thêm `Schedule::command('db:backup')->dailyAt('02:00')`), `tests/Feature/Deployment/BackupDatabaseTest.php` (10 test), `docs/TRIEN_KHAI.md` (mới). 6 file (4 mới + 1 tài liệu mới, 1 sửa). **583 test qua (1911 assertion).** `php artisan schedule:list` thấy hai lịch (`import:clean-temp` 00:00, `db:backup` 02:00). **Chạy thật `php artisan db:backup` trên máy phát triển báo "mysqldump that bai (ma 1): The system cannot find the path specified." dù `.env` đã có `BACKUP_MYSQLDUMP_PATH=C:\xampp\mysql\bin\mysqldump.exe`: CHƯA xử lý.**

80. (hai commit `c8e3fbd` và `a547172`, "The 10b nhom 1") Thẻ 10b nhóm 1: `resources/views/layouts/student.blade.php` thêm `@continue` bỏ qua mục menu "Trợ lý AI" khi người đăng nhập không phải học sinh (phụ huynh, admin); `tests/Feature/Dashboard/StudentMenuAiTest.php` (3 test, mới). 2 file (1 mới, 1 sửa). `StudentPolicy::chat` giữ nguyên. **586 test qua.**

81. (commit "The 10b nhom 2a") Thẻ 10b nhóm 2 bước 2a: `app/Services/Dashboard/{ScoreTableRow, CommentTableRow, StudentScoreTable, StudentScoreTableService}.php` (dựng bảng điểm một học kỳ của học sinh, chỉ điểm đã công bố, ĐTB lấy từ `StudentReportService`), `tests/Feature/Dashboard/StudentScoreTableServiceTest.php` (8 test). 5 file mới, không sửa file có sẵn. **594 test qua (1951 assertion).** Chưa có route hay giao diện.

82. (commit "The 10b nhom 2b") Thẻ 10b nhóm 2 bước 2b: trang Điểm học tập. `StudentScoreController` (mới), view `student/scores.blade.php` (mới), route `student.scores` trong `routes/web.php`, mục menu "Điểm học tập" trỏ route thật trong `layouts/student.blade.php`, `StudentScoresTest` (11 test, mới). 5 file (3 mới, 2 sửa). **605 test qua (1991 assertion). Thẻ 10b XONG.**

Toàn bộ bộ test: người dùng đã chạy sau Thẻ 10b nhóm 2b ngày 29/11/2026: **605 qua (1991 assertion)**.

## Thẻ 1 - Đăng nhập và phân quyền: XONG (commit 8 đến 15)

Đăng nhập, buộc đổi mật khẩu lần đầu, phân quyền hai lớp, trang Tổng quan có bảo vệ. Admin chưa có trang riêng, đăng nhập xong vẫn ở trang chủ tạm.

**Khi chạy serve sẽ thấy:** đăng nhập bằng tài khoản mẫu, bị buộc đổi mật khẩu nếu còn cờ, vào trang chủ có nút theo vai trò; truy cập chéo hồ sơ thì thấy trang 403 có nút Về trang chủ và Đăng xuất.

## Thẻ 2 - Nhập điểm của giáo viên: XONG (commit 16 đến 25)

Giáo viên đăng nhập, bấm "Nhập điểm" ở trang chủ, chọn lớp và môn, chọn học kỳ, nhập hoặc xóa điểm nháp từng ô; điểm đã công bố, học kỳ đã khóa và môn nhận xét chỉ xem được. Giao diện giáo viên chưa có chế độ tối (làm lại ở Thẻ 11).

**Khi chạy serve sẽ thấy:** `GV001` → "Nhập điểm" → danh sách lớp/môn → bảng điểm; mỗi ô là một form nhỏ có nút Lưu và Xóa; lưu xong trang tải lại có thông báo.

## Thẻ 3 - Công bố điểm và khóa học kỳ: XONG (commit 26 đến 31)

Giáo viên công bố điểm nháp theo lô (một lớp, một môn, một học kỳ) và thu hồi từng ô (bắt buộc có lý do); admin khóa và mở khóa học kỳ (mở khóa bắt buộc có lý do). Thiết kế do AI tự quyết, chưa được giáo viên hay nhà trường duyệt:

* Ai nhập điểm thì người đó công bố và thu hồi. Không ai sửa trực tiếp điểm đã công bố: phải thu hồi (có lý do), sửa, công bố lại. Admin không nhập, sửa hay công bố điểm.

* Học kỳ đã khóa thì không ai (kể cả admin) nhập, sửa, xóa, công bố hay thu hồi điểm; muốn sửa phải mở khóa. Khóa không tự công bố điểm nháp (trang admin hiện số ô nháp còn lại).

* Nhật ký: `score_audit_logs` (`published`, `unpublished` kèm `reason`); `activity_logs` (`semester.locked`, `semester.unlocked`).

* Học sinh, phụ huynh, biểu đồ, thông báo, AI chỉ được đọc điểm bằng `->published()`; điểm bị thu hồi quay về nháp nên biến mất khỏi các trang đó.

**Khi chạy serve sẽ thấy:** ở bảng điểm có nút "Công bố N điểm nháp" và nút "Thu hồi" ở ô đã công bố (dẫn tới trang nhập lý do); admin vào "Khóa điểm học kỳ" thấy bảng học kỳ với nút Khóa hoặc ô lý do và nút Mở khóa. (Người dùng chưa xem bằng mắt phần này.)

## Thẻ 4 - Trang Tổng quan dùng số liệu thật: XONG (commit 32 đến 35)

Thiết kế do AI tự quyết, chưa được giáo viên hay nhà trường duyệt:

* Tách tính toán và trình bày: `StudentReportService` tính ĐTB môn và ĐTB chung theo học kỳ (chỉ `Score::published()`, chỉ môn tính điểm, qua `GradeCalculator`); `DashboardService` xếp thành dữ liệu cho view.

* ĐTB môn chính thức khi đủ cột TX, GK, CK; ngược lại tạm tính (cờ `provisional`, ghi "tạm tính" ở thẻ chỉ số và dấu `*` ở biểu đồ). ĐTB chung tạm tính nếu có môn tạm tính.

* Kỳ hiển thị mặc định: học kỳ mới nhất có điểm đã công bố; chọn kỳ khác bằng `?semester=ID` (ngoài danh sách thì dùng mặc định). "So với học kỳ trước" là kỳ liền trước trong danh sách kỳ có điểm. Bộ lọc năm học và học kỳ là dãy liên kết, không cần JavaScript. "Môn thấp nhất" chỉ hiện khi kỳ đó từ 2 môn.

* Khối chưa có dữ liệu thật (lịch học: Thẻ 7; thông báo: Thẻ 7) hiện "Chưa có dữ liệu", không giữ số giả. Khối "Cần quan tâm" có số thật từ Thẻ 5; mục tiêu và tổ hợp có số thật từ Thẻ 6 nhóm 3.

* Layout học sinh: khối người dùng ở góc phải là **người đăng nhập** (`auth()->user()->full_name`). Học sinh thấy "mã · lớp" của mình; phụ huynh (và admin) thấy tên mình kèm "Xem: tên học sinh". Đăng xuất là form POST có CSRF, `student.css` chỉ được thêm khối nút ở cuối file.

* Đã xóa `DemoDashboardData` (không còn dùng).

**Khi chạy serve sẽ thấy:** đăng nhập `HS001` (sau khi đổi mật khẩu) → "Xem trang Tổng quan" → trang dùng điểm đã công bố thật (không còn "Nguyễn Văn A" cứng): ba thẻ chỉ số, biểu đồ xu hướng, hai dãy liên kết năm học/học kỳ, góc phải hiện tên mình và "HS001 · lớp". Đăng nhập `PH001` thấy cùng số liệu của con, góc phải hiện tên phụ huynh kèm "Xem: tên con". Bấm "Đăng xuất" ở menu trái là thoát thật. Nếu học sinh chưa có điểm đã công bố thì các khối hiện "Chưa có dữ liệu" (dữ liệu mẫu có điểm nháp lẫn đã công bố, nên cần công bố điểm trước bằng tài khoản giáo viên để thấy số). **Người dùng chưa xem bằng mắt trên trình duyệt** (biểu đồ Chart.js, liên kết lọc, nút Đăng xuất ở ba cỡ màn hình).

## Thẻ 5 - Phân tích học tập và cảnh báo: XONG (commit 36 đến 38)

Thiết kế do AI tự quyết, chưa được giáo viên hay nhà trường duyệt:

* Tách tính toán và trình bày như Thẻ 4. `InsightDetector` là lớp thuần (không đụng CSDL, không kiểm quyền), chỉ nhận `SemesterReport` từ `StudentReportService` nên chỉ có điểm đã công bố.

* Ba loại, mỗi môn tối đa MỘT, ưu tiên từ trên xuống: **Dưới mức đạt** (đỏ; ĐTB môn dưới `pass_score` 5,0), **Điểm giảm** (vàng; giảm từ `decline_threshold` 0,5 trở lên so với kỳ liền trước), **Gần mức đạt** (xanh dương; từ 5,0 đến dưới 5,5, tức `pass_score + near_pass_margin`).

* Môn không có ở kỳ trước không bị coi là giảm. Điểm tạm tính vẫn được xét và lời nhắn ghi "(tạm tính)". Ngưỡng đọc từ `config('grading.analysis')`, so sánh bằng số nguyên theo phần mười; cấu hình sai dạng thì `LogicException`. Sắp xếp theo ưu tiên rồi theo tên môn.

* Lời nhắn nhẹ nhàng, dùng dấu phẩy (ví dụ "Mon 1: điểm trung bình giảm 0,7 so với học kỳ trước (8,3 xuống 7,6).").

* Trang Phân tích riêng dùng lại `DashboardService::build` (khóa `alerts`, `semester`, `years`, `terms`), không tính điểm thêm; quyền như trang Tổng quan (`EnsureRole::allow(Student, Guardian, Admin)` + `can:view,student`).

Các bước (đều xong):

1. `913df98`: `InsightKind`, `Insight`, `InsightDetector`, `InsightDetectorTest` (10 test).

2. `247c273`: khóa `alerts` trong `DashboardService::build` (mỗi phần tử: `kind`, `level`, `label`, `message`, `subject_id`); khối "Cần quan tâm" ở Tổng quan có ba trạng thái; 4 test mới.

3. `9c5698d`: trang "Phân tích" riêng (route `student.analysis` tại `/hoc-sinh/{student}/phan-tich`, `StudentAnalysisController`, view `student/analysis.blade.php`, mục menu "Phân tích" trỏ route thật, `StudentAnalysisTest` 9 test).

**Khi chạy serve sẽ thấy:** đăng nhập `HS001` hoặc `PH001` → bấm mục "Phân tích" ở menu trái (giờ đã bấm được, được đánh dấu đang xem) → trang "Phân tích học tập" có dòng "Đang xem: học kỳ ...", hai dãy liên kết chọn năm học và học kỳ (bấm thì tải lại cùng trang với kỳ khác), và thẻ "Môn cần quan tâm". Thẻ này hiện "Chưa có dữ liệu" nếu học sinh chưa có điểm công bố; "Chưa có môn nào cần quan tâm." nếu điểm tốt; còn lại là dòng tóm tắt ví dụ "Có 2 môn cần quan tâm: 1 môn Dưới mức đạt, 1 môn Điểm giảm." rồi từng khối cảnh báo có nhãn chữ và màu đỏ/vàng/xanh dương. Khối "Cần quan tâm" ở trang Tổng quan vẫn giữ nguyên. Dữ liệu mẫu có thể không có môn nào dưới 5,5 nên có thể chỉ thấy câu nhẹ nhàng; muốn thấy cảnh báo thì sửa vài điểm mẫu xuống thấp rồi công bố bằng tài khoản giáo viên. **Người dùng chưa xem bằng mắt.**

## Thẻ 6 - Mục tiêu học tập và điểm tổ hợp: XONG (nhóm 1 đến 4 đều xong; commit 39 đến 45)

Thiết kế do AI tự quyết, chưa được giáo viên hay nhà trường duyệt. Dùng các bảng có sẵn (`goals`, `student_combinations`, `combination_subjects`, `combinations`), không thêm migration:

* Mục tiêu: chỉ xét mục tiêu theo học kỳ. `subject_id` null là mục tiêu ĐTB chung, ngược lại là mục tiêu một môn. Tiến độ so ĐTB đã công bố của kỳ đang xem với mục tiêu (đạt hay chưa, phần trăm, còn thiếu bao nhiêu). Mục tiêu cả năm để sau.

* Điểm tổ hợp: nguồn điểm `semester_1`, `semester_2` hoặc `year` do học sinh chọn. Cả năm = (HK1 + 2 HK2) / 3 qua `GradeCalculator::yearAverage`; tổng qua `combinationTotal` (tối đa 30). Thiếu điểm môn nào thì không có tổng và báo tên môn thiếu; có môn tạm tính thì ghi cờ.

* Hai service chỉ nhận `SemesterReport` (chỉ điểm đã công bố), không kiểm quyền.

* Nhóm 3: `DashboardService` có thêm khóa `goals` và `combinations`; `trend['goal']` là mục tiêu ĐTB chung của kỳ đang xem (float) hoặc null; view Tổng quan có ba trạng thái cho mỗi khối.

Các nhóm:

1. **Xong, `c288ae5`:** `GoalProgress`, `GoalProgressService`, test.

2. **Xong, `6fa6b9c`:** `CombinationResult`, `CombinationScoreService`, test.

3. **Xong, `75b7a66`:** gắn vào `DashboardService`, view Tổng quan, `student-dashboard.js`; test.

4. **Xong (bước 4a, 4b, 4c, 4d):** trang học sinh đặt mục tiêu và chọn tổ hợp. Thiết kế (AI tự quyết, chưa ai duyệt):

* Quyền: chỉ chính học sinh được ghi (`StudentPolicy::manage`); phụ huynh, giáo viên, admin chỉ xem. Route ghi dùng `EnsureRole::allow(Student)` cộng `can:manage,student`; hai trang đọc dùng `EnsureRole::allow(Student, Guardian, Admin)` cộng `can:view,student`.

* Hai trang ứng với hai mục menu (mục "Mục tiêu" đã trỏ route thật từ 4b, mục "Tổ hợp xét tuyển" trỏ route thật từ 4c): "Mục tiêu" (`student.goals`, `StudentGoalController` với `index`, `store`, `destroy`) và "Tổ hợp xét tuyển" (`student.combinations`, `StudentCombinationController` với `index`, `store`, `destroy`). Chỉ dùng form HTML thường, không JavaScript, nhận dấu phẩy; thông báo và lỗi hiện ở đầu hai view mới (layout student chưa hiển thị `session('status')`).

* `GoalService`: khóa dòng học sinh làm mutex rồi tìm mục tiêu theo (học sinh, năm học, học kỳ, môn hoặc `whereNull`) để chống trùng; `school_id` và `academic_year_id` lấy từ học kỳ; môn phải cùng trường và là môn tính điểm; học sinh phải có lớp trong năm học của học kỳ; học kỳ đã kết thúc (`end_date` trước hôm nay) thì không đặt mới; mục tiêu từ 1,0 đến 10,0, tối đa 1 chữ số thập phân (đọc từ `config('grading.goals')`).

* `CombinationChoiceService`: mỗi học sinh một lựa chọn cho mỗi tổ hợp, chọn lại thì đổi nguồn điểm; luôn lưu `academic_year_id` null (nghĩa là năm mới nhất có điểm); tối đa 3 tổ hợp.

* Các bước: **4a xong** (config, `StudentPolicy::manage`, hai service, hai test); **4b xong** (`SaveGoalRequest`, `StudentGoalController`, 3 route, view mục tiêu, menu "Mục tiêu", `StudentGoalTest`); **4c xong** (`SaveCombinationRequest`, `StudentCombinationController`, 3 route `student.combinations*`, view tổ hợp, menu "Tổ hợp xét tuyển", `StudentCombinationTest`); **4d** `GoalSeeder` (mục tiêu ĐTB chung kỳ đang chạy và 1 đến 2 tổ hợp cho vài học sinh mẫu, gồm `HS001`) và `DatabaseSeeder`.

**Khi chạy serve sẽ thấy (sau 4c):** đăng nhập `HS001` → bấm mục "Mục tiêu" ở menu trái (giờ đã bấm được, được đánh dấu đang xem) → trang "Mục tiêu học tập" có dòng "Đang xem: Học kỳ N", thẻ "Mục tiêu của học kỳ N" (hiện "Bạn chưa đặt mục tiêu cho học kỳ này." nếu chưa có) và form "Đặt hoặc sửa mục tiêu": chọn "Điểm trung bình chung" hoặc một môn, nhập số từ 1,0 đến 10,0 (nhận dấu phẩy), bấm "Lưu mục tiêu" → trang tải lại có thông báo "Đã lưu mục tiêu." và mục tiêu hiện trong danh sách kèm nút "Xóa". Đặt lại cho cùng một môn thì thay mục tiêu cũ. Nhập sai (chữ, quá 10, hơn 1 chữ số thập phân) thì hiện lỗi ở đầu trang. Sang trang Tổng quan: khối "Mục tiêu học kỳ" hiện thanh tiến độ khi kỳ đó đã có điểm công bố, và biểu đồ có đường mục tiêu nét đứt nếu có mục tiêu ĐTB chung. Đăng nhập `PH001` vào cùng trang chỉ thấy danh sách, không có form hay nút xóa. Học kỳ đã kết thúc thì không có form (chỉ xem). Khối "Điểm tổ hợp tham khảo" hiện "Bạn chưa chọn tổ hợp nào." cho đến khi bạn chọn tổ hợp ở trang Tổ hợp xét tuyển (xem bên dưới). **Người dùng chưa xem bằng mắt** (bố cục form, thông báo, thanh tiến độ).

**Trang Tổ hợp xét tuyển (4c):** đăng nhập `HS001` → bấm mục "Tổ hợp xét tuyển" ở menu trái (giờ đã bấm được, được đánh dấu đang xem) → trang "Tổ hợp xét tuyển" có thẻ "Tổ hợp đã chọn" (hiện "Bạn chưa chọn tổ hợp nào." nếu chưa có) và form "Chọn tổ hợp hoặc đổi nguồn điểm": chọn một trong 5 tổ hợp (A00, A01, B00, C00, D01) và nguồn điểm (Học kỳ 1, Học kỳ 2, Cả năm), bấm "Lưu tổ hợp" → trang tải lại có thông báo "Đã lưu tổ hợp." và tổ hợp hiện trong danh sách kèm nguồn điểm, nút "Bỏ tổ hợp", và tổng dạng "7,9 / 30,0" hoặc "Chưa đủ điểm" kèm tên môn còn thiếu (dữ liệu mẫu chỉ có điểm nháp và đã công bố lẫn lộn, nên có thể thấy "Chưa đủ điểm" tới khi công bố đủ điểm). Chọn lại tổ hợp đã có thì chỉ đổi nguồn điểm; chọn tổ hợp thứ 4 thì hiện lỗi "Bạn chỉ chọn được tối đa 3 tổ hợp." Sang trang Tổng quan: khối "Điểm tổ hợp tham khảo" hiện các tổ hợp vừa chọn. Đăng nhập `PH001` vào cùng trang chỉ thấy danh sách, không có form hay nút bỏ. **Người dùng chưa xem bằng mắt.**

## Thẻ 6 - nhóm 4 bước 4d: XONG, Thẻ 6 XONG

**Khi chạy serve sẽ thấy:** đăng nhập `HS001` → trang Mục tiêu có mục tiêu ĐTB chung 8,0 và Toán 8,5; trang Tổ hợp xét tuyển có A00 (Học kỳ 1) và D01 (Cả năm, "Chưa đủ điểm"); Tổng quan có thanh tiến độ và điểm tổ hợp. **Người dùng chưa xem bằng mắt.** Giao diện ba trang này (Phân tích, Mục tiêu, Tổ hợp) người dùng thấy xấu và đã đồng ý để Thẻ 11 làm lại.

## Thẻ 6b - Bỏ bắt buộc đổi mật khẩu, thêm trang Cá nhân: XONG (nhóm 1, 2, 3a và 3b; commit 46 đến 49)

Giữ mật khẩu mẫu (`Hocsinh@12345`, `Phuhuynh@12345`, `Giaovien@12345`, `Admin@12345`, `Demo@12345`), KHÔNG yêu cầu đổi ngay sau khi đăng nhập. Mỗi vai trò có trang **Cá nhân** với phần đổi mật khẩu tự nguyện. Thiết kế (AI tự quyết, chưa ai duyệt):

* **Nhóm 1 (xong, `1031efe`):** bỏ bắt buộc đổi mật khẩu (chi tiết ở mục 46 phía trên). Cột `must_change_password` vẫn còn trong CSDL và Model (migration vẫn để mặc định `true` nhưng Factory và Seeder luôn đặt false); `PasswordChangeService` vẫn đặt cờ false khi đổi. Cột này giữ lại để sau này admin đặt lại mật khẩu có thể bật cờ.

* **Nhóm 2 (xong):** một route chung `/ca-nhan` (`profile.show`) cho mọi người đã đăng nhập, không `EnsureRole`. Học sinh và phụ huynh dùng `layouts.student` (học sinh `$user->student`, phụ huynh `$user->child`, thiếu hồ sơ thì 403), giáo viên `layouts.teacher`, admin `layouts.admin`. Trang hiện họ tên, tên đăng nhập, vai trò, thông tin hồ sơ (học sinh: mã và lớp; phụ huynh: tên và mã con; giáo viên: mã GV; admin: không có thêm) và form đổi mật khẩu (ô `password` thường, không dùng partial `password-field`) gửi tới `password.update`. Phần mật khẩu có `id="doi-mat-khau"` để nhóm 3 trỏ vào.

* **Nhóm 3a (xong, `f6852db`):** (theo yêu cầu người dùng 22/11/2026) mục "Cá nhân" ở menu trái trỏ route thật; bấm ô tên góc phải mở menu thả xuống (Cá nhân, Đổi mật khẩu, Đăng xuất) bằng `<details>`, không JavaScript, có ở cả ba layout; layout giáo viên và admin bỏ nút Đăng xuất đứng riêng (đã nằm trong menu); layout học sinh giữ nút Đăng xuất ở menu trái. 6 file: ba layout, `student.css`, `teacher.css`, `ProfileTest`.

* **Nhóm 3b (xong, `2037a18`):** route `notifications.index` (GET `/thong-bao`, chỉ cần đăng nhập), `NotificationController` (invokable, học sinh/phụ huynh thiếu hồ sơ thì 403), view `notifications/index.blade.php` dùng chung bốn vai trò hiện "Chưa có thông báo nào."; chuông ở layout học sinh thành liên kết `<a class="bell">` trỏ route này (có `aria-current="page"` khi đang xem), huy hiệu vẫn 0 tới Thẻ 7; giáo viên và admin thêm mục "Thông báo" vào menu thả xuống (chưa có chuông, AI tự quyết là không cần); `NotificationPageTest` (9 test). 7 file.

**Khi chạy serve sẽ thấy (sau nhóm 2):** đăng nhập bất kỳ tài khoản mẫu nào, rồi gõ `/ca-nhan` lên thanh địa chỉ (chưa có liên kết bấm được cho tới nhóm 3). Học sinh và phụ huynh thấy trang trong khung menu trái, giáo viên và admin thấy trong khung Bootstrap. Có thẻ "Thông tin tài khoản" và thẻ "Đổi mật khẩu" (ba ô). Đổi đúng thì trang tải lại, báo "Đã đổi mật khẩu."; sai mật khẩu hiện tại hoặc mới quá ngắn thì báo lỗi (ở trang học sinh, phụ huynh lỗi hiện đầu trang; ở trang giáo viên, admin lỗi hiện ở đầu layout). Gõ `/password/change` cũng chuyển về `/ca-nhan`. **Người dùng chưa xem bằng mắt.**

**Khi chạy serve sẽ thấy (sau nhóm 3a):** đăng nhập `HS001` hoặc `PH001` → mục "Cá nhân" ở menu trái bấm được, vào `/ca-nhan` và được đánh dấu đang xem; bấm ô tên góc phải (có mũi tên nhỏ ở màn hình rộng) xổ ra ba dòng: Cá nhân, Đổi mật khẩu (nhảy tới thẻ đổi mật khẩu), Đăng xuất. Đăng nhập `GV001` hoặc `admin`: ô tên ở góc phải có mũi tên, bấm ra cùng menu đó, không còn nút "Đăng xuất" đứng riêng. Chuông chưa đổi (nhóm 3b). **Người dùng chưa xem bằng mắt.**

**Khi chạy serve sẽ thấy (sau nhóm 3b):** đăng nhập `HS001` hoặc `PH001` → bấm biểu tượng chuông ở góc trên phải (giờ là liên kết, huy hiệu vẫn số 0) → vào trang "Thông báo" nằm trong khung menu trái, có thẻ "Thông báo gần đây" ghi "Chưa có thông báo nào."; khi đang ở trang này chuông được đánh dấu đang xem. Đăng nhập `GV001` hoặc `admin`: bấm ô tên góc phải thấy menu có thêm dòng "Thông báo" (giữa "Cá nhân" và "Đổi mật khẩu"), bấm vào mở cùng trang trong khung Bootstrap. Gõ `/thong-bao` khi chưa đăng nhập thì bị chuyển về trang đăng nhập. Thông báo thật chờ Thẻ 7. **Người dùng chưa xem bằng mắt.**

## Thẻ 7 - Thời khóa biểu, bài tập, thông báo: XONG (6 nhóm; commit 50 đến 61)

Thiết kế do AI tự quyết, chưa được giáo viên hay nhà trường duyệt. Không thêm bảng hay migration (dùng `timetable_entries`, `timetable_changes`, `periods`, `rooms`, `homeworks`, `homework_statuses`, `announcements`, `announcement_recipients`). Phạm vi: chỉ phía ĐỌC cho học sinh và phụ huynh cộng dữ liệu mẫu; nhập thời khóa biểu thuộc Thẻ 9; giáo viên giao bài và học sinh đánh dấu hoàn thành thuộc thẻ sau.

* Thời khóa biểu: `TimetableService::forDay(Student, ngày)` trả danh sách `TimetableLesson` (DTO readonly) đã áp `timetable_changes` theo ngày. Lý do chạy theo ngày: khối "Lịch học hôm nay" và trang tuần dùng chung một hàm.

* Bài tập: `HomeworkService` chia "sắp đến hạn" và "đã quá hạn" cho lớp của học sinh; trang chỉ đọc.

* Thông báo: `AnnouncementService` (`unreadCount`, `list`, `markRead` chỉ người nhận). Nguồn sinh duy nhất ở Thẻ 7: `ScorePublishService::publishBatch` tạo thông báo `grades_published` cho học sinh và phụ huynh của lớp, cùng transaction, sau khi cập nhật điểm (không đổi thứ tự khóa), nội dung dạng "Lớp {lớp} có điểm mới môn {môn} học kỳ {số}." (không kèm số điểm và không ghi N vì một thông báo chung cho cả lớp mà ghi tổng số điểm sẽ sai với từng học sinh); thu hồi điểm chưa tạo thông báo.

* Huy hiệu chuông: `DashboardService` nhận thêm `?AnnouncementService` (tham số thứ năm của constructor, mặc định null) và đặt `notifications` bằng số chưa đọc thật.

Các nhóm:

1. **Xong (commit "The 7 nhom 1"):** `TimetableService` + test + `TimetableSeeder` + gọi trong `DatabaseSeeder`. Seeder xếp 12 lớp x 2 học kỳ, 25 tiết mỗi lớp mỗi tuần (số tiết tuần = số tiết cả năm chia 35), mỗi lớp một phòng cố định, tránh trùng lớp và giáo viên, kèm 3 thay đổi mẫu (nghỉ, dạy thay, đổi phòng) cho lớp đầu tiên vào ngày hôm nay.

2. **Xong (chia hai bước):** **2a (commit "The 7 nhom 2a")**: trang thời khóa biểu theo tuần (`student.timetable`, `StudentTimetableController`, view, menu, `StudentTimetableTest` 9 test). **2b (hai commit "The 7 nhom 2b-1" và "The 7 nhom 2b-2")**: khóa `today` của `DashboardService` + khối "Lịch học hôm nay" ở Tổng quan + 5 test.

3. **Xong (hai commit "The 7 nhom 3a" và "The 7 nhom 3b"):** `HomeworkService` (+ `HomeworkItem`) + `HomeworkServiceTest` (8 test) + `HomeworkSeeder` + gọi trong `DatabaseSeeder`. Thiết kế (AI tự quyết, chưa ai duyệt): "sắp đến hạn" là hạn từ thời điểm hiện tại trở đi (kể cả bài đã hoàn thành, kèm cờ); "đã quá hạn" là hạn đã qua và chưa hoàn thành; bài quá hạn đã hoàn thành không hiện.

4. **Xong (hai commit "The 7 nhom 4a" và "The 7 nhom 4b"):** trang bài tập `student.homework` (`/hoc-sinh/{student}/bai-tap`, chỉ đọc, `EnsureRole::allow(Student, Guardian, Admin)` + `can:view,student`) + `StudentHomeworkTest` (10 test). Mỗi bài hiện môn, tiêu đề, giáo viên, hạn `d/m/Y H:i`, mô tả; nhãn chữ "Đã hoàn thành" (bài sắp đến hạn đã xong) và "Đã quá hạn"; không có bài thì câu nhắc nhẹ; chưa có nút đánh dấu hoàn thành.

5. **Xong (hai commit "The 7 nhom 5a" và "The 7 nhom 5b"):** `AnnouncementService` (+ `AnnouncementItem`) + `AnnouncementServiceTest` (8 test); `ScorePublishService::publishBatch` tạo MỘT thông báo `grades_published` mỗi lần công bố (`class_id` của phân công, `created_by` là giáo viên) cho tài khoản học sinh và phụ huynh của học sinh có điểm vừa công bố, cùng transaction, sau khi cập nhật điểm, không đổi thứ tự khóa; thu hồi không tạo; 7 test mới ở `ScorePublishServiceTest`.

6. **Xong (6a `ff1c734`, 6b `a172c40`, 6c `81dcef9`):** **6a** huy hiệu chuông: `DashboardService` đếm chưa đọc của người đăng nhập. **6b** trang `/thong-bao` thật: danh sách (nhãn chữ Chưa đọc/Đã đọc), nút "Đánh dấu đã đọc" là form POST, route `notifications.read`, `NotificationReadController`, test. **6c** `AnnouncementSeeder` (4 thông báo mẫu, chạy lại được) + gọi trong `DatabaseSeeder`.

**Khi chạy serve sẽ thấy (sau 6a và 6b):** đăng nhập `HS001` (hoặc `PH001`): chuông ở góc trên phải hiện số thông báo chưa đọc thật (0 cho tới khi có thông báo; `aria-label` ghi "Thông báo, N chưa đọc"). Bấm chuông vào trang "Thông báo": mỗi thông báo có tiêu đề, nhãn chữ "Chưa đọc" hoặc "Đã đọc", loại, ngày giờ, nội dung và nút "Đánh dấu đã đọc" (chỉ khi chưa đọc); bấm nút thì trang tải lại, hiện "Đã đánh dấu đã đọc.", nhãn đổi thành "Đã đọc" và số trên chuông giảm. Muốn có thông báo thật ngay: đăng nhập `GV001`, mở bảng điểm có điểm nháp, bấm "Công bố N điểm nháp", rồi đăng nhập học sinh hoặc phụ huynh của lớp đó (thông báo dạng "Lớp 12A1 có điểm mới môn Toán học kỳ 1."). Giáo viên và admin cũng vào được `/thong-bao` qua menu thả xuống nhưng chưa có chuông. Dữ liệu mẫu chưa có thông báo cho tới 6c. **Người dùng chưa xem bằng mắt.**

**Khi chạy serve sẽ thấy (sau 6c):** đăng nhập `HS001`: chuông hiện số 2, trang Thông báo có 4 thông báo (Họp phụ huynh đầu học kỳ, Thời khóa biểu có thay đổi, Bài tập mới: Toán, Điểm mới: Toán); 2 cái cũ nhất ghi "Đã đọc", 2 cái mới nhất ghi "Chưa đọc" kèm nút "Đánh dấu đã đọc". Đăng nhập `PH001`: thấy cùng 4 thông báo, đều chưa đọc, chuông hiện 4. Học sinh 002 đến 005 và phụ huynh của họ chỉ thấy thông báo chung (chuông 1). Chạy lại `php artisan db:seed --class=AnnouncementSeeder` để làm mới (không nhân đôi). **Người dùng đã xem trên `php artisan serve` và báo ổn.**

**Khi chạy serve sẽ thấy (sau nhóm 1):** chưa có gì mới trên trình duyệt vì nhóm 1 chưa có route hay giao diện (trang Tổng quan vẫn hiện "Chưa có dữ liệu" ở khối lịch học). Dữ liệu đã sẵn trong CSDL phát triển: 600 tiết thời khóa biểu cho 12 lớp năm 2026-2027 và 3 thay đổi mẫu của lớp 12A1 trong ngày chạy seeder. Kiểm bằng lệnh: `php artisan tinker --execute="echo count(app(App\Services\Timetable\TimetableService::class)->forDay(App\Models\Student::first(), now()));"` (người dùng đã chạy ra 4). **Chưa có gì để xem bằng mắt.**

**Khi chạy serve sẽ thấy (sau bước 2a):** đăng nhập `HS001` (hoặc `PH001`) → mục "Thời khóa biểu" ở menu trái giờ bấm được và được đánh dấu đang xem → trang "Thời khóa biểu" có dòng "Tuần dd/mm/yyyy – dd/mm/yyyy", ba liên kết Tuần trước, Tuần này, Tuần sau, và sáu thẻ thứ Hai đến thứ Bảy (thẻ hôm nay ghi "(hôm nay)"). Mỗi tiết hiện tên môn, "Tiết N · 07:00–07:45", giáo viên, phòng; lớp 12A1 trong ngày chạy seeder có ba tiết đặc biệt (một tiết "Nghỉ" kèm ghi chú, một tiết "Dạy thay", một tiết "Đổi phòng"). Tuần nằm ngoài học kỳ hoặc chủ nhật thì hiện "Không có tiết học." Gõ `?date=2026-11-23` vào địa chỉ để xem tuần chứa ngày đó; ngày sai thì dùng tuần này. Khối "Lịch học hôm nay" ở Tổng quan vẫn "Chưa có dữ liệu" cho tới bước 2b. **Người dùng chưa xem bằng mắt.**

**Khi chạy serve sẽ thấy (sau bước 2b):** đăng nhập `HS001` (hoặc `PH001`) → trang Tổng quan, khối "Lịch học hôm nay" (không còn "Chưa có dữ liệu") hiện các tiết của hôm nay: mỗi tiết có tên môn, "Tiết N · 07:00–07:45", giáo viên, phòng; lớp 12A1 trong ngày chạy `TimetableSeeder` có ba tiết đặc biệt (Nghỉ kèm ghi chú, Dạy thay, Đổi phòng); có liên kết "Xem cả tuần" sang trang Thời khóa biểu. Chủ nhật hoặc ngày không có tiết thì hiện "Hôm nay không có tiết học." (nếu hôm nay là ngày khác ngày chạy seeder thì ba tiết đặc biệt không còn; chạy lại `php artisan db:seed --class=TimetableSeeder` để có ngày mới). Khối này hiện kể cả khi học sinh chưa có điểm công bố. **Người dùng chưa xem bằng mắt.**

**Khi chạy serve sẽ thấy (sau nhóm 3):** chưa có gì mới trên trình duyệt vì nhóm 3 chưa có route hay giao diện. Dữ liệu đã sẵn trong CSDL phát triển: 108 bài tập cho 12 lớp năm 2026-2027 (lớp 12A1 có 9 bài; `HS001` có 5 bài sắp đến hạn và 4 bài đã quá hạn chưa hoàn thành). Kiểm bằng lệnh: `php artisan tinker --execute="echo count(app(App\Services\Homework\HomeworkService::class)->forStudent(App\Models\Student::first())['upcoming']);"` (người dùng đã chạy ra 5). **Chưa có gì để xem bằng mắt.**

**Khi chạy serve sẽ thấy (sau nhóm 4):** đăng nhập `HS001` (hoặc `PH001`) → mục "Bài tập" ở menu trái giờ bấm được và được đánh dấu đang xem → trang "Bài tập" có dòng "Bài tập của lớp 12A1" và hai thẻ: "Sắp đến hạn" (dữ liệu mẫu: 5 bài, mỗi bài có tên môn, giáo viên, "Hạn dd/mm/yyyy 17:00", mô tả; bài đã xong có chữ "Đã hoàn thành") và "Đã quá hạn" (4 bài chưa hoàn thành, mỗi bài có chữ "Đã quá hạn"). Không có bài thì hiện câu nhắc nhẹ. Nếu hạn đã lệch so với hôm nay thì chạy lại `php artisan db:seed --class=HomeworkSeeder`. **Người dùng đã mở trang một lần (gặp lỗi cú pháp Blade, đã sửa) nhưng chưa xem bằng mắt bản đã sửa.**

**Khi chạy serve sẽ thấy (sau nhóm 5):** chưa có gì mới trên trình duyệt: trang `/thong-bao` vẫn ghi "Chưa có thông báo nào." và chuông vẫn số 0 (nhóm 6 mới làm). Dữ liệu được sinh ngầm: đăng nhập `GV001`, mở bảng điểm có điểm nháp, bấm "Công bố N điểm nháp", rồi kiểm bằng lệnh `php artisan tinker --execute="echo App\Models\AnnouncementRecipient::count();"` (số người nhận bằng số tài khoản học sinh và phụ huynh có điểm vừa công bố, tối đa 2 mỗi học sinh). **Chưa có gì để xem bằng mắt.**

## Thẻ 8 - Trợ lý AI: XONG (6 nhóm; commit 62 đến 68)

Các nhóm: 1 XONG (`bc018ce`); 2 XONG (`f1e2230`); 3 XONG; 4 XONG; 5 XONG (trang chat); **6 chia hai phần:** **6a XONG** (`AiToggleService`, `SchoolPolicy::manageAi`, nhật ký, `AiSeeder`, 7 test); **6b XONG:** trang admin bật/tắt AI (request, controller, route `admin.ai.*`, view `admin/ai/index`, mục menu admin, `AdminAiSettingsTest`). Thiết kế 6a (AI tự quyết, chưa ai duyệt): bật hoặc tắt luôn ghi dòng `settings` riêng của trường (ghi đè dòng chung); nhật ký `activity_logs` chỉ ghi khi giá trị hiệu lực thật sự đổi; quyền chỉ admin cùng trường.

**Khi chạy serve sẽ thấy (sau nhóm 5):** mục "Trợ lý AI" ở menu trái của học sinh bấm được và được đánh dấu đang xem. Khi chưa có dòng `ai.enabled`, trang chỉ ghi "Trợ lý AI đang tắt.". Để thử chat thật, bật công tắc bằng một lệnh tinker (xem lệnh ở dưới), đăng nhập `HS001`, mở "Trợ lý AI", gõ câu hỏi, bấm "Gửi": trang tải lại kèm câu trả lời của Gemini và cuộc trò chuyện hiện ở danh sách cuối trang. Phụ huynh (`PH001`) không có mục chat hoạt động: gõ thẳng địa chỉ thì 403. Nếu hiện "Trợ lý AI đang bận..." thì xem `storage/logs/laravel.log` (dòng "Tro ly AI loi"): lỗi 400/403 thường do khóa hoặc tên mô hình, lỗi `cURL error 60` thì đặt `curl.cainfo` trong `php.ini`. **Người dùng chưa xem bằng mắt và chưa gọi Gemini thật.**

**Khi chạy serve sẽ thấy (sau nhóm 6a):** vì đã chạy `AiSeeder`, trang "Trợ lý AI" của `HS001` không còn ghi "Trợ lý AI đang tắt." mà hiện khung chat và form "Gửi câu hỏi"; gõ câu hỏi, bấm "Gửi" thì gọi Gemini thật (cần `GEMINI_API_KEY` và `GEMINI_MODEL` đúng trong `.env`; lỗi thì xem `storage/logs/laravel.log`). Chưa có trang admin để bật hoặc tắt (nhóm 6b). Muốn tắt tạm: `php artisan tinker --execute="App\Models\Setting::where('setting_key','ai.enabled')->update(['setting_value'=>'0']);"`. **Người dùng chưa xem bằng mắt và chưa gọi Gemini thật.**

**Khi chạy serve sẽ thấy (sau nhóm 6b):** đăng nhập `admin` → thanh menu có thêm "Trợ lý AI" → trang hiện "Trạng thái hiện tại: Đang bật" (do `AiSeeder`) và nút "Tắt Trợ lý AI"; bấm thì tải lại kèm "Đã tắt Trợ lý AI.", trạng thái thành "Đang tắt", nút đổi thành "Bật Trợ lý AI". Khi tắt, học sinh `HS001` vào "Trợ lý AI" chỉ thấy "Trợ lý AI đang tắt."; bật lại thì có khung chat. Mỗi lần đổi giá trị ghi một dòng `activity_logs` (`ai.enabled` hoặc `ai.disabled`); bấm đặt lại cùng giá trị thì không ghi thêm. Phụ huynh, giáo viên, học sinh gõ `/quan-tri/tro-ly-ai` bị 403. **Người dùng chưa xem bằng mắt và chưa gọi Gemini thật.**

## Thẻ 9 - Admin nhập danh sách học sinh từ CSV: XONG (nhóm 1 đến 5 xong, nhóm 6 đọc .xlsx BỎ)

Thiết kế do AI tự quyết, chưa ai duyệt. Không thêm bảng hay migration. Chỉ tạo mới: mỗi dòng CSV tạo hồ sơ học sinh, xếp vào lớp của năm học hiện tại, kèm tài khoản `HS<mã>` và `PH<mã>` với mật khẩu ngẫu nhiên (hiện một lần ở trang kết quả, có nút tải CSV). Hai bước: tải lên chỉ kiểm tra và hiện lỗi từng dòng; bấm xác nhận mới ghi, tất cả hoặc không gì cả trong một transaction. Chỉ admin cùng trường được nhập; ghi `activity_logs`. CSV làm trước, .xlsx để nhóm cuối (tùy chọn).

Các nhóm:

1. **Xong (commit "The 9 nhom 1"):** `config/import.php`, `StudentImportRow`, `StudentImportParser`, `StudentImportParserTest` (10 test).

2. **Xong (commit "The 9 nhom 2"):** `StudentImportReport`, `StudentImportValidator` (mã trùng trong tệp và trong trường, tên đăng nhập `HS`/`PH` đã tồn tại, lớp không có trong năm học hiện tại, trường chưa có năm học hiện tại) + `StudentImportValidatorTest` (8 test).

3. **Xong (commit "The 9 nhom 3"):** `StudentImportResult`, `StudentImportService` (kiểm quyền, kiểm lại cả tệp trong transaction, mật khẩu ngẫu nhiên 10 ký tự, ghi `activity_logs`), `SchoolPolicy::importStudents`, `ActivityAction::StudentsImported` + `StudentImportServiceTest` (8 test).

4. **Xong (hai commit "The 9 nhom 4"):** request, controller tải lên và xem trước, route, view, menu admin, `AdminStudentImportTest` (17 test).

5. **Xong (5a và 5b).**

6. **BỎ (29/11/2026):** đọc .xlsx; CSV đã đủ dùng.

**Khi chạy serve sẽ thấy (sau 5a):** đăng nhập `admin` → thanh menu có "Nhập học sinh" → trang có hướng dẫn cột, liên kết "Tải tệp CSV mẫu" và form tải lên. Chọn tệp CSV rồi bấm "Tải lên và kiểm tra" → trang xem trước hiện tổng số dòng, số dòng hợp lệ, số dòng lỗi, bảng từng dòng (dòng lỗi ghi lý do). Nếu mọi dòng hợp lệ thì có nút "Xác nhận nhập N học sinh"; bấm thì ghi vào CSDL và chuyển sang trang kết quả: bảng tài khoản `HS<mã>`, `PH<mã>` kèm mật khẩu ngẫu nhiên và nút "Tải CSV tài khoản và mật khẩu". CSV chỉ tải được một lần; trang kết quả mở lại khi chưa tải thì vẫn còn, tải rồi thì hệ thống đưa về trang tải lên. **Người dùng chưa xem bằng mắt.** Muốn thử nhanh: tải CSV mẫu, đổi cột `lop` cho khớp tên lớp có thật (dữ liệu mẫu có 12A1 đến 12A4, 11A1 đến 11A4, 10A1 đến 10A4) và đổi mã `001`, `002` thành mã chưa dùng (dữ liệu mẫu đã có 001 đến 450, ví dụ dùng 901, 902).

## Thẻ 10 - Triển khai chạy thật: XONG phần code và test (nhóm 1 đến 4b); còn lỗi chạy thật db:backup trên máy phát triển

Thiết kế do AI tự quyết, chưa ai duyệt.

1. **Xong:** dọn tệp tạm nhập danh sách (lệnh `import:clean-temp`, lịch hằng ngày, giữ 24 giờ).

2. **Xong:** cấu hình chạy thật trong code: `APP_FORCE_HTTPS` (ép URL https), `TRUSTED_PROXIES` (tin proxy ngược), khối ghi chú `.env` chạy thật trong `.env.example`. Các giá trị `APP_ENV=production`, `APP_DEBUG=false`, `APP_KEY`, `SESSION_SECURE_COOKIE=true`, `APP_URL=https://...`, CSDL riêng chỉ `migrate --force` (không seed), khóa Gemini mới chỉ trong `.env` là việc đặt ở máy chủ, ghi vào `docs/TRIEN_KHAI.md` (nhóm 4) và lệnh kiểm tra ở nhóm 3 sẽ báo nếu sai.

3. **Xong:** lệnh `php artisan deploy:check` kiểm APP_ENV, APP_DEBUG, APP_KEY, APP_URL https, SESSION_SECURE_COOKIE, APP_FORCE_HTTPS, tên CSDL không kết thúc `_test`, khóa Gemini (chỉ cảnh báo, không in giá trị). Có lỗi thì thoát mã 1.

4. **XONG (4a và 4b).** 4a: `TRUSTED_PROXIES` đọc ở `config/security.php`, áp bằng `TrustProxies::at()` trong `AppServiceProvider::boot`. 4b: lệnh `db:backup` (`DatabaseBackupService`, `config/backup.php`), lịch 02:00 hằng ngày, `docs/TRIEN_KHAI.md` (`.env` chạy thật, cài đặt, bộ lập lịch, sao lưu, khôi phục, kiểm tra sau triển khai). Bản sao lưu ghi vào đĩa `local`, tức `storage/app/private/backups` (Laravel 12). Giữ 14 ngày, dọn chỉ sau khi sao lưu thành công. Thiết kế do AI tự quyết, chưa ai duyệt.

**Khi chạy serve sẽ thấy:** không có gì mới trên giao diện. Chạy `php artisan import:clean-temp` in "Da xoa N tep tam." Tệp CSV tải lên rồi bỏ dở sẽ bị xóa sau 24 giờ khi có bộ lập lịch. Nhóm 2 cũng không có gì mới trên giao diện: mặc định `APP_FORCE_HTTPS` tắt nên máy phát triển chạy như cũ. Nhóm 3: chạy `php artisan deploy:check` in từng dòng `[OK]`, `[CANH BAO]` hoặc `[LOI]` rồi kết luận. Trên máy phát triển ra 5 `[LOI]` (đúng dự kiến, vì máy này không phải máy chạy thật); trên máy chủ thật sau khi đặt `.env` đúng thì phải ra "San sang chay that.". Không có gì mới trên giao diện web.

**Số đo:** bcrypt rounds=12 mất 196 ms mỗi mật khẩu trên máy phát triển, nên nhập 500 dòng (1000 mật khẩu) mất khoảng 196 giây; do đó `max_rows` là 500.

## Thẻ 10b - Điểm học tập của học sinh và dọn menu: XONG (nhóm 1, 2a, 2b)

Thiết kế do AI tự quyết, chưa ai duyệt. Không thêm bảng hay migration.

* **Nhóm 1 (XONG):** ẩn mục "Trợ lý AI" ở menu của phụ huynh và admin (phụ huynh bấm vào chỉ gặp 403). Việc cho phụ huynh dùng AI là đổi quy tắc quyền, cần người dùng quyết; mặc định là không.

* **Nhóm 2a (XONG):** `StudentScoreTableService` dựng bảng điểm (xem BOI_CANH.md mục 4 và 6).

* **Nhóm 2b (XONG):** route `student.scores`, `StudentScoreController`, view `student/scores.blade.php`, menu "Điểm học tập", `StudentScoresTest` (11 test).

* **Khi chạy serve sẽ thấy (sau 2b):** đăng nhập `HS001` (hoặc `PH001`) → mục "Điểm học tập" ở menu trái bấm được và được đánh dấu đang xem → trang "Điểm học tập" có dòng "Đang xem: Học kỳ N · năm học", hàng liên kết chọn học kỳ (gồm cả năm học trước), bảng môn tính điểm (cột TX1..TXn, GK, CK, ĐTB; ô chưa có điểm là "—"; ĐTB tạm tính ghi "(tạm tính)"), dòng "Điểm trung bình chung" và bảng môn nhận xét (Đạt, Chưa đạt, Chưa có). Dữ liệu mẫu: học kỳ 1 năm 2026-2027 có điểm TX và một phần GK đã công bố, chưa có CK, nên hầu hết ĐTB đang là tạm tính; học kỳ 2 năm 2025-2026 đầy đủ điểm. Học kỳ chưa có điểm công bố hiện "Chưa có dữ liệu". **Người dùng chưa xem bằng mắt.**

## Các thẻ nhiệm vụ sau (mỗi thẻ một cuộc chat riêng)

 5. **Xong:** Phân tích học tập và cảnh báo.

 6. **Xong:** Mục tiêu học tập và điểm tổ hợp (xem mục Thẻ 6 ở trên; học sinh đặt được mục tiêu, chọn được tổ hợp; có dữ liệu mẫu `GoalSeeder`).
    6b. **Xong (nhóm 1, 2, 3a, 3b):** Bỏ bắt buộc đổi mật khẩu và thêm trang Cá nhân (xem mục Thẻ 6b ở trên).

 7. **Xong (nhóm 1 đến 6):** Thời khóa biểu, bài tập, thông báo (xem mục Thẻ 7 ở trên; có thời khóa biểu, bài tập, thông báo mẫu).

 8. **Xong (nhóm 1 đến 6b):** Trợ lý AI dùng Google Gemini (chỉ đọc điểm đã công bố; có công tắc bật/tắt); xem mục Thẻ 8.

 9. **XONG (nhóm 1 đến 5; nhóm 6 .xlsx bỏ):** Admin nhập danh sách học sinh từ CSV.

10. **XONG phần code và test (nhóm 1 đến 4b); còn lỗi chạy thật db:backup (xem Lưu ý còn mở):** Triển khai chạy thật; xem mục Thẻ 10.

10b. **XONG** (nhóm 1, 2a, 2b).

11. **Làm lại giao diện một lần và thêm JavaScript hiệu ứng** (người dùng quyết định 15/11/2026): lưu ô điểm không tải lại trang, di chuyển ô bằng phím mũi tên, biểu đồ mượt, hiệu ứng hiện thẻ, chế độ tối cho giao diện giáo viên, dropdown đẹp cho bộ lọc Tổng quan. Giữ: tắt hiệu ứng khi "giảm chuyển động", `aria-label` và bàn phím, trang dùng được khi JavaScript lỗi, thư viện nạp bằng CDN.

## Việc nên làm ngay khi chuyển sang tài khoản hoặc cuộc chat khác

1. Commit hai file tài liệu và script gộp, không `git add .`.

2. Chạy `powershell -ExecutionPolicy Bypass -File docs\tao-code-tham-khao.ps1` (thêm `-GonNhe` nếu quá lớn) rồi tải `storage\app\CODE_THAM_KHAO.md` lên; Project knowledge chỉ cần ba file `BOI_CANH.md`, `TIEN_DO.md`, `CODE_THAM_KHAO.md` (xóa bản cũ cùng tên).

3. Kiểm tra: dòng đầu ghi lần 13 ngày 29/11/2026; `CODE_THAM_KHAO.md` phải có `StudentScoresTest.php`. Người dùng gửi kết quả `git --no-pager log --oneline -3` và `git status --short` ngay trong câu mở đầu.

## Lưu ý còn mở

* (Thẻ 3) Người dùng chưa thử bằng mắt các nút Công bố, Thu hồi và trang admin khóa học kỳ (mới có test HTTP). Người dùng sẽ test tổng thể khi web xong.

* (Thẻ 3) Bấm "Công bố" là công bố ngay, chưa có hộp xác nhận (cần JavaScript, Thẻ 11).

* (Thẻ 3) `activity_logs.ip_address` đang để trống khi khóa, mở khóa.

* (Thẻ 3) `ScoreEntryService::save` kiểm khóa học kỳ trên bản đã nạp sẵn, không khóa dòng học kỳ: nếu giáo viên lưu đúng lúc admin bấm khóa có thể lọt một ô nháp (xác suất rất thấp).

* (Thẻ 3) Khóa học kỳ không tự công bố: các ô nháp còn lại là nháp mãi cho đến khi mở khóa.

* (Thẻ 3) Chưa có cách admin sửa điểm đã công bố trực tiếp (giáo viên nghỉ việc): phải mở khóa rồi nhờ giáo viên được phân công thu hồi.

* (Thẻ 3) Chưa thông báo cho học sinh và phụ huynh khi điểm bị thu hồi; thu hồi chỉ từng ô.

* (Thẻ 3) `ScoreAuditLog` chưa cast `action` sang enum.

* (Thẻ 3) Admin chưa có trang tổng quan riêng; chính sách công bố, thu hồi, khóa chưa được giáo viên hay nhà trường duyệt.

* Truy cập chéo trả 403 ở `EnsureRole` và `can:` (lộ việc hồ sơ có tồn tại). Trong `TeacherScoreController`, `store` và `destroy` trả 404 khi dữ liệu không khớp phân công; riêng `show` với học kỳ ngoài danh sách thì dùng học kỳ mặc định. Chưa thống nhất 404 hay 403.

* Nút "Nhập điểm" ở trang chủ giáo viên mới được kiểm bằng tay, chưa có test riêng.

* Giao diện giáo viên: AI chưa đọc lại bản người dùng đã đổi; từng thấy thanh cuộn dọc nhỏ lọt trong thẻ bảng. Từng đưa giao diện cho AI khác (Gemini) sửa; nếu nhận bản trả về phải so với kho, kiểm không mất `@csrf`, không đổi tên trường form, không thêm JavaScript, không mất `aria-label`.

* Tên giáo viên mẫu `GV001`: đã đưa lệnh đổi thành "Nguyễn Trung Kiên"; chưa xác nhận đã chạy; `migrate:fresh --seed` đưa về như cũ.

* `is_active` mới kiểm lúc đăng nhập; chưa rõ tài khoản bị vô hiệu hóa giữa chừng có bị đá khỏi phiên đang mở không.

* `User::child()` là `hasOne`: mỗi phụ huynh chỉ lấy được một con ở trang chủ; nếu có phụ huynh nhiều con thì đổi quan hệ và thêm trang chọn con.

* Học sinh đã rời lớp (`class_students.left_at`) vẫn được giáo viên xem, nhập điểm và hiện trong bảng điểm; chưa quyết định loại ra, chưa có test.

* `StudentPolicy::view` cho giáo viên chỉ xét năm học hiện tại; `ScorePolicy` xét theo năm học của học kỳ; `TeachingAssignmentPolicy` và `SemesterResolver` xét năm học hiện tại.

* `ScoreSheetService::build` ném `InvalidArgumentException` nếu học kỳ khác năm học của lớp (hiện không xảy ra).

* Dữ liệu mẫu có thể còn điểm 2 chữ số thập phân; `ScoreSeeder` nên sinh 1 chữ số nếu muốn đúng quy chuẩn.

* Mọi code do AI viết chưa từng được AI chạy thử; chỉ tin kết quả người dùng đã chạy (378 test qua ngày 24/11/2026 là kết quả người dùng chạy thật).

* Bài học: AI từng gửi gói zip ghi đè nhầm `StudentPolicy.php` và `routes/web.php` (làm từ bản tài liệu cũ); luôn đọc bản trên ổ cứng hoặc `git status` trước khi ghi đè. Ngày 15/11/2026 từng có view tồn tại trên ổ cứng (chưa commit) trong khi tài liệu ghi chưa có.

* Giao diện auth còn việc tinh chỉnh sau (đã hoãn): thanh cuộn dọc ở trang đổi mật khẩu khi cửa sổ thấp, độ đậm viền ô nhập, kiểm thẻ đã nằm giữa màn hình chưa.

* (Thẻ 6b nhóm 1) Không còn tài khoản nào bị buộc đổi mật khẩu; migration vẫn để mặc định `true` (Factory và Seeder luôn đặt false nên không ảnh hưởng).

* (Thẻ 6b nhóm 2) Học sinh hoặc phụ huynh không có hồ sơ học sinh thì `/ca-nhan` trả 403 (layout học sinh cần hồ sơ).

* `ProfileController` gọi `DashboardService::build` chỉ để layout có `$d` (hơi thừa, như trang Mục tiêu). Lỗi đổi mật khẩu nằm ở `$errors` mặc định nên ở trang học sinh hiện nhờ khối lỗi trong view; kiểm bằng mắt. Form đổi mật khẩu dùng ô thường, không có nút con mắt (partial `password-field` cần `auth.css` và `password-toggle.js`). Chưa có test kiểm phần lỗi sai mật khẩu hiện ra ở trang Cá nhân (test sai mật khẩu ở `PasswordChangeTest` chỉ kiểm `assertSessionHasErrors`).

* (Thẻ 6b nhóm 3a) Menu thả xuống `<details>` chưa xem bằng mắt (vị trí xổ ở ba cỡ màn hình, chồng lớp với thanh `.tb` sticky, nút Đăng xuất trong menu); không tự đóng khi bấm ra ngoài (cần JavaScript, Thẻ 11). `StudentLayoutTest` và test menu của `ProfileTest` kiểm HTML bằng chuỗi và regex nên nhạy với việc đổi HTML. Mục "Cá nhân" ở menu trái dùng nhánh riêng trong vòng lặp menu vì `profile.show` không có tham số `student`.

* (Thẻ 6b nhóm 3b) Chuông ở layout học sinh đổi từ `<button>` sang `<a>`: **chưa xem bằng mắt** (viền, con trỏ, vị trí huy hiệu có thể lệch); mục "Thông báo" ở menu thả xuống giáo viên và admin cũng chưa xem. Giáo viên và admin chưa có chuông trên thanh đầu trang (AI tự quyết, chưa ai duyệt). `NotificationPageTest` kiểm chuông bằng regex (`<a class="bell" href=...` rồi `aria-current`) nên nhạy với việc đổi HTML. `match` chọn layout và hồ sơ lặp ở `ProfileController` và `NotificationController` (cân nhắc tách khi có thẻ thứ ba cần dùng). Trang Thông báo cũng gọi `DashboardService::build` chỉ để layout có `$d` (hơi thừa).

* Các mục "chưa kiểm chứng" ở `BOI_CANH.md` mục 7 cần được xác nhận; riêng quy tắc làm tròn và "điểm lấy 1 chữ số thập phân" chưa đối chiếu văn bản gốc Thông tư 22.

* Khi tải file từ chat về, từng đặt nhầm nội dung vào sai file (gây lỗi "Cannot declare class"); kiểm tên file và dòng `namespace`. Khi `git add` nhiều file, đặt tất cả đường dẫn trên một dòng; từng gõ lẫn dòng khi chép nhiều lệnh trong một khung, nên từ nay mỗi lệnh một khung.

* (Thẻ 4) ĐTB chung chỉ tính các môn có điểm đã công bố; chưa biết học sinh phải học bao nhiêu môn (môn tự chọn theo từng học sinh chưa làm), nên khi mới có vài môn thì ĐTB chung chưa đủ ý nghĩa.

* (Thẻ 4) Học sinh không có lớp trong một năm học, hoặc môn chưa có số tiết ở khối đó, thì ĐTB môn luôn là tạm tính.

* (Thẻ 4) Trang Tổng quan và layout mới có test HTTP; **người dùng chưa xem bằng mắt** (biểu đồ Chart.js, hàm `draw()`, hai dãy liên kết lọc, vị trí nút Đăng xuất ở ba cỡ màn hình; test không chạy JavaScript hay CSS). Bộ lọc dùng lại `.filters` và `.btn` của `student.css`, có thể chưa đẹp; không trau chuốt vì giao diện sẽ làm lại (Thẻ 11).

* (Thẻ 4) `DashboardService` lấy lớp từ `class_students` của năm học chứa kỳ đang xem; nếu có nhiều dòng lớp trong cùng năm học thì lấy dòng đầu (chưa có test).

* (Thẻ 4) Ô `.me` ở góc phải từ nhóm 3a là `<summary>` của menu thả xuống. Nhãn nút ở trang chủ vẫn ghi "Xem trang Tổng quan (dữ liệu mẫu)" dù đã dùng số thật: sửa nhãn khi làm giao diện (Thẻ 11) hoặc sớm hơn nếu người dùng muốn.

* (Thẻ 4) Test `StudentLayoutTest` và test menu của `StudentAnalysisTest` kiểm HTML bằng chuỗi và regex nên nhạy với việc đổi HTML (ví dụ thuộc tính `aria-hidden="true">TS</span>`, thứ tự `href` rồi `aria-current`); khi làm lại giao diện ở Thẻ 11 phải sửa test cho khớp.

* (Thẻ 5) Khối "Cần quan tâm" và trang Phân tích dùng lớp `.alert` có sẵn của `student.css` (cùng kiểu với `a-warn`, `a-goal`) và `.a-bad` mới thêm; chưa xem bằng mắt, không trau chuốt vì giao diện làm lại ở Thẻ 11.

* (Thẻ 5) Trang Phân tích hiện chỉ lặp lại danh sách cảnh báo của Tổng quan kèm dòng tóm tắt; chưa có biểu đồ hay phân tích sâu hơn (xu hướng nhiều kỳ, so với điểm lớp, môn nhận xét). Bộ lọc dùng lại `.filters` và `.btn` nên có thể chưa đẹp.

* (Thẻ 5) Ngưỡng đạt 5,0 áp cho mọi môn như nhau; thực tế có thể khác theo môn hoặc cách xếp loại, cần giáo viên xác nhận. Ngưỡng nằm ở `config/grading.php` (mục `analysis`) nên đổi một chỗ.

* (Thẻ 5) `InsightDetector` chỉ so với kỳ liền trước trong danh sách kỳ có điểm (có thể là kỳ của năm học trước); chưa có phân tích xu hướng nhiều kỳ, so với điểm lớp hay cảnh báo môn nhận xét.

* (Thẻ 5) `InsightDetectorTest` dùng `new Semester()` không lưu CSDL và kế thừa `Tests\TestCase` (không dùng `RefreshDatabase`); đã chạy thật và qua.

* `git add` báo "CRLF will be replaced by LF" cho file tạo trên Windows: chỉ là cảnh báo (lại thấy ở Thẻ 6 nhóm 3); chưa có `.gitattributes`, cân nhắc sau.

* `git status` còn file lạ chưa theo dõi (`app/Policies/hoc-tap-thpt - Shortcut.lnk`) và hai file `docs/BOI_CANH_2011.md`, `docs/TIEN_DO_2011.md` đã xóa trên ổ nhưng chưa commit việc xóa: bỏ qua, không `git add .`; cân nhắc xóa file `.lnk` hoặc thêm vào `.gitignore`.

* Bài học: trong test, mỗi lớp tạo cùng một năm học phải có tên khác nhau; số kỳ vọng AI tính tay có thể sai; khi đổi thiết kế hiển thị phải rà các test cũ còn khẳng định hành vi cũ.

* (Thẻ 6) Khối mục tiêu và tổ hợp đã gắn vào Tổng quan (nhóm 3) và có trang đặt mục tiêu, chọn tổ hợp (nhóm 4); chưa xem bằng mắt. Tổng tổ hợp hiện dạng "7,9 / 30,0" vì `MAX_TOTAL` là `'30.0'`. `DashboardService` luôn tính tổ hợp kể cả khi chưa có điểm kỳ nào.

* (Thẻ 6) `GoalSeeder` đã có mục tiêu và tổ hợp mẫu cho 5 học sinh đầu (xem bước 4d). `StudentSubject` (môn tự chọn của học sinh) chưa dùng.

* (Thẻ 6) Điểm tổ hợp là điểm THAM KHẢO từ điểm học tập đã công bố, không phải điểm xét tuyển; công thức cả năm vẫn chưa đối chiếu văn bản gốc Thông tư 22. Nếu tổ hợp có môn không thuộc môn tính điểm của học sinh thì sẽ luôn báo thiếu môn đó.

* (Thẻ 6) `goals_unique_target` không chặn trùng khi có cột NULL (MySQL); `GoalService` (bước 4a, đã có test) tự chống trùng bằng code và khóa dòng học sinh. `GoalProgressService` hiện giả định tối đa một mục tiêu cho mỗi cặp (học kỳ, môn); nếu có nhiều mục tiêu ĐTB chung trong một kỳ thì `trend['goal']` lấy cái đầu tiên.

* (Thẻ 6) `GoalService` đã kiểm `school_id` của học kỳ và môn (lấy `school_id` mục tiêu từ học sinh); `StudentCombination` không có `school_id` và `combinations` là danh mục chung nên chỉ kiểm tổ hợp tồn tại.

* (Thẻ 6, 4a) `StudentPolicy::manage` chưa có test riêng, mới được kiểm gián tiếp qua `GoalServiceTest` và `CombinationChoiceServiceTest` (học sinh khác, phụ huynh, admin, giáo viên bị từ chối); cân nhắc thêm vào `StudentAccessTest` hoặc test mới.

* (Thẻ 6, 4a) Giới hạn mục tiêu 1,0 đến 10,0, tối đa 3 tổ hợp, và "học kỳ đã kết thúc thì không đặt mục tiêu mới" là lựa chọn của AI, chưa ai duyệt; hai giá trị đầu nằm ở `config/grading.php` (mục `goals`). Kiểm "đã kết thúc" dùng `today()` so với `semesters.end_date`.

* (Thẻ 6, 4a) Mục tiêu đã đặt cho học kỳ trước vẫn nằm trong CSDL nhưng không hiện (Tổng quan chỉ xét mục tiêu đúng kỳ đang xem); `GoalService::delete` không kiểm học kỳ đã kết thúc nên học sinh vẫn xóa được mục tiêu cũ (4b chưa có trang liệt kê mục tiêu kỳ cũ, cần quyết định).

* (Thẻ 6, 4a) Lựa chọn tổ hợp luôn lưu `academic_year_id` null, nên cột này chưa dùng trong UI; test `CombinationScoreServiceTest` vẫn kiểm trường hợp có năm học.

* (Thẻ 6, 4b) Trang Mục tiêu mới có test HTTP, **người dùng chưa xem bằng mắt**; form HTML thường, không trau chuốt (giao diện làm lại ở Thẻ 11). Ô chọn môn liệt kê mọi môn tính điểm của trường, chưa lọc theo khối của học sinh. `StudentGoalController::index` gọi `DashboardService::build($student)` chỉ để layout có `$d` (tính cả báo cáo điểm, hơi thừa; cân nhắc tách dữ liệu layout sau). Trang chưa hiện tiến độ mục tiêu (Tổng quan đã có). `?semester=` ngoài danh sách thì dùng kỳ mặc định khi xem, 404 khi ghi. Nút xóa vẫn còn ở học kỳ đã kết thúc (service cho phép xóa). Chưa có test riêng cho `?semester=` của trang Mục tiêu và cho việc ẩn form khi học kỳ đã kết thúc.

* Bài học (4b): test kiểm "không hiện form" không được tìm chuỗi URL trần vì URL trang xem trùng URL ghi và link menu; tìm `name="target_value"` hoặc `method="POST" action="..."`. Lần chạy đầu của 4b đỏ vì file `SaveGoalRequest.php` và dòng menu chưa được lưu vào ổ.

* (Thẻ 6, 4c) Trang Tổ hợp xét tuyển mới có test HTTP, **người dùng chưa xem bằng mắt**; form HTML thường, không trau chuốt (giao diện làm lại ở Thẻ 11). Ô chọn tổ hợp liệt kê mọi tổ hợp trong danh mục chung (`combinations`), chưa lọc theo môn học sinh có; nguồn "Cả năm" cần đủ điểm cả hai học kỳ nên thường hiện "Chưa đủ điểm" trong học kỳ 1. `StudentCombinationController::index` cũng gọi `DashboardService::build($student)` (tính cả báo cáo điểm, hơi thừa như trang Mục tiêu; cân nhắc tách dữ liệu layout sau). Trang chưa có test riêng cho việc phụ huynh và admin xem được danh sách tổ hợp có điểm (mới kiểm danh sách và ẩn form). `$files` của script gộp đang lặp bốn dòng 4b hai lần; bước 4c thêm bốn dòng mới vào mảng.

* CSS form đã commit ở `7523c13`, người dùng chưa xem bằng mắt.

* Bài học (6b): sau `git mv`, đường dẫn cũ không dùng được trong `git add -u` (báo "did not match any files"); chỉ cần `git add` đường dẫn mới. Kiểm lại bằng `git --no-pager log --oneline -4` và `git status --short` trước khi kết luận chưa commit.

* (Thẻ 7, nhóm 1) `TimetableLesson` dùng hằng chuỗi trùng giá trị enum `TimetableChangeType` và `TimetableService` so khớp bằng `$change->type->value`; nếu đổi giá trị enum phải đổi cả hằng (cân nhắc đổi sang dùng thẳng enum sau). `TimetableService::forDay` lấy lớp từ `class_students` của năm học chứa ngày đó; nếu một học sinh có nhiều dòng lớp trong cùng năm học thì lấy dòng đầu (giống `DashboardService::className`, chưa có test). Ngày nằm giữa hai học kỳ hoặc ngoài năm học thì trả danh sách rỗng (nghỉ hè, nghỉ giữa kỳ). Chưa xử lý nhiều thay đổi cho cùng một tiết trong cùng một ngày (ràng buộc `unique(timetable_entry_id, change_date)` đã chặn ở CSDL). `TimetableSeeder` đã nạp 600 tiết; khối "Lịch học hôm nay" ở Tổng quan vẫn hiện "Chưa có dữ liệu" cho tới nhóm 2. Ba thay đổi mẫu gắn với ngày chạy seeder (hôm sau không còn hiện; chạy lại seeder để có ngày mới). Seeder chưa có test riêng. Intelephense báo nhầm P1006 ở `$entry->changes` (Model có thuộc tính `$changes`), chạy thật đúng; có thể đổi sang `getRelation('changes')` nếu muốn hết báo đỏ.

* (Thẻ 7, bước 2a) Trang Thời khóa biểu mới có test HTTP, **người dùng chưa xem bằng mắt**; dùng lại `.grid`, `.card`, `.list`, `.chip`, `.filters`, `.btn` của `student.css`, không trau chuốt (Thẻ 11). Chỉ hiện thứ Hai đến thứ Sáu và thứ Bảy (không có Chủ nhật vì seeder không xếp). Controller gọi `forDay` sáu lần mỗi lần mở trang (mỗi lần vài truy vấn; chấp nhận được, có thể gộp sau). Tuần nằm giữa hai học kỳ hoặc ngoài năm học hiện rỗng. `?date=` sai thì dùng hôm nay, không báo lỗi.

* (Thẻ 7, bước 2b) Khối "Lịch học hôm nay" mới có test HTTP, **người dùng chưa xem bằng mắt**; dùng lại `.list`, `.row`, `.chip`, `a.btn` của `student.css`, không trau chuốt (Thẻ 11). `DashboardService::build` gọi `TimetableService::forDay` mỗi lần (vài truy vấn) ở mọi trang dùng `$d` (Cá nhân, Thông báo, Mục tiêu, Tổ hợp, Thời khóa biểu); cân nhắc tách dữ liệu layout sau. Test của khối này kiểm HTML bằng chuỗi nên nhạy với việc đổi HTML (Thẻ 11 phải sửa cho khớp). Hôm nay là Chủ nhật thì khối luôn rỗng vì seeder không xếp Chủ nhật.

* (Thẻ 7, nhóm 3) `HomeworkService` dùng `$now` đầy đủ giờ để chia hạn (bài hết hạn đúng lúc `$now` vẫn là "sắp đến hạn"); lớp lấy theo năm học chứa `$now` (nếu có nhiều dòng lớp trong cùng năm học thì lấy dòng đầu, chưa có test, giống `TimetableService`). Hạn nộp của bài tập mẫu tính theo ngày chạy `HomeworkSeeder`: hôm sau các bài lệch dần, chạy lại seeder để làm mới. Bài quá hạn đã hoàn thành không hiện (AI tự quyết, chưa ai duyệt). `HomeworkSeeder` chưa có test riêng. Chưa có giao diện bài tập (nhóm 4) nên chưa xem bằng mắt.

* (Thẻ 7, nhóm 4) Trang Bài tập mới có test HTTP; **người dùng chưa xem bằng mắt bản đã sửa**; dùng lại `.grid`, `.card`, `.list`, `.chip` của `student.css`, không trau chuốt (Thẻ 11). `StudentHomeworkController` cũng gọi `DashboardService::build($student)` chỉ để layout có `$d` (hơi thừa). Dòng "Bài tập của lớp {lớp}" sẽ ghi "lớp của bạn" nếu học sinh không có lớp (hơi gượng). Hạn nộp hiển thị theo múi giờ của ứng dụng. `StudentHomeworkTest` kiểm HTML bằng chuỗi và regex nên nhạy với việc đổi HTML (Thẻ 11 phải sửa cho khớp). Chưa có nút đánh dấu hoàn thành (thẻ sau).

* Bài học (Thẻ 7 nhóm 4): trong Blade không viết `@if` dính liền chữ (ví dụ `lớp@if`): Blade bỏ qua `@if` nhưng vẫn biên dịch `@endif`, gây "unexpected endif". Luôn đặt dấu cách hoặc dùng `{{ ... ?: ... }}`. Mỗi view mới cần một test HTTP mở trang để bắt lỗi kiểu này.

* (Thẻ 7, nhóm 5) Mỗi lần giáo viên bấm "Công bố" tạo MỘT thông báo cho cả lớp: công bố nhiều lần thì có nhiều thông báo; thông báo không ghi số điểm (AI tự quyết, chưa ai duyệt). Học sinh chưa có tài khoản hoặc chưa có phụ huynh thì bị bỏ qua; không có người nhận nào thì không tạo thông báo. `announceGrades` nạp học sinh bằng một `whereIn` không chia lô (lớp vài chục em, ổn). `createForUsers` không kiểm người nhận cùng trường với thông báo: người gọi chịu trách nhiệm. `list()` sắp theo `announcement_id` giảm dần, chưa phân trang. Chưa có route hay giao diện cho `markRead`. Giáo viên và admin không nhận thông báo điểm. Thu hồi điểm chưa thông báo cho học sinh.

* Bài học (Thẻ 7 nhóm 5): AI dự đoán 415 test, thực tế 416 vì thêm 7 test chứ không phải 6; số AI đếm tay có thể sai, chỉ tin kết quả chạy thật.

* (Thẻ 7, nhóm 6) Chuông chỉ đếm theo người đăng nhập (`Auth::user()`), nên `DashboardService::build` chỉ đúng khi gọi trong request có đăng nhập (ngoài request, như tinker hay seeder, trả 0). Thông báo hiển thị tối đa 20 cái mới nhất (`list` mặc định), chưa phân trang, chưa có nút "đánh dấu tất cả đã đọc". Nút đánh dấu đã đọc không có JavaScript nên tải lại cả trang. Giáo viên và admin chưa có chuông trên thanh đầu trang (đã ghi ở Thẻ 6b). `NotificationController` và `ProfileController` vẫn lặp đoạn `match` chọn layout và hồ sơ. `NotificationPageTest` kiểm HTML bằng chuỗi nên nhạy với việc đổi HTML (Thẻ 11 phải sửa cho khớp). Intelephense báo P1013 với `auth()->user()`: dùng facade `Auth::user()` thì hết.

* Bài học (Thẻ 7 nhóm 6): số test AI đếm tay (418 và 424) đã khớp kết quả chạy thật lần này, nhưng vẫn chỉ tin kết quả người dùng chạy.

* (Thẻ 7, 6c) `AnnouncementSeeder` xóa mọi thông báo của trường có `created_by` null rồi nạp lại: nếu sau này có thông báo hệ thống thật cũng để `created_by` null thì chạy seeder sẽ xóa luôn (chỉ ảnh hưởng môi trường phát triển vì seeder từ chối chạy ở production). `AnnouncementSeeder` chưa có test riêng. Nội dung thông báo mẫu cố định (Toán, học kỳ 1), không bám dữ liệu thật của lớp. `git add` vẫn cảnh báo CRLF thành LF với file mới (chỉ là cảnh báo).

* Cả Thẻ 7 (thời khóa biểu, bài tập, thông báo) do AI tự thiết kế, chưa được giáo viên hay nhà trường duyệt; giao diện làm lại ở Thẻ 11.

* (Thẻ 8) Khóa Gemini đầu tiên đã lỡ dán vào chat (28/11/2026): phải tạo khóa mới. Gói miễn phí Gemini có hạn mức và điều khoản dữ liệu chưa xác nhận; vì vậy không gửi họ tên, mã học sinh hay tên giáo viên. Khóa dạng `AQ.` khác dạng `AIza` thường gặp, nếu gọi lỗi 400 hoặc 403 thì kiểm lại khóa.

* (Thẻ 8, nhóm 1) `AiSettings::isEnabled` chạy một truy vấn mỗi lần gọi (chưa có cache, ổn vì chỉ gọi ở trang chat và lúc gửi tin). Các giới hạn trong `config/ai.php` là giá trị tạm của AI, chưa ai duyệt. Hai biến `.env` mới cần có ở máy thật; thiếu `GEMINI_API_KEY` thì `GeminiClient` (nhóm 3) phải báo lỗi nhẹ nhàng thay vì gọi mạng.

* (Thẻ 8, nhóm 2) Ngữ cảnh AI lấy từ `DashboardService::build`, nên mỗi lần chat phải tính cả báo cáo điểm (chấp nhận được, có thể cache sau). `kpis` chứa tên môn cao nhất, thấp nhất (tên môn không phải định danh nên được giữ). Văn bản tiếng Việt do AI tự soạn, chưa kiểm mô hình hiểu tốt đến đâu (xem khi có `GeminiClient`). Test kiểm không lộ định danh bằng chuỗi cố định; nếu sau này thêm trường mới vào `DashboardService` phải rà lại xem có lộ tên người không.

* (Thẻ 8, nhóm 3) Mô hình mặc định đổi sang `gemini-3.8-flash` (AI chưa kiểm được tên này có trong danh sách của khóa người dùng; kiểm trên Google AI Studio). `thinking_level` `low` có thể bị mô hình khác từ chối (lỗi 400): đặt `GEMINI_THINKING_LEVEL=` để trống thì không gửi. `GeminiClient` chưa có thử lại khi lỗi 429 hay 5xx (AI tự quyết, để `AiChatService` báo lỗi nhẹ nhàng). `AiException` cố ý không chứa khóa API hay nội dung phản hồi. Các test dùng `Http::fake` nên chưa từng gọi Gemini thật; chưa ai thử gọi thật. Nếu `.env` thật còn `GEMINI_MODEL=gemini-2.5-flash` thì sửa lại.

* (Thẻ 8, nhóm 4) `AiChatService` gọi mô hình NGOÀI transaction, chỉ lưu hội thoại và hai tin sau khi có câu trả lời (lỗi thì không lưu gì, không tính vào giới hạn ngày). Hai yêu cầu cùng lúc có thể vượt giới hạn ngày vài tin (không khóa). Tiêu đề hội thoại là 60 ký tự đầu của tin đầu tiên. Lịch sử gửi kèm cắt theo `history_messages` và bỏ tin trợ lý nằm đầu. System prompt tiếng Việt do AI tự soạn, chưa thử với Gemini thật; chưa ai gọi Gemini thật. Lỗi mô hình ghi vào log (`Log::warning`) không kèm khóa.

* (Thẻ 8, nhóm 5) Trang chat mới có test HTTP với `FakeAiClient`; **người dùng chưa xem bằng mắt và chưa gọi Gemini thật**. Form gửi tin tải lại cả trang (không JavaScript, chờ vài giây khi mô hình trả lời; có thể quá `timeout` 20 giây). Lịch sử hiện toàn bộ tin của cuộc đang mở (chưa phân trang), danh sách cuộc trò chuyện tối đa 20. Chưa có nút xóa cuộc trò chuyện. `index` gọi `DashboardService::build` chỉ để layout có `$d` (hơi thừa, như các trang khác). `throttle` đọc `config('ai.limits.throttle_per_minute')` lúc nạp route nên test không kiểm được giới hạn này. Test "lỗi hiện ở đầu trang" dựa vào flash session còn lại ở lần `get` kế tiếp (đã qua). Test của trang kiểm HTML bằng chuỗi nên nhạy với việc đổi HTML (Thẻ 11 phải sửa cho khớp).

* (Thẻ 8, nhóm 6a) Bật hoặc tắt luôn tạo dòng `settings` riêng của trường, nên sau lần đầu dòng chung (`school_id` null) không còn tác dụng với trường đó. `AiToggleService` khóa dòng trường nhưng `AiSettings::isEnabled` đọc không khóa (đủ dùng vì chỉ admin của trường thao tác). `AiSeeder` chưa có test riêng. Nhật ký bật/tắt chưa có chỗ xem trên giao diện.

* (Thẻ 8, nhóm 6b) Trang admin chỉ có một nút đảo trạng thái (POST, không JavaScript, không hộp xác nhận); chưa xem nhật ký bật/tắt trên giao diện; mới có test HTTP, chưa xem bằng mắt. Admin chưa có trang tổng quan riêng (menu chỉ có "Khóa điểm học kỳ" và "Trợ lý AI").

* (Thẻ 8, tổng) Chưa ai gọi Gemini thật: cần thử với `GEMINI_API_KEY` thật, kiểm tên mô hình `gemini-3.8-flash` trên Google AI Studio, và lỗi `cURL error 60` nếu có. Trước khi dùng dữ liệu thật phải xác nhận điều khoản dữ liệu của gói Gemini và căn cứ pháp lý (Nghị định 13/2023/NĐ-CP).

* (Thẻ 9, nhóm 1) `StudentImportParser` đọc toàn bộ tệp vào bộ nhớ (ổn với giới hạn 2 MB và 500 dòng). Dấu phân cách đoán theo dòng tiêu đề nên tệp mà tiêu đề không chứa dấu phân cách nào sẽ bị coi là phẩy. Ngày sinh chỉ nhận `dd/mm/yyyy` và `yyyy-mm-dd`; ô ngày bị Excel đổi sang số hoặc định dạng khác sẽ báo lỗi từng dòng. Mã học sinh chỉ chấp nhận chữ và số (mã có dấu gạch hoặc khoảng trắng bị từ chối), là lựa chọn của AI, chưa ai duyệt. Chưa kiểm tra tên trường có ký tự đặc biệt hay bắt đầu bằng `=` (CSV injection) vì chỉ đọc, chưa xuất tệp; cần chú ý khi làm nhóm 5 (tải CSV mật khẩu).

* (Thẻ 9, nhóm 2) `StudentImportValidator` đọc CSDL theo lô 500 mã. Tên đăng nhập `HS`/`PH` trùng với tài khoản của trường khác cũng bị coi là lỗi (vì `username` duy nhất toàn hệ thống). Học sinh đã có hồ sơ nhưng chưa có lớp thì vẫn bị coi là trùng mã (chỉ tạo mới, không sửa). Kiểm tra là ảnh chụp tại thời điểm xem trước: nếu có người tạo trùng giữa lúc xem trước và xác nhận thì nhóm 3 phải kiểm lại trong transaction (khóa duy nhất ở CSDL là chốt chặn cuối).

* (Thẻ 9, nhóm 3) Kiểm lại cả tệp trong transaction khiến việc xác nhận chậm hơn xem trước. Tên phụ huynh là "Phụ huynh {họ tên học sinh}" vì tệp không có tên phụ huynh. `activity_logs.ip_address` vẫn để trống (như Thẻ 3). Mật khẩu chữ chỉ có trong `StudentImportResult`: nhóm 5 phải hiện một lần và tải CSV ngay, không lưu lại (và phải chống CSV injection khi xuất: tiền tố ô bắt đầu bằng `=`, `+`, `-`, `@`).

* (Thẻ 9, nhóm 4 và 5a) Mật khẩu trong session đã được mã hóa bằng APP_KEY (5b); vẫn hiện trên màn hình trang kết quả và nằm trong session đến khi tải CSV, vào lại trang tải lên hoặc hết hạn. `confirm` đọc lại và kiểm lại cả tệp, rồi `StudentImportService` lại kiểm một lần nữa trong transaction (tốn thêm truy vấn, chấp nhận được). Giao diện chưa xem bằng mắt, không trau chuốt (Thẻ 11).

* (Thẻ 9) Tệp 500 dòng vẫn mất khoảng 196 giây trong một request; nếu nhà trường cần tệp lớn hơn thì dùng hàng đợi (queue), không nâng `max_rows`. Trong lúc băm, dòng trường bị khóa (`lockForUpdate`) nên thao tác khóa dòng trường khác (bật/tắt AI) phải chờ.

* (Thẻ 10, nhóm 1) Lịch dọn chỉ chạy khi có `php artisan schedule:run` mỗi phút (Task Scheduler của Windows hoặc cron); chưa cài. Lệnh dùng `lastModified` nên tệp đang xem trước quá 24 giờ cũng bị xóa (admin chỉ cần tải lại). Intelephense báo nhầm P1013 ở ba chỗ `assertExists`/`assertMissing` trong test, bỏ qua.

* (Thẻ 10, nhóm 2) `ForceHttpsTest` gọi `(new AppServiceProvider($app))->boot()` bằng tay và `URL::forceScheme` đặt trạng thái toàn cục; mỗi test của Laravel dựng lại ứng dụng nên không rò sang test khác (đã chạy thật, 559 qua). `trustProxies(at: null)` chưa thử với proxy thật; khi triển khai sau Nginx hoặc Cloudflare phải đặt `TRUSTED_PROXIES` đúng, đặt `*` chỉ an toàn khi máy chủ chỉ nhận lưu lượng qua proxy đó. `SESSION_SECURE_COOKIE` và `APP_URL` chỉ nằm trong ghi chú `.env.example`, chưa có lệnh nào kiểm (nhóm 3). Chưa có `docs/TRIEN_KHAI.md` (nhóm 4). Đây là thiết kế do AI tự quyết, chưa ai duyệt.

* (29/11/2026) Người dùng hỏi hai điều: (1) "Điểm học tập" chưa làm, đã xếp vào Thẻ 10b; (2) phụ huynh vào Trợ lý AI bị 403, đúng thiết kế Thẻ 8 nhưng menu vẫn hiện mục, sẽ ẩn ở Thẻ 10b nhóm 1. Người dùng chưa trả lời có muốn cho phụ huynh dùng Trợ lý AI không; mặc định của AI là không.

* (Thẻ 10, nhóm 3) `deploy:check` chỉ kiểm cấu hình qua `config()`, chưa kiểm `TRUSTED_PROXIES`, `LOG_LEVEL`, quyền ghi `storage`, việc bộ lập lịch có chạy, hay kết nối CSDL; chưa chạy thử trên máy chủ thật. Sẽ có điểm mù khi `config:cache`: `bootstrap/app.php` đọc `env('TRUSTED_PROXIES')` trực tiếp nên bằng null sau khi cache cấu hình (xử lý ở nhóm 4). ĐÃ XỬ LÝ ở 4a. Thiết kế do AI tự quyết, chưa ai duyệt.

* (Thẻ 10, nhóm 4a) `TrustProxies::at()` là trạng thái static, nên `TrustedProxiesTest` đặt lại trạng thái ở `setUp` và `tearDown`; cách `at()` nhận chuỗi "\*" hoặc danh sách IP cách nhau dấu phẩy được kiểm bằng test, chưa thử với proxy thật. `deploy:check` vẫn chưa kiểm `trusted_proxies`. Thiết kế do AI tự quyết, chưa ai duyệt.

* (Thẻ 10, 4b) **`php artisan db:backup` chạy thật trên máy phát triển CHƯA thành công** (29/11/2026): "mysqldump that bai (ma 1): The system cannot find the path specified." dù `.env` đã đặt `BACKUP_MYSQLDUMP_PATH=C:\xampp\mysql\bin\mysqldump.exe`. Chưa tìm nguyên nhân. Các hướng cần kiểm: biến `.env` chưa được đọc (đang `config:cache`?); `--result-file` trỏ vào thư mục chưa tồn tại hoặc đường dẫn gốc đĩa `local`; đường dẫn tệp thực thi trên ổ cứng. Test của 4b dùng hàm chạy giả nên không bắt được lỗi này. Phải chạy được một lần thật, và thử khôi phục từ bản sao lưu, trước khi dùng dữ liệu thật.

* (Thẻ 10, 4b) Bản sao lưu chứa dữ liệu cá nhân học sinh và bản băm mật khẩu; sao lưu cùng máy chủ không chống được hỏng ổ đĩa. `deploy:check` chưa kiểm sao lưu hay bộ lập lịch. `DatabaseBackupService` bỏ qua tham số `--routines` nếu người dùng CSDL thiếu quyền (chưa thử). Thiết kế do AI tự quyết, chưa ai duyệt.

* (Thẻ 10b, nhóm 1) Mục "Trợ lý AI" chỉ bị ẩn ở menu; phụ huynh gõ thẳng địa chỉ vẫn bị 403 (đúng thiết kế Thẻ 8). Việc cho phụ huynh dùng Trợ lý AI là đổi quy tắc quyền, cần người dùng quyết định; mặc định của AI là không.

* (Thẻ 10b, nhóm 2a) `StudentScoreTableService` gọi `StudentReportService::reports` (nạp mọi học kỳ) rồi chọn đúng kỳ, hơi thừa nhưng không tính điểm lặp. Bảng điểm hiện cả môn chưa có điểm công bố (ô trống); chưa xem bằng mắt vì chưa có giao diện. Lỗi `db:backup` vẫn chưa xử lý (người dùng sẽ nhắc).

* (Thẻ 10b, nhóm 2b) Trang Điểm học tập mới có test HTTP, **người dùng chưa xem bằng mắt**; bảng dùng style nội tuyến tối thiểu, không trau chuốt (Thẻ 11). Controller gọi `StudentScoreTableService::build`, vốn gọi `StudentReportService::reports` (nạp mọi học kỳ) rồi chọn đúng kỳ (hơi thừa) và `DashboardService::build` chỉ để layout có `$d`. Chưa có nút in hay xuất. Số cột TX theo môn nhiều cột nhất nên môn ít cột hơn hiện "—" ở cột thừa (hơi gượng ở môn 2 cột TX).