GIÁO VIÊN CHỦ NHIỆM (GVCN) - TÀI LIỆU RIÊNG
Cập nhật: lần 4 ngày 19/12/2026. Trạng thái: PHẦN RIÊNG GVCN XONG (A đến G; G1 nhận xét học bạ, G2 tra cứu lớp). Còn phần chung cho giáo viên: xem docs\GIAO_VIEN_CHUNG.md.
Đọc cùng docs\TOM_TAT.md (quy tắc làm việc) và docs\GIAO_DIEN.txt (quy trình giao diện). Nếu có commit mới hơn thì bản này đã cũ.


1. QUYẾT ĐỊNH ĐÃ CHỐT

1.1. Vai trò và quyền
- GVCN KHÔNG phải vai trò mới. Không thêm Role, không tách tài khoản.
- GVCN là QUYỀN SUY RA TỪ DỮ LIỆU: giáo viên được gán chủ nhiệm một lớp trong năm học hiện tại thì menu giáo viên hiện thêm mục "Lớp chủ nhiệm" (cạnh "Nhập điểm", "Báo lịch"). Không chủ nhiệm thì không thấy mục, gõ địa chỉ thẳng bị 403.
- Quyền kiểm bằng Policy (gợi ý SchoolClassPolicy::manageHomeroom), hai lớp như hiện có: EnsureRole::allow(Role::Teacher) + can:.... Policy dùng match, không default.
- GVCN KHÔNG nhập hay sửa điểm môn người khác. Môn mình dạy thì dùng trang "Nhập điểm" như cũ. GVCN chỉ XEM điểm ĐÃ CÔNG BỐ của môn khác (->published()), không thấy điểm nháp.

1.2. Phạm vi (chốt ngày 16/12/2026)
- KHÔNG làm: ban cán sự / lớp trưởng điểm danh, bảng tin lớp, đơn xin nghỉ phép, nhật ký nề nếp.
- Điểm danh: GVCN điểm danh miệng rồi tích theo ngày.
- Rèn luyện: chỉ đánh giá rèn luyện.
- Cần thêm chức năng thông báo.

1.3. Quy trình
Mọi thiết kế do AI tự quyết, người dùng nghiệm thu. Vẫn theo quy trình giao diện: ghi đề xuất vào docs\GIAO_DIEN.txt (mục GIÁO VIÊN), được duyệt mới viết code.


2. CÁC NHÓM VÀ THỨ TỰ LÀM

Thứ tự phần GVCN: A, B, C, D, E, F, G. Mỗi bước tối đa 5 đến 6 file rồi dừng, chạy test.
Phần chung cho giáo viên: đề xuất làm sau nhóm G (riêng chuông thông báo làm cùng nhóm C).

2.1. Riêng GVCN

A (XONG). Dashboard lớp chủ nhiệm: phân bố kết quả học tập Tốt/Khá/Đạt/Chưa đạt, ĐTB lớp, so sánh HK1 với HK2, cảnh báo sớm theo học sinh trên mọi môn (dùng lại InsightDetector). Thẻ chuyên cần hôm nay thêm sau nhóm D. Bảng mới: không.

B. Ma trận điểm toàn lớp (mọi môn, lọc môn và học kỳ, tô đỏ dưới 5,0, nhãn chữ "Dưới 5,0"), xếp loại kết quả học tập tổng hợp (mục 8), danh sách khen thưởng, danh sách diện rèn luyện hè hoặc thi lại. Bảng mới: không.

C. GVCN soạn và gửi thông báo cho cả lớp chủ nhiệm (học sinh và phụ huynh). Bảng mới: không (dùng AnnouncementService::createForUsers).

D. Điểm danh theo ngày và thống kê chuyên cần (mục 4). Bảng mới: attendances.

E. Đánh giá kết quả rèn luyện cuối học kỳ theo 4 mức (mục 5). Bảng mới: conduct_ratings.

F. Xuất bảng điểm tổng hợp cả lớp và phiếu điểm cá nhân (mục 6). Bảng mới: không.

G (XONG). AI gợi ý nhận xét học bạ chung (G1, bảng homeroom_comments) và tra cứu lớp bằng ngôn ngữ tự nhiên (G2: AI chỉ dịch câu hỏi thành bộ lọc có cấu trúc, không sinh SQL). Trang: teacher.homeroom.comments, teacher.homeroom.lookup.

2.2. Chung cho giáo viên (GVCN và GV bộ môn) - xem mục 3 và docs\GIAO_VIEN_CHUNG.md (đã chốt thiết kế 19/12/2026)

