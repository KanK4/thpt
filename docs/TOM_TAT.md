# TÓM TẮT DỰ ÁN (đọc file này là đủ, KHÔNG đọc file nào khác trừ khi người dùng bảo)
Cập nhật: lần 2 ngày 13/12/2026, sau commit "Bao lich cho lop nhom 2 luot 1" ở 6508ac3. Nếu git log có commit mới hơn thì bản này đã cũ.

## Dự án
Hệ thống quản lý và phân tích học tập THPT, làm một mình. Laravel 12, Blade, Chart.js (CDN), Bootstrap 5.3.3 (CDN) cho giáo viên và admin. XAMPP ở E:\Code\App\Xampp, dự án ở E:\Code\Code\hoc-tap-thpt, gõ lệnh bằng PowerShell. 4 vai trò: admin, giáo viên, học sinh, phụ huynh. Chỉ có dữ liệu mẫu (trường THPT ABC, 450 học sinh).

## Trạng thái
Thẻ 1 đến 10b XONG (đăng nhập, phân quyền, nhập và công bố điểm, khóa học kỳ, Tổng quan, Phân tích, Mục tiêu, Tổ hợp, Thời khóa biểu, Bài tập, Thông báo, Trợ lý AI, nhập học sinh CSV, triển khai và sao lưu, Điểm học tập). Thẻ 11 (làm lại giao diện, 6 nhóm) code xong, đang chờ người dùng nghiệm thu tay trên trình duyệt (score-sheet.js, chế độ tối, giao diện ba vai trò ở máy tính và điện thoại). Mọi thiết kế do AI tự quyết, chưa ai duyệt.

### Việc đang làm: "Báo lịch cho lớp" (thay chức năng Bài tập cũ)
Yêu cầu người dùng:
- Giáo viên: trang "Báo lịch cho lớp". Chọn Lớp · Môn, Loại (Bài tập về nhà / Kiểm tra / Khác), nội dung, ngày, tiết (không bắt buộc), ghi chú. Bấm gửi thì học sinh và phụ huynh của lớp nhận thông báo. Giáo viên sửa hoặc xóa được mục mình đã gửi.
- Học sinh và phụ huynh: trang "Lịch bài tập & kiểm tra". Gom theo ngày, ngày gần nhất ở trên. Mỗi mục có nhãn loại, môn, giáo viên, nội dung, ghi chú. Ngày đã qua thu gọn ở cuối trang, ghi "Đã qua". BỎ hai nhãn "Đã hoàn thành" và "Đã quá hạn" (web không theo dõi việc làm bài).

Thiết kế AI đã chọn (chưa ai duyệt):
- Không tạo bảng mới. Dùng lại bảng `homeworks`, thêm 2 cột: `kind` (homework|test|other, mặc định homework) và `period_id` (nullable, khóa ngoại `periods`). Ánh xạ: "Nội dung" = `title`, "Ghi chú" = `description`, "Ngày" = `due_at` (00:00 của ngày đó). `homework_statuses` giữ nguyên bảng nhưng không còn dùng ở giao diện.
- Thông báo qua `AnnouncementService::createForUsers`, kiểu `AnnouncementType::Homework`; chỉ gửi khi TẠO MỚI, sửa hoặc xóa không gửi lại. Người nhận: tài khoản học sinh và phụ huynh của học sinh đang học lớp (`class_students.left_at` null).
- Quyền tạo: `HomeworkPolicy::create` dùng lại `TeachingAssignmentPolicy::view` (đúng giáo viên được phân công, cùng trường, lớp thuộc năm học hiện tại). Quyền sửa, xóa: chỉ chính giáo viên đã tạo (`teacher_id` khớp). Chặn tạo mới với ngày ở quá khứ (hôm nay vẫn được); sửa thì không chặn.
- Giới hạn: nội dung 1 đến 200 ký tự, ghi chú tối đa 1000 ký tự.

