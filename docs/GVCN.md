# GIÁO VIÊN CHỦ NHIỆM (GVCN) - TÀI LIỆU RIÊNG
Cập nhật: lần 1 ngày 16/12/2026 (bổ sung chuẩn Thông tư 22/2021/TT-BGDĐT). Trạng thái: CHƯA CÓ CODE, mới chốt phạm vi.
Đọc cùng `docs\TOM_TAT.md` (quy tắc làm việc) và `docs\GIAO_DIEN.txt` (quy trình giao diện). Nếu có commit mới hơn thì bản này đã cũ.

## 1. Quyết định đã chốt
- GVCN KHÔNG phải vai trò mới. Không thêm `Role`, không tách tài khoản. GVCN là QUYỀN SUY RA TỪ DỮ LIỆU: giáo viên được gán chủ nhiệm một lớp trong năm học hiện tại thì menu giáo viên hiện thêm mục "Lớp chủ nhiệm" (cạnh "Nhập điểm", "Báo lịch"). Không chủ nhiệm thì không thấy mục, gõ địa chỉ thẳng bị 403.
- Quyền kiểm bằng Policy mới (gợi ý `SchoolClassPolicy::manageHomeroom`), hai lớp như hiện có: `EnsureRole::allow(Role::Teacher)` + `can:...`. Policy dùng `match`, không `default`.
- GVCN KHÔNG nhập hay sửa điểm môn người khác. Môn mình dạy thì dùng trang "Nhập điểm" như cũ. GVCN chỉ XEM điểm ĐÃ CÔNG BỐ của môn khác (`->published()`), không thấy điểm nháp.
- Người dùng (16/12/2026): KHÔNG làm Ban cán sự / lớp trưởng điểm danh, KHÔNG làm bảng tin lớp, KHÔNG làm đơn xin nghỉ phép, KHÔNG làm nhật ký nề nếp. Điểm danh: GVCN điểm danh miệng rồi tích theo ngày. Rèn luyện: chỉ đánh giá rèn luyện. Cần thêm chức năng thông báo.
- Mọi thiết kế do AI tự quyết, người dùng nghiệm thu. Vẫn theo quy trình giao diện: ghi đề xuất vào `docs\GIAO_DIEN.txt` (mục GIÁO VIÊN), được duyệt mới viết code.

## 2. Các nhóm và thứ tự làm
Thứ tự: A, B, C, D, E, F, G. Mỗi bước tối đa 5 đến 6 file rồi dừng, chạy test.
A xong

| Nhóm | Nội dung | Bảng mới |
|---|---|---|
| A | Dashboard lớp: phân bố kết quả học tập Tốt/Khá/Đạt/Chưa đạt (Thông tư 22/2021/TT-BGDĐT), ĐTB lớp, so sánh HK1 với HK2, cảnh báo sớm theo học sinh (dùng lại `InsightDetector`). Thẻ chuyên cần hôm nay thêm sau nhóm D | Không |
| B | Ma trận điểm toàn lớp (mọi môn, lọc môn và học kỳ, tô đỏ dưới 5,0, nhãn chữ "Dưới 5,0"), xếp loại kết quả học tập tổng hợp (Tốt/Khá/Đạt/Chưa đạt theo Thông tư 22), danh sách khen thưởng, danh sách diện rèn luyện hè hoặc thi lại | Không |
| C | Thông báo của GVCN: soạn và gửi cho cả lớp (học sinh và phụ huynh), có chuông cho giáo viên (hiện chỉ học sinh có chuông) | Không (dùng `AnnouncementService::createForUsers`) |
| D | Điểm danh theo ngày (xem mục 3) và thống kê chuyên cần | `attendances` |
| E | Đánh giá kết quả rèn luyện cuối học kỳ theo 4 mức Tốt/Khá/Đạt/Chưa đạt (Thông tư 22/2021/TT-BGDĐT, xem mục 4) | `conduct_ratings` |
| F | Xuất bảng điểm tổng hợp và phiếu điểm cá nhân | Không |
| G | AI gợi ý nhận xét học bạ và tra cứu bằng ngôn ngữ tự nhiên | Có thể cần bảng nhận xét |