A. Thống kê môn mình dạy (đề xuất, chờ duyệt).
B. Lọc học sinh dưới 5,0 ở môn mình dạy (đề xuất, chờ duyệt).
C. Chuông thông báo cho giáo viên (đã có trong phạm vi; hiện chỉ học sinh có chuông). Gửi thông báo cho lớp mình dạy (đề xuất, chờ duyệt).
F. Xuất bảng điểm môn mình dạy (đề xuất, chờ duyệt).
G. AI gợi ý nhận xét môn học, tra cứu trên điểm môn mình dạy (đề xuất, chờ duyệt).

Nhóm D và E chỉ thuộc GVCN.

2.3. Nhóm A phần GVCN: các bước (lưu để tham chiếu)
- HomeroomClassService (lớp chủ nhiệm của giáo viên trong năm học hiện tại) + SchoolClassPolicy::manageHomeroom + test.
- ClassReportService (gom StudentReportService::reports cho cả lớp, tính phân bố kết quả học tập và ĐTB lớp, chỉ điểm đã công bố) + test.
- Cảnh báo sớm theo học sinh (dùng InsightDetector, mỗi học sinh nhiều cảnh báo thì hiện số lượng và môn nặng nhất).
- Controller, route teacher.homeroom.*, view, mục menu "Lớp chủ nhiệm" ở layouts/teacher, test HTTP.
- Lưu ý hiệu năng: lớp 40 đến 45 học sinh, phải nạp điểm theo lô, không gọi reports() từng em trong vòng lặp nếu tránh được.

2.4. Đề xuất giao diện nhóm A (dán vào GIAO_DIEN.txt mục GIÁO VIÊN)
- Đầu trang: tiêu đề "Lớp chủ nhiệm 12A1", bộ lọc năm học và học kỳ là hai nút xổ xuống (dùng lại kiểu partial filter-dropdown của trang học sinh).
- Hàng chỉ số: ĐTB lớp, số học sinh, số học sinh cần quan tâm, số học sinh dưới 5,0 ít nhất một môn (3 đến 4 thẻ cao bằng nhau).
- Hàng 2: bên trái là biểu đồ cột phân bố kết quả học tập Tốt/Khá/Đạt/Chưa đạt (nhãn chữ cả số lượng, không chỉ màu); bên phải là biểu đồ so sánh ĐTB HK1 với HK2.
- Hàng 3: bảng "Học sinh cần quan tâm" (tên, lý do bằng huy hiệu chữ, nút "Xem điểm"), cuộn bên trong khi dài.
- Giữ nguyên: xanh #2c4fd9, font Be Vietnam Pro, thẻ bo 22px, chế độ tối, giảm chuyển động, aria-label, bàn phím, dùng được khi tắt JS.


3. PHẦN CHUNG CHO GIÁO VIÊN

- Mỗi giáo viên chỉ thao tác trên lớp và môn mình được phân công dạy.
- Không dùng manageHomeroom. Cần Policy riêng kiểm theo phân công giảng dạy (giáo viên, lớp, môn).
- Menu không đặt trong "Lớp chủ nhiệm", vì giáo viên không chủ nhiệm sẽ không thấy.
- Thống kê môn: phân bố điểm, ĐTB môn, so sánh HK1 với HK2, cảnh báo sớm của môn đó.
- Thông báo: gửi cho học sinh lớp mình dạy. Có gửi cho phụ huynh không: chốt khi duyệt.
- Xuất file và AI: theo cùng quy tắc ở mục 6 và 7.


4. ĐIỂM DANH (nhóm D, riêng GVCN, thiết kế đề xuất, chờ duyệt)

- GVCN chọn ngày (mặc định hôm nay), chỉ cho chọn ngày LỚP CÓ TIẾT trong thời khóa biểu (thứ Hai đến thứ Bảy, trong học kỳ). Ngày không có tiết thì báo "Không có tiết học".
- Mỗi ngày MỘT lần điểm danh cho cả lớp (không theo từng tiết). Danh sách học sinh mặc định "Có mặt"; GVCN chỉ tích những em nghỉ, chọn trạng thái: Vắng có phép, Vắng không phép, Đi muộn. Form HTML thường, một nút "Lưu điểm danh", dùng được khi tắt JS.
- Bảng mới attendances: id, school_id, class_id, student_id, attendance_date, status (enum AttendanceStatus), note null, recorded_by, timestamps; duy nhất (student_id, attendance_date).
- Cần một cách biết "ngày này đã điểm danh chưa": hoặc chỉ lưu dòng khác "Có mặt" kèm bảng nhỏ attendance_days (class_id, attendance_date, recorded_by), hoặc lưu đủ mọi học sinh. Chốt khi viết migration.
- Sửa điểm danh ngày cũ: cho trong 7 ngày gần nhất (giá trị tạm, đưa vào config), ghi nhật ký.
- Thống kê: tỷ lệ đi học hôm nay, danh sách vắng/muộn trong ngày (thẻ ở Dashboard), số buổi vắng theo học kỳ của từng học sinh (dùng cho cảnh báo sớm "nghỉ nhiều buổi").
- Không có đơn xin nghỉ, không có lớp trưởng điểm danh.

