# TÓM TẮT DỰ ÁN (đọc file này là đủ, KHÔNG đọc file nào khác trừ khi người dùng bảo)
Cập nhật: lần 5 ngày 19/12/2026, sau nhóm G2 của GVCN (ghi mã git log -1 --format=%h vào đây sau khi commit). Nếu git log có commit mới hơn thì bản này đã cũ.

## Dự án
Hệ thống quản lý và phân tích học tập THPT, làm một mình. Laravel 12, Blade, Chart.js (CDN), Bootstrap 5.3.3 (CDN) cho giáo viên và admin. XAMPP ở E:\Code\App\Xampp, dự án ở E:\Code\Code\hoc-tap-thpt, gõ lệnh bằng PowerShell. 4 vai trò: admin, giáo viên, học sinh, phụ huynh. Chỉ có dữ liệu mẫu (trường THPT ABC, 450 học sinh).

## Trạng thái
Thẻ 1 đến 10b XONG (đăng nhập, phân quyền, nhập và công bố điểm, khóa học kỳ, Tổng quan, Phân tích, Mục tiêu, Tổ hợp, Thời khóa biểu, Thông báo, Trợ lý AI, nhập học sinh CSV, triển khai và sao lưu, Điểm học tập) và "Báo lịch cho lớp" (3 nhóm, thay chức năng Bài tập cũ) XONG, test qua hết. Thẻ 11 (làm lại giao diện, 6 nhóm) code xong, đang chờ người dùng nghiệm thu tay trên trình duyệt (score-sheet.js, chế độ tối, giao diện ba vai trò ở máy tính và điện thoại). Mọi thiết kế do AI tự quyết, chưa ai duyệt.
- Trợ lý AI nhóm 1 (xóa cuộc trò chuyện) và nhóm 2 (StudentAiContext đọc bảng điểm mọi học kỳ, mục tiêu mọi học kỳ, TKB tuần này và tuần sau, bài tập, thông báo) XONG.

### Báo lịch cho lớp: XONG (nhóm 1: 9203b50, nhóm 2: d2d0e6d, nhóm 3: 46e671e)
- Giáo viên báo lịch ở `teacher/homework/*` (route `teacher.homework.*`); học sinh và phụ huynh xem ở `student/homework.blade.php` (route `student.homework` giữ nguyên, menu đổi tên "Lịch bài tập & kiểm tra").
- Dùng lại bảng `homeworks` (thêm `kind`, `period_id`). `title` = nội dung, `description` = ghi chú, `due_at` = 00:00 của ngày. Bảng `homework_statuses`, model `HomeworkStatus` và `Homework::isOverdue()` không còn dùng ở giao diện (chưa xóa).
- `HomeworkService::forStudent` trả `['upcoming' => list<HomeworkDay>, 'past' => list<HomeworkDay>]`: sắp tới từ hôm nay, ngày gần nhất trước; đã qua ngày mới nhất trước, thu gọn cuối trang. Trong ngày xếp theo số tiết, mục không có tiết xếp cuối. `HomeworkItem` có `kind`, `periodNumber`, `periodStart`, `periodEnd`; không còn `completed`.
- `HomeworkSeeder` đã viết lại: 8 mục mỗi lớp (4 sắp tới, 4 đã qua), có loại và tiết, không tạo `homework_statuses`.
- Giao diện hai trang này mới ở mức dùng được, chưa duyệt (xem docs\GIAO_DIEN.txt).

### GVCN: XONG toàn bộ phần riêng (A đến G, test ok). Chi tiết ở docs\GVCN.md.

### Việc kế tiếp
- Phần học sinh: làm lần lượt theo docs\HOC_SINH.md (bắt đầu từ A1).
- Phần CHUNG cho giáo viên (thống kê môn + lọc dưới 5,0, thông báo, xuất CSV, AI nhận xét môn): thiết kế đã chốt ở docs\GIAO_VIEN_CHUNG.md, bắt đầu từ bước H1. Chạy docs\tao-code-gv-chung.ps1 rồi gửi docs\GV_CHUNG_CODE.txt xong
- Làm giao diện từng trang theo docs\GIAO_DIEN.txt (Thông báo, 3 trang giáo viên, 3 trang quản trị, chung). Hỏi người dùng trước, ghi đề xuất, được duyệt mới viết code.
- Nghiệm thu tay Thẻ 11 (score-sheet.js, chế độ tối, ba vai trò ở máy tính và điện thoại).
- Việc tách riêng trong docs\GIAO_DIEN.txt (dữ liệu mẫu năm 2024-2025, test tắt JavaScript, bộ lọc năm học).
- Tùy chọn: dọn `HomeworkStatus`, `homework_statuses`, `isOverdue()` nếu chắc không dùng nữa (cần migration xóa bảng).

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
- Nếu thiếu code thì báo thiếu file gì để gửi trước khi làm code ( báo hết 1 lượt )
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