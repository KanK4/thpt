# TÓM TẮT DỰ ÁN (đọc file này là đủ, KHÔNG đọc file nào khác trừ khi người dùng bảo)
Cập nhật: lần 5 ngày 05/12/2026, sau commit Nhóm 5 ở 7c76381. Nếu git log có commit mới hơn commit Nhóm 5 thì bản này đã cũ.

## Dự án
Hệ thống quản lý và phân tích học tập THPT, làm một mình. Laravel 12, Blade, Chart.js (CDN), Bootstrap 5.3.3 (CDN) cho giáo viên và admin. XAMPP ở E:\Code\App\Xampp, dự án ở E:\Code\Code\hoc-tap-thpt, gõ lệnh bằng PowerShell. 4 vai trò: admin, giáo viên, học sinh, phụ huynh. Chỉ có dữ liệu mẫu (trường THPT ABC, 450 học sinh).

## Trạng thái
Thẻ 1 đến 10b XONG: đăng nhập, phân quyền, nhập và công bố điểm, khóa học kỳ, Tổng quan, Phân tích, Mục tiêu, Tổ hợp, Thời khóa biểu, Bài tập, Thông báo, Trợ lý AI (Gemini), nhập học sinh CSV, triển khai và sao lưu (db:backup chạy thật, khôi phục thử khớp), trang Điểm học tập. 605 test qua. Mọi thiết kế do AI tự quyết, chưa ai duyệt. Thẻ 11: người dùng đã đồng ý đề xuất ngày 02/12, chưa viết dòng code nào.
Thẻ 11 Nhóm 2 XONG, 609 test qua: student/dashboard, scores, analysis, timetable, homework, student.css (thêm .badges, .overall, .split, .is-today, .ds-table--grid), StudentAnalysisTest (sửa 1 assert). Phân tích đổi câu tóm tắt thành "Có N môn cần quan tâm." kèm huy hiệu đếm theo loại. Bài tập gộp một danh sách, quá hạn xếp trước. Thanh tiến độ mục tiêu dùng ds-progress, width có sẵn trong HTML (không còn chạy từ 0), đoạn .bar trong student-dashboard.js giờ không còn dùng ở dashboard, dọn ở N6.
Thẻ 11 Nhóm 3: mã đã có trong kho (a23e928).
Thẻ 11 Nhóm 4 XONG, 616 test qua: teacher.css dùng token của design.css (có chế độ tối theo máy), layouts teacher và admin nạp design.css, bảng điểm thêm ô tìm học sinh (?q=, lọc ở máy chủ) và số ô trống mỗi cột, trang thu hồi có nút quay lại và khung cảnh báo, test mới TeacherScoreSheetViewTest (7 test). Trang admin cũng đổi theo vì dùng chung teacher.css.
Thẻ 11 Nhóm 5 XONG, 622 test qua (2039 assertions): layouts/admin, admin/ai, admin/semesters, admin/students/import (huy hiệu trạng thái và số điểm nháp, 'Đang chạy' chỉ một lần, thanh 3 bước), thêm đoạn .tch-steps vào teacher.css, test mới AdminDesignViewTest (6 test). home, auth/login, errors/403 đã xong từ N1 nên không sửa.
Thẻ 11 còn lại: N6.
Việc kế tiếp: Thẻ 11 Nhóm 6 (JavaScript: lưu ô điểm không tải lại, phím mũi tên, menu tự đóng, biểu đồ, chế độ tối). Dọn đoạn .bar>span còn thừa trong student-dashboard.js. Chia 6 nhóm, thay cho 3 bước trong kế hoạch bên dưới:
- N1: public/css/design.css (mới), student.css, auth.css, layouts/student, layouts/guest.
- N2: student dashboard, scores, analysis, timetable, homework.
- N4: teacher.css, layouts/teacher, teacher/scores (index, sheet, unpublish).
- N5: layouts/admin, 3 view admin (ai, semesters, students/import), home, auth/login, errors/403.
- N6: JavaScript (lưu ô điểm không tải lại, phím mũi tên, menu tự đóng, biểu đồ, chế độ tối).
Hướng: người dùng hài lòng giao diện giáo viên/admin (chỉ tinh chỉnh), thấy giao diện học sinh/phụ huynh tạm và xấu. Lấy ngôn ngữ giáo viên/admin (banner gradient, huy hiệu có biểu tượng, bảng gọn) làm chuẩn chung, giữ menu trái của học sinh, thêm chế độ tối cho giáo viên/admin.
Đề xuất từng trang: Tổng quan gọn ghi chú tạm tính; Thời khóa biểu nổi bật hôm nay; Điểm học tập kẻ bảng, ĐTB nổi bật; Phân tích chia hai cột, sửa câu "3 môn có điểm giảm"; Bài tập gộp một danh sách, huy hiệu quá hạn; Mục tiêu nút Xóa lên góc, thêm thanh tiến độ; Tổ hợp ba thẻ ngang, số nhỏ lại; Trợ lý AI thành khung chat; Cá nhân lưới thông tin và ô mật khẩu có nút con mắt; Thông báo có chấm chưa đọc. Admin: huy hiệu số điểm nháp và trạng thái, "Đang chạy" chỉ hiện một lần, thanh bước ở trang nhập học sinh. Giáo viên: ô tìm học sinh, đếm ô trống mỗi cột.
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
- Cuối mỗi nhóm: chạy php artisan test, chạy lệnh gộp, git add đúng file đã sửa kèm docs/GIAO_DIEN_GOP.txt và docs/TOM_TAT.md, commit, rồi ghi mã git log -1 --format=%h vào dòng "Cập nhật".