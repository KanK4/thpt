GIÁO VIÊN BỘ MÔN (PHẦN CHUNG CHO GIÁO VIÊN) - TÀI LIỆU CHUYỂN CUỘC TRÒ CHUYỆN
Cập nhật: 19/12/2026. Phần riêng GVCN (A đến G) đã XONG, test ok. File này là điểm bắt đầu cho cuộc trò chuyện mới.
Đọc cùng docs\TOM_TAT.md (quy tắc làm việc), docs\GVCN.md, docs\GIAO_DIEN.txt (mục "Giáo viên bộ môn").


1. CÁCH BẮT ĐẦU CUỘC TRÒ CHUYỆN MỚI
- Đính kèm: docs\TOM_TAT.md, docs\GVCN.md, docs\GIAO_DIEN.txt, docs\GIAO_VIEN_CHUNG.md, docs\GV_CHUNG_CODE.txt.
- Tạo GV_CHUNG_CODE.txt bằng: powershell -ExecutionPolicy Bypass -File docs\tao-code-gv-chung.ps1
  (file có dòng "=== MISSING: ..." nghĩa là tên file đoán sai: AI sẽ xin đúng đường dẫn một lượt).
- Câu mở đầu gợi ý: "Làm tiếp phần chung cho giáo viên từ bước H1 theo docs\GIAO_VIEN_CHUNG.md. Cứ tự quyết, mỗi lượt đóng 1 file zip 5 đến 6 file kèm test, kèm lệnh gộp cho bước sau."
- Quy trình mỗi bước: AI viết code, đóng zip, người dùng giải nén đè và chạy php artisan test, báo kết quả, AI làm bước kế.


2. QUYẾT ĐỊNH ĐÃ CHỐT (AI tự quyết, người dùng giao, 19/12/2026)

2.1. Quyền
- KHÔNG dùng manageHomeroom. Khóa theo PHÂN CÔNG GIẢNG DẠY (giáo viên, lớp, môn): dùng lại route model binding {assignment} và middleware can:view,assignment đã có ở trang Nhập điểm (xem TeacherScoreController và Policy tương ứng; AI phải đọc code thật để xác nhận tên Policy và cột của phân công).
- Hai lớp quyền như cũ: EnsureRole::allow(Role::Teacher) rồi can:view,assignment. Service ghi (thông báo, nhận xét) kiểm lại bằng Gate::forUser($actor)->authorize(...).
- Chỉ dùng điểm ĐÃ CÔNG BỐ (->published()). Giáo viên không thấy điểm nháp của môn khác (vốn cũng không có quyền xem môn khác).
- Menu: KHÔNG thêm mục mới. Thêm các nút vào trang Nhập điểm theo từng phân công.
- Route: tiền tố giao-vien/mon-day/{assignment}, tên route teacher.subject.* (stats, announce, announce.store, export, comments, comments.store, comments.suggest). Dùng whereNumber('assignment').

2.2. Các nhóm (thứ tự làm)

tạo file zip để mình tải rồi giải nến các file như zip được không. Không cần đọc thông tư gì cả cứ làm theo tôi đã nói. Làm tầm 4-5 file gộp thành zip 1 lần. Không tra cứu trên mạng thông tin gì cả không biết thì hỏi tôi. hiện tại tôi đã xong abcdefg rồi, test ok. Sau khi tạo file zip xong thì cho tôi thêm lệnh gộp file làm dữ liệu ngữ cảnh cho phần tiếp theo. Thiếu file nào thì bảo trước và tạo lệnh gộp để tôi gửi lên rồi làm tiếp. nếu tôi không nói gì mà cứ bảo làm tiếp nghĩa là test ok, lỗi thì tôi sẽ bảo.

Ưu tiên 1: điểm danh theo tiết cho giáo viên bộ môn

* Trước đó đã chốt GVCN điểm danh mỗi ngày một lần cho cả lớp, không theo tiết. Thêm điểm danh của giáo viên bộ môn không phải sửa cái đó, mà bổ sung một lớp dữ liệu mới.
* Mình đề xuất:
   * Mỗi tiết mình dạy, giáo viên chỉ tích các em vắng có phép, vắng không phép, đi muộn. Mặc định là có mặt, giống cách GVCN làm.
   * Chỉ điểm danh được tiết nằm trong thời khóa biểu của chính mình, đúng ngày, và sửa trong 7 ngày (dùng chung giá trị cấu hình với GVCN).
   * Thêm bảng mới period_attendances (lớp, học sinh, ngày, tiết, môn, trạng thái, người ghi), và ghi activity_logs.
