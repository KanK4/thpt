# Sửa giao diện "Kết quả và nhận xét" (học sinh, phụ huynh)

## Đã sửa cấu trúc
`resources/views/student/results.blade.php`
- 2 thẻ xếp loại gộp thành một khối đầu trang: vòng ĐTB + thang 4 mức học tập và rèn luyện.
- Nhận xét theo môn đổi từ danh sách thành lưới thẻ, thêm lọc và ô tìm kiếm.

## Tệp mới
- `public/css/student-results.css`
- `public/js/student-results.js`: số chạy, vòng và thanh điểm, lọc, tìm không dấu, "Xem thêm".

## Ghi chú
- Không đổi controller, service, database.
- Các lớp `.rs-kpis`, `.rs-kpi`, `.rs-value`, `.rs-block`, `.rs-list` trong `student.css` không còn được trang này dùng.