Nhóm 1 XONG (6 file, chưa có giao diện), commit <MA>:
- `database/migrations/2026_12_12_000001_add_kind_and_period_to_homeworks_table.php`
- `app/Enums/HomeworkKind.php` (Homework, Test, Other; `label()`: "Bài tập về nhà", "Kiểm tra", "Khác")
- `app/Models/Homework.php` (thêm `kind` cast enum, `period_id` fillable, quan hệ `period()`)
- `app/Policies/HomeworkPolicy.php` (`create(User, TeachingAssignment)`, `update`, `delete`)
- `app/Services/Homework/HomeworkNoticeService.php` (`create(User, TeachingAssignment, HomeworkKind, string $content, CarbonInterface $date, ?int $periodNumber, ?string $note): Homework`, `update(User, Homework, ...cùng tham số trừ assignment)`, `delete(User, Homework)`; hằng `CONTENT_MAX` 200, `NOTE_MAX` 1000; lỗi dữ liệu ném `ValidationException` khóa `content`, `note`, `date`, `period`; `$periodNumber` là SỐ tiết, service tự đổi sang `period_id` theo trường)
- `tests/Feature/Homework/HomeworkNoticeServiceTest.php` (10 test)
- Đã sửa một lỗi: closure `DB::transaction` trong `create()` thiếu `$actor` trong `use`. Kết quả chạy test nhóm 1: 10 test qua (38 assertion). Commit nhóm 1: 9203b50.
- Lưu ý: `HomeworkPolicy` có thể cần đăng ký nếu Laravel không tự dò (kiểm khi làm nhóm 2: Policy đặt đúng tên `Homework` + `Policy` trong `App\Policies` thì tự nhận). `HomeworkSeeder` cũ vẫn chạy được vì cột `kind` có mặc định.

Nhóm 2 ĐANG LÀM (lượt 1 xong, commit 6508ac3; chưa chạy thử trên trình duyệt):
- Đã có: `Requests\Homework\SaveHomeworkNoticeRequest` (một request cho cả tạo và sửa; `assignment_id` chỉ bắt buộc khi POST; độ dài nội dung, ghi chú, ngày quá khứ, số tiết do HomeworkNoticeService kiểm), `TeacherHomeworkNoticeController` (index, store, edit, update, destroy), route nhóm `giao-vien/bao-lich` tên `teacher.homework.*` (index, store, edit, update, destroy), mục "Báo lịch" trong `layouts/teacher`, view `teacher/homework/index` và partial `teacher/homework/partials/fields` (dùng chung tạo và sửa, nhận `$homework` và `$periods`).
- Còn thiếu (lượt 2): `resources/views/teacher/homework/edit.blade.php` (nút "Sửa" ở index đang lỗi vì thiếu view này) và test HTTP `tests/Feature/Homework/TeacherHomeworkNoticeTest.php`: khách bị chuyển về đăng nhập; vai trò khác giáo viên 403; index chỉ hiện mục của chính mình; tạo thành công và có thông báo; gửi assignment_id của giáo viên khác thì 403; ngày quá khứ, nội dung rỗng, tiết không tồn tại thì báo lỗi; mở trang sửa, sửa, xóa; giáo viên khác sửa hoặc xóa thì 403; menu "Báo lịch" có và được đánh dấu aria-current.
- Cuối nhóm: php artisan test, lệnh gộp, git add các file đã sửa kèm docs/GIAO_DIEN_GOP.txt và docs/TOM_TAT.md, commit, ghi mã vào dòng "Cập nhật".
Nhóm 3: trang học sinh "Lịch bài tập & kiểm tra": viết lại `HomeworkService` (hoặc service mới) gom theo ngày tăng dần, ngày đã qua thu gọn cuối trang ghi "Đã qua"; sửa `student/homework.blade.php`, `StudentHomeworkController`, `HomeworkServiceTest`, `StudentHomeworkTest` cho khớp (bỏ nhãn "Đã hoàn thành", "Đã quá hạn"); đổi tên mục menu "Bài tập" thành "Lịch bài tập & kiểm tra" (route `student.homework` giữ nguyên để khỏi sửa nhiều); cân nhắc cập nhật `HomeworkSeeder` có kind và period. Hiện tiết/giờ từ `period`.