### Nhóm A: bước nhỏ gợi ý
1. `HomeroomClassService` (lớp chủ nhiệm của giáo viên trong năm học hiện tại) + `SchoolClassPolicy::manageHomeroom` + test.
2. `ClassReportService` (gom `StudentReportService::reports` cho cả lớp, tính phân bố kết quả học tập Tốt/Khá/Đạt/Chưa đạt theo Thông tư 22 và ĐTB lớp, chỉ điểm đã công bố) + test.
3. Cảnh báo sớm theo học sinh (dùng `InsightDetector`, mỗi học sinh nhiều cảnh báo thì hiện số lượng và môn nặng nhất).
4. Controller, route `teacher.homeroom.*`, view, mục menu "Lớp chủ nhiệm" ở `layouts/teacher`, test HTTP.
Lưu ý hiệu năng: lớp 40 đến 45 học sinh, phải nạp điểm theo lô, không gọi `reports()` từng em trong vòng lặp nếu tránh được.

### Đề xuất giao diện nhóm A (CHỜ DUYỆT, dán vào `GIAO_DIEN.txt` mục GIÁO VIÊN)
1. Đầu trang: tiêu đề "Lớp chủ nhiệm 12A1", bộ lọc năm học và học kỳ là hai nút xổ xuống (dùng lại kiểu partial `filter-dropdown` của trang học sinh).
2. Hàng chỉ số: ĐTB lớp, số học sinh, số học sinh cần quan tâm, số học sinh dưới 5,0 ít nhất một môn (3 đến 4 thẻ cao bằng nhau).
3. Hàng 2: biểu đồ cột phân bố kết quả học tập Tốt/Khá/Đạt/Chưa đạt theo Thông tư 22 (nhãn chữ cả số lượng, không chỉ màu) bên trái; bên phải biểu đồ so sánh ĐTB HK1 với HK2.
4. Hàng 3: bảng "Học sinh cần quan tâm" (tên, lý do bằng huy hiệu chữ, nút "Xem điểm"), cuộn bên trong khi dài.
5. Giữ nguyên: xanh #2c4fd9, font Be Vietnam Pro, thẻ bo 22px, chế độ tối, giảm chuyển động, aria-label, bàn phím, dùng được khi tắt JS.

## 3. Điểm danh (nhóm D)
Thiết kế đề xuất (chờ duyệt):
- GVCN chọn ngày (mặc định hôm nay), chỉ cho chọn ngày LỚP CÓ TIẾT trong thời khóa biểu (thứ Hai đến thứ Bảy, trong học kỳ). Ngày không có tiết thì báo "Không có tiết học".
- Mỗi ngày MỘT lần điểm danh cho cả lớp (không theo từng tiết). Danh sách học sinh mặc định "Có mặt"; GVCN chỉ tích những em nghỉ, chọn trạng thái: Vắng có phép, Vắng không phép, Đi muộn. Form HTML thường, một nút "Lưu điểm danh", dùng được khi tắt JS.
- Bảng mới `attendances`: `id`, `school_id`, `class_id`, `student_id`, `attendance_date`, `status` (enum `AttendanceStatus`), `note` null, `recorded_by`, timestamps; duy nhất (`student_id`, `attendance_date`). Chỉ lưu dòng khi KHÁC "Có mặt" hoặc khi đã điểm danh ngày đó (cần một cách biết "ngày này đã điểm danh chưa": đề xuất bảng nhỏ `attendance_days` (`class_id`, `attendance_date`, `recorded_by`) hoặc lưu đủ mọi học sinh; chốt khi viết migration).
- Sửa lại điểm danh ngày cũ: cho trong 7 ngày gần nhất (giá trị tạm, đưa vào `config`), ghi nhật ký.
- Thống kê: tỷ lệ đi học hôm nay, danh sách vắng/muộn trong ngày (thẻ ở Dashboard), số buổi vắng theo học kỳ của từng học sinh (dùng cho cảnh báo sớm "nghỉ nhiều buổi").
- Không có đơn xin nghỉ, không có lớp trưởng điểm danh.
- Cần quyết khi làm: học sinh và phụ huynh có xem chuyên cần của em không (đề xuất: có, thẻ nhỏ chỉ đọc ở trang học sinh, làm sau).
- Cần quyết: có thông báo cho phụ huynh khi vắng không phép không (đề xuất: để sau).

