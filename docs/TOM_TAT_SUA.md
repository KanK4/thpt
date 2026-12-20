# Tóm tắt sửa giao diện: trang Nhận xét (môn học + học bạ)

## Quy tắc làm việc
- Luôn đọc GD.md trước và là ưu tiên cao nhất

## Đã sửa cấu trúc (theo yêu cầu "xấu thì đổi")
- `resources/views/teacher/subject/comments.blade.php` và `resources/views/teacher/homeroom/comments.blade.php`:
  phần danh sách (từ `<section class="tch-card ...">` đến `</section>`) đổi từ `<table>` trong khung cuộn `max-height: 40rem` sang danh sách thẻ `.cmt-list > .cmt-item`.
  Lý do: bỏ thanh cuộn lồng nhau (ảnh 1 có 2 thanh cuộn), ô nhập rộng và thoáng hơn, nút "Gợi ý" nằm cùng hàng với bộ đếm ký tự thay vì chiếm thêm một dòng.
- Thanh công cụ (`.cmt-toolbar`) và thanh lưu (`.cmt-savebar`) cho dính (sticky) trên và dưới, nên không cần cuộn tới cuối mới thấy nút "Lưu nhận xét".
- Giữ nguyên: tên field `items[id]`, `name="only"`, `name="mode"`, `formaction`, văn bản mà test đang kiểm tra ("Gợi ý cho N em còn trống", "Chưa có kết quả đã công bố...").

## Thêm mới
- Mỗi nhận xét có nút Sửa (đưa con trỏ vào ô), Xóa (xóa nội dung, hiện "Sẽ bị xóa khi bấm Lưu", viền đỏ) và Hoàn tác (về bản đã lưu). Phía server giữ nguyên: ô trống + Lưu = xóa nhận xét.
- Thanh tiến độ "đã viết x/y" cập nhật trực tiếp, lọc Tất cả / Còn trống / Đã viết.
- Bộ đếm ký tự (đổi màu khi gần tối đa), ô nhập tự giãn chiều cao.
- Viền xanh khi ô đã có nhận xét, viền primary khi đang gõ, ô do AI gợi ý được tô nổi.
- Ctrl+S để lưu, cảnh báo khi rời trang mà chưa lưu, khóa nút sau khi bấm để tránh gửi hai lần.
- Hỗ trợ chế độ tối, giảm chuyển động (`prefers-reduced-motion`), responsive cho điện thoại.

## File thay đổi
- public/css/teacher.css (thêm khối `.cmt-*` ở cuối file)
- public/js/teacher-comments.js (mới)
- resources/views/teacher/subject/comments.blade.php
- resources/views/teacher/homeroom/comments.blade.php


---
# Trang Điểm danh (môn học: tiết, lớp chủ nhiệm: buổi)

## Đã sửa cấu trúc
- `resources/views/teacher/subject/attendance.blade.php` và `resources/views/teacher/homeroom/attendance.blade.php`:
  bảng `<table>` trong khung cuộn `max-height: 36rem` đổi thành danh sách thẻ `.att-item`.
  Cột "Trạng thái" từ ô chọn (select) sang nút bấm nhanh Có mặt / Có phép / Không phép / Muộn.
  Thẻ `<select name="entries[id][status]">` vẫn còn trong form (ẩn bằng CSS, JS đồng bộ với nút bấm), nên phần server và test không đổi.
- Thanh tổng (số em theo từng trạng thái) và nút "Cả lớp có mặt" gộp vào thanh công cụ dính; nút "Lưu điểm danh" có thêm thanh lưu dính ở dưới.
- Cột "Số tiết cả học kỳ" thành dòng nhỏ dưới mỗi học sinh.

## Thêm mới
- `public/js/teacher-attendance.js` (mới): đếm tổng trực tiếp, Ctrl+S, cảnh báo chưa lưu, khóa nút sau khi bấm.
- `public/css/teacher.css`: thêm khối `.att-*` ở cuối file; thanh chọn ngày/tiết cuộn ngang trên điện thoại.

- Điểm danh: dòng "Cả học kỳ" chỉ hiện khi em có vắng/muộn (bỏ dấu "—" làm hàng cao thừa); chỉnh vị trí thanh công cụ dính cho khít dưới menu.

---
# Trang Lịch sử sửa điểm (`resources/views/teacher/subject/history.blade.php`)

## Đã sửa cấu trúc
- Bộ lọc "Hành động" từ ô chọn + nút Lọc đổi thành hàng nút lọc (thẻ `<a>` gửi `?action=...`, có số lượng từng loại). Route và tham số giữ nguyên.
- Bảng bỏ khung cuộn `max-height: 40rem` (hết thanh cuộn lồng nhau), tiêu đề cột đứng yên (sticky gây lỗi đè hàng nên đã bỏ), chỉ cuộn ngang khi màn hình hẹp.
- Hành động có màu theo loại (tạo / sửa / xóa / công bố / thu hồi), viền trái hàng cùng màu; thời gian giữ nguyên dạng "dd/mm/yyyy HH:ii" (test kiểm tra chuỗi liền); có nút "Bỏ lọc" khi đang lọc.
- Chỉ sửa blade + khối `.hist-*` cuối `teacher.css`, không đổi controller hay service.

---
# Trang Tiến độ nhập điểm (`resources/views/teacher/progress/index.blade.php`)
- Sửa cấu trúc: thanh "Đã nhập" đổi từ 1 thanh sang thanh chồng 2 đoạn (xanh lá = đã công bố, vàng = nháp), thêm chú thích màu ở đầu bảng. Phần so sánh các lớp: mỗi lớp có thanh ĐTB nhỏ, lớp cao nhất có dấu sao (chỉ khi môn có từ 2 lớp). Thẻ số liệu có viền màu và số đếm lên; thanh ĐTB được cố định độ rộng cột số cho thẳng hàng.
- Mới: `public/js/teacher-progress.js`; khối `.prg-*` cuối `teacher.css`. Không đổi controller; các chữ test kiểm tra đều giữ nguyên.

---
# Trang Lớp chủ nhiệm (`resources/views/teacher/homeroom/show.blade.php`)

## Đã sửa cấu trúc
- 7 nút chức năng (Bảng điểm lớp, Điểm danh, Rèn luyện, Nhận xét học bạ, Gửi thông báo, Tra cứu, Liên lạc phụ huynh) tách khỏi thẻ tiêu đề thành lưới ô có biểu tượng (`.hr-actions`); link, route và chữ giữ nguyên.
- Hai bảng "Nghỉ nhiều" và "Học sinh cần quan tâm" bỏ khung cuộn `max-height: 24rem`; thay bằng hiện 8 dòng đầu + nút "Xem tất cả N em" (JS `teacher-homeroom.js`, không có JS thì vẫn hiện đủ các dòng sau khi tải xong vì chỉ ẩn bằng JS).
- Phân bố kết quả học tập: mỗi mức một màu (Tốt xanh lá, Khá xanh dương, Đạt vàng, Chưa đạt đỏ); thanh điểm TB theo học kỳ có hiệu ứng chạy ra.
- Thẻ số liệu dùng lại style và số đếm của trang Tiến độ (`prg-stat`, `teacher-progress.js`).
- File mới: `public/js/teacher-homeroom.js`; khối `.hr-*` cuối `teacher.css`.