## Thẻ 11 (giao diện) - đã xong code, chờ nghiệm thu
Bộ thiết kế chung `public/css/design.css` (token màu, nút, thẻ, huy hiệu, bảng, chế độ tối), `public/js/ui.js` (chế độ tối, menu tự đóng, sự kiện 'themechange'), `public/js/score-sheet.js` (lưu ô điểm bằng fetch, phím mũi tên), `partials/theme-toggle`. Học sinh dùng `student.css`; giáo viên và admin dùng Bootstrap + `teacher.css` (đều nạp `design.css` trước). Việc nghiệm thu:
- score-sheet.js: bấm "Lưu" không tải lại trang; nhập 11 hoặc chữ thì hiện "Lỗi: ..." và viền đỏ; "Xóa" thì ô về trống và số "N ô trống" tăng; mũi tên đổi ô; tắt JS vẫn lưu được.
- Chế độ tối: nút ở 3 layout, nhớ sau khi tải lại, biểu đồ đổi màu ngay.
- Giao diện các trang ở máy tính và điện thoại.
Tiêu chuẩn: xanh #2c4fd9 (tối #8fa5ff), nền #f3f6fd, chữ #18203a, chữ phụ tối thiểu #595959, font Be Vietnam Pro, thẻ bo 22px, nút và ô nhập bo 14px, số thập phân dùng dấu phẩy, không truyền ý nghĩa chỉ bằng màu.
CẢNH BÁO: nhiều test HTTP kiểm HTML bằng chuỗi hoặc regex (aria-current sau href, class="bell", name="target_value"...). Đổi HTML thì phải sửa test khớp rồi chạy php artisan test.
Mã nguồn giao diện và test gộp trong docs\GIAO_DIEN_GOP.txt (đính kèm khi bắt đầu chat). Lệnh gộp (thư mục gốc dự án, PowerShell):
Get-ChildItem public\css,public\js,resources\views,tests\Feature -Recurse -File | Where-Object { $_.Name -ne 'welcome.blade.php' } | ForEach-Object { "=== FILE: " + (Resolve-Path -Relative $_.FullName).TrimStart('.\'); Get-Content $_.FullName -Raw -Encoding UTF8; "" } | Set-Content docs\GIAO_DIEN_GOP.txt -Encoding UTF8

## Quy tắc làm việc
- Mỗi lệnh terminal một khung code một dòng; commit viết không dấu; không git add . (có file lạ .lnk); khi git add nhiều file thì để tất cả đường dẫn trên một dòng.
- Mỗi lượt tối đa 5 đến 6 file (7 nếu file ngắn). Xong nhóm hoặc đủ số file thì dừng và nhắc cập nhật TOM_TAT.md.
- Chat không có công cụ ghi file: đưa nội dung file trong khung code kèm đường dẫn, file đã có thì đưa đoạn sửa. Cần xem file nào thì xin người dùng dán, ghi rõ đường dẫn, xin nhiều file một lần.
- Không nói "chạy đúng" khi người dùng chưa chạy thật; AI không chạy được PHP. Số test AI đếm tay có thể sai. Closure PHP phải khai báo đủ biến trong `use` (nhóm 1 từng sót `$actor`).
- Trong Blade không viết @if hoặc @foreach dính liền chữ (lớp@if): luôn có dấu cách. Mỗi view mới cần test HTTP mở trang.
- Đọc bản trên ổ cứng trước khi sửa file đã có. Không chạy migrate:fresh trên dữ liệu thật.
- Khóa Gemini KHÔNG dán vào chat; không thêm .env vào bất kỳ file tham khảo nào.
- Người dùng đã giao quyền thiết kế cho AI và chỉ nghiệm thu: tự quyết, nói ngắn lý do, không hỏi lại.
- Mỗi lần cập nhật TOM_TAT.md chỉ sửa dòng "Cập nhật", mục "Trạng thái" và "Việc kế tiếp", không viết nhật ký dài.
- Cuối mỗi nhóm: chạy php artisan test, chạy lệnh gộp, git add đúng file đã sửa kèm docs/GIAO_DIEN_GOP.txt và docs/TOM_TAT.md, commit, rồi ghi mã git log -1 --format=%h vào dòng "Cập nhật".
- Giao diện từng trang: trước khi sửa phải ghi đề xuất vào docs\GIAO_DIEN.txt, được duyệt mới viết code (tình trạng cũ: Tổng quan, Điểm học tập, Mục tiêu đã Xong; Thời khóa biểu chờ duyệt; còn Phân tích, Tổ hợp xét tuyển).