## 4. Đánh giá rèn luyện (nhóm E) — Chuẩn Thông tư 22/2021/TT-BGDĐT
- Theo **Thông tư 22/2021/TT-BGDĐT**, kết quả rèn luyện (thay cho *hạnh kiểm*) được đánh giá theo **4 mức: Tốt, Khá, Đạt, Chưa đạt** dựa trên **5 phẩm chất chủ yếu** (Yêu nước, Nhân ái, Chăm chỉ, Trung thực, Trách nhiệm) và **3 nhóm năng lực chung** (Tự chủ và tự học, Giao tiếp và hợp tác, Giải quyết vấn đề và sáng tạo), có tham khảo ý kiến GV bộ môn, cán bộ lớp, Đoàn/Đội và tự đánh giá của học sinh.
- **Tiêu chuẩn xếp loại rèn luyện theo học kỳ:**
  - **Tốt:** Đáp ứng tốt yêu cầu cần đạt về phẩm chất theo CTGDPT; có nhiều biểu hiện nổi bật, làm gương tốt.
  - **Khá:** Đáp ứng yêu cầu cần đạt về phẩm chất theo CTGDPT; có biểu hiện tích cực nhưng chưa đạt mức Tốt.
  - **Đạt:** Đáp ứng yêu cầu cần đạt về phẩm chất theo CTGDPT.
  - **Chưa đạt:** Chưa đáp ứng yêu cầu cần đạt về phẩm chất theo CTGDPT (thường xuyên vi phạm nội quy, thiếu ý thức khắc phục dù đã nhắc nhở/giáo dục).
- **Tổng hợp rèn luyện cả năm (HKII quyết định):**
  - **Tốt:** HKII **Tốt** VÀ HKI từ **Khá** trở lên.
  - **Khá:** HKII **Khá** và HKI từ **Đạt** trở lên; HOẶC HKII **Đạt** và HKI **Tốt**; HOẶC HKII **Tốt** và HKI **Đạt** hoặc **Chưa đạt**.
  - **Đạt:** HKII **Đạt** và HKI **Khá**, **Đạt** hoặc **Chưa đạt**; HOẶC HKII **Khá** và HKI **Chưa đạt**.
  - **Chưa đạt:** Các trường hợp còn lại (cụ thể khi HKII **Chưa đạt**). Nếu **Chưa đạt** cả năm, nhà trường giao nhiệm vụ rèn luyện trong hè; tiến bộ và được công nhận thì nâng lên **Đạt** để xét lên lớp.
- Bảng mới `conduct_ratings`: `id`, `school_id`, `student_id`, `semester_id`, `level` (enum: `tot`, `kha`, `dat`, `chua_dat`), `note` null, `rated_by`, timestamps; duy nhất (`student_id`, `semester_id`).
- Giao diện: một bảng cả lớp, mỗi hàng một ô chọn mức kèm ghi chú ngắn tùy chọn mang tính động viên/xây dựng, lưu theo lô bằng một nút. Học kỳ đã khóa (`SemesterLockService`) thì không sửa. Học sinh/phụ huynh chỉ thấy khi GVCN đã "chốt" (đề xuất: có cờ chốt, giống công bố điểm); chốt xong muốn sửa phải bỏ chốt.
- Không có nhật ký vi phạm/khen thưởng, nên không có gợi ý tự động; GVCN tự chọn.

## 5. Xuất file (nhóm F)
- Làm CSV trước (UTF-8 có BOM, chống CSV injection bằng `safeCell` như bản nhập học sinh), không cần thư viện.
- PDF: dùng trang in của trình duyệt (CSS `@media print`) cho phiếu điểm cá nhân, không cài thư viện PDF.
- `.xlsx` thật cần `composer require phpoffice/phpspreadsheet` và extension zip, gd của XAMPP hay thiếu (cùng lý do đã bỏ đọc xlsx ở Thẻ 9): chỉ làm khi người dùng yêu cầu và kiểm extension trước.

## 6. AI cho GVCN (nhóm G)
- Gửi Gemini số liệu ẩn danh: không họ tên, không mã học sinh; ghép tên ở phía máy chủ sau khi nhận câu trả lời. Dùng lại `AiClient` và `AiSettings` (công tắc bật/tắt hiện có).
- Nhận xét học bạ chỉ là GỢI Ý, GVCN duyệt hoặc sửa mới lưu. Tra cứu ngôn ngữ tự nhiên: ưu tiên bộ lọc có cấu trúc (điểm Toán dưới X và Văn trên Y) trước khi cho AI sinh truy vấn; KHÔNG để AI sinh SQL chạy trực tiếp.
- Chưa xác nhận điều khoản dữ liệu của gói Gemini và căn cứ pháp lý (Nghị định 13/2023/NĐ-CP): xem `BOI_CANH.md` mục 7.