Cần quyết:
- Học sinh và phụ huynh có xem chuyên cần không (đề xuất: có, thẻ nhỏ chỉ đọc ở trang học sinh, làm sau).
- Có thông báo cho phụ huynh khi vắng không phép không (đề xuất: để sau).


5. ĐÁNH GIÁ RÈN LUYỆN (nhóm E, riêng GVCN)

Kết quả rèn luyện (thay cho hạnh kiểm) đánh giá theo 4 mức Tốt, Khá, Đạt, Chưa đạt, dựa trên 5 phẩm chất chủ yếu (Yêu nước, Nhân ái, Chăm chỉ, Trung thực, Trách nhiệm) và 3 năng lực chung (Tự chủ và tự học, Giao tiếp và hợp tác, Giải quyết vấn đề và sáng tạo), có tham khảo ý kiến GV bộ môn, cán bộ lớp, Đoàn/Đội và tự đánh giá của học sinh.

Xếp loại theo học kỳ:
- Tốt: đáp ứng tốt yêu cầu cần đạt về phẩm chất theo CTGDPT; có nhiều biểu hiện nổi bật, làm gương tốt.
- Khá: đáp ứng yêu cầu; có biểu hiện tích cực nhưng chưa đạt mức Tốt.
- Đạt: đáp ứng yêu cầu cần đạt về phẩm chất theo CTGDPT.
- Chưa đạt: chưa đáp ứng yêu cầu (thường xuyên vi phạm nội quy, thiếu ý thức khắc phục dù đã nhắc nhở, giáo dục).

Tổng hợp cả năm (HKII quyết định):
- Tốt: HKII Tốt VÀ HKI từ Khá trở lên.
- Khá: HKII Khá và HKI từ Đạt trở lên; HOẶC HKII Đạt và HKI Tốt; HOẶC HKII Tốt và HKI Đạt hoặc Chưa đạt.
- Đạt: HKII Đạt và HKI Khá, Đạt hoặc Chưa đạt; HOẶC HKII Khá và HKI Chưa đạt.
- Chưa đạt: các trường hợp còn lại (khi HKII Chưa đạt). Nếu Chưa đạt cả năm, nhà trường giao nhiệm vụ rèn luyện trong hè; tiến bộ và được công nhận thì nâng lên Đạt để xét lên lớp.

Bảng mới conduct_ratings: id, school_id, student_id, semester_id, level (enum: tot, kha, dat, chua_dat), note null, rated_by, timestamps; duy nhất (student_id, semester_id).

Giao diện: một bảng cả lớp, mỗi hàng một ô chọn mức kèm ghi chú ngắn tùy chọn mang tính động viên, xây dựng, lưu theo lô bằng một nút. Học kỳ đã khóa (SemesterLockService) thì không sửa. Học sinh, phụ huynh chỉ thấy khi GVCN đã "chốt" (đề xuất: có cờ chốt, giống công bố điểm); chốt xong muốn sửa phải bỏ chốt.

Không có nhật ký vi phạm, khen thưởng nên không có gợi ý tự động; GVCN tự chọn.


6. XUẤT FILE (nhóm F)

- Làm CSV trước (UTF-8 có BOM, chống CSV injection bằng safeCell như bản nhập học sinh), không cần thư viện.
- PDF: dùng trang in của trình duyệt (CSS @media print) cho phiếu điểm cá nhân, không cài thư viện PDF.
- .xlsx thật cần composer require phpoffice/phpspreadsheet và extension zip, gd (XAMPP hay thiếu, cùng lý do đã bỏ đọc xlsx ở Thẻ 9): chỉ làm khi người dùng yêu cầu và kiểm extension trước.


7. AI (nhóm G)

