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
H1. THỐNG KÊ MÔN + LỌC DƯỚI 5,0 (gộp A và B của mục 2.2 GVCN.md thành một trang teacher.subject.stats). Bảng mới: không.
   - Nav-pills học kỳ (năm học của lớp).
   - 3 thẻ: ĐTB môn của lớp, số học sinh có điểm, số học sinh dưới 5,0.
   - Phân bố điểm ĐTB môn theo 5 khoảng: dưới 3,5; 3,5 đến dưới 5,0; 5,0 đến dưới 6,5; 6,5 đến dưới 8,0; từ 8,0 (thanh Bootstrap progress, nhãn chữ cả số lượng, không dùng Chart.js, dùng được khi tắt JS).
   - So sánh ĐTB môn HK1 với HK2.
   - Bảng "Học sinh dưới 5,0": mã, tên, ĐTB môn, huy hiệu chữ "Dưới 5,0", dấu * nếu tạm tính.
   - Bảng cảnh báo sớm của môn: dùng InsightDetector, lọc theo môn đang dạy (mẫu: ClassAlertService).
   - Môn nhận xét (đạt/chưa đạt): thay phân bố điểm bằng đếm Đạt, Chưa đạt, Chưa có.
H2. THÔNG BÁO CHO LỚP MÌNH DẠY (C). Bảng mới: không.
   - Gửi cho HỌC SINH VÀ PHỤ HUYNH của lớp mình dạy (giống thông báo của GVCN). Dùng AnnouncementService::createForUsers, mẫu: HomeroomAnnouncementService, TeacherHomeroomAnnouncementController và view announce của GVCN (AI đọc để làm đúng kiểu và đúng loại thông báo).
   - Hiện số người nhận trước khi gửi; giới hạn throttle; tiêu đề, nội dung có giới hạn độ dài; ghi activity_logs.
H3. XUẤT CSV BẢNG ĐIỂM MÔN (F). Bảng mới: không.
   - UTF-8 có BOM, chống CSV injection bằng safeCell (mẫu: TeacherHomeroomExportController của GVCN). Chỉ điểm đã công bố. Không làm xlsx.
H4. AI GỢI Ý NHẬN XÉT MÔN (G). Bảng mới: subject_comments.
   - Bảng subject_comments: id, school_id, student_id, subject_id, semester_id, content (text), written_by, timestamps; duy nhất (student_id, subject_id, semester_id). Mẫu: homeroom_comments, HomeroomCommentService, CommentSuggestionService, CommentFacts, TeacherHomeroomCommentController và view comments (làm bản "môn" của chúng).
   - Chỉ giáo viên dạy môn đó cho lớp đó được viết. AI chỉ GỢI Ý, giáo viên sửa rồi bấm Lưu mới ghi. Gửi AI số liệu ẩn danh (HS1, HS2, không tên, không mã), tối đa 5 em mỗi lần, khóa lỗi "comment".
   - Học kỳ đã khóa điểm (SemesterLockService) thì chỉ xem.
   - Chia 2 lượt: H4a (migration, model, service lưu, CommentFacts bản môn, service gợi ý, test), H4b (controller, view, route, nút, test trang).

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
