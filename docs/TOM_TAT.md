# TÓM TẮT DỰ ÁN (đọc file này là đủ, KHÔNG đọc file nào khác trừ khi người dùng bảo)
Cập nhật: lần 7 ngày 05/12/2026, sau commit Nhóm 6b ở de0b95c. Nếu git log có commit mới hơn commit Nhóm 6b thì bản này đã cũ.

## Dự án
Hệ thống quản lý và phân tích học tập THPT, làm một mình. Laravel 12, Blade, Chart.js (CDN), Bootstrap 5.3.3 (CDN) cho giáo viên và admin. XAMPP ở E:\Code\App\Xampp, dự án ở E:\Code\Code\hoc-tap-thpt, gõ lệnh bằng PowerShell. 4 vai trò: admin, giáo viên, học sinh, phụ huynh. Chỉ có dữ liệu mẫu (trường THPT ABC, 450 học sinh).

## Trạng thái
Thẻ 1 đến 10b XONG: đăng nhập, phân quyền, nhập và công bố điểm, khóa học kỳ, Tổng quan, Phân tích, Mục tiêu, Tổ hợp, Thời khóa biểu, Bài tập, Thông báo, Trợ lý AI (Gemini), nhập học sinh CSV, triển khai và sao lưu (db:backup chạy thật, khôi phục thử khớp), trang Điểm học tập. 636 test qua. Mọi thiết kế do AI tự quyết, chưa ai duyệt. Thẻ 11: người dùng đã đồng ý đề xuất ngày 02/12. Code đã xong hết 6 nhóm, chưa nghiệm thu.
Thẻ 11 Nhóm 2 XONG, 609 test qua: student/dashboard, scores, analysis, timetable, homework, student.css (thêm .badges, .overall, .split, .is-today, .ds-table--grid), StudentAnalysisTest (sửa 1 assert). Phân tích đổi câu tóm tắt thành "Có N môn cần quan tâm." kèm huy hiệu đếm theo loại. Bài tập gộp một danh sách, quá hạn xếp trước. Thanh tiến độ mục tiêu dùng ds-progress, width có sẵn trong HTML (không còn chạy từ 0), đoạn .bar trong student-dashboard.js giờ không còn dùng ở dashboard, dọn ở N6.
Thẻ 11 Nhóm 3: mã đã có trong kho (a23e928).
Thẻ 11 Nhóm 4 XONG, 616 test qua: teacher.css dùng token của design.css (có chế độ tối theo máy), layouts teacher và admin nạp design.css, bảng điểm thêm ô tìm học sinh (?q=, lọc ở máy chủ) và số ô trống mỗi cột, trang thu hồi có nút quay lại và khung cảnh báo, test mới TeacherScoreSheetViewTest (7 test). Trang admin cũng đổi theo vì dùng chung teacher.css.
Thẻ 11 Nhóm 5 XONG, 622 test qua (2039 assertions): layouts/admin, admin/ai, admin/semesters, admin/students/import (huy hiệu trạng thái và số điểm nháp, 'Đang chạy' chỉ một lần, thanh 3 bước), thêm đoạn .tch-steps vào teacher.css, test mới AdminDesignViewTest (6 test). home, auth/login, errors/403 đã xong từ N1 nên không sửa.
Thẻ 11 Nhóm 6a XONG, 625 test qua (2069 assertions): public/js/ui.js (chế độ tối có nút bật tắt, lưu localStorage bọc try/catch, theo máy khi chưa chọn; menu details.me-menu và details.tch-user-menu tự đóng khi bấm ra ngoài, Esc, rời focus), partials/theme-toggle.blade.php (nút có hidden cho đến khi JS chạy, aria-pressed), .theme-toggle trong design.css, ui.js nạp ở head của layouts student/teacher/admin, test mới ThemeToggleViewTest (3 test). ui.js bắn sự kiện 'themechange' trên document để biểu đồ vẽ lại.
Thẻ 11 Nhóm 6b XONG, 636 test qua (2107 assertions): public/js/score-sheet.js (lưu và xóa ô điểm bằng fetch, phím mũi tên giữa các ô; form POST thường vẫn là đường lui), TeacherScoreController store/destroy trả JSON khi có Accept: application/json (draft_count, delete_url tương đối), sheet.blade.php (data-score-table, data-score-status, data-draft-form, data-draft-reload), layouts/teacher có @stack('scripts'), layouts/guest nạp ui.js, student-dashboard.js vẽ lại biểu đồ khi 'themechange' và bỏ đoạn .bar, xóa .bar khỏi student.css, thêm .tch-save-status vào teacher.css, test mới TeacherScoreSheetJsonTest (10 test) và 1 test trong ThemeToggleViewTest.
Việc kế tiếp: nghiệm thu Thẻ 11 (người dùng kiểm tay trên trình duyệt, AI không chạy được JS):
- score-sheet.js: sửa ô bấm "Lưu" không tải lại trang; nhập 11 hoặc chữ thì hiện "Lỗi: ..." và viền đỏ; bấm "Xóa" thì ô về trống và số "N ô trống" tăng; mũi tên lên xuống đổi dòng, trái phải đổi cột khi con trỏ ở mép ô; tắt JS thì form vẫn lưu được.
- Chế độ tối: nút bật tắt ở 3 layout, tải lại vẫn nhớ, biểu đồ Tổng quan đổi màu ngay, trang đăng nhập theo lựa chọn đã lưu.
- Nghiệm thu giao diện các trang học sinh, giáo viên, admin ở máy tính và điện thoại; ghi lại lỗi người dùng thấy.
- Xong nghiệm thu thì Thẻ 11 hoàn tất, đề xuất Thẻ 12.
Hướng và đề xuất từng trang của Thẻ 11 đã làm xong, không cần ghi lại.
Mã nguồn giao diện và test gộp trong docs\GIAO_DIEN_GOP.txt, đính kèm vào chat khi bắt đầu. Sau mỗi nhóm gộp lại bằng lệnh này (chạy ở thư mục gốc dự án, PowerShell):
Get-ChildItem public\css,public\js,resources\views,tests\Feature -Recurse -File | Where-Object { $_.Name -ne 'welcome.blade.php' } | ForEach-Object { "=== FILE: " + (Resolve-Path -Relative $_.FullName).TrimStart('.\'); Get-Content $_.FullName -Raw -Encoding UTF8; "" } | Set-Content docs\GIAO_DIEN_GOP.txt -Encoding UTF8

## Thẻ 11 - kế hoạch
1. Bộ thiết kế chung (biến CSS màu, cỡ chữ, khoảng cách, thẻ, nút, form, bảng, cảnh báo) và layout chung.
2. Áp lên trang học sinh/phụ huynh, rồi giáo viên, rồi admin.
3. Cuối cùng thêm JavaScript: lưu ô điểm không tải lại trang, di chuyển ô bằng phím mũi tên, menu thả xuống tự đóng, biểu đồ mượt, chế độ tối cho giáo viên.
Giữ: tắt hiệu ứng khi "giảm chuyển động", aria-label và bàn phím, trang vẫn dùng được khi JavaScript lỗi, thư viện nạp bằng CDN.
Giao diện hiện tại: học sinh dùng public/css/student.css (không Bootstrap); giáo viên và admin dùng Bootstrap + public/css/teacher.css; đăng nhập dùng auth.css. Layout: resources/views/layouts/{student,teacher,admin,guest}.blade.php. View: student/*, teacher/scores/*, admin/*, profile/show, notifications/index, home, errors/403.
Tiêu chuẩn đã duyệt: xanh #2c4fd9 (tối #8fa5ff), nền #f3f6fd, chữ #18203a, chữ phụ tối thiểu #595959, font Be Vietnam Pro, thẻ bo 22px, nút và ô nhập bo 14px, số thập phân dùng dấu phẩy, không truyền ý nghĩa chỉ bằng màu, có chế độ tối.
CẢNH BÁO: nhiều test HTTP kiểm HTML bằng chuỗi hoặc regex (aria-current sau href, aria-hidden="true">TS</span>, class="bell", name="target_value"...). Đổi HTML thì phải sửa test khớp rồi chạy php artisan test.

## Quy tắc làm việc
- Mỗi lệnh terminal một khung code một dòng; commit viết không dấu; không git add . (có file lạ .lnk).
- Mỗi lượt tối đa 5 đến 6 file (7 nếu file ngắn). Xong nhóm hoặc đủ số file thì dừng và nhắc cập nhật TOM_TAT.md.
- Chat không có công cụ ghi file: đưa nội dung file trong khung code kèm đường dẫn, file đã có thì đưa đoạn sửa. Cần xem file nào thì xin người dùng dán, ghi rõ đường dẫn, xin nhiều file một lần.
- Không nói "chạy đúng" khi người dùng chưa chạy thật; AI không chạy được PHP. Số test AI đếm tay có thể sai.
- Trong Blade không viết @if hoặc @foreach dính liền chữ (lớp@if): luôn có dấu cách. Mỗi view mới cần test HTTP mở trang.
- Đọc bản trên ổ cứng trước khi sửa file đã có. Không chạy migrate:fresh trên dữ liệu thật.
- Khóa Gemini KHÔNG dán vào chat; không thêm .env vào bất kỳ file tham khảo nào.
- Người dùng đã giao quyền thiết kế cho AI và chỉ nghiệm thu: tự quyết, nói ngắn lý do, không hỏi lại.
- Mỗi lần cập nhật TOM_TAT.md chỉ sửa dòng "Cập nhật", mục "Trạng thái" và "Việc kế tiếp", không viết nhật ký dài.
- Cuối mỗi nhóm: chạy php artisan test, chạy lệnh gộp, git add đúng file đã sửa kèm docs/GIAO_DIEN_GOP.txt và docs/TOM_TAT.md, commit, rồi ghi mã git log -1 --format=%h vào dòng "Cập nhật".PS E:\Code\Code\hoc-tap-thpt> git log -1 --format=%h
de0b95c

- Giao diện: đọc docs\GIAO_DIEN.txt (đính kèm cùng GIAO_DIEN_GOP.txt). Trước khi sửa một trang phải hỏi người dùng muốn sửa gì, ghi đề xuất vào GIAO_DIEN.txt, được duyệt mới viết code.
- Giao diện: Tổng quan đã được người dùng tạm chấp nhận (Xong). Đang làm trang Thời khóa biểu: đề xuất đã ghi ở GIAO_DIEN.txt, trạng thái "Chờ duyệt", chưa viết code.
- Giao diện: trang Điểm học tập đã Xong (644 test qua). Trang kế tiếp: Phân tích, phải hỏi người dùng muốn sửa gì trước khi viết code.
- Giao diện: trang Mục tiêu đã Xong. Trang kế tiếp: Tổ hợp xét tuyển, phải ghi đề xuất vào GIAO_DIEN.txt trước khi viết code. Còn việc tách riêng: thanh tiến độ cho Mục tiêu (cần đọc StudentGoalController).