## 7. Quy chuẩn xếp loại kết quả học tập & các giá trị cần cấu hình (Thông tư 22/2021/TT-BGDĐT)
- **Chuẩn xếp loại kết quả học tập (thay cho *học lực*, Điều 9 Thông tư 22/2021/TT-BGDĐT) theo 4 mức Tốt / Khá / Đạt / Chưa đạt:**
  - **Tốt:** Tất cả môn đánh giá bằng nhận xét đạt mức **Đạt**; tất cả môn đánh giá bằng nhận xét kết hợp điểm số có ĐTB từ **6,5** trở lên, trong đó có **ít nhất 06 môn** có ĐTB từ **8,0** trở lên (không môn nào dưới 6,5).
  - **Khá:** Tất cả môn đánh giá bằng nhận xét đạt mức **Đạt**; tất cả môn tính điểm có ĐTB từ **5,0** trở lên, trong đó có **ít nhất 06 môn** có ĐTB từ **6,5** trở lên (không môn nào dưới 5,0).
  - **Đạt:** Có **nhiều nhất 01 môn** đánh giá bằng nhận xét ở mức **Chưa đạt**; có **ít nhất 06 môn** tính điểm có ĐTB từ **5,0** trở lên; không môn tính điểm nào có ĐTB dưới **3,5**.
  - **Chưa đạt:** Các trường hợp còn lại (không đủ 06 môn tính điểm đạt ĐTB từ 5,0 trở lên, hoặc có ít nhất 01 môn tính điểm có ĐTB dưới 3,5, hoặc từ 02 môn nhận xét trở lên bị Chưa đạt).
- **Quy tắc hạ 1 bậc (cơ chế bảo vệ khi thiếu 1 tiêu chí):**
  - Đạt mức **Tốt** nhưng chỉ do **duy nhất 01 môn** làm rớt hạng (1 môn nhận xét *Chưa đạt*, hoặc 1 môn tính điểm có ĐTB dưới 6,5 nhưng vẫn từ **5,0** trở lên) -> hạ xuống **Khá**.
  - Đạt mức **Khá** nhưng chỉ do **duy nhất 01 môn** làm rớt hạng (1 môn nhận xét *Chưa đạt*, hoặc 1 môn tính điểm có ĐTB dưới 5,0 nhưng vẫn từ **3,5** trở lên) -> hạ xuống **Đạt**.
- **Tính cả năm:** `ĐTB_mcn = (ĐTB_mhkI + 2 * ĐTB_mhkII) / 3` (làm tròn 1 chữ số thập phân); môn nhận xét cả năm lấy kết quả HKII; môn được miễn không tính vào số lượng môn xét ngưỡng (vẫn giữ mốc ít nhất 06 môn tính điểm).
- **Cấu hình & giá trị tạm trong hệ thống:** Đưa ngưỡng/quy tắc vào `config/grading.php` (đối chiếu lại văn bản/quy chế áp dụng tại trường nếu có chỉnh sửa cục bộ). Danh sách khen thưởng (Xuất sắc, Giỏi) và diện rèn luyện hè/thi lại phụ thuộc kết quả học tập & rèn luyện nên xác nhận quy tắc khen thưởng/lên lớp cụ thể khi làm nhóm B.
- Cách tính "điểm giảm đột ngột so với tháng trước" của đề xuất gốc: hệ thống chỉ có điểm theo học kỳ, nên dùng "so với học kỳ trước" như `InsightDetector`.
- Thời hạn sửa điểm danh 7 ngày, cờ chốt đánh giá rèn luyện là lựa chọn thiết kế của AI, chờ duyệt khi làm nhóm D/E.

## 8. Cần xem trước khi làm (xin người dùng một lượt)
- Chạy `powershell -ExecutionPolicy Bypass -File docs\tao-code-gvcn.ps1`, gửi `docs\GVCN_CODE.txt`.
- Hai thứ script không gộp được: danh sách migration (đã nằm trong file gộp nếu có) và việc `GV001` có chủ nhiệm lớp nào không. Cột GVCN trong bảng `classes` phải xem tên thật (suy từ `StudentPolicy` thì đã có khái niệm chủ nhiệm). Nếu `GV001` chưa chủ nhiệm lớp nào thì thêm vào seeder.
- Cuối mỗi nhóm: `php artisan test`, chạy lệnh gộp, `git add` đúng file, commit không dấu, cập nhật dòng "Cập nhật" và mục "Trạng thái" ở `TOM_TAT.md` (và mục này).