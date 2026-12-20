# Tóm tắt sửa giao diện: trang Nhận xét (môn học + học bạ)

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