- Gửi Gemini số liệu ẩn danh: không họ tên, không mã học sinh; ghép tên ở phía máy chủ sau khi nhận câu trả lời. Dùng lại AiClient và AiSettings (công tắc bật/tắt hiện có).
- Nhận xét chỉ là GỢI Ý, giáo viên duyệt hoặc sửa mới lưu (nhận xét học bạ: GVCN; nhận xét môn: giáo viên dạy môn).
- Tra cứu ngôn ngữ tự nhiên: ưu tiên bộ lọc có cấu trúc (ví dụ Toán dưới X và Văn trên Y) trước khi cho AI sinh truy vấn; KHÔNG để AI sinh SQL chạy trực tiếp.


8. XẾP LOẠI KẾT QUẢ HỌC TẬP VÀ GIÁ TRỊ CẤU HÌNH

4 mức (thay cho học lực, Điều 9 thông tư đánh giá học sinh):
- Tốt: tất cả môn nhận xét đạt mức Đạt; tất cả môn tính điểm có ĐTB từ 6,5 trở lên, trong đó ít nhất 06 môn từ 8,0 trở lên.
- Khá: tất cả môn nhận xét đạt mức Đạt; tất cả môn tính điểm có ĐTB từ 5,0 trở lên, trong đó ít nhất 06 môn từ 6,5 trở lên.
- Đạt: nhiều nhất 01 môn nhận xét Chưa đạt; ít nhất 06 môn tính điểm có ĐTB từ 5,0 trở lên; không môn nào dưới 3,5.
- Chưa đạt: các trường hợp còn lại.

Quy tắc điều chỉnh khi chỉ 01 môn làm tụt mức:

- nếu mức đạt được thấp hơn từ 02 mức trở lên so với mức Tốt hoặc Khá, mà chỉ do duy nhất 01 môn, thì được điều chỉnh lên mức liền kề.
- Đủ tiêu chí Tốt, trừ duy nhất 01 môn khiến chỉ còn mức Đạt hoặc Chưa đạt: nâng lên một mức (Đạt thành Khá, Chưa đạt thành Đạt).
- Đủ tiêu chí Khá, trừ duy nhất 01 môn khiến chỉ còn mức Chưa đạt: nâng lên Đạt.

Cả năm: ĐTB_mcn = (ĐTB_mhkI + 2 * ĐTB_mhkII) / 3 (làm tròn 1 chữ số thập phân); môn nhận xét cả năm lấy kết quả HKII; môn được miễn không tính vào số môn xét ngưỡng (vẫn giữ mốc ít nhất 06 môn tính điểm).

Cấu hình: đưa ngưỡng và quy tắc vào config/grading.php (đối chiếu quy chế áp dụng tại trường). Quy tắc khen thưởng, lên lớp cần xác nhận khi làm nhóm B.

Cảnh báo "điểm giảm đột ngột so với tháng trước" trong đề xuất gốc: hệ thống chỉ có điểm theo học kỳ, nên dùng "so với học kỳ trước" như InsightDetector.

Thời hạn sửa điểm danh 7 ngày và cờ chốt đánh giá rèn luyện là lựa chọn thiết kế của AI, chờ duyệt khi làm nhóm D, E.


9. (ĐÃ XONG, giữ để tham chiếu) CẦN XEM TRƯỚC KHI LÀM
- Chạy powershell -ExecutionPolicy Bypass -File docs\tao-code-gvcn.ps1, gửi docs\GVCN_CODE.txt.
- Hai thứ script không gộp được: danh sách migration (đã nằm trong file gộp nếu có) và việc GV001 có chủ nhiệm lớp nào không. Cột GVCN trong bảng classes phải xem tên thật (suy từ StudentPolicy thì đã có khái niệm chủ nhiệm). Nếu GV001 chưa chủ nhiệm lớp nào thì thêm vào seeder.
- Cuối mỗi nhóm: php artisan test, chạy lệnh gộp, git add đúng file, commit không dấu, cập nhật dòng "Cập nhật" và mục "Trạng thái" ở TOM_TAT.md (và mục này).
- Có quá nhiều file code trong tao-code-gvcn.ps1 thành ra nếu tôi gửi là bạn bị lỗi và hết token luôn, làm sao lọc ra những file cần thiết nhất để gộp không thì nếu cần ít thì tôi đành dùng cách gửi từng file lên ngữ cảnh cho bạn xem vậy. Đến Phần B thì gộp code cho gvcn_B, Phần C thì gvcn_C
file zip xong ( tầm khoảng 5-6 file code ) phải cho lệnh gộp luôn cho phần tiếp theo