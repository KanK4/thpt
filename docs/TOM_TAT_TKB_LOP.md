# Sửa giao diện Thời khóa biểu lớp

## File
- `resources/views/admin/timetable/classes.blade.php` (sửa)
- `public/css/admin-timetable.css` (mới)
- `public/js/admin-timetable.js` (mới)

## Đã đổi cấu trúc ở đâu
- Banner xanh lớn đổi thành tiêu đề gọn và hàng nút. Thêm nút "Tải mẫu Excel" (dùng bộ tạo mẫu có sẵn).
- Thêm hàng lọc theo môn, kèm số tiết mỗi môn.
- Lưới: chia Buổi sáng / Buổi chiều, giữ dòng thứ khi cuộn, đánh dấu hôm nay.
- Điện thoại: xem từng ngày.
- Khung sửa tiết: trượt từ cạnh phải (điện thoại: từ dưới lên).
- "Sao chép sang học kỳ khác": thu gọn, bấm mới mở.

## Lần sửa 2
- Mỗi ô có nút sửa, xóa (máy tính: rê chuột mới hiện); ô trống bấm để thêm.
- Bỏ thanh cuộn lồng, hàng trống thấp hơn, bỏ tô nền cột hôm nay.
- Lỗi trùng lịch hiện ngay trong khung sửa.

## Thời khóa biểu giáo viên
- File sửa: `resources/views/admin/timetable/teachers.blade.php`, `public/css/admin-timetable.css`.
- Đổi cấu trúc: thay banner bằng tiêu đề gọn, bỏ nút Nhập từ CSV, chia sáng/chiều (buổi không có tiết thu còn một dòng), đếm số tiết mỗi ngày, điện thoại xem từng ngày.