* GVCN sẽ thấy tổng số tiết vắng của từng em trong thẻ chuyên cần và ở cảnh báo sớm "nghỉ nhiều".

Ưu tiên 2: giáo viên chưa có thời khóa biểu và trang tổng quan

* Hiện giáo viên chưa xem được lịch dạy của mình. Mình đề xuất thêm trang "Lịch dạy" (lưới tuần giống học sinh, mỗi ô có nút "Điểm danh tiết này"). Đây là chỗ tự nhiên nhất để đặt điểm danh theo tiết.
* Trang đầu của giáo viên nên có tóm tắt: tiết dạy hôm nay, số ô điểm nháp chưa công bố, các lớp có học sinh dưới 5,0.

Ưu tiên 3: học sinh và phụ huynh chưa xem được phần GVCN đã làm

* Điểm danh, nhận xét học bạ và rèn luyện (khi GVCN đã chốt) mới chỉ GVCN thấy. Cần thẻ chỉ đọc ở trang học sinh và phụ huynh.
* Có thể thêm thông báo cho phụ huynh khi vắng không phép. Phần này đã ghi "để sau", mình đề xuất làm cùng đợt này.

Ưu tiên 4: hồ sơ từng học sinh

* Nhóm A có ghi bảng cần quan tâm chưa có nút "Xem điểm" vì route học sinh chặn giáo viên. Mình đề xuất một trang hồ sơ một em cho GVCN: điểm mọi môn, chuyên cần, rèn luyện, nhận xét, cảnh báo.
* Giáo viên bộ môn chỉ thấy phần môn mình dạy, mở từ bảng "dưới 5,0".

Ưu tiên 5: tiện ích nhỏ

* Tiến độ nhập và công bố điểm của từng lớp.
* So sánh các lớp mình dạy cùng một môn.
* Danh sách liên lạc phụ huynh cho GVCN.
* Xem lịch sử sửa điểm (bảng score_audit_logs đã có).

2.3. Giữ nguyên
Mọi service chỉ đọc không kiểm quyền (quyền do route); service ghi tự kiểm lại. Mỗi tính năng một khóa lỗi ValidationException riêng (stats không cần, announce, comment). Test không gọi mạng (FakeAiClient). Xanh #2c4fd9, Be Vietnam Pro, thẻ bo 22px, chế độ tối, aria-label, dùng được khi tắt JS.


3. QUY ƯỚC CODE ĐÃ DÙNG Ở PHẦN GVCN (làm theo cho đồng nhất)
- Controller final, hàm semestersOf() lấy học kỳ của năm học theo lớp, semesterFromInput() trả 404 nếu học kỳ lạ; SemesterResolver::pick để chọn học kỳ.
- Service: ClassScoreMatrixService::build($class, [$semester], false) trả ['subjects' => id=>tên, 'comment_subjects' => id=>tên, 'rows' => [student, cells[subjectId] = {average "7.5", provisional, below}, comments[subjectId] = bool đạt, overall, provisional, rating]]. ClassAlertService::forClass trả list {student, count, top, insights}. HomeroomClassService::studentsOf lấy học sinh đang học của lớp.
- Điểm chuỗi 1 chữ số thập phân ("7.5"), hiển thị đổi thành dấu phẩy; so sánh bằng số nguyên phần mười.
- View: @extends('layouts.teacher'), thẻ tch-sheet-header-card, tch-card, tch-meta-pill, nav-pills học kỳ, bảng cuộn trong khung role="region" tabindex="0".
- Test: Tests\TestCase + RefreshDatabase; dựng School, AcademicYear (is_current), Semester, Teacher (User::factory()->passwordChanged()->teacher()), SchoolClass có homeroom_teacher_id; kiểm 403 cho giáo viên khác và vai trò khác, khách bị chuyển về login.
- Lệnh sau mỗi lượt: giải nén zip đè vào dự án, php artisan test. Cuối mỗi nhóm: lệnh gộp, git add đúng file, commit không dấu, cập nhật TOM_TAT.md.


4. CẦN XÁC NHẬN TỪ CODE THẬT KHI BẮT ĐẦU H1
- Tên model và cột của phân công giảng dạy (teacher_id, class_id, subject_id, academic_year_id?) và Policy đang kiểm can:view,assignment.
- Điểm môn của một lớp lấy từ đâu cho đúng một môn (ClassScoreMatrixService có đủ, hay cần StudentReportService).
- Môn nhận xét (đạt/chưa đạt) nằm ở CommentResult: kiểm cách phân biệt môn tính điểm và môn nhận xét của phân công.
